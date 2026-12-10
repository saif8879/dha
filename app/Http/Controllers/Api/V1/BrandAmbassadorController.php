<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Commerce\PurchaseBrandAmbassadorAction;
use App\Http\Controllers\Controller;
use App\Services\Commerce\BrandAmbassadorMarketplaceService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class BrandAmbassadorController extends Controller
{
    public function __construct(
        private readonly BrandAmbassadorMarketplaceService $marketplace,
        private readonly PurchaseBrandAmbassadorAction $purchaseAction,
    ) {}

    public function index(Request $request): Response
    {
        $business = $request->attributes->get('business');
        $inventory = $this->marketplace->forBusiness($business->id);

        return ApiResponse::success($inventory['all'], 'Brand ambassadors loaded');
    }

    public function store(Request $request): Response
    {
        abort_unless(in_array($request->user()?->platform_role, ['super_admin', 'platform_admin'], true), 403);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'], 'tagline' => ['nullable', 'string', 'max:180'],
            'description' => ['nullable', 'string', 'max:2000'], 'appearance_prompt' => ['required', 'string', 'max:4000'],
            'image_url' => ['required', 'url', 'max:2048'], 'video_url' => ['nullable', 'url', 'max:2048'],
            'video_mime_type' => ['nullable', 'string', 'max:100'], 'video_size_bytes' => ['nullable', 'integer', 'min:0'],
            'monthly_credits' => ['required', 'integer', 'min:1'], 'is_exclusive' => ['nullable', 'boolean'],
        ]);
        $data['is_exclusive'] = (bool) ($data['is_exclusive'] ?? false);
        $id = DB::table('brand_ambassadors')->insertGetId($data + ['public_id' => (string) Str::ulid(), 'status' => 'available', 'created_at' => now(), 'updated_at' => now()]);
        $this->marketplace->forget();

        return ApiResponse::success(DB::table('brand_ambassadors')->find($id), 'Brand ambassador published', 201);
    }

    public function update(Request $request, string $ambassador): Response
    {
        abort_unless(in_array($request->user()?->platform_role, ['super_admin', 'platform_admin'], true), 403);
        $data = $request->validate(['is_exclusive' => ['required', 'boolean']]);
        $row = DB::transaction(function () use ($ambassador, $data) {
            $item = DB::table('brand_ambassadors')->where('public_id', $ambassador)->lockForUpdate()->first();
            abort_unless($item, 404);
            $subscriptions = DB::table('brand_ambassador_subscriptions')->where('brand_ambassador_id', $item->id)->where('status', 'active')->where('current_period_end', '>', now())->get(['business_id']);
            if ($data['is_exclusive']) {
                abort_if($subscriptions->count() > 1, 409, 'An ambassador used by multiple businesses cannot be made exclusive.');
                $ownerId = $subscriptions->first()?->business_id;
                DB::table('brand_ambassadors')->where('id', $item->id)->update(['is_exclusive' => true, 'status' => $ownerId ? 'sold' : 'available', 'purchased_by_business_id' => $ownerId, 'purchased_at' => $ownerId ? ($item->purchased_at ?: now()) : null, 'updated_at' => now()]);
            } else {
                DB::table('brand_ambassadors')->where('id', $item->id)->update(['is_exclusive' => false, 'status' => 'available', 'purchased_by_business_id' => null, 'purchased_at' => null, 'updated_at' => now()]);
            }

            return DB::table('brand_ambassadors')->where('id', $item->id)->first();
        });
        $this->marketplace->forget();

        return ApiResponse::success($row, 'Ambassador availability updated');
    }

    public function purchase(Request $request, string $business, string $ambassador): Response
    {
        $tenant = $request->attributes->get('business');
        $result = $this->purchaseAction->execute($tenant->id, $request->user()->id, $ambassador, $request->header('Idempotency-Key'));

        return ApiResponse::success($result, $result['already_owned'] ? 'Brand ambassador already owned' : 'Brand ambassador purchased');
    }
}
