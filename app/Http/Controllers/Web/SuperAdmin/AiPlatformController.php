<?php

namespace App\Http\Controllers\Web\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Services\WebParity\ListsPlatformRecords;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;

/** AI settings and results of the platform. Keys, business instructions and chat summaries are never read here. */
class AiPlatformController extends Controller
{
    use ListsPlatformRecords;

    // 223: AI Providers
    public function providers(): View
    {
        $rows = DB::table('ai_providers')->orderBy('name')->orderBy('id')->select('id', 'name', 'code', 'provider_type', 'is_active')
            ->selectSub(DB::table('ai_models')->selectRaw('count(*)')->whereColumn('ai_models.provider_id', 'ai_providers.id'), 'models_count')->paginate(25)
            ->through(fn ($row) => $this->switches($this->labels($row, ['provider_type']), ['is_active']));

        return $this->platformPage('AI Providers', 'Companies whose AI models Dhanode can use.', $rows,
            ['name' => 'Provider', 'code' => 'Code', 'provider_type' => 'Type', 'models_count' => 'Models', 'is_active' => 'Setting'],
            ['Models' => route('super-admin.ai-platform.ai-models'), 'Access keys' => route('super-admin.ai-platform.provider-credentials'), 'Business settings' => route('super-admin.ai-platform.business-ai-configurations'), 'Lead scores' => route('super-admin.ai-platform.ai-lead-analysis-monitor'), 'AI use and cost' => route('platform-admin.ai')]);
    }

    // 224: AI Models
    public function models(): View
    {
        $rows = DB::table('ai_models')->leftJoin('ai_providers', 'ai_providers.id', '=', 'ai_models.provider_id')->orderBy('ai_models.model_type')->orderBy('ai_models.name')->orderBy('ai_models.id')
            ->select('ai_models.id', 'ai_models.name', 'ai_providers.name as provider_name', 'ai_models.model_type', 'ai_models.code', 'ai_models.is_active')->paginate(25)
            ->through(fn ($row) => $this->switches($this->labels($row, ['model_type']), ['is_active']));

        return $this->platformPage('AI Models', 'AI models saved in Dhanode.', $rows,
            ['name' => 'Model', 'provider_name' => 'Provider', 'model_type' => 'Used for', 'code' => 'Code', 'is_active' => 'Setting'],
            $this->links() + ['Change image and video models' => route('platform-admin.generation-control')]);
    }

    // 225: Provider Credentials
    public function credentials(): View
    {
        $rows = DB::table('ai_provider_credentials')->leftJoin('ai_providers', 'ai_providers.id', '=', 'ai_provider_credentials.provider_id')->leftJoin('businesses', 'businesses.id', '=', 'ai_provider_credentials.business_id')->orderByDesc('ai_provider_credentials.id')
            ->select('ai_provider_credentials.id', 'ai_provider_credentials.credential_name', 'ai_providers.name as provider_name', 'ai_provider_credentials.business_id', 'businesses.name as business_name', 'ai_provider_credentials.status', 'ai_provider_credentials.last_verified_at')->paginate(25)
            ->through(function ($row) {
                $row->business_name = $row->business_id ? $row->business_name : 'Dhanode';

                return $this->labels($this->dates($row, ['last_verified_at']), ['status']);
            });

        return $this->platformPage('AI Access Keys', 'Which AI access keys are saved.', $rows,
            ['credential_name' => 'Name', 'provider_name' => 'Provider', 'business_name' => 'Belongs to', 'status' => 'Status', 'last_verified_at' => 'Last checked'], $this->links(),
            'The keys themselves are stored encrypted and are never shown. Keys set in the server settings are not listed here.');
    }

    // 226: Business AI Configurations
    public function businessAiConfigs(): View
    {
        $rows = DB::table('business_ai_settings')->leftJoin('businesses', 'businesses.id', '=', 'business_ai_settings.business_id')->leftJoin('branches', 'branches.id', '=', 'business_ai_settings.branch_id')->leftJoin('ai_models', 'ai_models.id', '=', 'business_ai_settings.chat_model_id')
            ->orderByDesc('business_ai_settings.id')
            ->select('business_ai_settings.id', 'businesses.name as business_name', 'branches.name as branch_name', 'ai_models.name as model_name', 'business_ai_settings.auto_reply_enabled', 'business_ai_settings.fallback_to_human', 'business_ai_settings.updated_at')->paginate(25)
            ->through(function ($row) {
                $row->branch_name ??= 'Whole business';

                return $this->switches($this->dates($row, ['updated_at']), ['auto_reply_enabled', 'fallback_to_human']);
            });

        return $this->platformPage('AI Settings of Businesses', 'How each business uses AI replies.', $rows,
            ['business_name' => 'Business', 'branch_name' => 'Branch', 'model_name' => 'Chat model', 'auto_reply_enabled' => 'AI replies', 'fallback_to_human' => 'Hand over to staff', 'updated_at' => 'Last changed'], $this->links());
    }

    // 227: Global Training Categories
    public function globalCategories(): View
    {
        $rows = DB::table('training_categories')->leftJoin('business_categories', 'business_categories.id', '=', 'training_categories.business_category_id')->orderBy('training_categories.sort_order')->orderBy('training_categories.id')
            ->select('training_categories.id', 'training_categories.name', 'business_categories.name as category_name', 'training_categories.weight_percentage', 'training_categories.is_required', 'training_categories.is_active')->paginate(25)
            ->through(function ($row) {
                $row->category_name ??= 'All businesses';
                $row->weight_percentage = (float) $row->weight_percentage.'%';

                return $this->switches($this->switches($row, ['is_active']), ['is_required'], 'Yes', 'No');
            });

        return $this->platformPage('AI Training Topics', 'Topics every business answers to train its AI.', $rows,
            ['name' => 'Topic', 'category_name' => 'For', 'weight_percentage' => 'Share of training', 'is_required' => 'Required', 'is_active' => 'Setting'],
            $this->links() + ['Questions' => route('super-admin.ai-platform.global-training-questions')]);
    }

    // 228: Global Training Questions
    public function globalQuestions(): View
    {
        $rows = DB::table('training_questions')->leftJoin('training_categories', 'training_categories.id', '=', 'training_questions.training_category_id')->whereNull('training_questions.business_id')
            ->orderBy('training_questions.training_category_id')->orderBy('training_questions.sort_order')->orderBy('training_questions.id')
            ->select('training_questions.id', 'training_questions.question', 'training_categories.name as topic_name', 'training_questions.answer_type', 'training_questions.is_required', 'training_questions.status')->paginate(25)
            ->through(fn ($row) => $this->switches($this->labels($row, ['answer_type', 'status']), ['is_required'], 'Yes', 'No'));

        return $this->platformPage('AI Training Questions', 'Questions Dhanode asks every business. Questions a business added itself are not listed.', $rows,
            ['question' => 'Question', 'topic_name' => 'Topic', 'answer_type' => 'Answer type', 'is_required' => 'Required', 'status' => 'Status'],
            $this->links() + ['Topics' => route('super-admin.ai-platform.global-training-categories')]);
    }

    // 231: AI Lead Analysis Monitor
    public function leadAnalysisMonitor(): View
    {
        $rows = DB::table('ai_lead_analyses')->leftJoin('businesses', 'businesses.id', '=', 'ai_lead_analyses.business_id')->orderByDesc('ai_lead_analyses.id')
            ->select('ai_lead_analyses.id', 'ai_lead_analyses.lead_id', 'ai_lead_analyses.created_at', 'businesses.name as business_name', 'ai_lead_analyses.temperature', 'ai_lead_analyses.score')->paginate(25)
            ->through(fn ($row) => $this->labels($this->dates($row, ['created_at']), ['temperature']));

        return $this->platformPage('AI Lead Scores', 'How the AI rated the leads of all businesses.', $rows,
            ['created_at' => 'Date', 'business_name' => 'Business', 'temperature' => 'Rating', 'score' => 'Score'],
            $this->links() + ['Lead quality report' => route('platform-admin.reports.lead-quality')], null, [],
            ['name' => 'platform-admin.leads.show', 'key' => 'lead_id', 'label' => 'Open lead']);
    }

    private function links(): array
    {
        return ['AI providers' => route('super-admin.ai-platform.ai-providers')];
    }
}
