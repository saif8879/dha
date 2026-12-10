<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PersonalDetailsProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_update_validated_personal_details(): void
    {
        $user = User::create([
            'public_id' => (string) Str::ulid(),
            'name' => 'Old Name',
            'email' => 'old-profile@example.test',
            'mobile_country_code' => '+91',
            'mobile' => '9000000012',
            'email_verified_at' => now(),
            'mobile_verified_at' => now(),
            'timezone' => 'Asia/Kolkata',
            'platform_role' => 'user',
            'status' => 'active',
        ]);
        Sanctum::actingAs($user);

        $this->putJson('/api/v1/me/profile', [
            'name' => 'Sudarshan Kumar',
            'email' => 'new-profile@example.test',
            'mobile_country_code' => '+91',
            'mobile' => '9876543210',
            'timezone' => 'Asia/Kolkata',
        ])->assertOk()
            ->assertJsonPath('data.name', 'Sudarshan Kumar')
            ->assertJsonPath('data.email', 'new-profile@example.test')
            ->assertJsonPath('data.mobile', '9876543210')
            ->assertJsonPath('data.mobile_country_code', '+91');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Sudarshan Kumar',
            'email' => 'new-profile@example.test',
            'mobile' => '9876543210',
        ]);
        $this->assertNull($user->fresh()->email_verified_at);
        $this->assertNull($user->fresh()->mobile_verified_at);
    }

    public function test_personal_details_reject_numbers_in_name_and_letters_in_mobile(): void
    {
        $user = User::create([
            'public_id' => (string) Str::ulid(),
            'name' => 'Profile User',
            'email' => 'validation-profile@example.test',
            'mobile_country_code' => '+91',
            'timezone' => 'Asia/Kolkata',
            'platform_role' => 'user',
            'status' => 'active',
        ]);
        Sanctum::actingAs($user);

        $this->putJson('/api/v1/me/profile', [
            'name' => 'User 123',
            'mobile_country_code' => '+91',
            'mobile' => '98AB543210',
        ])->assertUnprocessable()
            ->assertJsonStructure([
                'error' => ['fields' => ['name', 'mobile']],
            ]);
    }

    public function test_personal_details_enforce_name_and_email_length_limits(): void
    {
        $user = User::create([
            'public_id' => (string) Str::ulid(),
            'name' => 'Profile User',
            'email' => 'limits-profile@example.test',
            'mobile_country_code' => '+91',
            'timezone' => 'Asia/Kolkata',
            'platform_role' => 'user',
            'status' => 'active',
        ]);
        Sanctum::actingAs($user);

        $this->putJson('/api/v1/me/profile', [
            'name' => str_repeat('A', 31),
            'email' => str_repeat('a', 29).'@example.test',
        ])->assertUnprocessable()
            ->assertJsonStructure([
                'error' => ['fields' => ['name', 'email']],
            ]);
    }
}
