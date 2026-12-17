<?php

namespace Tests\Feature;

use App\Rules\MobileNumber;
use App\Support\CustomerStatus;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/** Keeps the customer and product issues of the "Dhanode deep test report" (17 December 2026) fixed. */
class DeepTestCustomersTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private int $business;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->owner = User::create(['public_id' => (string) Str::ulid(), 'name' => 'Deep Test Owner', 'email' => 'deep-'.Str::lower(Str::random(8)).'@example.test', 'mobile_country_code' => '+91', 'timezone' => 'Asia/Kolkata', 'platform_role' => 'user', 'status' => 'active']);
        $this->business = DB::table('businesses')->insertGetId(['public_id' => (string) Str::ulid(), 'owner_user_id' => $this->owner->id, 'category_id' => DB::table('business_categories')->value('id'), 'name' => 'Deep Test Shop', 'slug' => 'deep-test-'.Str::lower(Str::random(8)), 'default_language_id' => DB::table('languages')->value('id'), 'timezone' => 'Asia/Kolkata', 'currency_code' => 'INR', 'date_format' => 'd-m-Y', 'status' => 'active', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('business_user')->insert(['business_id' => $this->business, 'user_id' => $this->owner->id, 'role_id' => DB::table('roles')->where('code', 'business_owner')->value('id'), 'employment_status' => 'active', 'joined_at' => now(), 'is_primary' => true, 'created_at' => now(), 'updated_at' => now()]);
    }

    private function web(): static
    {
        return $this->actingAs($this->owner)->withSession(['active_business_id' => $this->business]);
    }

    private function customerForm(array $more = []): array
    {
        return $more + ['first_name' => 'QA Test', 'last_name' => 'Customer', 'mobile_country_code' => '+91', 'mobile' => '9876543210', 'lifecycle_status' => 'active'];
    }

    private function addCustomer(array $more = []): int
    {
        $this->web()->post(route('admin.customers.store'), $this->customerForm($more))->assertSessionHasNoErrors();

        return (int) DB::table('customers')->where('business_id', $this->business)->latest('id')->value('id');
    }

    private function product(array $more = []): object
    {
        $id = DB::table('catalog_products')->insertGetId($more + ['public_id' => (string) Str::ulid(), 'business_id' => $this->business, 'name' => 'QA Test Product', 'sku' => 'QA-TEST-001', 'description' => 'A product for testing', 'price_minor' => 49900, 'currency' => 'INR', 'status' => 'active', 'created_by' => $this->owner->id, 'created_at' => now(), 'updated_at' => now()]);

        return DB::table('catalog_products')->find($id);
    }

    // DN-28
    public function test_empty_customer_list_invites_the_first_customer_and_a_failed_search_says_no_match(): void
    {
        $this->web()->get(route('admin.customers.customer-list'))->assertOk()
            ->assertSee('No customers yet')->assertSee('Add your first customer')
            ->assertSee(route('admin.customers.create-edit-customer'), false)
            ->assertDontSee('match the selected filters')->assertDontSee('Database-driven');

        $this->addCustomer();
        $this->web()->get(route('admin.customers.customer-list', ['search' => 'Nobody Here']))->assertOk()
            ->assertSee('No customers match &quot;Nobody Here&quot;.', false)->assertSee('Clear search and filters')->assertDontSee('No customers yet');
        $this->web()->get(route('admin.customers.customer-list', ['status' => 'blocked']))->assertOk()
            ->assertSee('No customers have this status.')->assertDontSee('No customers yet');
    }

    // DN-29
    public function test_mobile_hint_and_rule_follow_the_country_code(): void
    {
        $this->assertSame(['10-digit number', '9-digit number', 'Mobile number without the country code'], [MobileNumber::hint('+91'), MobileNumber::hint('+971'), MobileNumber::hint('+44')]);

        $this->web()->post(route('admin.customers.store'), $this->customerForm(['mobile_country_code' => '+971', 'mobile' => '5012345678']))
            ->assertSessionHasErrors(['mobile' => 'Enter a 9-digit mobile number.']);
        $this->web()->post(route('admin.customers.store'), $this->customerForm(['mobile_country_code' => '+971', 'mobile' => '501234567']))->assertSessionHasNoErrors();
        $this->web()->post(route('admin.customers.store'), $this->customerForm(['mobile_country_code' => '+44', 'mobile' => '7700900123']))->assertSessionHasNoErrors();
        $this->web()->post(route('admin.customers.store'), $this->customerForm(['mobile' => '98765']))
            ->assertSessionHasErrors(['mobile' => 'Enter a 10-digit mobile number.']);

        $this->web()->get(route('admin.customers.create-edit-customer'))->assertOk(); // Clears the typed values kept from the last failed save.
        $uae = DB::table('customers')->where('business_id', $this->business)->where('mobile', '501234567')->value('id');
        $this->web()->get(route('admin.customers.edit', $uae))->assertOk()->assertSee('placeholder="9-digit number"', false)->assertSee('"+971":9', false);
        $this->web()->get(route('admin.customers.create-edit-customer'))->assertOk()->assertSee('placeholder="10-digit number"', false);
    }

    // DN-56
    public function test_full_name_search_works_in_any_letter_case_on_web_and_in_the_app(): void
    {
        $this->addCustomer(['first_name' => 'QA Test', 'last_name' => 'Customer Edited']);
        $this->addCustomer(['first_name' => 'Ravi', 'last_name' => 'Kumar', 'mobile' => '9876500002']);

        foreach (['QA Test Customer Edited', 'qa test customer edited', '  QA   test customer EDITED ', 'Customer Edited', 'test cust'] as $search) {
            $this->web()->get(route('admin.customers.customer-list', ['search' => $search]))->assertOk()
                ->assertSee('QA Test Customer Edited')->assertDontSee('Ravi Kumar');
        }
        $this->web()->get(route('admin.customers.customer-list', ['search' => '98765 00002']))->assertOk()->assertSee('Ravi Kumar')->assertDontSee('QA Test Customer Edited');

        $publicId = DB::table('businesses')->where('id', $this->business)->value('public_id');
        $this->withToken($this->owner->createToken('deep-test')->plainTextToken)->withHeader('X-Business-Id', $publicId)
            ->getJson("/api/v1/businesses/{$publicId}/customers?directory=1&search=".urlencode('qa test customer edited'))
            ->assertOk()->assertJsonCount(1, 'data.items')->assertJsonPath('data.items.0.name', 'QA Test Customer Edited');
    }

    // DN-62
    public function test_customer_history_uses_plain_words_and_logs_name_and_address_changes(): void
    {
        $id = $this->addCustomer();
        $this->web()->put(route('admin.customers.update', $id), $this->customerForm(['last_name' => 'Customer Edited', 'address' => '12 MG Road, Pune', 'lifecycle_status' => 'at_risk']))->assertRedirect();
        $this->web()->put(route('admin.customers.update', $id), $this->customerForm(['last_name' => 'Customer Edited', 'address' => '14 MG Road, Pune', 'lifecycle_status' => 'at_risk']))->assertRedirect();
        // Saving without any change adds nothing to the history.
        $this->web()->put(route('admin.customers.update', $id), $this->customerForm(['last_name' => 'Customer Edited', 'address' => '14 MG Road, Pune', 'lifecycle_status' => 'at_risk']))->assertRedirect();
        $this->assertSame(3, DB::table('audit_logs')->where('auditable_type', 'customer')->where('auditable_id', (string) $id)->count());
        $this->assertDatabaseHas('audit_logs', ['auditable_id' => (string) $id, 'event' => 'customer.status_changed']);
        $this->assertDatabaseHas('audit_logs', ['auditable_id' => (string) $id, 'event' => 'customer.updated']);

        $this->web()->get(route('admin.customers.customer-details', $id))->assertOk()
            ->assertSee('Status changed')->assertSee('Status: Active to At risk')
            ->assertSee('Name: QA Test Customer to QA Test Customer Edited')
            ->assertSee('Address: Not set to 12 MG Road, Pune')->assertSee('Address: 12 MG Road, Pune to 14 MG Road, Pune')
            ->assertSee('Details changed')->assertSee('Customer added')
            ->assertDontSee('Status_changed')->assertDontSee('Customer · ')->assertDontSee('active → at_risk');
    }

    // DN-63 and DN-64
    public function test_profile_shows_the_address_tidy_cards_and_the_same_status_colour_as_the_list(): void
    {
        $id = $this->addCustomer(['address' => "12 MG Road\nPune 411001", 'lifecycle_status' => 'at_risk']);
        $amber = CustomerStatus::badge('at_risk');
        $this->assertStringContainsString('warning', $amber);
        $this->assertNotSame($amber, CustomerStatus::badge('active'));

        $this->web()->get(route('admin.customers.customer-details', $id))->assertOk()
            ->assertSee('Address')->assertSee("12 MG Road\nPune 411001")
            ->assertSee('class="badge '.$amber, false)->assertSee('At risk')
            ->assertDontSee('0 transactions')->assertSee('Total spent')->assertSee('0 completed');
        $this->web()->get(route('admin.customers.customer-list'))->assertOk()
            ->assertSee('class="badge '.$amber, false)->assertSee('At risk');
    }

    // DN-65
    public function test_customer_form_errors_are_friendly_and_shown_next_to_the_box(): void
    {
        $this->addCustomer();
        $form = route('admin.customers.create-edit-customer');
        $duplicate = $this->customerForm(['first_name' => 'Asha', 'last_name' => '']);
        $this->web()->from($form)->post(route('admin.customers.store'), $duplicate)
            ->assertRedirect($form)
            ->assertSessionHasErrors(['mobile' => 'This mobile number is already saved for another customer.']);

        $this->web()->from($form)->followingRedirects()->post(route('admin.customers.store'), $duplicate)->assertOk()
            ->assertSee('is-invalid', false)->assertSee('aria-describedby="customer-mobile-hint mobile-error"', false)->assertSee('id="mobile-error"', false)
            ->assertSee('This mobile number is already saved for another customer.')
            ->assertSee('Please fix the box marked in red below.')
            ->assertDontSee('The mobile has already been taken.');

        $this->web()->post(route('admin.customers.store'), $this->customerForm(['first_name' => '', 'mobile' => '9876500009', 'email' => 'not-an-email']))
            ->assertSessionHasErrors(['first_name' => 'Please enter the customer\'s first name.', 'email' => 'Please enter a valid email address, like name@example.com.']);

        $id = DB::table('customers')->where('business_id', $this->business)->value('id');
        $this->web()->post(route('admin.customers.customer-special-dates.store', $id), ['event_name' => 'Birthday', 'event_type' => 'birthday', 'event_date' => 'not a date'])
            ->assertSessionHasErrors(['event_date' => 'Please pick a real date, like 17 Dec 2026.']);
    }

    // DN-20 and the page name from Appendix A
    public function test_products_page_has_a_currency_list_inline_price_errors_status_words_and_an_empty_state(): void
    {
        $this->web()->get(route('admin.ai-content.catalog'))->assertOk()
            ->assertSee('<h1 class="h3 mb-0 fw-bold text-navy">Products</h1>', false)->assertDontSee('Product Catalog')->assertDontSee('Database-driven')
            ->assertSee('No products yet')->assertSee('Add your first product')
            ->assertSee('<option value="AED"', false);

        $this->web()->post(route('admin.ai-content.catalog.store'), ['name' => 'Bad Currency', 'price' => 10, 'currency' => 'XYZ', 'status' => 'active', 'branch_id' => 'business'])
            ->assertSessionHasErrors(['currency' => 'Please choose a currency from the list.']);
        $this->assertDatabaseMissing('catalog_products', ['name' => 'Bad Currency']);
        $this->web()->post(route('admin.ai-content.catalog.store'), ['name' => 'Default Currency', 'price' => 10, 'status' => 'active', 'branch_id' => 'business'])->assertSessionHasNoErrors();
        $this->web()->post(route('admin.ai-content.catalog.store'), ['name' => 'Lower Case Currency', 'price' => 10, 'currency' => 'aed', 'status' => 'active', 'branch_id' => 'business'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('catalog_products', ['name' => 'Default Currency', 'currency' => 'INR']);
        $this->assertDatabaseHas('catalog_products', ['name' => 'Lower Case Currency', 'currency' => 'AED']);

        $product = $this->product(['status' => 'out_of_stock']);
        $catalog = route('admin.ai-content.catalog');
        $this->web()->from($catalog)->put(route('admin.ai-content.catalog.update', $product->public_id), ['name' => $product->name, 'price' => -5, 'currency' => 'INR', 'status' => 'active', 'branch_id' => ''])
            ->assertRedirect($catalog.'#product-'.$product->public_id)
            ->assertSessionHasErrorsIn('product_'.$product->public_id, ['price' => 'Price cannot be less than 0.']);
        $this->assertSame(49900, (int) DB::table('catalog_products')->where('id', $product->id)->value('price_minor'));

        // The message is shown on that product's card, with the typed price kept, and not on the add form.
        $html = $this->web()->from($catalog)->followingRedirects()->put(route('admin.ai-content.catalog.update', $product->public_id), ['name' => $product->name, 'price' => -5, 'currency' => 'INR', 'status' => 'active', 'branch_id' => ''])
            ->assertOk()->assertSee('A product was not saved.')->assertDontSee('The product was not added.')->getContent();
        $card = Str::after($html, 'id="product-'.$product->public_id.'"');
        $this->assertStringContainsString('Price cannot be less than 0.', $card);
        $this->assertStringContainsString('value="-5"', $card);
        $this->assertStringNotContainsString('Price cannot be less than 0.', Str::before($html, 'id="product-'.$product->public_id.'"'));

        $html = $this->web()->get($catalog)->assertOk()->assertSee('Out of stock')->getContent();
        $this->assertStringNotContainsString('>out_of_stock<', $html);

        // An old product with an unknown currency still shows it and can be saved unchanged.
        $old = $this->product(['name' => 'Old Product', 'sku' => 'OLD-1', 'currency' => 'XYZ']);
        $this->web()->get($catalog)->assertOk()->assertSee('<option value="XYZ" selected>XYZ</option>', false);
        $this->web()->from($catalog)->put(route('admin.ai-content.catalog.update', $old->public_id), ['name' => 'Old Product', 'price' => 12, 'currency' => 'XYZ', 'status' => 'active', 'branch_id' => ''])->assertSessionHasNoErrors();
        $this->assertSame(1200, (int) DB::table('catalog_products')->where('id', $old->id)->value('price_minor'));
    }

    // DN-57
    public function test_product_search_ignores_letter_case_and_says_when_nothing_matches(): void
    {
        $this->product();
        $this->product(['name' => 'Other Item', 'sku' => 'OTH-9', 'description' => 'Something else']);
        $catalog = route('admin.ai-content.catalog');

        foreach (['qa test product', 'QA TEST PRODUCT', 'qa-test-001', 'Qa-Test-001', 'for testing'] as $search) {
            $this->web()->get($catalog.'?search='.urlencode($search))->assertOk()->assertSee('QA Test Product')->assertDontSee('Other Item');
        }
        $this->web()->get($catalog.'?search=nothing-here')->assertOk()
            ->assertSee('No products match &quot;nothing-here&quot;.', false)->assertSee('Clear search')->assertDontSee('No products yet');

        $publicId = DB::table('businesses')->where('id', $this->business)->value('public_id');
        $this->withToken($this->owner->createToken('deep-test')->plainTextToken)->withHeader('X-Business-Id', $publicId)
            ->getJson("/api/v1/businesses/{$publicId}/catalog/products?search=qa-test-001")
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.name', 'QA Test Product');
    }
}
