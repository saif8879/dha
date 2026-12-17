<?php

namespace App\Services\Crm;

use Illuminate\Support\Facades\DB;

/** Rules that must hold after any lead is created or changed, whichever screen, API or integration changed it. */
class LeadLifecycleService
{
    /** Stage code => [name, sort order, win probability, matching lead status]. */
    public const SALES_STAGES = [
        'contacted' => ['Customer Contacted', 2, 20, 'contacted'],
        'qualified' => ['Qualified', 3, 40, 'qualified'],
        'appointment_booked' => ['Appointment Booked', 4, 55, 'appointment_booked'],
        'proposal_sent' => ['Proposal Shared', 5, 70, 'proposal_shared'],
    ];

    public function sync(int $leadId): void
    {
        app(CustomerLinkService::class)->linkLead($leadId);
        $lead = DB::table('leads')->where('id', $leadId)->first();
        if (! $lead) {
            return;
        }
        if ($this->closed($lead)) {
            $this->stampClosed($lead);
            $this->syncClosedStage($lead);
            $this->cancelOpenFollowups($lead);
        } else {
            $this->syncStage($lead);
        }
    }

    public function closed(object $lead): bool
    {
        if ($lead->converted_at || $lead->lost_at) {
            return true;
        }
        $status = DB::table('lead_statuses')->where('id', $lead->status_id)->first(['category', 'is_final']);

        return $status && (filter_var($status->is_final, FILTER_VALIDATE_BOOLEAN) || in_array($status->category, ['won', 'lost'], true));
    }

    public function ensureSalesStages(int $pipelineId): void
    {
        $existing = DB::table('lead_pipeline_stages')->where('pipeline_id', $pipelineId)->pluck('code')->all();
        foreach (self::SALES_STAGES as $code => [$name, $order, $probability, $status]) {
            if (in_array($code, $existing, true)) {
                continue;
            }
            DB::table('lead_pipeline_stages')->insertOrIgnore([
                'pipeline_id' => $pipelineId, 'lead_status_id' => DB::table('lead_statuses')->whereNull('business_id')->where('code', $status)->value('id'),
                'name' => $name, 'code' => $code, 'sort_order' => $order, 'win_probability' => $probability,
                'is_won' => false, 'is_lost' => false, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    private function syncStage(object $lead): void
    {
        $status = DB::table('lead_statuses')->where('id', $lead->status_id)->value('code');
        $code = collect(self::SALES_STAGES)->search(fn ($stage) => $stage[3] === $status);
        if (! $code) {
            return;
        }
        $this->ensureSalesStages((int) $lead->pipeline_id);
        $stage = DB::table('lead_pipeline_stages')->where('pipeline_id', $lead->pipeline_id)->where('code', $code)->value('id');
        if ($stage && (int) $stage !== (int) $lead->stage_id) {
            DB::table('leads')->where('id', $lead->id)->update(['stage_id' => $stage]);
        }
    }

    /** A lead given a Won or Lost stage in any way gets its won or lost time, so "Won leads" on the dashboard counts it. */
    private function stampClosed(object $lead): void
    {
        if ($lead->converted_at || $lead->lost_at) {
            return;
        }
        $category = DB::table('lead_statuses')->where('id', $lead->status_id)->value('category');
        if (in_array($category, ['won', 'lost'], true)) {
            DB::table('leads')->where('id', $lead->id)->update([$category === 'won' ? 'converted_at' : 'lost_at' => now()]);
            $lead->{$category === 'won' ? 'converted_at' : 'lost_at'} = now();
        }
    }

    /** A won or lost lead sits in the won or lost stage. Pipelines started with only "New" get that stage here. */
    private function syncClosedStage(object $lead): void
    {
        $won = $lead->converted_at || (! $lead->lost_at && DB::table('lead_statuses')->where('id', $lead->status_id)->value('category') === 'won');
        $flag = $won ? 'is_won' : 'is_lost';
        $stages = fn () => DB::table('lead_pipeline_stages')->where('pipeline_id', $lead->pipeline_id);
        if ($stages()->where('id', $lead->stage_id)->where($flag, true)->exists()) {
            return;
        }
        $stage = $stages()->where($flag, true)->orderBy('sort_order')->value('id');
        if (! $stage) {
            $stages()->insertOrIgnore(['pipeline_id' => $lead->pipeline_id, 'lead_status_id' => null, 'name' => $won ? 'Converted' : 'Lost', 'code' => $won ? 'converted' : 'lost',
                'sort_order' => $won ? 90 : 91, 'win_probability' => $won ? 100 : 0, 'is_won' => $won, 'is_lost' => ! $won, 'created_at' => now(), 'updated_at' => now()]);
            $stage = $stages()->where($flag, true)->value('id');
        }
        if ($stage) {
            DB::table('leads')->where('id', $lead->id)->update(['stage_id' => $stage]);
        }
    }

    private function cancelOpenFollowups(object $lead): void
    {
        $open = DB::table('lead_followups')->where('lead_id', $lead->id)->whereIn('status', FollowupService::OPEN);
        (clone $open)->where('auto_reply_enabled', true)->update(['auto_reply_status' => 'cancelled']);
        $cancelled = $open->update([
            'status' => 'cancelled', 'result_note' => 'Cancelled automatically because the lead was closed.',
            'auto_reply_enabled' => false, 'updated_at' => now(),
        ]);
        if ($cancelled || $lead->next_followup_at) {
            app(FollowupService::class)->syncNext((int) $lead->id);
        }
    }
}
