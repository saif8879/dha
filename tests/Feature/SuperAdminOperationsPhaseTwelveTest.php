<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class SuperAdminOperationsPhaseTwelveTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_every_platform_control_plane_rejects_ordinary_users(): void
    {
        $u = $this->user('user');
        $this->actingAs($u)->get('/admin/dashboard')->assertForbidden();
        $this->actingAs($u)->get('/super-admin/platform-dashboard/platform-overview-dashboard')->assertForbidden();
        auth()->logout();
        $this->get('/super-admin/platform-dashboard/platform-overview-dashboard')->assertRedirect('/admin/ganpatibappa.morya2027');
    }

    public function test_business_status_requires_confirmation_reason_and_records_complete_audit(): void
    {
        $a = $this->user('super_admin');
        $business = DB::table('businesses')->insertGetId(['public_id' => (string) Str::ulid(), 'owner_user_id' => $a->id, 'category_id' => DB::table('business_categories')->value('id'), 'name' => 'Controlled Tenant', 'slug' => 'controlled-tenant', 'default_language_id' => DB::table('languages')->value('id'), 'timezone' => 'Asia/Kolkata', 'currency_code' => 'INR', 'date_format' => 'd-m-Y', 'status' => 'active', 'created_at' => now(), 'updated_at' => now()]);
        $public = DB::table('businesses')->where('id', $business)->value('public_id');
        $this->actingAs($a)->patch('/admin/businesses/'.$public.'/status', ['status' => 'suspended'])->assertSessionHasErrors(['reason', 'confirm_target']);
        $this->actingAs($a)->patch('/admin/businesses/'.$public.'/status', ['status' => 'suspended', 'confirm_target' => 'Controlled Tenant', 'reason' => 'Confirmed abuse investigation requires suspension'])->assertRedirect();
        $this->assertDatabaseHas('businesses', ['id' => $business, 'status' => 'suspended']);
        $log = DB::table('audit_logs')->where('event', 'platform.business.status')->first();
        $this->assertSame($a->id, (int) $log->user_id);
        $this->assertNotEmpty($log->ip_address);
        $this->assertStringContainsString('Confirmed abuse investigation', $log->new_values);
        $this->assertNotEmpty($log->created_at);
    }

    public function test_dashboard_degrades_with_warning_when_optional_metric_table_is_missing(): void
    {
        $a = $this->user('super_admin');
        Schema::rename('credit_wallets', 'credit_wallets_missing');
        $this->actingAs($a)->get('/admin/dashboard')->assertOk()->assertSee('Some metrics are degraded')->assertSee('Credit totals is temporarily unavailable.');
    }

    public function test_feature_flag_change_is_validated_and_audited(): void
    {
        $a = $this->user('super_admin');
        $this->actingAs($a)->post('/admin/feature-flags', ['key' => 'ai.motion.enabled', 'name' => 'AI Motion', 'enabled' => 1, 'rules' => '{"percentage":25}', 'reason' => 'Controlled rollout for production validation'])->assertRedirect();
        $this->assertDatabaseHas('platform_feature_flags', ['key' => 'ai.motion.enabled', 'enabled' => 1]);
        $this->assertDatabaseHas('audit_logs', ['event' => 'platform.feature_flag.updated', 'auditable_id' => 'ai.motion.enabled']);
    }

    private function user(string $role): User
    {
        return User::create(['public_id' => (string) Str::ulid(), 'name' => Str::headline($role), 'email' => $role.Str::lower(Str::random(6)).'@example.test', 'mobile_country_code' => '+91', 'timezone' => 'Asia/Kolkata', 'platform_role' => $role, 'status' => 'active', 'password' => Hash::make('Admin@123')]);
    }
}
