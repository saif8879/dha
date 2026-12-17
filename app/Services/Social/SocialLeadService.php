<?php

namespace App\Services\Social;

use App\Models\Lead;
use App\Services\Crm\LeadNotificationService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Turns Instagram and Threads interactions into CRM leads.
 * The match key is the platform's own account id (Instagram) or handle (Threads) for this business, stored as
 * external_source + external_lead_id. Leads are never merged by display name, and an Instagram person is never
 * matched to a WhatsApp or Threads person with the same name or username.
 */
class SocialLeadService
{
    public const SOURCES = ['instagram_dm', 'instagram_comment', 'instagram_lead_ads', 'instagram_reel', 'threads_reply', 'threads_mention'];

    /**
     * @param  array{name?: ?string, username?: ?string, requirement?: ?string, assigned_to?: ?int, actor_id?: ?int, campaign?: ?string}  $person
     */
    public function upsert(int $businessId, string $sourceCode, string $platform, string $externalId, array $person, string $activity): Lead
    {
        return DB::transaction(function () use ($businessId, $sourceCode, $platform, $externalId, $person, $activity) {
            $key = $platform.':'.$externalId;
            $lead = Lead::where('business_id', $businessId)->where('external_source', $platform)->where('external_lead_id', $key)->lockForUpdate()->first();
            $username = isset($person['username']) ? Str::limit(ltrim((string) $person['username'], '@'), 95, '') : null;
            if (! $lead) {
                $defaults = $this->defaults($businessId, $sourceCode);
                $name = trim((string) ($person['name'] ?? '')) ?: ($username ? '@'.$username : SocialEntitlements::label($platform).' user');
                [$first, $last] = array_pad(explode(' ', Str::limit($name, 190, ''), 2), 2, null);
                $lead = Lead::create($defaults + [
                    'public_id' => (string) Str::ulid(), 'business_id' => $businessId, 'branch_id' => null,
                    'external_source' => $platform, 'external_lead_id' => $key,
                    'first_name' => Str::limit($first ?: 'Lead', 95, ''), 'last_name' => $last ? Str::limit($last, 95, '') : null,
                    'requirement' => isset($person['requirement']) ? Str::limit((string) $person['requirement'], 1000) : null,
                    'assigned_to' => $person['assigned_to'] ?? null, 'priority' => 'NORMAL', 'currency' => 'INR',
                    'last_activity_at' => now(),
                    $platform.'_username' => $username,
                    'metadata' => array_filter(['origin' => $sourceCode, 'platform' => $platform, 'username' => $username, 'campaign' => $person['campaign'] ?? null]),
                ]);
                $this->activity($lead, $person['actor_id'] ?? null, 'lead_created', 'Lead created from '.self::sourceName($sourceCode), $activity);
                DB::afterCommit(fn () => rescue(fn () => app(LeadNotificationService::class)->changed($lead->id, null), null, false));
            } else {
                $lead->forceFill(array_filter(['last_activity_at' => now(), $platform.'_username' => $username ?: null,
                    'assigned_to' => $lead->assigned_to ?: ($person['assigned_to'] ?? null)]))->save();
                $this->activity($lead, $person['actor_id'] ?? null, $sourceCode, self::sourceName($sourceCode), $activity);
            }

            return $lead;
        });
    }

    public function activity(Lead $lead, ?int $actorId, string $type, string $subject, string $description): void
    {
        DB::table('lead_activities')->insert(['public_id' => (string) Str::ulid(), 'business_id' => $lead->business_id, 'branch_id' => $lead->branch_id,
            'lead_id' => $lead->id, 'actor_user_id' => $actorId, 'activity_type' => Str::limit($type, 48, ''), 'subject' => Str::limit($subject, 250, ''),
            'description' => Str::limit($description, 2000), 'activity_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
    }

    /** Follow-up reminder through the existing CRM follow-up list. */
    public function followUp(Lead $lead, int $assignedTo, int $createdBy, \DateTimeInterface $at, ?string $notes = null): void
    {
        DB::table('lead_followups')->insert(['business_id' => $lead->business_id, 'branch_id' => $lead->branch_id, 'lead_id' => $lead->id,
            'assigned_to' => $assignedTo, 'created_by' => $createdBy, 'followup_type' => 'message', 'scheduled_at' => $at, 'status' => 'pending',
            'notes' => $notes ? Str::limit($notes, 1000) : null, 'created_at' => now(), 'updated_at' => now()]);
        $lead->forceFill(['next_followup_at' => $at])->save();
    }

    public static function sourceName(string $code): string
    {
        return ['instagram_dm' => 'Instagram DM', 'instagram_comment' => 'Instagram Comment', 'instagram_lead_ads' => 'Instagram Lead Ads',
            'instagram_reel' => 'Instagram Reel Enquiry', 'threads_reply' => 'Threads Reply', 'threads_mention' => 'Threads Mention', 'facebook_lead_ads' => 'Facebook Lead Ads'][$code] ?? $code;
    }

    /** @return array{source_id: int, status_id: int, pipeline_id: int, stage_id: int} */
    /** Source, open status, pipeline and first stage for a new lead; a default pipeline is made when the business has none. */
    public function defaults(int $businessId, string $sourceCode): array
    {
        $sourceId = DB::table('lead_sources')->whereNull('business_id')->where('code', $sourceCode)->value('id')
            ?: DB::table('lead_sources')->insertGetId(['business_id' => null, 'code' => $sourceCode, 'name' => self::sourceName($sourceCode),
                'source_type' => 'social', 'is_system' => true, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
        $statusId = DB::table('lead_statuses')->where(fn ($q) => $q->where('business_id', $businessId)->orWhereNull('business_id'))
            ->where('code', 'new')->orderByDesc('business_id')->value('id') ?: throw new RuntimeException('Default lead status is unavailable.');
        $pipelineId = DB::table('lead_pipelines')->where('business_id', $businessId)->whereNull('branch_id')->where('status', 'active')->orderByDesc('is_default')->value('id')
            ?: DB::table('lead_pipelines')->where('business_id', $businessId)->where('status', 'active')->orderByDesc('is_default')->value('id')
            ?: DB::table('lead_pipelines')->insertGetId(['public_id' => (string) Str::ulid(), 'business_id' => $businessId, 'branch_id' => null,
                'name' => 'Default Pipeline', 'is_default' => true, 'status' => 'active', 'created_at' => now(), 'updated_at' => now()]);
        $stageId = DB::table('lead_pipeline_stages')->where('pipeline_id', $pipelineId)->where('code', 'new')->value('id')
            ?: DB::table('lead_pipeline_stages')->where('pipeline_id', $pipelineId)->orderBy('sort_order')->value('id')
            ?: DB::table('lead_pipeline_stages')->insertGetId(['pipeline_id' => $pipelineId, 'lead_status_id' => $statusId, 'name' => 'New', 'code' => 'new',
                'sort_order' => 1, 'win_probability' => 10, 'is_won' => false, 'is_lost' => false, 'created_at' => now(), 'updated_at' => now()]);

        return ['source_id' => (int) $sourceId, 'status_id' => (int) $statusId, 'pipeline_id' => (int) $pipelineId, 'stage_id' => (int) $stageId];
    }
}
