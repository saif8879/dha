<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\WebParityStagingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

/** Every old platform address must open, or lead to a page that opens. 46 of them used to crash. */
class PlatformAddressesTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $member;

    private object $business;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->seed([DatabaseSeeder::class, WebParityStagingSeeder::class]);
        $this->admin = User::where('email', 'parity.owner@example.test')->firstOrFail();
        $this->member = User::where('email', 'parity.employee@example.test')->firstOrFail();
        $this->business = DB::table('businesses')->where('slug', 'web-parity-north')->first();
        $this->admin->forceFill(['platform_role' => 'super_admin'])->save();
    }

    public function test_every_address_opens_without_records(): void
    {
        $ticket = $this->ticket();
        $this->openEverything($ticket);
    }

    public function test_every_address_opens_with_records_and_lists_them(): void
    {
        [$ticket, $seen] = $this->records();
        $this->openEverything($ticket);
        foreach ($seen as $page => $texts) {
            $response = $this->get('/super-admin/'.$page)->assertOk();
            foreach ($texts as $text) {
                $response->assertSee($text);
            }
            foreach (['SECRET', 'PRIVATE'] as $hidden) {
                $response->assertDontSee($hidden);
            }
        }
        $this->get('/super-admin/plans-revenue/failed-payment-monitor')->assertDontSee('INR 750.00');
        $this->get('/super-admin/user-access/platform-admin-accounts')->assertDontSee($this->member->email);
        $this->get('/super-admin/plans-revenue/subscriptions?business='.$this->business->public_id)->assertViewHas('reportRows', fn ($rows) => $rows->total() === 1);
        $this->get('/super-admin/plans-revenue/subscriptions?business=999999')->assertViewHas('reportRows', fn ($rows) => $rows->total() === 0);
    }

    public function test_unknown_numbers_say_not_found(): void
    {
        $this->actingAs($this->admin);
        foreach (['operations-support/ticket-details-internal-notes', 'user-access/user-sessions-devices', 'business-management/business-usage'] as $page) {
            foreach (['999999', 'nothing'] as $id) {
                $this->get('/super-admin/'.$page.'/'.$id)->assertNotFound();
            }
        }
    }

    public function test_business_users_and_guests_stay_out(): void
    {
        $ticket = $this->ticket();
        $this->actingAs($this->member);
        foreach ($this->addresses($ticket) as $address) {
            $this->get($address)->assertForbidden();
        }
        auth()->logout();
        foreach ($this->addresses($ticket) as $address) {
            $this->get($address)->assertRedirect('/admin/ganpatibappa.morya2027');
        }
    }

    private function openEverything(int $ticket): void
    {
        $this->actingAs($this->admin);
        $addresses = $this->addresses($ticket);
        $this->assertGreaterThan(85, count($addresses));
        foreach ($addresses as $address) {
            $response = $this->followingRedirects()->get($address);
            $this->assertSame(200, $response->getStatusCode(), $address);
        }
    }

    /** @return list<string> */
    private function addresses(int $ticket): array
    {
        return collect(Route::getRoutes()->getRoutes())
            ->filter(fn ($route) => str_starts_with($route->uri(), 'super-admin/') && in_array('GET', $route->methods(), true))
            ->map(fn ($route) => '/'.str_replace(['{attachment}', '{id}'], [(string) DB::table('support_ticket_attachments')->max('id'), (string) match (true) {
                str_contains($route->uri(), '/user-access/') => $this->member->id,
                str_contains($route->uri(), '/operations-support/') => $ticket,
                default => $this->business->id,
            }], $route->uri()))->values()->all();
    }

    private function ticket(): int
    {
        $now = ['created_at' => now(), 'updated_at' => now()];
        $ticket = DB::table('support_tickets')->insertGetId($now + ['public_id' => (string) Str::ulid(), 'business_id' => $this->business->id, 'user_id' => $this->member->id, 'ticket_number' => 'TCK-1', 'category' => 'billing', 'subject' => 'Invoice is missing', 'description' => 'Where is it?', 'priority' => 'high', 'status' => 'open']);
        $message = DB::table('support_ticket_messages')->insertGetId($now + ['ticket_id' => $ticket, 'sender_user_id' => $this->member->id, 'message' => 'Where is it? <script>bad()</script>', 'is_internal' => '0']);
        DB::table('support_ticket_messages')->insert($now + ['ticket_id' => $ticket, 'sender_user_id' => $this->admin->id, 'message' => 'Asked accounts', 'is_internal' => '1']);
        DB::table('support_ticket_attachments')->insert($now + ['ticket_message_id' => $message, 'file_path' => 'PRIVATE/path.png', 'original_name' => 'screen.png', 'file_size' => 10]);

        Storage::disk('local')->put('PRIVATE/path.png', 'x');

        return $ticket;
    }

    /** Saves one record for each list. @return array{int, array<string, list<string>>} */
    private function records(): array
    {
        $id = fn () => (string) Str::ulid();
        $now = ['created_at' => now(), 'updated_at' => now()];
        $base = ['business_id' => $this->business->id];
        $add = fn (string $table, array $values) => DB::table($table)->insertGetId($values + (DB::getSchemaBuilder()->hasColumn($table, 'updated_at') ? $now : []));
        [$oldPlan, $newPlan] = DB::table('plans')->orderBy('id')->limit(2)->get()->all();

        $subscription = $add('subscriptions', $base + ['public_id' => $id(), 'plan_id' => $newPlan->id, 'status' => 'active', 'current_period_start' => '2026-03-04', 'current_period_end' => '2027-03-04', 'auto_renew' => '1']);
        $add('subscription_changes', ['subscription_id' => $subscription, 'old_plan_id' => $oldPlan->id, 'new_plan_id' => $newPlan->id, 'change_type' => 'direct', 'effective_at' => now(), 'proration_amount_minor' => 0, 'requested_by' => $this->admin->id]);
        $order = $add('orders', $base + ['public_id' => $id(), 'user_id' => $this->admin->id, 'plan_id' => $newPlan->id, 'order_number' => 'ORD-77', 'order_type' => 'subscription', 'subtotal_minor' => 75000, 'tax_minor' => 0, 'discount_minor' => 0, 'total_minor' => 75000, 'currency' => 'INR', 'status' => 'paid']);
        foreach ([['paid', 75000, null], ['failed', 12300, 'Card was refused']] as [$status, $amount, $reason]) {
            $add('payments', $base + ['public_id' => $id(), 'order_id' => $order, 'provider' => 'razorpay', 'amount_minor' => $amount, 'currency' => 'INR', 'status' => $status, 'failure_reason' => $reason, 'provider_payload' => '{"card":"PRIVATE"}']);
        }
        $coupon = $add('coupons', ['code' => 'DIWALI', 'name' => 'Diwali', 'discount_type' => 'percentage', 'discount_value' => 10, 'is_active' => '1']);
        DB::table('coupon_uses')->insert($base + ['coupon_id' => $coupon, 'order_id' => $order, 'discount_minor' => 4500, 'used_at' => now()]);

        $wallet = DB::table('credit_wallets')->where($base)->value('id') ?: $add('credit_wallets', $base + ['balance' => 90, 'reserved_balance' => 5, 'lifetime_purchased' => 100, 'lifetime_consumed' => 10, 'version' => 1]);
        $add('credit_transactions', $base + ['public_id' => $id(), 'wallet_id' => $wallet, 'transaction_type' => 'whatsapp_ai_reply', 'direction' => 'debit', 'credits' => 10, 'balance_before' => 100, 'balance_after' => 90, 'idempotency_key' => $id(), 'description' => 'Reply sent', 'created_at' => now()]);
        $add('credit_reservations', $base + ['public_id' => $id(), 'wallet_id' => $wallet, 'credits' => 5, 'purpose' => 'ai_video', 'idempotency_key' => $id(), 'status' => 'reserved', 'reserved_at' => now()]);

        $provider = $add('ai_providers', ['code' => 'north-ai', 'name' => 'North AI', 'provider_type' => 'chat', 'is_active' => true, 'settings' => '{"k":"SECRET"}']);
        $model = $add('ai_models', ['provider_id' => $provider, 'code' => 'north-1', 'name' => 'North One', 'model_type' => 'chat', 'supports_tools' => false, 'supports_vision' => false, 'is_active' => false]);
        $rate = $add('credit_rate_cards', ['feature_code' => 'north_feature', 'provider_id' => $provider, 'model_id' => $model, 'unit_type' => 'generation', 'unit_size' => 1, 'credits_per_unit' => 7, 'minimum_credits' => 2, 'is_active' => '1']);
        // Credit Prices is sorted by feature, then id, 25 to a page, and each new AI model adds a seeded rate card that
        // sorts before this one: look on the page it is on.
        $before = DB::table('credit_rate_cards')->where('feature_code', '<', 'north_feature')
            ->orWhere(fn ($q) => $q->where('feature_code', 'north_feature')->where('id', '<', $rate))->count();
        $ratePage = intdiv($before, 25) + 1;
        $add('ai_provider_credentials', ['provider_id' => $provider, 'credential_name' => 'Main key', 'credentials_encrypted' => 'SECRET', 'is_platform_default' => true, 'status' => 'active', 'created_by' => $this->admin->id]);
        DB::table('business_ai_settings')->where($base)->delete();
        $add('business_ai_settings', $base + ['chat_model_id' => $model, 'embedding_model_id' => $model, 'image_model_id' => $model, 'video_model_id' => $model, 'temperature' => 0.5, 'max_output_tokens' => 100, 'system_instructions' => 'PRIVATE', 'confidence_threshold' => 0.5, 'auto_reply_enabled' => true, 'fallback_to_human' => false]);
        $topic = $add('training_categories', ['code' => 'north-topic', 'name' => 'Opening hours', 'weight_percentage' => 12.5, 'sort_order' => -1, 'is_required' => true, 'is_active' => true]);
        foreach ([[null, 'When do you open?'], [$this->business->id, 'PRIVATE question']] as [$owner, $question]) {
            $add('training_questions', ['business_id' => $owner, 'training_category_id' => $topic, 'question' => $question, 'answer_type' => 'text', 'is_ai_generated' => false, 'is_required' => true, 'sort_order' => 1, 'status' => 'active']);
        }

        $code = $add('referral_codes', ['code' => 'NORTH10', 'owner_user_id' => $this->admin->id, 'campaign_name' => 'Friends', 'reward_type' => 'credits', 'reward_value' => 10, 'used_count' => 1, 'status' => 'active']);
        $add('referral_uses', ['referral_code_id' => $code, 'referred_user_id' => $this->member->id, 'reward_status' => 'pending']);
        $add('user_sessions', ['user_id' => $this->member->id, 'token_id' => 'SECRET', 'device_name' => 'Office laptop', 'platform' => 'web', 'last_activity_at' => now(), 'expires_at' => now()->subDay()]);
        $add('scheduled_jobs', $base + ['job_type' => 'ai_video_generation', 'scheduled_at' => now(), 'status' => 'failed', 'attempts' => '3', 'error_message' => 'Provider was busy', 'payload' => '{"p":"PRIVATE"}']);
        $add('integration_connections', $base + ['public_id' => $id(), 'provider' => 'google_sheets', 'connection_name' => 'Lead sheet', 'credentials_encrypted' => 'SECRET', 'status' => 'connected', 'connected_by' => $this->admin->id]);
        $endpoint = $add('webhook_endpoints', $base + ['name' => 'Shop system', 'url' => 'https://example.test/?key=SECRET', 'secret_encrypted' => 'SECRET', 'events' => '[]', 'is_active' => '1']);
        $add('webhook_deliveries', ['webhook_endpoint_id' => $endpoint, 'event_id' => 'e1', 'event_type' => 'lead.created', 'payload' => '{"p":"PRIVATE"}', 'status' => 'failed', 'attempts' => '2', 'response_code' => '500', 'response_body' => 'PRIVATE']);
        $ticket = $this->ticket();

        return [$ticket, [
            'plans-revenue/features-master' => [DB::table('features')->orderBy('name')->orderBy('id')->value('name')],
            'plans-revenue/subscriptions' => [$this->business->name, $newPlan->name, '04 Mar 2027', 'Open business'],
            'plans-revenue/subscription-changes' => [$oldPlan->name, $newPlan->name, 'Direct'],
            'plans-revenue/payments' => ['INR 750.00', 'INR 123.00', 'ORD-77', 'Razorpay'],
            'plans-revenue/failed-payment-monitor' => ['INR 123.00', 'Card was refused'],
            'plans-revenue/coupon-usage' => ['DIWALI', 'INR 45.00', 'ORD-77'],
            'credits/credit-ledger' => ['Whatsapp ai reply', '-10', 'Reply sent'],
            'credits/credit-reservations' => ['Ai video', 'Reserved'],
            'credits/credit-rate-cards?page='.$ratePage => ['North feature', 'North One', '1 generation'],
            'ai-platform/ai-providers' => ['North AI', 'north-ai'],
            'ai-platform/ai-models' => ['North One', 'Off'],
            'ai-platform/provider-credentials' => ['Main key', 'Dhanode'],
            'ai-platform/business-ai-configurations' => ['North One', 'Whole business'],
            'ai-platform/global-training-categories' => ['Opening hours', '12.5%'],
            'ai-platform/global-training-questions' => ['When do you open?', 'Opening hours'],
            'user-access/user-sessions-devices/'.$this->member->id => [$this->member->name, 'Office laptop', 'Ended'],
            'user-access/platform-admin-accounts' => [$this->admin->email, 'Super admin'],
            'user-access/referral-codes' => ['NORTH10', 'No limit', 'No end date'],
            'user-access/referral-usage' => ['NORTH10', $this->member->name, 'Pending'],
            'operations-support/support-ticket-queue' => ['TCK-1', 'Invoice is missing', $this->member->name, 'Open ticket'],
            'operations-support/ticket-details-internal-notes/'.$ticket => ['Invoice is missing', 'Where is it? <script>bad()</script>', 'Asked accounts', 'Internal note', 'screen.png'],
            'operations-support/scheduled-jobs-monitor' => ['Ai video generation', 'Provider was busy'],
            'operations-support/integration-connections-monitor' => ['Lead sheet', 'Google sheets'],
            'operations-support/outgoing-webhook-failures' => ['Shop system', 'lead.created', '500'],
        ]];
    }
}
