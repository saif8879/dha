<?php

namespace App\Services\AI;

use App\Models\Business;
use App\Models\BusinessAiSetting;
use App\Models\AiModel;
use App\Models\BusinessTrainingAnswer;
use App\Models\BusinessTrainingSession;
use App\Models\KnowledgeChunk;
use App\Models\KnowledgeDocument;
use App\Models\KnowledgeSource;
use App\Models\TrainingCategory;
use App\Models\TrainingQuestion;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class TrainingService
{
    public function start(Business $business, User $user, ?int $branchId = null, ?int $modelId = null): BusinessTrainingSession
    {
        return BusinessTrainingSession::create(['public_id' => (string) Str::ulid(), 'business_id' => $business->id, 'branch_id' => $branchId, 'selected_model_id' => $modelId, 'started_by' => $user->id, 'status' => 'draft', 'completion_percentage' => 0, 'started_at' => now(), 'version' => (int) BusinessTrainingSession::where('business_id', $business->id)->max('version') + 1]);
    }

    /** The training in use for exactly this business or branch. Every page, the app and the media rule use this one. */
    public function latestSession(int $businessId, ?int $branchId): ?BusinessTrainingSession
    {
        return BusinessTrainingSession::where('business_id', $businessId)->where('branch_id', $branchId)->whereIn('status', ['draft', 'in_progress', 'published'])->latest('id')->first();
    }

    /** Progress counted from the saved answers. The saved percentage can be older than the current rules. */
    public function progress(int $businessId, ?int $branchId): float
    {
        $session = $this->latestSession($businessId, $branchId);

        return $session ? $this->completion($session) : 0.0;
    }

    public function saveAnswers(BusinessTrainingSession $session, User $user, array $answers): BusinessTrainingSession
    {
        DB::transaction(function () use ($session, $user, $answers) {
            foreach ($answers as $answer) {
                $question = TrainingQuestion::query()->whereKey($answer['question_id'])->where(fn ($q) => $q->whereNull('business_id')->orWhere('business_id', $session->business_id))->where('status', 'active')->firstOrFail();
                BusinessTrainingAnswer::updateOrCreate(['training_session_id' => $session->id, 'question_id' => $question->id], ['answer_text' => $answer['answer_text'] ?? null, 'answer_json' => $answer['answer_json'] ?? null, 'ai_normalized_answer' => $answer['ai_normalized_answer'] ?? $answer['answer_text'] ?? null, 'answered_by' => $user->id, 'approval_status' => 'pending']);
            }
            $this->changed($session);
        });

        return $session->fresh();
    }

    public function completion(BusinessTrainingSession $session): float
    {
        $coreTopics = ['business_info', 'offerings', 'pricing_taxes', 'policies', 'coverage_delivery', 'hours_holidays', 'service_product_details', 'customer_journey'];
        $covered = [];
        $answers = BusinessTrainingAnswer::with('question')->where('training_session_id', $session->id)->get()
            ->filter(fn ($answer) => self::isSubstantiveAnswer($answer->answer_text, $answer->answer_json));
        if ($answers->isEmpty()) {
            return 0;
        }
        foreach ($answers as $answer) {
            $topic = data_get($answer->question->options, 'topic');
            foreach ($this->topicsForQuestion($answer->question->question, $topic) as $coveredTopic) $covered[$coveredTopic] = true;
        }
        $coveredCount = collect($coreTopics)->filter(fn ($topic) => isset($covered[$topic]))->count();
        if ($coveredCount > 0) return round(100 * $coveredCount / count($coreTopics), 2);

        $categories = TrainingCategory::query()->where('is_active', true)->get();
        $weightTotal = max(1, (float) $categories->sum('weight_percentage'));
        $score = 0;
        foreach ($categories as $category) {
            $required = TrainingQuestion::query()->where('training_category_id', $category->id)->where('is_required', true)->where('status', 'active')->where(fn ($q) => $q->whereNull('business_id')->orWhere('business_id', $session->business_id))->pluck('id');
            $answered = $required->isEmpty() ? 0 : $answers->whereIn('question_id', $required->all())->count();
            $score += ((float) $category->weight_percentage) * ($required->isEmpty() ? 1 : $answered / $required->count());
        }

        return round(min(100, 100 * $score / $weightTotal), 2);
    }

    /** Only a greeting, for example "hii" or "good morning". */
    public static function isGreeting(string $text): bool
    {
        return (bool) preg_match('/^(?:h+i+|h+e+y+|hel+o+|namaste|namaskar|salaam|good (?:morning|afternoon|evening)|नमस्ते|नमस्कार|हाय|हेलो|हैलो)(?:\s+(?:sir|madam|mam|ji|there|team|जी))?[\s.!,]*$/iu', trim($text));
    }

    public static function isSubstantiveAnswer(?string $text, ?array $json = null): bool
    {
        if ($json !== null) {
            return data_get($json, 'skipped') !== true && count($json) > 0;
        }
        $value = mb_strtolower(preg_replace('/\s+/u', ' ', trim((string) $text)));
        if (mb_strlen($value) < 3 || self::isGreeting($value)) {
            return false;
        }

        return ! preg_match('/^(ok(?:ay)?|haan|ha|yes|ji|theek hai|thik hai|ruko|wait|ruk jao|baad me|later)[\s.!]*$/iu', $value)
            && ! preg_match('/\b(?:main|mai)\s+(?:abhi\s+)?bhej\s+raha\s+(?:hu|hoon)\b/iu', $value)
            && ! preg_match('/\b(ruko|wait|baad me|later|pehle .* bhej|pahale .* bhej|conversation .* hinglish|hinglish me|language .* change)\b/iu', $value);
    }

    /**
     * Answers changed, so they need a new test and approval. Live training keeps answering with its
     * approved version until the change is activated.
     */
    public function changed(BusinessTrainingSession $session): void
    {
        $session->update(['completion_percentage' => $this->completion($session), 'status' => $session->status === 'published' ? 'published' : 'in_progress',
            'tested_by' => null, 'last_tested_at' => null, 'approved_by' => null, 'approved_at' => null]);
    }

    /** The text the AI reads for one training answer. */
    public static function knowledgeText(BusinessTrainingAnswer $answer): string
    {
        return "Question: {$answer->question->question}\nApproved answer: ".($answer->answer_text ?: json_encode($answer->answer_json, JSON_UNESCAPED_UNICODE));
    }

    /** Where this training stands: train, test, approve, activate or active. */
    public function stage(?BusinessTrainingSession $session): string
    {
        return match (true) {
            ! $session || $this->completion($session) < 100 => 'train',
            (bool) $session->approved_at => $session->status === 'published' ? 'active' : 'activate',
            (bool) $session->last_tested_at => 'approve',
            default => 'test',
        };
    }

    /** A reviewer confirms the tested answers. The caller checks that this person may review. */
    public function approve(BusinessTrainingSession $session, User $reviewer): BusinessTrainingSession
    {
        $stage = $this->stage($session);
        if ($stage === 'train') {
            throw ValidationException::withMessages(['training' => ['Please answer all 8 mandatory business-training questions before approval.']]);
        }
        if ($stage === 'test') {
            throw ValidationException::withMessages(['training' => ['Ask the AI at least one test question before you approve the training.']]);
        }
        if (! $session->approved_at) {
            $this->markApproved($session, $reviewer);
        }

        return $session->fresh();
    }

    private function markApproved(BusinessTrainingSession $session, User $reviewer): void
    {
        DB::transaction(function () use ($session, $reviewer) {
            BusinessTrainingAnswer::where('training_session_id', $session->id)->update(['approval_status' => 'approved', 'approved_by' => $reviewer->id, 'approved_at' => now()]);
            $session->update(['approved_by' => $reviewer->id, 'approved_at' => now()]);
        });
    }

    /**
     * Makes the training live. When nobody approved it yet, the person activating it is recorded as
     * the reviewer (the mobile app approves and activates in one step), so callers must check that right.
     */
    public function publish(BusinessTrainingSession $session, User $user): BusinessTrainingSession
    {
        if ($session->status === 'published' && $session->approved_at) {
            $this->enableAutoReply($session);
            return $session->fresh();
        }
        $completion = $this->completion($session);
        if ($completion < 100) {
            throw ValidationException::withMessages(['training' => ['Please answer all 8 mandatory business-training questions before completing training.']]);
        }
        $settings = BusinessAiSetting::where('business_id', $session->business_id)->where('branch_id', $session->branch_id)->first();
        if (! $settings) {
            $chat = AiModel::where('model_type', 'chat')->where('is_active', true)
                ->whereHas('provider', fn ($q) => $q->where('code', 'gemini'))->first()
                ?: AiModel::where('model_type', 'chat')->where('is_active', true)->firstOrFail();
            $embedding = AiModel::where('model_type', 'embedding')->where('is_active', true)
                ->where('provider_id', $chat->provider_id)->first()
                ?: AiModel::where('model_type', 'embedding')->where('is_active', true)->firstOrFail();
            $settings = BusinessAiSetting::create([
                'business_id' => $session->business_id, 'branch_id' => $session->branch_id,
                'chat_model_id' => $chat->id, 'embedding_model_id' => $embedding->id,
                'temperature' => 0.3, 'max_output_tokens' => 1000,
                'confidence_threshold' => 0, 'auto_reply_enabled' => true,
                'fallback_to_human' => true,
            ]);
        }
        DB::transaction(function () use ($session, $user, $settings) {
            if (! $session->approved_at) {
                $this->markApproved($session, $user);
            }
            // The earlier live version of this training is replaced, not added to.
            KnowledgeSource::where('business_id', $session->business_id)->where('branch_id', $session->branch_id)->where('source_type', 'training')
                ->where('metadata->training_session', $session->public_id)->get()->each->delete();
            $answers = BusinessTrainingAnswer::query()->with('question.trainingCategory')->where('training_session_id', $session->id)->get();
            $content = $answers->map(fn ($a) => self::knowledgeText($a))->implode("\n\n");
            $source = KnowledgeSource::create(['public_id' => (string) Str::ulid(), 'business_id' => $session->business_id, 'branch_id' => $session->branch_id, 'source_type' => 'training', 'title' => 'Published training v'.$session->version, 'checksum' => hash('sha256', $content), 'status' => 'approved', 'version' => $session->version, 'uploaded_by' => $user->id, 'processed_at' => now(), 'metadata' => ['training_session' => $session->public_id]]);
            $document = KnowledgeDocument::create(['knowledge_source_id' => $source->id, 'business_id' => $session->business_id, 'branch_id' => $session->branch_id, 'title' => $source->title, 'content' => $content, 'normalized_content' => $content, 'language_code' => 'auto', 'approval_status' => 'approved', 'approved_by' => $session->approved_by, 'approved_at' => $session->approved_at, 'version' => $session->version]);
            foreach ($this->chunks($content) as $index => $chunk) {
                KnowledgeChunk::create(['public_id' => (string) Str::ulid(), 'knowledge_document_id' => $document->id, 'business_id' => $session->business_id, 'branch_id' => $session->branch_id, 'chunk_index' => $index, 'content' => $chunk, 'token_count' => (int) ceil(mb_strlen($chunk) / 4), 'embedding_model_id' => $settings->embedding_model_id, 'metadata' => ['source' => 'training']]);
            }$session->update(['status' => 'published', 'completion_percentage' => 100, 'completed_at' => now(), 'published_at' => now()]);
            $settings->update(['auto_reply_enabled' => true]);
            $this->enableConversations($session);
        });

        return $session->fresh();
    }

    /** A reviewer approves imported knowledge (for example a website page), which then becomes searchable for the AI. */
    public function approveSource(KnowledgeSource $source, User $reviewer): void
    {
        $embeddingId = BusinessAiSetting::where('business_id', $source->business_id)->where(fn ($q) => $q->where('branch_id', $source->branch_id)->orWhereNull('branch_id'))
            ->orderByRaw('branch_id IS NULL')->value('embedding_model_id') ?: AiModel::where('model_type', 'embedding')->where('is_active', true)->value('id');
        if (! $embeddingId) {
            throw ValidationException::withMessages(['source' => ['No active embedding model is set up. Please contact support.']]);
        }
        DB::transaction(function () use ($source, $reviewer, $embeddingId) {
            foreach ($source->documents as $document) {
                $document->update(['approval_status' => 'approved', 'approved_by' => $reviewer->id, 'approved_at' => now()]);
                $document->chunks()->delete();
                foreach ($this->chunks($document->normalized_content ?: $document->content) as $index => $chunk) {
                    KnowledgeChunk::create(['public_id' => (string) Str::ulid(), 'knowledge_document_id' => $document->id, 'business_id' => $source->business_id, 'branch_id' => $source->branch_id,
                        'chunk_index' => $index, 'content' => $chunk, 'token_count' => (int) ceil(mb_strlen($chunk) / 4), 'embedding_model_id' => $embeddingId, 'metadata' => ['source_public_id' => $source->public_id]]);
                }
            }
            $source->update(['status' => 'approved', 'processed_at' => now()]);
        });
    }

    private function topicsForQuestion(string $question, ?string $topic): array
    {
        $legacy = [
            'services' => ['offerings'],
            'prices' => ['pricing_taxes'], 'taxes' => ['pricing_taxes'],
            'refund_policies' => ['policies'],
            'service_area' => ['coverage_delivery'], 'product_delivery_area' => ['coverage_delivery'],
            'working_hours' => ['hours_holidays'], 'holidays' => ['hours_holidays'],
            'booking_process' => ['customer_journey'],
            'service_coverage' => ['coverage_delivery'], 'availability' => ['hours_holidays'],
            'service_process' => ['service_product_details'], 'pricing_boundaries' => ['pricing_taxes'],
        ];
        if ($topic && isset($legacy[$topic])) return $legacy[$topic];
        if ($topic && in_array($topic, ['business_info', 'offerings', 'pricing_taxes', 'policies', 'coverage_delivery', 'hours_holidays', 'service_product_details', 'customer_journey'], true)) return [$topic];
        $text = strtolower($question);
        if (str_contains($text, 'what does your business do')) return ['business_info'];
        if (str_contains($text, 'products or services')) return ['offerings'];
        if (str_contains($text, 'prices, taxes')) return ['pricing_taxes'];
        if (str_contains($text, 'refund, cancellation')) return ['policies'];
        if (str_contains($text, 'common customer questions')) return ['service_product_details'];
        return [];
    }

    private function enableAutoReply(BusinessTrainingSession $session): void
    {
        $settings = BusinessAiSetting::where('business_id', $session->business_id)->where('branch_id', $session->branch_id)->first();
        if ($settings) $settings->update(['auto_reply_enabled' => true]);
        $this->enableConversations($session);
    }

    private function enableConversations(BusinessTrainingSession $session): void
    {
        DB::table('whatsapp_conversations')->where('business_id', $session->business_id)
            ->when($session->branch_id, fn ($query) => $query->where('branch_id', $session->branch_id))
            ->where('status', 'open')->whereNull('human_takeover_at')->update(['ai_enabled' => true, 'handling_mode' => 'ai', 'updated_at' => now()]);
    }

    private function chunks(string $content, int $size = 1800, int $overlap = 200): array
    {
        $chunks = [];
        $offset = 0;
        $length = mb_strlen($content);
        while ($offset < $length) {
            $chunk = trim(mb_substr($content, $offset, $size));
            if ($chunk !== '') {
                $chunks[] = $chunk;
            }$offset += max(1,$size - $overlap);
        }

return $chunks;
    }
}
