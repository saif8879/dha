<?php

namespace App\Http\Controllers\Web\BusinessAdmin;

use App\AI\ChatModelResolver;
use App\Http\Controllers\Controller;
use App\Jobs\ImportWebsiteKnowledge;
use App\Jobs\ProcessKnowledgeDocument;
use App\Models\Business;
use App\Models\BusinessTrainingAnswer;
use App\Models\BusinessTrainingSession;
use App\Models\KnowledgeChunk;
use App\Models\KnowledgeSource;
use App\Models\TrainingQuestion;
use App\Services\AI\AdaptiveTrainingQuestionService;
use App\Services\AI\KnowledgeRetriever;
use App\Services\AI\PublicWebsiteReader;
use App\Services\AI\TrainingAnswerAssessmentService;
use App\Services\AI\TrainingService;
use App\Services\AI\TrainingTestService;
use App\Services\Auth\RbacService;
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

    /**
     * AI Settings: what the AI does for this business, in plain words. Supplier names and model codes are
     * not shown here (the super admin pages keep them). The same option offered by two suppliers is shown once.
     */
    public function providerSettings()
    {
        $active = fn (string $feature) => fn ($q) => $q->selectRaw('1')->from('credit_rate_cards as r')->whereColumn('r.model_id', 'm.id')
            ->where('r.feature_code', $feature)->where('r.is_active', '1');
        // Images and videos: the options the studios offer (those with a price). Chat models are picked by Dhanode.
        $media = DB::table('ai_models as m')->join('ai_providers as p', 'p.id', '=', 'm.provider_id')->where('m.is_active', true)->where('p.is_active', true)
            ->where(fn ($q) => $q->where(fn ($s) => $s->where('m.model_type', 'image')->whereExists($active('ai_image_generation')))
                ->orWhere(fn ($s) => $s->where('m.model_type', 'video')->whereExists($active('ai_video_generation'))))
            ->orderBy('m.model_type')->orderBy('m.name')->get(['m.name', 'm.model_type', 'm.settings'])
            ->map(fn ($model) => (object) ['use' => $model->model_type === 'image' ? 'AI images' : 'AI videos', 'name' => self::plainModelName($model->name),
                'level' => self::modelLevel($model->name, json_decode((string) $model->settings, true) ?: [])])
            ->unique(fn ($row) => $row->use.'|'.Str::lower($row->name))->values();
        $chat = app(ChatModelResolver::class)->forBusiness($this->business()->id);
        $rows = collect([(object) ['use' => 'Chat replies, AI Calling, Teach AI and suggestions', 'name' => $chat ? self::plainModelName($chat->name) : 'Chosen for you by Dhanode', 'level' => 'Standard']])->concat($media);

        return view('admin.live-records', ['reportTitle' => 'AI Settings', 'reportSubtitle' => 'The AI that works for your business. Nothing to set up: Dhanode keeps it running.',
            'reportRows' => $rows, 'reportColumns' => ['use' => 'Used for', 'name' => 'Option', 'level' => 'Type'],
            'reportNote' => 'You choose the image or video option each time you make one. "High quality" options give the best pictures, "Fast" options finish sooner.',
            'reportLinks' => ['Make an image' => route('admin.ai-content.image-generation'), 'Make a video' => route('admin.ai-content.video-generation')]]);
    }

    /** A model name without technical notes such as "(Local)". */
    private static function plainModelName(string $name): string
    {
        return trim((string) preg_replace('/\s*\([^)]*\)/', '', $name)) ?: $name;
    }

    /** "Fast", "High quality" or "Standard", from the model's own name and settings. */
    private static function modelLevel(string $name, array $settings): string
    {
        $words = Str::lower($name.' '.($settings['api_model'] ?? ''));

        return match (true) {
            Str::contains($words, ['fast', 'flash', 'lite', 'mini', 'turbo']) => 'Fast',
            ($settings['quality'] ?? null) === 'high' || Str::contains($words, [' pro', '-pro', 'official', 'ultra']) => 'High quality',
            default => 'Standard',
        };
    }

    /** The training topics with their real progress for this business or branch. */
    public function categories(Request $request)
    {
        [$business,$branchId] = $this->scope($request);
        $session = $this->latestSession($business->id, $branchId);
        $answers = $session ? $this->historyRows($session)->groupBy(fn ($row) => AdaptiveTrainingQuestionService::topicOf($row->question)) : collect();
        $categories = collect(AdaptiveTrainingQuestionService::topicList())->map(fn ($topic, $code) => (object) ($topic + ['code' => $code, 'answers' => $answers->get($code, collect())->count()]));

        return view('admin.ai-training.training-categories', compact('business', 'categories'));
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
        $stage = $this->training->stage($session);
        $category = $business->category?->name;

        return view('admin.ai-training.training-session', compact('business', 'branch', 'branches', 'session', 'metrics', 'stage', 'category'));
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
        $data = $request->validate(['question_id' => ['required', 'integer'], 'answer' => ['required', 'string', 'max:20000']], ['answer.required' => 'Please type an answer before you send it.', 'question_id.required' => 'Please wait for the next question.']);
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

    /** Last step: the approved training goes live for customers. */
    public function publish(Request $request, string $session)
    {
        $item = $this->trainingSession($session);
        if (! $item->approved_at) {
            throw ValidationException::withMessages(['training' => ['Test the training and let a reviewer approve it before you activate it.']]);
        }
        $published = $this->training->publish($item, $request->user());
        if (! $request->expectsJson()) {
            return back()->with('success', 'Training is active. Your AI now uses these answers with customers.');
        }

        return response()->json(['session' => $published, 'metrics' => $this->metrics($item->business_id, $item->branch_id)]);
    }

    /** Ask the AI a customer question with the saved answers, before they go live. */
    public function test(Request $request, string $session)
    {
        $data = $request->validate(['message' => ['required', 'string', 'max:2000']], ['message.required' => 'Please type a customer question to test.']);
        $item = $this->trainingSession($session);
        if ($this->training->stage($item) === 'train') {
            throw ValidationException::withMessages(['message' => ['Finish the 8 mandatory training questions first, then test the AI.']]);
        }

        return response()->json(app(TrainingTestService::class)->ask($item, $request->user(), $data['message']) + ['stage' => $this->training->stage($item->fresh())]);
    }

    public function approve(Request $request, string $session)
    {
        abort_unless($this->canReview($request), 403, 'Only the owner, an admin or a reviewer can approve AI training.');
        $this->training->approve($this->trainingSession($session), $request->user());

        return back()->with('success', 'Training approved. Activate it to use it with customers.');
    }

    private function canReview(Request $request): bool
    {
        return app(RbacService::class)->allows(app(WebTenantAccessService::class)->context($request->user())->permissions, 'ai_training.approve');
    }

    public function answers(Request $request)
    {
        [$business,$branchId,$branch] = $this->scope($request, true);
        $session = $this->latestSession($business->id, $branchId);
        $answers = $session ? $this->historyRows($session) : collect();
        $completion = $session ? $this->training->completion($session) : 0;

        return view('admin.ai-training.training-answers', compact('business', 'branch', 'session', 'answers', 'completion'));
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
            $this->training->changed($row->trainingSession);
        });

        return back()->with('success', $row->trainingSession->status === 'published'
            ? 'Answer saved. Customers still get the earlier answer until you test, approve and activate this change.'
            : 'Answer saved. Test and approve the training to make it live.');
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

    public function websiteSync(Request $request)
    {
        [$business,$branchId,$branch] = $this->scope($request, true);
        $branches = $this->branchOptions($business->id);
        $sources = KnowledgeSource::with('documents')->where('business_id', $business->id)->where('branch_id', $branchId)->where('source_type', 'website')->latest('id')->paginate(10)->withQueryString();

        return view('admin.ai-training.website-knowledge-sync', ['business' => $business, 'branch' => $branch, 'branches' => $branches, 'sources' => $sources, 'canReview' => $this->canReview($request)]);
    }

    public function storeWebsite(Request $request, PublicWebsiteReader $reader)
    {
        $data = $request->validate(['url' => ['required', 'url:http,https', 'max:1000'], 'branch_id' => ['nullable', 'string', 'max:26']]);
        [$business,$branchId] = $this->scope($request);
        $reader->publicAddress($data['url']);
        $source = KnowledgeSource::create(['public_id' => (string) Str::ulid(), 'business_id' => $business->id, 'branch_id' => $branchId,
            'source_type' => 'website', 'source_url' => $data['url'], 'title' => parse_url($data['url'], PHP_URL_HOST), 'status' => 'queued', 'version' => 1, 'uploaded_by' => $request->user()->id]);
        ImportWebsiteKnowledge::dispatch($source->id)->afterCommit();

        return back()->with('success', 'The page is being read. Review its text here before you approve it.');
    }

    public function approveSource(Request $request, string $source)
    {
        abort_unless($this->canReview($request), 403, 'Only the owner, an admin or a reviewer can approve AI knowledge.');
        $item = KnowledgeSource::where('business_id', $this->business()->id)->where('public_id', $source)->firstOrFail();
        abort_unless($item->status === 'pending_approval', 422, 'This source is not waiting for approval.');
        $this->training->approveSource($item, $request->user());

        return back()->with('success', 'Knowledge approved. The AI can use it now.');
    }

    public function removeSource(string $source)
    {
        $item = KnowledgeSource::where('business_id', $this->business()->id)->where('public_id', $source)->firstOrFail();
        abort_if($item->source_type === 'training', 422, 'Change training answers in Training History.');
        $item->delete();

        return back()->with('success', 'Source removed. The AI no longer uses it.');
    }

    /** Shows which approved knowledge the AI finds for a question. */
    public function chunkSearch(Request $request, KnowledgeRetriever $retriever)
    {
        [$business,$branchId] = $this->scope($request);
        $query = trim($request->string('q')->limit(500, '')->toString());
        $results = $query === '' ? collect() : $retriever->search($business->id, $branchId, $query, 10);

        return view('admin.ai-training.knowledge-chunk-search', compact('business', 'query', 'results'));
    }

    /** Test, approve and activate. */
    public function playground(Request $request)
    {
        [$business,$branchId,$branch] = $this->scope($request, true);
        $session = $this->latestSession($business->id, $branchId)?->load(['testedBy', 'approvedBy']);

        return view('admin.ai-training.test-ai-playground', ['business' => $business, 'branch' => $branch, 'branches' => $this->branchOptions($business->id),
            'session' => $session, 'stage' => $this->training->stage($session), 'answers' => $session ? $this->historyRows($session) : collect(), 'canReview' => $this->canReview($request)]);
    }

    private function branchOptions(int $businessId)
    {
        return DB::table('branches')->where('business_id', $businessId)->whereNull('deleted_at')->where('status', 'active')->orderBy('name')->get(['public_id', 'name']);
    }

    public function generationHistory()
    {
        $context = app(WebTenantAccessService::class)->context(auth()->user());
        $base = DB::table('ai_generations as g')->leftJoin('ai_models as m', 'm.id', '=', 'g.model_id')
            ->where('g.business_id', $context->business_id)->when($context->branch_id, fn ($q) => $q->where('g.branch_id', $context->branch_id))
            ->when(! $context->is_owner, fn ($q) => $q->where('g.user_id', auth()->id()));

        return view('admin.live-records', ['reportTitle' => 'AI Completion Logs & Token Usage',
            'reportMetrics' => ['Queries' => (clone $base)->count(), 'Input tokens' => (clone $base)->sum('g.input_tokens'), 'Output tokens' => (clone $base)->sum('g.output_tokens'), 'Dhanode credits charged' => (clone $base)->sum('g.credits_charged')],
            'reportRows' => $base->select('g.*', 'm.name as model')->orderByDesc('g.id')->paginate(20)->through(function ($row) {
                $row->created_at = \App\Support\IndiaTime::show($row->created_at);

                return $row;
            }),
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
        return $this->training->latestSession($businessId, $branchId);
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
