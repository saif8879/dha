<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\MsgKingIntegration;
use App\Services\WhatsApp\MsgKingApiGateway;
use App\Services\WhatsApp\MsgKingDeliveryUpdates;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class MsgKingWebhookController extends Controller
{
    public function __invoke(Request $request, MsgKingApiGateway $gateway, MsgKingDeliveryUpdates $updates)
    {
        $eventId = (string) $request->header('X-MessageKing-Event-Id');
        $timestamp = (string) $request->header('X-MessageKing-Timestamp');
        $signature = strtolower((string) $request->header('X-MessageKing-Signature'));
        abort_if($eventId === '' || $timestamp === '' || $signature === '', 401, 'Missing MsgKing signature headers.');
        $providerTime = ctype_digit($timestamp) ? Carbon::createFromTimestamp((int) $timestamp) : Carbon::parse($timestamp);
        abort_if(abs(now()->diffInSeconds($providerTime, false)) > (int) config('services.msgking.webhook_tolerance', 300), 401, 'Expired MsgKing webhook timestamp.');

        $raw = $request->getContent();
        $payload = $request->json()->all();
        $wabaId = (string) (data_get($payload, 'waba.id') ?: data_get($payload, 'waba_id') ?: data_get($payload, 'data.waba_id') ?: '');
        $validSignature = static fn (?string $secret): bool => filled($secret)
            && hash_equals(hash_hmac('sha256', $timestamp.'.'.$raw, $secret), $signature);
        if (filled(config('services.msgking.business_public_id'))) {
            $businessId = $gateway->environmentBusinessId();
            abort_unless($businessId && in_array($wabaId, $gateway->allowedWabas($businessId), true)
                && $validSignature(config('services.msgking.webhook_secret')), 401, 'Invalid MsgKing webhook signature.');
        } else {
            $serverSecret = config('services.msgking.webhook_secret');
            $integration = MsgKingIntegration::where('status', 'active')->get()->first(function (MsgKingIntegration $candidate) use ($wabaId, $validSignature, $serverSecret): bool {
                $listed = in_array($wabaId, array_map('strval', $candidate->allowed_waba_ids ?: []), true);

                // The business's own secret; or the server's shared secret, but only for an event naming one of
                // the business's accounts, since that secret alone cannot tell businesses apart.
                return (($wabaId === '' || $listed) && $validSignature($candidate->webhookSecret()))
                    || ($listed && $validSignature($serverSecret));
            });
            abort_unless($integration, 401, 'Invalid MsgKing webhook signature.');
            $businessId = $integration->business_id;
        }

        // Saving the event and updating the report happen together: if the update fails, the service sends the
        // event again and it is not mistaken for a repeat.
        DB::transaction(function () use ($updates, $businessId, $eventId, $payload, $wabaId, $providerTime): void {
            $inserted = DB::table('msgking_webhook_events')->insertOrIgnore([
                'business_id' => $businessId,
                'event_id' => $eventId,
                'event_type' => (string) (data_get($payload, 'event_type') ?: data_get($payload, 'event') ?: data_get($payload, 'type') ?: 'unknown'),
                'waba_id' => $wabaId ?: null,
                'provider_timestamp' => $providerTime,
                'payload' => json_encode($payload),
                'received_at' => now(),
                'processed_at' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            // A repeat of an event already received changes nothing.
            if ($inserted && $updates->apply($businessId, $payload, $providerTime) > 0) {
                DB::table('msgking_webhook_events')->where('event_id', $eventId)->update(['processed_at' => now()]);
            }
        });

        return response()->json(['received' => true]);
    }
}
