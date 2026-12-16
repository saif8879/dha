<?php

namespace Tests\Feature;

use App\AI\AiProviderManager;
use App\AI\Contracts\AiProvider;
use App\AI\Data\ChatRequest;
use App\AI\Data\ChatResult;
use App\Models\AiGeneration;
use App\Models\AiModel;
use App\Models\BusinessTrainingSession;
use App\Models\User;
use App\Services\AI\MarketingVideoService;
use App\Services\AI\TrainingService;
use App\Services\Billing\CreditLedgerService;
use App\Services\Billing\OrderSettlementService;
use App\Services\Crm\CallSummaryService;
use App\Services\Notifications\MemberNotifier;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\WebParityStagingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/** Keeps the gaps of the "Dhanode.com E2E test report" closed. The TC numbers are the ones in that report. */
class E2eReportGapsTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private object $business;

    private int $branch;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([DatabaseSeeder::class, WebParityStagingSeeder::class]);
        Http::preventStrayRequests();
        $this->owner = User::where('email', 'parity.owner@example.test')->firstOrFail();
        $this->business = DB::table('businesses')->where('slug', 'web-parity-north')->first();
        $this->branch = (int) DB::table('branches')->where('business_id', $this->business->id)->orderBy('id')->value('id');
    }

    private function web(?User $user = null): static
    {
        return $this->actingAs($user ?? $this->owner)->withSession(['active_business_id' => $this->business->id]);
    }

    private function admin(): User
    {
        return User::create(['public_id' => (string) Str::ulid(), 'name' => 'Platform admin', 'email' => Str::random(8).'@example.test', 'mobile_country_code' => '+91', 'timezone' => 'Asia/Kolkata', 'platform_role' => 'super_admin', 'status' => 'active', 'password' => bcrypt('Admin@123')]);
    }

    private function lead(array $extra = []): object
    {
        $this->web()->post('/admin/leads/create-lead', $extra + ['first_name' => 'Asha Patil', 'mobile' => '9876500011', 'requirement' => 'Enquiry', 'priority' => 'NORMAL'])->assertSessionHasNoErrors();

        return DB::table('leads')->where('business_id', $this->business->id)->latest('id')->first();
    }

    /** The AI answers with this text. Nothing leaves the test. */
    private function fakeAi(string $text): void
    {
        $this->app->instance(AiProviderManager::class, new class($text) extends AiProviderManager
        {
            public function __construct(private string $text) {}

            public function configured(string $code): bool
            {
                return true;
            }

            public function driver(string $code): AiProvider
            {
                return new class($this->text) implements AiProvider
                {
                    public function __construct(private string $text) {}

                    public function chat(ChatRequest $request): ChatResult
                    {
                        return new ChatResult($this->text, 10, 5, 1);
                    }
                };
            }
        });
    }

    private function order(string $status, int $totalMinor, string $created = 'now'): int
    {
        return DB::table('orders')->insertGetId(['public_id' => (string) Str::ulid(), 'business_id' => $this->business->id, 'user_id' => $this->owner->id,
            'order_number' => 'ORD-'.Str::random(8), 'order_type' => 'credits', 'status' => $status, 'subtotal_minor' => $totalMinor, 'tax_minor' => 0, 'discount_minor' => 0, 'total_minor' => $totalMinor,
            'currency' => 'INR', 'created_at' => now()->parse($created), 'updated_at' => now()]);
    }

    public function test_won_lead_creates_a_customer_and_moves_to_the_won_stage(): void
    {
        $lead = $this->lead();
        $this->web()->post('/admin/leads/lead-details/'.$lead->id.'/status', ['status' => 'won', 'deal_value' => 1500])->assertSessionHasNoErrors();

        $lead = DB::table('leads')->find($lead->id);
        $this->assertNotNull($lead->customer_id);
        $this->assertDatabaseHas('customers', ['id' => $lead->customer_id, 'business_id' => $this->business->id]);
        $this->assertTrue((bool) DB::table('lead_pipeline_stages')->where('id', $lead->stage_id)->value('is_won'));
    }

    public function test_call_summary_is_saved_on_the_lead_with_a_followup(): void
    {
        $lead = $this->lead();
        DB::table('leads')->where('id', $lead->id)->update(['requirement' => null]);
        $this->fakeAi('{"requirement":"200 steel bottles","details":"Delivery in Pune","next_action":"Send a quotation"}');
        $url = '/admin/leads/lead-details/'.$lead->id.'/call-summary';

        $this->web()->postJson($url.'/draft', ['transcript' => 'Customer wants 200 steel bottles delivered in Pune.'])
            ->assertOk()->assertJson(['requirement' => '200 steel bottles', 'next_action' => 'Send a quotation']);
        $this->assertSame(0, DB::table('lead_activities')->where('lead_id', $lead->id)->where('subject', 'Call summary')->count());

        $this->web()->post($url, ['requirement' => '200 steel bottles', 'details' => 'Delivery in Pune', 'next_action' => 'Send a quotation',
            'scheduled_at' => now('Asia/Kolkata')->addDay()->format('Y-m-d\TH:i')])->assertSessionHasNoErrors();
        $this->assertSame('200 steel bottles', DB::table('leads')->where('id', $lead->id)->value('requirement'));
        $this->assertDatabaseHas('lead_followups', ['lead_id' => $lead->id, 'followup_type' => 'call', 'notes' => 'Send a quotation']);
        $this->web()->get('/admin/leads/lead-details/'.$lead->id)->assertOk()->assertSee('Next action: Send a quotation');
        $this->web()->post($url, [])->assertSessionHasErrors('requirement');
    }

    public function test_voice_agent_can_send_a_call_summary_and_campaign_results_are_not_repeated(): void
    {
        $lead = $this->lead(['requirement' => 'Keep this']);
        Sanctum::actingAs($this->owner);
        $this->postJson('/api/v1/businesses/'.$this->business->public_id.'/leads/'.$lead->public_id.'/call-summaries', ['details' => 'Asked for a price list', 'requirement' => 'Price list'])
            ->assertCreated()->assertJsonPath('data.summary.details', 'Asked for a price list');
        $this->assertSame('Keep this', DB::table('leads')->where('id', $lead->id)->value('requirement'));

        $call = (object) ['id' => 77, 'phone' => '9876500011', 'bill_sec' => 0, 'customer_answer_time' => null, 'customer_status' => null, 'user_input' => null];
        $service = app(CallSummaryService::class);
        $service->campaignCall((int) $this->business->id, 'Diwali offer', $call);
        $call->bill_sec = 30;
        $call->user_input = '1';
        $service->campaignCall((int) $this->business->id, 'Diwali offer', $call);
        $rows = DB::table('lead_activities')->where('lead_id', $lead->id)->where('subject', 'Voice campaign call')->get();
        $this->assertCount(1, $rows);
        $this->assertStringContainsString('Key pressed: 1', $rows[0]->description);
    }

    public function test_training_is_tested_and_approved_before_it_goes_live(): void
    {
        $session = $this->readyTraining();
        $base = '/admin/ai-training/training-session/'.$session->public_id;
        $this->web()->postJson($base.'/publish')->assertStatus(422);
        $this->web()->postJson($base.'/approve')->assertStatus(422);

        $this->fakeAi('We open at 10 am.');
        $this->web()->postJson($base.'/test', ['message' => 'When do you open?'])->assertOk()->assertSee('We open at 10 am.');
        $this->assertSame('approve', app(TrainingService::class)->stage($session->fresh()));
        $this->web()->post($base.'/approve')->assertSessionHasNoErrors();
        $this->web()->postJson($base.'/publish')->assertOk();
        $this->assertSame('active', app(TrainingService::class)->stage($session->fresh()));
        $this->assertSame($this->owner->id, $session->fresh()->approved_by);
    }

    public function test_branch_form_saves_manager_and_address(): void
    {
        $employee = DB::table('users')->where('email', 'parity.employee@example.test')->value('id');
        $this->web()->get('/admin/branches/create-branch')->assertOk()->assertSee('Branch manager')->assertSee('PIN code');
        $form = ['name' => 'Pune Camp', 'phone' => '9876500099', 'manager_user_id' => $employee, 'line1' => '12 MG Road', 'city_name' => 'Pune', 'state_name' => 'Maharashtra', 'postal_code' => '411001'];
        $this->web()->post('/admin/branches/create-branch', $form)->assertSessionHasNoErrors();

        $branch = DB::table('branches')->where('business_id', $this->business->id)->where('name', 'Pune Camp')->first();
        $this->assertSame((int) $employee, (int) $branch->manager_user_id);
        $this->assertDatabaseHas('branch_addresses', ['branch_id' => $branch->id, 'line1' => '12 MG Road', 'city_name' => 'Pune']);
        $this->assertDatabaseHas('branch_user', ['branch_id' => $branch->id, 'user_id' => $employee]);
        $this->web()->get('/admin/branches/branch-details/'.$branch->id)->assertOk()->assertSee('12 MG Road, Pune, Maharashtra, 411001');
        $this->web()->get('/admin/branches/edit-branch/'.$branch->id)->assertOk()->assertSee('12 MG Road');

        $outsider = $this->admin();
        $this->web()->post('/admin/branches/create-branch', ['manager_user_id' => $outsider->id] + $form)->assertSessionHasErrors('manager_user_id');
        $this->web()->post('/admin/branches/create-branch', ['line1' => ''] + $form)->assertSessionHasErrors('line1');
    }

    public function test_each_person_switches_alerts_on_and_off(): void
    {
        $this->web()->get('/admin/authentication/notification-preferences')->assertOk()->assertSee('Customer replied')->assertSee('Low credit balance');
        $events = array_fill_keys(array_keys(MemberNotifier::EVENTS), '1');
        $this->web()->post('/admin/authentication/notification-preferences', ['events' => ['new_lead' => '0'] + $events])->assertSessionHasNoErrors();
        $this->lead();
        $this->assertSame(0, $this->alerts('new_lead'));

        $this->web()->post('/admin/authentication/notification-preferences', ['events' => $events])->assertSessionHasNoErrors();
        $this->lead(['mobile' => '9876500012']);
        $this->assertSame(1, $this->alerts('new_lead'));
        $this->web()->get('/admin/integrations-system/notifications')->assertOk()->assertSee('View lead');
    }

    public function test_wallet_shows_used_share_and_low_credit_alert_is_sent_once(): void
    {
        $ledger = app(CreditLedgerService::class);
        DB::table('credit_wallets')->updateOrInsert(['business_id' => $this->business->id], ['balance' => 0, 'reserved_balance' => 0, 'lifetime_purchased' => 0, 'lifetime_consumed' => 0, 'version' => 1, 'created_at' => now(), 'updated_at' => now()]);
        $ledger->adjust((int) $this->business->id, 1000, $this->owner->id, 'Opening credits', 'gap-open');
        $spend = fn (int $credits, string $type, string $key) => $ledger->debit((int) $this->business->id, $this->branch, $this->owner->id, $credits, $type, 'test', $key, 'Test use');

        $spend(700, 'ai_video_generation', 'a');
        $this->assertSame(0, $this->alerts('low_credit_balance'));
        $spend(150, 'ai_image_generation', 'b');
        $spend(10, 'ai_image_generation', 'c');
        $this->assertSame(1, $this->alerts('low_credit_balance'));

        $this->web()->get('/admin/billing-credits/credit-wallet')->assertOk()->assertSee('140.00')->assertSeeInOrder(['Image generation', '160.00', 'Video generation', '700.00']);
    }

    public function test_customer_reply_alerts_the_responsible_person_once_per_chat(): void
    {
        $account = DB::table('whatsapp_accounts')->insertGetId(['public_id' => (string) Str::ulid(), 'business_id' => $this->business->id, 'branch_id' => $this->branch, 'provider' => 'evolution', 'waba_id' => 'gap', 'phone_number_id' => 'gap', 'display_phone_number' => '919999999999', 'business_account_name' => 'Test WhatsApp', 'access_token_encrypted' => encrypt('test'), 'connected_by' => $this->owner->id, 'connected_at' => now(), 'settings' => '{}', 'connection_status' => 'connected', 'created_at' => now(), 'updated_at' => now()]);
        $contact = DB::table('whatsapp_contacts')->insertGetId(['business_id' => $this->business->id, 'whatsapp_account_id' => $account, 'wa_id' => '919876500011', 'is_blocked' => false, 'mobile' => '9876500011', 'profile_name' => 'Asha', 'created_at' => now(), 'updated_at' => now()]);
        $chat = DB::table('whatsapp_conversations')->insertGetId(['public_id' => (string) Str::ulid(), 'business_id' => $this->business->id, 'branch_id' => $this->branch, 'whatsapp_account_id' => $account, 'whatsapp_contact_id' => $contact, 'status' => 'open', 'handling_mode' => 'human', 'ai_enabled' => false, 'started_at' => now(), 'last_message_at' => now(), 'created_at' => now(), 'updated_at' => now()]);

        MemberNotifier::customerReplied($chat, 'Is it available?');
        MemberNotifier::customerReplied($chat, 'Hello?');
        $this->assertSame(1, $this->alerts('new_message'));

        $employee = DB::table('users')->where('email', 'parity.employee@example.test')->value('id');
        DB::table('whatsapp_conversations')->where('id', $chat)->update(['assigned_to' => $employee]);
        DB::table('notifications')->where('type', 'new_message')->delete();
        MemberNotifier::customerReplied($chat, 'Still waiting');
        $this->assertSame([(string) $employee], DB::table('notifications')->where('type', 'new_message')->pluck('notifiable_id')->map(fn ($id) => (string) $id)->all());
    }

    public function test_owner_registers_another_business_and_works_in_it(): void
    {
        $category = DB::table('business_categories')->where('code', 'food_restaurant')->value('id');
        $this->assertNotNull($category);
        $this->web()->post('/admin/business-setup/create-business', ['name' => 'Second Cafe', 'category_id' => $category])->assertSessionHasNoErrors();
        $new = DB::table('businesses')->where('name', 'Second Cafe')->first();
        $this->assertSame((int) $category, (int) $new->category_id);
        $this->assertSame((int) $new->id, (int) session('active_business_id'));
        $this->assertDatabaseHas('credit_wallets', ['business_id' => $new->id, 'balance' => 0]);
    }

    public function test_offline_payment_settles_order_payment_and_invoice_together(): void
    {
        $order = $this->order('paid', 99900);
        $service = app(OrderSettlementService::class);
        $result = $service->recordOfflinePayment($order, 'upi', 'UTR-1', now()->toDateString(), $this->owner->id);

        $this->assertFalse($result['delivered']);
        $this->assertDatabaseHas('payments', ['order_id' => $order, 'status' => 'paid', 'provider' => 'offline']);
        $this->assertSame(1, DB::table('invoices')->where('order_id', $order)->count());
        $this->expectException(\Illuminate\Validation\ValidationException::class);
        $service->recordOfflinePayment($order, 'upi', 'UTR-2', now()->toDateString(), $this->owner->id);
    }

    public function test_unpaid_orders_expire(): void
    {
        $old = $this->order('pending', 100, '-2 days');
        $new = $this->order('pending', 100);
        $this->artisan('billing:expire-orders')->assertSuccessful();
        $this->assertSame('expired', DB::table('orders')->where('id', $old)->value('status'));
        $this->assertSame('pending', DB::table('orders')->where('id', $new)->value('status'));
    }

    public function test_business_reports_open_and_export(): void
    {
        $this->lead();
        $this->web()->get('/admin/business-reports')->assertOk();
        $this->web()->get('/admin/business-reports/export')->assertOk();
        $this->web()->get('/admin/reports')->assertForbidden();
    }

    public function test_platform_pages_agree_on_ai_totals_and_pending_invitations(): void
    {
        $model = AiModel::firstOrFail();
        foreach (['completed', 'failed'] as $status) {
            AiGeneration::create(['public_id' => (string) Str::ulid(), 'business_id' => $this->business->id, 'provider_id' => $model->provider_id, 'model_id' => $model->id,
                'generation_type' => 'chat', 'status' => $status, 'currency' => 'INR', 'input_tokens' => 10, 'output_tokens' => 5, 'provider_cost_minor' => 25]);
        }
        DB::table('ai_generation_audits')->limit(1)->delete();
        $role = DB::table('roles')->where('code', 'sales_employee')->value('id');
        foreach (['-1 day', '+1 day'] as $expires) {
            DB::table('employee_invitations')->insert(['public_id' => (string) Str::ulid(), 'business_id' => $this->business->id, 'role_id' => $role, 'invited_by' => $this->owner->id, 'name' => 'Invited', 'email' => Str::random(6).'@example.test',
                'invitation_token_hash' => Str::random(64), 'status' => 'pending', 'expires_at' => now()->modify($expires), 'created_at' => now(), 'updated_at' => now()]);
        }
        $admin = $this->admin();
        $metrics = $this->actingAs($admin)->get('/admin/dashboard')->assertOk()->assertSee('₹0.50')->viewData('metrics');
        $summary = $this->actingAs($admin)->get(route('platform-admin.ai'))->assertOk()->viewData('summary');
        $this->actingAs($admin)->get('/admin/system-health')->assertOk()->assertSee('Platform Health');
        $this->assertSame([2, 1, 50, 30], [$metrics['ai_requests'], $metrics['ai_completed'], $metrics['ai_cost_minor'], $metrics['ai_tokens']]);
        $this->assertSame([2, 1, 50, 30], [$summary['requests'], $summary['completed'], $summary['cost_minor'], $summary['tokens']]);
        $this->assertSame(1, $this->actingAs($admin)->get(route('platform-admin.tenant-governance.index'))->assertOk()->viewData('metrics')['pending_invitations']);
    }

    public function test_video_model_without_ratios_still_offers_ratios(): void
    {
        config(['services.apimart.api_key' => 'test']);
        $models = AiModel::where('model_type', 'video')->get();
        $models->each(fn ($model) => $model->update(['settings' => array_merge((array) $model->settings, ['ratios' => []])]));
        $configuration = app(MarketingVideoService::class)->configuration($this->business);
        foreach ($configuration['models'] as $model) {
            // Seedance also keeps Adaptive: its start/end frames work with no other ratio.
            $expected = $model['capabilities']['frames_need_adaptive'] ? ['16:9', '9:16', 'adaptive'] : ['16:9', '9:16'];
            $this->assertSame($expected, $model['capabilities']['ratios'], $model['code']);
        }
        $this->assertNotEmpty($configuration['models']);
    }

    public function test_image_library_and_ad_pages_open_with_real_data_only(): void
    {
        $this->web()->get('/admin/ai-content/image-library')->assertOk()->assertJsonPath('total', 0);
        $this->web()->get('/admin/meta-ads/ad-sets')->assertOk()->assertSee('No ad sets yet')->assertDontSee('Entrepreneurship');
        $this->web()->get('/admin/meta-ads/ads')->assertOk()->assertSee('No ads yet');
        $this->web()->get('/admin/meta-ads/create-edit-ad')->assertRedirect('/admin/meta-ads/create-edit-campaign');
    }

    private function alerts(string $type): int
    {
        return DB::table('notifications')->where('notifiable_id', (string) $this->owner->id)->where('type', $type)->count();
    }

    /** A training session with every mandatory topic answered. */
    private function readyTraining(): BusinessTrainingSession
    {
        $session = app(TrainingService::class)->start(\App\Models\Business::findOrFail($this->business->id), $this->owner);
        $category = DB::table('training_categories')->value('id');
        $answers = [];
        foreach (['business_info', 'offerings', 'pricing_taxes', 'policies', 'coverage_delivery', 'hours_holidays', 'service_product_details', 'customer_journey'] as $topic) {
            $question = \App\Models\TrainingQuestion::create(['training_category_id' => $category, 'business_id' => $this->business->id, 'question' => 'Tell us about '.$topic,
                'answer_type' => 'text', 'is_ai_generated' => false, 'sort_order' => 1, 'is_required' => true, 'status' => 'active', 'options' => ['topic' => $topic]]);
            $answers[] = ['question_id' => $question->id, 'answer_text' => 'We open at 10 am and close at 8 pm every day except Sunday.'];
        }

        return app(TrainingService::class)->saveAnswers($session, $this->owner, $answers);
    }
}
