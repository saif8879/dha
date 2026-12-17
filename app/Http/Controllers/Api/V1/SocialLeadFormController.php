<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\Meta\MetaLeadAdsService;
use App\Services\Meta\MetaLeadIngestionService;
use App\Services\Social\SocialApiException;
use App\Services\Social\SocialAudit;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** Facebook and Instagram Lead Ads forms of the business's connected Meta account, and the leads received from them. */
class SocialLeadFormController extends Controller
{
    public const TARGETS = ['name', 'email', 'mobile', 'requirement', 'company', 'city'];

    public function index(Request $r)
    {
        $bid = SocialController::authorizeSocial($r, 'social.view');
        $forms = DB::table('ad_lead_forms')->where('business_id', $bid)->orderByDesc('id')->limit(200)->get()->map(fn ($f) => [
            'form_id' => $f->provider_form_id, 'name' => $f->name, 'status' => $f->status, 'field_mapping' => json_decode((string) $f->field_mapping, true) ?: (object) [],
            'pipeline_id' => $f->pipeline_id ? DB::table('lead_pipelines')->where('id', $f->pipeline_id)->value('public_id') : null, 'last_lead_at' => $f->last_synced_at,
            'leads' => DB::table('ad_lead_events')->where('business_id', $bid)->where('provider_form_id', $f->provider_form_id)->where('processing_status', 'processed')->count(),
        ]);
        $events = DB::table('ad_lead_events')->where('business_id', $bid)->orderByDesc('id')->limit(30)->get()->map(fn ($e) => [
            'id' => $e->id, 'form_id' => $e->provider_form_id, 'status' => $e->processing_status, 'error' => $e->error_message, 'received_at' => $e->received_at,
            'platform' => json_decode((string) $e->payload, true)['platform'] ?? null,
            'lead_id' => $e->lead_id ? DB::table('leads')->where('id', $e->lead_id)->value('public_id') : null,
        ]);

        return ApiResponse::success([
            'meta_connected' => DB::table('social_accounts')->where('business_id', $bid)->where('provider', 'meta')->where('status', 'connected')->exists(),
            'webhook_ready' => (string) config('services.meta.app_secret') !== '' && (string) config('services.meta.webhook_verify_token') !== '',
            'form_discovery' => (bool) config('services.meta.lead_ads_enabled'),
            'webhook_url' => url('/api/v1/webhooks/meta/lead-ads'),
            'forms' => $forms, 'events' => $events,
            'pipelines' => DB::table('lead_pipelines')->where('business_id', $bid)->where('status', 'active')->orderBy('name')->get(['public_id as id', 'name']),
            'summary' => [
                'instagram_leads' => DB::table('leads')->join('lead_sources', 'lead_sources.id', '=', 'leads.source_id')->where('leads.business_id', $bid)->where('lead_sources.code', 'instagram_lead_ads')->count(),
                'facebook_leads' => DB::table('leads')->join('lead_sources', 'lead_sources.id', '=', 'leads.source_id')->where('leads.business_id', $bid)->where('lead_sources.code', 'facebook_lead_ads')->count(),
                'failed' => DB::table('ad_lead_events')->where('business_id', $bid)->where('processing_status', 'failed')->count(),
            ],
        ]);
    }

    /** Live list of the Pages' lead forms (needs Meta's approval of pages_manage_ads). */
    public function discover(Request $r, MetaLeadAdsService $leadAds)
    {
        $bid = SocialController::authorizeSocial($r, 'social.manage');
        abort_unless(config('services.meta.lead_ads_enabled'), 422, 'Lead form discovery is switched off until Meta approves the Page permissions. Forms are added automatically when their first lead arrives.');

        return ApiResponse::success(array_map(fn (array $form) => Arr::except($form, ['social_account_id']), $leadAds->forms($bid)));
    }

    public function save(Request $r)
    {
        $bid = SocialController::authorizeSocial($r, 'social.manage');
        $data = $r->validate(['form_id' => 'required|string|regex:/^\d{5,30}$/', 'name' => 'nullable|string|max:190', 'status' => 'nullable|in:active,paused',
            'pipeline_id' => 'nullable|string|max:40', 'field_mapping' => 'nullable|array|max:30', 'field_mapping.*' => ['nullable', Rule::in(self::TARGETS)],
            'social_account_id' => 'nullable|integer']);
        $owner = DB::table('ad_lead_forms')->where('provider_form_id', $data['form_id'])->first();
        abort_if($owner && (int) $owner->business_id !== $bid, 409, 'This lead form is connected to another business.');
        $account = DB::table('social_accounts')->where('business_id', $bid)->where('provider', 'meta')->when($data['social_account_id'] ?? null, fn ($q, $id) => $q->where('id', $id))->orderByDesc('id')->first();
        abort_unless($account || $owner, 422, 'Connect your Meta account first.');
        $pipelineId = isset($data['pipeline_id']) ? DB::table('lead_pipelines')->where('business_id', $bid)->where('public_id', $data['pipeline_id'])->value('id') : null;
        $values = ['name' => $data['name'] ?? $owner->name ?? 'Lead form '.$data['form_id'], 'status' => $data['status'] ?? $owner->status ?? 'active', 'pipeline_id' => $pipelineId,
            'field_mapping' => json_encode(array_filter($data['field_mapping'] ?? [])), 'updated_at' => now()];
        if ($owner) {
            DB::table('ad_lead_forms')->where('id', $owner->id)->update($values);
        } else {
            DB::table('ad_lead_forms')->insert($values + ['business_id' => $bid, 'social_account_id' => $account->id, 'provider_form_id' => $data['form_id'], 'created_at' => now()]);
        }
        SocialAudit::record($bid, $r->user()->id, 'instagram', 'lead_form.saved', null, null, ['form_id' => $data['form_id']]);

        return $this->index($r);
    }

    public function subscribe(Request $r, MetaLeadAdsService $leadAds)
    {
        $bid = SocialController::authorizeSocial($r, 'social.manage');
        abort_unless(config('services.meta.lead_ads_enabled'), 422, 'Page subscription is switched off until Meta approves pages_manage_metadata.');
        $pageId = (string) $r->validate(['page_id' => 'required|string|regex:/^\d{5,30}$/'])['page_id'];
        try {
            $leadAds->subscribePage($bid, $pageId);
        } catch (SocialApiException $e) {
            return ApiResponse::error($e->getMessage(), $e->errorCode, 502);
        }

        return ApiResponse::success(['subscribed' => true]);
    }

    /** Reads failed or waiting leads from Meta again. */
    public function retry(Request $r, MetaLeadIngestionService $ingestion)
    {
        $bid = SocialController::authorizeSocial($r, 'social.manage');
        $formIds = DB::table('ad_lead_forms')->where('business_id', $bid)->pluck('provider_form_id');
        $results = DB::table('ad_lead_events')->where('provider', 'meta')->whereIn('processing_status', ['failed', 'pending_mapping'])
            ->where(fn ($q) => $q->where('business_id', $bid)->orWhere(fn ($w) => $w->whereNull('business_id')->whereIn('provider_form_id', $formIds)))
            ->orderBy('id')->limit(50)->pluck('id')->map(fn ($id) => $ingestion->process((int) $id))->countBy();

        return ApiResponse::success($results);
    }
}
