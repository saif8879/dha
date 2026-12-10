<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\MsgKingIntegration;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class MsgKingWebhookController extends Controller
{
    public function __invoke(Request $request)
    {
        $eventId = (string) $request->header('X-MessageKing-Event-Id');
        $timestamp = (string) $request->header('X-MessageKing-Timestamp');
        $signature = strtolower((string) $request->header('X-MessageKing-Signature'));
        abort_if($eventId === '' || $timestamp === '' || $signature === '', 401, 'Missing MsgKing signature headers.');
        $providerTime = ctype_digit($timestamp) ? Carbon::createFromTimestamp((int) $timestamp) : Carbon::parse($timestamp);
        abort_if(abs(now()->diffInSeconds($providerTime, false)) > (int) config('services.msgking.webhook_tolerance', 300), 401, 'Expired MsgKing webhook timestamp.');

        $raw = $request->getContent();
        $payload = $request->json()->all();
        $wabaId = (string) (data_get($payload, 'waba_id') ?: data_get($payload, 'data.waba_id') ?: '');
        $integration = MsgKingIntegration::where('status', 'active')->get()->first(function (MsgKingIntegration $candidate) use ($timestamp, $raw, $signature, $wabaId): bool {
            $secret = $candidate->webhookSecret();
            $allowed = $candidate->allowed_waba_ids ?: [];
            if (! $secret || ($wabaId !== '' && ! in_array($wabaId, $allowed, true))) {
                return false;
            }

            return hash_equals(hash_hmac('sha256', $timestamp.'.'.$raw, $secret), $signature);
        });
        abort_unless($integration, 401, 'Invalid MsgKing webhook signature.');

        DB::table('msgking_webhook_events')->insertOrIgnore([
            'business_id' => $integration->business_id,
            'event_id' => $eventId,
            'event_type' => (string) (data_get($payload, 'event') ?: data_get($payload, 'type') ?: 'unknown'),
            'waba_id' => $wabaId ?: null,
            'provider_timestamp' => $providerTime,
            'payload' => json_encode($payload),
            'received_at' => now(),
            'processed_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json(['received' => true]);
    }
}
