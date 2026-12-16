<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class AiGeneration extends Model
{
    use HasFactory;

    protected $table = 'ai_generations';

    public $timestamps = true;

    protected $fillable = [
        'public_id',
        'business_id',
        'branch_id',
        'user_id',
        'conversation_id',
        'lead_id',
        'provider_id',
        'model_id',
        'generation_type',
        'prompt_hash',
        'input_tokens',
        'output_tokens',
        'provider_cost_minor',
        'currency',
        'credits_charged',
        'status',
        'latency_ms',
        'confidence_score',
        'request_metadata',
        'response_metadata',
        'error_code',
    ];

    protected function casts(): array
    {
        return [
            'business_id' => 'integer',
            'branch_id' => 'integer',
            'user_id' => 'integer',
            'conversation_id' => 'integer',
            'lead_id' => 'integer',
            'provider_id' => 'integer',
            'model_id' => 'integer',
            'input_tokens' => 'integer',
            'output_tokens' => 'integer',
            'provider_cost_minor' => 'integer',
            'credits_charged' => 'integer',
            'latency_ms' => 'integer',
            'confidence_score' => 'decimal:4',
            'request_metadata' => 'array',
            'response_metadata' => 'array',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    /**
     * Totals for every platform page. The audit log cannot give these: it started later than the requests
     * and old entries are removed by the retention rules.
     *
     * @return array{requests: int, completed: int, failed: int, tokens: int, cost_minor: int, credits: int}
     */
    public static function platformTotals(): array
    {
        $row = self::query()->toBase()->selectRaw("COUNT(*) as requests, SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed,
            SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) as failed, SUM(COALESCE(input_tokens, 0) + COALESCE(output_tokens, 0)) as tokens,
            SUM(COALESCE(provider_cost_minor, 0)) as cost_minor, SUM(COALESCE(credits_charged, 0)) as credits")->first();

        return array_map('intval', (array) $row);
    }

    protected static function booted(): void
    {
        static::created(function (AiGeneration $generation): void {
            AiGenerationAudit::create([
                'ai_generation_id' => $generation->id,
                'business_id' => $generation->business_id,
                'branch_id' => $generation->branch_id,
                'user_id' => $generation->user_id,
                'provider_id' => $generation->provider_id,
                'model_id' => $generation->model_id,
                'generation_type' => $generation->generation_type,
                'status' => $generation->status,
                'input_json' => self::json($generation->request_metadata),
                'prompt_text' => data_get($generation->request_metadata, 'prompt'),
                'response_json' => self::json($generation->response_metadata),
                'input_tokens' => (int) ($generation->input_tokens ?? 0),
                'output_tokens' => (int) ($generation->output_tokens ?? 0),
                'total_tokens' => (int) ($generation->input_tokens ?? 0) + (int) ($generation->output_tokens ?? 0),
                'provider_cost_minor' => (int) ($generation->provider_cost_minor ?? 0),
                'provider_currency' => $generation->currency ?: 'INR',
                'credits_charged' => (int) ($generation->credits_charged ?? 0),
                'credit_value_inr_minor' => (int) ($generation->credits_charged ?? 0) * 100, // Monthly Bundle: 1 credit = ₹1 = 100 paise.
                'requested_at' => $generation->created_at ?: now(),
            ]);
        });

        static::updated(function (AiGeneration $generation): void {
            $terminal = in_array($generation->status, ['completed', 'failed'], true);
            $audit = AiGenerationAudit::where('ai_generation_id', $generation->id)->first();
            $respondedAt = $terminal ? now() : null;
            $duration = $generation->latency_ms;
            if ($terminal && ! $duration && $audit?->requested_at) {
                $duration = $audit->requested_at->diffInMilliseconds($respondedAt);
            }
            AiGenerationAudit::where('ai_generation_id', $generation->id)->update([
                'status' => $generation->status,
                'input_json' => self::json($generation->request_metadata),
                'prompt_text' => data_get($generation->request_metadata, 'prompt')
                    ?: AiGenerationAudit::where('ai_generation_id', $generation->id)->value('prompt_text'),
                'response_json' => self::json($generation->response_metadata),
                'input_tokens' => (int) ($generation->input_tokens ?? 0),
                'output_tokens' => (int) ($generation->output_tokens ?? 0),
                'total_tokens' => (int) ($generation->input_tokens ?? 0) + (int) ($generation->output_tokens ?? 0),
                'provider_cost_minor' => (int) ($generation->provider_cost_minor ?? 0),
                'provider_currency' => $generation->currency ?: 'INR',
                'credits_charged' => (int) ($generation->credits_charged ?? 0),
                'credit_value_inr_minor' => (int) ($generation->credits_charged ?? 0) * 100, // Monthly Bundle: 1 credit = ₹1 = 100 paise.
                'responded_at' => $respondedAt,
                // The measured difference has decimals, but the column is a whole number (PostgreSQL rejects decimals).
                'duration_ms' => $duration === null ? null : (int) round($duration),
                'error_message' => $generation->status === 'failed'
                    ? data_get($generation->response_metadata, 'message')
                    : null,
                'updated_at' => now(),
            ]);
        });
    }

    private static function json(mixed $value): ?string
    {
        return $value === null ? null : json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class, 'business_id');
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(WhatsappConversation::class, 'conversation_id');
    }

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class, 'lead_id');
    }

    public function provider(): BelongsTo
    {
        return $this->belongsTo(AiProvider::class, 'provider_id');
    }

    public function model(): BelongsTo
    {
        return $this->belongsTo(AiModel::class, 'model_id');
    }

    public function contents(): HasMany
    {
        return $this->hasMany(AiGenerationContent::class, 'ai_generation_id');
    }

    public function audit(): HasOne
    {
        return $this->hasOne(AiGenerationAudit::class, 'ai_generation_id');
    }
}
