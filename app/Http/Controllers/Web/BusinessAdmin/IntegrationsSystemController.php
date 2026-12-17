<?php

namespace App\Http\Controllers\Web\BusinessAdmin;

use App\Http\Controllers\Controller;
use App\Models\DataExport;
use App\Models\NotificationPreference;
use App\Models\SupportTicket;
use App\Models\SupportTicketAttachment;
use App\Models\SupportTicketMessage;
use App\Models\User;
use App\Services\Privacy\AccountDeletionService;
use App\Services\Privacy\DataExportService;
use App\Services\Support\SupportDesk;
use App\Services\WebParity\BusinessRecordsService;
use App\Services\WebParity\ConnectionRecordsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class IntegrationsSystemController extends Controller
{
    /** Session key: the channel (email or mobile) the account deletion OTP was last sent to. */
    private const DELETION_OTP_CHANNEL = 'account_deletion_otp_channel';

    private function bid(): int
    {
        abort_unless(session()->has('active_business_id'), 404, 'Select a business first.');

        return (int) session('active_business_id');
    }

    public function connections()
    {
        return app(ConnectionRecordsService::class)->connections($this->bid());
    }

    public function connect()
    {
        return view('admin.integrations-system.connect-integration');
    }

    public function outgoingWebhooks()
    {
        return app(ConnectionRecordsService::class)->webhooks($this->bid());
    }

    public function webhookDeliveries()
    {
        return app(ConnectionRecordsService::class)->deliveries($this->bid());
    }

    public function scheduledJobs()
    {
        return app(BusinessRecordsService::class)->scheduledJobs($this->bid());
    }

    /** A planned image or video cancelled before it runs gives its credits back at once. */
    public function cancelScheduledJob(Request $r, int $job, \App\Services\AI\ScheduledGenerationCancellation $cancellation)
    {
        $row = DB::table('scheduled_jobs')->where('id', $job)->where('business_id', $this->bid())->first();
        abort_unless($row && $cancellation->allowed($row, (int) $r->user()->id), 404);

        return back()->with('success', $cancellation->cancel($row)
            ? 'Cancelled. Its credits are back in your wallet.' : 'This work has already started, so it can no longer be cancelled.');
    }

    /**
     * The signed-in person's own data exports. Never another member's, whatever the business:
     * every query here is tied to the user, not to the selected business.
     */
    public function dataExports(Request $r, DataExportService $exports)
    {
        $user = $r->user();
        $list = DataExport::query()->where('requested_by', $user->id)->latest('id')->paginate(15)
            ->through(function (DataExport $export) use ($exports, $user): array {
                // Same safe shape as the API. The short-lived public link is not used on the website:
                // the Download button goes through the signed-in route below instead.
                $safe = $exports->present($export);

                return [
                    'id' => $safe['id'],
                    'status' => $safe['status'],
                    'scope' => $safe['scope'],
                    'include_security_log' => $safe['include_security_log'],
                    'created_at' => $this->localTime($user, $safe['created_at']),
                    'expires_at' => $this->localTime($user, $safe['expires_at']),
                    'failure_reason' => $safe['failure_reason'],
                    'downloadable' => $safe['download_url'] !== null,
                ];
            });

        return view('admin.integrations-system.data-exports', [
            'exports' => $list,
            'ownedBusinesses' => collect($exports->ownedBusinesses($user))->pluck('name')->all(),
            'hasActiveExport' => $exports->activeExport($user) !== null,
            // A new key for every page view: pressing the button twice, or going back and
            // sending the form again, is then recognised as the same request.
            'requestKey' => (string) Str::uuid(),
            'dailyLimit' => max(1, (int) config('privacy.export_daily_limit', 3)),
            'linkDays' => max(1, (int) config('privacy.export_link_days', 7)),
        ]);
    }

    public function requestDataExport(Request $r, DataExportService $exports): RedirectResponse
    {
        $data = $r->validate(['request_key' => 'required|uuid', 'include_security_log' => 'sometimes|boolean']);

        return $this->privacyAction('admin.integrations-system.data-exports', function () use ($r, $exports, $data): array {
            // The service only honours the security log for a business owner.
            [$export, $created] = $exports->request($r->user(), $data['request_key'], $r->boolean('include_security_log'));
            if ($created || ($export->filters['request_key'] ?? null) === hash('sha256', $data['request_key'])) {
                return ['success', 'Your data export was requested. It appears below and can be downloaded as soon as it is ready.'];
            }

            return ['error', 'An export is already being prepared. You can request another one when it is finished.'];
        });
    }

    /**
     * Sends the ZIP to the signed-in person who asked for it. Someone else's export id is
     * answered exactly like an id that does not exist.
     */
    public function downloadDataExport(Request $r, string $export, DataExportService $exports): StreamedResponse|RedirectResponse
    {
        $own = $exports->findForUser($r->user(), $export);
        abort_unless($own, 404, 'Data export not found.');
        if (! $exports->isDownloadable($own)) {
            return redirect()->route('admin.integrations-system.data-exports')->with('error', 'This data export is no longer available. Please request a new one.');
        }

        return $exports->downloadResponse($own);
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

        $businessPublicId = DB::table('businesses')->where('id', session('active_business_id'))->value('public_id');

        return view('admin.integrations-system.notifications', compact('notifications', 'unreadCount', 'businessPublicId'));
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
        $tickets = $this->ownTickets($r)->latest('id')->paginate(15);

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

    /** The person's own tickets of this business, and those sent from the app without choosing a business. */
    private function ownTickets(Request $r)
    {
        return SupportTicket::where('user_id', $r->user()->id)->where(fn ($q) => $q->where('business_id', $this->bid())->orWhereNull('business_id'));
    }

    private function ticket(Request $r, string $id): SupportTicket
    {
        return $this->ownTickets($r)->where(fn ($q) => $q->where('public_id', $id)->orWhere('id', ctype_digit($id) ? (int) $id : 0))->firstOrFail();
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
        SupportDesk::customerWrote($t->id);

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
        return app(BusinessRecordsService::class)->auditLogs($this->bid());
    }

    public function accountDeletionRequest(Request $r, AccountDeletionService $deletion, DataExportService $exports)
    {
        $user = $r->user();
        $active = $deletion->activeRequest($user);
        $channels = $this->deletionChannels($user);
        $otpChannel = (string) $r->session()->get(self::DELETION_OTP_CHANNEL, '');

        return view('admin.integrations-system.account-deletion-request', [
            'active' => $active ? [
                'id' => $active->public_id,
                'scope' => $active->scope,
                'requested_at' => $this->localTime($user, $active->requested_at),
                'scheduled_deletion_at' => $this->localTime($user, $active->scheduled_deletion_at),
            ] : null,
            'channels' => $channels,
            'otpChannel' => isset($channels[$otpChannel]) ? $otpChannel : null,
            'ownedBusinesses' => collect($exports->ownedBusinesses($user))->pluck('name')->all(),
            'graceDays' => $deletion->graceDays(),
            'deletionDate' => $this->localTime($user, now()->addDays($deletion->graceDays()), 'd M Y'),
            'phrase' => AccountDeletionService::CONFIRMATION_PHRASE,
            // Same rule as the service: platform super admins are removed by another super admin.
            'selfDeleteBlocked' => $user->platform_role === 'super_admin',
        ]);
    }

    /** Step 1: send the confirmation code to the person's own email or mobile. */
    public function sendAccountDeletionOtp(Request $r, AccountDeletionService $deletion): RedirectResponse
    {
        $data = $r->validate(['channel' => 'required|in:email,mobile']);

        return $this->privacyAction('admin.integrations-system.account-deletion-request', function () use ($r, $deletion, $data): array {
            $user = $r->user();
            if ($deletion->activeRequest($user)) {
                return ['error', 'Account deletion is already scheduled.'];
            }
            $destination = $deletion->sendOtp($user, $data['channel']);
            $r->session()->put(self::DELETION_OTP_CHANNEL, $data['channel']);

            return ['success', 'We sent a 6-digit code to '.$this->mask($destination).'. Enter it below to confirm.'];
        });
    }

    /** Step 2: code + typed phrase. The deletion is scheduled, nothing is erased yet. */
    public function scheduleAccountDeletion(Request $r, AccountDeletionService $deletion): RedirectResponse
    {
        $data = $r->validate([
            'otp' => 'required|digits:6',
            'confirmation' => 'required|string|max:40',
            'reason' => 'nullable|string|max:500',
        ]);

        return $this->privacyAction('admin.integrations-system.account-deletion-request', function () use ($r, $deletion, $data): array {
            $user = $r->user();
            // The channel is the one the code was sent to, remembered on the server: not a form field.
            $channel = (string) $r->session()->get(self::DELETION_OTP_CHANNEL, '');
            if (! in_array($channel, ['email', 'mobile'], true)) {
                return ['error', 'Please send a confirmation code first.'];
            }
            $request = $deletion->schedule($user, $channel, $data['otp'], $data['confirmation'], $data['reason'] ?? null);
            $r->session()->forget(self::DELETION_OTP_CHANNEL);

            return ['success', 'Account deletion is scheduled for '.$this->localTime($user, $request->scheduled_deletion_at).'. You can cancel it any time before then.'];
        });
    }

    public function cancelAccountDeletion(Request $r, string $deletion, AccountDeletionService $service): RedirectResponse
    {
        return $this->privacyAction('admin.integrations-system.account-deletion-request', function () use ($r, $deletion, $service): array {
            // Only the person's own request: the service looks it up by user and id together.
            $service->cancel($r->user(), $deletion);
            $r->session()->forget(self::DELETION_OTP_CHANNEL);

            return ['success', 'Account deletion was cancelled. Your account and data stay as they are.'];
        });
    }

    /**
     * Runs one privacy action and goes back to its page with a message. The privacy services
     * refuse with an HTTP error and a plain sentence (wrong code, limit reached ...); on the
     * website that sentence is shown on the page instead of a bare error screen.
     *
     * @param  callable(): array{0: string, 1: string}  $action  returns ['success'|'error', message]
     */
    private function privacyAction(string $route, callable $action): RedirectResponse
    {
        try {
            [$type, $message] = $action();
        } catch (HttpExceptionInterface $e) {
            if (! in_array($e->getStatusCode(), [403, 404, 409, 422, 429, 503], true)) {
                throw $e;
            }

            return redirect()->route($route)
                ->withInput(request()->only(['reason']))
                ->with('error', $e->getMessage() ?: 'The request could not be completed. Please try again.');
        }

        return redirect()->route($route)->with($type, $message);
    }

    /** Channels this person can receive the deletion code on, with a masked destination for display. */
    private function deletionChannels(User $user): array
    {
        $channels = [];
        if (filled($user->email)) {
            $channels['email'] = $this->mask((string) $user->email);
        }
        if (filled($user->mobile)) {
            $channels['mobile'] = $this->mask($user->mobile_country_code.$user->mobile);
        }

        return $channels;
    }

    private function mask(string $value): string
    {
        $at = strpos($value, '@');

        return $at !== false
            ? substr($value, 0, 1).'***'.substr($value, $at)
            : str_repeat('*', max(0, strlen($value) - 4)).substr($value, -4);
    }

    /** A date in the person's own time zone, ready to show. */
    private function localTime(User $user, mixed $value, string $format = 'd M Y, h:i A'): ?string
    {
        if (blank($value)) {
            return null;
        }
        $zone = in_array((string) $user->timezone, timezone_identifiers_list(), true) ? (string) $user->timezone : (string) config('app.timezone');

        return Carbon::parse($value)->timezone($zone)->format($format);
    }

    public function privacyDataControls()
    {
        return view('admin.integrations-system.privacy-data-controls');
    }
}
