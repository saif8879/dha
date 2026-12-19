<?php

namespace Tests\Feature;

use App\Actions\Commerce\PurchaseBrandAmbassadorAction;
use App\Models\Business;
use App\Models\BusinessAiSetting;
use App\Models\User;
use App\Services\AI\BusinessPromptBuilder;
use App\Services\Commerce\BrandAmbassadorMarketplaceService;
use App\Services\Social\SocialEntitlements;
use App\Services\Social\SocialOAuthService;
use App\Services\WhatsApp\MsgKingApiGateway;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\WebParityStagingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

/** Fixes from the deep test report: WhatsApp, AI studio, AI Faces, social, LinkedIn, ads and calling pages. */
class DeepTestMarketingTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private int $business;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([DatabaseSeeder::class, WebParityStagingSeeder::class]);
        Http::preventStrayRequests();
        $this->owner = User::where('email', 'parity.owner@example.test')->firstOrFail();
        $this->business = (int) DB::table('businesses')->where('slug', 'web-parity-north')->value('id');
    }

    private function web(): static
    {
        return $this->actingAs($this->owner)->withSession(['active_business_id' => $this->business]);
    }

    public function test_whatsapp_broadcast_shows_one_setup_page_without_the_service_name_when_not_set_up(): void
    {
        config(['services.msgking.access_key' => null, 'services.msgking.read_key' => null, 'services.msgking.reply_key' => null,
            'services.msgking.allowed_waba_ids' => [], 'services.msgking.business_public_id' => '']);

        $this->assertFalse(MsgKingApiGateway::readyFor($this->business));
        $this->assertFalse(MsgKingApiGateway::readyFor(null));
        $this->web()->get('/admin/whatsapp/msgking')->assertOk()
            ->assertSee('WhatsApp Broadcast is being set up for your account')->assertSee('Contact support')
            ->assertDontSee('MsgKing')->assertDontSee('Msgking')->assertDontSee('system administrator');
    }

    public function test_whatsapp_broadcast_ready_check_is_true_only_for_the_business_set_up_on_the_server(): void
    {
        config(['services.msgking.access_key' => 'server-key', 'services.msgking.allowed_waba_ids' => ['waba-1'],
            'services.msgking.business_public_id' => DB::table('businesses')->where('id', $this->business)->value('public_id')]);

        $this->assertTrue(MsgKingApiGateway::readyFor($this->business));
        $this->assertFalse(MsgKingApiGateway::readyFor((int) DB::table('businesses')->where('slug', 'web-parity-south')->value('id')));
    }

    public function test_whatsapp_chats_guides_a_business_without_a_number_and_links_to_ai_training(): void
    {
        $this->web()->get('/admin/whatsapp/whatsapp-inbox')->assertOk()
            ->assertSee('WhatsApp Chats')->assertDontSee('Conversation Hub')
            ->assertSee('Connect your WhatsApp number first')->assertSee('/admin/whatsapp/connect-whatsapp-account', false)
            ->assertSee('Train your AI')->assertSee('/admin/ai-training/training-session', false)
            ->assertSee('Customer chats</span> <small>', false);
    }

    public function test_ai_replies_in_english_to_english_and_keeps_hinglish_and_hindi(): void
    {
        $build = fn (string $message, string $instructions = 'Help customers.') => app(BusinessPromptBuilder::class)->build(
            new Business(['name' => 'Dhanode']), null, new BusinessAiSetting(['system_instructions' => $instructions]), new Collection, $message);

        $english = $build('Can you tell me the main price of your service?', 'Aap customers ki help karo.');
        $this->assertStringContainsString('LANGUAGE MODE: ENGLISH', $english);
        $this->assertStringNotContainsString('LANGUAGE MODE: HINGLISH', $english);
        $this->assertStringContainsString('set one fixed reply language, use that language instead', $english);
        $this->assertStringContainsString('LANGUAGE MODE: HINGLISH', $build('Bhai price kya hai batao'));
        $this->assertStringContainsString('same Hindi/Devanagari style', $build('मुझे कीमत बताइए'));
        // The safety rules stay in every prompt.
        $this->assertStringContainsString('Never invent prices', $english);
    }

    public function test_prompt_studio_is_called_test_your_ai(): void
    {
        $this->web()->get(route('admin.ai-content.prompt-studio'))->assertOk()->assertSee('Test Your AI')->assertDontSee('AI Prompt Studio');
    }

    public function test_instagram_and_threads_say_not_available_and_do_not_show_a_limit_without_a_plan(): void
    {
        // Schedule Posts also covers Facebook Pages, so all three are off here.
        config(['instagram.enabled' => false, 'threads.enabled' => false, 'facebook.enabled' => false]);

        $this->web()->get('/admin/social')->assertOk()->assertSee('Schedule Posts')
            ->assertSee('Posting is not available yet')
            ->assertSee('data-so-create disabled', false)->assertDontSee('platform administrator');
        $this->web()->get('/admin/instagram')->assertOk()->assertSee('data-so-create disabled', false);

        Sanctum::actingAs($this->owner);
        $publicId = DB::table('businesses')->where('id', $this->business)->value('public_id');
        $overview = $this->getJson('/api/v1/businesses/'.$publicId.'/social')->assertOk()->json('data.providers');
        $this->assertSame(SocialOAuthService::notReadyMessage('instagram'), $overview['instagram']['setup_message']);
        $this->assertSame("Threads posting is not available yet. We'll switch it on soon.", $overview['threads']['setup_message']);
        $this->assertFalse($overview['instagram']['plan']['has_plan']);
        $this->assertFalse(app(SocialEntitlements::class)->for($this->business, 'threads')['has_plan']);
    }

    public function test_social_create_button_works_when_one_app_is_set_up(): void
    {
        config(['instagram.enabled' => true, 'instagram.app_id' => 'ig-app', 'instagram.app_secret' => 'ig-secret', 'instagram.redirect_uri' => 'https://example.test/api/v1/instagram/callback']);

        $this->web()->get('/admin/instagram')->assertOk()->assertDontSee('data-so-create disabled', false)->assertDontSee('data-so-not-ready', false);
    }

    public function test_linkedin_page_keeps_create_off_until_an_account_is_connected(): void
    {
        $this->web()->get('/admin/linkedin')->assertOk()->assertSee('Connect LinkedIn, write posts with AI')
            ->assertSee('Connect a LinkedIn account to create posts.')->assertSee('id="liComposeNeedsAccount"', false)
            ->assertSee('data-li-action="new-post" disabled', false)->assertSee('li-tabs', false);
    }

    public function test_ai_calling_shows_coming_soon_until_the_calling_service_is_ready(): void
    {
        config(['obd.key' => null, 'obd.username' => null]);

        $this->web()->get('/admin/voice-calling')->assertOk()->assertSee('AI Calling is coming soon')
            ->assertDontSee('voice-workspace.js')->assertDontSee('id="voiceModal"', false);
    }

    public function test_ai_studio_pages_have_new_names_cost_notes_and_credit_checks(): void
    {
        $this->web()->get('/admin/ai-content/image-generation')->assertOk()->assertSee('AI Images')->assertDontSee('AI Image Generator')
            ->assertSee('id="imageGateNote"', false)->assertSee('Top up your wallet')->assertDontSee('Finish AI Training first')->assertDontSee('Open AI Training');
        $this->web()->get('/admin/ai-content/video-generation')->assertOk()->assertSee('AI Videos')->assertDontSee('Digital AI Studio')
            ->assertSee('Same price for any length or quality.')->assertSee('Could not load your images.')->assertSee('Try again')->assertSee('id="videoGateNote"', false);
        $this->web()->get('/admin/ai-content/motion-studio')->assertOk()->assertSee('Animate Photo')->assertDontSee('AI Motion Studio')
            ->assertSee('Same price for any length or quality.')->assertSee('id="motionPromptError"', false)->assertSee('id="motionGateNote"', false)
            ->assertSee("motionPrompt.classList.add('is-invalid')", false);
    }

    public function test_my_creations_and_content_planner_use_plain_names(): void
    {
        $this->web()->get('/admin/ai-content/generated-assets')->assertOk()->assertSee('My Creations')->assertDontSee('AI Media Library')
            ->assertSee('library-empty', false)->assertSee('<div id="libraryGrid">', false);
        $this->web()->get('/admin/ai-content/content-projects')->assertOk()->assertSee('Content Planner')->assertDontSee('AI Content Projects')
            ->assertDontSee('inferred health score')->assertSee('All projects');
    }

    public function test_ai_faces_pages_page_the_list_show_own_text_and_handle_a_missing_price(): void
    {
        foreach (range(1, 30) as $number) {
            $this->ambassador('Face '.$number, 10, $number === 3 ? 'Warm smile, great for bakeries and cafes.' : null);
        }
        $free = $this->ambassador('Anushka', 0);

        $this->web()->get('/admin/ai-content/brand-ambassadors')->assertOk()->assertSee('AI Faces')->assertDontSee('Brand Ambassador Marketplace')
            ->assertSee('Load more faces')->assertSee('Warm smile, great for bakeries and cafes.')->assertSee('Price coming soon')
            ->assertDontSee('<strong>0 credits/month', false)->assertSee('<strong>10 credits/month', false);
        $this->web()->get('/admin/ai-content/brand-ambassadors/'.$free->public_id)->assertOk()->assertSee('Price coming soon')
            ->assertDontSee('Confirm purchase')->assertSee('Preview not available')->assertDontSee('Your browser cannot play this preview');

        // A face without a price is never given away for free.
        $this->expectException(HttpException::class);
        app(PurchaseBrandAmbassadorAction::class)->execute($this->business, $this->owner->id, $free->public_id, 'free-face');
    }

    public function test_fb_and_insta_ads_link_to_connect_and_ad_accounts(): void
    {
        $connect = route('admin.meta-ads.connect-facebook-instagram');

        $this->web()->get('/admin/meta-ads/create-edit-campaign')->assertOk()->assertSee('data-meta-connect-banner', false)
            ->assertSee('Connect Facebook')->assertSee($connect, false)->assertSee(route('admin.meta-ads.ad-accounts'), false);
        $this->web()->get('/admin/meta-ads/campaign-list')->assertOk()->assertSee('FB &amp; Insta Ads', false)
            ->assertSee($connect, false)->assertSee(route('admin.meta-ads.ad-accounts'), false)->assertDontSee('Meta Campaigns');
        $this->web()->get('/admin/meta-ads/social-accounts')->assertOk()->assertSee('Connect Facebook')->assertDontSee('Connected Meta Accounts');
    }

    private function ambassador(string $name, int $credits, ?string $description = null): object
    {
        $id = DB::table('brand_ambassadors')->insertGetId(['public_id' => (string) Str::ulid(), 'name' => $name, 'tagline' => 'Digital Brand Ambassador', 'industry' => null,
            'description' => $description, 'appearance_prompt' => 'Keep the same face.', 'image_url' => 'https://example.test/'.Str::slug($name).'.jpg',
            'video_url' => 'https://example.test/'.Str::slug($name).'.mov', 'video_mime_type' => 'video/quicktime', 'video_size_bytes' => 1000,
            'monthly_credits' => $credits, 'is_exclusive' => false, 'status' => 'available', 'created_at' => now(), 'updated_at' => now()]);
        app(BrandAmbassadorMarketplaceService::class)->forget();

        return DB::table('brand_ambassadors')->find($id);
    }
}
