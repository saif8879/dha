<?php

namespace App\Http\Controllers\Web\SuperAdmin;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;

class WhatsappMetaOpsController extends Controller
{
    // 233: WhatsApp Accounts Monitor
    public function accountsMonitor()
    {
        $accounts = DB::table('whatsapp_accounts')->whereNull('deleted_at')->where('connection_status', 'connected')->paginate(15);

        return view('super-admin.whatsapp-meta-ops.whatsapp-accounts-monitor', compact('accounts'));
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
    public function templateMonitor()
    {
        $templates = DB::table('whatsapp_templates')->get();

        return view('super-admin.whatsapp-meta-ops.template-monitor', compact('templates'));
    }

    // 237: Automation Monitor
    public function automationMonitor()
    {
        return view('super-admin.whatsapp-meta-ops.automation-monitor');
    }

    // 238: Social Accounts Monitor
    public function socialAccountsMonitor()
    {
        $social = DB::table('social_accounts')->get();

        return view('super-admin.whatsapp-meta-ops.social-accounts-monitor', compact('social'));
    }

    // 239: Ad Accounts Monitor
    public function adAccountsMonitor()
    {
        $adAccounts = DB::table('ad_accounts')->get();

        return view('super-admin.whatsapp-meta-ops.ad-accounts-monitor', compact('adAccounts'));
    }

    // 240: Campaign Sync Monitor
    public function campaignSyncMonitor()
    {
        return view('super-admin.whatsapp-meta-ops.campaign-sync-monitor');
    }

    // 241: Ad Lead Event Failures
    public function adLeadEventFailures()
    {
        return view('super-admin.whatsapp-meta-ops.ad-lead-event-failures');
    }

    // 242: Provider Health
    public function providerHealth()
    {
        return view('super-admin.whatsapp-meta-ops.provider-health');
    }
}
