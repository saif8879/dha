<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Models\BusinessAiSetting;
use App\Models\BusinessTrainingAnswer;
use App\Models\BusinessTrainingSession;
use App\Models\KnowledgeChunk;
use App\Models\KnowledgeDocument;
use App\Models\KnowledgeSource;
use App\Models\TrainingQuestion;
use App\Services\AI\AdaptiveTrainingQuestionService;
use App\Services\AI\KnowledgeFileTrainingService;
use App\Services\AI\TrainingService;
use App\Services\AI\TrainingAnswerAssessmentService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class AiTrainingController extends Controller
{
    public function language(Request $request): Response
    {
        abort_unless(app(\App\Services\Auth\RbacService::class)->allows($request->attributes->get('business_permissions', []), 'ai_training.update'), 403);
        $data = $request->validate(['language' => 'required|in:English,Hindi,Hinglish']);
        $session = $this->session($request);
        $session->update(['conversation_language' => $data['language']]);
        $question = $this->adaptiveQuestions->translatePending($session);
        return ApiResponse::success(['language' => $data['language'], 'question' => $question], 'Training language updated; your answers are preserved.');
    }

    public function __construct(private TrainingService $training, private AdaptiveTrainingQuestionService $adaptiveQuestions, private KnowledgeFileTrainingService $fileTraining, private TrainingAnswerAssessmentService $answerAssessment) {}

    public function createBusinessesTrainingSessions(Request $request): Response
    {
        $d = $request->validate(['branch_id' => ['nullable', 'string', 'max:26'], 'selected_model_id' => ['nullable', 'integer', 'exists:ai_models,id']]);
        $business = $this->business($request);
        $branchId = null;
        if (filled($d['branch_id'] ?? null)) {
            $branchId = DB::table('branches')->where('business_id', $business->id)
                ->where('public_id', $d['branch_id'])->value('id');
            abort_unless($branchId, 422, 'Selected branch is unavailable.');
        }
        $existing = BusinessTrainingSession::where('business_id', $business->id)
            ->where('branch_id', $branchId)
            ->whereIn('status', ['draft', 'in_progress', 'published'])
            ->latest('id')->first();

        return ApiResponse::success(
            $existing ?: $this->training->start($business, $request->user(), $branchId, $d['selected_model_id'] ?? null),
            $existing ? 'Training session resumed' : 'Training session started',
            $existing ? 200 : 201
        );
    }

    public function getBusinessesTrainingSessions(Request $request): Response
    {
        $b = $request->attributes->get('business');

        return ApiResponse::success(BusinessTrainingSession::where('business_id', $b->id)->latest()->paginate(min(100, max(1, $request->integer('limit', 20)))));
    }

    public function getBusinessesTrainingSessions2(Request $request): Response
    {
        return ApiResponse::success($this->session($request)->load('selectedModel.provider'));
    }

    public function getBusinessesTrainingSessionsQuestions(Request $request): Response
    {
        $s = $this->session($request);
        $answers = BusinessTrainingAnswer::with('question')->where('training_session_id', $s->id)->get()
            ->filter(fn ($answer) => (data_get($answer->question?->options, 'topic') === 'additional_information' && trim($answer->answer_text ?? '') !== '')
                || TrainingService::isSubstantiveAnswer($answer->answer_text, $answer->answer_json))
            ->keyBy('question_id');
        $questions = TrainingQuestion::with('trainingCategory')
            ->where('status', 'active')
            ->where(function ($query) use ($s, $answers) {
                $query->whereIn('id', $answers->keys())
                    ->orWhere(function ($generated) use ($s) {
                        $generated->where('business_id', $s->business_id)
                            ->where('is_ai_generated', true)
                            ->whereJsonContains('options->training_session_id', $s->public_id);
                    });
            })->orderBy('sort_order')->get();

        return ApiResponse::success($questions->map(fn ($q) => [
            'id' => $q->id, 'category' => $q->trainingCategory?->name ?: 'Business Service Training',
            'question' => $q->question, 'help_text' => $q->help_text,
            'answer_type' => $q->answer_type, 'is_required' => $q->is_required,
            'is_ai_generated' => $q->is_ai_generated,
            'topic' => data_get($q->options, 'topic'),
            'input_tokens' => (int) data_get($q->options, 'input_tokens', 0),
            'output_tokens' => (int) data_get($q->options, 'output_tokens', 0),
            'credits_charged' => (int) data_get($q->options, 'credits_charged', 0),
            'answer' => $answers->get($q->id),
        ]));
    }

    public function updateBusinessesTrainingSessionsAnswers(Request $request): Response
    {
        $d = $request->validate(['answers' => ['required', 'array', 'min:1', 'max:100'], 'answers.*.question_id' => ['required', 'integer', 'distinct', 'exists:training_questions,id'], 'answers.*.answer_text' => ['nullable', 'string', 'max:20000'], 'answers.*.answer_json' => ['nullable', 'array']]);
        foreach ($d['answers'] as $answer) {
            abort_if(blank($answer['answer_text'] ?? null) && empty($answer['answer_json'] ?? null), 422, 'Every answer needs answer_text or answer_json.');
        }

        $session = $this->session($request)->load(['business.category', 'branch']);
        $results = [];
        foreach ($d['answers'] as &$answer) {
            if (! filled($answer['answer_text'] ?? null)) {
                continue;
            }
            $question = TrainingQuestion::query()->whereKey($answer['question_id'])
                ->where(fn ($query) => $query->whereNull('business_id')->orWhere('business_id', $session->business_id))
                ->where('status', 'active')->firstOrFail();
            $assessment = $this->answerAssessment->assess($session, $question, $request->user(), $answer['answer_text']);
            if (!empty($assessment['requested_language'])) {
                $session->update(['conversation_language' => $assessment['requested_language']]);
                $translated = $this->adaptiveQuestions->translatePending($session);
                return ApiResponse::success(['accepted' => false, 'conversation_only' => true,
                    'feedback' => $assessment['feedback'], 'retry_question' => $translated?->question ?? $question->question,
                    'requested_language' => $assessment['requested_language'], 'completion_percentage' => $this->training->completion($session)], 'Language updated');
            }
            $options = $question->options ?: [];
            $options['conversation_language'] = $assessment['language_style'];
            $question->update(['options' => $options]);
            if (! $assessment['relevant']) {
                return ApiResponse::success([
                    'accepted' => false,
                    'conversation_only' => (bool) ($assessment['conversation_only'] ?? false),
                    'feedback' => $assessment['feedback'],
                    'retry_question' => !empty($assessment['conversation_only']) ? '' : ($assessment['retry_question'] ?: $question->question),
                    'language_style' => $assessment['language_style'],
                    'completion_percentage' => $this->training->completion($session),
                ], 'Answer needs clarification');
            }
            $answer['ai_normalized_answer'] = $assessment['normalized_answer'] ?: $answer['answer_text'];
            $answer['assessment'] = $assessment;
            $results[] = $assessment;
        }
        unset($answer);
        $saved = $this->training->saveAnswers($session, $request->user(), $d['answers']);

        return ApiResponse::success([
            'accepted' => true,
            'session' => $saved,
            'language_style' => data_get(last($results), 'language_style'),
            'completion_percentage' => $this->training->completion($saved),
        ], 'Training answer accepted');
    }

    public function createTrainingSessionsGenerateQuestions(Request $request): Response
    {
        $d = $request->validate(['topic' => ['required', 'string', 'max:500'], 'count' => ['nullable', 'integer', 'between:1,10']]);

        return ApiResponse::success(['status' => 'accepted', 'topic' => $d['topic'], 'count' => $d['count'] ?? 5], 'Question generation requires an enabled AI provider', 202);
    }

    public function createTrainingSessionsNextQuestion(Request $request): Response
    {
        $data = $request->validate(['language_code' => ['nullable', 'string', 'max:10', 'exists:languages,code']]);
        $session = $this->session($request)->load(['business', 'branch']);
        $existingCompletion = $this->training->completion($session);
        if ($existingCompletion >= 100) {
            return ApiResponse::success(['complete' => true, 'question' => null, 'training_credits' => 0, 'completion_percentage' => 100, 'can_publish' => true], 'Training is ready to publish');
        }
        $lock = \Illuminate\Support\Facades\Cache::lock('training-next-'.$session->id, 180);
        abort_unless($lock->get(), 429, 'Your next question is being prepared. Please wait a moment.');
        try { $result = $this->adaptiveQuestions->next($session, $request->user(), $data['language_code'] ?? null); }
        finally { $lock->release(); }
        $completion = $this->training->completion($session->fresh());

        return ApiResponse::success(
            array_merge($result, ['completion_percentage' => $completion, 'can_publish' => $completion >= 100]),
            'Adaptive training question ready'
        );
    }

    public function getBusinessesKnowledgeSources(Request $request): Response
    {
        $b = $request->attributes->get('business');

        $query = KnowledgeSource::where('business_id', $b->id);
        if (!in_array('*', $request->attributes->get('business_permissions', []), true)) {
            $branchIds = DB::table('branch_user')->where('user_id', $request->user()->id)->pluck('branch_id');
            $query->where(fn ($q) => $q->where('source_type', '!=', 'website')->orWhereIn('branch_id', $branchIds));
        }
        return ApiResponse::success($query->latest()->paginate(min(100, max(1, $request->integer('limit', 20)))));
    }

    public function createBusinessesKnowledgeSources(Request $request): Response
    {
        $b = $request->attributes->get('business');
        // SECURITY (second pass): the branch must belong to this business.
        $d = $request->validate(['title' => ['required', 'string', 'max:255'], 'content' => ['required', 'string', 'max:500000'], 'language_code' => ['nullable', 'string', 'max:10'], 'branch_id' => ['nullable', 'integer', \Illuminate\Validation\Rule::exists('branches', 'id')->where('business_id', $b->id)]]);
        [$source,$document] = DB::transaction(function () use ($d, $b, $request) {
            $source = KnowledgeSource::create(['public_id' => (string) Str::ulid(), 'business_id' => $b->id, 'branch_id' => $d['branch_id'] ?? null, 'source_type' => 'text', 'title' => $d['title'], 'checksum' => hash('sha256', $d['content']), 'status' => 'pending_approval', 'version' => 1, 'uploaded_by' => $request->user()->id]);
            $document = KnowledgeDocument::create(['knowledge_source_id' => $source->id, 'business_id' => $b->id, 'branch_id' => $d['branch_id'] ?? null, 'title' => $d['title'], 'content' => $d['content'], 'normalized_content' => preg_replace('/\s+/u', ' ', trim($d['content'])), 'language_code' => $d['language_code'] ?? 'auto', 'approval_status' => 'pending', 'version' => 1]);

            return [$source, $document];
        });

        return ApiResponse::success($source->load('documents'), 'Knowledge source created', 201);
    }

    public function createBusinessesKnowledgeSourcesUpload(Request $request): Response
    {
        $d = $request->validate([
            'file' => ['required', 'file', 'mimes:txt,md,csv,json,pdf,docx', 'max:10240'],
            'title' => ['nullable', 'string', 'max:255'],
            'branch_id' => ['nullable', 'string', 'max:26'],
        ]);
        $business = $this->business($request);
        $branchId = null;
        if (filled($d['branch_id'] ?? null)) {
            $branchId = DB::table('branches')->where('business_id', $business->id)
                ->where(fn ($query) => $query->where('public_id', $d['branch_id'])->orWhere('id', $d['branch_id']))
                ->value('id');
            abort_unless($branchId, 422, 'Selected branch is unavailable.');
        }
        $source = $this->fileTraining->import(
            $business,
            $request->user(),
            $d['file'],
            $branchId,
            $d['title'] ?? null,
        );

        return ApiResponse::success($source, 'Document read and added to AI training', 201);
    }

    public function getBusinessesKnowledgeSources2(Request $request): Response
    {
        return ApiResponse::success($this->source($request)->load(['documents.chunks']));
    }

    public function createBusinessesKnowledgeSourcesApprove(Request $request): Response
    {
        $source = $this->source($request);
        abort_unless(in_array($source->status, ['pending_approval', 'approved'], true), 422, 'Wait for extraction to finish before approving this source.');
        if ($source->status === 'approved') return ApiResponse::success($source->load('documents.chunks'), 'Knowledge already approved');
        $settings = BusinessAiSetting::where('business_id', $source->business_id)->where(fn ($q) => $q->where('branch_id', $source->branch_id)->orWhereNull('branch_id'))->firstOrFail();
        DB::transaction(function () use ($source, $settings, $request) {
            foreach ($source->documents as $document) {
                $document->update(['approval_status' => 'approved', 'approved_by' => $request->user()->id, 'approved_at' => now()]);
                $document->chunks()->delete();
                foreach ($this->chunks($document->normalized_content ?: $document->content) as $index => $chunk) {
                    KnowledgeChunk::create(['public_id' => (string) Str::ulid(), 'knowledge_document_id' => $document->id, 'business_id' => $source->business_id, 'branch_id' => $source->branch_id, 'chunk_index' => $index, 'content' => $chunk, 'token_count' => (int) ceil(mb_strlen($chunk) / 4), 'embedding_model_id' => $settings->embedding_model_id, 'metadata' => ['source_public_id' => $source->public_id]]);
                }
            }$source->update(['status' => 'approved', 'processed_at' => now()]);
        });

        return ApiResponse::success($source->fresh('documents.chunks'), 'Knowledge approved and indexed');
    }

    public function deleteBusinessesKnowledgeSources(Request $request): Response
    {
        $this->source($request)->delete();

        return response()->noContent();
    }

    public function getBusinessesTrainingProgress(Request $request): Response
    {
        $business = $request->attributes->get('business');
        $branchId = null;
        if ($request->filled('branch_id')) {
            $branchId = DB::table('branches')->where('business_id', $business->id)
                ->where('public_id', $request->input('branch_id'))->value('id');
            abort_unless($branchId, 422, 'Selected branch is unavailable.');
        }
        $applyScope = fn ($query) => $query->where('business_id', $business->id)
            ->when($branchId, fn ($query) => $query->where(fn ($scope) => $scope->whereNull('branch_id')->orWhere('branch_id', $branchId)));
        $session = BusinessTrainingSession::query()
            ->where('business_id', $business->id)
            ->where('branch_id', $branchId)
            ->latest('id')
            ->first();
        $completion = $session ? $this->training->completion($session) : 0;
        $approvedSources = $applyScope(KnowledgeSource::query())->where('status', 'approved')->count();
        $indexedChunks = $applyScope(KnowledgeChunk::query())->count();
        $products = $applyScope(DB::table('catalog_products'))->whereNull('deleted_at')->where('status', 'active')->count();
        $faqs = $applyScope(DB::table('business_qa_entries'))->whereNull('deleted_at')->where('status', 'active')->count();
        $documents = $applyScope(KnowledgeDocument::query())->where('approval_status', 'approved')->count();
        $lastSyncedAt = $applyScope(KnowledgeSource::query())->where('status', 'approved')->max('processed_at') ?: $session?->published_at;
        $accuracy = round(min(100, ($completion * .75) + ($indexedChunks > 0 ? 15 : 0) + ($products + $faqs > 0 ? 10 : 0)), 1);

        return ApiResponse::success([
            'session' => $session, 'completion_percentage' => $completion,
            'accuracy_percentage' => $accuracy, 'approved_sources' => $approvedSources,
            'indexed_chunks' => $indexedChunks, 'products_count' => $products,
            'faqs_count' => $faqs, 'documents_count' => $documents,
            'is_ready' => $completion >= 100 && $indexedChunks > 0,
            'last_synced_at' => $lastSyncedAt,
        ]);
    }

    public function createBusinessesTrainingSessionsTest(Request $request): Response
    {
        $d = $request->validate(['message' => ['required', 'string', 'max:4096']]);

        $result = app(\App\Services\AI\TrainingTestService::class)->ask($this->session($request), $request->user(), $d['message']);

        return ApiResponse::success(['accepted' => true, 'message' => $d['message']] + $result, 'Training test answered');
    }

    public function createBusinessesTrainingSessionsPublish(Request $request): Response
    {
        $data = $request->validate(['additional_information' => ['nullable', 'string', 'max:20000']]);
        $session = $this->session($request);
        $canReview = app(\App\Services\Auth\RbacService::class)->allows($request->attributes->get('business_permissions', []), 'ai_training.approve');
        abort_if(! $canReview && (! $session->approved_at || filled($data['additional_information'] ?? null)), 422,
            'A reviewer (the owner or an admin) must approve this training before it goes live.');
        $published = DB::transaction(function () use ($session, $request, $data) {
            $session = BusinessTrainingSession::whereKey($session->id)->lockForUpdate()->firstOrFail();
            $text = trim($data['additional_information'] ?? '');
            if ($text !== '') {
                $question = TrainingQuestion::where('business_id', $session->business_id)
                    ->whereJsonContains('options->training_session_id', $session->public_id)
                    ->whereJsonContains('options->topic', 'additional_information')->first();
                $existing = $question ? BusinessTrainingAnswer::where('training_session_id', $session->id)
                    ->where('question_id', $question->id)->first() : null;
                abort_if($session->status === 'published' && $existing?->answer_text !== $text, 422,
                    'Training is already complete. Please edit saved information through training history.');
                if ($session->status !== 'published') {
                    $question ??= TrainingQuestion::create([
                        'business_id' => $session->business_id,
                        'training_category_id' => \App\Models\TrainingCategory::where('is_active', true)->firstOrFail()->id,
                        'question' => 'Additional information', 'help_text' => '',
                        'answer_type' => 'text', 'is_ai_generated' => true, 'is_required' => false,
                        'sort_order' => 10000, 'status' => 'active',
                        'options' => ['training_session_id' => $session->public_id, 'topic' => 'additional_information'],
                    ]);
                    $this->training->saveAnswers($session, $request->user(), [
                        ['question_id' => $question->id, 'answer_text' => $text],
                    ]);
                }
            }
            return $this->training->publish($session->fresh(), $request->user());
        });
        return ApiResponse::success($published, 'Training published');
    }

    private function business(Request $r): Business
    {
        return Business::findOrFail($r->attributes->get('business')->id);
    }

    private function session(Request $r): BusinessTrainingSession
    {
        $b = $r->attributes->get('business');

        return BusinessTrainingSession::where('business_id', $b->id)->where('public_id', $r->route('session'))->firstOrFail();
    }

    private function source(Request $r): KnowledgeSource
    {
        $b = $r->attributes->get('business');

        $source = KnowledgeSource::where('business_id', $b->id)->where('public_id', $r->route('source'))->firstOrFail();
        if ($source->source_type === 'website' && !in_array('*', $r->attributes->get('business_permissions', []), true)) {
            abort_unless(app(\App\Services\Auth\RbacService::class)->allows($r->attributes->get('business_permissions', []), $r->isMethod('GET') ? 'ai_training.view' : 'ai_training.update'), 403);
            abort_unless($source->branch_id && DB::table('branch_user')->where('branch_id', $source->branch_id)->where('user_id', $r->user()->id)->exists(), 403);
        }
        return $source;
    }

    private function chunks(string $content): array
    {
        $result = [];
        $offset = 0;
        while ($offset < mb_strlen($content)) {
            $chunk = trim(mb_substr($content, $offset, 1800));
            if ($chunk !== '') {
                $result[] = $chunk;
            }$offset += 1600;
        }

        return $result;
    }
}
