<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\WebParity\WebParityAuditService;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\WebParityStagingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class WebParityAuditTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_phase_zero_page_is_protected_and_available_to_super_admin(): void
    {
        $this->get('/admin/web-parity')->assertRedirect('/admin/ganpatibappa.morya2027');
        $regular = $this->user('user');
        $this->actingAs($regular)->get('/admin/web-parity')->assertForbidden();
        $admin = $this->user('super_admin');
        $this->actingAs($admin)->get('/admin/web-parity')->assertOk()->assertSee('App → Web Parity Control')->assertSee('/dashboard');
        $this->actingAs($admin)->get('/admin/web-parity/export')->assertOk()->assertHeader('content-type', 'application/json');
    }

    public function test_staging_fixture_covers_multiple_businesses_branches_and_roles(): void
    {
        $this->seed(WebParityStagingSeeder::class);
        $this->assertDatabaseCount('businesses', 2);
        $this->assertDatabaseCount('branches', 4);
        $this->assertDatabaseHas('users', ['email' => 'parity.owner@example.test']);
        $this->assertDatabaseHas('users', ['email' => 'parity.manager@example.test']);
        $this->assertDatabaseHas('users', ['email' => 'parity.employee@example.test']);
    }

    public function test_snapshot_covers_every_flutter_route_and_api_contract_is_frozen(): void
    {
        $snapshot = app(WebParityAuditService::class)->snapshot();
        $this->assertGreaterThan(50, $snapshot['summary']['flutter_routes']);
        $this->assertCount($snapshot['summary']['flutter_routes'], $snapshot['matrix']);
        $expected = json_decode(file_get_contents(base_path('contracts/api_v1_routes.json')), true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame($expected, $snapshot['api_contract'], 'API v1 route contract changed. Review and intentionally regenerate the contract snapshot.');
    }

    private function user(string $role): User
    {
        return User::create(['public_id' => (string) Str::ulid(), 'name' => ucfirst($role), 'email' => $role.Str::lower(Str::random(5)).'@example.test', 'mobile_country_code' => '+91', 'timezone' => 'Asia/Kolkata', 'platform_role' => $role, 'status' => 'active', 'password' => Hash::make('Admin@123')]);
    }
}
