<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class BusinessBranchDefaultsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_business_and_branch_defaults_are_owned_by_the_server(): void
    {
        $user = User::create([
            'public_id' => (string) Str::ulid(),
            'name' => 'Owner',
            'email' => 'defaults@example.test',
            'mobile_country_code' => '+91',
            'timezone' => 'Asia/Kolkata',
            'platform_role' => 'user',
            'status' => 'active',
        ]);
        $token = $user->createToken('test')->plainTextToken;
        $category = DB::table('business_categories')->where('is_active', true)->first();

        $business = $this->withToken($token)->postJson('/api/v1/businesses', [
            'name' => 'Dhanode Brand',
            'category_public_id' => $category->public_id,
            'website_url' => 'Dhanode.com',
            'language_code' => 'hi',
            'timezone' => 'America/New_York',
            'currency_code' => 'USD',
        ])->assertCreated();

        $businessId = $business->json('data.public_id');
        $this->assertDatabaseHas('businesses', [
            'public_id' => $businessId,
            'website_url' => 'https://Dhanode.com',
            'timezone' => 'Asia/Kolkata',
            'currency_code' => 'INR',
        ]);

        $headers = ['X-Business-Id' => $businessId];
        $first = $this->withToken($token)->withHeaders($headers)->postJson(
            "/api/v1/businesses/{$businessId}/branches",
            [
                'name' => 'Pune',
                'code' => 'CUSTOM',
                'timezone' => 'Europe/London',
                'phone_country_code' => '+44',
                'phone' => '9876543210',
            ]
        )->assertCreated();
        $second = $this->withToken($token)->withHeaders($headers)->postJson(
            "/api/v1/businesses/{$businessId}/branches",
            ['name' => 'Mumbai']
        )->assertCreated();

        $first->assertJsonPath('data.code', 'DN001')
            ->assertJsonPath('data.phone_country_code', '+91')
            ->assertJsonPath('data.timezone', 'Asia/Kolkata');
        $second->assertJsonPath('data.code', 'DN002');
    }

    public function test_gst_is_normalized_and_unique_while_business_names_can_repeat(): void
    {
        $firstOwner = User::create([
            'public_id' => (string) Str::ulid(), 'name' => 'First Owner',
            'email' => 'first-gst@example.test', 'mobile_country_code' => '+91',
            'timezone' => 'Asia/Kolkata', 'platform_role' => 'user', 'status' => 'active',
        ]);
        $secondOwner = User::create([
            'public_id' => (string) Str::ulid(), 'name' => 'Second Owner',
            'email' => 'second-gst@example.test', 'mobile_country_code' => '+91',
            'timezone' => 'Asia/Kolkata', 'platform_role' => 'user', 'status' => 'active',
        ]);
        $category = DB::table('business_categories')->where('is_active', true)->first();
        $payload = [
            'name' => 'Sharma Traders',
            'category_public_id' => $category->public_id,
            'gst_number' => '27aabcd1234e1z5',
        ];

        $this->withToken($firstOwner->createToken('first-gst')->plainTextToken)
            ->postJson('/api/v1/businesses', $payload)->assertCreated()
            ->assertJsonPath('data.gst_number', '27AABCD1234E1Z5');

        $this->app['auth']->forgetGuards();
        $this->withToken($secondOwner->createToken('second-gst')->plainTextToken)
            ->postJson('/api/v1/businesses', $payload)->assertUnprocessable()
            ->assertJsonFragment(['message' => 'GST number is already registered to another business.']);
        $this->assertSame(1, DB::table('businesses')->where('name', 'Sharma Traders')->count());
    }

    public function test_one_registration_otp_is_enough_to_continue(): void
    {
        $email = 'single-otp@example.test';
        $mobile = '9000000042';
        $start = $this->postJson('/api/v1/auth/register/start', [
            'name' => 'Single OTP',
            'email' => $email,
            'mobile_country_code' => '+91',
            'mobile' => $mobile,
            'terms_accepted' => true,
        ])->assertCreated();

        // When a mobile number is given, the single registration OTP goes by SMS only
        // (see OtpDeliveryFlowTest); no email OTP exists, so verify-email must be refused.
        $start->assertJsonPath('data.otp_delivery.mobile', 'sent')->assertJsonMissingPath('data.otp_delivery.email');
        $this->assertSame(1, DB::table('otp_requests')->count());
        $this->assertDatabaseMissing('otp_requests', ['channel' => 'email']);
        DB::table('otp_requests')->where('destination', '+91'.$mobile)
            ->update(['otp_hash' => Hash::make('123456')]);

        $this->postJson('/api/v1/auth/register/verify-email', [
            'registration_token' => $start->json('data.registration_token'),
            'otp' => '123456',
        ])->assertUnprocessable();

        $this->postJson('/api/v1/auth/register/verify-mobile', [
            'registration_token' => $start->json('data.registration_token'),
            'otp' => '123456',
        ])->assertOk()
            ->assertJsonPath('data.verification_requirement_met', true)
            ->assertJsonPath('data.next_action', 'organization');

        $this->assertDatabaseHas('users', [
            'email' => $email,
            'mobile' => $mobile,
        ]);
        $this->assertNotNull(User::where('email', $email)->value('mobile_verified_at'));
        $this->assertNull(User::where('email', $email)->value('email_verified_at'));
    }
}
