<?php

namespace App\Http\Controllers\Web\SuperAdmin;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;

class AiPlatformController extends Controller
{
    // 223: AI Providers
    public function providers()
    {
        $providers = DB::table('ai_providers')->get();

        return view('super-admin.ai-platform.ai-providers', compact('providers'));
    }

    // 224: AI Models
    public function models()
    {
        $models = DB::table('ai_models')->get();

        return view('super-admin.ai-platform.ai-models', compact('models'));
    }

    // 225: Provider Credentials
    public function credentials()
    {
        $credentials = DB::table('ai_provider_credentials')->leftJoin('ai_providers', 'ai_providers.id', '=', 'ai_provider_credentials.provider_id')->get(['ai_provider_credentials.id', 'ai_provider_credentials.business_id', 'ai_provider_credentials.provider_id', 'ai_provider_credentials.credential_name', 'ai_provider_credentials.is_platform_default', 'ai_provider_credentials.status', 'ai_provider_credentials.last_verified_at', 'ai_provider_credentials.created_by', 'ai_provider_credentials.created_at', 'ai_providers.name as provider_name'])->each(fn ($credential) => $credential->masked_secret = '••••••••');

        return view('super-admin.ai-platform.provider-credentials', compact('credentials'));
    }

    // 226: Business AI Configurations
    public function businessAiConfigs()
    {
        $configs = DB::table('business_ai_settings')->get();

        return view('super-admin.ai-platform.business-ai-configurations', compact('configs'));
    }

    // 227: Global Training Categories
    public function globalCategories()
    {
        $categories = DB::table('training_categories')->whereNull('business_id')->get();

        return view('super-admin.ai-platform.global-training-categories', compact('categories'));
    }

    // 228: Global Training Questions
    public function globalQuestions()
    {
        $questions = DB::table('training_questions')->whereNull('business_id')->get();

        return view('super-admin.ai-platform.global-training-questions', compact('questions'));
    }

    // 229: AI Generations Monitor
    public function generationsMonitor()
    {
        $generations = DB::table('ai_generations')->latest()->paginate(15);

        return view('super-admin.ai-platform.ai-generations-monitor', compact('generations'));
    }

    // 230: AI Content Inspection - Redacted
    public function contentInspection()
    {
        return view('super-admin.ai-platform.ai-content-inspection-redacted');
    }

    // 231: AI Lead Analysis Monitor
    public function leadAnalysisMonitor()
    {
        $analyses = DB::table('ai_lead_analyses')->latest()->get();

        return view('super-admin.ai-platform.ai-lead-analysis-monitor', compact('analyses'));
    }

    // 232: AI Failures & Cost Report
    public function failuresCostReport()
    {
        return view('super-admin.ai-platform.ai-failures-cost-report');
    }
}
