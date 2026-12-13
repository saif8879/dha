<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\Api\ApiEndpointService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class SupportController extends Controller
{
    public function __construct(
        private readonly ApiEndpointService $endpoints,
        private readonly AuthController $authentication,
    ) {}

    public function createBusinessesProductTrainings(Request $request): Response
    {
        $business = $request->attributes->get('business');
        $data = $request->validate([
            'slot_id' => ['required', 'string', 'max:40'],
            'attendee_ids' => ['nullable', 'array'],
            'attendee_ids.*' => ['string', 'max:26'],
            'topic' => ['nullable', 'string', 'max:190'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $publicId = app(\App\Services\TrainingDemoBookingService::class)->book($request->user(), $business->id, $data['slot_id'], $data);

        return ApiResponse::success($this->trainingBooking($business->id, $publicId) + ['id' => $publicId], 'Training booked', 201);
    }

    public function getBusinessesProductTrainings(Request $request): Response
    {
        $business = $request->attributes->get('business');
        $booking = $this->trainingBooking($business->id, (string) $request->route('booking'));
        abort_unless($booking, 404, 'Training booking not found');

        return ApiResponse::success($booking, 'Training booking loaded');
    }

    public function getBusinessesProductTrainings2(Request $request): Response
    {
        $business = $request->attributes->get('business');
        $rows = DB::table('scheduled_jobs')
            ->where('business_id', $business->id)
            ->where('job_type', 'product_training')
            ->orderByDesc('id')
            ->paginate(max(1, min(100, $request->integer('limit', 20))));

        return ApiResponse::success($rows->items(), 'Training bookings loaded', 200, [
            'pagination' => [
                'current_page' => $rows->currentPage(),
                'per_page' => $rows->perPage(),
                'total' => $rows->total(),
                'last_page' => $rows->lastPage(),
            ],
        ]);
    }

    public function createSupportTickets(Request $request): Response
    {
        return app(\App\Services\Support\TicketSubmissionService::class)->create($request);
    }

    public function getSupportTickets(Request $request): Response
    {
        return $this->endpoints->execute($request, 205);
    }

    public function getSupportTickets2(Request $request): Response
    {
        $ticket = DB::table('support_tickets')
            ->where('public_id', (string) $request->route('ticket'))
            ->where(function ($query) use ($request): void {
                $query->where('user_id', $request->user()->id);
                if ($request->user()->platform_role === 'super_admin') {
                    $query->orWhereNotNull('id');
                }
            })
            ->first();
        abort_unless($ticket, 404, 'Support ticket not found');

        $withZone = function (object $row): object {
            foreach (get_object_vars($row) as $field => $value) {
                if ($value && str_ends_with($field, '_at')) {
                    $row->{$field} = now()->parse($value)->utc()->toIso8601String();
                }
            }

            return $row;
        };

        return ApiResponse::success([
            'ticket' => $withZone($ticket),
            'messages' => DB::table('support_ticket_messages')
                ->where('ticket_id', $ticket->id)
                ->when($request->user()->platform_role !== 'super_admin', fn ($query) => $query->where(function ($q) {
                    $q->whereNull('is_internal')->orWhereIn('is_internal', ['0', 'false']);
                }))
                ->orderBy('id')
                ->get()->map(function ($message) use ($ticket, $withZone) {
                    $withZone($message);
                    $message->attachments = DB::table('support_ticket_attachments')->where('ticket_message_id', $message->id)
                        ->get()->map(fn ($attachment) => \App\Services\Support\TicketSubmissionService::attachmentResource($attachment, $ticket->public_id));
                    return $message;
                }),
        ], 'Support ticket loaded');
    }

    public function createSupportTicketsMessages(Request $request): Response
    {
        return $this->endpoints->execute($request, 207);
    }

    public function downloadSupportAttachment(Request $request): Response
    {
        $attachment = DB::table('support_ticket_attachments as attachments')
            ->join('support_ticket_messages as messages', 'messages.id', '=', 'attachments.ticket_message_id')
            ->join('support_tickets as tickets', 'tickets.id', '=', 'messages.ticket_id')
            ->where('tickets.public_id', (string) $request->route('ticket'))
            ->where('attachments.id', (int) $request->route('attachment'))
            ->when($request->user()->platform_role !== 'super_admin', function ($query) use ($request) {
                $query->where('tickets.user_id', $request->user()->id)->where(function ($q) {
                    $q->whereNull('messages.is_internal')->orWhereIn('messages.is_internal', ['0', 'false']);
                });
            })->select('attachments.*')->first();
        abort_unless($attachment && \Illuminate\Support\Facades\Storage::disk('local')->exists($attachment->file_path), 404);
        return \Illuminate\Support\Facades\Storage::disk('local')->download($attachment->file_path,
            $attachment->original_name, ['Content-Type' => $attachment->mime_type, 'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store']);
    }

    public function getMeSecurity(Request $request): Response
    {
        return $this->authentication->execute($request, 208);
    }

    public function updateMePassword(Request $request): Response
    {
        return $this->authentication->execute($request, 209);
    }

    private function trainingBooking(int $businessId, string $publicId): ?array
    {
        $row = DB::table('scheduled_jobs')
            ->where('business_id', $businessId)
            ->where('job_type', 'product_training')
            ->where('reference_id', $publicId)
            ->first();

        return $row ? [
            'public_id' => $row->reference_id,
            'slot_id' => $row->scheduled_at,
            'status' => $row->status,
            'payload' => json_decode($row->payload ?: '{}', true),
            'created_at' => $row->created_at,
            'updated_at' => $row->updated_at,
        ] : null;
    }
}
