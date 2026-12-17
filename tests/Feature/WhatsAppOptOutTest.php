<?php

namespace Tests\Feature;

use App\Jobs\SendMsgKingBulkRecipient;
use App\Models\MsgKingBulkCampaign;
use App\Models\MsgKingBulkRecipient;
use App\Services\WhatsApp\MsgKingApiGateway;
use App\Services\WhatsApp\WhatsAppOptOuts;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Fixtures\BundleAccounts;
use Tests\TestCase;

/** Acceptable Use Policy: every opt-out is honoured at once. STOP replies are saved and campaigns skip those numbers. */
class WhatsAppOptOutTest extends TestCase
{
    use BundleAccounts, RefreshDatabase;

    public function test_only_a_whole_stop_or_start_message_changes_the_choice(): void
    {
        foreach (['STOP', 'Stop.', ' stop all ', 'Unsubscribe!', 'opt-out'] as $text) {
            $this->assertSame('stop', WhatsAppOptOuts::keyword($text), $text);
        }
        foreach (['START', 'Subscribe'] as $text) {
            $this->assertSame('start', WhatsAppOptOuts::keyword($text), $text);
        }
        foreach (['Please stop by the shop tomorrow', 'stopwatch price?', '', null] as $text) {
            $this->assertNull(WhatsAppOptOuts::keyword($text));
        }
    }

    public function test_a_stop_reply_is_saved_and_start_undoes_it(): void
    {
        $this->seed(DatabaseSeeder::class);
        $business = $this->bundleBusiness($this->bundleUser());
        $customer = $this->customer($business, '9876543210');
        $optOuts = app(WhatsAppOptOuts::class);

        $this->assertSame('stop', $optOuts->handleIncoming($business, '919876543210', 'STOP'));
        $this->assertTrue($optOuts->isOptedOut($business, '9876543210'));
        $this->assertNotNull(DB::table('customers')->where('id', $customer)->value('whatsapp_opt_out_at'));
        $this->assertFalse($optOuts->isOptedOut($this->bundleBusiness($this->bundleUser('Other')), '919876543210'));

        $this->assertSame('start', $optOuts->handleIncoming($business, '+91 98765 43210', 'Start'));
        $this->assertFalse($optOuts->isOptedOut($business, '919876543210'));
        $this->assertNull(DB::table('customers')->where('id', $customer)->value('whatsapp_opt_out_at'));
    }

    public function test_bulk_campaigns_skip_numbers_that_opted_out(): void
    {
        $this->seed(DatabaseSeeder::class);
        $business = $this->bundleBusiness($this->bundleUser());
        // Marked opted out by a team member on the customer record.
        DB::table('customers')->where('id', $this->customer($business, '9876500001'))->update(['whatsapp_opt_out_at' => now()]);
        $campaign = MsgKingBulkCampaign::create(['public_id' => (string) Str::ulid(), 'business_id' => $business, 'created_by' => DB::table('businesses')->where('id', $business)->value('owner_user_id'),
            'waba_id' => 'waba-1', 'name' => 'Diwali offer', 'message_body' => 'Hello', 'status' => 'running', 'total_recipients' => 1]);
        $recipient = MsgKingBulkRecipient::create(['campaign_id' => $campaign->id, 'phone_number' => '919876500001', 'status' => 'pending', 'idempotency_key' => 'k-1', 'attempts' => 0]);

        $gateway = $this->createMock(MsgKingApiGateway::class);
        $gateway->expects($this->never())->method('sendMessage');
        (new SendMsgKingBulkRecipient($recipient->id))->handle($gateway);

        $this->assertSame('skipped', $recipient->fresh()->status);
        $this->assertSame('completed', $campaign->fresh()->status);
    }

    private function customer(int $business, string $mobile): int
    {
        return DB::table('customers')->insertGetId(['public_id' => (string) Str::ulid(), 'business_id' => $business, 'first_name' => 'Asha', 'mobile_country_code' => '+91', 'mobile' => $mobile,
            'lifecycle_status' => 'active', 'whatsapp_opt_in' => true, 'created_at' => now(), 'updated_at' => now()]);
    }
}
