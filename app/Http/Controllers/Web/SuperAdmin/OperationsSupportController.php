<?php

namespace App\Http\Controllers\Web\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Services\Auth\GoogleOAuth;
use App\Services\Platform\PlatformAuditLogger;
use App\Services\Privacy\PrivacyRequestMonitor;
use App\Services\Support\SupportDesk;
use App\Services\Website\ContactMessageService;
use App\Services\WebParity\ListsPlatformRecords;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OperationsSupportController extends Controller
{
    use ListsPlatformRecords;

    public function demoRequests(): View
    {
        $rows = DB::table('website_demo_requests')->latest('id')->paginate(25)
            ->through(fn ($row) => $this->dates($row, ['created_at']));

        return $this->platformPage('Demo Requests', 'Verified requests outside the CRM. Call visitors who have not booked a time.', $rows,
            ['created_at' => 'Received', 'name' => 'Name', 'mobile' => 'Verified mobile', 'business' => 'Business', 'industry' => 'Industry', 'booked_for' => 'Booked for'],
            GoogleOAuth::configured('calendar') ? ['Google Calendar and demo slots' => route('admin.demo-bookings.google.settings')] : []);
    }

    public function contactMessages(): View
    {
        $rows = DB::table('website_contact_messages')->latest('id')->paginate(25)
            ->through(function ($row) {
                $row->topic = ContactMessageService::TOPICS[$row->topic] ?? $row->topic;

                return $this->dates($row, ['created_at']);
            });

        return $this->platformPage('Contact Messages', 'Messages sent from the contact page of the website. Reply by email or phone.', $rows,
            ['created_at' => 'Received', 'name' => 'Name', 'email' => 'Email', 'phone' => 'Phone', 'business' => 'Business', 'topic' => 'Topic', 'message' => 'Message']);
    }

    // 243: Support Ticket Queue
    public function ticketQueue(): View
    {
        $counts = SupportDesk::counts();
        $rows = DB::table('support_tickets')->leftJoin('businesses', 'businesses.id', '=', 'support_tickets.business_id')->leftJoin('users', 'users.id', '=', 'support_tickets.user_id')
            // Tickets that still need an answer come first.
            ->orderByRaw("CASE WHEN support_tickets.status IN ('resolved', 'closed') THEN 2 WHEN support_tickets.status = 'waiting' THEN 1 ELSE 0 END")->orderByDesc('support_tickets.id')
            ->select('support_tickets.id', 'support_tickets.ticket_number', 'support_tickets.created_at', 'businesses.name as business_name', 'users.name as user_name', 'support_tickets.subject', 'support_tickets.category', 'support_tickets.priority', 'support_tickets.status')->paginate(25)
            ->through(function ($row) {
                $row->status = SupportDesk::STATUSES[SupportDesk::status($row->status)];

                return $this->labels($this->dates($row, ['created_at']), ['category', 'priority']);
            });

        return $this->platformPage('Support Tickets', 'Questions and problems sent by businesses. Tickets that need an answer come first.', $rows,
            ['ticket_number' => 'Ticket', 'created_at' => 'Sent', 'business_name' => 'Business', 'user_name' => 'From', 'subject' => 'Subject', 'category' => 'Topic', 'priority' => 'Priority', 'status' => 'Status'],
            ['Scheduled jobs' => route('super-admin.operations-support.scheduled-jobs-monitor'), 'Connected apps' => route('super-admin.operations-support.integration-connections-monitor'), 'Sign-in security' => route('platform-admin.authentication-security.index'), 'System health' => route('platform-admin.health')],
            null, ['Need an answer' => $counts['open'], 'Waiting for customer' => $counts['waiting'], 'Resolved or closed' => $counts['finished']],
            ['name' => 'super-admin.operations-support.ticket-details-internal-notes', 'key' => 'id', 'label' => 'Open ticket']);
    }

    // 244: Ticket Details & Internal Notes. These messages were written to the support team.
    public function ticketDetails(string $id): View
    {
        $ticket = DB::table('support_tickets')->leftJoin('businesses', 'businesses.id', '=', 'support_tickets.business_id')->leftJoin('users', 'users.id', '=', 'support_tickets.user_id')
            ->where(ctype_digit($id) ? 'support_tickets.id' : 'support_tickets.public_id', $id)
            ->first(['support_tickets.*', 'businesses.name as business_name', 'businesses.public_id as business_public_id', 'users.name as user_name', 'users.email as user_email']);
        abort_unless($ticket, 404);
        $messages = DB::table('support_ticket_messages')->leftJoin('users', 'users.id', '=', 'support_ticket_messages.sender_user_id')->where('support_ticket_messages.ticket_id', $ticket->id)->orderBy('support_ticket_messages.id')
            ->get(['support_ticket_messages.id', 'support_ticket_messages.sender_user_id', 'support_ticket_messages.message', 'support_ticket_messages.is_internal', 'support_ticket_messages.created_at', 'users.name as sender_name']);
        $files = DB::table('support_ticket_attachments')->whereIn('ticket_message_id', $messages->pluck('id'))->get(['id', 'ticket_message_id', 'original_name'])->groupBy('ticket_message_id');

        return view('super-admin.operations-support.ticket-details-internal-notes', compact('ticket', 'messages', 'files'));
    }

    public function writeToTicket(Request $request, string $id, SupportDesk $desk): RedirectResponse
    {
        $data = $request->validate(['message' => ['required', 'string', 'max:10000'], 'send_as' => ['required', Rule::in(['reply', 'note'])]], ['message.required' => 'Write a message first.']);
        $internal = $data['send_as'] === 'note';
        $desk->write($request, $this->ticketId($id), $data['message'], $internal);

        return back()->with('success', $internal ? 'Internal note saved. The customer cannot see it.' : 'Answer sent to the customer.');
    }

    public function changeTicketStatus(Request $request, string $id, SupportDesk $desk): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', Rule::in(array_keys(SupportDesk::STATUSES))]]);
        $changed = $desk->changeStatus($request, $this->ticketId($id), $data['status']);

        return back()->with('success', $changed ? 'Status saved.' : 'The ticket already has this status.');
    }

    public function downloadTicketFile(Request $request, int $attachment, PlatformAuditLogger $audit): StreamedResponse
    {
        $file = DB::table('support_ticket_attachments')->join('support_ticket_messages', 'support_ticket_messages.id', '=', 'support_ticket_attachments.ticket_message_id')->join('support_tickets', 'support_tickets.id', '=', 'support_ticket_messages.ticket_id')
            ->where('support_ticket_attachments.id', $attachment)->first(['support_ticket_attachments.file_path', 'support_ticket_attachments.original_name', 'support_tickets.public_id']);
        abort_unless($file && $file->file_path && Storage::disk('local')->exists($file->file_path), 404);
        $audit->record($request, 'platform.support_ticket.file_downloaded', 'SupportTicket', $file->public_id, [], ['attachment_id' => $attachment], 'File of a customer opened');

        return Storage::disk('local')->download($file->file_path, $file->original_name ?: 'file', ['X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store']);
    }

    private function ticketId(string $id): int
    {
        $ticket = DB::table('support_tickets')->where(ctype_digit($id) ? 'id' : 'public_id', $id)->value('id');
        abort_unless($ticket, 404);

        return (int) $ticket;
    }

    // 247: Scheduled Jobs Monitor
    public function scheduledJobsMonitor(): View
    {
        $rows = DB::table('scheduled_jobs')->leftJoin('businesses', 'businesses.id', '=', 'scheduled_jobs.business_id')->orderByDesc('scheduled_jobs.id')
            ->select('scheduled_jobs.id', 'scheduled_jobs.job_type', 'businesses.name as business_name', 'scheduled_jobs.scheduled_at', 'scheduled_jobs.completed_at', 'scheduled_jobs.status', 'scheduled_jobs.attempts', 'scheduled_jobs.error_message')->paginate(25)
            ->through(function ($row) {
                $row->error_message = $row->error_message ?: 'None';

                return $this->labels($this->dates($row, ['scheduled_at', 'completed_at']), ['job_type', 'status']);
            });

        return $this->platformPage('Scheduled Jobs', 'Work planned for later, such as images, videos and training bookings.', $rows,
            ['job_type' => 'Job', 'business_name' => 'Business', 'scheduled_at' => 'Planned for', 'completed_at' => 'Finished', 'status' => 'Status', 'attempts' => 'Tries', 'error_message' => 'Problem'], $this->links(), null,
            ['Failed jobs' => DB::table('scheduled_jobs')->where('status', 'failed')->count()]);
    }

    // 248: Data Export Monitor
    public function dataExportMonitor()
    {
        // Read-only, safe columns only (no file path): see PrivacyRequestMonitor.
        $exports = app(PrivacyRequestMonitor::class)->exports();

        return view('super-admin.operations-support.data-export-monitor', compact('exports'));
    }

    // 249: Integration Connections Monitor
    public function integrationConnectionsMonitor(): View
    {
        $rows = DB::table('integration_connections')->leftJoin('businesses', 'businesses.id', '=', 'integration_connections.business_id')->orderByDesc('integration_connections.id')
            ->select('integration_connections.id', 'integration_connections.provider', 'integration_connections.connection_name', 'businesses.name as business_name', 'integration_connections.status', 'integration_connections.connected_at', 'integration_connections.last_synced_at')->paginate(25)
            ->through(fn ($row) => $this->labels($this->dates($row, ['connected_at', 'last_synced_at']), ['provider', 'status']));

        return $this->platformPage('Connected Apps', 'Other apps connected by all businesses.', $rows,
            ['provider' => 'App', 'connection_name' => 'Name', 'business_name' => 'Business', 'status' => 'Status', 'connected_at' => 'Connected on', 'last_synced_at' => 'Last synced'],
            $this->links() + ['WhatsApp and Meta' => route('super-admin.whatsapp-meta-ops.provider-health'), 'Webhook problems' => route('super-admin.operations-support.outgoing-webhook-failures')],
            'WhatsApp and Meta connections have their own pages.');
    }

    /**
     * LinkedIn publishing across all businesses. Only names, states, counts and dates are read:
     * tokens and the app secret are never selected, so they cannot appear on this page.
     */
    public function linkedinMonitor(): View
    {
        $posts = DB::table('linkedin_posts');
        $metrics = [
            'LinkedIn app' => \App\Services\LinkedIn\LinkedInOAuthService::configured() ? 'Set up (API '.config('linkedin.api_version').')' : 'Setup required',
            'Company pages / analytics' => (config('linkedin.organization_enabled') ? 'Pages on' : 'Pages off').' · '.(config('linkedin.analytics_enabled') ? 'Analytics on' : 'Analytics off'),
            'Connected accounts' => DB::table('linkedin_connections')->where('status', 'connected')->count(),
            'Businesses using LinkedIn' => DB::table('linkedin_connections')->where('status', '!=', 'disconnected')->distinct()->count('business_id'),
            'Reconnect needed' => DB::table('linkedin_connections')->whereIn('status', ['reconnect_required', 'expired'])->count(),
            'Access ends within 7 days' => DB::table('linkedin_connections')->where('status', 'connected')->whereBetween('expires_at', [now(), now()->addDays(7)])->count(),
            'Published (30 days)' => (clone $posts)->where('status', 'published')->where('published_at', '>=', now()->subDays(30))->count(),
            'Failed (30 days)' => (clone $posts)->where('status', 'failed')->where('updated_at', '>=', now()->subDays(30))->count(),
            'Waiting for a person to check' => (clone $posts)->where('status', 'verification_required')->count(),
            'Scheduled now' => (clone $posts)->whereIn('status', ['scheduled', 'in_queue', 'queued'])->count(),
            'LinkedIn API errors (7 days)' => DB::table('linkedin_publish_attempts')->whereIn('outcome', ['failed', 'retry', 'uncertain'])->where('started_at', '>=', now()->subDays(7))->count(),
            'Scheduler' => $this->linkedInScheduler(),
        ];
        $rows = DB::table('linkedin_publish_attempts')->join('linkedin_posts', 'linkedin_posts.id', '=', 'linkedin_publish_attempts.post_id')
            ->leftJoin('businesses', 'businesses.id', '=', 'linkedin_posts.business_id')
            ->whereIn('linkedin_publish_attempts.outcome', ['failed', 'retry', 'uncertain'])->orderByDesc('linkedin_publish_attempts.id')
            ->select('linkedin_publish_attempts.id', 'linkedin_publish_attempts.started_at', 'businesses.name as business_name', 'linkedin_publish_attempts.outcome',
                'linkedin_publish_attempts.http_status', 'linkedin_publish_attempts.error_code', 'linkedin_publish_attempts.message')->paginate(25)
            ->through(fn ($row) => $this->labels($this->dates($row, ['started_at']), ['outcome']));

        return $this->platformPage('LinkedIn Publishing', 'LinkedIn connections, publishing volume and recent LinkedIn API problems across all businesses.', $rows,
            ['started_at' => 'Time', 'business_name' => 'Business', 'outcome' => 'Result', 'http_status' => 'HTTP', 'error_code' => 'Code', 'message' => 'Message'],
            $this->links() + ['Connected apps' => route('super-admin.operations-support.integration-connections-monitor')],
            'Run "php artisan linkedin:check" on the server for a full setup check. Access tokens are never shown.', $metrics);
    }

    /**
     * Instagram and Threads across all businesses: setup, account health, publishing, webhooks and the audit trail.
     * Tokens, app secrets and webhook payloads are never selected, so they cannot appear on this page.
     */
    public function socialMonitor(): View
    {
        $view = in_array(request()->query('view'), ['problems', 'webhooks', 'accounts', 'businesses', 'audit'], true) ? request()->query('view') : 'problems';
        $destinations = DB::table('social_post_destinations');
        $connections = DB::table('social_connections');
        $setup = fn (string $p) => \App\Services\Social\SocialOAuthService::configured($p) ? 'Set up' : 'Setup required';
        $metrics = [
            'Instagram app' => $setup('instagram').' · '.collect(['messaging_enabled' => 'messages', 'comments_enabled' => 'comments', 'insights_enabled' => 'insights'])
                ->map(fn ($label, $key) => $label.' '.(config('instagram.'.$key) ? 'on' : 'off'))->implode(', '),
            'Threads app' => $setup('threads').' · '.collect(['replies_enabled' => 'replies', 'insights_enabled' => 'insights'])
                ->map(fn ($label, $key) => $label.' '.(config('threads.'.$key) ? 'on' : 'off'))->implode(', '),
            'Connected Instagram accounts' => (clone $connections)->where('provider', 'instagram')->where('status', 'connected')->count(),
            'Connected Threads accounts' => (clone $connections)->where('provider', 'threads')->where('status', 'connected')->count(),
            'Businesses using them' => (clone $connections)->where('status', '!=', 'disconnected')->distinct()->count('business_id'),
            'Reconnect needed' => (clone $connections)->whereIn('status', ['reconnect_required', 'expired'])->count()
                + (clone $connections)->where('status', 'connected')->where('expires_at', '<', now())->count(),
            'Access ends within 7 days' => (clone $connections)->where('status', 'connected')->whereBetween('expires_at', [now(), now()->addDays(7)])->count(),
            'Messages not received (webhook error)' => (clone $connections)->where('status', 'connected')->where('provider', 'instagram')->whereNull('webhook_subscribed_at')->whereNotNull('webhook_error')->count(),
            'Published (30 days)' => (clone $destinations)->where('status', 'published')->where('published_at', '>=', now()->subDays(30))->count(),
            'Failed (30 days)' => (clone $destinations)->where('status', 'failed')->where('updated_at', '>=', now()->subDays(30))->count(),
            'Waiting for a person to check' => (clone $destinations)->where('status', 'verification_required')->count(),
            'Scheduled or queued now' => (clone $destinations)->whereIn('status', ['scheduled', 'queued', 'processing'])->count(),
            'Webhook events (24 hours)' => DB::table('social_webhook_events')->where('received_at', '>=', now()->subDay())->count(),
            'Webhook events failed (7 days)' => DB::table('social_webhook_events')->where('status', 'failed')->where('received_at', '>=', now()->subDays(7))->count(),
            'Jobs waiting on the social queue' => $this->socialQueueSize(),
            'Failed queue jobs (social, 7 days)' => \Illuminate\Support\Facades\Schema::hasTable('failed_jobs')
                ? DB::table('failed_jobs')->where('queue', 'social')->where('failed_at', '>=', now()->subDays(7))->count() : 'Not tracked',
            'Scheduler' => \App\Services\Platform\SchedulerHeartbeat::running() ? 'Running'
                : 'Not running: add the schedule:run cron (see php artisan social:check)',
        ];
        $base = route('super-admin.operations-support.social-monitor');
        $links = $this->links() + ['Problems' => $base, 'Webhook events' => $base.'?view=webhooks', 'Accounts' => $base.'?view=accounts',
            'By business' => $base.'?view=businesses', 'Audit log' => $base.'?view=audit'];
        $note = 'Run "php artisan social:check" on the server for a full setup check. Access tokens, app secrets and message contents are never shown.';
        $title = 'Instagram & Threads';

        return match ($view) {
            'webhooks' => $this->platformPage($title.': webhook events', 'Every Instagram and Threads webhook delivery, newest first. Duplicates are stored once.',
                DB::table('social_webhook_events')->orderByDesc('id')->select('id', 'received_at', 'provider', 'field', 'status', 'error', 'processed_at')->paginate(25)
                    ->through(fn ($row) => $this->labels($this->dates($row, ['received_at', 'processed_at']), ['provider', 'status'])),
                ['received_at' => 'Received', 'provider' => 'App', 'field' => 'Event', 'status' => 'Result', 'error' => 'Problem', 'processed_at' => 'Handled'], $links, $note, $metrics),
            'accounts' => $this->platformPage($title.': accounts', 'Connected accounts with their access dates and the last problem the app reported.',
                DB::table('social_connections')->leftJoin('businesses', 'businesses.id', '=', 'social_connections.business_id')->orderByRaw("CASE WHEN social_connections.status = 'connected' THEN 1 ELSE 0 END")
                    ->orderBy('social_connections.expires_at')->select('social_connections.id', 'businesses.name as business_name', 'social_connections.provider', 'social_connections.username',
                        'social_connections.status', 'social_connections.expires_at', 'social_connections.last_checked_at', 'social_connections.last_error')->paginate(25)
                    ->through(fn ($row) => $this->labels($this->dates($row, ['expires_at', 'last_checked_at']), ['provider', 'status'])),
                ['business_name' => 'Business', 'provider' => 'App', 'username' => 'Account', 'status' => 'Status', 'expires_at' => 'Access until', 'last_checked_at' => 'Last check', 'last_error' => 'Last problem'], $links, $note, $metrics),
            'businesses' => $this->platformPage($title.': by business', 'Accounts and the last 30 days of publishing, AI replies and leads for each business.',
                DB::table('businesses')->whereExists(fn ($q) => $q->from('social_connections')->whereColumn('social_connections.business_id', 'businesses.id'))->orderBy('businesses.name')
                    ->select('businesses.id', 'businesses.name as business_name')
                    ->selectSub(DB::table('social_connections')->whereColumn('business_id', 'businesses.id')->where('status', 'connected')->selectRaw('count(*)'), 'accounts')
                    ->selectSub(DB::table('social_post_destinations')->whereColumn('business_id', 'businesses.id')->where('status', 'published')->where('published_at', '>=', now()->subDays(30))->selectRaw('count(*)'), 'published')
                    ->selectSub(DB::table('social_post_destinations')->whereColumn('business_id', 'businesses.id')->where('status', 'failed')->where('updated_at', '>=', now()->subDays(30))->selectRaw('count(*)'), 'failed')
                    ->selectSub(DB::table('social_messages')->whereColumn('business_id', 'businesses.id')->where('sender_type', 'ai')->where('created_at', '>=', now()->subDays(30))->selectRaw('count(*)'), 'ai_replies')
                    ->selectSub(DB::table('social_conversations')->whereColumn('business_id', 'businesses.id')->where('last_message_at', '>=', now()->subDays(30))->selectRaw('count(*)'), 'conversations')
                    ->paginate(25),
                ['business_name' => 'Business', 'accounts' => 'Accounts', 'published' => 'Published', 'failed' => 'Failed', 'conversations' => 'Chats', 'ai_replies' => 'AI replies'], $links, $note, $metrics),
            'audit' => $this->platformPage($title.': audit log', 'Connections, disconnections, approvals and other changes, newest first.',
                DB::table('social_audit_logs')->leftJoin('businesses', 'businesses.id', '=', 'social_audit_logs.business_id')->leftJoin('users', 'users.id', '=', 'social_audit_logs.user_id')
                    ->orderByDesc('social_audit_logs.id')->select('social_audit_logs.id', 'social_audit_logs.created_at', 'businesses.name as business_name', 'users.name as user_name',
                        'social_audit_logs.provider', 'social_audit_logs.action')->paginate(25)
                    ->through(fn ($row) => $this->labels($this->dates($row, ['created_at']), ['provider', 'action'])),
                ['created_at' => 'Time', 'business_name' => 'Business', 'user_name' => 'Person', 'provider' => 'App', 'action' => 'What happened'], $links, $note, $metrics),
            default => $this->platformPage($title, 'Instagram and Threads connections, publishing and recent API problems across all businesses.',
                DB::table('social_publish_attempts')->join('social_post_destinations', 'social_post_destinations.id', '=', 'social_publish_attempts.destination_id')
                    ->leftJoin('businesses', 'businesses.id', '=', 'social_post_destinations.business_id')->whereIn('social_publish_attempts.outcome', ['failed', 'uncertain'])
                    ->orderByDesc('social_publish_attempts.id')->select('social_publish_attempts.id', 'social_publish_attempts.created_at', 'businesses.name as business_name',
                        'social_post_destinations.provider', 'social_post_destinations.format', 'social_publish_attempts.outcome', 'social_publish_attempts.http_status',
                        'social_publish_attempts.error_code', 'social_publish_attempts.message')->paginate(25)
                    ->through(fn ($row) => $this->labels($this->dates($row, ['created_at']), ['provider', 'format', 'outcome'])),
                ['created_at' => 'Time', 'business_name' => 'Business', 'provider' => 'App', 'format' => 'Format', 'outcome' => 'Result', 'http_status' => 'HTTP', 'error_code' => 'Code', 'message' => 'Message'],
                $links, $note, $metrics),
        };
    }

    private function socialQueueSize(): int|string
    {
        try {
            return \Illuminate\Support\Facades\Queue::size('social');
        } catch (\Throwable) {
            return 'Unknown';
        }
    }

    /** The LinkedIn scheduler state in words, with the last error for platform staff only. */
    private function linkedInScheduler(): string
    {
        $status = \App\Services\LinkedIn\LinkedInScheduler::status();
        $ran = fn (?string $at) => $at ? 'last ran '.\Illuminate\Support\Carbon::parse($at)->diffForHumans() : 'never ran on this server';

        return match ($status['state']) {
            'running' => 'Running',
            'failing' => 'LinkedIn step failing: '.(\App\Services\LinkedIn\LinkedInScheduler::lastError()['message'] ?? 'see php artisan linkedin:check'),
            'linkedin_stopped' => 'Laravel scheduler runs, but the LinkedIn step '.$ran($status['last_run_at']).' (old code in the cron folder?)',
            default => 'Not running: the Laravel scheduler '.$ran($status['platform_last_run_at']).'. Add the schedule:run cron (see php artisan linkedin:check)',
        };
    }

    // 250: Outgoing Webhook Failures. The address can hold a key, so only its saved name is shown.
    public function outgoingWebhookFailures(): View
    {
        $rows = DB::table('webhook_deliveries')->leftJoin('webhook_endpoints', 'webhook_endpoints.id', '=', 'webhook_deliveries.webhook_endpoint_id')->leftJoin('businesses', 'businesses.id', '=', 'webhook_endpoints.business_id')
            ->where('webhook_deliveries.status', 'failed')->orderByDesc('webhook_deliveries.id')
            ->select('webhook_deliveries.id', 'webhook_deliveries.created_at', 'businesses.name as business_name', 'webhook_endpoints.name as endpoint_name', 'webhook_deliveries.event_type', 'webhook_deliveries.response_code', 'webhook_deliveries.attempts')->paginate(25)
            ->through(fn ($row) => $this->dates($row, ['created_at']));

        return $this->platformPage('Outgoing Webhook Problems', 'Events that could not be delivered to the system of a business.', $rows,
            ['created_at' => 'Date', 'business_name' => 'Business', 'endpoint_name' => 'Webhook', 'event_type' => 'Event', 'response_code' => 'Answer code', 'attempts' => 'Tries'], $this->links(),
            'Dhanode does not send outgoing webhooks yet.');
    }

    // 253: Account Deletion Queue
    public function deletionQueue()
    {
        // Read-only. Failed requests are run again by the daily job (privacy:process-deletions --retry-failed).
        $requests = app(PrivacyRequestMonitor::class)->deletionRequests();

        return view('super-admin.operations-support.account-deletion-queue', compact('requests'));
    }

    private function links(): array
    {
        return ['Support tickets' => route('super-admin.operations-support.support-ticket-queue')];
    }
}
