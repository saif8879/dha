<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\TestCase;

class WebTenantAdministrationPhaseThreeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_owner_gets_sequential_server_generated_branch_codes(): void
    {
        [$owner,$business] = $this->tenant();
        foreach (['Pune', 'Mumbai'] as $name) {
            $this->actingAs($owner)->withSession(['active_business_id' => $business])->post('/admin/branches/create-branch', ['name' => $name])->assertRedirect('/admin/branches/branch-list');
        }$this->assertSame(['DN001', 'DN002'], DB::table('branches')->where('business_id', $business)->orderBy('id')->pluck('code')->all());
    }

    public function test_manager_can_view_when_granted_but_cannot_add_business_or_branch_and_button_agrees(): void
    {
        [$owner,$business] = $this->tenant();
        $manager = $this->member($business, 'branch_manager');
        $role = DB::table('roles')->where('code', 'branch_manager')->first();
        $permission = DB::table('permissions')->where('code', 'branches.view')->first();
        DB::table('permission_role')->insertOrIgnore(['role_id' => $role->id, 'permission_id' => $permission->id]);
        $page = $this->actingAs($manager)->withSession(['active_business_id' => $business])->get('/admin/branches/branch-list')->assertOk()->assertDontSee('Add Branch');
        $this->actingAs($manager)->withSession(['active_business_id' => $business])->post('/admin/branches/create-branch', ['name' => 'Blocked'])->assertForbidden();
        $this->actingAs($manager)->withSession(['active_business_id' => $business])->post('/admin/business-setup/create-business', ['name' => 'Blocked', 'category_id' => DB::table('business_categories')->value('id')])->assertForbidden();
        $this->assertDatabaseMissing('branches', ['business_id' => $business, 'name' => 'Blocked']);
    }

    public function test_invitation_uses_scoped_role_branches_and_tracks_pending_state(): void
    {
        Mail::shouldReceive('send')->once();
        [$owner,$business] = $this->tenant();
        $role = DB::table('roles')->where('code', 'sales_employee')->first();
        $branch = $this->branch($business, $owner->id, 'Pune');
        $this->actingAs($owner)->withSession(['active_business_id' => $business])->post('/admin/team-access/invite-employee', ['name' => 'Nitesh Kumar', 'designation' => 'Sales Lead', 'email' => 'phase3@example.test', 'mobile' => '9000000099', 'role_id' => $role->id, 'branch_ids' => [$branch]])->assertRedirect('/admin/team-access/employee-list');
        $invite = DB::table('employee_invitations')->where('email', 'phase3@example.test')->first();
        $this->assertSame('pending', $invite->status);
        $this->assertDatabaseHas('employee_invitation_branch', ['employee_invitation_id' => $invite->id, 'branch_id' => $branch]);
    }

    public function test_system_role_is_fixed_and_custom_role_matrix_is_transactional(): void
    {
        [$owner,$business] = $this->tenant();
        $system = DB::table('roles')->where('code', 'branch_manager')->first();
        $permissionIds = DB::table('permissions')->whereIn('code', ['leads.view', 'leads.update'])->pluck('id')->all();
        $this->actingAs($owner)->withSession(['active_business_id' => $business])->put('/admin/team-access/role-permissions/'.$system->id, ['name' => 'Changed', 'scope_type' => 'branch', 'permission_ids' => $permissionIds])->assertStatus(422);
        $this->actingAs($owner)->withSession(['active_business_id' => $business])->post('/admin/team-access/roles', ['name' => 'Sales Reviewer', 'scope_type' => 'branch', 'permission_ids' => $permissionIds])->assertRedirect('/admin/team-access/roles');
        $role = DB::table('roles')->where(['business_id' => $business, 'name' => 'Sales Reviewer'])->first();
        $this->assertNotNull($role);
        $this->assertSame(2, DB::table('permission_role')->where('role_id', $role->id)->count());
    }

    private function tenant(): array
    {
        $owner = User::create(['public_id' => (string) Str::ulid(), 'name' => 'Owner', 'email' => Str::lower((string) Str::ulid()).'@example.test', 'mobile_country_code' => '+91', 'timezone' => 'Asia/Kolkata', 'platform_role' => 'user', 'status' => 'active']);
        $business = DB::table('businesses')->insertGetId(['public_id' => (string) Str::ulid(), 'owner_user_id' => $owner->id, 'category_id' => DB::table('business_categories')->value('id'), 'name' => 'Phase Three', 'slug' => 'phase-three-'.Str::lower(Str::random(5)), 'default_language_id' => DB::table('languages')->value('id'), 'timezone' => 'Asia/Kolkata', 'currency_code' => 'INR', 'date_format' => 'd-m-Y', 'status' => 'active', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('business_user')->insert(['business_id' => $business, 'user_id' => $owner->id, 'role_id' => DB::table('roles')->where('code', 'business_owner')->value('id'), 'employment_status' => 'active', 'joined_at' => now(), 'is_primary' => true, 'created_at' => now(), 'updated_at' => now()]);

        return [$owner, $business];
    }

    private function member(int $business, string $role): User
    {
        $u = User::create(['public_id' => (string) Str::ulid(), 'name' => 'Manager', 'email' => Str::lower((string) Str::ulid()).'@example.test', 'mobile_country_code' => '+91', 'timezone' => 'Asia/Kolkata', 'platform_role' => 'user', 'status' => 'active']);
        DB::table('business_user')->insert(['business_id' => $business, 'user_id' => $u->id, 'role_id' => DB::table('roles')->where('code', $role)->value('id'), 'employment_status' => 'active', 'joined_at' => now(), 'is_primary' => true, 'created_at' => now(), 'updated_at' => now()]);

        return $u;
    }

    private function branch(int $business, int $actor, string $name): int
    {
        return DB::table('branches')->insertGetId(['public_id' => (string) Str::ulid(), 'business_id' => $business, 'code' => 'DN001', 'name' => $name, 'timezone' => 'Asia/Kolkata', 'status' => 'active', 'created_by' => $actor, 'created_at' => now(), 'updated_at' => now()]);
    }
}
