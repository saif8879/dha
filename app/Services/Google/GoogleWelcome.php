<?php

namespace App\Services\Google;

use App\Models\BusinessAiSetting;
use App\Models\GoogleSyncSource;
use App\Models\LeadFollowup;
use App\Models\WhatsappAccount;
use App\Models\WhatsappContact;
use App\Models\WhatsappConversation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class GoogleWelcome
{
    /** Re-check consent, destination, business and message at delivery time. */
    public function conversation(LeadFollowup $followup, object $lead): ?WhatsappConversation
    {
        $source = GoogleSyncSource::where('business_id', $lead->business_id)
            ->where('public_id', data_get(json_decode($lead->metadata, true), 'google_source'))->first();
        if (! $source?->connection || ! GoogleSync::authorized($source->connection)
            || $followup->request_key !== 'google:'.$lead->id.':'.($source->options['revision'] ?? '')
            || $source->connection->branch_id != $lead->branch_id || $source->connection->connected_by != $followup->assigned_to
            || $followup->business_id != $lead->business_id || ($source->options['message'] ?? null) !== $followup->auto_reply_message) {
            return null;
        }
        $account = WhatsappAccount::where('public_id', $source->options['whatsapp'] ?? null)
            ->where('business_id', $lead->business_id)->where('branch_id', $lead->branch_id)
            ->where('connection_status', 'connected')->where('provider', 'evolution')->first();
        $allowed = DB::table('customers')->where('business_id', $lead->business_id)->where('id', $lead->customer_id)
            ->whereNull('deleted_at')->where('mobile', $lead->mobile)->where('mobile_country_code', $lead->mobile_country_code)
            ->where('whatsapp_opt_in', true)->whereNull('whatsapp_opt_out_at')->exists();
        if (! $account || ! $allowed) {
            return null;
        }
        $phone = ltrim($lead->mobile_country_code, '+').$lead->mobile;
        $contact = WhatsappContact::firstOrCreate(['whatsapp_account_id' => $account->id, 'wa_id' => $phone], [
            'business_id' => $lead->business_id, 'customer_id' => $lead->customer_id, 'lead_id' => $lead->id,
            'profile_name' => $lead->first_name, 'mobile' => $phone, 'is_blocked' => false,
        ]);
        if ($contact->is_blocked || $contact->business_id != $lead->business_id || $contact->mobile !== $phone
            || ($contact->customer_id && $contact->customer_id != $lead->customer_id)
            || ($contact->lead_id && $contact->lead_id != $lead->id)) {
            return null;
        }
        $ai = (bool) BusinessAiSetting::where('business_id', $lead->business_id)
            ->where(fn ($q) => $q->where('branch_id', $lead->branch_id)->orWhereNull('branch_id'))
            ->orderByRaw('branch_id IS NULL')->value('auto_reply_enabled');
        $chat = WhatsappConversation::firstOrCreate([
            'business_id' => $lead->business_id, 'whatsapp_account_id' => $account->id,
            'whatsapp_contact_id' => $contact->id, 'status' => 'open',
        ], [
            'public_id' => (string) Str::ulid(), 'branch_id' => $lead->branch_id, 'customer_id' => $lead->customer_id,
            'lead_id' => $lead->id, 'started_at' => now(), 'handling_mode' => $ai ? 'ai' : 'human', 'ai_enabled' => $ai,
        ]);

        if ($chat->branch_id != $lead->branch_id || ($chat->lead_id && $chat->lead_id != $lead->id)
            || ($chat->customer_id && $chat->customer_id != $lead->customer_id)) {
            return null;
        }
        $contact->update(['customer_id' => $lead->customer_id, 'lead_id' => $lead->id]);
        $chat->update(['customer_id' => $lead->customer_id, 'lead_id' => $lead->id]);

        return $chat;
    }
}
