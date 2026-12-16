<?php

namespace App\Actions\Tenant;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CreateBranchAction
{
    public function execute(int $businessId, int $actorId, array $data): int
    {
        return DB::transaction(function () use ($businessId, $actorId, $data) {
            // Monthly Bundle: branches are counted for the whole account.
            app(\App\Services\Billing\AccountLimits::class)->assertCanAdd($businessId, 'branches', 1, 'name');
            $codes = DB::table('branches')->where('business_id', $businessId)->where('code', 'like', 'DN%')->lockForUpdate()->pluck('code');
            $next = $codes->map(fn ($code) => preg_match('/^DN(\d+)$/', (string) $code, $m) ? (int) $m[1] : 0)->max() + 1;

            return DB::table('branches')->insertGetId(['public_id' => (string) Str::ulid(), 'business_id' => $businessId, 'code' => 'DN'.str_pad((string) $next, 3, '0', STR_PAD_LEFT), 'name' => $data['name'], 'email' => $data['email'] ?? null, 'phone_country_code' => '+91', 'phone' => $data['phone'] ?? null, 'description' => $data['description'] ?? null, 'timezone' => 'Asia/Kolkata', 'is_head_office' => false, 'status' => 'active', 'created_by' => $actorId, 'created_at' => now(), 'updated_at' => now()]);
        });
    }

    public function update(int $businessId, int $branchId, array $data): void
    {
        $updated = DB::table('branches')->where('business_id', $businessId)->where('id', $branchId)->whereNull('deleted_at')->update(['name' => $data['name'], 'email' => $data['email'] ?? null, 'phone' => $data['phone'] ?? null, 'description' => $data['description'] ?? null, 'updated_at' => now()]);
        abort_unless($updated, 404);
    }
}
