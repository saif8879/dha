<?php

namespace App\Services\WhatsApp;

use App\Events\WhatsAppMessageUpdated;
use App\Models\WhatsappAccount;
use App\Models\WhatsappMessage;
use App\Models\WhatsappWebhookEvent;
use Illuminate\Http\Request;

class EvolutionWebhookService
{
    public function __construct(
        private EvolutionMessageImporter $importer,
        private EvolutionAccountStatusService $accountStatuses,
    ) {}

    public function handle(Request $request): array
    {
        $configured = (string) config('services.evolution.webhook_secret');
        abort_if($configured === '', 503, 'Evolution webhook is not configured.');
        $provided = (string) ($request->header('X-Evolution-Webhook-Secret') ?: $request->query('secret'));
        abort_unless(hash_equals($configured, $provided), 401, 'Invalid webhook secret.');
        $payload = $request->validate(['event' => ['required', 'string', 'max:100'], 'instance' => ['required', 'string', 'max:190'], 'data' => ['required', 'array']]);
        $eventId = hash('sha256', strtolower($payload['event']).'|'.$request->getContent());
        if (WhatsappWebhookEvent::where('provider', 'evolution')->where('event_id', $eventId)->exists()) {
            return ['duplicate' => true, 'event_id' => $eventId];
        }$event = WhatsappWebhookEvent::create(['provider' => 'evolution', 'event_id' => $eventId, 'event_type' => $payload['event'], 'signature_valid' => true, 'payload' => $payload, 'processing_status' => 'processing', 'attempts' => 1]);
        try {
            $type = str_replace(['-', '_'], '.', strtolower($payload['event']));
            if (in_array($type, ['messages.upsert', 'messages.set'], true)) {
                $this->messages($payload, $type === 'messages.upsert');
            } elseif ($type === 'messages.update') {
                $this->statusUpdate($payload);
            } elseif ($type === 'connection.update') {
                $this->accountStatuses->updateFromWebhook($payload['instance'], $payload['data']);
            }$event->update(['processing_status' => 'processed', 'processed_at' => now()]);

            return ['accepted' => true, 'event_id' => $eventId];
        } catch (\Throwable $e) {
            $event->update(['processing_status' => 'failed', 'error_message' => $e->getMessage()]);
            throw $e;
        }
    }

    private function messages(array $payload, bool $allowAutoReply): void
    {
        $account = WhatsappAccount::where('provider', 'evolution')
            ->where(fn ($q) => $q->where('waba_id', $payload['instance'])->orWhere('settings->instance_name', $payload['instance']))
            ->where('connection_status', 'connected')
            ->firstOrFail();
        $items = array_is_list($payload['data']) ? $payload['data'] : [$payload['data']];
        $this->importer->import($account, $items, $allowAutoReply);
    }

    private function statusUpdate(array $payload): void
    {
        $providerMessageId = (string) data_get($payload, 'data.key.id');
        $raw = strtolower((string) (data_get($payload, 'data.status') ?: data_get($payload, 'data.update.status')));
        if ($providerMessageId === '') {
            return;
        }
        $status = match ($raw) {
            'read', 'played', '4' => 'read',
            'delivery_ack', 'delivered', '3' => 'delivered',
            'server_ack', 'sent', '2' => 'sent',
            'error', 'failed' => 'failed',
            default => null,
        };
        if (! $status) {
            return;
        }
        $changes = ['status' => $status, 'updated_at' => now()];
        if ($status === 'read') {
            $changes['read_at'] = now();
        }
        if ($status === 'delivered') {
            $changes['delivered_at'] = now();
        }
        if ($status === 'failed') {
            $changes['failed_at'] = now();
        }
        $messages = WhatsappMessage::where('provider_message_id', $providerMessageId)
            ->where('direction', 'outbound')
            ->whereHas('whatsappAccount', function ($accounts) use ($payload): void {
                $accounts->where('provider', 'evolution')
                    ->where(fn ($query) => $query->where('waba_id', $payload['instance'])
                        ->orWhere('settings->instance_name', $payload['instance']));
            })->get();
        foreach ($messages as $message) {
            $message->update($changes);
            event(new WhatsAppMessageUpdated($message->fresh()));
        }
    }
}
