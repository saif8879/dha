<?php

namespace Tests\Feature;

use App\Models\AiGeneration;
use App\Models\AiModel;
use App\Models\BusinessTrainingSession;
use App\Models\User;
use App\Services\AI\MarketingVideoService;
use App\Services\Billing\CreditLedgerService;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\WebParityStagingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/** Keeps the gaps of the second "Dhanode.com E2E test report" (13 December 2026) closed. */
class RetestGapsTest extends TestCase
{
    use \Tests\Fixtures\BundleAccounts;
    use RefreshDatabase;

    private User $owner;

    private object $business;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([DatabaseSeeder::class, WebParityStagingSeeder::class]);
        Http::preventStrayRequests();
        config(['services.apimart.key' => null, 'services.apimart.keys' => [], 'services.apimart.image_keys' => []]);
        $this->owner = User::where('email', 'parity.owner@example.test')->firstOrFail();
        $this->business = DB::table('businesses')->where('slug', 'web-parity-north')->first();
    }

    private function web(?User $user = null): static
    {
        return $this->actingAs($user ?? $this->owner)->withSession(['active_business_id' => $this->business->id]);
    }

    private function admin(): User
    {
        return User::create(['public_id' => (string) Str::ulid(), 'name' => 'Platform admin', 'email' => Str::random(8).'@example.test', 'mobile_country_code' => '+91', 'timezone' => 'Asia/Kolkata', 'platform_role' => 'super_admin', 'status' => 'active', 'password' => bcrypt('Admin@123')]);
    }

    private function aiRun(string $type, int $credits = 0, string $status = 'completed'): AiGeneration
    {
        $model = DB::table('ai_models')->where('model_type', 'chat')->first();

        return AiGeneration::create(['public_id' => (string) Str::ulid(), 'business_id' => $this->business->id, 'user_id' => $this->owner->id, 'provider_id' => $model->provider_id, 'model_id' => $model->id,
            'generation_type' => $type, 'prompt_hash' => hash('sha256', 'x'), 'status' => $status, 'input_tokens' => 1000, 'output_tokens' => 500, 'credits_charged' => $credits, 'request_metadata' => []]);
    }

    private function trained(float $percentage): void
    {
        BusinessTrainingSession::create(['public_id' => (string) Str::ulid(), 'business_id' => $this->business->id, 'status' => 'in_progress', 'completion_percentage' => $percentage, 'started_by' => $this->owner->id, 'started_at' => now()]);
    }

    private function motion(): array
    {
        $model = AiModel::where('model_type', 'video')->where('is_active', true)->whereHas('provider', fn ($q) => $q->where('code', 'apimart'))->firstOrFail();
        $settings = $model->settings;

        return ['prompt' => 'Slow pan over the shop', 'model_id' => $model->id, 'input_mode' => 'start_end', 'aspect_ratio' => $settings['ratios'][0] ?? '16:9',
            'resolution' => $settings['resolutions'][0] ?? '720p', 'duration_seconds' => (int) ($settings['durations'][0] ?? $settings['duration_min'] ?? 8), 'generate_audio' => false];
    }

    public function test_video_pages_explain_when_no_model_can_be_used(): void
    {
        Sanctum::actingAs($this->owner);
        $base = '/api/v1/businesses/'.$this->business->public_id;
        foreach (['video-generation', 'motion-studio'] as $studio) {
            $this->getJson("$base/$studio/configuration")->assertOk()
                ->assertJsonPath('data.default_model_id', null)->assertJsonPath('data.unavailable_message', MarketingVideoService::UNAVAILABLE);
        }
        // Nothing may be quoted for a model that cannot run.
        $this->postJson("$base/motion-studio/quote", $this->motion())->assertUnprocessable()->assertSee('not available right now');

        config(['services.apimart.key' => 'test-key']);
        $this->getJson("$base/motion-studio/configuration")->assertOk()->assertJsonPath('data.unavailable_message', null);
        $this->postJson("$base/motion-studio/quote", $this->motion())->assertOk();
    }

    public function test_customers_do_not_see_the_video_provider_and_the_platform_team_sees_missing_keys(): void
    {
        $this->web()->get('/admin/ai-content/motion-studio')->assertOk()->assertDontSee('Provider model')->assertDontSee('x.provider')->assertDontSee('durationLabel');
        $this->web()->get('/admin/ai-content/video-generation')->assertOk()->assertDontSee('provider unavailable')->assertSee('videoUnavailable');

        $admin = $this->admin();
        $this->actingAs($admin)->get(route('platform-admin.generation-control'))->assertOk()->assertSee('cannot be used by customers')->assertSee('No provider key');
        config(['services.apimart.key' => 'test-key', 'services.gemini.api_key' => 'k', 'services.openai.api_key' => 'k', 'services.xai.api_key' => 'k', 'services.minimax.api_key' => 'k', 'services.seedance.api_key' => 'k']);
        $this->assertCount(0, $this->actingAs($admin)->get(route('platform-admin.generation-control'))->assertOk()->viewData('withoutKey')->filter(fn ($name) => AiModel::where('name', $name)->whereHas('provider', fn ($q) => $q->where('code', 'apimart'))->exists()));
    }

    public function test_paid_prompts_follow_the_same_training_rule_as_images(): void
    {
        Sanctum::actingAs($this->owner);
        config(['services.ai.enabled' => true]);
        $base = '/api/v1/businesses/'.$this->business->public_id;
        $this->trained(20);
        $message = $this->postJson("$base/content/prompts/generate", ['prompt' => 'Diwali sweets offer', 'aspect_ratio' => '1:1'])->assertUnprocessable()->json('error.fields.ai_training.0');
        $this->assertStringContainsString('50% AI Training', (string) $message);
        $this->assertStringContainsString('using AI prompts', (string) $message);
        // Video prompts have no training rule.
        $this->mock(\App\Services\AI\MarketingVideoService::class)->shouldReceive('enhancePrompt')->once()->andReturn(['prompt' => 'Enhanced']);
        $this->postJson("$base/video-prompts/enhance", ['prompt' => 'Diwali sweets offer', 'aspect_ratio' => '16:9'])->assertOk()->assertJsonMissingPath('error.fields.ai_training');
        $this->assertSame(0, DB::table('ai_generations')->where('business_id', $this->business->id)->count());
    }

    public function test_ai_log_lists_every_run_and_credit_totals_match_the_wallets(): void
    {
        $image = $this->aiRun('marketing_image', 25);
        app(CreditLedgerService::class)->adjust($this->business->id, 100, $this->owner->id, 'Opening credits', 'seed');
        app(CreditLedgerService::class)->debit($this->business->id, null, $this->owner->id, 25, 'ai_image_generation', 'ai_generation', $image->public_id, 'AI image generation');
        $reply = $this->aiRun('whatsapp_reply', 3);
        $older = $this->aiRun('whatsapp_reply', 2);
        DB::table('ai_generation_audits')->where('ai_generation_id', $older->id)->delete();

        // Credits that were never taken from a wallet are removed from the old replies; real ones stay.
        (require database_path('migrations/2026_12_13_140000_clear_credits_never_taken_for_whatsapp_replies.php'))->up();
        $this->assertSame([25, 0, 0], [(int) $image->fresh()->credits_charged, (int) $reply->fresh()->credits_charged, (int) $older->fresh()->credits_charged]);
        $this->assertSame(0, (int) DB::table('ai_generation_audits')->where('ai_generation_id', $reply->id)->value('credits_charged'));

        $page = $this->actingAs($this->admin())->get(route('platform-admin.ai'))->assertOk()->assertSee('(3 records)')->assertSee('Whatsapp reply');
        $summary = $page->viewData('summary');
        $this->assertSame([3, 25], [$summary['requests'], $summary['credits']]);
        $this->assertSame($summary['requests'], $page->viewData('audits')->total());
        $this->assertSame((int) DB::table('credit_wallets')->sum('lifetime_consumed'), $summary['credits_used_everywhere']);
        $this->actingAs($this->admin())->get(route('platform-admin.ai', ['type' => 'whatsapp']))->assertOk()->assertSee('(2 records)');
    }

    public function test_wallet_lists_single_transactions_in_indian_time(): void
    {
        $ledger = app(CreditLedgerService::class);
        $ledger->adjust($this->business->id, 100, $this->owner->id, 'Opening credits', 'seed');
        $ledger->debit($this->business->id, null, $this->owner->id, 7, 'ai_image_generation', 'ai_generation', 'RUN-1', 'AI image generation');
        DB::table('credit_transactions')->where('business_id', $this->business->id)->update(['created_at' => now()->setTimezone(config('app.timezone'))->parse('2026-12-13 12:00:00', 'UTC')->setTimezone(config('app.timezone'))->toDateTimeString()]);
        foreach (['admin.billing-credits.credit-wallet', 'admin.billing-credits.credit-transactions'] as $page) {
            $this->web()->get(route($page))->assertOk()->assertSee('AI image generation')->assertSee('RUN-1')->assertSee('Credits added by Dhanode')->assertSee('13 Dec 2026, 05:30 PM IST');
        }
        // Another owner's account has its own wallet, so its credits are not listed here.
        $other = $this->bundleBusiness($this->bundleUser('Other owner'), 'Other account');
        $ledger->adjust($other, 55, $this->owner->id, 'Other', 'other');
        $this->assertCount(2, $this->web()->get(route('admin.billing-credits.credit-wallet'))->assertOk()->viewData('transactions'));
    }

    public function test_notification_times_are_indian_also_when_the_server_uses_utc(): void
    {
        config(['app.timezone' => 'UTC']);
        date_default_timezone_set('UTC');
        try {
            DB::table('notifications')->insert(['id' => (string) Str::uuid(), 'type' => 'new_lead', 'notifiable_type' => User::class, 'notifiable_id' => (string) $this->owner->id,
                'data' => json_encode(['title' => 'New lead', 'business_id' => $this->business->public_id]), 'created_at' => '2026-12-13 12:00:00', 'updated_at' => '2026-12-13 12:00:00']);
            $this->web()->get(route('admin.integrations-system.notifications'))->assertOk()->assertSee(\App\Support\IndiaTime::short('2026-12-13 12:00:00'))->assertSee('13 Dec')->assertSee('5:30 PM')->assertDontSee('2026-12-13 12:00:00');
        } finally {
            date_default_timezone_set('Asia/Kolkata');
        }
    }

    public function test_recent_pipeline_leads_show_open_leads_only(): void
    {
        foreach (['Open Lead' => 'new', 'Rejected Lead' => 'lost'] as $name => $status) {
            $this->web()->post('/admin/leads/create-lead', ['first_name' => $name, 'mobile' => '98765000'.str_pad((string) strlen($name), 2, '0', STR_PAD_LEFT), 'requirement' => 'Enquiry', 'priority' => 'NORMAL'])->assertSessionHasNoErrors();
            $lead = DB::table('leads')->where('business_id', $this->business->id)->latest('id')->first();
            if ($status === 'lost') {
                DB::table('leads')->where('id', $lead->id)->update(['status_id' => DB::table('lead_statuses')->where('category', 'lost')->value('id')]);
            }
        }
        $names = $this->web()->get('/admin/dashboard/owner-dashboard')->assertOk()->viewData('recentLeads')->pluck('first_name');
        $this->assertTrue($names->contains('Open Lead'));
        $this->assertFalse($names->contains('Rejected Lead'));
    }

    public function test_every_business_page_breadcrumb_starts_at_the_dashboard(): void
    {
        $link = '<li class="breadcrumb-item"><a href="'.route('admin.dashboard.owner-dashboard').'"';
        $this->web()->get(route('admin.team-access.employee-list'))->assertOk()->assertSee($link, false);
        $this->web()->get(route('admin.leads.follow-up-calendar'))->assertOk()->assertSee($link, false);
    }

    public function test_platform_stage_report_adds_equal_stages_together(): void
    {
        $other = DB::table('businesses')->where('id', '!=', $this->business->id)->first();
        DB::table('businesses')->where('id', $other->id)->update(['name' => $this->business->name]);
        $status = DB::table('lead_statuses')->where('code', 'new')->value('id');
        $source = DB::table('lead_sources')->insertGetId(['code' => 'retest', 'name' => 'Retest', 'source_type' => 'manual', 'is_system' => false, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
        foreach ([[$this->business->id, '#111111', 'New'], [$other->id, '#222222', 'new ']] as $i => [$business, $color, $name]) {
            $pipeline = DB::table('lead_pipelines')->insertGetId(['public_id' => (string) Str::ulid(), 'business_id' => $business, 'name' => 'Report pipeline', 'is_default' => false, 'status' => 'active', 'created_at' => now(), 'updated_at' => now()]);
            $stage = DB::table('lead_pipeline_stages')->insertGetId(['pipeline_id' => $pipeline, 'lead_status_id' => $status, 'name' => $name, 'code' => 'new', 'color' => $color, 'sort_order' => 1, 'win_probability' => 10, 'is_won' => false, 'is_lost' => false, 'created_at' => now(), 'updated_at' => now()]);
            DB::table('leads')->insert(['public_id' => (string) Str::ulid(), 'business_id' => $business, 'pipeline_id' => $pipeline, 'stage_id' => $stage, 'status_id' => $status, 'source_id' => $source, 'first_name' => 'Lead '.$i, 'mobile_country_code' => '+91', 'mobile' => '987650009'.$i,
                'currency' => 'INR', 'priority' => 'NORMAL', 'last_activity_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
        }
        $admin = $this->admin();
        $page = $this->actingAs($admin)->get(route('platform-admin.reports.pipeline-status'))->assertOk()->assertDontSee('conversion conversion');
        $rows = $page->viewData('statusData');
        $this->assertSame(1, $rows->filter(fn ($row) => strtolower($row->stage_name) === 'new')->count());
        $this->assertSame(DB::table('leads')->whereNull('deleted_at')->count(), $rows->sum('stage_count'));
        $this->assertSame($rows->count(), $this->actingAs($admin)->get(route('platform-admin.reports.index'))->assertOk()->viewData('stageCount'));

        $names = $page->viewData('businesses')->pluck('name');
        $this->assertSame($names->count(), $names->unique()->count());
        $this->actingAs($admin)->get(route('platform-admin.reports.business-breakdown'))->assertOk()->assertSee(route('platform-admin.businesses.show', $this->business->public_id), false);
    }
}
