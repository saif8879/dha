<?php

namespace App\Services\WhatsApp;

use App\Models\MsgKingBulkCampaign;
use App\Models\MsgKingBulkRecipient;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Throwable;

/**
 * Turns a WhatsApp Broadcast delivery update ("delivered", "read", "failed") into the matching recipient's report row.
 *
 * The service's callback format is not in its client guide, so both shapes seen so far are read:
 * one status per callback ({"event": "message.status", "data": {"message_id": "...", "status": "delivered"}}) and
 * WhatsApp's own list of statuses ({"statuses": [{"id": "...", "status": "read", "timestamp": "..."}]},
 * also inside "entry.*.changes.*.value").
 */
class MsgKingDeliveryUpdates
{
    /** A message only moves forward: delivered, then read. A late "delivered" never undoes "read". */
    private const STEP = ['delivered' => 1, 'read' => 2];

    /** Applies every status in the callback to this business's recipients. Returns how many recipients changed. */
    public function apply(int $businessId, array $payload, CarbonInterface $receivedAt): int
    {
        $changed = 0;
        $campaigns = [];
        foreach ($this->statuses($payload) as $update) {
            $recipient = MsgKingBulkRecipient::query()
                ->where('provider_message_id', $update['message_id'])
                ->whereHas('campaign', fn ($campaign) => $campaign->where('business_id', $businessId))
                ->first();
            // Saved dates are not converted between time zones, so every time is put in the app's own zone first.
            $at = Carbon::instance($update['at'] ?? $receivedAt)->setTimezone(config('app.timezone'));
            if (! $recipient || ! $this->applyTo($recipient, $update, $at)) {
                continue;
            }
            $changed++;
            $campaigns[$recipient->campaign_id] = $update['status'] === 'failed'
                ? $recipient->error
                : ($campaigns[$recipient->campaign_id] ?? null);
        }
        foreach ($campaigns as $campaignId => $error) {
            MsgKingBulkCampaign::refreshCounts($campaignId, $error);
        }

        return $changed;
    }

    /** @return list<array{message_id: string, status: string, at: ?Carbon, error: ?string}> */
    public function statuses(array $payload): array
    {
        $items = [];
        foreach (['statuses', 'data.statuses'] as $path) {
            $items = [...$items, ...$this->list(data_get($payload, $path))];
        }
        foreach ($this->list(data_get($payload, 'entry')) as $entry) {
            foreach ($this->list($entry['changes'] ?? null) as $change) {
                $items = [...$items, ...$this->list(data_get($change, 'value.statuses'))];
            }
        }

        $updates = [];
        foreach ($items as $item) {
            $updates[] = $this->update(
                $this->first($item, ['id', 'message_id', 'wamid']),
                $this->first($item, ['status']),
                $item['timestamp'] ?? null,
                $this->first($item, ['errors.0.title', 'errors.0.message', 'errors.0.error_data.details', 'error.message', 'reason']),
            );
        }
        if ($items === []) {
            $event = (string) $this->first($payload, ['event_type', 'event', 'type']);
            $updates[] = $this->update(
                $this->first($payload, ['data.message_id', 'message_id', 'data.message.id', 'message.id', 'data.message.message_id', 'message.message_id', 'data.wamid', 'wamid']),
                // An event named for its status, such as "message.delivered", may carry no status field.
                $this->first($payload, ['data.status', 'status', 'data.message.status', 'message.status']) ?? Str::afterLast(str_replace('_', '.', $event), '.'),
                data_get($payload, 'data.timestamp', data_get($payload, 'timestamp')),
                $this->first($payload, ['data.error.message', 'error.message', 'data.errors.0.title', 'errors.0.title', 'data.errors.0.message', 'errors.0.message', 'data.reason', 'reason', 'data.error', 'error']),
            );
        }

        return array_values(array_filter($updates));
    }

    private function applyTo(MsgKingBulkRecipient $recipient, array $update, CarbonInterface $at): bool
    {
        // Only a message WhatsApp accepted can be delivered, read or fail on the way.
        if ($recipient->status !== 'sent') {
            return false;
        }
        $current = $recipient->delivery_status;
        if ($update['status'] === 'failed') {
            if ($current !== null) {
                return false;
            }
            $reason = $update['error'] ? MsgKingApiGateway::withoutServiceName($update['error']) : '';
            $recipient->update([
                'status' => 'failed',
                'delivery_status' => 'failed',
                'error' => Str::limit('WhatsApp could not deliver this message.'.($reason !== '' ? ' ('.$reason.')' : ''), 2000, ''),
            ]);

            return true;
        }
        if ($current === 'failed' || (self::STEP[$current] ?? 0) >= self::STEP[$update['status']]) {
            return false;
        }
        $recipient->update(array_filter([
            'delivery_status' => $update['status'],
            'delivered_at' => $recipient->delivered_at ?? $at,
            'read_at' => $update['status'] === 'read' ? $at : null,
        ]));

        return true;
    }

    private function update(mixed $messageId, mixed $status, mixed $time, mixed $error): ?array
    {
        $status = match (strtolower(trim(is_scalar($status) ? (string) $status : ''))) {
            'delivered' => 'delivered',
            'read', 'seen', 'viewed' => 'read',
            'failed', 'undelivered', 'undeliverable', 'rejected', 'error' => 'failed',
            default => null,
        };
        $messageId = is_scalar($messageId) ? trim((string) $messageId) : '';
        if ($status === null || $messageId === '') {
            return null;
        }

        return ['message_id' => $messageId, 'status' => $status, 'at' => $this->time($time), 'error' => is_scalar($error) ? (string) $error : null];
    }

    private function time(mixed $value): ?Carbon
    {
        if (is_int($value) || (is_string($value) && ctype_digit($value))) {
            return Carbon::createFromTimestamp((int) $value);
        }
        if (! is_string($value) || trim($value) === '') {
            return null;
        }
        try {
            return Carbon::parse($value);
        } catch (Throwable) {
            return null;
        }
    }

    private function first(mixed $source, array $paths): mixed
    {
        foreach ($paths as $path) {
            $value = data_get($source, $path);
            if (is_scalar($value) && trim((string) $value) !== '') {
                return $value;
            }
        }

        return null;
    }

    private function list(mixed $value): array
    {
        return is_array($value) && array_is_list($value) ? array_values(array_filter($value, 'is_array')) : [];
    }
}
