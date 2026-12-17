<?php

namespace App\Services\Social;

use App\Jobs\ProcessSocialWebhookEvent;
use App\Models\SocialConnection;
use App\Models\SocialWebhookEvent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Instagram and Threads webhooks. Meta signs every POST with X-Hub-Signature-256 (HMAC-SHA256 of the raw body with
 * the app secret) and retries for up to 36 hours, so each item is stored once under a unique key and processed in
 * the background. Unsigned or wrongly signed requests are refused before anything is read.
 */
class SocialWebhookService
{
    public function __construct(
        private readonly SocialInboxService $inbox,
        private readonly SocialAutomation $automation,
        private readonly SocialEntitlements $entitlements,
    ) {}

    /** The GET handshake Meta sends when the webhook is saved: echo the challenge only for our verify token. */
    public function challenge(string $provider, Request $request): ?string
    {
        $token = (string) config($provider.'.webhook_verify_token');
        $mode = $request->query('hub_mode', $request->query('hub.mode'));
        $given = (string) $request->query('hub_verify_token', $request->query('hub.verify_token', ''));
        $challenge = $request->query('hub_challenge', $request->query('hub.challenge'));

        return $token !== '' && $mode === 'subscribe' && hash_equals($token, $given) && is_scalar($challenge) ? (string) $challenge : null;
    }

    public function signatureValid(string $provider, string $raw, ?string $header): bool
    {
        $secret = (string) config($provider.'.app_secret');
        if ($secret === '' || ! is_string($header) || ! str_starts_with($header, 'sha256=')) {
            return false;
        }

        return hash_equals('sha256='.hash_hmac('sha256', $raw, $secret), $header);
    }

    /** Stores every new item and queues it. Returns how many were new. */
    public function ingest(string $provider, array $payload): int
    {
        $items = $provider === 'instagram' ? $this->instagramItems($payload) : $this->threadsItems($payload);
        $new = 0;
        foreach ($items as [$key, $accountId, $field, $data]) {
            $inserted = DB::table('social_webhook_events')->insertOrIgnore([
                'provider' => $provider, 'event_key' => hash('sha256', $provider.'|'.$key), 'account_id' => Str::limit((string) $accountId, 60, ''),
                'field' => Str::limit($field, 38, ''), 'payload' => json_encode($data, JSON_UNESCAPED_UNICODE), 'status' => 'received', 'received_at' => now(),
            ]);
            if ($inserted) {
                $new++;
                $id = DB::table('social_webhook_events')->where('event_key', hash('sha256', $provider.'|'.$key))->value('id');
                ProcessSocialWebhookEvent::dispatch((int) $id);
            }
        }

        return $new;
    }

    public function process(SocialWebhookEvent $event): void
    {
        if ($event->status === 'processed') {
            return;
        }
        $connections = SocialConnection::where('provider', $event->provider)->where('status', '!=', 'disconnected')
            ->where(fn ($q) => $q->where('provider_user_id', $event->account_id)->orWhere('alt_user_id', $event->account_id))->get();
        if ($connections->isEmpty()) {
            $event->forceFill(['status' => 'ignored', 'error' => 'No connected account for this id.', 'processed_at' => now()])->save();

            return;
        }
        $data = (array) $event->payload;
        foreach ($connections as $connection) {
            match (true) {
                $event->provider === 'instagram' && $event->field === 'messages' => $this->instagramMessage($connection, $data),
                $event->provider === 'instagram' && $event->field === 'comments' => $this->comment($connection, $this->inbox->receiveInstagramComment($connection, $data)),
                $event->provider === 'threads' && in_array($event->field, ['replies', 'mentions'], true) => $this->comment($connection,
                    $this->inbox->receiveThreadsItem($connection, $data, $event->field === 'mentions' ? 'mention' : 'reply')),
                default => null,
            };
        }
        $event->forceFill(['status' => 'processed', 'processed_at' => now(), 'error' => null])->save();
    }

    private function instagramMessage(SocialConnection $connection, array $item): void
    {
        $message = $this->inbox->receiveInstagramMessage($connection, $item);
        if ($message && $this->entitlements->for($connection->business_id, 'instagram')['messaging']) {
            $this->automation->onMessage($message->conversation, $message);
        }
    }

    private function comment(SocialConnection $connection, $comment): void
    {
        if ($comment && ! $comment->is_own) {
            $this->automation->onComment($comment);
        }
    }

    /** @return array<int, array{0: string, 1: string, 2: string, 3: array}> */
    private function instagramItems(array $payload): array
    {
        if (($payload['object'] ?? null) !== 'instagram') {
            return [];
        }
        $items = [];
        foreach ((array) ($payload['entry'] ?? []) as $entry) {
            $account = (string) ($entry['id'] ?? '');
            foreach ((array) ($entry['messaging'] ?? []) as $m) {
                if (isset($m['message']['mid'])) {
                    $items[] = ['msg:'.$m['message']['mid'].(! empty($m['message']['is_echo']) ? ':echo' : ''), $account, 'messages', $m];
                }
            }
            foreach ((array) ($entry['changes'] ?? []) as $change) {
                $value = (array) ($change['value'] ?? []);
                if (($change['field'] ?? '') === 'comments' && isset($value['id'])) {
                    $items[] = ['comment:'.$value['id'], $account, 'comments', $value];
                } elseif (($change['field'] ?? '') === 'messages' && isset($value['message']['mid'])) {
                    $items[] = ['msg:'.$value['message']['mid'], $account, 'messages', $value];
                }
            }
        }

        return $items;
    }

    /** Threads sends {values: {field, value}} per event; the account is the target_id (owner of the post). */
    private function threadsItems(array $payload): array
    {
        $events = isset($payload['values']) ? [$payload] : (array) ($payload['entry'] ?? []);
        $items = [];
        foreach ($events as $event) {
            $field = (string) data_get($event, 'values.field', data_get($event, 'field', ''));
            $value = (array) data_get($event, 'values.value', data_get($event, 'value', []));
            $account = (string) ($event['target_id'] ?? data_get($value, 'root_post.owner_id') ?? '');
            if (in_array($field, ['replies', 'mentions'], true) && isset($value['id']) && $account !== '') {
                $items[] = [$field.':'.$value['id'], $account, $field, $value];
            }
        }

        return $items;
    }
}
