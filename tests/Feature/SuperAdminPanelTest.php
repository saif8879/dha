<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class SuperAdminPanelTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_admin_login_is_separate_and_protected(): void
    {
        $this->get('/admin/ganpatibappa.morya2027')->assertOk()->assertSee('Secure platform administration');
        $this->get('/admin/dashboard')->assertRedirect('/admin/ganpatibappa.morya2027');

        $regular = $this->user('user');
        $this->actingAs($regular)->get('/admin/dashboard')->assertForbidden();
    }

    public function test_active_super_admin_can_login_and_view_dynamic_dashboard(): void
    {
        $admin = $this->user('super_admin');
        $this->post('/admin/ganpatibappa.morya2027', ['email' => $admin->email, 'password' => 'Admin@123'])
            ->assertRedirect('/admin/dashboard');
        $this->get('/admin/dashboard')->assertOk()->assertSee('Platform Dashboard')->assertSee('Platform users');
    }

    public function test_admin_can_create_business_scoped_custom_role_while_system_roles_remain_fixed(): void
    {
        $admin = $this->user('super_admin');
        $businessId = DB::table('businesses')->insertGetId([
            'public_id' => (string) Str::ulid(), 'owner_user_id' => $admin->id,
            'category_id' => DB::table('business_categories')->value('id'), 'name' => 'Admin Tenant',
            'slug' => 'admin-tenant', 'default_language_id' => DB::table('languages')->value('id'),
            'timezone' => 'Asia/Kolkata', 'currency_code' => 'INR', 'date_format' => 'd-m-Y',
            'status' => 'active', 'created_by' => $admin->id, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $permissions = DB::table('permissions')->whereIn('code', ['leads.view', 'leads.update'])->pluck('id')->all();

        $this->actingAs($admin)->post('/admin/roles', [
            'name' => 'Tenant Sales Reviewer', 'business_id' => $businessId,
            'scope_type' => 'business', 'permission_ids' => $permissions, 'reason' => 'Required for tenant sales review operations',
        ])->assertRedirect();

        $this->assertDatabaseHas('roles', ['business_id' => $businessId, 'name' => 'Tenant Sales Reviewer', 'is_system' => false]);
        $this->actingAs($admin)->get('/admin/roles')->assertOk()->assertSee('Fixed common')->assertSee('Tenant Sales Reviewer');
    }

    public function test_super_admin_can_hide_and_reorder_mobile_options_from_database(): void
    {
        $admin = $this->user('super_admin');
        $item = DB::table('mobile_navigation_items')->where('code', 'more_updates')->first();

        $this->actingAs($admin)
            ->get('/admin/mobile-navigation')
            ->assertOk()
            ->assertSee('Mobile Navigation Control')
            ->assertSee('more_updates');

        $this->actingAs($admin)->put("/admin/mobile-navigation/{$item->id}", [
            'code' => $item->code,
            'surface' => $item->surface,
            'section' => $item->section,
            'sort_order' => 999,
            'title' => $item->title,
            'employee_title' => 'Employee App Update',
            'subtitle' => $item->subtitle,
            'employee_subtitle' => 'Check the latest employee release',
            'route' => $item->route,
            'icon' => $item->icon,
            'permission_codes' => '',
            'reason' => 'Temporarily hide while validating the next store release',
        ])->assertRedirect();

        $this->assertDatabaseHas('mobile_navigation_items', [
            'id' => $item->id,
            'sort_order' => 999,
            'employee_title' => 'Employee App Update',
            'is_active' => false,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'event' => 'platform.mobile_navigation.updated',
            'auditable_id' => (string) $item->id,
            'user_id' => $admin->id,
        ]);
    }

    public function test_super_admin_can_update_predefined_employee_access_but_not_owner_access(): void
    {
        $admin = $this->user('super_admin');
        $employeeRole = DB::table('roles')->where('code', 'sales_employee')->first();
        $ownerRole = DB::table('roles')->where('code', 'business_owner')->first();
        $permissionIds = DB::table('permissions')
            ->whereIn('code', ['dashboard.view', 'images.view'])
            ->pluck('id')
            ->all();

        $this->actingAs($admin)->put("/admin/roles/{$employeeRole->id}/system-permissions", [
            'permission_ids' => $permissionIds,
            'reason' => 'Enable image work for the sales employee role',
        ])->assertRedirect();

        $this->assertEqualsCanonicalizing(
            $permissionIds,
            DB::table('permission_role')->where('role_id', $employeeRole->id)->pluck('permission_id')->all()
        );
        $this->assertDatabaseHas('audit_logs', [
            'event' => 'platform.system_role.permissions_updated',
            'auditable_id' => (string) $employeeRole->id,
            'user_id' => $admin->id,
        ]);

        $this->actingAs($admin)->put("/admin/roles/{$ownerRole->id}/system-permissions", [
            'permission_ids' => $permissionIds,
            'reason' => 'Owner role must remain protected from this editor',
        ])->assertNotFound();
    }

    private function user(string $role): User
    {
        return User::create([
            'public_id' => (string) Str::ulid(), 'name' => ucfirst(str_replace('_', ' ', $role)),
            'email' => $role.Str::lower(Str::random(5)).'@example.test',
            'mobile_country_code' => '+91', 'timezone' => 'Asia/Kolkata',
            'platform_role' => $role, 'status' => 'active', 'password' => Hash::make('Admin@123'),
        ]);
    }
}
