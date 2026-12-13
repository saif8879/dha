<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminCustomerAndBranchFixesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_customer_preferences_consent_can_be_saved_without_405_error(): void
    {
        [$owner, $business, $customer] = $this->setupTenantAndCustomer();
        $session = ['active_business_id' => $business];

        // 1. Visit preferences page
        $this->actingAs($owner)->withSession($session)
            ->get('/admin/customers/customer-preferences-consent/' . $customer->id)
            ->assertOk()
            ->assertSee('Customer Preferences & Consent Settings');

        // 2. Submit consent form with POST
        $response = $this->actingAs($owner)->withSession($session)
            ->post('/admin/customers/customer-preferences-consent/' . $customer->id, [
                'whatsapp_consent' => '1',
                'email_consent' => '1',
                'sms_consent' => '0',
                'preferred_contact_channel' => 'whatsapp',
                'communication_frequency' => 'daily',
                'preferred_contact_time_start' => '10:00',
                'preferred_contact_time_end' => '18:00',
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        // 3. Verify preferences table
        $prefs = DB::table('customer_preferences')->where('customer_id', $customer->id)->first();
        $this->assertNotNull($prefs);
        $this->assertEquals(0, $prefs->do_not_whatsapp);
        $this->assertEquals(0, $prefs->do_not_email);
        $this->assertEquals(1, $prefs->do_not_call);
        $this->assertEquals('whatsapp', $prefs->preferred_contact_channel);

        // 4. Verify customer table whatsapp opt in
        $custRow = DB::table('customers')->where('id', $customer->id)->first();
        $this->assertEquals(1, $custRow->whatsapp_opt_in);

        // 5. Verify customer_consents audit record
        $this->assertDatabaseHas('customer_consents', [
            'business_id' => $business,
            'customer_id' => $customer->id,
            'channel' => 'whatsapp',
            'status' => 'granted',
        ]);
        $this->assertDatabaseHas('customer_consents', [
            'business_id' => $business,
            'customer_id' => $customer->id,
            'channel' => 'sms',
            'status' => 'revoked',
        ]);
    }

    public function test_customer_special_dates_tracker_supports_add_edit_and_delete(): void
    {
        [$owner, $business, $customer] = $this->setupTenantAndCustomer();
        $session = ['active_business_id' => $business];

        // 1. Visit special dates tracker page
        $this->actingAs($owner)->withSession($session)
            ->get('/admin/customers/customer-special-dates/' . $customer->id)
            ->assertOk()
            ->assertSee('Customer Special Dates Tracker');

        // 2. Add special date
        $addResponse = $this->actingAs($owner)->withSession($session)
            ->post('/admin/customers/customer-special-dates/' . $customer->id, [
                'event_name' => 'Founder Birthday',
                'event_type' => 'birthday',
                'event_date' => '2026-05-15',
                'recurs_yearly' => '1',
                'is_active' => '1',
                'notes' => 'Send premium gift voucher at 9 AM',
            ]);

        $addResponse->assertRedirect();
        $addResponse->assertSessionHas('success');

        $dateRecord = DB::table('customer_special_dates')
            ->where('customer_id', $customer->id)
            ->where('event_name', 'Founder Birthday')
            ->first();
        $this->assertNotNull($dateRecord);
        $this->assertEquals(1, $dateRecord->recurs_yearly);

        // 3. Edit special date
        $editResponse = $this->actingAs($owner)->withSession($session)
            ->put('/admin/customers/customer-special-dates/' . $customer->id . '/' . $dateRecord->id, [
                'event_name' => 'Founder Birthday Celebration',
                'event_type' => 'birthday',
                'event_date' => '2026-05-15',
                'recurs_yearly' => '1',
                'is_active' => '1',
                'notes' => 'Updated: Send voucher and personalized video greeting',
            ]);

        $editResponse->assertRedirect();
        $this->assertDatabaseHas('customer_special_dates', [
            'id' => $dateRecord->id,
            'event_name' => 'Founder Birthday Celebration',
        ]);

        // 4. Delete special date
        $deleteResponse = $this->actingAs($owner)->withSession($session)
            ->delete('/admin/customers/customer-special-dates/' . $customer->id . '/' . $dateRecord->id);

        $deleteResponse->assertRedirect();
        $this->assertDatabaseMissing('customer_special_dates', [
            'id' => $dateRecord->id,
        ]);
    }

    public function test_customer_service_purchase_history_and_pdf_download(): void
    {
        [$owner, $business, $customer] = $this->setupTenantAndCustomer();
        $session = ['active_business_id' => $business];

        // 1. Opening an empty history must never save sample services.
        $this->actingAs($owner)->withSession($session)
            ->get('/admin/customers/customer-services-history/' . $customer->id)
            ->assertOk()->assertSee('No purchased services found');
        $this->assertSame(0, DB::table('customer_services')->count());
        DB::table('customer_services')->insert(['business_id' => $business, 'customer_id' => $customer->id, 'service_name' => 'AC repair', 'amount_minor' => 118000, 'currency' => 'INR', 'status' => 'completed', 'created_at' => now(), 'updated_at' => now()]);
        $this->actingAs($owner)->withSession($session)
            ->get('/admin/customers/customer-services-history/' . $customer->id)
            ->assertOk()
            ->assertSee('Service & Purchase History')
            ->assertSee('PDF Receipt');

        $service = DB::table('customer_services')
            ->where('business_id', $business)
            ->where('customer_id', $customer->id)
            ->first();
        $this->assertNotNull($service);

        // 2. Download single service PDF receipt
        $pdfResponse = $this->actingAs($owner)->withSession($session)
            ->get('/admin/customers/services/' . $service->id . '/pdf');

        $pdfResponse->assertOk();
        $this->assertStringContainsString('application/pdf', $pdfResponse->headers->get('Content-Type'));

        // 3. Download summary statement PDF
        $statementResponse = $this->actingAs($owner)->withSession($session)
            ->get('/admin/customers/' . $customer->id . '/services-history-pdf');

        $statementResponse->assertOk();
        $this->assertStringContainsString('application/pdf', $statementResponse->headers->get('Content-Type'));
    }

    public function test_branch_management_manager_assignment_and_actions(): void
    {
        [$owner, $business] = $this->setupTenant();
        $session = ['active_business_id' => $business];

        // Create a branch
        $branchId = DB::table('branches')->insertGetId([
            'public_id' => (string) Str::ulid(),
            'business_id' => $business,
            'name' => 'Central Hub Branch',
            'code' => 'BRN-CH-01',
            'email' => 'central@example.test',
            'phone' => '9876543211',
            'timezone' => 'Asia/Kolkata',
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // 1. Branch list page renders with fixed popper config on 3 dots
        $listResponse = $this->actingAs($owner)->withSession($session)
            ->get('/admin/branches/branch-list');
        $listResponse->assertOk();
        $listResponse->assertSee('data-bs-popper-config=\'{"strategy":"fixed"}\'', false);

        // 2. Assign manager view renders safely with employee email without PHP 8.4 undefined property error
        $assignResponse = $this->actingAs($owner)->withSession($session)
            ->get('/admin/branches/assign-branch-manager/' . $branchId);
        $assignResponse->assertOk();
        $assignResponse->assertSee('Assign Branch Manager: Central Hub Branch');

        // 3. Archive / Delete branch via DELETE route
        $deleteResponse = $this->actingAs($owner)->withSession($session)
            ->delete('/admin/branches/' . $branchId);
        $deleteResponse->assertRedirect('/admin/branches/branch-list');
        $this->assertNotNull(DB::table('branches')->where('id', $branchId)->value('deleted_at'));
    }

    private function setupTenant(): array
    {
        $owner = User::create([
            'public_id' => (string) Str::ulid(),
            'name' => 'Web Owner',
            'email' => 'web-owner-'.Str::lower(Str::random(8)).'@example.test',
            'mobile_country_code' => '+91',
            'timezone' => 'Asia/Kolkata',
            'platform_role' => 'user',
            'status' => 'active',
        ]);
        $business = DB::table('businesses')->insertGetId([
            'public_id' => (string) Str::ulid(),
            'owner_user_id' => $owner->id,
            'category_id' => DB::table('business_categories')->value('id'),
            'name' => 'Test QA Business '.Str::random(5),
            'slug' => 'test-qa-'.Str::lower(Str::random(8)),
            'default_language_id' => DB::table('languages')->value('id'),
            'timezone' => 'Asia/Kolkata',
            'currency_code' => 'INR',
            'date_format' => 'd-m-Y',
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('business_user')->insert([
            'business_id' => $business,
            'user_id' => $owner->id,
            'role_id' => DB::table('roles')->where('code', 'business_owner')->value('id'),
            'employment_status' => 'active',
            'joined_at' => now(),
            'is_primary' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return [$owner, $business];
    }

    private function setupTenantAndCustomer(): array
    {
        [$owner, $business] = $this->setupTenant();

        $customerId = DB::table('customers')->insertGetId([
            'public_id' => (string) Str::ulid(),
            'business_id' => $business,
            'first_name' => 'Kavita',
            'last_name' => 'Sharma',
            'email' => 'kavita@example.test',
            'mobile_country_code' => '+91',
            'mobile' => '98765'.rand(10000, 99999),
            'lifecycle_status' => 'active',
            'whatsapp_opt_in' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $customer = DB::table('customers')->where('id', $customerId)->first();

        return [$owner, $business, $customer];
    }
}
