<?php

namespace App\Services\Meta;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class MetaLeadIngestionService
{
    public function ingest(Request $request): array
    {
        $secret = (string) config('services.meta.app_secret');
        $signature = (string) $request->header('X-Hub-Signature-256');
        // SECURITY FIX: fail closed. Without the app secret anybody could post fake leads into any
        // business that has a mapped form id.
        abort_if($secret === '', 503, 'Meta webhook is not configured.');
        abort_unless($signature !== '' && hash_equals('sha256='.hash_hmac('sha256', $request->getContent(), $secret), $signature), 401, 'Invalid Meta webhook signature.');

        $created = 0; $duplicates = 0; $pending = 0;
        foreach ($request->input('entry', []) as $entry) {
            foreach ($entry['changes'] ?? [] as $change) {
                if (($change['field'] ?? '') !== 'leadgen') continue;
                $value = $change['value'] ?? [];
                $leadId = (string) ($value['leadgen_id'] ?? '');
                $formId = (string) ($value['form_id'] ?? '');
                if ($leadId === '' || $formId === '') continue;
                $mapping = DB::table('ad_lead_forms')->where('provider_form_id', $formId)->where('status', 'active')->first();
                $eventKey = (string) ($entry['id'] ?? 'meta').':'.$leadId;
                if (DB::table('ad_lead_events')->where('provider', 'meta')->where(fn ($q) => $q->where('provider_event_id', $eventKey)->orWhere('provider_lead_id', $leadId))->exists()) { $duplicates++; continue; }
                $event = ['business_id' => $mapping->business_id ?? null, 'provider' => 'meta', 'provider_event_id' => $eventKey, 'provider_form_id' => $formId,
                    'provider_lead_id' => $leadId, 'payload' => json_encode($value), 'processing_status' => $mapping ? 'processing' : 'pending_mapping', 'received_at' => now()];
                $eventId = DB::table('ad_lead_events')->insertGetId($event);
                if (! $mapping) { $pending++; continue; }
                $fields = collect($value['field_data'] ?? [])->mapWithKeys(fn ($field) => [(string) ($field['name'] ?? '') => $field['values'][0] ?? null]);
                $defaults = $this->defaults((int) $mapping->business_id, $mapping->pipeline_id);
                if (! $defaults) { DB::table('ad_lead_events')->where('id', $eventId)->update(['processing_status' => 'failed', 'error_message' => 'Configure an active pipeline, stage, status and Meta lead source.']); continue; }
                $name = trim((string) ($fields['full_name'] ?? $fields['name'] ?? 'Meta Lead'));
                [$first, $last] = array_pad(preg_split('/\s+/', $name, 2), 2, null);
                $crmLead = DB::table('leads')->where('business_id', $mapping->business_id)->where('external_source', 'meta')->where('external_lead_id', $leadId)->first();
                $values = ['branch_id' => $mapping->branch_id, 'pipeline_id' => $defaults->pipeline_id, 'stage_id' => $defaults->stage_id, 'status_id' => $defaults->status_id,
                    'source_id' => $defaults->source_id, 'external_source' => 'meta', 'external_lead_id' => $leadId, 'first_name' => $first ?: 'Meta Lead', 'last_name' => $last,
                    'email' => $fields['email'] ?? null, 'mobile' => $fields['phone_number'] ?? $fields['phone'] ?? null, 'requirement' => $fields['message'] ?? null,
                    'metadata' => json_encode(['meta_form_id' => $formId, 'field_data' => $value['field_data'] ?? []]), 'updated_at' => now()];
                $previousLead = $crmLead;
                if ($crmLead) DB::table('leads')->where('id', $crmLead->id)->update($values);
                else { $values += ['public_id' => (string) Str::ulid(), 'business_id' => $mapping->business_id, 'currency' => 'INR', 'created_at' => now()]; $crmLead = (object) ['id' => DB::table('leads')->insertGetId($values)]; }
                DB::table('ad_lead_events')->where('id', $eventId)->update(['processing_status' => 'processed', 'lead_id' => $crmLead->id, 'processed_at' => now()]);
                app(\App\Services\Crm\LeadNotificationService::class)->changed($crmLead->id, $previousLead);
                $created++;
            }
        }
        return compact('created', 'duplicates', 'pending');
    }

    private function defaults(int $businessId, ?int $pipelineId): ?object
    {
        $pipeline = DB::table('lead_pipelines')->where('business_id', $businessId)->when($pipelineId, fn ($q) => $q->where('id', $pipelineId))->where('status', 'active')->first();
        $stage = $pipeline ? DB::table('lead_pipeline_stages')->where('pipeline_id', $pipeline->id)->orderBy('sort_order')->first() : null;
        $status = DB::table('lead_statuses')->where(fn ($q) => $q->where('business_id', $businessId)->orWhereNull('business_id'))->where('is_final', false)->orderBy('sort_order')->first();
        $source = DB::table('lead_sources')->where(fn ($q) => $q->where('business_id', $businessId)->orWhereNull('business_id'))->whereIn('code', ['meta', 'facebook', 'facebook_ads'])->first();
        return $pipeline && $stage && $status && $source ? (object) ['pipeline_id' => $pipeline->id, 'stage_id' => $stage->id, 'status_id' => $status->id, 'source_id' => $source->id] : null;
    }
}
