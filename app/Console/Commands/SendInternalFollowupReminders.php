<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Notifications\InternalFollowupReminder;
use App\Services\Crm\FollowupService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SendInternalFollowupReminders extends Command
{
    protected $signature = 'leads:send-followup-reminders';

    protected $description = 'Deliver due internal employee follow-up reminders (never customer messages)';

    public function handle(): int
    {
        DB::table('lead_followups')->whereIn('status', FollowupService::OPEN)->whereNull('reminder_sent_at')
            ->whereNotNull('reminder_at')->where('reminder_at', '<=', now())->orderBy('id')->chunkById(100, function ($rows) {
                foreach ($rows as $row) {
                    DB::transaction(function () use ($row) {
                        $f = DB::table('lead_followups')->where('id', $row->id)->lockForUpdate()->first();
                        if (! $f || $f->reminder_sent_at || ! in_array($f->status, FollowupService::OPEN)) {
                            return;
                        }
                        $lead = DB::table('leads')->where('id', $f->lead_id)->whereNull('deleted_at')->first();
                        $user = User::where('id', $f->assigned_to)->where('status', 'active')->first();
                        if (! $lead || ! $user || ! collect(app(FollowupService::class)->employees($lead))->contains('id', $user->id)) {
                            return;
                        }
                        $overdue = Carbon::parse($f->scheduled_at)->lt(now());
                        $title = $overdue ? 'Follow-up overdue' : 'Upcoming follow-up';
                        $message = ucfirst($f->followup_type).' · '.trim($lead->first_name.' '.$lead->last_name).' · '.Carbon::parse($f->scheduled_at)->timezone('Asia/Kolkata')->format('d M Y, h:i A').' IST';
                        $business = DB::table('businesses')->where('id', $f->business_id)->value('public_id');
                        DB::table('notifications')->insert(['id' => (string) Str::uuid(), 'type' => 'lead_followup_reminder',
                            'notifiable_type' => User::class, 'notifiable_id' => (string) $user->id, 'data' => json_encode([
                                'title' => $title, 'message' => $message, 'category' => 'lead', 'business_id' => $business,
                                'followup_id' => $f->id, 'route' => '/leads/followups?tab=all', 'action_label' => 'Open follow-ups']),
                            'created_at' => now(), 'updated_at' => now()]);
                        $user->notify(new InternalFollowupReminder($title, $message));
                        DB::table('lead_followups')->where('id', $f->id)->update(['reminder_sent_at' => now(), 'updated_at' => now()]);
                    });
                }
            });

        return self::SUCCESS;
    }
}
