<?php

namespace App\Http\Controllers\Web\BusinessAdmin;

use App\Http\Controllers\Controller;
use App\Services\AI\BrandKitService;
use App\Services\WebParity\BusinessRecordsService;
use App\Services\WebParity\WorkspaceReportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AiContentController extends Controller
{
    // 114: Content Projects
    public function projects()
    {
        return app(WorkspaceReportService::class)->show('projects');
    }

    // 115: Create Content Project
    public function createProject()
    {
        return view('admin.ai-content.create-content-project');
    }

    // 116: Prompt Studio
    public function promptStudio()
    {
        return view('admin.ai-content.prompt-studio');
    }

    // 117: Generated Assets
    public function assets()
    {
        return view('admin.ai-content.generated-assets', $this->apiContext());
    }

    // 118: Asset Preview & Download
    public function previewAsset($id)
    {
        // SECURITY FIX: only an asset of the active business can be opened (it used to open any business's asset by number).
        $businessId = (int) session('active_business_id');
        abort_unless($businessId, 403, 'Select a business first.');
        $asset = DB::table('generated_assets')->where('id', $id)->where('business_id', $businessId)->first();
        abort_unless($asset, 404);

        return view('admin.ai-content.asset-preview-download', compact('asset'));
    }

    // 119: Brand Kits
    public function brandKits()
    {
        return app(BusinessRecordsService::class)->brandKits($this->businessId());
    }

    // 120: Create / Edit Brand Kit
    public function createBrandKit(BrandKitService $kits, ?string $kit = null)
    {
        $businessId = $this->businessId();
        $saved = $kit === null ? null : $kits->find($businessId, $kit);
        $isDefault = $saved ? (string) $saved->is_default === '1' : ! DB::table('brand_kits')->where('business_id', $businessId)->where('is_default', '1')->exists();

        return view('admin.ai-content.create-edit-brand-kit', ['kit' => $saved, 'rulesText' => $kits->rulesText($saved), 'isDefault' => $isDefault]);
    }

    public function storeBrandKit(Request $request, BrandKitService $kits)
    {
        $kits->save($request, $this->businessId(), null);

        return redirect()->route('admin.ai-content.brand-kits')->with('success', 'Brand kit saved.');
    }

    public function updateBrandKit(Request $request, BrandKitService $kits, string $kit)
    {
        $businessId = $this->businessId();
        $kits->save($request, $businessId, $kits->find($businessId, $kit));

        return redirect()->route('admin.ai-content.brand-kits')->with('success', 'Brand kit saved.');
    }

    private function businessId(): int
    {
        $businessId = (int) session('active_business_id');
        abort_unless($businessId, 403, 'Select a business first.');

        return $businessId;
    }

    // 121: Image Generation
    public function imageGen()
    {
        return view('admin.ai-content.image-generation', $this->apiContext());
    }

    // 122: Video Generation
    public function videoGen()
    {
        return view('admin.ai-content.video-generation', $this->apiContext());
    }

    public function motionStudio()
    {
        return view('admin.ai-content.motion-studio', $this->apiContext());
    }

    public function productCatalog()
    {
        return redirect()->route('admin.ai-content.catalog');
    }

    public function brandAmbassadors()
    {
        return view('admin.ai-content.brand-ambassadors', $this->apiContext());
    }

    private function apiContext(): array
    {
        $business = DB::table('businesses')->where('id', session('active_business_id'))->whereNull('deleted_at')->first(['id', 'public_id', 'name']);
        abort_unless($business, 404, 'Select a business first.');
        $branch = session('active_branch_id')
            ? DB::table('branches')->where('business_id', $business->id)->where('id', session('active_branch_id'))->whereNull('deleted_at')->first(['public_id', 'name'])
            : null;

        return ['apiBusiness' => $business, 'apiBranch' => $branch];
    }

    // 123: Generation Job Status
    public function jobStatus()
    {
        return view('admin.ai-content.generation-job-status');
    }
}
