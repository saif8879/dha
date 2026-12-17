<?php

namespace App\Services\Meta;

use App\Services\Crm\LeadNotificationService;
use App\Services\Social\SocialApiException;
use App\Services\Social\SocialLeadService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Facebook and Instagram Lead Ads webhooks. Meta's "leadgen" webhook carries only ids, so the answers are read from
 * the Graph API with the business's connected Meta account. Each Meta lead becomes one CRM lead.
 */
class MetaLeadIngestionService
{
    public function __construct(private readonly MetaLeadAdsService $leadAds) {}

    /** Meta's subscription check (GET hub.challenge). */
    public function challenge(Request $request): ?string
    {
        $token = (string) config('services.meta.webhook_verify_token');
        $mode = (string) ($request->query('hub_mode') ?? $request->query('hub.mode'));
        $given = (string) ($request->query('hub_verify_token') ?? $request->query('hub.verify_token'));
        $challenge = (string) ($request->query('hub_challenge') ?? $request->query('hub.challenge'));

        return $token !== '' && $mode === 'subscribe' && hash_equals($token, $given) && $challenge !== '' ? $challenge : null;
    }

    public function ingest(Request $request): array
    {
        $secret = (string) config('services.meta.app_secret');
        $signature = (string) $request->header('X-Hub-Signature-256');
        // SECURITY FIX: fail closed. Without the app secret anybody could post fake leads into any
        // business that has a mapped form id.
        abort_if($secret === '', 503, 'Meta webhook is not configured.');
        abort_unless($signature !== '' && hash_equals('sha256='.hash_hmac('sha256', $request->getContent(), $secret), $signature), 401, 'Invalid Meta webhook signature.');

        $created = 0;
        $duplicates = 0;
        $pending = 0;
        $failed = 0;
        foreach ($request->input('entry', []) as $entry) {
            foreach ($entry['changes'] ?? [] as $change) {
                if (($change['field'] ?? '') !== 'leadgen') {
                    continue;
                }
                $value = (array) ($change['value'] ?? []);
                $leadId = (string) ($value['leadgen_id'] ?? '');
                $formId = (string) ($value['form_id'] ?? '');
                if ($leadId === '' || $formId === '') {
                    continue;
                }
                $eventKey = (string) ($entry['id'] ?? 'meta').':'.$leadId;
                if (DB::table('ad_lead_events')->where('provider', 'meta')->where(fn ($q) => $q->where('provider_event_id', $eventKey)->orWhere('provider_lead_id', $leadId))->exists()) {
                    $duplicates++;

                    continue;
                }
                $mapping = $this->mapping($formId, (string) ($value['page_id'] ?? ''));
                $eventId = DB::table('ad_lead_events')->insertGetId(['business_id' => $mapping->business_id ?? null, 'provider' => 'meta', 'provider_event_id' => $eventKey,
                    'provider_form_id' => $formId, 'provider_lead_id' => $leadId, 'payload' => json_encode($value), 'processing_status' => $mapping ? 'processing' : 'pending_mapping',
                    'received_at' => now()]);
                if (! $mapping) {
                    $pending++;

                    continue;
                }
                match ($this->process($eventId)) {
                    'processed' => $created++,
                    'duplicate' => $duplicates++,
                    default => $failed++,
                };
            }
        }

        return compact('created', 'duplicates', 'pending', 'failed');
    }

    /** Reads the lead from Meta and saves it in the CRM. Safe to run again for a failed or pending event. */
    public function process(int $eventId): string
    {
        $event = DB::table('ad_lead_events')->where('id', $eventId)->first();
        if (! $event || $event->processing_status === 'processed') {
            return 'processed';
        }
        $value = (array) json_decode((string) $event->payload, true);
        $mapping = $this->mapping((string) $event->provider_form_id, (string) ($value['page_id'] ?? ''));
        if (! $mapping) {
            DB::table('ad_lead_events')->where('id', $eventId)->update(['processing_status' => 'pending_mapping']);

            return 'pending_mapping';
        }
        $fail = function (string $message) use ($eventId, $mapping) {
            DB::table('ad_lead_events')->where('id', $eventId)->update(['business_id' => $mapping->business_id, 'processing_status' => 'failed', 'error_message' => Str::limit($message, 250)]);

            return 'failed';
        };
        if (empty($value['field_data'])) {
            $account = DB::table('social_accounts')->where('id', $mapping->social_account_id)->where('status', 'connected')->first()
                ?? $this->leadAds->accounts((int) $mapping->business_id)->first();
            if (! $account) {
                return $fail('Connect the Meta account again to read this lead.');
            }
            try {
                $value = array_merge($value, $this->leadAds->fetchLead($account, (string) $event->provider_lead_id));
            } catch (SocialApiException $e) {
                Log::warning('Meta lead could not be read', ['event_id' => $eventId, 'code' => $e->errorCode]);

                return $fail($e->getMessage());
            }
        }
        $fields = $this->fields($value, (array) json_decode((string) ($mapping->field_mapping ?? '[]'), true));
        $sourceCode = strtolower((string) ($value['platform'] ?? '')) === 'ig' ? 'instagram_lead_ads' : 'facebook_lead_ads';
        $defaults = $this->defaults((int) $mapping->business_id, $mapping->pipeline_id, $sourceCode);
        if (! $defaults) {
            return $fail('Configure an active pipeline with a stage and an open lead status.');
        }
        $leadId = (string) $event->provider_lead_id;
        $campaignId = isset($value['campaign_id']) ? DB::table('ad_campaigns')->where('business_id', $mapping->business_id)->where('provider_campaign_id', (string) $value['campaign_id'])->value('id') : null;
        $attribution = array_filter(['meta_form_id' => $event->provider_form_id, 'meta_page_id' => $value['page_id'] ?? null, 'platform' => $value['platform'] ?? null,
            'ad_id' => $value['ad_id'] ?? null, 'ad_name' => $value['ad_name'] ?? null, 'adset_id' => $value['adset_id'] ?? null, 'campaign_id' => $value['campaign_id'] ?? null,
            'campaign_name' => $value['campaign_name'] ?? null, 'is_organic' => $value['is_organic'] ?? null, 'field_data' => $value['field_data'] ?? []], fn ($v) => $v !== null);

        return DB::transaction(function () use ($eventId, $mapping, $defaults, $fields, $leadId, $campaignId, $attribution) {
            $existing = DB::table('leads')->where('business_id', $mapping->business_id)->where('external_source', 'meta')->where('external_lead_id', $leadId)->first()
                ?? $this->sameContact((int) $mapping->business_id, $fields['email'], $fields['mobile']);
            $values = array_filter(['branch_id' => $mapping->branch_id, 'email' => $fields['email'], 'mobile' => $fields['mobile'], 'requirement' => $fields['requirement'],
                'company_name' => $fields['company'], 'location_text' => $fields['city'], 'campaign_id' => $campaignId], fn ($v) => $v !== null) + ['updated_at' => now()];
            if ($existing) {
                // Same person again (or Meta re-sent the lead): keep their lead and record the new form answers.
                $metadata = (array) json_decode((string) $existing->metadata, true);
                $metadata['meta_leads'] = array_slice(array_merge($metadata['meta_leads'] ?? [], [$attribution + ['lead_id' => $leadId]]), -10);
                DB::table('leads')->where('id', $existing->id)->update(['metadata' => json_encode($metadata), 'last_activity_at' => now()] + array_filter($values, fn ($v, $k) => $existing->{$k} === null || $k === 'updated_at', ARRAY_FILTER_USE_BOTH));
                $leadRow = $existing->id;
                $status = $existing->external_lead_id === $leadId ? 'duplicate' : 'processed';
            } else {
                [$first, $last] = array_pad(preg_split('/\s+/', $fields['name'] ?: 'Meta Lead', 2), 2, null);
                $leadRow = DB::table('leads')->insertGetId($values + ['public_id' => (string) Str::ulid(), 'business_id' => $mapping->business_id, 'pipeline_id' => $defaults->pipeline_id,
                    'stage_id' => $defaults->stage_id, 'status_id' => $defaults->status_id, 'source_id' => $defaults->source_id, 'external_source' => 'meta', 'external_lead_id' => $leadId,
                    'first_name' => Str::limit($first ?: 'Meta Lead', 100, ''), 'last_name' => $last ? Str::limit($last, 100, '') : null, 'currency' => 'INR',
                    'metadata' => json_encode($attribution), 'last_activity_at' => now(), 'created_at' => now()]);
                $status = 'processed';
            }
            DB::table('lead_activities')->insert(['public_id' => (string) Str::ulid(), 'business_id' => $mapping->business_id, 'branch_id' => $mapping->branch_id, 'lead_id' => $leadRow, 'activity_type' => 'meta_lead_form',
                'subject' => ($attribution['platform'] ?? '') === 'ig' ? 'Instagram lead form submitted' : 'Facebook lead form submitted',
                'description' => Str::limit(collect($attribution['field_data'] ?? [])->map(fn ($f) => ($f['name'] ?? '').': '.implode(', ', (array) ($f['values'] ?? [])))->implode("\n"), 2000),
                'activity_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
            DB::table('ad_lead_events')->where('id', $eventId)->update(['business_id' => $mapping->business_id, 'processing_status' => 'processed', 'lead_id' => $leadRow, 'processed_at' => now(), 'error_message' => null]);
            DB::table('ad_lead_forms')->where('id', $mapping->id)->update(['last_synced_at' => now()->toDateTimeString(), 'updated_at' => now()]);
            DB::afterCommit(fn () => app(LeadNotificationService::class)->changed($leadRow, $existing));

            return $status;
        });
    }

    /** A form saved in Dhanode, or (once) a new form of a Page that exactly one business manages. */
    private function mapping(string $formId, string $pageId): ?object
    {
        $mapping = DB::table('ad_lead_forms')->where('provider_form_id', $formId)->first();
        if ($mapping) {
            return $mapping->status === 'active' ? $mapping : null;
        }
        $owners = $pageId !== '' ? $this->leadAds->businessesForPage($pageId) : [];
        if (count($owners) !== 1) {
            return null;
        }
        $id = DB::table('ad_lead_forms')->insertGetId(['business_id' => $owners[0]['business_id'], 'social_account_id' => $owners[0]['social_account_id'], 'provider_form_id' => $formId,
            'name' => 'Lead form '.$formId, 'field_mapping' => json_encode([]), 'status' => 'active', 'created_at' => now(), 'updated_at' => now()]);

        return DB::table('ad_lead_forms')->where('id', $id)->first();
    }

    /** @return array{name: ?string, email: ?string, mobile: ?string, requirement: ?string, company: ?string, city: ?string} */
    private function fields(array $value, array $mapping): array
    {
        $answers = collect($value['field_data'] ?? [])->mapWithKeys(fn ($f) => [strtolower((string) ($f['name'] ?? '')) => trim((string) (((array) ($f['values'] ?? []))[0] ?? ''))])->filter();
        // Custom questions can be mapped to a lead field in Dhanode (question key => name|email|mobile|requirement|company|city).
        $mapped = [];
        foreach ($mapping as $question => $target) {
            if (is_string($target) && $answers->has(strtolower((string) $question))) {
                $mapped[$target] = $answers->get(strtolower((string) $question));
            }
        }
        $pick = fn (string $target, array $keys) => $mapped[$target] ?? collect($keys)->map(fn ($k) => $answers->get($k))->filter()->first();
        $name = $pick('name', ['full_name', 'name']) ?: trim($answers->get('first_name', '').' '.$answers->get('last_name', ''));
        $email = $pick('email', ['email', 'work_email']);
        $mobile = $pick('mobile', ['phone_number', 'phone', 'mobile', 'work_phone_number']);

        return [
            'name' => $name !== '' ? Str::limit($name, 200, '') : null,
            'email' => $email && filter_var($email, FILTER_VALIDATE_EMAIL) ? Str::lower(Str::limit($email, 190, '')) : null,
            'mobile' => $mobile ? Str::limit(preg_replace('/[^\d+]/', '', $mobile), 30, '') : null,
            'requirement' => ($r = $pick('requirement', ['message', 'comments', 'requirement'])) ? Str::limit($r, 1000, '') : null,
            'company' => ($c = $pick('company', ['company_name', 'company'])) ? Str::limit($c, 190, '') : null,
            'city' => ($c = $pick('city', ['city', 'location'])) ? Str::limit($c, 190, '') : null,
        ];
    }

    /** The same person, matched only by email or phone (never by name). */
    private function sameContact(int $businessId, ?string $email, ?string $mobile): ?object
    {
        if (! $email && ! $mobile) {
            return null;
        }
        $digits = $mobile ? substr(preg_replace('/\D/', '', $mobile), -10) : null;

        return DB::table('leads')->where('business_id', $businessId)->whereNull('deleted_at')
            ->where(function ($q) use ($email, $digits) {
                if ($email) {
                    $q->orWhereRaw('LOWER(TRIM(email)) = ?', [$email]);
                }
                if ($digits && strlen($digits) === 10) {
                    $q->orWhere('mobile', 'like', '%'.$digits);
                }
            })->orderByDesc('id')->first();
    }

    private function defaults(int $businessId, ?int $pipelineId, string $sourceCode): ?object
    {
        // A legacy business-specific "meta" source keeps being used where one was set up.
        $legacy = DB::table('lead_sources')->where('business_id', $businessId)->whereIn('code', ['meta', 'facebook', 'facebook_ads'])->value('id');
        $base = app(SocialLeadService::class)->defaults($businessId, $sourceCode);
        if ($legacy && $sourceCode === 'facebook_lead_ads') {
            $base['source_id'] = (int) $legacy;
        }
        if ($pipelineId) {
            $stage = DB::table('lead_pipelines')->join('lead_pipeline_stages', 'lead_pipeline_stages.pipeline_id', '=', 'lead_pipelines.id')
                ->where('lead_pipelines.business_id', $businessId)->where('lead_pipelines.id', $pipelineId)->where('lead_pipelines.status', 'active')
                ->orderBy('lead_pipeline_stages.sort_order')->value('lead_pipeline_stages.id');
            if (! $stage) {
                return null;
            }
            $base['pipeline_id'] = $pipelineId;
            $base['stage_id'] = (int) $stage;
        }

        return (object) $base;
    }
}
