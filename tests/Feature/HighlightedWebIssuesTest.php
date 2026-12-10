<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class HighlightedWebIssuesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_customer_directory_supports_validated_crud_search_and_status_history(): void
    {
        [$owner, $business] = $this->tenant();
        $session = ['active_business_id' => $business];

        $createResponse = $this->actingAs($owner)->withSession($session)->post('/admin/customers/create-edit-customer', [
            'first_name' => 'Asha', 'last_name' => 'Patil', 'email' => 'asha@example.test',
            'mobile_country_code' => '+91', 'mobile' => '9876543210', 'lifecycle_status' => 'active',
        ]);
        $customer = DB::table('customers')->where('business_id', $business)->where('mobile', '9876543210')->first();
        $this->assertNotNull($customer);
        $createResponse->assertRedirect(route('admin.customers.customer-details', $customer->id));
        $this->actingAs($owner)->withSession($session)->get(route('admin.customers.customer-details', $customer->id))
            ->assertOk()->assertSee('Customer created successfully.');

        $this->actingAs($owner)->withSession($session)->get('/admin/customers/customer-list?search=Asha')
            ->assertOk()->assertSee('Asha Patil');
        $this->actingAs($owner)->withSession($session)->put('/admin/customers/'.$customer->id, [
            'first_name' => 'Asha', 'last_name' => 'Patil', 'email' => 'asha@example.test',
            'mobile_country_code' => '+91', 'mobile' => '9876543210', 'lifecycle_status' => 'at_risk',
        ])->assertRedirect();
        $this->assertDatabaseHas('audit_logs', ['business_id' => $business, 'auditable_type' => 'customer', 'auditable_id' => (string) $customer->id, 'event' => 'customer.status_changed']);

        $this->actingAs($owner)->withSession($session)->delete('/admin/customers/'.$customer->id)->assertRedirect('/admin/customers/customer-list');
        $this->assertNotNull(DB::table('customers')->where('id', $customer->id)->value('deleted_at'));
    }

    public function test_customer_and_profile_mobile_fields_reject_non_numeric_values(): void
    {
        [$owner, $business] = $this->tenant();
        $this->actingAs($owner)->withSession(['active_business_id' => $business])->post('/admin/customers/create-edit-customer', [
            'first_name' => 'Valid Name', 'mobile' => '98AB54', 'lifecycle_status' => 'active',
        ])->assertSessionHasErrors('mobile');
        $this->actingAs($owner)->withSession(['active_business_id' => $business])->post('/admin/authentication/profile-security', [
            'name' => '12345', 'email' => $owner->email, 'mobile' => '98AB54',
        ])->assertSessionHasErrors(['name', 'mobile']);
    }

    public function test_language_and_layout_preferences_are_persisted(): void
    {
        [$owner, $business] = $this->tenant();
        $language = DB::table('languages')->where('is_active', true)->value('id');
        $this->actingAs($owner)->withSession(['active_business_id' => $business])->post('/admin/authentication/display-preferences', [
            'preferred_language_id' => $language, 'layout_density' => 'compact', 'sidebar_mode' => 'collapsed', 'theme' => 'dark',
        ])->assertRedirect();
        $this->assertDatabaseHas('user_ui_preferences', ['user_id' => $owner->id, 'layout_density' => 'compact', 'sidebar_mode' => 'collapsed', 'theme' => 'dark']);
    }

    public function test_two_factor_setup_warns_users_to_scan_the_current_qr_after_refresh(): void
    {
        [$owner, $business] = $this->tenant();

        $this->actingAs($owner)
            ->withSession(['active_business_id' => $business])
            ->get('/admin/authentication/2fa/setup')
            ->assertOk()
            ->assertSee('Page refreshed, scan the new code.')
            ->assertSee('Use only the QR code currently shown on this page.');
    }

    public function test_employee_email_role_and_missing_profile_are_updated(): void
    {
        [$owner, $business] = $this->tenant();
        $employee = User::create(['public_id' => (string) Str::ulid(), 'name' => 'Old Employee', 'email' => 'old-employee@example.test', 'mobile_country_code' => '+91', 'mobile' => '9000000077', 'timezone' => 'Asia/Kolkata', 'platform_role' => 'user', 'status' => 'active']);
        $role = DB::table('roles')->where('code', 'sales_employee')->first();
        DB::table('business_user')->insert(['business_id' => $business, 'user_id' => $employee->id, 'role_id' => $role->id, 'employment_status' => 'active', 'joined_at' => now(), 'is_primary' => false, 'created_at' => now(), 'updated_at' => now()]);
        $session = ['active_business_id' => $business];

        $this->actingAs($owner)->withSession($session)->get('/admin/team-access/employee-list')->assertOk()->assertSee('old-employee@example.test');
        $this->actingAs($owner)->withSession($session)->put('/admin/team-access/edit-employee/'.$employee->id, [
            'name' => 'New Employee', 'email' => 'new-employee@example.test', 'mobile' => '9000000088',
            'designation' => 'Sales Lead', 'role_id' => $role->id, 'employment_status' => 'active',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('users', ['id' => $employee->id, 'name' => 'New Employee', 'email' => 'new-employee@example.test', 'mobile' => '9000000088']);
        $this->assertDatabaseHas('employee_profiles', ['business_id' => $business, 'user_id' => $employee->id, 'designation' => 'Sales Lead']);
    }

    public function test_lead_creation_provisions_defaults_and_returns_invalid_status_to_the_form(): void
    {
        [$owner, $business] = $this->tenant();
        $session = ['active_business_id' => $business];
        $newStatus = DB::table('lead_statuses')->where('code', 'new')->value('id');

        $this->actingAs($owner)->withSession($session)->get('/admin/leads/create-lead')
            ->assertOk()
            ->assertSee('Email <span class="text-muted small">(optional)</span>', false)
            ->assertSee('Mobile <span class="text-danger">*</span>', false);

        $this->actingAs($owner)->withSession($session)->from('/admin/leads/create-lead')->post('/admin/leads/create-lead', [
            'first_name' => 'Email Only', 'email' => 'email-only-web@example.test',
            'requirement' => 'Website enquiry without mobile', 'priority' => 'NORMAL',
        ])->assertRedirect('/admin/leads/create-lead')->assertSessionHasErrors('mobile');

        $mobileOnly = $this->actingAs($owner)->withSession($session)->post('/admin/leads/create-lead', [
            'first_name' => 'Mobile Only', 'mobile' => '9876500010',
            'requirement' => 'Lead captured without an email address', 'priority' => 'NORMAL',
        ]);
        $mobileOnly->assertSessionHasNoErrors();
        $this->assertDatabaseHas('leads', [
            'business_id' => $business, 'first_name' => 'Mobile Only', 'mobile' => '9876500010', 'email' => null,
        ]);

        $response = $this->actingAs($owner)->withSession($session)->post('/admin/leads/create-lead', [
            'first_name' => 'Asha',
            'email' => 'asha-lead@example.test',
            'mobile' => '9876500001',
            'requirement' => 'Website enquiry',
            'status_id' => $newStatus,
            'priority' => 'NORMAL',
        ]);

        $response->assertSessionHasNoErrors();
        $lead = DB::table('leads')->where('business_id', $business)->where('email', 'asha-lead@example.test')->first();
        $this->assertNotNull($lead);
        $response->assertRedirect(route('admin.leads.lead-details', $lead->id));
        $this->assertDatabaseHas('lead_pipelines', ['business_id' => $business, 'name' => 'Default Pipeline', 'status' => 'active']);
        $this->assertDatabaseHas('lead_pipeline_stages', ['pipeline_id' => $lead->pipeline_id, 'code' => 'new']);
        $this->assertDatabaseHas('lead_sources', ['id' => $lead->source_id, 'business_id' => $business, 'code' => 'manual']);

        $duplicateResponse = $this->actingAs($owner)->withSession($session)->post('/admin/leads/create-lead', [
            'first_name' => 'Asha Accounts',
            'email' => 'ASHA-LEAD@example.test',
            'mobile' => '9876500002',
            'requirement' => 'A separate accounts-team enquiry',
            'priority' => 'NORMAL',
        ]);
        $duplicate = DB::table('leads')->where('business_id', $business)
            ->where('first_name', 'Asha Accounts')->first();
        $this->assertNotNull($duplicate);
        $duplicateResponse->assertSessionHasNoErrors()
            ->assertSessionHas('warning')
            ->assertRedirect(route('admin.leads.lead-details', $duplicate->id));
        $this->actingAs($owner)->withSession($session)
            ->get(route('admin.leads.lead-details', $duplicate->id))
            ->assertOk()
            ->assertSee('Possible duplicate')
            ->assertSee('View existing')
            ->assertSee('Merge');
        $this->actingAs($owner)->withSession($session)
            ->post(route('admin.leads.merge', $duplicate->id), ['target_lead_id' => $lead->id])
            ->assertRedirect(route('admin.leads.lead-details', $lead->id));
        $this->assertNotNull(DB::table('leads')->where('id', $duplicate->id)->value('deleted_at'));

        $finalStatus = DB::table('lead_statuses')->where('is_final', true)->value('id');
        $this->actingAs($owner)->withSession($session)->from('/admin/leads/create-lead')->post('/admin/leads/create-lead', [
            'first_name' => 'Ravi',
            'email' => 'ravi-lead@example.test',
            'mobile' => '9876500003',
            'requirement' => 'Another enquiry',
            'status_id' => $finalStatus,
            'priority' => 'NORMAL',
        ])->assertRedirect('/admin/leads/create-lead')->assertSessionHasErrors('status_id');
    }

    private function tenant(): array
    {
        $owner = User::create(['public_id' => (string) Str::ulid(), 'name' => 'Web Owner', 'email' => 'web-owner-'.Str::lower(Str::random(8)).'@example.test', 'mobile_country_code' => '+91', 'timezone' => 'Asia/Kolkata', 'platform_role' => 'user', 'status' => 'active']);
        $business = DB::table('businesses')->insertGetId(['public_id' => (string) Str::ulid(), 'owner_user_id' => $owner->id, 'category_id' => DB::table('business_categories')->value('id'), 'name' => 'Highlighted QA '.Str::random(5), 'slug' => 'highlighted-'.Str::lower(Str::random(8)), 'default_language_id' => DB::table('languages')->value('id'), 'timezone' => 'Asia/Kolkata', 'currency_code' => 'INR', 'date_format' => 'd-m-Y', 'status' => 'active', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('business_user')->insert(['business_id' => $business, 'user_id' => $owner->id, 'role_id' => DB::table('roles')->where('code', 'business_owner')->value('id'), 'employment_status' => 'active', 'joined_at' => now(), 'is_primary' => true, 'created_at' => now(), 'updated_at' => now()]);

        return [$owner, $business];
    }
}
