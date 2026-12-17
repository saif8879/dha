<?php

namespace App\Services\WebParity;

use App\Services\Crm\LeadVisibility;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Meta, automation and integration lists of the business panel. They show only what is saved for this
 * business, never a password, token or signing secret, and say so when a feature does not run yet.
 */
class ConnectionRecordsService
{
    use ListsSavedRecords;

    public function adAccounts(int $businessId): View
    {
        $rows = DB::table('ad_accounts')->where('business_id', $businessId)->orderByDesc('id')
            ->select('id', 'name', 'provider_ad_account_id', 'currency', 'timezone', 'status')->paginate(20)
            ->through(fn ($row) => $this->labels($row, ['status']));

        return $this->page('Facebook ad accounts', 'Ad accounts connected to this business.', $rows,
            ['name' => 'Ad account', 'provider_ad_account_id' => 'Account ID', 'currency' => 'Currency', 'timezone' => 'Time zone', 'status' => 'Status'],
            ['Connect Facebook' => route('admin.meta-ads.connect-facebook-instagram'), 'Campaigns' => route('admin.meta-ads.campaign-list'), 'Connected pages' => route('admin.meta-ads.social-accounts'), 'Ad results' => route('admin.meta-ads.ads-insights-dashboard')]);
    }

    public function adCreatives(int $businessId): View
    {
        $rows = DB::table('ad_creatives')->where('business_id', $businessId)->orderByDesc('id')
            ->select('id', 'name', 'headline', 'call_to_action', 'destination_url', 'created_at')->paginate(20)
            ->through(fn ($row) => $this->labels($this->dates($row, ['created_at']), ['call_to_action']));

        return $this->page('Meta Ad Creatives', 'Ad texts saved in your campaigns.', $rows,
            ['name' => 'Creative', 'headline' => 'Headline', 'call_to_action' => 'Button', 'destination_url' => 'Opens', 'created_at' => 'Saved on'],
            ['Campaigns' => route('admin.meta-ads.campaign-list')]);
    }

    public function leadForms(int $businessId): View
    {
        $rows = $this->inBranch(DB::table('ad_lead_forms')->leftJoin('branches', 'branches.id', '=', 'ad_lead_forms.branch_id')
            ->where('ad_lead_forms.business_id', $businessId), 'ad_lead_forms.branch_id')->orderByDesc('ad_lead_forms.id')
            ->select('ad_lead_forms.id', 'ad_lead_forms.name', 'ad_lead_forms.provider_form_id', 'branches.name as branch_name', 'ad_lead_forms.status', 'ad_lead_forms.last_synced_at')->paginate(20)
            ->through(function ($row) {
                $row->branch_name ??= 'Whole business';

                return $this->labels($this->dates($row, ['last_synced_at']), ['status']);
            });

        // These are the questions MetaLeadIngestionService copies to the lead.
        return $this->page('Meta Lead Forms', 'Facebook and Instagram lead forms linked to this business.', $rows,
            ['name' => 'Form', 'provider_form_id' => 'Form ID', 'branch_name' => 'Leads go to', 'status' => 'Status', 'last_synced_at' => 'Last synced'],
            ['Lead events' => route('admin.meta-ads.ad-lead-events')],
            'A form fills the name, email, phone number and message of the lead. Other answers are kept with the lead. Forms cannot be added or changed on this page yet.');
    }

    public function leadEvents(Request $request, int $businessId): View
    {
        $rows = DB::table('ad_lead_events')->where('business_id', $businessId)->orderByDesc('id')
            ->select('id', 'provider_form_id', 'lead_id', 'processing_status', 'received_at', 'error_message')->paginate(20);
        $forms = DB::table('ad_lead_forms')->where('business_id', $businessId)->whereIn('provider_form_id', $rows->pluck('provider_form_id')->filter())->pluck('name', 'provider_form_id');
        // An employee sees the same leads here as in Leads CRM, and no others.
        $leads = app(LeadVisibility::class)->apply(DB::table('leads')->whereNull('leads.deleted_at')->whereIn('leads.id', $rows->pluck('lead_id')->filter()), $request, $businessId)
            ->get(['leads.id', 'leads.first_name', 'leads.last_name'])->keyBy('id');
        $rows->through(function ($row) use ($forms, $leads) {
            $row->form_name = $forms[$row->provider_form_id] ?? $row->provider_form_id;
            $lead = $leads[$row->lead_id] ?? null;
            $row->lead_name = $lead ? trim($lead->first_name.' '.$lead->last_name) : ($row->lead_id ? 'Not available to you' : 'No lead created');
            $row->error_message = $row->error_message ?: 'None';

            return $this->labels($this->dates($row, ['received_at']), ['processing_status']);
        });

        return $this->page('Meta Lead Events', 'Leads received from your Facebook and Instagram lead forms.', $rows,
            ['received_at' => 'Received', 'form_name' => 'Form', 'lead_name' => 'Lead', 'processing_status' => 'Result', 'error_message' => 'Problem'],
            ['Open Leads CRM' => route('admin.leads.lead-list')]);
    }

    public function automationRules(int $businessId): View
    {
        $rows = $this->inBranch(DB::table('whatsapp_automation_rules')->where('business_id', $businessId), 'branch_id')->orderByDesc('priority')->orderByDesc('id')
            ->select('id', 'name', 'trigger_type', 'priority', 'is_active', 'created_at')->paginate(20)
            ->through(function ($row) {
                $row->is_active = filter_var($row->is_active, FILTER_VALIDATE_BOOLEAN) ? 'On' : 'Off';

                return $this->labels($this->dates($row, ['created_at']), ['trigger_type']);
            });

        return $this->page('WhatsApp Automation Rules', 'Rules saved for this business.', $rows,
            ['name' => 'Rule', 'trigger_type' => 'Starts when', 'priority' => 'Priority', 'is_active' => 'Setting', 'created_at' => 'Saved on'],
            ['Open WhatsApp inbox' => route('admin.whatsapp.whatsapp-inbox')],
            'Saved rules do not send messages yet. Automatic replies come from your trained AI, which you switch on or off in the WhatsApp inbox.');
    }

    /** Everything that is really connected: WhatsApp numbers, Meta accounts and other saved apps. */
    public function connections(int $businessId): View
    {
        // The same numbers as the WhatsApp Numbers page: connected ones only. A QR scan that was started
        // and never finished, or a number that was disconnected, is not a connected app.
        $whatsapp = $this->inBranch(DB::table('whatsapp_accounts')->where('business_id', $businessId)->whereNull('deleted_at')->where('connection_status', 'connected'), 'branch_id')->orderByDesc('id')
            ->get(['display_phone_number', 'business_account_name', 'connection_status', 'connected_at'])
            ->map(fn ($row) => (object) ['app' => 'WhatsApp', 'account' => $row->display_phone_number ?: $row->business_account_name, 'status' => $row->connection_status, 'connected_at' => $row->connected_at]);
        $social = DB::table('social_accounts')->where('business_id', $businessId)->orderByDesc('id')->get(['provider', 'account_name', 'status', 'connected_at'])
            ->map(fn ($row) => (object) ['app' => $row->provider === 'meta' ? 'Facebook and Instagram' : Str::headline((string) $row->provider), 'account' => $row->account_name, 'status' => $row->status, 'connected_at' => $row->connected_at]);
        // LinkedIn has its own tables (no tokens are read here: only name, state and date).
        $linkedin = DB::table('linkedin_connections')->where('business_id', $businessId)->where('status', '!=', 'disconnected')->orderByDesc('id')->get(['name', 'status', 'created_at'])
            ->map(fn ($row) => (object) ['app' => 'LinkedIn', 'account' => $row->name, 'status' => $row->status, 'connected_at' => $row->created_at]);
        $social = $social->concat($linkedin);
        $youtube = DB::table('youtube_connections')->where('business_id', $businessId)
            ->where('user_id', auth()->id())->where('status', 'connected')
            ->get(['channel_title', 'status', 'created_at'])
            ->map(fn ($row) => (object) ['app' => 'YouTube', 'account' => $row->channel_title, 'status' => $row->status, 'connected_at' => $row->created_at]);
        $social = $social->concat($youtube);
        $other = $this->inBranch(DB::table('integration_connections')->where('business_id', $businessId), 'branch_id')->orderByDesc('id')->get(['provider', 'connection_name', 'status', 'connected_at'])
            ->map(fn ($row) => (object) ['app' => Str::headline((string) $row->provider), 'account' => $row->connection_name, 'status' => $row->status, 'connected_at' => $row->connected_at]);

        $admin = app(\App\Services\Auth\RbacService::class)->isBusinessAdmin(auth()->id(), $businessId);

        return $this->page('Settings', 'Connected apps: the apps and accounts linked to this business.',
            $whatsapp->concat($social)->concat($other)->map(fn ($row) => $this->labels($this->dates($row, ['connected_at']), ['status']))->values(),
            ['app' => 'App', 'account' => 'Account', 'status' => 'Status', 'connected_at' => 'Connected on'],
            ['Connect an app' => route('admin.integrations-system.connect-integration')]
            + ($admin ? ['Lead capture' => route('admin.integrations-system.connect-integration').'#lead-capture', 'Google imports' => route('google.sync.index')] : []));
    }

    public function webhooks(int $businessId): View
    {
        $rows = DB::table('webhook_endpoints')->where('business_id', $businessId)->orderByDesc('id')
            ->select('id', 'name', 'url', 'events', 'is_active', 'last_success_at', 'last_failure_at')->paginate(20)
            ->through(function ($row) {
                $row->url = $this->address($row->url);
                $row->events = implode(', ', array_filter((array) json_decode((string) $row->events, true), 'is_string')) ?: null;
                $row->is_active = filter_var($row->is_active, FILTER_VALIDATE_BOOLEAN) ? 'On' : 'Off';

                return $this->dates($row, ['last_success_at', 'last_failure_at']);
            });

        return $this->page('Outgoing Webhooks', 'Web addresses saved to receive events of this business.', $rows,
            ['name' => 'Name', 'url' => 'Address', 'events' => 'Events', 'is_active' => 'Setting', 'last_success_at' => 'Last success', 'last_failure_at' => 'Last failure'],
            ['Deliveries' => route('admin.integrations-system.webhook-deliveries')], 'Dhanode does not send outgoing webhooks yet, so addresses cannot be added here.');
    }

    public function deliveries(int $businessId): View
    {
        $rows = DB::table('webhook_deliveries')->join('webhook_endpoints', 'webhook_endpoints.id', '=', 'webhook_deliveries.webhook_endpoint_id')
            ->where('webhook_endpoints.business_id', $businessId)->orderByDesc('webhook_deliveries.id')
            ->select('webhook_deliveries.id', 'webhook_deliveries.created_at', 'webhook_endpoints.url', 'webhook_deliveries.event_type', 'webhook_deliveries.status', 'webhook_deliveries.response_code', 'webhook_deliveries.attempts')->paginate(20)
            ->through(function ($row) {
                $row->url = $this->address($row->url);

                return $this->labels($this->dates($row, ['created_at']), ['status']);
            });

        return $this->page('Webhook Deliveries', 'Events sent to your web addresses.', $rows,
            ['created_at' => 'Sent', 'url' => 'Address', 'event_type' => 'Event', 'status' => 'Result', 'response_code' => 'Answer code', 'attempts' => 'Attempts'],
            ['Outgoing webhooks' => route('admin.integrations-system.outgoing-webhooks')], 'Dhanode does not send outgoing webhooks yet.');
    }

    /** A webhook address can hold a login or a key. Only the place it points to is shown. */
    private function address(?string $url): ?string
    {
        $parts = parse_url((string) $url);

        return empty($parts['host']) ? null : ($parts['scheme'] ?? 'https').'://'.$parts['host'].(isset($parts['port']) ? ':'.$parts['port'] : '').(filled(trim($parts['path'] ?? '', '/')) ? '/…' : '');
    }
}
