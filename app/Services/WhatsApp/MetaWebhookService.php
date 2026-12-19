<?php

namespace App\Services\WhatsApp;

use App\Events\WhatsAppMessageCreated;
use App\Events\WhatsAppMessageUpdated;
use App\Jobs\AnalyzeWhatsAppConversationLead;
use App\Models\BusinessAiSetting;
use App\Models\WhatsappAccount;
use App\Models\WhatsappContact;
use App\Models\WhatsappConversation;
use App\Models\WhatsappMessage;
use App\Models\WhatsappWebhookEvent;
use App\Services\Crm\CustomerLinkService;
use App\Services\Notifications\MemberNotifier;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Webhooks from the official WhatsApp Business Platform (Meta Cloud API): incoming messages, delivery
 * statuses and account updates. Same tables and the same AI auto-reply as the Evolution (QR) numbers.
 */
class MetaWebhookService
{
    public function __construct(private readonly MetaCloudApiGateway $gateway, private readonly ConversationService $conversations) {}

    /** Meta's one-time check of the callback URL: echo hub.challenge when the verify token matches. */
    public function verify(Request $request): ?string
    {
        $expected = (string) config('services.whatsapp_cloud.webhook_verify_token');
        $provided = (string) $request->query('hub_verify_token');
        if ($expected === '' || $request->query('hub_mode') !== 'subscribe' || ! hash_equals($expected, $provided)) {
            return null;
        }

        return (string) $request->query('hub_challenge');
    }

    public function handle(Request $request): array
    {
        $body = $request->getContent();
        abort_unless($this->gateway->signatureValid($body, $request->header('X-Hub-Signature-256')), 401, 'Invalid webhook signature.');
        $payload = json_decode($body, true);
        abort_unless(is_array($payload) && ($payload['object'] ?? null) === 'whatsapp_business_account', 422, 'Unsupported webhook payload.');

        $eventId = hash('sha256', $body);
        if (WhatsappWebhookEvent::where('provider', MetaCloudApiGateway::PROVIDER)->where('event_id', $eventId)->exists()) {
            return ['duplicate' => true, 'event_id' => $eventId];
        }
        $changes = collect($payload['entry'] ?? [])->flatMap(fn ($entry) => $entry['changes'] ?? [])->filter(fn ($change) => is_array($change));
        $event = WhatsappWebhookEvent::create([
            'provider' => MetaCloudApiGateway::PROVIDER, 'event_id' => $eventId,
            'phone_number_id' => (string) $changes->pluck('value.metadata.phone_number_id')->filter()->first() ?: null,
            'event_type' => (string) ($changes->pluck('field')->filter()->unique()->implode(',') ?: 'unknown'),
            'signature_valid' => true, 'payload' => $payload, 'processing_status' => 'processing', 'attempts' => 1,
        ]);

        try {
            $imported = 0;
            foreach ($changes as $change) {
                $value = (array) ($change['value'] ?? []);
                if (($change['field'] ?? '') === 'messages') {
                    $imported += $this->messages($value);
                } elseif (in_array($change['field'] ?? '', ['account_update', 'phone_number_quality_update', 'account_review_update', 'business_capability_update'], true)) {
                    $this->accountUpdate($value, (string) ($change['field'] ?? ''), (string) data_get($payload, 'entry.0.id'));
                }
            }
            $event->update(['processing_status' => 'processed', 'processed_at' => now()]);

            return ['accepted' => true, 'event_id' => $eventId, 'imported' => $imported];
        } catch (\Throwable $e) {
            $event->update(['processing_status' => 'failed', 'error_message' => $e->getMessage()]);
            throw $e;
        }
    }

    private function messages(array $value): int
    {
        $phoneNumberId = (string) data_get($value, 'metadata.phone_number_id');
        $account = WhatsappAccount::where('provider', MetaCloudApiGateway::PROVIDER)->where('phone_number_id', $phoneNumberId)->whereNull('deleted_at')->first();
        if (! $account) {
            Log::info('WhatsApp (Meta) webhook for a number that is not linked here.', ['phone_number_id' => $phoneNumberId]);

            return 0;
        }
        foreach ((array) ($value['statuses'] ?? []) as $status) {
            if (is_array($status)) {
                $this->status($account, $status);
            }
        }
        $names = collect((array) ($value['contacts'] ?? []))->mapWithKeys(fn ($contact) => [(string) data_get($contact, 'wa_id') => data_get($contact, 'profile.name')]);
        $imported = 0;
        foreach ((array) ($value['messages'] ?? []) as $item) {
            if (is_array($item) && $account->connection_status === 'connected' && $this->import($account, $item, $names)) {
                $imported++;
            }
        }

        return $imported;
    }

    private function import(WhatsappAccount $account, array $item, $names): bool
    {
        $waId = preg_replace('/\D+/', '', (string) ($item['from'] ?? ''));
        $providerId = (string) ($item['id'] ?? '');
        if ($waId === '' || $providerId === '') {
            return false;
        }
        [$type, $text, $mediaId, $filename] = $this->content($item);
        $occurredAt = is_numeric($item['timestamp'] ?? null) ? Carbon::createFromTimestamp((int) $item['timestamp']) : now();
        $settings = BusinessAiSetting::where('business_id', $account->business_id)
            ->where(fn ($query) => $query->where('branch_id', $account->branch_id)->orWhereNull('branch_id'))
            ->orderByRaw('branch_id IS NULL')->first();
        $aiEnabled = (bool) $settings?->auto_reply_enabled;
        $profileName = $names[$waId] ?? null;

        [$message, $conversation] = DB::transaction(function () use ($account, $item, $waId, $providerId, $type, $text, $mediaId, $filename, $occurredAt, $aiEnabled, $profileName) {
            $contact = WhatsappContact::firstOrCreate(
                ['whatsapp_account_id' => $account->id, 'wa_id' => $waId],
                ['business_id' => $account->business_id, 'profile_name' => $profileName, 'mobile' => $waId, 'last_message_at' => $occurredAt, 'is_blocked' => false, 'metadata' => ['source' => 'meta_cloud_api']]
            );
            if (filled($profileName) && $contact->profile_name !== $profileName) {
                $contact->profile_name = $profileName;
            }
            if (! $contact->last_message_at || $contact->last_message_at->lt($occurredAt)) {
                $contact->last_message_at = $occurredAt;
            }
            $contact->save();

            $conversation = WhatsappConversation::firstOrCreate(
                ['business_id' => $account->business_id, 'whatsapp_account_id' => $account->id, 'whatsapp_contact_id' => $contact->id, 'status' => 'open'],
                ['public_id' => (string) Str::ulid(), 'branch_id' => $account->branch_id, 'handling_mode' => $aiEnabled ? 'ai' : 'human', 'ai_enabled' => $aiEnabled, 'started_at' => $occurredAt, 'last_message_at' => $occurredAt]
            );
            app(CustomerLinkService::class)->linkContact((int) $contact->id);

            $message = WhatsappMessage::firstOrCreate(
                ['whatsapp_account_id' => $account->id, 'provider_message_id' => $providerId],
                [
                    'public_id' => (string) Str::ulid(), 'business_id' => $account->business_id, 'conversation_id' => $conversation->id,
                    'direction' => 'inbound', 'sender_type' => 'customer', 'message_type' => $type, 'text_body' => $text,
                    'media_id' => $mediaId, 'status' => 'received',
                    'provider_payload' => $item + ($filename ? ['_dhanode_cached_media_filename' => $filename] : []),
                ]
            );
            if ($message->wasRecentlyCreated) {
                $message->forceFill(['created_at' => $occurredAt, 'updated_at' => $occurredAt])->saveQuietly();
            }
            if (! $conversation->last_message_at || $conversation->last_message_at->lt($occurredAt)) {
                $conversation->update(['last_message_at' => $occurredAt]);
            }

            return [$message, $conversation];
        });

        if (! $message->wasRecentlyCreated) {
            return false;
        }
        if ($mediaId) {
            $this->cacheMedia($account, $message, $mediaId, $filename);
        }
        event(new WhatsAppMessageCreated($message));
        rescue(fn () => MemberNotifier::customerReplied((int) $conversation->id, $text));
        $optChoice = $type === 'text' ? app(WhatsAppOptOuts::class)->handleIncoming((int) $account->business_id, $waId, (string) $text) : null;
        if (! $optChoice && in_array($type, ['text', 'image', 'document'], true)) {
            DB::afterCommit(fn () => $this->conversations->autoReply($conversation->fresh()));
        }
        if (in_array($type, ['text', 'image', 'document'], true)) {
            DB::afterCommit(fn () => AnalyzeWhatsAppConversationLead::dispatch($conversation->id));
        }

        return true;
    }

    /** @return array{0: string, 1: ?string, 2: ?string, 3: ?string} type, text or caption, media id, file name */
    private function content(array $item): array
    {
        $type = strtolower((string) ($item['type'] ?? 'unknown'));
        if ($type === 'text') {
            return ['text', trim((string) data_get($item, 'text.body')), null, null];
        }
        if ($type === 'button') {
            return ['text', trim((string) data_get($item, 'button.text')), null, null];
        }
        if ($type === 'interactive') {
            $reply = data_get($item, 'interactive.button_reply.title') ?: data_get($item, 'interactive.list_reply.title');

            return ['text', trim((string) $reply), null, null];
        }
        if (in_array($type, ['image', 'video', 'audio', 'document', 'sticker'], true)) {
            $media = (array) ($item[$type] ?? []);
            $caption = $media['caption'] ?? ($media['filename'] ?? null);

            return [$type, filled($caption) ? trim((string) $caption) : null, data_get($media, 'id') ? (string) $media['id'] : null, $media['filename'] ?? null];
        }
        if ($type === 'location') {
            $location = (array) ($item['location'] ?? []);
            $text = trim(implode(' ', array_filter([$location['name'] ?? null, $location['address'] ?? null])))
                ?: ('Location: '.($location['latitude'] ?? '').', '.($location['longitude'] ?? ''));

            return ['location', $text, null, null];
        }
        if ($type === 'contacts') {
            $names = collect((array) ($item['contacts'] ?? []))->map(fn ($contact) => data_get($contact, 'name.formatted_name'))->filter()->implode(', ');

            return ['contacts', $names !== '' ? 'Contact: '.$names : 'Contact card', null, null];
        }

        return [$type ?: 'unknown', null, null, null];
    }

    private function cacheMedia(WhatsappAccount $account, WhatsappMessage $message, string $mediaId, ?string $filename): void
    {
        try {
            [$binary, $mime] = $this->gateway->downloadMedia($account, $mediaId);
            $extension = strtolower(pathinfo((string) $filename, PATHINFO_EXTENSION));
            if (! preg_match('/^[a-z0-9]{1,8}$/', $extension)) {
                $extension = match ($mime) {
                    'image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'video/mp4' => 'mp4', 'audio/ogg', 'audio/ogg; codecs=opus' => 'ogg',
                    'audio/mpeg' => 'mp3', 'application/pdf' => 'pdf', 'text/plain' => 'txt', default => 'bin',
                };
            }
            $path = 'whatsapp-media/'.$account->public_id.'/'.preg_replace('/[^A-Za-z0-9_-]/', '', $message->public_id).'.'.$extension;
            Storage::disk('local')->put($path, $binary);
            $message->update(['provider_payload' => array_merge($message->provider_payload ?: [], [
                '_dhanode_cached_media_path' => $path, '_dhanode_cached_media_disk' => 'local',
                '_dhanode_cached_media_mimetype' => $mime, '_dhanode_cached_media_filename' => $filename ?: basename($path),
            ])]);
        } catch (\Throwable $error) {
            Log::warning('WhatsApp (Meta) media archive pending', ['account_id' => $account->id, 'media_id' => $mediaId, 'error_class' => get_class($error)]);
        }
    }

    private function status(WhatsappAccount $account, array $status): void
    {
        $providerMessageId = (string) ($status['id'] ?? '');
        $mapped = match (strtolower((string) ($status['status'] ?? ''))) {
            'sent' => 'sent', 'delivered' => 'delivered', 'read' => 'read', 'failed' => 'failed', default => null,
        };
        if ($providerMessageId === '' || ! $mapped) {
            return;
        }
        $changes = ['status' => $mapped, 'updated_at' => now()];
        if ($mapped === 'delivered') {
            $changes['delivered_at'] = now();
        } elseif ($mapped === 'read') {
            $changes['read_at'] = now();
        } elseif ($mapped === 'failed') {
            $changes['failed_at'] = now();
            $changes['failure_code'] = (string) data_get($status, 'errors.0.code');
            $changes['failure_message'] = Str::limit((string) (data_get($status, 'errors.0.error_data.details') ?: data_get($status, 'errors.0.title')), 1000, '');
        }
        $messages = WhatsappMessage::where('whatsapp_account_id', $account->id)->where('provider_message_id', $providerMessageId)->where('direction', 'outbound')->get();
        foreach ($messages as $message) {
            // A read receipt must not go back to "delivered" when statuses arrive out of order.
            if ($message->status === 'read' && $mapped !== 'failed') {
                continue;
            }
            $message->update($changes);
            event(new WhatsAppMessageUpdated($message->fresh()));
        }
    }

    private function accountUpdate(array $value, string $field, string $wabaId): void
    {
        $query = WhatsappAccount::where('provider', MetaCloudApiGateway::PROVIDER)->whereNull('deleted_at');
        $phoneNumber = preg_replace('/\D+/', '', (string) data_get($value, 'display_phone_number'));
        $accounts = $phoneNumber !== ''
            ? $query->whereRaw("REPLACE(REPLACE(REPLACE(display_phone_number, '+', ''), ' ', ''), '-', '') = ?", [$phoneNumber])->get()
            : ($wabaId !== '' ? $query->where('waba_id', $wabaId)->get() : collect());
        foreach ($accounts as $account) {
            $settings = $account->settings ?: [];
            $changes = [];
            if ($field === 'phone_number_quality_update') {
                $settings['quality_event'] = strtolower((string) data_get($value, 'event'));
                $changes['messaging_limit'] = (string) (data_get($value, 'current_limit') ?: $account->messaging_limit);
            }
            if ($field === 'account_review_update') {
                $settings['account_review_status'] = strtolower((string) data_get($value, 'decision'));
            }
            if ($field === 'account_update') {
                $settings['account_event'] = strtolower((string) data_get($value, 'event'));
                if (in_array(strtolower((string) data_get($value, 'event')), ['disabled_update', 'account_deleted'], true)) {
                    $changes['connection_status'] = 'disconnected';
                    $changes['disconnected_at'] = now();
                }
            }
            if ($field === 'business_capability_update') {
                $settings['max_daily_conversation_per_phone'] = data_get($value, 'max_daily_conversation_per_phone');
            }
            $settings['last_account_event_at'] = now()->toIso8601String();
            $account->update($changes + ['settings' => $settings]);
        }
    }
}
