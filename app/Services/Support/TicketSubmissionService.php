<?php

namespace App\Services\Support;

use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class TicketSubmissionService
{
    public function create(Request $request)
    {
        $data = $request->validate([
            'category' => ['required', 'string', 'max:80'],
            'subject' => ['required', 'string', 'max:200'],
            'description' => ['required', 'string', 'max:10000'],
            'priority' => ['nullable', 'in:low,medium,high,urgent'],
            'business_id' => ['nullable', 'string', 'max:26'],
            'attachments' => ['nullable', 'array', 'max:6'],
            'attachments.*' => ['file', 'mimes:jpg,jpeg,png,webp,mp4,mov,webm', 'max:51200'],
        ]);
        $key = (string) ($request->header('Idempotency-Key') ?: $request->input('idempotency_key'));
        if ($key === '' || strlen($key) > 190) {
            throw ValidationException::withMessages(['idempotency_key' => 'A valid Idempotency-Key is required.']);
        }
        $files = $request->file('attachments', []);
        $images = 0;
        $videos = 0;
        $fileHashes = [];
        foreach ($files as $index => $file) {
            $isImage = str_starts_with((string) $file->getMimeType(), 'image/');
            $isImage ? $images++ : $videos++;
            if ($isImage && $file->getSize() > 10 * 1024 * 1024) {
                throw ValidationException::withMessages(["attachments.{$index}" => 'Each screenshot must be 10 MB or smaller.']);
            }
            $fileHashes[] = [$file->getClientOriginalName(), hash_file('sha256', $file->getRealPath())];
        }
        if ($images > 5 || $videos > 1) {
            throw ValidationException::withMessages(['attachments' => 'Attach up to 5 screenshots and 1 video.']);
        }
        $businessId = null;
        $businessPublicId = $data['business_id'] ?? $request->header('X-Business-Id');
        if ($businessPublicId) {
            $business = DB::table('businesses')->where('public_id', $businessPublicId)->whereNull('deleted_at')->first();
            abort_unless($business, 404, 'Business not found.');
            $member = DB::table('business_user')->where('business_id', $business->id)
                ->where('user_id', $request->user()->id)->where('employment_status', 'active')->exists();
            abort_unless($member || $business->owner_user_id === $request->user()->id, 403, 'Business access denied.');
            $businessId = $business->id;
        }
        $fields = ['category' => $data['category'], 'subject' => $data['subject'],
            'description' => $data['description'], 'priority' => $data['priority'] ?? 'medium'];
        $hash = hash('sha256', json_encode(['support-ticket-create', $fields, $businessId, $fileHashes]));
        $stored = [];
        try {
            return DB::transaction(function () use ($request, $key, $businessId, $fields, $hash, $files, &$stored) {
                // Serialize retries for this user, including multipart retries
                // whose HTTP boundary changes but whose content does not.
                DB::table('users')->where('id', $request->user()->id)->lockForUpdate()->first();
                $existing = DB::table('api_idempotency_keys')->where('user_id', $request->user()->id)
                    ->where('business_id', $businessId)->where('key', $key)->first();
                if ($existing) {
                    abort_unless(hash_equals($existing->request_hash, $hash), 409, 'Idempotency key reused with different ticket details.');
                    abort_unless($existing->response_body, 409, 'This ticket request is already in progress.');
                    return response()->json(json_decode($existing->response_body, true), $existing->response_status);
                }
                $publicId = (string) Str::ulid();
                $ticket = array_merge($fields, ['public_id' => $publicId, 'user_id' => $request->user()->id,
                    'business_id' => $businessId, 'ticket_number' => 'SUP-'.$publicId, 'status' => 'open',
                    'created_at' => now(), 'updated_at' => now()]);
                $ticketId = DB::table('support_tickets')->insertGetId($ticket);
                $messageId = DB::table('support_ticket_messages')->insertGetId(['ticket_id' => $ticketId,
                    'sender_user_id' => $request->user()->id, 'message' => $fields['description'],
                    'is_internal' => '0', 'created_at' => now(), 'updated_at' => now()]);
                $attachments = [];
                foreach ($files as $file) {
                    $path = $file->store('support-tickets/'.$publicId, 'local');
                    if (! $path) {
                        throw new \RuntimeException('Ticket attachment could not be saved. Please retry.');
                    }
                    $stored[] = $path;
                    $attachment = ['ticket_message_id' => $messageId, 'file_path' => $path,
                        'original_name' => basename(str_replace('\\', '/', $file->getClientOriginalName())),
                        'mime_type' => $file->getMimeType(), 'file_size' => $file->getSize(),
                        'created_at' => now(), 'updated_at' => now()];
                    $id = DB::table('support_ticket_attachments')->insertGetId($attachment);
                    $attachments[] = self::attachmentResource((object) ($attachment + ['id' => $id]), $publicId);
                }
                $response = ApiResponse::success($ticket + ['id' => $publicId, 'attachments' => $attachments], 'Support ticket submitted', 201);
                DB::table('api_idempotency_keys')->insert(['user_id' => $request->user()->id, 'business_id' => $businessId,
                    'key' => $key, 'request_hash' => $hash, 'response_status' => 201, 'response_body' => $response->getContent(),
                    'locked_until' => null, 'expires_at' => now()->addDay(), 'created_at' => now(), 'updated_at' => now()]);
                return $response;
            });
        } catch (\Throwable $error) {
            foreach ($stored as $path) {
                Storage::disk('local')->delete($path);
            }
            throw $error;
        }
    }

    public static function attachmentResource(object $attachment, string $ticket): array
    {
        return ['id' => $attachment->id, 'name' => $attachment->original_name,
            'mime_type' => $attachment->mime_type, 'size' => (int) $attachment->file_size,
            'url' => route('api.v1.support.attachment', ['ticket' => $ticket, 'attachment' => $attachment->id])];
    }
}
