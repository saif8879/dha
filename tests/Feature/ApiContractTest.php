<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Tests\TestCase;

class ApiContractTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_all_pdf_contract_routes_are_registered(): void
    {
        $routes = collect(Route::getRoutes()->getRoutes())->filter(fn ($route) => str_starts_with((string) $route->getName(), 'api.v1.'));
        // 241 original contract routes + api.v1.support.attachment (auth:sanctum, ticket owner only)
        // + api.v1.obd.webhook (provider callback, shared-secret checked in the controller).
        $this->assertCount(243, $routes);
        $this->assertSame(243, $routes->map(fn ($route) => implode('|', $route->methods()).'|'.$route->uri())->unique()->count());
    }

    public function test_bootstrap_has_standard_envelope_and_no_internal_ids(): void
    {
        $response = $this->getJson('/api/v1/bootstrap');
        $response->assertOk()->assertHeader('X-Request-Id')->assertJsonPath('success', true)->assertJsonStructure(['data' => ['languages', 'countries', 'business_categories', 'customer_sources', 'dhanode_tools', 'minimum_app_version', 'minimum_app_build', 'force_update', 'play_store_url', 'update_message'], 'meta' => ['request_id']]);
        $this->assertArrayNotHasKey('id', $response->json('data.languages.0'));
    }

    public function test_protected_endpoint_uses_standard_unauthenticated_error(): void
    {
        $this->getJson('/api/v1/me')->assertUnauthorized()->assertJsonPath('error.code', 'UNAUTHENTICATED');
    }

    public function test_protected_api_without_accept_header_still_returns_json_unauthorized(): void
    {
        $this->get('/api/v1/me')
            ->assertUnauthorized()
            ->assertJsonPath('error.code', 'UNAUTHENTICATED');
    }

    public function test_cross_tenant_access_is_denied(): void
    {
        $user = User::create(['public_id' => (string) Str::ulid(), 'name' => 'Tester', 'email' => 'tester@example.test', 'mobile_country_code' => '+91', 'timezone' => 'Asia/Kolkata', 'platform_role' => 'user', 'status' => 'active']);
        $category = DB::table('business_categories')->insertGetId(['public_id' => (string) Str::ulid(), 'code' => 'test', 'name' => 'Test', 'is_active' => true, 'sort_order' => 1, 'created_at' => now(), 'updated_at' => now()]);
        $language = DB::table('languages')->value('id');
        $businessPublic = (string) Str::ulid();
        DB::table('businesses')->insert(['public_id' => $businessPublic, 'owner_user_id' => $user->id, 'category_id' => $category, 'name' => 'Foreign Business', 'slug' => 'foreign-business', 'default_language_id' => $language, 'timezone' => 'Asia/Kolkata', 'currency_code' => 'INR', 'date_format' => 'd-m-Y', 'status' => 'active', 'created_at' => now(), 'updated_at' => now()]);
        $token = $user->createToken('test')->plainTextToken;
        $this->withToken($token)->getJson("/api/v1/businesses/$businessPublic")->assertForbidden()->assertJsonPath('error.code', 'TENANT_ACCESS_DENIED');
    }

    public function test_idempotent_action_requires_key(): void
    {
        $user = User::create(['public_id' => (string) Str::ulid(), 'name' => 'Tester', 'email' => 'tester2@example.test', 'mobile_country_code' => '+91', 'timezone' => 'Asia/Kolkata', 'platform_role' => 'user', 'status' => 'active']);
        $this->withToken($user->createToken('test')->plainTextToken)->postJson('/api/v1/data-exports', [])->assertStatus(422)->assertJsonPath('error.code', 'IDEMPOTENCY_KEY_REQUIRED');
    }

    public function test_platform_endpoints_require_super_admin_role(): void
    {
        $user = User::create(['public_id' => (string) Str::ulid(), 'name' => 'Normal', 'email' => 'normal@example.test', 'mobile_country_code' => '+91', 'timezone' => 'Asia/Kolkata', 'platform_role' => 'user', 'status' => 'active']);
        $this->withToken($user->createToken('test')->plainTextToken)->getJson('/api/v1/platform/dashboard')->assertForbidden();
    }

    public function test_role_dashboard_requires_explicit_business_context(): void
    {
        $user = User::create(['public_id' => (string) Str::ulid(), 'name' => 'Employee', 'email' => 'employee@example.test', 'mobile_country_code' => '+91', 'timezone' => 'Asia/Kolkata', 'platform_role' => 'user', 'status' => 'active']);
        $this->withToken($user->createToken('test')->plainTextToken)->getJson('/api/v1/employee/dashboard')->assertStatus(422);
    }
}
