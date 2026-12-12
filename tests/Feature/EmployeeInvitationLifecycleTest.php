<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\TestCase;

class EmployeeInvitationLifecycleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Mail::fake();
    }

    public function test_existing_user_gets_no_access_until_invitation_is_accepted(): void
    {
        [$owner, $business, $role] = $this->workspace();
        $existing = User::create([
            'public_id' => (string) Str::ulid(),
            'name' => 'Existing Member',
            'email' => 'existing-member@example.test',
            'mobile_country_code' => '+91',
            'mobile' => '9000000101',
            'timezone' => 'Asia/Kolkata',
            'platform_role' => 'user',
            'status' => 'active',
        ]);

        $response = $this->withToken($owner->createToken('test')->plainTextToken)
            ->postJson("/api/v1/businesses/{$business->public_id}/employees/invite", [
                'email' => $existing->email,
                'role_id' => $role->id,
                'branch_access_scope' => 'business',
            ])
            ->assertCreated()
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.delivery_status', 'sent')
            ->assertJsonPath('data.branch_access_scope', 'business');

        $this->assertFalse(DB::table('business_user')
            ->where('business_id', $business->id)
            ->where('user_id', $existing->id)
            ->exists());
        $this->assertDatabaseHas('employee_invitations', [
            'public_id' => $response->json('data.invitation_id'),
            'business_id' => $business->id,
            'email' => $existing->email,
            'status' => 'pending',
        ]);
    }

    public function test_acceptance_registers_account_and_assigns_role_and_branches(): void
    {
        [$owner, $business, $role] = $this->workspace();
        $branch = $this->branch($business->id, 'DN001', 'Pune');
        $token = 'known-secure-invitation-token';
        $invitationId = DB::table('employee_invitations')->insertGetId([
            'public_id' => (string) Str::ulid(),
            'business_id' => $business->id,
            'name' => 'New Member',
            'email' => 'new-member@example.test',
            'mobile' => null,
            'designation' => 'Sales Executive',
            'role_id' => $role->id,
            'invitation_token_hash' => hash('sha256', $token),
            'invited_by' => $owner->id,
            'expires_at' => now()->addDays(7),
            'status' => 'pending',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('employee_invitation_branch')->insert([
            'employee_invitation_id' => $invitationId,
            'branch_id' => $branch->id,
        ]);

        $this->post("/employee-invitations/{$token}", [
            'name' => 'New Member',
            'mobile' => '9000000102',
            'password' => 'StrongPass123!',
            'password_confirmation' => 'StrongPass123!',
        ])->assertRedirect(route('employee-invitations.success'));

        $user = User::where('email', 'new-member@example.test')->firstOrFail();
        $membership = DB::table('business_user')
            ->where('business_id', $business->id)
            ->where('user_id', $user->id)
            ->first();

        $this->assertSame('9000000102', $user->mobile);
        $this->assertSame('active', $user->status);
        $this->assertNotNull($user->email_verified_at);
        $this->assertSame($role->id, $membership->role_id);
        $this->assertDatabaseHas('branch_user', [
            'business_user_id' => $membership->id,
            'branch_id' => $branch->id,
            'user_id' => $user->id,
        ]);
        $this->assertDatabaseHas('employee_invitations', [
            'id' => $invitationId,
            'status' => 'accepted',
        ]);

        $this->postJson('/api/v1/auth/login/request-otp', [
            'channel' => 'email',
            'email' => $user->email,
        ])->assertOk();
        $this->postJson('/api/v1/auth/login/request-otp', [
            'channel' => 'mobile',
            'country_code' => '+91',
            'mobile' => $user->mobile,
        ])->assertOk();
    }

    public function test_role_permissions_and_assigned_branch_are_enforced(): void
    {
        [$owner, $business] = $this->workspace();
        $roleId = DB::table('roles')->insertGetId([
            'business_id' => $business->id,
            'code' => 'viewer',
            'name' => 'Viewer',
            'description' => 'Read-only employee access',
            'is_system' => false,
            'scope_type' => 'branch',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('permission_role')->insert([
            'role_id' => $roleId,
            'permission_id' => DB::table('permissions')->where('code', 'employees.view')->value('id'),
        ]);
        $member = User::create([
            'public_id' => (string) Str::ulid(),
            'name' => 'Restricted Member',
            'email' => 'restricted@example.test',
            'mobile_country_code' => '+91',
            'mobile' => '9000000103',
            'timezone' => 'Asia/Kolkata',
            'platform_role' => 'user',
            'status' => 'active',
        ]);
        $membershipId = DB::table('business_user')->insertGetId([
            'business_id' => $business->id,
            'user_id' => $member->id,
            'role_id' => $roleId,
            'employment_status' => 'active',
            'joined_at' => now(),
            'is_primary' => false,
            'created_by' => $owner->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $assigned = $this->branch($business->id, 'DN001', 'Assigned');
        $other = $this->branch($business->id, 'DN002', 'Other');
        DB::table('branch_user')->insert([
            'branch_id' => $assigned->id,
            'user_id' => $member->id,
            'business_user_id' => $membershipId,
            'is_primary' => true,
            'assigned_at' => now(),
            'created_by' => $owner->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $token = $member->createToken('test')->plainTextToken;

        $this->withToken($token)
            ->getJson("/api/v1/businesses/{$business->public_id}/employees")
            ->assertOk();
        $this->withToken($token)
            ->postJson("/api/v1/businesses/{$business->public_id}/employees/invite", [
                'email' => 'denied@example.test',
                'role_id' => $roleId,
            ])
            ->assertForbidden()
            ->assertJsonPath('error.code', 'ROLE_PERMISSION_DENIED');
        $this->withToken($token)
            ->withHeader('X-Branch-Id', $other->public_id)
            ->getJson("/api/v1/businesses/{$business->public_id}/employees")
            ->assertForbidden()
            ->assertJsonPath('error.code', 'BRANCH_ACCESS_DENIED');
    }

    public function test_branch_manager_has_required_branch_scoped_module_permissions(): void
    {
        $role = DB::table('roles')
            ->whereNull('business_id')
            ->where('code', 'branch_manager')
            ->first();

        $permissions = DB::table('permission_role')
            ->join('permissions', 'permissions.id', '=', 'permission_role.permission_id')
            ->where('permission_role.role_id', $role->id)
            ->pluck('permissions.code')
            ->all();

        $this->assertEqualsCanonicalizing([
            'analytics.view',
            'customers.view',
            'dashboard.view',
            'leads.view',
            'leads.manage',
            // Added on purpose by the internal follow-ups feature (docs/INTERNAL-LEAD-FOLLOWUPS.md).
            // It is narrower than leads.manage, which this role already holds.
            'leads.followups',
            'employees.view',
            'employees.manage',
            'whatsapp.view',
            'whatsapp.manage',
        ], $permissions);
    }

    public function test_branch_manager_branch_list_only_contains_assigned_branches(): void
    {
        [$owner, $business] = $this->workspace();
        $role = DB::table('roles')->where('code', 'branch_manager')->first();
        $manager = User::create([
            'public_id' => (string) Str::ulid(),
            'name' => 'Branch Manager',
            'email' => 'branch-manager@example.test',
            'mobile_country_code' => '+91',
            'mobile' => '9000000110',
            'timezone' => 'Asia/Kolkata',
            'platform_role' => 'user',
            'status' => 'active',
        ]);
        $membershipId = DB::table('business_user')->insertGetId([
            'business_id' => $business->id,
            'user_id' => $manager->id,
            'role_id' => $role->id,
            'employment_status' => 'active',
            'joined_at' => now(),
            'is_primary' => true,
            'created_by' => $owner->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $assigned = $this->branch($business->id, 'DN011', 'Assigned Branch');
        $this->branch($business->id, 'DN012', 'Hidden Branch');
        DB::table('branch_user')->insert([
            'branch_id' => $assigned->id,
            'user_id' => $manager->id,
            'business_user_id' => $membershipId,
            'is_primary' => true,
            'assigned_at' => now(),
            'created_by' => $owner->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->withToken($manager->createToken('test')->plainTextToken)
            ->getJson("/api/v1/businesses/{$business->public_id}/branches")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.public_id', $assigned->public_id);

        $this->withToken($manager->createToken('test')->plainTextToken)
            ->postJson("/api/v1/businesses/{$business->public_id}/branches", [
                'name' => 'Manager Cannot Add This',
            ])
            ->assertForbidden();
        $this->assertDatabaseMissing('branches', [
            'business_id' => $business->id,
            'name' => 'Manager Cannot Add This',
        ]);
    }

    public function test_whole_business_invitation_assigns_every_existing_branch(): void
    {
        [$owner, $business] = $this->workspace();
        $role = DB::table('roles')->where('code', 'branch_manager')->first();
        $first = $this->branch($business->id, 'DN021', 'First Branch');
        $second = $this->branch($business->id, 'DN022', 'Second Branch');

        $response = $this->withToken($owner->createToken('whole-business')->plainTextToken)
            ->postJson("/api/v1/businesses/{$business->public_id}/employees/invite", [
                'name' => 'Whole Business Member',
                'email' => 'whole-business@example.test',
                'designation' => 'Operations Manager',
                'role_id' => $role->id,
                'branch_access_scope' => 'business',
                'branch_public_ids' => [],
            ])->assertCreated()
            ->assertJsonPath('data.branch_access_scope', 'business')
            ->assertJsonPath('data.delivery_status', 'sent');

        $invitationId = DB::table('employee_invitations')
            ->where('public_id', $response->json('data.invitation_id'))
            ->value('id');
        $this->assertDatabaseHas('employee_invitation_branch', [
            'employee_invitation_id' => $invitationId,
            'branch_id' => $first->id,
        ]);
        $this->assertDatabaseHas('employee_invitation_branch', [
            'employee_invitation_id' => $invitationId,
            'branch_id' => $second->id,
        ]);
    }

    public function test_selected_branch_scope_requires_a_branch(): void
    {
        [$owner, $business, $role] = $this->workspace();

        $this->withToken($owner->createToken('scope-validation')->plainTextToken)
            ->postJson("/api/v1/businesses/{$business->public_id}/employees/invite", [
                'name' => 'Selected Branch Member',
                'email' => 'selected-branch@example.test',
                'role_id' => $role->id,
                'branch_access_scope' => 'selected',
                'branch_public_ids' => [],
            ])
            ->assertUnprocessable();
    }

    public function test_member_invitation_enforces_compact_contact_fields(): void
    {
        [$owner, $business, $role] = $this->workspace();

        $this->withToken($owner->createToken('validation')->plainTextToken)
            ->postJson("/api/v1/businesses/{$business->public_id}/employees/invite", [
                'name' => 'Member 123',
                'designation' => str_repeat('A', 21),
                'email' => str_repeat('a', 32).'@example.test',
                'mobile' => '123456789',
                'role_id' => $role->id,
                'branch_access_scope' => 'business',
            ])
            ->assertUnprocessable()
            ->assertJsonStructure(['error' => ['fields' => ['name', 'designation', 'email', 'mobile']]]);
    }

    private function workspace(): array
    {
        $owner = User::create([
            'public_id' => (string) Str::ulid(),
            'name' => 'Owner',
            'email' => Str::lower(Str::random(8)).'@example.test',
            'mobile_country_code' => '+91',
            'timezone' => 'Asia/Kolkata',
            'platform_role' => 'user',
            'status' => 'active',
        ]);
        $businessId = DB::table('businesses')->insertGetId([
            'public_id' => (string) Str::ulid(),
            'owner_user_id' => $owner->id,
            'category_id' => DB::table('business_categories')->value('id'),
            'name' => 'Invitation Business',
            'slug' => 'invitation-business-'.Str::lower(Str::random(5)),
            'default_language_id' => DB::table('languages')->value('id'),
            'timezone' => 'Asia/Kolkata',
            'currency_code' => 'INR',
            'date_format' => 'd-m-Y',
            'status' => 'active',
            'created_by' => $owner->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $business = DB::table('businesses')->where('id', $businessId)->first();
        $role = DB::table('roles')->where('code', 'business_owner')->whereNull('business_id')->first();
        DB::table('business_user')->insert([
            'business_id' => $business->id,
            'user_id' => $owner->id,
            'role_id' => $role->id,
            'employment_status' => 'active',
            'joined_at' => now(),
            'is_primary' => true,
            'created_by' => $owner->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return [$owner, $business, $role];
    }

    private function branch(int $businessId, string $code, string $name): object
    {
        $id = DB::table('branches')->insertGetId([
            'public_id' => (string) Str::ulid(),
            'business_id' => $businessId,
            'code' => $code,
            'name' => $name,
            'timezone' => 'Asia/Kolkata',
            'is_head_office' => false,
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return DB::table('branches')->where('id', $id)->first();
    }
}
