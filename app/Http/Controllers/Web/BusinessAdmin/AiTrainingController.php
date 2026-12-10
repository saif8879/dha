<?php

namespace App\Http\Controllers\Web\BusinessAdmin;

use App\Http\Controllers\Controller;
use App\Jobs\ProcessKnowledgeDocument;
use App\Models\Business;
use App\Models\BusinessTrainingAnswer;
use App\Models\BusinessTrainingSession;
use App\Models\KnowledgeChunk;
use App\Models\KnowledgeSource;
use App\Models\TrainingQuestion;
use App\Services\AI\AdaptiveTrainingQuestionService;
use App\Services\AI\TrainingAnswerAssessmentService;
use App\Services\AI\TrainingService;
use App\Services\Auth\WebTenantAccessService;
use App\Services\WebParity\WorkspaceReportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AiTrainingController extends Controller
{
    public function __construct(private readonly TrainingService $training, private readonly AdaptiveTrainingQuestionService $questionsService, private readonly TrainingAnswerAssessmentService $assessment) {}

    public function readinessDashboard(Request $request)
    {
        [$business,$branchId] = $this->scope($request);
        $metrics = $this->metrics($business->id, $branchId);
        $sources = KnowledgeSource::where('business_id', $business->id)->where('branch_id', $branchId)->latest()->limit(8)->get();

        return view('admin.ai-training.ai-readiness-dashboard', compact('business', 'metrics', 'sources'));
    }

    public function providerSettings()
    {
        $models = DB::table('ai_models as m')->join('ai_providers as p', 'p.id', '=', 'm.provider_id')
            ->where('m.is_active', true)->where('p.is_active', true)->select('m.name', 'm.code', 'm.model_type', 'p.name as provider')->orderBy('m.model_type')->orderBy('m.name')->paginate(20);

        return view('admin.live-records', ['reportTitle' => 'AI Model Setup', 'reportRows' => $models,
            'reportColumns' => ['name' => 'Model', 'code' => 'Model ID', 'model_type' => 'Capability', 'provider' => 'Provider'],
            'reportNote' => 'Active model catalog from the database. API credentials are managed securely on the server; no keys are exposed in this panel.',
            'reportLinks' => ['Image studio' => route('admin.ai-content.image-generation'), 'Video studio' => route('admin.ai-content.video-generation')]]);
    }

    public function categories()
    {
        $categories = DB::table('training_categories')->where('is_active', 1)->get();

        return view('admin.ai-training.training-categories', compact('categories'));
    }

    public function questions(Request $request)
    {
        [$business,$branchId] = $this->scope($request);
        $session = $this->latestSession($business->id, $branchId);
        $questions = $session ? $this->historyRows($session) : collect();

        return view('admin.ai-training.training-questions', compact('business', 'session', 'questions'));
    }

    public function session(Request $request)
    {
        [$business,$branchId,$branch] = $this->scope($request, true);
        $session = $this->latestSession($business->id, $branchId);
        $branches = DB::table('branches')->where('business_id', $business->id)->whereNull('deleted_at')->where('status', 'active')->orderBy('name')->get(['public_id', 'name']);
        $metrics = $this->metrics($business->id, $branchId);

        return view('admin.ai-training.training-session', compact('business', 'branch', 'branches', 'session', 'metrics'));
    }

    public function start(Request $request)
    {
        [$business,$branchId] = $this->scope($request);
        $session = $this->latestSession($business->id, $branchId) ?: $this->training->start($business, $request->user(), $branchId);

        return response()->json(['session' => $session, 'metrics' => $this->metrics($business->id, $branchId)]);
    }

    public function nextQuestion(Request $request, string $session)
    {
        $item = $this->trainingSession($session);
        $result = $this->questionsService->next($item->load(['business', 'branch']), $request->user(), $request->string('language_code')->toString() ?: null);

        return response()->json(array_merge($result, ['completion_percentage' => $this->training->completion($item->fresh()), 'credits_charged' => 0]));
    }

    public function saveAnswer(Request $request, string $session)
    {
        $data = $request->validate(['question_id' => ['required', 'integer'], 'answer' => ['required', 'string', 'max:20000']]);
        $item = $this->trainingSession($session)->load(['business.category', 'branch']);
        $question = TrainingQuestion::whereKey($data['question_id'])->where('business_id', $item->business_id)->where('status', 'active')->firstOrFail();
        $assessment = $this->assessment->assess($item, $question, $request->user(), $data['answer']);
        if (! $assessment['relevant']) {
            return response()->json(['accepted' => false, 'feedback' => $assessment['feedback'], 'retry_question' => $assessment['retry_question'], 'completion_percentage' => $this->training->completion($item), 'credits_charged' => 0], 422);
        }
        $old = BusinessTrainingAnswer::where('training_session_id', $item->id)->where('question_id', $question->id)->first();
        $saved = $this->training->saveAnswers($item, $request->user(), [['question_id' => $question->id, 'answer_text' => $data['answer'], 'ai_normalized_answer' => $assessment['normalized_answer'] ?: $data['answer']]]);
        if ($old) {
            $this->audit($old, $old->answer_text, $data['answer'], $request->user()->id, 'Updated from training chat');
        }

        return response()->json(['accepted' => true, 'completion_percentage' => $this->training->completion($saved), 'language_style' => $assessment['language_style'], 'credits_charged' => 0]);
    }

    public function publish(Request $request, string $session)
    {
        $item = $this->trainingSession($session);

        return response()->json(['session' => $this->training->publish($item, $request->user()), 'metrics' => $this->metrics($item->business_id, $item->branch_id)]);
    }

    public function answers(Request $request)
    {
        [$business,$branchId] = $this->scope($request);
        $session = $this->latestSession($business->id, $branchId);
        $answers = $session ? $this->historyRows($session) : collect();

        return view('admin.ai-training.training-answers', compact('business', 'session', 'answers'));
    }

    public function updateAnswer(Request $request, string $answer)
    {
        $data = $request->validate(['answer' => ['required', 'string', 'max:20000'], 'reason' => ['nullable', 'string', 'max:500']]);
        $row = BusinessTrainingAnswer::with(['trainingSession', 'question'])->findOrFail($answer);
        abort_unless($row->trainingSession->business_id === $this->business()->id, 404);
        $assessment = $this->assessment->assess($row->trainingSession->load(['business.category', 'branch']), $row->question, $request->user(), $data['answer']);
        if (! $assessment['relevant']) {
            throw ValidationException::withMessages(['answer' => [$assessment['feedback']]]);
        }
        DB::transaction(function () use ($row, $data, $assessment, $request) {
            $old = $row->answer_text;
            $row->update(['answer_text' => $data['answer'], 'ai_normalized_answer' => $assessment['normalized_answer'] ?: $data['answer'], 'answered_by' => $request->user()->id, 'approval_status' => 'pending']);
            $this->audit($row, $old, $data['answer'], $request->user()->id, $data['reason'] ?? 'History edit');
            $this->reindex($row->trainingSession, $request->user());
        });

        return back()->with('success', 'Answer updated, audited and knowledge index rebuilt.');
    }

    public function knowledgeSources(Request $request)
    {
        [$business,$branchId] = $this->scope($request);
        $sources = KnowledgeSource::withCount('documents')->where('business_id', $business->id)->where('branch_id', $branchId)->latest()->paginate(20);
        foreach ($sources as $source) {
            $source->chunks_count = KnowledgeChunk::whereHas('knowledgeDocument', fn ($q) => $q->where('knowledge_source_id', $source->id))->count();
        } $metrics = $this->metrics($business->id, $branchId);

        return view('admin.ai-training.knowledge-sources', compact('business', 'sources', 'metrics'));
    }

    public function uploadDocument(Request $request)
    {
        [$business,$branchId,$branch] = $this->scope($request, true);
        $branches = DB::table('branches')->where('business_id', $business->id)->whereNull('deleted_at')->where('status', 'active')->get(['public_id', 'name']);

        return view('admin.ai-training.upload-knowledge-document', compact('business', 'branch', 'branches'));
    }

    public function storeDocument(Request $request)
    {
        $data = $request->validate(['file' => ['required', 'file', 'mimes:txt,md,csv,json,pdf,docx', 'max:10240'], 'title' => ['nullable', 'string', 'max:255'], 'branch_id' => ['nullable', 'string', 'max:26']]);
        [$business,$branchId] = $this->scope($request);
        $file = $data['file'];
        $path = $file->store('knowledge/'.$business->public_id, 'local');
        $source = KnowledgeSource::create(['public_id' => (string) Str::ulid(), 'business_id' => $business->id, 'branch_id' => $branchId, 'source_type' => 'file', 'title' => $data['title'] ?: $file->getClientOriginalName(), 'file_path' => $path, 'mime_type' => $file->getMimeType(), 'checksum' => hash_file('sha256', $file->getRealPath()), 'status' => 'processing', 'version' => 1, 'uploaded_by' => $request->user()->id, 'metadata' => ['original_name' => $file->getClientOriginalName(), 'size' => $file->getSize(), 'processing' => 'queued']]);
        ProcessKnowledgeDocument::dispatch($source->id);

        return response()->json(['source' => $source, 'status_url' => route('admin.ai-training.document-status-json', $source->public_id)], 202);
    }

    public function documentStatusJson(string $source)
    {
        $item = KnowledgeSource::where('business_id', $this->business()->id)->where('public_id', $source)->firstOrFail();

        return response()->json(['status' => $item->status, 'error' => $item->error_message, 'processed_at' => $item->processed_at?->toIso8601String(), 'chunks' => KnowledgeChunk::where('business_id', $item->business_id)->where('branch_id', $item->branch_id)->whereHas('knowledgeDocument', fn ($q) => $q->where('knowledge_source_id', $item->id))->count()]);
    }

    public function documentStatus(Request $request)
    {
        return app(WorkspaceReportService::class)->show('documents');
    }

    public function websiteSync()
    {
        return view('admin.ai-training.website-knowledge-sync');
    }

    public function chunkSearch()
    {
        return view('admin.ai-training.knowledge-chunk-search');
    }

    public function playground()
    {
        return view('admin.ai-training.test-ai-playground');
    }

    public function generationHistory()
    {
        $context = app(WebTenantAccessService::class)->context(auth()->user());
        $base = DB::table('ai_generations as g')->leftJoin('ai_models as m', 'm.id', '=', 'g.model_id')
            ->where('g.business_id', $context->business_id)->when($context->branch_id, fn ($q) => $q->where('g.branch_id', $context->branch_id))
            ->when(! $context->is_owner, fn ($q) => $q->where('g.user_id', auth()->id()));

        return view('admin.live-records', ['reportTitle' => 'AI Completion Logs & Token Usage',
            'reportMetrics' => ['Queries' => (clone $base)->count(), 'Input tokens' => (clone $base)->sum('g.input_tokens'), 'Output tokens' => (clone $base)->sum('g.output_tokens'), 'Dhanode credits charged' => (clone $base)->sum('g.credits_charged')],
            'reportRows' => $base->select('g.*', 'm.name as model')->orderByDesc('g.id')->paginate(20),
            'reportColumns' => ['created_at' => 'Timestamp', 'model' => 'Model', 'status' => 'Status', 'input_tokens' => 'Input tokens', 'output_tokens' => 'Output tokens', 'latency_ms' => 'Latency (ms)', 'provider_cost_minor' => 'Provider cost (minor units)', 'currency' => 'Currency'],
            'reportNote' => 'Recorded usage only. Provider costs retain their original currency; different currencies are not added together.']);
    }

    public function leadAnalysis()
    {
        return app(WorkspaceReportService::class)->show('analysis');
    }

    private function business(): Business
    {
        $business = Business::whereKey(session('active_business_id'))->whereNull('deleted_at')->first();
        abort_unless($business, 422, 'Add or select a business before starting AI training.');

        return $business;
    }

    private function scope(Request $request, bool $withBranch = false): array
    {
        $business = $this->business();
        $provided = $request->has('branch_id');
        $public = $request->input('branch_id');
        $branch = null;
        $branchId = null;
        if ($public === 'business') {
        } elseif (filled($public)) {
            $branch = DB::table('branches')->where('business_id', $business->id)->where('public_id', $public)->whereNull('deleted_at')->first();
            abort_unless($branch, 422, 'Selected branch is unavailable.');
            $branchId = (int) $branch->id;
        } elseif (! $provided && session('active_branch_id')) {
            $branch = DB::table('branches')->where('business_id', $business->id)->where('id', session('active_branch_id'))->whereNull('deleted_at')->first();
            $branchId = $branch ? (int) $branch->id : null;
        }

        return $withBranch ? [$business, $branchId, $branch] : [$business, $branchId];
    }

    private function latestSession(int $businessId, ?int $branchId): ?BusinessTrainingSession
    {
        return BusinessTrainingSession::where('business_id', $businessId)->where('branch_id', $branchId)->whereIn('status', ['draft', 'in_progress', 'published'])->latest('id')->first();
    }

    private function trainingSession(string $publicId): BusinessTrainingSession
    {
        return BusinessTrainingSession::where('business_id', $this->business()->id)->where('public_id', $publicId)->firstOrFail();
    }

    private function historyRows(BusinessTrainingSession $session)
    {
        return BusinessTrainingAnswer::with('question')->where('training_session_id', $session->id)->latest()->get();
    }

    private function audit(BusinessTrainingAnswer $answer, ?string $old, string $new, int $userId, string $reason): void
    {
        DB::table('business_training_answer_audits')->insert(['business_training_answer_id' => $answer->id, 'business_id' => $answer->trainingSession->business_id, 'branch_id' => $answer->trainingSession->branch_id, 'old_answer' => $old, 'new_answer' => $new, 'edited_by' => $userId, 'reason' => $reason, 'created_at' => now(), 'updated_at' => now()]);
    }

    private function reindex(BusinessTrainingSession $session, $user): void
    {
        KnowledgeSource::where('business_id', $session->business_id)->where('branch_id', $session->branch_id)->where('source_type', 'training')->where('metadata->training_session', $session->public_id)->get()->each->delete();
        $session->update(['status' => 'in_progress', 'published_at' => null]);
        $this->training->publish($session->fresh(), $user);
    }

    private function metrics(int $businessId, ?int $branchId): array
    {
        $session = $this->latestSession($businessId, $branchId);
        $completion = $session ? $this->training->completion($session) : 0;
        $sources = KnowledgeSource::where('business_id', $businessId)->where('branch_id', $branchId)->where('status', 'approved')->count();
        $chunks = KnowledgeChunk::where('business_id', $businessId)->where('branch_id', $branchId)->count();
        $qa = DB::table('business_qa_entries')->where('business_id', $businessId)->where('branch_id', $branchId)->whereNull('deleted_at')->whereNotNull('current_answer')->count();
        $products = DB::table('catalog_products')->where('business_id', $businessId)->where('branch_id', $branchId)->whereNull('deleted_at')->where('status', 'active')->count();
        $coverage = min(100, $completion * .7 + min(15, $sources * 3) + min(10, $qa * 2) + min(5, $products));

        return ['completion' => round($completion, 2), 'readiness' => round($coverage, 2), 'accuracy' => round(min(100, $coverage * 0.85 + min(15, $chunks / 10)), 2), 'sources' => $sources, 'chunks' => $chunks, 'qa' => $qa, 'products' => $products, 'published' => $session?->status === 'published'];
    }
}
