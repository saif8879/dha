<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Branch\StoreBranchRequest;
use App\Services\Api\ApiEndpointService;
use App\Support\ApiResponse;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class BranchController extends Controller
{
    public function getBusinessesBranches(Request $request): Response
    {
        return ApiResponse::success(
            $this->branchQuery($request)->orderByDesc('branches.is_head_office')->orderBy('branches.name')->get(),
            'Branches loaded'
        );
    }

    public function createBusinessesBranches(StoreBranchRequest $request): Response
    {
        $this->denyBranchManagerStructureChanges($request);
        $business = $request->attributes->get('business');
        $data = $request->validated();

        $publicId = (string) Str::ulid();
        $row = DB::transaction(function () use ($request, $business, $data, $publicId) {
            DB::table('businesses')->where('id', $business->id)->lockForUpdate()->first();
            app(\App\Services\Billing\AccountLimits::class)->assertCanAdd((int) $business->id, 'branches', 1, 'name');
            $next = DB::table('branches')
                ->where('business_id', $business->id)
                ->where('code', 'like', 'DN%')
                ->pluck('code')
                ->map(fn ($code) => preg_match('/^DN(\d+)$/', (string) $code, $match) ? (int) $match[1] : 0)
                ->max() + 1;
            $code = 'DN'.str_pad((string) $next, 3, '0', STR_PAD_LEFT);

            $branchId = DB::table('branches')->insertGetId([
                'public_id' => $publicId,
                'business_id' => $business->id,
                'name' => $data['name'],
                'code' => $code,
                'email' => $data['email'] ?? null,
                'phone_country_code' => ! empty($data['phone']) ? '+91' : null,
                'phone' => $data['phone'] ?? null,
                'description' => $data['description'] ?? null,
                'timezone' => $business->timezone ?: 'Asia/Kolkata',
                'is_head_office' => (bool) ($data['is_head_office'] ?? false),
                'status' => 'active',
                'created_by' => $request->user()->id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            app(\App\Services\Tenancy\PrimaryAddressWriter::class)->save('branch', $branchId, $data['address'] ?? null);
            return DB::table('branches')->where('public_id', $publicId)->first();
        });

        return ApiResponse::success(
            $this->branchQuery($request)->where('branches.public_id', $row->public_id)->first(),
            'Branch created',
            201
        );
    }
    public function getBusinessesBranches2(Request $request): Response
    {
        return ApiResponse::success($this->branch($request), 'Branch details loaded');
    }

    public function updateBusinessesBranches(Request $request): Response
    {
        $this->denyBranchManagerStructureChanges($request);
        $branch = $this->branch($request);
        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:190'],
            'email' => ['nullable', 'email:rfc', 'max:190'],
            'phone' => ['nullable', 'regex:/^[0-9]{8,15}$/', 'max:20'],
            'description' => ['nullable', 'string', 'max:2000'],
            'is_head_office' => ['sometimes', 'boolean'],
            'status' => ['sometimes', 'in:active,inactive'],
        ]);
        if (array_key_exists('phone', $data)) {
            $data['phone_country_code'] = ! empty($data['phone']) ? '+91' : null;
        }
        $data['updated_at'] = now();
        DB::table('branches')->where('id', $branch->id)->update($data);

        return ApiResponse::success($this->branch($request), 'Branch updated');
    }
    public function deleteBusinessesBranches(Request $request): Response
    {
        $this->denyBranchManagerStructureChanges($request);
        $branch = $this->branch($request);
        DB::table('branches')->where('id', $branch->id)->update([
            'deleted_at' => now(),
            'status' => 'inactive',
            'updated_at' => now(),
        ]);

        return ApiResponse::success(['deleted' => true], 'Branch deleted');
    }

    public function updateBusinessesBranchesWorkingHours(Request $request): Response
    {
        $this->denyBranchManagerStructureChanges($request);
        return app(ApiEndpointService::class)->execute($request, 41);
    }

    private function denyBranchManagerStructureChanges(Request $request): void
    {
        $membership = $request->attributes->get('business_membership');
        abort_if(
            $membership?->role_code === 'branch_manager',
            403,
            'Branch Managers cannot add or modify branches.'
        );
    }

    private function branchQuery(Request $request): Builder
    {
        $business = $request->attributes->get('business');
        $membership = $request->attributes->get('business_membership');
        $isBusinessAdmin = $request->user()?->platform_role === 'super_admin'
            || (
                $membership
                && $membership->is_system
                && in_array($membership->role_code, [
                    'business_owner',
                    'business_admin',
                    'owner',
                    'admin',
                ], true)
            );

        $query = DB::table('branches')
            ->where('branches.business_id', $business->id)
            ->whereNull('branches.deleted_at')
            ->select('branches.*')
            ->selectSub(
                DB::table('branch_user')
                    ->selectRaw('count(*)')
                    ->whereColumn('branch_user.branch_id', 'branches.id'),
                'employee_count'
            )
            ->selectSub(
                DB::table('leads')
                    ->selectRaw('count(*)')
                    ->whereColumn('leads.branch_id', 'branches.id')
                    ->whereNull('leads.deleted_at'),
                'lead_count'
            );

        if ($membership && ! $isBusinessAdmin) {
            $query->whereExists(function ($assigned) use ($membership): void {
                $assigned->selectRaw('1')
                    ->from('branch_user')
                    ->whereColumn('branch_user.branch_id', 'branches.id')
                    ->where('branch_user.business_user_id', $membership->business_user_id);
            });
        }

        return $query;
    }

    private function branch(Request $request): object
    {
        $publicId = (string) $request->route('branch');
        $branch = $this->branchQuery($request)
            ->where('branches.public_id', $publicId)
            ->first();
        abort_unless($branch, 404, 'Branch not found');

        return $branch;
    }
}

