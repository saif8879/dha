<?php

namespace App\Services\Support;

use App\Models\SupportTicket;
use App\Models\SupportTicketMessage;
use App\Services\Notifications\MemberNotifier;
use App\Services\Platform\PlatformAuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** How the platform team works on support tickets. A business never sees an internal note. */
class SupportDesk
{
    /** Any other saved status counts as open. */
    public const STATUSES = ['open' => 'Open', 'waiting' => 'Waiting for customer', 'resolved' => 'Resolved', 'closed' => 'Closed'];

    public const FINISHED = ['resolved', 'closed'];

    public function __construct(private readonly PlatformAuditLogger $audit) {}

    public static function status(?string $status): string
    {
        return isset(self::STATUSES[$status]) ? $status : 'open';
    }

    /** @return array{open: int, waiting: int, finished: int} */
    public static function counts(): array
    {
        $byStatus = DB::table('support_tickets')->groupBy('status')->selectRaw('status, count(*) as total')->get();
        $total = fn (array $statuses) => (int) $byStatus->filter(fn ($row) => in_array(self::status($row->status), $statuses, true))->sum('total');

        return ['open' => $total(['open']), 'waiting' => $total(['waiting']), 'finished' => $total(self::FINISHED)];
    }

    /** Sends an answer to the customer, or saves a note only the platform team can read. */
    public function write(Request $request, int $ticketId, string $text, bool $internal): void
    {
        DB::transaction(function () use ($request, $ticketId, $text, $internal): void {
            $ticket = SupportTicket::whereKey($ticketId)->lockForUpdate()->firstOrFail();
            $before = self::status($ticket->status);
            if (! $internal && in_array($before, self::FINISHED, true)) {
                throw ValidationException::withMessages(['message' => 'This ticket is '.$before.'. Set its status to Open before you answer.']);
            }
            $message = SupportTicketMessage::create(['ticket_id' => $ticket->id, 'sender_user_id' => $request->user()->id, 'message' => $text, 'is_internal' => $internal ? '1' : '0']);
            if (! $internal) {
                $ticket->update(['status' => 'waiting', 'last_response_at' => now()]);
                $this->tellCustomer($ticket, $text);
            }
            // The audit log says who wrote and when. The text itself stays in the ticket.
            $this->audit->record($request, $internal ? 'platform.support_ticket.note_added' : 'platform.support_ticket.replied', 'SupportTicket', $ticket->public_id,
                ['status' => $before], ['status' => self::status($ticket->status), 'message_id' => $message->id], $internal ? 'Internal note' : 'Answer to the customer');
        });
    }

    public function changeStatus(Request $request, int $ticketId, string $status): bool
    {
        return DB::transaction(function () use ($request, $ticketId, $status): bool {
            $ticket = SupportTicket::whereKey($ticketId)->lockForUpdate()->firstOrFail();
            $before = $ticket->status;
            if ($before === $status) {
                return false;
            }
            $ticket->update(['status' => $status] + match ($status) {
                'resolved' => ['resolved_at' => now(), 'closed_at' => null],
                'closed' => ['closed_at' => now()],
                default => ['resolved_at' => null, 'closed_at' => null],
            });
            $this->audit->record($request, 'platform.support_ticket.status_changed', 'SupportTicket', $ticket->public_id, ['status' => $before], ['status' => $status], 'Status changed');

            return true;
        });
    }

    /** The customer wrote again, so the ticket is back with the platform team. */
    public static function customerWrote(int $ticketId): void
    {
        DB::table('support_tickets')->where('id', $ticketId)->update(['last_response_at' => now(), 'updated_at' => now()]);
        DB::table('support_tickets')->where('id', $ticketId)->where('status', 'waiting')->update(['status' => 'open']);
    }

    private function tellCustomer(SupportTicket $ticket, string $text): void
    {
        $business = $ticket->business_id ? DB::table('businesses')->where('id', $ticket->business_id)->value('public_id') : null;
        MemberNotifier::send($ticket->user_id, $ticket->business_id, 'support_reply', ['title' => 'Support answered your ticket',
            'message' => ($ticket->subject ?: $ticket->ticket_number).': '.Str::limit($text, 500), 'category' => 'support',
            'ticket_id' => $ticket->public_id, 'business_id' => $business, 'route' => '/support/help', 'action_label' => 'Open support']);
    }
}
