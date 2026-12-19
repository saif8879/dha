<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/** The "current" WhatsApp number and the Numbers page's connect, reconnect and filter options. */
class WhatsAppCurrentNumberTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function tenant(): array
    {
        $user = User::create(['public_id' => (string) Str::ulid(), 'name' => 'Owner', 'email' => Str::ulid().'@example.test', 'mobile_country_code' => '+91', 'timezone' => 'Asia/Kolkata', 'platform_role' => 'user', 'status' => 'active']);
        $businessId = DB::table('businesses')->insertGetId(['public_id' => (string) Str::ulid(), 'owner_user_id' => $user->id, 'category_id' => DB::table('business_categories')->value('id'),
            'name' => 'Current Number Shop', 'slug' => 'current-number-'.Str::lower(Str::random(6)), 'default_language_id' => DB::table('languages')->value('id'),
            'timezone' => 'Asia/Kolkata', 'currency_code' => 'INR', 'date_format' => 'd-m-Y', 'status' => 'active', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('business_user')->insert(['business_id' => $businessId, 'user_id' => $user->id, 'role_id' => DB::table('roles')->where('code', 'business_owner')->value('id'),
            'employment_status' => 'active', 'joined_at' => now(), 'is_primary' => true, 'created_at' => now(), 'updated_at' => now()]);

        return [$user, $businessId];
    }

    private function account(int $businessId, int $userId, string $key, string $status, string $number): string
    {
        $publicId = (string) Str::ulid();
        DB::table('whatsapp_accounts')->insert(['public_id' => $publicId, 'business_id' => $businessId, 'provider' => 'evolution', 'waba_id' => $key, 'phone_number_id' => $key,
            'display_phone_number' => $number, 'access_token_encrypted' => 'managed-by-server', 'connection_status' => $status, 'connected_by' => $userId,
            'connected_at' => $status === 'connected' ? now() : null, 'settings' => json_encode(['instance_name' => $key]), 'created_at' => now(), 'updated_at' => now()]);

        return $publicId;
    }

    public function test_numbers_page_offers_connect_reconnect_and_a_current_number(): void
    {
        [$user, $businessId] = $this->tenant();
        $web = fn () => $this->actingAs($user)->withSession(['active_business_id' => $businessId]);

        // Nothing connected yet: the page says so and offers the QR connect.
        $web()->get('/admin/whatsapp/whatsapp-accounts')->assertOk()->assertSee('No WhatsApp number is connected yet')->assertSee('Connect by QR')->assertSee('0 WhatsApp numbers are connected');

        $first = $this->account($businessId, $user->id, 'inst-first', 'connected', '+919900000001');
        $second = $this->account($businessId, $user->id, 'inst-second', 'connected', '+919900000002');
        $old = $this->account($businessId, $user->id, 'inst-old', 'disconnected', '+919900000003');
        $this->account($businessId, $user->id, 'inst-scan', 'qr_pending', 'Pending QR scan');

        // Set as current: one star per business, shown first.
        $web()->post("/admin/whatsapp/accounts/$second/default")->assertRedirect()->assertSessionHas('success');
        $this->assertSame([$second], DB::table('whatsapp_accounts')->where('business_id', $businessId)->where('is_default', true)->pluck('public_id')->all());
        $page = $web()->get('/admin/whatsapp/whatsapp-accounts')->assertOk()->assertSee('Current')->assertSee('Set as current')->assertDontSee('No WhatsApp number is connected yet')->assertDontSee('Pending QR scan');
        $this->assertSame([$second, $first], $page->viewData('accounts')->pluck('public_id')->all());
        $web()->post("/admin/whatsapp/accounts/$first/default")->assertRedirect();
        $this->assertSame([$first], DB::table('whatsapp_accounts')->where('business_id', $businessId)->where('is_default', true)->pluck('public_id')->all());

        // A disconnected number is never current, and it shows under the Disconnected filter with a Reconnect button.
        $web()->post("/admin/whatsapp/accounts/$old/default")->assertStatus(422);
        $web()->get('/admin/whatsapp/whatsapp-accounts?status=disconnected')->assertOk()->assertSee('+919900000003')->assertSee('Reconnect')->assertDontSee('+919900000001');
        $web()->get('/admin/whatsapp/whatsapp-accounts?status=all')->assertOk()->assertSee('+919900000003')->assertSee('+919900000001')->assertDontSee('Pending QR scan');

        config(['services.evolution.enabled' => true, 'services.evolution.base_url' => 'https://evolution.test', 'services.evolution.api_key' => 'secret']);
        // The connect page pre-ticks "current" only while the business has no current number.
        $web()->get('/admin/whatsapp/connect-whatsapp-account')->assertOk()->assertSee('Use as the current WhatsApp number')->assertDontSee('name="make_default" value="1" checked', false);
        DB::table('whatsapp_accounts')->where('business_id', $businessId)->update(['is_default' => false]);
        $web()->get('/admin/whatsapp/connect-whatsapp-account')->assertOk()->assertSee('name="make_default" value="1" checked', false);

        // The inbox lists the current number first.
        DB::table('whatsapp_accounts')->where('public_id', $second)->update(['is_default' => true]);
        $this->assertSame([$second, $first], $web()->get('/admin/whatsapp/whatsapp-inbox')->assertOk()->viewData('accounts')->pluck('public_id')->all());
    }
}
