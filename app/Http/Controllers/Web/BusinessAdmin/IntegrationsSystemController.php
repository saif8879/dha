<?php

namespace App\Http\Controllers\Web\BusinessAdmin;

use App\Http\Controllers\Controller;
use App\Models\NotificationPreference;
use App\Models\SupportTicket;
use App\Models\SupportTicketAttachment;
use App\Models\SupportTicketMessage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class IntegrationsSystemController extends Controller
{
    private function bid(): int
    {
        abort_unless(session()->has('active_business_id'), 404, 'Select a business first.');

        return (int) session('active_business_id');
    }

    public function connections()
    {
        return view('admin.integrations-system.integration-connections', ['connections' => DB::table('integration_connections')->where('business_id', $this->bid())->get()]);
    }

    public function connect()
    {
        return view('admin.integrations-system.connect-integration');
    }

    public function outgoingWebhooks()
    {
        return view('admin.integrations-system.outgoing-webhooks', ['webhooks' => DB::table('webhook_endpoints')->where('business_id', $this->bid())->get()]);
    }

    public function webhookDeliveries()
    {
        return view('admin.integrations-system.webhook-deliveries', ['deliveries' => DB::table('webhook_deliveries')->join('webhook_endpoints', 'webhook_endpoints.id', '=', 'webhook_deliveries.webhook_endpoint_id')->where('webhook_endpoints.business_id', $this->bid())->select('webhook_deliveries.*')->get()]);
    }

    public function scheduledJobs()
    {
        return view('admin.integrations-system.scheduled-jobs', ['jobs' => DB::table('scheduled_jobs')->where('business_id', $this->bid())->latest('id')->get()]);
    }

    public function dataExports()
    {
        return view('admin.integrations-system.data-exports', ['exports' => DB::table('data_exports')->where('business_id', $this->bid())->get()]);
    }

    private function notificationQuery(Request $r)
    {
        return DB::table('notifications')->where('notifiable_type', $r->user()->getMorphClass())->where('notifiable_id', (string) $r->user()->getKey());
    }

    public function notifications(Request $r)
    {
        $q = $this->notificationQuery($r);
        if ($r->boolean('unread')) {
            $q->whereNull('read_at');
        }$notifications = $q->latest('created_at')->paginate(20)->withQueryString();
        $unreadCount = $this->notificationQuery($r)->whereNull('read_at')->count();

        return view('admin.integrations-system.notifications', compact('notifications', 'unreadCount'));
    }

    public function readNotification(Request $r, string $notification): RedirectResponse
    {
        $this->notificationQuery($r)->where('id', $notification)->update(['read_at' => now(), 'updated_at' => now()]);

        return back();
    }

    public function readAllNotifications(Request $r): RedirectResponse
    {
        $this->notificationQuery($r)->whereNull('read_at')->update(['read_at' => now(), 'updated_at' => now()]);

        return back()->with('success', 'All notifications marked as read.');
    }

    public function updateNotificationPreferences(Request $r): RedirectResponse
    {
        $d = $r->validate(['in_app_enabled' => 'sometimes|boolean', 'push_enabled' => 'sometimes|boolean', 'email_enabled' => 'sometimes|boolean', 'whatsapp_enabled' => 'sometimes|boolean', 'quiet_hours_start' => 'nullable|date_format:H:i', 'quiet_hours_end' => 'nullable|date_format:H:i']);
        NotificationPreference::updateOrCreate(['user_id' => $r->user()->id, 'business_id' => $this->bid(), 'notification_type' => 'all'], ['in_app_enabled' => $r->boolean('in_app_enabled'), 'push_enabled' => $r->boolean('push_enabled'), 'email_enabled' => $r->boolean('email_enabled'), 'whatsapp_enabled' => $r->boolean('whatsapp_enabled'), 'quiet_hours_start' => $d['quiet_hours_start'] ?? null, 'quiet_hours_end' => $d['quiet_hours_end'] ?? null]);

        return back()->with('success', 'Notification preferences saved.');
    }

    public function supportTickets(Request $r)
    {
        $tickets = SupportTicket::where('business_id', $this->bid())->where('user_id', $r->user()->id)->latest('id')->paginate(15);

        return view('admin.integrations-system.support-tickets', compact('tickets'));
    }

    public function createSupportTicket()
    {
        return view('admin.integrations-system.create-support-ticket');
    }

    public function storeSupportTicket(Request $r): RedirectResponse
    {
        $d = $r->validate(['subject' => 'required|string|max:150', 'category' => 'required|in:whatsapp,billing,ai,account,other', 'priority' => 'required|in:low,normal,high,urgent', 'description' => 'required|string|max:10000', 'attachments' => 'nullable|array|max:5', 'attachments.*' => 'file|max:10240|mimes:jpg,jpeg,png,pdf,doc,docx,txt']);
        $ticket = DB::transaction(function () use ($r, $d) {
            $t = SupportTicket::create(['public_id' => (string) Str::ulid(), 'business_id' => $this->bid(), 'user_id' => $r->user()->id, 'ticket_number' => 'TCK-'.now()->format('Ymd').'-'.Str::upper(Str::random(6)), 'category' => $d['category'], 'subject' => $d['subject'], 'description' => $d['description'], 'priority' => $d['priority'], 'status' => 'open', 'last_response_at' => now()]);
            $m = SupportTicketMessage::create(['ticket_id' => $t->id, 'sender_user_id' => $r->user()->id, 'message' => $d['description'], 'is_internal' => false]);
            $this->saveAttachments($r, $m);

            return $t;
        });

        return redirect()->route('admin.integrations-system.ticket-conversation', $ticket->public_id)->with('success', 'Support ticket created.');
    }

    private function ticket(Request $r, string $id): SupportTicket
    {
        return SupportTicket::where('business_id', $this->bid())->where('user_id', $r->user()->id)->where(fn ($q) => $q->where('public_id', $id)->orWhere('id', ctype_digit($id) ? (int) $id : 0))->firstOrFail();
    }

    public function ticketConversation(Request $r, string $id)
    {
        $ticket = $this->ticket($r, $id);
        // SECURITY FIX: support staff internal notes are never shown to the customer.
        $messages = SupportTicketMessage::where('ticket_id', $ticket->id)
            ->where(fn ($q) => $q->whereNull('is_internal')->orWhereIn('is_internal', ['0', 'false', '']))
            ->with([])->orderBy('id')->get();
        $attachments = SupportTicketAttachment::whereIn('ticket_message_id', $messages->pluck('id'))->get()->groupBy('ticket_message_id');

        return view('admin.integrations-system.ticket-conversation', compact('ticket', 'messages', 'attachments'));
    }

    public function replyTicket(Request $r, string $id): RedirectResponse
    {
        $d = $r->validate(['message' => 'required|string|max:10000', 'attachments' => 'nullable|array|max:5', 'attachments.*' => 'file|max:10240|mimes:jpg,jpeg,png,pdf,doc,docx,txt']);
        $t = $this->ticket($r, $id);
        abort_if(in_array($t->status, ['closed', 'resolved'], true), 422, 'This ticket is closed.');
        $m = SupportTicketMessage::create(['ticket_id' => $t->id, 'sender_user_id' => $r->user()->id, 'message' => $d['message'], 'is_internal' => false]);
        $this->saveAttachments($r, $m);
        $t->update(['last_response_at' => now()]);

        return back()->with('success', 'Reply sent.');
    }

    private function saveAttachments(Request $r, SupportTicketMessage $m): void
    {
        foreach ($r->file('attachments', []) as $f) {
            $path = $f->store('support/'.$this->bid().'/'.$m->ticket_id, 'local');
            SupportTicketAttachment::create(['ticket_message_id' => $m->id, 'file_path' => $path, 'original_name' => $f->getClientOriginalName(), 'mime_type' => $f->getMimeType(), 'file_size' => $f->getSize()]);
        }
    }

    public function downloadAttachment(Request $r, SupportTicketAttachment $attachment): StreamedResponse
    {
        $m = SupportTicketMessage::findOrFail($attachment->ticket_message_id);
        abort_unless($m->is_internal === null || in_array((string) $m->is_internal, ['0', 'false', ''], true), 404);
        $this->ticket($r, (string) $m->ticket_id);
        abort_unless(Storage::disk('local')->exists($attachment->file_path), 404);

        return Storage::disk('local')->download($attachment->file_path, $attachment->original_name);
    }

    public function productTraining(Request $r)
    {
        $bookings = DB::table('scheduled_jobs')->where('business_id', $this->bid())->where('job_type', 'product_training')->latest('id')->paginate(15);
        $slots = collect(app(\App\Services\TrainingDemoBookingService::class)->slots())->pluck('starts_at');

        return view('admin.integrations-system.product-training', compact('bookings', 'slots'));
    }

    public function bookProductTraining(Request $r): RedirectResponse
    {
        $d = $r->validate(['scheduled_at' => 'required|date|after:now', 'topic' => 'required|string|max:200']);
        $slot = \Illuminate\Support\Carbon::parse($d['scheduled_at'], 'Asia/Kolkata')->timezone('Asia/Kolkata')->format('YmdHi');
        app(\App\Services\TrainingDemoBookingService::class)->book($r->user(), $this->bid(), $slot, ['topic' => $d['topic']]);
        return back()->with('success', 'Product training session booked.');
    }

    public function auditLogs()
    {
        return view('admin.integrations-system.audit-logs', ['logs' => DB::table('audit_logs')->where('business_id', $this->bid())->latest('id')->paginate(15)]);
    }

    public function accountDeletionRequest()
    {
        return view('admin.integrations-system.account-deletion-request');
    }

    public function privacyDataControls()
    {
        return view('admin.integrations-system.privacy-data-controls');
    }
}
