<?php

namespace App\Services\Crm;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class LeadDuplicateService
{
    public function candidates(
        int $businessId,
        ?string $email,
        ?string $countryCode,
        ?string $mobile,
        ?int $excludeLeadId = null,
        int $limit = 5,
        ?string $linkedinUrl = null,
    ): array {
        $email = $this->email($email);
        $mobile = $this->mobile($mobile);
        $countryCode = trim((string) $countryCode) ?: null;
        $linkedin = \App\Rules\LinkedInProfileUrl::normalize($linkedinUrl);
        $hasLinkedIn = $linkedin !== null && Schema::hasColumn('leads', 'linkedin_profile_url');

        if ($email === null && $mobile === null && ! $hasLinkedIn) {
            return [];
        }

        return DB::table('leads')
            ->when(request()->user(), fn ($query) => app(LeadVisibility::class)->apply($query, request(), $businessId))
            ->leftJoin('lead_statuses as statuses', 'statuses.id', '=', 'leads.status_id')
            ->where('leads.business_id', $businessId)
            ->whereNull('leads.deleted_at')
            ->when($excludeLeadId, fn ($query) => $query->where('leads.id', '!=', $excludeLeadId))
            ->where(function ($query) use ($email, $mobile, $countryCode, $hasLinkedIn, $linkedin): void {
                if ($email !== null) {
                    $query->whereRaw('LOWER(TRIM(leads.email)) = ?', [$email]);
                }
                if ($hasLinkedIn) {
                    $query->orWhere('leads.linkedin_profile_url', $linkedin);
                }
                if ($mobile !== null) {
                    $method = $email !== null || $hasLinkedIn ? 'orWhere' : 'where';
                    $query->{$method}(function ($scope) use ($mobile, $countryCode): void {
                        $scope->where('leads.mobile', $mobile);
                        if ($countryCode !== null) {
                            $scope->where(function ($country) use ($countryCode): void {
                                $country->where('leads.mobile_country_code', $countryCode)
                                    ->orWhereNull('leads.mobile_country_code');
                            });
                        }
                    });
                }
            })
            ->latest('leads.created_at')
            ->limit(max(1, min(10, $limit)))
            ->get([
                'leads.id as database_id',
                'leads.public_id as id',
                'leads.first_name',
                'leads.last_name',
                'leads.email',
                'leads.mobile_country_code',
                'leads.mobile',
                'leads.company_name',
                ...($hasLinkedIn ? ['leads.linkedin_profile_url'] : []),
                'leads.created_at',
                'statuses.name as status_name',
            ])
            ->map(function (object $lead) use ($email, $mobile, $countryCode, $hasLinkedIn, $linkedin): array {
                $reasons = [];
                if ($hasLinkedIn && ($lead->linkedin_profile_url ?? null) === $linkedin) {
                    $reasons[] = 'linkedin';
                }
                if ($email !== null && $this->email($lead->email) === $email) {
                    $reasons[] = 'email';
                }
                if (
                    $mobile !== null
                    && $this->mobile($lead->mobile) === $mobile
                    && (
                        $countryCode === null
                        || blank($lead->mobile_country_code)
                        || trim((string) $lead->mobile_country_code) === $countryCode
                    )
                ) {
                    $reasons[] = 'mobile';
                }

                return [
                    'database_id' => (int) $lead->database_id,
                    'id' => $lead->id,
                    'name' => trim($lead->first_name.' '.($lead->last_name ?? '')),
                    'email' => $lead->email,
                    'mobile' => trim(($lead->mobile_country_code ?? '').' '.($lead->mobile ?? '')),
                    'company_name' => $lead->company_name,
                    'status' => $lead->status_name,
                    'created_at' => $lead->created_at,
                    'matched_on' => $reasons,
                ];
            })
            ->values()
            ->all();
    }

    public function forApi(array $candidates): array
    {
        return collect($candidates)
            ->map(fn (array $candidate) => collect($candidate)->except('database_id')->all())
            ->values()
            ->all();
    }

    public function merge(int $businessId, int|string $sourceKey, int|string $targetKey, int $userId): object
    {
        return DB::transaction(function () use ($businessId, $sourceKey, $targetKey, $userId): object {
            $source = $this->lead($businessId, $sourceKey, true);
            $target = $this->lead($businessId, $targetKey, true);

            abort_if((int) $source->id === (int) $target->id, 422, 'Choose another lead to merge into.');

            $source = DB::table('leads')->where('id', $source->id)->lockForUpdate()->first();
            $target = DB::table('leads')->where('id', $target->id)->lockForUpdate()->first();
            abort_if($source->deleted_at !== null || $target->deleted_at !== null, 422, 'One of these leads is no longer available.');

            $updates = [];
            foreach ([
                'last_name', 'email', 'mobile_country_code', 'mobile', 'company_name',
                'location_text', 'expected_purchase_at', 'next_followup_at', 'customer_id',
                'assigned_to', 'budget_min_minor', 'budget_max_minor',
            ] as $field) {
                if (blank($target->{$field}) && filled($source->{$field})) {
                    $updates[$field] = $source->{$field};
                }
            }
            if (blank($target->requirement) && filled($source->requirement)) {
                $updates['requirement'] = $source->requirement;
            } elseif (
                filled($source->requirement)
                && trim((string) $source->requirement) !== trim((string) $target->requirement)
            ) {
                $updates['requirement'] = trim((string) $target->requirement)
                    .PHP_EOL.PHP_EOL.'Merged enquiry ('.$source->public_id.'): '.trim((string) $source->requirement);
            }

            $targetMetadata = json_decode((string) $target->metadata, true) ?: [];
            $targetMetadata['merged_leads'] = collect($targetMetadata['merged_leads'] ?? [])
                ->push([
                    'id' => $source->public_id,
                    'name' => trim($source->first_name.' '.($source->last_name ?? '')),
                    'merged_at' => now()->toIso8601String(),
                    'merged_by' => $userId,
                ])
                ->unique('id')
                ->values()
                ->all();
            $updates['metadata'] = json_encode($targetMetadata);
            $updates['last_activity_at'] = now();
            $updates['updated_at'] = now();
            DB::table('leads')->where('id', $target->id)->update($updates);
            app(LeadNotificationService::class)->changed($target->id, $target);

            $this->moveCustomFields((int) $source->id, (int) $target->id);
            $this->moveTags((int) $source->id, (int) $target->id);
            $this->moveRelations((int) $source->id, (int) $target->id);

            $sourceMetadata = json_decode((string) $source->metadata, true) ?: [];
            $sourceMetadata['merged_into'] = [
                'id' => $target->public_id,
                'merged_at' => now()->toIso8601String(),
                'merged_by' => $userId,
            ];
            DB::table('leads')->where('id', $source->id)->update([
                'metadata' => json_encode($sourceMetadata),
                'deleted_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('lead_activities')->insert([
                'public_id' => (string) Str::ulid(),
                'business_id' => $businessId,
                'branch_id' => $target->branch_id,
                'lead_id' => $target->id,
                'actor_user_id' => $userId,
                'activity_type' => 'lead_merged',
                'subject' => 'Possible duplicate merged',
                'description' => 'Merged lead '.$source->public_id.' into this lead.',
                'activity_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return DB::table('leads')->where('id', $target->id)->first();
        });
    }

    private function lead(int $businessId, int|string $key, bool $includeDeleted = false): object
    {
        $query = DB::table('leads')->where('business_id', $businessId)
            ->when(request()->user(), fn ($query) => app(LeadVisibility::class)->apply($query, request(), $businessId))
            ->where(is_numeric($key) ? 'id' : 'public_id', $key);
        if (! $includeDeleted) {
            $query->whereNull('deleted_at');
        }

        return $query->firstOrFail();
    }

    private function moveCustomFields(int $sourceId, int $targetId): void
    {
        DB::table('lead_custom_field_values')->where('lead_id', $sourceId)
            ->orderBy('id')
            ->get()
            ->each(function (object $value) use ($sourceId, $targetId): void {
                $exists = DB::table('lead_custom_field_values')
                    ->where('lead_id', $targetId)
                    ->where('custom_field_id', $value->custom_field_id)
                    ->exists();
                if ($exists) {
                    DB::table('lead_custom_field_values')->where('id', $value->id)->delete();
                } else {
                    DB::table('lead_custom_field_values')->where('id', $value->id)
                        ->where('lead_id', $sourceId)
                        ->update(['lead_id' => $targetId, 'updated_at' => now()]);
                }
            });
    }

    private function moveTags(int $sourceId, int $targetId): void
    {
        $tags = DB::table('lead_tag')->where('lead_id', $sourceId)->pluck('tag_id');
        foreach ($tags as $tagId) {
            DB::table('lead_tag')->insertOrIgnore(['lead_id' => $targetId, 'tag_id' => $tagId]);
        }
        DB::table('lead_tag')->where('lead_id', $sourceId)->delete();
    }

    private function moveRelations(int $sourceId, int $targetId): void
    {
        Collection::make([
            'lead_assignments',
            'lead_activities',
            'lead_remarks',
            'lead_followups',
            'lead_import_rows',
            'customer_services',
            'whatsapp_contacts',
            'whatsapp_conversations',
            'ai_generations',
            'ai_lead_analyses',
            'feedback_requests',
            'ad_lead_events',
            'employee_ratings',
        ])->each(function (string $table) use ($sourceId, $targetId): void {
            if (Schema::hasTable($table) && Schema::hasColumn($table, 'lead_id')) {
                DB::table($table)->where('lead_id', $sourceId)->update(['lead_id' => $targetId]);
            }
        });
    }

    private function email(?string $value): ?string
    {
        $value = Str::lower(trim((string) $value));

        return $value !== '' ? $value : null;
    }

    private function mobile(?string $value): ?string
    {
        $value = preg_replace('/\D+/', '', (string) $value);

        return $value !== '' ? $value : null;
    }
}
