<?php

namespace App\Http\Controllers\Web\BusinessAdmin;

use App\Actions\Commerce\PurchaseBrandAmbassadorAction;
use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Services\Commerce\BrandAmbassadorMarketplaceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BrandAmbassadorMarketplaceController extends Controller
{
    public function __construct(
        private readonly BrandAmbassadorMarketplaceService $marketplace,
        private readonly PurchaseBrandAmbassadorAction $purchase,
    ) {}

    public function index(Request $request): View
    {
        $business = $this->business();
        $inventory = $this->marketplace->forBusiness($business->id);
        $tab = $request->string('tab')->toString() === 'owned' ? 'owned' : 'available';

        return view('admin.ai-content.brand-ambassadors', compact('business', 'inventory', 'tab'));
    }

    public function show(string $ambassador): View
    {
        $business = $this->business();
        $item = $this->marketplace->detail($business->id, $ambassador);

        return view('admin.ai-content.brand-ambassador-detail', compact('business', 'item'));
    }

    public function purchase(Request $request, string $ambassador): RedirectResponse
    {
        $data = $request->validate(['confirm' => ['accepted'], 'confirm_name' => ['required', 'string', 'max:120']]);
        $business = $this->business();
        $item = $this->marketplace->detail($business->id, $ambassador);
        abort_unless(hash_equals($item['name'], $data['confirm_name']), 422, 'Type the ambassador name exactly to confirm purchase.');
        $result = $this->purchase->execute($business->id, $request->user()->id, $ambassador, $request->header('Idempotency-Key'));

        return redirect()->route('admin.ai-content.brand-ambassadors', ['tab' => 'owned'])
            ->with('success', $result['already_owned'] ? 'This ambassador is already in your Owned collection.' : 'Brand ambassador purchased successfully.');
    }

    private function business(): Business
    {
        return Business::whereKey(session('active_business_id'))->whereNull('deleted_at')->firstOrFail();
    }
}
