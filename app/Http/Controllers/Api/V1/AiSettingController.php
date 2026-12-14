<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AiModel;
use App\Models\BusinessAiSetting;
use App\Models\BusinessTrainingSession;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class AiSettingController extends Controller
{
    public function getAiModels(Request $request): Response
    {
        return ApiResponse::success(AiModel::with('provider')->where('is_active', true)->get()->map(fn ($m) => ['id' => $m->id, 'code' => $m->code, 'name' => $m->name, 'type' => $m->model_type, 'provider' => $m->provider->code, 'context_window' => $m->context_window, 'supports_tools' => $m->supports_tools, 'supports_vision' => $m->supports_vision]));
    }

    public function getBusinessesAiSettings(Request $request): Response
    {
        $business = $request->attributes->get('business');

        return ApiResponse::success(BusinessAiSetting::with(['chatModel.provider', 'embeddingModel.provider'])->where('business_id', $business->id)->get());
    }

    public function updateBusinessesAiSettings(Request $request): Response
    {
        $business = $request->attributes->get('business');
        $data = $request->validate(['branch_id' => ['nullable', 'integer', \Illuminate\Validation\Rule::exists('branches', 'id')->where('business_id', $business->id)], 'chat_model_id' => ['required', 'integer', 'exists:ai_models,id'], 'embedding_model_id' => ['required', 'integer', 'exists:ai_models,id'], 'image_model_id' => ['nullable', 'integer', 'exists:ai_models,id'], 'video_model_id' => ['nullable', 'integer', 'exists:ai_models,id'], 'temperature' => ['required', 'numeric', 'between:0,2'], 'max_output_tokens' => ['required', 'integer', 'between:50,8192'], 'system_instructions' => ['nullable', 'string', 'max:10000'], 'confidence_threshold' => ['required', 'numeric', 'between:0,100'], 'auto_reply_enabled' => ['required', 'boolean'], 'fallback_to_human' => ['required', 'boolean']]);
        $chat = AiModel::findOrFail($data['chat_model_id']);
        abort_unless($chat->model_type === 'chat', 422, 'chat_model_id must reference a chat model.');
        $embedding = AiModel::findOrFail($data['embedding_model_id']);
        abort_unless($embedding->model_type === 'embedding', 422, 'embedding_model_id must reference an embedding model.');
        $settings = BusinessAiSetting::updateOrCreate(['business_id' => $business->id, 'branch_id' => $data['branch_id'] ?? null], $data);

        return ApiResponse::success($settings->load(['chatModel.provider', 'embeddingModel.provider']), 'AI settings saved');
    }

    public function getBusinessesAiAutoReplyReadiness(Request $request): Response
    {
        [$business, $branchId, $branchPublicId] = $this->scope($request);
        $training = BusinessTrainingSession::where('business_id', $business->id)
            ->when($branchId, fn ($q) => $q->where(fn ($scope) => $scope->where('branch_id', $branchId)->orWhereNull('branch_id')), fn ($q) => $q->whereNull('branch_id'))
            ->where('status', 'published')
            ->orderByRaw('branch_id IS NULL')
            ->latest('published_at')
            ->first();
        $settings = BusinessAiSetting::where('business_id', $business->id)
            ->when($branchId, fn ($q) => $q->where(fn ($scope) => $scope->where('branch_id', $branchId)->orWhereNull('branch_id')), fn ($q) => $q->whereNull('branch_id'))
            ->orderByRaw('branch_id IS NULL')
            ->first();

        return ApiResponse::success([
            'branch_id' => $branchPublicId,
            'training_ready' => (bool) $training,
            'training_session_id' => $training?->public_id,
            'completion_percentage' => $training ? app(\App\Services\AI\TrainingService::class)->completion($training) : 0.0,
            'settings_configured' => (bool) $settings,
            'auto_reply_enabled' => (bool) ($settings?->auto_reply_enabled ?? false),
            'can_enable' => (bool) $training,
        ], 'AI auto-reply readiness loaded');
    }

    public function updateBusinessesAiAutoReply(Request $request): Response
    {
        $data = $request->validate([
            'branch_id' => ['nullable', 'string', 'max:26'],
            'enabled' => ['required', 'boolean'],
        ]);
        [$business, $branchId] = $this->scope($request, $data['branch_id'] ?? null);
        $settings = BusinessAiSetting::where('business_id', $business->id)
            ->where('branch_id', $branchId)->first();
        if (! $settings && ! $data['enabled']) {
            return $this->getBusinessesAiAutoReplyReadiness($request);
        }
        if ($data['enabled']) {
            $ready = BusinessTrainingSession::where('business_id', $business->id)
                ->when($branchId, fn ($q) => $q->where(fn ($scope) => $scope->where('branch_id', $branchId)->orWhereNull('branch_id')), fn ($q) => $q->whereNull('branch_id'))
                ->where('status', 'published')
                ->exists();
            abort_unless($ready, 422, 'Complete and publish AI Training before enabling replies.');
            if (! $settings) {
                $chat = AiModel::where('model_type', 'chat')->where('is_active', true)
                    ->whereHas('provider', fn ($q) => $q->where('code', 'gemini'))->first()
                    ?: AiModel::where('model_type', 'chat')->where('is_active', true)->firstOrFail();
                $embedding = AiModel::where('model_type', 'embedding')->where('is_active', true)
                    ->where('provider_id', $chat->provider_id)->first()
                    ?: AiModel::where('model_type', 'embedding')->where('is_active', true)->firstOrFail();
                $settings = BusinessAiSetting::create([
                    'business_id' => $business->id, 'branch_id' => $branchId,
                    'chat_model_id' => $chat->id, 'embedding_model_id' => $embedding->id,
                    'temperature' => 0.3, 'max_output_tokens' => 1000,
                    'confidence_threshold' => 0, 'auto_reply_enabled' => false,
                    'fallback_to_human' => true,
                ]);
            }
        }
        $settings->update(['auto_reply_enabled' => $data['enabled']]);
        DB::table('whatsapp_conversations')
            ->where('business_id', $business->id)
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->where('status', 'open')
            ->whereNull('human_takeover_at')
            ->update($data['enabled']
                ? ['ai_enabled' => true, 'handling_mode' => 'ai', 'updated_at' => now()]
                : ['ai_enabled' => false, 'handling_mode' => 'human', 'updated_at' => now()]);

        return $this->getBusinessesAiAutoReplyReadiness($request);
    }

    private function scope(Request $request, ?string $requestedBranch = null): array
    {
        $business = $request->attributes->get('business');
        $branchPublicId = $requestedBranch ?? $request->input('branch_id');
        $branchId = null;
        if (filled($branchPublicId)) {
            $branchId = DB::table('branches')->where('business_id', $business->id)
                ->where('public_id', $branchPublicId)->value('id');
            abort_unless($branchId, 422, 'Selected branch is unavailable.');
        }

        return [$business, $branchId, $branchPublicId];
    }
}
