<?php

namespace App\Http\Controllers\Web\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Services\Privacy\PrivacyRequestMonitor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OperationsSupportController extends Controller
{
    // 243: Support Ticket Queue
    public function ticketQueue()
    {
        $tickets = DB::table('support_tickets')->latest()->paginate(15);
        return view('super-admin.operations-support.support-ticket-queue', compact('tickets'));
    }

    // 244: Ticket Details & Internal Notes
    public function ticketDetails($id)
    {
        $ticket = DB::table('support_tickets')->where('id', $id)->first();
        $messages = DB::table('support_ticket_messages')->where('ticket_id', $id)->get();

        return view('super-admin.operations-support.ticket-details-internal-notes', compact('ticket', 'messages'));
    }

    // 245: Support Categories & SLA View
    public function categoriesSla()
    {
        return view('super-admin.operations-support.support-categories-sla-view');
    }

    // 246: Notifications Broadcast
    public function broadcast()
    {
        return view('super-admin.operations-support.notifications-broadcast');
    }

    // 247: Scheduled Jobs Monitor
    public function scheduledJobsMonitor()
    {
        $jobs = DB::table('scheduled_jobs')->get();
        return view('super-admin.operations-support.scheduled-jobs-monitor', compact('jobs'));
    }

    // 248: Data Export Monitor
    public function dataExportMonitor()
    {
        // Read-only, safe columns only (no file path): see PrivacyRequestMonitor.
        $exports = app(PrivacyRequestMonitor::class)->exports();

        return view('super-admin.operations-support.data-export-monitor', compact('exports'));
    }

    // 249: Integration Connections Monitor
    public function integrationConnectionsMonitor()
    {
        $connections = DB::table('integration_connections')->get();
        return view('super-admin.operations-support.integration-connections-monitor', compact('connections'));
    }

    // 250: Outgoing Webhook Failures
    public function outgoingWebhookFailures()
    {
        $failures = DB::table('webhook_deliveries')->where('status', 'failed')->get();
        return view('super-admin.operations-support.outgoing-webhook-failures', compact('failures'));
    }

    // 251: Audit Log Explorer
    public function auditLogExplorer()
    {
        $logs = DB::table('audit_logs')->latest()->paginate(20);
        return view('super-admin.operations-support.audit-log-explorer', compact('logs'));
    }

    // 252: Security Events & Suspicious Sessions
    public function securityEvents()
    {
        return view('super-admin.operations-support.security-events-suspicious-sessions');
    }

    // 253: Account Deletion Queue
    public function deletionQueue()
    {
        // Read-only. Failed requests are run again by the daily job (privacy:process-deletions --retry-failed).
        $requests = app(PrivacyRequestMonitor::class)->deletionRequests();

        return view('super-admin.operations-support.account-deletion-queue', compact('requests'));
    }

    // 254: System Health & Queue Dashboard
    public function systemHealthQueueDashboard()
    {
        return view('super-admin.operations-support.system-health-queue-dashboard');
    }
}
