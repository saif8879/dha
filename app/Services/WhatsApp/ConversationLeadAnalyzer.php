<?php

namespace App\Services\WhatsApp;

use App\AI\AiProviderManager;
use App\AI\Data\ChatRequest;
use App\Models\AiGeneration;
use App\Models\AiGenerationContent;
use App\Models\BusinessAiSetting;
use App\Models\Lead;
use App\Models\WhatsappConversation;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class ConversationLeadAnalyzer
{
    public function __construct(private readonly AiProviderManager $providers) {}

    public function analyze(int $conversationId): ?Lead
    {
        $conversation = WhatsappConversation::with([
            'business', 'branch', 'whatsappContact',
            'messages' => fn ($query) => $query->latest('id')->limit(60),
        ])->find($conversationId);
        if (! $conversation || ! $conversation->whatsappContact) return null;

        $messages = $conversation->messages->sortBy('id')
            ->filter(fn ($message) => filled($message->text_body))
            ->map(fn ($message) => [
                'role' => $message->direction === 'inbound' ? 'customer' : 'business',
                'text' => (string) $message->text_body,
                'at' => $message->created_at?->toISOString(),
            ])->values()->all();
        if (! collect($messages)->contains(fn ($message) => $message['role'] === 'customer')) return null;

        $settings = BusinessAiSetting::where('business_id', $conversation->business_id)
            ->where(fn ($query) => $query->where('branch_id', $conversation->branch_id)->orWhereNull('branch_id'))
            ->orderByRaw('branch_id IS NULL')->first();
        $model = $settings?->chatModel()->with('provider')->first();
        if (! $settings || ! $model || ! $this->providers->configured($model->provider->code)) return null;

        $system = 'Analyze this WhatsApp conversation as a CRM lead analyst. Use only facts explicitly present in the conversation and contact context. Set is_lead=true only for genuine enquiry, buying intent, service requirement, quotation/demo/visit request, availability question, or intent to continue commercially. Greetings, support-only issues, spam, job requests, and casual chat are not leads. Return strict JSON only with keys: is_lead (boolean), confidence (0..1), first_name, last_name, email, company_name, requirement, budget_min, budget_max, currency, location, expected_purchase_at (YYYY-MM-DD or null), follow_up_at (ISO-8601 or null), priority (LOW|NORMAL|HIGH|CRITICAL), temperature (cold|warm|hot), score (0..100), summary. Use null for unknown fields and never invent facts.';
        $input = [
            'business' => $conversation->business->name,
            'branch' => $conversation->branch?->name,
            'contact_name' => $conversation->whatsappContact->profile_name,
            'contact_mobile' => $conversation->whatsappContact->mobile,
            'conversation' => $messages,
        ];
        $generation = AiGeneration::create([
            'public_id' => (string) Str::ulid(),
            'business_id' => $conversation->business_id,
            'branch_id' => $conversation->branch_id,
            'conversation_id' => $conversation->id,
            'lead_id' => $conversation->lead_id,
            'provider_id' => $model->provider_id,
            'model_id' => $model->id,
            'generation_type' => 'whatsapp_lead_analysis',
            'prompt_hash' => hash('sha256', $system.json_encode($input)),
            'status' => 'processing',
            'request_metadata' => ['prompt' => $system, 'input' => $input],
        ]);

        try {
            $result = $this->providers->driver($model->provider->code)->chat(
                new ChatRequest(
                    $model->code,
                    $system,
                    [['role' => 'user', 'content' => json_encode($input, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]],
                    0.1,
                    900,
                )
            );
            $data = $this->decode($result->text);
            $cost = (int) ceil(
                ($result->inputTokens * (int) $model->input_cost_units + $result->outputTokens * (int) $model->output_cost_units) / 1_000_000
            );
            $generation->update([
                'input_tokens' => $result->inputTokens,
                'output_tokens' => $result->outputTokens,
                'provider_cost_minor' => $cost,
                'currency' => 'INR',
                'status' => 'completed',
                'latency_ms' => $result->latencyMs,
                'response_metadata' => array_merge($result->metadata, ['parsed' => $data]),
            ]);
            AiGenerationContent::create([
                'ai_generation_id' => $generation->id,
                'content_type' => 'text',
                'content' => $result->text,
            ]);

            if (! filter_var($data['is_lead'] ?? false, FILTER_VALIDATE_BOOLEAN)
                || (float) ($data['confidence'] ?? 0) < .55) {
                $conversation->update([
                    'summary' => $data['summary'] ?? $conversation->summary,
                    'sentiment' => $data['temperature'] ?? $conversation->sentiment,
                ]);
                return null;
            }

            return $this->upsertLead($conversation, $generation, $data);
        } catch (\Throwable $error) {
            $generation->update([
                'status' => 'failed',
                'error_code' => class_basename($error),
                'response_metadata' => ['message' => $error->getMessage()],
            ]);
            report($error);
            if (app()->environment('testing')) throw $error;
            return null;
        }
    }

    public function markSampleRequestHot(WhatsappConversation $conversation): Lead
    {
        $conversation->loadMissing('whatsappContact');
        $request = trim((string) $conversation->messages()->where('direction', 'inbound')->latest('id')->value('text_body'));
        return $this->upsertLead($conversation, null, [
            'is_lead' => true, 'confidence' => 1, 'temperature' => 'hot',
            'priority' => 'HIGH', 'score' => 90,
            'requirement' => $request ?: 'Customer requested a sample or reference.',
            'summary' => 'Customer requested a sample/reference. Priority employee follow-up required.',
        ]);
    }

    private function upsertLead(WhatsappConversation $conversation, ?AiGeneration $generation, array $data): Lead
    {
        return DB::transaction(function () use ($conversation, $generation, $data): Lead {
            $contact = $conversation->whatsappContact()->lockForUpdate()->firstOrFail();
            $temperature = strtolower((string) ($data['temperature'] ?? 'warm'));
            $defaults = $this->crmDefaults($conversation->business_id, $conversation->branch_id, $temperature);
            [$fallbackFirst, $fallbackLast] = $this->nameParts($contact->profile_name ?: $contact->mobile);
            $score = min(100, max(0, (float) ($data['score'] ?? ((float) ($data['confidence'] ?? .55) * 100))));
            $priority = strtoupper((string) ($data['priority'] ?? 'NORMAL'));
            if (! in_array($priority, ['LOW', 'NORMAL', 'HIGH', 'CRITICAL'], true)) $priority = 'NORMAL';
            if (! in_array($temperature, ['cold', 'warm', 'hot'], true)) $temperature = 'warm';
            $values = [
                'business_id' => $conversation->business_id,
                'branch_id' => $conversation->branch_id,
                'pipeline_id' => $defaults['pipeline_id'],
                'stage_id' => $defaults['stage_id'],
                'status_id' => $defaults['status_id'],
                'source_id' => $defaults['source_id'],
                'external_source' => 'whatsapp',
                'external_lead_id' => $conversation->public_id,
                'first_name' => $this->text($data['first_name'] ?? null) ?: $fallbackFirst,
                'last_name' => $this->text($data['last_name'] ?? null) ?: $fallbackLast,
                'email' => filter_var($data['email'] ?? null, FILTER_VALIDATE_EMAIL) ?: null,
                'mobile_country_code' => str_starts_with((string) $contact->mobile, '91') ? '+91' : null,
                'mobile' => (string) $contact->mobile,
                'company_name' => $this->text($data['company_name'] ?? null),
                'requirement' => $this->text($data['requirement'] ?? null) ?: $this->text($data['summary'] ?? null),
                'budget_min_minor' => $this->money($data['budget_min'] ?? null),
                'budget_max_minor' => $this->money($data['budget_max'] ?? null),
                'currency' => strtoupper(substr((string) ($data['currency'] ?? 'INR'), 0, 3)),
                'location_text' => $this->text($data['location'] ?? null),
                'expected_purchase_at' => $this->date($data['expected_purchase_at'] ?? null),
                'priority' => $priority,
                'ai_temperature' => $temperature,
                'ai_score' => $score,
                'final_score' => $score,
                'last_activity_at' => $conversation->last_message_at ?: now(),
                'next_followup_at' => $this->dateTime($data['follow_up_at'] ?? null),
                'metadata' => [
                    'origin' => 'whatsapp_ai_analysis',
                    'conversation_id' => $conversation->public_id,
                    'contact_profile_picture_url' => $contact->profile_picture_url,
                    'analysis' => $data,
                    'ai_generation_id' => $generation?->public_id,
                ],
                'updated_at' => now(),
            ];

            $lead = $contact->lead_id ? Lead::find($contact->lead_id) : null;
            $lead ??= Lead::where('business_id', $conversation->business_id)
                ->where('external_source', 'whatsapp')
                ->where('external_lead_id', $conversation->public_id)->first();
            if ($lead) {
                $lead->fill(collect($values)->reject(fn ($value) => $value === null)->all())->save();
            } else {
                $lead = Lead::create(array_merge($values, [
                    'public_id' => (string) Str::ulid(),
                    'created_at' => now(),
                ]));
            }

            $generation?->update(['lead_id' => $lead->id]);
            $contact->update(['lead_id' => $lead->id]);
            $conversation->update([
                'lead_id' => $lead->id,
                'summary' => $data['summary'] ?? $conversation->summary,
                'sentiment' => $temperature,
            ]);
            return $lead;
        });
    }

    private function crmDefaults(int $businessId, ?int $branchId, string $temperature): array
    {
        $sourceId = DB::table('lead_sources')->whereNull('business_id')->where('code', 'whatsapp')->value('id');
        if (! $sourceId) {
            $sourceId = DB::table('lead_sources')->insertGetId([
                'business_id' => null, 'code' => 'whatsapp', 'name' => 'WhatsApp',
                'source_type' => 'digital', 'is_system' => true, 'is_active' => true,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
        $statusCode = in_array($temperature, ['hot', 'warm', 'cold'], true) ? $temperature : 'new';
        $statusId = DB::table('lead_statuses')
            ->where(fn ($query) => $query->where('business_id', $businessId)->orWhereNull('business_id'))
            ->where('code', $statusCode)->orderByDesc('business_id')->value('id')
            ?: DB::table('lead_statuses')->whereNull('business_id')->where('code', 'new')->value('id');
        if (! $statusId) throw new RuntimeException('Default lead status is unavailable.');
        $pipelineId = DB::table('lead_pipelines')->where('business_id', $businessId)
            ->where(fn ($query) => $query->where('branch_id', $branchId)->orWhereNull('branch_id'))
            ->where('status', 'active')->orderByDesc('branch_id')->orderByDesc('is_default')->value('id');
        if (! $pipelineId) {
            $pipelineId = DB::table('lead_pipelines')->insertGetId([
                'public_id' => (string) Str::ulid(), 'business_id' => $businessId,
                'branch_id' => $branchId, 'name' => 'Default Pipeline',
                'is_default' => true, 'status' => 'active',
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
        $stageCode = in_array($temperature, ['hot', 'warm'], true) ? 'qualified' : 'new';
        $stageId = DB::table('lead_pipeline_stages')->where('pipeline_id', $pipelineId)->where('code', $stageCode)->value('id')
            ?: DB::table('lead_pipeline_stages')->where('pipeline_id', $pipelineId)->orderBy('sort_order')->value('id');
        if (! $stageId) {
            $stageId = DB::table('lead_pipeline_stages')->insertGetId([
                'pipeline_id' => $pipelineId, 'lead_status_id' => $statusId,
                'name' => 'New', 'code' => 'new', 'sort_order' => 1,
                'win_probability' => 10, 'is_won' => false, 'is_lost' => false,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
        return [
            'source_id' => $sourceId, 'status_id' => $statusId,
            'pipeline_id' => $pipelineId, 'stage_id' => $stageId,
        ];
    }

    private function decode(string $text): array
    {
        $clean = trim(trim($text), chr(96)." \n\r\t");
        $clean = preg_replace('/^json\s*/i', '', $clean);
        $decoded = json_decode((string) $clean, true);
        if (! is_array($decoded)) throw new RuntimeException('Lead analysis returned invalid JSON.');
        return $decoded;
    }

    private function nameParts(string $name): array
    {
        $parts = preg_split('/\s+/', trim($name), 2);
        return [$parts[0] ?: 'WhatsApp', $parts[1] ?? null];
    }

    private function money(mixed $value): ?int
    {
        return is_numeric($value) ? max(0, (int) round((float) $value * 100)) : null;
    }

    private function text(mixed $value): ?string
    {
        return is_scalar($value) && trim((string) $value) !== '' ? trim((string) $value) : null;
    }

    private function date(mixed $value): ?string
    {
        try { return filled($value) ? Carbon::parse((string) $value)->toDateString() : null; }
        catch (\Throwable) { return null; }
    }

    private function dateTime(mixed $value): ?string
    {
        try { return filled($value) ? Carbon::parse((string) $value)->toDateTimeString() : null; }
        catch (\Throwable) { return null; }
    }
}
