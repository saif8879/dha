<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Auth\OtpDeliveryService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Mockery;
use Tests\TestCase;

class WebPortalActivationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_business_web_pages_resolve_the_authenticated_users_real_context(): void
    {
        [$user, $business] = $this->businessMember();

        $this->actingAs($user)->get('/admin/dashboard/owner-dashboard')
            ->assertOk()
            ->assertSee($business->name)
            ->assertDontSee('Demo Business');

        $this->assertSame($business->id, session('active_business_id'));
    }

    public function test_web_login_dispatches_otp_through_the_shared_delivery_service(): void
    {
        [$user] = $this->businessMember();
        $delivery = Mockery::mock(OtpDeliveryService::class);
        $delivery->shouldReceive('send')->once()
            ->with('email', $user->email, Mockery::pattern('/^\d{6}$/'), 'login');
        $this->app->instance(OtpDeliveryService::class, $delivery);

        $this->post('/admin/authentication/login-email-or-mobile', ['login' => $user->email])
            ->assertRedirect('/admin/authentication/otp-verification');

        $this->assertDatabaseHas('otp_requests', [
            'user_id' => $user->id,
            'destination' => $user->email,
            'purpose' => 'login',
        ]);
    }

    public function test_business_web_logout_invalidates_the_authenticated_session(): void
    {
        [$user] = $this->businessMember();

        $this->actingAs($user)->post('/admin/authentication/logout')
            ->assertRedirect('/admin/authentication/login-email-or-mobile');

        $this->assertGuest();
    }

    public function test_legacy_dashboard_opens_the_owner_dashboard_with_current_business_context(): void
    {
        [$user, $business] = $this->businessMember();

        $response = $this->actingAs($user)->get('/dashboard');
        $response->assertRedirect('/admin/dashboard/owner-dashboard');

        $this->followRedirects($response)
            ->assertOk()
            ->assertSee($business->name);
    }
    public function test_ai_studio_web_pages_render_and_same_app_api_accepts_web_session(): void
    {
        [$user, $business] = $this->businessMember();

        foreach ([
            '/admin/ai-content/brand-ambassadors',
            '/admin/ai-content/image-generation',
            '/admin/ai-content/video-generation',
            '/admin/ai-content/generated-assets',
        ] as $url) {
            $this->actingAs($user)->get($url)->assertOk();
        }

        $this->actingAs($user)
            ->withHeader('X-Business-Id', $business->public_id)
            ->getJson("/api/v1/businesses/{$business->public_id}/image-generation/configuration")
            ->assertOk()
            ->assertJsonStructure(['data' => ['image_models', 'aspect_ratios', 'styles', 'wallet_balance']]);
    }
    private function businessMember(): array
    {
        $user = User::create([
            'public_id' => (string) Str::ulid(),
            'name' => 'Web Portal Owner',
            'email' => Str::ulid().'@example.test',
            'mobile_country_code' => '+91',
            'timezone' => 'Asia/Kolkata',
            'platform_role' => 'user',
            'status' => 'active',
        ]);
        $business = (object) [
            'public_id' => (string) Str::ulid(),
            'id' => null,
            'name' => 'Dynamic Web Business',
        ];
        $business->id = DB::table('businesses')->insertGetId([
            'public_id' => $business->public_id,
            'owner_user_id' => $user->id,
            'category_id' => DB::table('business_categories')->value('id'),
            'name' => $business->name,
            'slug' => 'dynamic-web-business-'.Str::lower(Str::random(6)),
            'default_language_id' => DB::table('languages')->value('id'),
            'timezone' => 'Asia/Kolkata',
            'currency_code' => 'INR',
            'date_format' => 'd-m-Y',
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('business_user')->insert([
            'business_id' => $business->id,
            'user_id' => $user->id,
            'role_id' => DB::table('roles')->where('code', 'business_owner')->value('id'),
            'employment_status' => 'active',
            'joined_at' => now(),
            'is_primary' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return [$user, $business];
    }
}
