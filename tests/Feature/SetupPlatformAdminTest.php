<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class SetupPlatformAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_admin_can_sign_in_and_must_enrol_in_two_factor_authentication(): void
    {
        config(['launch.super_admin_require_2fa' => true]);
        $password = Str::random(32);
        $this->artisan('admin:setup')
            ->expectsQuestion('Admin email', 'Admin@example.test')
            ->expectsConfirmation('Create a super admin with full platform access for admin@example.test?', 'yes')
            ->expectsQuestion('New password (16+ characters, maximum 72 bytes)', $password)
            ->expectsQuestion('Confirm password', $password)
            ->assertSuccessful();

        $user = User::where('email', 'admin@example.test')->sole();
        $this->assertTrue(Hash::check($password, $user->password));
        $this->assertDatabaseCount('business_user', 0);
        $this->post('/admin/ganpatibappa.morya2027', ['email' => $user->email, 'password' => $password])
            ->assertRedirect('/admin/dashboard');
        $this->assertAuthenticatedAs($user);
        $this->get('/admin/dashboard')->assertRedirect('/admin/security/two-factor');
        $this->get('/admin/security/two-factor')->assertOk();

        $this->artisan('admin:setup')->expectsQuestion('Admin email', $user->email)->assertSuccessful();
        $this->assertSame($user->password, $user->fresh()->password);
    }

    public function test_existing_business_account_is_not_promoted(): void
    {
        $user = User::create([
            'public_id' => (string) Str::ulid(), 'email' => 'Member@example.test',
            'name' => 'Member', 'status' => 'active', 'platform_role' => 'user',
        ]);
        $this->artisan('admin:setup')->expectsQuestion('Admin email', 'member@example.test')->assertFailed();
        $this->assertSame('user', $user->fresh()->platform_role);
        $this->assertDatabaseCount('users', 1);
    }

    public function test_production_setup_rejects_disabled_two_factor_or_test_otp(): void
    {
        $this->app['env'] = 'production';
        config(['launch.super_admin_require_2fa' => false, 'auth_otp.temporary_enabled' => false]);
        $this->artisan('admin:setup')->assertFailed();
        config(['launch.super_admin_require_2fa' => true, 'auth_otp.temporary_enabled' => true]);
        $this->artisan('admin:setup')->assertFailed();
        $this->assertDatabaseCount('users', 0);
    }
}
