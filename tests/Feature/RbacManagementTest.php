<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Auth\RbacService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class RbacManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_crud_permission_catalog_is_available_by_module(): void
    {
        $owner = $this->user('Owner');
        $response = $this->withToken($owner->createToken('test')->plainTextToken)
            ->getJson('/api/v1/permissions')
            ->assertOk();

        $codes = collect($response->json('data'))
            ->flatMap(fn ($group) => collect($group['permissions'])->pluck('code'));
        foreach (['business', 'branches', 'leads', 'employees', 'ai_training', 'images', 'videos', 'meta', 'whatsapp'] as $module) {
            foreach (['view', 'create', 'update', 'delete'] as $action) {
                $this->assertTrue($codes->contains($module.'.'.$action));
            }
        }
    }

    public function test_common_system_roles_are_fixed(): void
    {
        $owner = $this->user('Owner');
        $business = $this->business($owner);
        $role = DB::table('roles')->where('code', 'branch_manager')->first();
        $selected = DB::table('permissions')
            ->whereIn('code', ['leads.view', 'images.view'])
            ->pluck('id')
            ->all();

        $this->withToken($owner->createToken('test')->plainTextToken)
            ->putJson("/api/v1/businesses/{$business->public_id}/roles/{$role->id}", [
                'permission_ids' => $selected,
            ])
            ->assertStatus(422);

        $service = app(RbacService::class);
        $permissions = $service->effectivePermissions(
            $owner->id,
            $business->id,
            $role->id
        );
        $this->assertEqualsCanonicalizing(
            DB::table('permission_role')->join('permissions', 'permissions.id', '=', 'permission_role.permission_id')->where('permission_role.role_id', $role->id)->pluck('permissions.code')->all(),
            $permissions
        );
        $this->assertDatabaseMissing('business_role_permission_overrides', ['business_id' => $business->id, 'role_id' => $role->id]);
    }

    public function test_predefined_employee_roles_have_safe_working_defaults(): void
    {
        $expected = [
            'sales_manager' => [
                'dashboard.view', 'analytics.view', 'reports.view',
                'leads.view', 'customers.view', 'employees.view', 'whatsapp.view',
            ],
            'sales_employee' => [
                'dashboard.view', 'leads.view', 'customers.view', 'whatsapp.view',
            ],
            'support_employee' => [
                'dashboard.view', 'leads.view', 'customers.view', 'whatsapp.view',
            ],
            'marketing_employee' => [
                'dashboard.view', 'analytics.view', 'reports.view', 'leads.view',
                'customers.view', 'meta.view', 'images.view', 'videos.view', 'content.view',
            ],
            'viewer' => [
                'dashboard.view', 'analytics.view', 'reports.view',
                'leads.view', 'customers.view',
            ],
        ];

        foreach ($expected as $roleCode => $expectedPermissions) {
            $roleId = DB::table('roles')->where('code', $roleCode)->value('id');
            $actual = DB::table('permission_role')
                ->join('permissions', 'permissions.id', '=', 'permission_role.permission_id')
                ->where('permission_role.role_id', $roleId)
                ->pluck('permissions.code');

            foreach ($expectedPermissions as $permission) {
                $this->assertTrue(
                    $actual->contains($permission),
                    "{$roleCode} is missing {$permission}"
                );
            }
        }

        $salesEmployeeRole = DB::table('roles')->where('code', 'sales_employee')->value('id');
        $salesEmployeePermissions = DB::table('permission_role')
            ->join('permissions', 'permissions.id', '=', 'permission_role.permission_id')
            ->where('permission_role.role_id', $salesEmployeeRole)
            ->pluck('permissions.code');
        $this->assertFalse($salesEmployeePermissions->contains('billing.manage'));
        $this->assertFalse($salesEmployeePermissions->contains('roles.manage'));
        $this->assertFalse($salesEmployeePermissions->contains('employees.manage'));
    }

    public function test_owner_can_create_business_and_branch_scoped_custom_roles(): void
    {
        $owner = $this->user('Owner');
        $business = $this->business($owner);
        $branchId = DB::table('branches')->insertGetId([
            'public_id' => (string) Str::ulid(), 'business_id' => $business->id,
            'name' => 'Pune', 'code' => 'DN001', 'timezone' => 'Asia/Kolkata', 'status' => 'active',
            'created_by' => $owner->id, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $branch = DB::table('branches')->find($branchId);
        $permissionIds = DB::table('permissions')->whereIn('code', ['leads.view', 'leads.update'])->pluck('id')->all();
        $token = $owner->createToken('test')->plainTextToken;

        $businessRole = $this->withToken($token)->postJson("/api/v1/businesses/{$business->public_id}/roles", [
            'name' => 'Sales Reviewer', 'scope_type' => 'business', 'permission_ids' => $permissionIds,
        ])->assertCreated()->json('data');
        $this->assertNull($businessRole['branch_id']);

        $branchRole = $this->withToken($token)->postJson("/api/v1/businesses/{$business->public_id}/roles", [
            'name' => 'Pune Sales', 'scope_type' => 'branch', 'branch_id' => $branch->public_id,
            'permission_ids' => $permissionIds,
        ])->assertCreated()->assertJsonPath('data.branch_public_id', $branch->public_id)->json('data');

        $this->assertDatabaseHas('roles', [
            'id' => $branchRole['id'], 'business_id' => $business->id,
            'branch_id' => $branchId, 'scope_type' => 'branch', 'is_system' => false,
        ]);
    }

    public function test_employee_mobile_navigation_is_database_and_permission_driven(): void
    {
        $owner = $this->user('Owner');
        $employee = $this->user('Employee');
        $business = $this->business($owner);
        $roleId = DB::table('roles')->where('code', 'sales_employee')->value('id');
        DB::table('business_user')->insert([
            'business_id' => $business->id,
            'user_id' => $employee->id,
            'role_id' => $roleId,
            'employment_status' => 'active',
            'joined_at' => now(),
            'is_primary' => true,
            'created_by' => $owner->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $token = $employee->createToken('employee-navigation')->plainTextToken;

        $response = $this->withToken($token)
            ->withHeader('X-Business-Id', $business->public_id)
            ->getJson('/api/v1/me/navigation')
            ->assertOk()
            ->assertJsonPath('data.employee_scope', true)
            ->assertJsonPath('data.role', 'sales_employee');
        $items = collect($response->json('data.items'));
        $codes = $items->pluck('code');
        $this->assertTrue($codes->contains('bottom_home'));
        $this->assertTrue($codes->contains('bottom_leads'));
        $this->assertTrue($codes->contains('bottom_inbox'));
        $this->assertTrue($codes->contains('more_updates'));
        $this->assertFalse($codes->contains('bottom_ai'));
        $this->assertFalse($codes->contains('more_wallet'));
        $this->assertSame('My Leads', $items->firstWhere('code', 'bottom_leads')['title']);

        DB::table('permission_role')->insertOrIgnore([
            'role_id' => $roleId,
            'permission_id' => DB::table('permissions')->where('code', 'images.view')->value('id'),
        ]);
        $this->withToken($token)
            ->withHeader('X-Business-Id', $business->public_id)
            ->getJson('/api/v1/me/navigation')
            ->assertOk()
            ->assertJsonFragment(['code' => 'bottom_ai']);

        DB::table('mobile_navigation_items')->where('code', 'more_updates')->update(['is_active' => false]);
        $this->withToken($token)
            ->withHeader('X-Business-Id', $business->public_id)
            ->getJson('/api/v1/me/navigation')
            ->assertOk()
            ->assertJsonMissing(['code' => 'more_updates']);
    }

    public function test_employee_dashboard_is_scoped_and_honors_database_permission_changes(): void
    {
        $owner = $this->user('Owner');
        $employee = $this->user('Employee');
        $business = $this->business($owner);
        $roleId = DB::table('roles')->where('code', 'sales_employee')->value('id');
        $membershipId = DB::table('business_user')->insertGetId([
            'business_id' => $business->id,
            'user_id' => $employee->id,
            'role_id' => $roleId,
            'employment_status' => 'active',
            'joined_at' => now(),
            'is_primary' => true,
            'created_by' => $owner->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $branchId = DB::table('branches')->insertGetId([
            'public_id' => (string) Str::ulid(),
            'business_id' => $business->id,
            'name' => 'Restricted Branch',
            'code' => 'RB001',
            'timezone' => 'Asia/Kolkata',
            'status' => 'active',
            'created_by' => $owner->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $branch = DB::table('branches')->find($branchId);
        $token = $employee->createToken('employee-dashboard')->plainTextToken;

        $this->withToken($token)
            ->withHeader('X-Business-Id', $business->public_id)
            ->getJson('/api/v1/employee/dashboard')
            ->assertOk()
            ->assertJsonPath('data.scope.employee_scope', true)
            ->assertJsonPath('data.top_employees', []);

        $this->withToken($token)->withHeaders([
            'X-Business-Id' => $business->public_id,
            'X-Branch-Id' => $branch->public_id,
        ])->getJson('/api/v1/employee/dashboard')
            ->assertForbidden()
            ->assertJsonPath('error.code', 'BRANCH_ACCESS_DENIED');

        DB::table('branch_user')->insert([
            'branch_id' => $branchId,
            'user_id' => $employee->id,
            'business_user_id' => $membershipId,
            'is_primary' => true,
            'assigned_at' => now(),
            'created_by' => $owner->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('permission_role')->where([
            'role_id' => $roleId,
            'permission_id' => DB::table('permissions')->where('code', 'dashboard.view')->value('id'),
        ])->delete();

        $this->withToken($token)
            ->withHeader('X-Business-Id', $business->public_id)
            ->getJson('/api/v1/employee/dashboard')
            ->assertForbidden()
            ->assertJsonPath('error.code', 'ROLE_PERMISSION_DENIED');
    }

    private function user(string $name): User
    {
        return User::create([
            'public_id' => (string) Str::ulid(),
            'name' => $name,
            'email' => Str::lower(Str::random(10)).'@example.test',
            'mobile_country_code' => '+91',
            'timezone' => 'Asia/Kolkata',
            'platform_role' => 'user',
            'status' => 'active',
        ]);
    }

    private function business(User $owner): object
    {
        $id = DB::table('businesses')->insertGetId([
            'public_id' => (string) Str::ulid(),
            'owner_user_id' => $owner->id,
            'category_id' => DB::table('business_categories')->value('id'),
            'name' => 'RBAC '.Str::random(6),
            'slug' => 'rbac-'.Str::lower(Str::random(8)),
            'default_language_id' => DB::table('languages')->value('id'),
            'timezone' => 'Asia/Kolkata',
            'currency_code' => 'INR',
            'date_format' => 'd-m-Y',
            'status' => 'active',
            'created_by' => $owner->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $roleId = DB::table('roles')->where('code', 'business_owner')->value('id');
        DB::table('business_user')->insert([
            'business_id' => $id,
            'user_id' => $owner->id,
            'role_id' => $roleId,
            'employment_status' => 'active',
            'joined_at' => now(),
            'is_primary' => true,
            'created_by' => $owner->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        return DB::table('businesses')->where('id', $id)->first();
    }
}
