<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class WebOperationsPhaseElevenTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware();
    }

    public function test_credit_pack_order_is_idempotent_pending_and_does_not_credit_wallet(): void
    {
        $x = $this->tenant('billing');
        DB::table('credit_wallets')->insert(['business_id' => $x['business'], 'balance' => 100, 'reserved_balance' => 20, 'lifetime_purchased' => 100, 'lifetime_consumed' => 0, 'version' => 1, 'created_at' => now(), 'updated_at' => now()]);
        $pack = DB::table('credit_packs')->where('is_active', true)->first();
        $data = ['credit_pack_id' => $pack->id, 'idempotency_key' => 'phase11same'];
        $this->actingAs($x['user'])->withSession(['active_business_id' => $x['business']])->post('/admin/billing-credits/buy-credit-pack', $data)->assertRedirect('/admin/billing-credits/orders');
        $this->actingAs($x['user'])->withSession(['active_business_id' => $x['business']])->post('/admin/billing-credits/buy-credit-pack', $data);
        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseHas('orders', ['status' => 'pending_payment']);
        $this->assertSame(100, (int) DB::table('credit_wallets')->where('business_id', $x['business'])->value('balance'));
        $this->assertDatabaseHas('audit_logs', ['event' => 'credit_order.created_pending_payment']);
    }

    public function test_notifications_are_user_scoped_and_read_all_is_dynamic(): void
    {
        $a = $this->tenant('notify-a');
        $b = $this->tenant('notify-b');
        foreach ([[$a['user'], null], [$b['user'], null]] as [$u,$read]) {
            DB::table('notifications')->insert(['id' => (string) Str::uuid(), 'type' => 'test', 'notifiable_type' => $u->getMorphClass(), 'notifiable_id' => (string) $u->id, 'data' => json_encode(['title' => 'Only mine']), 'read_at' => $read, 'created_at' => now(), 'updated_at' => now()]);
        }$this->actingAs($a['user'])->withSession(['active_business_id' => $a['business']])->get('/admin/integrations-system/notifications')->assertOk()->assertViewHas('unreadCount', 1);
        $this->actingAs($a['user'])->withSession(['active_business_id' => $a['business']])->post('/admin/integrations-system/notifications/read-all')->assertRedirect();
        $this->assertSame(1, DB::table('notifications')->whereNotNull('read_at')->count());
    }

    public function test_ticket_and_invoice_access_is_tenant_safe(): void
    {
        $a = $this->tenant('safe-a');
        $b = $this->tenant('safe-b');
        $ticket = DB::table('support_tickets')->insertGetId(['public_id' => (string) Str::ulid(), 'business_id' => $b['business'], 'user_id' => $b['user']->id, 'ticket_number' => 'TCK-SAFE', 'description' => 'private', 'status' => 'open', 'created_at' => now(), 'updated_at' => now()]);
        $this->actingAs($a['user'])->withSession(['active_business_id' => $a['business']])->get('/admin/integrations-system/ticket-conversation/'.$ticket)->assertNotFound();
        $order = DB::table('orders')->insertGetId(['public_id' => (string) Str::ulid(), 'business_id' => $b['business'], 'user_id' => $b['user']->id, 'order_number' => 'ORD-SAFE', 'order_type' => 'credit_pack', 'subtotal_minor' => 1, 'tax_minor' => 0, 'discount_minor' => 0, 'total_minor' => 1, 'currency' => 'INR', 'status' => 'paid', 'created_at' => now(), 'updated_at' => now()]);
        $invoice = (string) Str::ulid();
        DB::table('invoices')->insert(['public_id' => $invoice, 'business_id' => $b['business'], 'order_id' => $order, 'invoice_number' => 'INV-SAFE', 'subtotal_minor' => 1, 'tax_minor' => 0, 'total_minor' => 1, 'currency' => 'INR', 'billing_details' => json_encode([]), 'status' => 'paid', 'created_at' => now(), 'updated_at' => now()]);
        $this->actingAs($a['user'])->withSession(['active_business_id' => $a['business']])->get('/admin/billing-credits/invoices/'.$invoice.'/download')->assertNotFound();
    }

    private function tenant(string $slug): array
    {
        $u = User::create(['public_id' => (string) Str::ulid(), 'name' => 'P11 '.$slug, 'email' => $slug.'@example.test', 'mobile_country_code' => '+91', 'timezone' => 'Asia/Kolkata', 'platform_role' => 'user', 'status' => 'active']);
        $cat = DB::table('business_categories')->value('id') ?: DB::table('business_categories')->insertGetId(['public_id' => (string) Str::ulid(), 'code' => 'phase11', 'name' => 'Phase 11', 'is_active' => true, 'sort_order' => 1, 'created_at' => now(), 'updated_at' => now()]);
        $lang = DB::table('languages')->value('id') ?: DB::table('languages')->insertGetId(['code' => 'en', 'name' => 'English', 'native_name' => 'English', 'is_active' => true, 'sort_order' => 1, 'created_at' => now(), 'updated_at' => now()]);
        $b = DB::table('businesses')->insertGetId(['public_id' => (string) Str::ulid(), 'owner_user_id' => $u->id, 'category_id' => $cat, 'name' => 'Business '.$slug, 'slug' => $slug, 'default_language_id' => $lang, 'timezone' => 'Asia/Kolkata', 'currency_code' => 'INR', 'date_format' => 'd-m-Y', 'status' => 'active', 'created_at' => now(), 'updated_at' => now()]);

        return ['user' => $u, 'business' => $b];
    }
}
