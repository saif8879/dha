<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class LaunchHardeningPhaseThirteenTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_web_responses_include_launch_security_headers(): void
    {
        $this->withoutVite()->get('/')->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Content-Security-Policy');
    }

    public function test_retention_command_is_dry_run_by_default_and_preserves_immutable_audit_logs(): void
    {
        $admin = User::query()->create(['public_id' => (string) Str::ulid(), 'name' => 'Launch Admin', 'email' => 'launch@example.test', 'password' => Hash::make('password'), 'status' => 'active', 'platform_role' => 'super_admin']);
        DB::table('audit_logs')->insert(['user_id' => $admin->id, 'event' => 'launch.test', 'created_at' => now()->subYears(5)->toDateTimeString()]);
        Artisan::call('platform:retention');
        $this->assertDatabaseHas('audit_logs', ['event' => 'launch.test']);
    }

    public function test_ordinary_user_cannot_cross_platform_boundary(): void
    {
        $user = User::query()->create(['public_id' => (string) Str::ulid(), 'name' => 'Tenant User', 'email' => 'tenant@example.test', 'password' => Hash::make('password'), 'status' => 'active', 'platform_role' => 'user']);
        $this->actingAs($user)->get('/admin/system-health')->assertForbidden();
        $this->actingAs($user)->post('/admin/feature-flags', [])->assertForbidden();
    }
}
