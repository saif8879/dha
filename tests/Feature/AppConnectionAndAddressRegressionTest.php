<?php

namespace Tests\Feature;

use App\Models\BusinessAiSetting;
use App\Models\User;
use App\Models\WhatsappAccount;
use App\Models\WhatsappConversation;
use App\Services\Tenancy\PrimaryAddressWriter;
use App\Services\WhatsApp\ConversationService;
use App\Services\WhatsApp\EvolutionApiGateway;
use App\Services\WhatsApp\EvolutionMessageImporter;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Tests\TestCase;

class AppConnectionAndAddressRegressionTest extends TestCase
{
    use RefreshDatabase;

    private int $businessId;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        DB::table('countries')->updateOrInsert(['iso2' => 'IN'], ['name' => 'India']);
        $user = User::create(['public_id' => (string) Str::ulid(), 'name' => 'Test Owner', 'email' => 'scope@example.test', 'status' => 'active']);
        $this->businessId = DB::table('businesses')->insertGetId(['public_id' => (string) Str::ulid(), 'owner_user_id' => $user->id, 'category_id' => DB::table('business_categories')->value('id'), 'name' => 'Scope business', 'slug' => 'scope-test', 'default_language_id' => DB::table('languages')->value('id'), 'timezone' => 'Asia/Kolkata', 'currency_code' => 'INR', 'date_format' => 'd-m-Y', 'status' => 'active', 'created_at' => now(), 'updated_at' => now()]);
    }

    public function test_new_chats_follow_saved_ai_setting_and_keep_human_takeover(): void
    {
        Event::fake();
        Queue::fake();
        $model = DB::table('ai_models')->value('id');
        $setting = BusinessAiSetting::create(['business_id' => $this->businessId, 'chat_model_id' => $model, 'embedding_model_id' => $model, 'auto_reply_enabled' => true]);
        $account = WhatsappAccount::create(['public_id' => (string) Str::ulid(), 'business_id' => $this->businessId, 'connected_by' => User::where('email', 'scope@example.test')->value('id'), 'provider' => 'evolution', 'waba_id' => 'test', 'phone_number_id' => 'test', 'display_phone_number' => '+919999999999', 'access_token_encrypted' => 'test', 'connection_status' => 'connected']);
        $gateway = \Mockery::mock(EvolutionApiGateway::class);
        $gateway->shouldReceive('profilePicture')->andReturn(null);
        $conversations = \Mockery::mock(ConversationService::class);
        $conversations->shouldNotReceive('autoReply');
        $importer = new EvolutionMessageImporter($conversations, $gateway);
        $message = fn ($number, $id) => ['key' => ['remoteJid' => $number.'@s.whatsapp.net', 'id' => $id, 'fromMe' => false], 'message' => ['conversation' => 'Hello'], 'messageTimestamp' => now()->timestamp];
        $importer->import($account, [$message('919111111111', 'one')]);
        $chat = WhatsappConversation::firstOrFail();
        $this->assertTrue($chat->ai_enabled);
        $this->assertSame('ai', $chat->handling_mode);
        // Low-confidence replies must clarify, not permanently switch this chat to human. AI replies need credits (Monthly Bundle).
        DB::table('credit_wallets')->updateOrInsert(['business_id' => $this->businessId], ['balance' => 10, 'reserved_balance' => 0, 'lifetime_purchased' => 10, 'lifetime_consumed' => 0, 'version' => 1]);
        $setting->update(['confidence_threshold' => 90, 'fallback_to_human' => true]);
        $replyService = \Mockery::mock(ConversationService::class)->makePartial();
        $replyService->shouldReceive('generate')->once()->andReturn(new \App\Models\AiGeneration(['confidence_score' => .1]));
        $replyService->shouldReceive('sendText')->once()->andReturn(new \App\Models\WhatsappMessage());
        $this->assertNotNull($replyService->autoReply($chat));
        $this->assertSame('ai', $chat->fresh()->handling_mode);
        $this->assertTrue($chat->fresh()->ai_enabled);
        $chat->update(['ai_enabled' => false, 'handling_mode' => 'human', 'human_takeover_at' => now()]);
        $replyService->shouldNotReceive('generate');
        $this->assertNull($replyService->autoReply($chat));
        $importer->import($account, [$message('919111111111', 'two')]);
        $this->assertFalse($chat->fresh()->ai_enabled);
        $setting->update(['auto_reply_enabled' => false]);
        $importer->import($account, [$message('919222222222', 'three')]);
        $this->assertSame('human', WhatsappConversation::latest('id')->first()->handling_mode);
    }

    public function test_address_is_saved_and_updated_without_duplicate_primary_rows(): void
    {
        $writer = app(PrimaryAddressWriter::class);
        $writer->save('business', $this->businessId, 'First address');
        $writer->save('business', $this->businessId, 'Updated address');
        $writer->save('business', $this->businessId, null);
        $this->assertSame(1, DB::table('business_addresses')->where('business_id', $this->businessId)->count());
        $this->assertDatabaseHas('business_addresses', ['business_id' => $this->businessId, 'line1' => 'Updated address', 'is_primary' => true]);
        $branchId = DB::table('branches')->insertGetId(['public_id' => (string) Str::ulid(), 'business_id' => $this->businessId, 'name' => 'Branch', 'code' => 'DN001', 'timezone' => 'Asia/Kolkata', 'status' => 'active', 'created_by' => User::where('email', 'scope@example.test')->value('id')]);
        $writer->save('branch', $branchId, 'Branch street');
        $this->assertDatabaseHas('branch_addresses', ['branch_id' => $branchId, 'line1' => 'Branch street', 'is_primary' => true]);
    }

    public function test_marketing_footer_uses_saved_contacts_and_selected_branch_only(): void
    {
        DB::table('businesses')->where('id', $this->businessId)->update(['phone' => '9876543210', 'phone_country_code' => '+91', 'email' => 'sales@example.test', 'website_url' => 'https://example.test']);
        app(PrimaryAddressWriter::class)->save('business', $this->businessId, 'Main market road');
        $branding = app(\App\Services\AI\MarketingBrandingContext::class);
        $this->assertSame('+91 9876543210', $branding->details($this->businessId, null)['phone']);
        $this->assertSame('Main market road', $branding->details($this->businessId, null)['address']);
        $branch = DB::table('branches')->insertGetId(['public_id' => (string) Str::ulid(), 'business_id' => $this->businessId, 'name' => 'Selected branch', 'code' => 'DN002', 'phone' => '9999999999', 'phone_country_code' => '+91', 'timezone' => 'Asia/Kolkata', 'status' => 'active', 'created_by' => User::where('email', 'scope@example.test')->value('id')]);
        app(PrimaryAddressWriter::class)->save('branch', $branch, 'Branch market road');
        $details = $branding->details($this->businessId, $branch);
        $this->assertSame('Branch market road', $details['address']);
        $this->assertSame('+91 9999999999', $details['phone']);
        $this->assertSame('sales@example.test', $details['email']);
        $this->assertStringContainsString('not optional copy', $branding->instruction($this->businessId, $branch));
        $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);
        $branding->details($this->businessId, $branch + 99999);
    }
}
