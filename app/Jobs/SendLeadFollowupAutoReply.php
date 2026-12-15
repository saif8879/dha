<?php

namespace App\Jobs;

use App\Models\LeadFollowup;
use App\Models\User;
use App\Models\WhatsappConversation;
use App\Services\Crm\FollowupService;
use App\Services\Google\GoogleWelcome;
use App\Services\WhatsApp\ConversationService;
use Illuminate\Contracts\Queue\ShouldBeUniqueUntilProcessing;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class SendLeadFollowupAutoReply implements ShouldBeUniqueUntilProcessing, ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $uniqueFor = 3600;

    public function __construct(public readonly int $followupId) {}

    public function uniqueId(): string
    {
        return 'lead-followup-auto-reply-'.$this->followupId;
    }

    public function backoff(): array
    {
        return [60, 300];
    }

    public function handle(ConversationService $conversations): void
    {
        $followup = LeadFollowup::find($this->followupId);
        if (! $followup || ! $followup->auto_reply_enabled || $followup->auto_reply_sent_at) {
            return;
        }
        if ($followup->scheduled_at?->isFuture()) {
            $this->release(max(1, now()->diffInSeconds($followup->scheduled_at)));

            return;
        }
        if (! in_array($followup->status, ['pending', 'scheduled'], true)) {
            $followup->update(['auto_reply_status' => 'cancelled', 'auto_reply_error' => 'Follow-up is no longer active.']);

            return;
        }
        $lead = DB::table('leads')->where('id', $followup->lead_id)->whereNull('deleted_at')->first();
        if (! $lead || $lead->converted_at || $lead->lost_at) {
            $followup->update(['auto_reply_status' => 'cancelled', 'auto_reply_error' => 'Lead was closed before the scheduled message.']);

            return;
        }

        $claimed = LeadFollowup::whereKey($followup->id)
            ->where('auto_reply_enabled', true)
            ->whereNull('auto_reply_sent_at')
            ->whereIn('auto_reply_status', ['scheduled', 'failed'])
            ->update([
                'auto_reply_status' => 'sending',
                'auto_reply_attempts' => DB::raw('auto_reply_attempts + 1'),
                'auto_reply_error' => null,
                'updated_at' => now(),
            ]);
        if (! $claimed) {
            return;
        }

        try {
            $google = str_starts_with((string) $followup->request_key, 'google:');
            $conversation = $google ? app(GoogleWelcome::class)->conversation($followup, $lead) : WhatsappConversation::query()
                ->where('business_id', $followup->business_id)
                ->where('lead_id', $followup->lead_id)
                ->whereHas('whatsappAccount', fn ($query) => $query
                    ->where('connection_status', 'connected')
                    ->whereNull('deleted_at'))
                ->latest('last_message_at')
                ->latest('id')
                ->first();
            if ($google && ! $conversation) {
                $followup->update(['status' => 'cancelled', 'auto_reply_status' => 'cancelled', 'auto_reply_enabled' => false,
                    'auto_reply_error' => 'Google source, WhatsApp account or customer consent is no longer valid.']);
                app(FollowupService::class)->syncNext($lead->id);

                return;
            }
            if (! $conversation) {
                throw new RuntimeException('No connected WhatsApp conversation is linked to this lead.');
            }

            $messageText = trim((string) $followup->auto_reply_message);
            if ($messageText === '') {
                throw new RuntimeException('Scheduled follow-up message is empty.');
            }
            $sender = User::find($followup->assigned_to);
            $message = $conversations->sendText($conversation, $messageText, null, $sender);
            DB::transaction(function () use ($followup, $message, $messageText, $google): void {
                LeadFollowup::whereKey($followup->id)->update([
                    'auto_reply_status' => 'sent',
                    'auto_reply_message_id' => $message->id,
                    'auto_reply_sent_at' => now(),
                    'auto_reply_error' => null,
                    'updated_at' => now(),
                ] + ($google ? ['status' => 'completed', 'completed_at' => now(), 'auto_reply_enabled' => false] : []));
                if ($google) {
                    app(FollowupService::class)->syncNext($followup->lead_id);
                }
                DB::table('lead_activities')->insert([
                    'public_id' => (string) Str::ulid(),
                    'business_id' => $followup->business_id,
                    'branch_id' => $followup->branch_id,
                    'lead_id' => $followup->lead_id,
                    'actor_user_id' => $followup->assigned_to,
                    'activity_type' => 'whatsapp',
                    'subject' => 'Automatic follow-up message sent',
                    'description' => $messageText,
                    'activity_at' => now(),
                    'metadata' => json_encode([
                        'lead_followup_id' => $followup->id,
                        'whatsapp_message_id' => $message->id,
                        'automated' => true,
                    ]),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            });
        } catch (Throwable $exception) {
            LeadFollowup::whereKey($followup->id)->update([
                'auto_reply_status' => 'failed',
                'auto_reply_error' => Str::limit($exception->getMessage(), 2000, ''),
                'updated_at' => now(),
            ]);

            throw $exception;
        }
    }

    public function failed(Throwable $exception): void
    {
        LeadFollowup::whereKey($this->followupId)
            ->whereNull('auto_reply_sent_at')
            ->update([
                'auto_reply_status' => 'failed',
                'auto_reply_error' => Str::limit($exception->getMessage(), 2000, ''),
                'updated_at' => now(),
            ]);
    }
}
