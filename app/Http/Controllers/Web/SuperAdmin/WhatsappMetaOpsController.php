<?php

namespace App\Http\Controllers\Web\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Services\WebParity\ListsPlatformRecords;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/** WhatsApp and Meta records of all businesses. Tokens, secrets and customer messages are never read here. */
class WhatsappMetaOpsController extends Controller
{
    use ListsPlatformRecords;

    // 233: WhatsApp Accounts Monitor
    public function accountsMonitor(): RedirectResponse
    {
        return redirect()->route('platform-admin.whatsapp.index');
    }

    // 234: WhatsApp Message Volume
    public function messageVolume()
    {
        $base = DB::table('whatsapp_messages')->where('direction', 'outbound')->whereDate('created_at', today());
        $sent = (clone $base)->whereNotNull('sent_at')->count();
        $delivered = (clone $base)->whereNotNull('delivered_at')->count();
        $read = (clone $base)->whereNotNull('read_at')->count();

        return view('admin.live-records', [
            'reportLayout' => 'layouts.super-admin', 'reportTitle' => 'WhatsApp Message Volume',
            'reportMetrics' => ['Sent today' => $sent, 'Delivered today' => $delivered, 'Read today' => $read, 'Failed today' => (clone $base)->whereNotNull('failed_at')->count()],
            'reportRows' => $base->select('id', 'business_id', 'message_type', 'status', 'sent_at', 'delivered_at', 'read_at')->latest('id')->paginate(20),
            'reportColumns' => ['business_id' => 'Business ID', 'message_type' => 'Type', 'status' => 'Status', 'sent_at' => 'Sent', 'delivered_at' => 'Delivered', 'read_at' => 'Read'],
            'reportNote' => 'Today’s outbound messages, based on recorded timestamps. Missing delivery/read receipts are not assumed successful.',
        ]);
    }

    // 235: Webhook Event Failures
    public function webhookFailures()
    {
        $base = DB::table('whatsapp_webhook_events')->where('processing_status', 'failed');

        return view('admin.live-records', ['reportLayout' => 'layouts.super-admin', 'reportTitle' => 'Webhook Event Failures',
            'reportMetrics' => ['Failed events' => (clone $base)->count()],
            'reportRows' => $base->select('id', 'provider', 'event_type', 'attempts', 'created_at')->latest('id')->paginate(20),
            'reportColumns' => ['provider' => 'Provider', 'event_type' => 'Event', 'attempts' => 'Attempts', 'created_at' => 'Received'],
            'reportNote' => 'Provider payloads and credentials are not displayed in this report.']);
    }

    // 236: Template Monitor
    public function templateMonitor(): View
    {
        $rows = DB::table('whatsapp_templates')->leftJoin('businesses', 'businesses.id', '=', 'whatsapp_templates.business_id')->orderByDesc('whatsapp_templates.id')
            ->select('whatsapp_templates.id', 'whatsapp_templates.name', 'businesses.name as business_name', 'whatsapp_templates.category', 'whatsapp_templates.language_code', 'whatsapp_templates.status', 'whatsapp_templates.rejection_reason', 'whatsapp_templates.last_synced_at')->paginate(20)
            ->through(function ($row) {
                $row->rejection_reason = $row->rejection_reason ?: 'None';

                return $this->labels($this->dates($row, ['last_synced_at']), ['category', 'status']);
            });

        return $this->platformPage('WhatsApp Templates', 'Message templates saved for all businesses.', $rows,
            ['name' => 'Template', 'business_name' => 'Business', 'category' => 'Category', 'language_code' => 'Language', 'status' => 'Meta status', 'rejection_reason' => 'Reason for rejection', 'last_synced_at' => 'Last synced'],
            ['WhatsApp connections' => route('super-admin.whatsapp-meta-ops.provider-health')]);
    }

    // 237: Automation Monitor
    public function automationMonitor(): View
    {
        $rules = DB::table('whatsapp_automation_rules');
        $rows = (clone $rules)->leftJoin('businesses', 'businesses.id', '=', 'whatsapp_automation_rules.business_id')->orderByDesc('whatsapp_automation_rules.id')
            ->select('whatsapp_automation_rules.id', 'whatsapp_automation_rules.name', 'businesses.name as business_name', 'whatsapp_automation_rules.trigger_type', 'whatsapp_automation_rules.is_active', 'whatsapp_automation_rules.created_at')->paginate(20)
            ->through(function ($row) {
                $row->is_active = filter_var($row->is_active, FILTER_VALIDATE_BOOLEAN) ? 'On' : 'Off';

                return $this->labels($this->dates($row, ['created_at']), ['trigger_type']);
            });

        return $this->platformPage('WhatsApp Automation', 'Automatic replies and the rules saved for all businesses.', $rows,
            ['name' => 'Rule', 'business_name' => 'Business', 'trigger_type' => 'Starts when', 'is_active' => 'Setting', 'created_at' => 'Saved on'],
            ['WhatsApp connections' => route('super-admin.whatsapp-meta-ops.provider-health')],
            'Automatic replies come from the trained AI of each business. Saved rules do not send messages yet.',
            ['AI replies today' => DB::table('whatsapp_messages')->where('direction', 'outbound')->whereNotNull('ai_generation_id')->whereDate('created_at', today())->count(), 'Saved rules' => (clone $rules)->count()]);
    }

    // 238: Social Accounts Monitor
    public function socialAccountsMonitor(): View
    {
        $rows = DB::table('social_accounts')->leftJoin('businesses', 'businesses.id', '=', 'social_accounts.business_id')->orderByDesc('social_accounts.id')
            ->select('social_accounts.id', 'social_accounts.account_name', 'businesses.name as business_name', 'social_accounts.provider_account_id', 'social_accounts.status', 'social_accounts.token_expires_at', 'social_accounts.connected_at')->paginate(20)
            ->through(fn ($row) => $this->labels($this->dates($this->access($row), ['connected_at']), ['status']));

        return $this->platformPage('Connected Meta Accounts', 'Facebook and Instagram accounts connected by all businesses.', $rows,
            ['account_name' => 'Account', 'business_name' => 'Business', 'provider_account_id' => 'Account ID', 'status' => 'Status', 'access' => 'Meta access', 'connected_at' => 'Connected on'],
            ['Ad accounts' => route('super-admin.whatsapp-meta-ops.ad-accounts-monitor'), 'Campaigns' => route('super-admin.whatsapp-meta-ops.campaign-sync-monitor'), 'Lead problems' => route('super-admin.whatsapp-meta-ops.ad-lead-event-failures')]);
    }

    // 239: Ad Accounts Monitor
    public function adAccountsMonitor(): View
    {
        $rows = DB::table('ad_accounts')->leftJoin('businesses', 'businesses.id', '=', 'ad_accounts.business_id')->orderByDesc('ad_accounts.id')
            ->select('ad_accounts.id', 'ad_accounts.name', 'businesses.name as business_name', 'ad_accounts.provider_ad_account_id', 'ad_accounts.currency', 'ad_accounts.status')->paginate(20)
            ->through(fn ($row) => $this->labels($row, ['status']));

        return $this->platformPage('Meta Ad Accounts', 'Ad accounts connected by all businesses.', $rows,
            ['name' => 'Ad account', 'business_name' => 'Business', 'provider_ad_account_id' => 'Account ID', 'currency' => 'Currency', 'status' => 'Status'],
            ['Meta accounts' => route('super-admin.whatsapp-meta-ops.social-accounts-monitor')]);
    }

    // 240: Campaign Sync Monitor
    public function campaignSyncMonitor(): View
    {
        $campaigns = DB::table('ad_campaigns');
        $rows = (clone $campaigns)->leftJoin('businesses', 'businesses.id', '=', 'ad_campaigns.business_id')->orderByDesc('ad_campaigns.id')
            ->select('ad_campaigns.id', 'ad_campaigns.name', 'businesses.name as business_name', 'ad_campaigns.status', 'ad_campaigns.provider_campaign_id', 'ad_campaigns.last_synced_at')->paginate(20);
        // The newest try to send a campaign says whether it needs attention.
        $tries = DB::table('meta_operations')->whereIn('campaign_id', $rows->pluck('id'))->orderBy('id')->get(['campaign_id', 'status', 'error_message'])->keyBy('campaign_id');
        $rows->through(function ($row) use ($tries) {
            $try = $tries[$row->id] ?? null;
            $row->problem = in_array($try?->status, ['failed', 'retrying'], true) ? ($try->error_message ?: 'Sending to Meta failed.') : 'None';
            $row->provider_campaign_id = $row->provider_campaign_id ?: 'Not sent to Meta';

            return $this->labels($this->dates($row, ['last_synced_at']), ['status']);
        });

        return $this->platformPage('Meta Campaigns', 'Campaigns of all businesses and whether they reached Meta.', $rows,
            ['name' => 'Campaign', 'business_name' => 'Business', 'status' => 'Status', 'provider_campaign_id' => 'Meta campaign ID', 'last_synced_at' => 'Last synced', 'problem' => 'Problem'],
            ['Meta accounts' => route('super-admin.whatsapp-meta-ops.social-accounts-monitor')],
            'A campaign is synced when it is sent to Meta. Dhanode does not fetch campaign results from Meta by itself yet.',
            ['Campaigns' => (clone $campaigns)->count(), 'Sent to Meta' => (clone $campaigns)->whereNotNull('provider_campaign_id')->count(), 'Failed tries' => DB::table('meta_operations')->where('status', 'failed')->count()]);
    }

    // 241: Ad Lead Event Failures
    public function adLeadEventFailures(): View
    {
        $events = DB::table('ad_lead_events')->whereIn('ad_lead_events.processing_status', ['failed', 'pending_mapping']);
        $rows = (clone $events)->leftJoin('businesses', 'businesses.id', '=', 'ad_lead_events.business_id')->orderByDesc('ad_lead_events.id')
            ->select('ad_lead_events.id', 'ad_lead_events.received_at', 'businesses.name as business_name', 'ad_lead_events.provider_form_id', 'ad_lead_events.processing_status', 'ad_lead_events.error_message')->paginate(20)
            ->through(function ($row) {
                $waiting = $row->processing_status === 'pending_mapping';
                $row->business_name ??= 'Not known';
                $row->processing_status = $waiting ? 'Waiting' : 'Failed';
                $row->error_message = $row->error_message ?: ($waiting ? 'This form is not linked to a business.' : 'No reason was saved.');

                return $this->dates($row, ['received_at']);
            });

        return $this->platformPage('Meta Lead Problems', 'Leads from Facebook and Instagram forms that did not reach a business.', $rows,
            ['received_at' => 'Received', 'business_name' => 'Business', 'provider_form_id' => 'Form ID', 'processing_status' => 'Result', 'error_message' => 'Problem'],
            ['Meta accounts' => route('super-admin.whatsapp-meta-ops.social-accounts-monitor')],
            'The answers of the person who filled the form are not shown here.',
            ['Failed' => (clone $events)->where('ad_lead_events.processing_status', 'failed')->count(), 'Form not linked' => (clone $events)->where('ad_lead_events.processing_status', 'pending_mapping')->count()]);
    }

    // 242: Provider Health
    public function providerHealth(): View
    {
        $accounts = DB::table('whatsapp_accounts')->whereNull('whatsapp_accounts.deleted_at');
        $rows = (clone $accounts)->leftJoin('businesses', 'businesses.id', '=', 'whatsapp_accounts.business_id')->orderByDesc('whatsapp_accounts.id')
            ->select('whatsapp_accounts.id', 'whatsapp_accounts.display_phone_number', 'businesses.name as business_name', 'whatsapp_accounts.provider', 'whatsapp_accounts.connection_status', 'whatsapp_accounts.token_expires_at')->paginate(20);
        $last = DB::table('whatsapp_messages')->whereIn('whatsapp_account_id', $rows->pluck('id'))->groupBy('whatsapp_account_id')->selectRaw('whatsapp_account_id, max(created_at) as last_at')->pluck('last_at', 'whatsapp_account_id');
        $rows->through(function ($row) use ($last) {
            $row->last_message_at = $last[$row->id] ?? null;

            return $this->labels($this->dates($this->access($row), ['last_message_at']), ['provider', 'connection_status']);
        });

        return $this->platformPage('WhatsApp Connections', 'Connection state of the WhatsApp numbers of all businesses.', $rows,
            ['display_phone_number' => 'Number', 'business_name' => 'Business', 'provider' => 'Provider', 'connection_status' => 'Status', 'access' => 'Access', 'last_message_at' => 'Last message'],
            ['Message volume' => route('super-admin.whatsapp-meta-ops.whatsapp-message-volume'), 'Templates' => route('super-admin.whatsapp-meta-ops.template-monitor'), 'Automation' => route('super-admin.whatsapp-meta-ops.automation-monitor'), 'Webhook failures' => route('super-admin.whatsapp-meta-ops.webhook-event-failures'), 'Meta accounts' => route('super-admin.whatsapp-meta-ops.social-accounts-monitor')],
            'This is the state saved in Dhanode. Response times of WhatsApp and Meta are not measured.',
            ['Connected numbers' => (clone $accounts)->where('connection_status', 'connected')->count(), 'Not connected' => (clone $accounts)->where('connection_status', '!=', 'connected')->count(), 'Failed events today' => DB::table('whatsapp_webhook_events')->where('processing_status', 'failed')->whereDate('created_at', today())->count()]);
    }

    /** Says until when a saved access works. The access token itself is never read. */
    private function access(object $row): object
    {
        $until = filled($row->token_expires_at) ? rescue(fn () => Carbon::parse($row->token_expires_at), null, false) : null;
        $row->access = $until ? ($until->isPast() ? 'Expired on ' : 'Until ').$until->format('d M Y') : 'No end date saved';

        return $row;
    }
}
