<?php

namespace App\Http\Controllers\Web\BusinessAdmin;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Business;
use App\Services\AI\BrandKitService;
use App\Services\AI\MediaTrainingGateService;
use App\Services\AI\TrainingTestService;
use App\Services\WebParity\BusinessRecordsService;
use App\Services\WebParity\WorkspaceReportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AiContentController extends Controller
{
    /** Starting texts for Prompt Studio. */
    private const PERSONAS = [
        'WhatsApp Sales Assistant' => 'Help the customer choose a product or service. Ask one short question at a time about need, budget and timing. Share prices only when they are in the approved knowledge. End with a clear next step.',
        'Customer Support Agent' => 'Solve the customer\'s problem politely. First confirm what went wrong, then give the steps from the approved knowledge. Offer a person from the team when the answer is not known.',
        'Lead Qualifier' => 'Find out what the customer needs, their location, budget and when they want to buy. Ask one question at a time. Thank them and say that the team will contact them.',
    ];

    // 114: Content Projects
    public function projects()
    {
        return app(WorkspaceReportService::class)->show('projects');
    }

    // 115: Create Content Project. A project is created by making an image, so old links open that page.
    public function createProject()
    {
        return redirect()->route('admin.ai-content.image-generation');
    }

    // 116: Prompt Studio
    public function promptStudio()
    {
        return view('admin.ai-content.prompt-studio', $this->apiContext() + ['personas' => self::PERSONAS]);
    }

    public function testPrompt(Request $request, TrainingTestService $assistant)
    {
        $data = $request->validate([
            'instructions' => ['required', 'string', 'min:10', 'max:4000'],
            'message' => ['required', 'string', 'max:2000'],
        ], [
            'instructions.required' => 'Please write the instructions for the AI.', 'instructions.min' => 'Please write at least 10 characters of instructions.',
            'message.required' => 'Please type a customer message to test.',
        ]);
        $business = Business::whereKey($this->businessId())->whereNull('deleted_at')->firstOrFail();
        $branch = session('active_branch_id') ? Branch::where('business_id', $business->id)->whereKey(session('active_branch_id'))->first() : null;

        return response()->json($assistant->askWithInstructions($business, $branch, $request->user(), $data['instructions'], $data['message']));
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
        abort_unless(DB::table('generated_assets')->where('id', $id)->where('business_id', $businessId)->exists(), 404);

        // The Library shows the real file with its preview and download buttons.
        return redirect()->route('admin.ai-content.generated-assets');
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
        return view('admin.ai-content.image-generation', $this->studioContext());
    }

    // 122: Video Generation
    public function videoGen()
    {
        return view('admin.ai-content.video-generation', $this->studioContext());
    }

    public function motionStudio()
    {
        return view('admin.ai-content.motion-studio', $this->studioContext());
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
            ? DB::table('branches')->where('business_id', $business->id)->where('id', session('active_branch_id'))->whereNull('deleted_at')->first(['id', 'public_id', 'name'])
            : null;

        return ['apiBusiness' => $business, 'apiBranch' => $branch];
    }

    /** The image and video pages also show the training progress that decides whether they may generate. */
    private function studioContext(): array
    {
        $context = $this->apiContext();

        return $context + ['trainingGate' => app(MediaTrainingGateService::class)->status($context['apiBusiness']->id, $context['apiBranch']?->id)];
    }

    // 123: Generation Job Status. Content Studio shows the real status of every job.
    public function jobStatus()
    {
        return redirect()->route('admin.ai-content.content-projects');
    }
}
