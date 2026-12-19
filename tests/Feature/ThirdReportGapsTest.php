<?php

namespace Tests\Feature;

use App\AI\AiProviderManager;
use App\AI\Contracts\AiProvider;
use App\AI\Data\ChatRequest;
use App\AI\Data\ChatResult;
use App\Models\BusinessTrainingAnswer;
use App\Models\BusinessTrainingSession;
use App\Models\ContentProject;
use App\Models\TrainingQuestion;
use App\Models\User;
use App\Services\AI\MediaTrainingGateService;
use App\Services\Billing\CreditLedgerService;
use App\Services\Platform\SchedulerHeartbeat;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\WebParityStagingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

/** Keeps the gaps of the third "Dhanode.com E2E test report" (14 December 2026) closed. */
class ThirdReportGapsTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private object $business;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([DatabaseSeeder::class, WebParityStagingSeeder::class]);
        Http::preventStrayRequests();
        Storage::fake('local');
        Storage::fake('public');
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

    private function order(string $status, int $total, array $more = []): object
    {
        $id = DB::table('orders')->insertGetId($more + ['public_id' => (string) Str::ulid(), 'business_id' => $this->business->id, 'user_id' => $this->owner->id, 'order_number' => 'T-'.Str::random(8), 'order_type' => 'credit_pack',
            'subtotal_minor' => $total, 'tax_minor' => 0, 'discount_minor' => 0, 'total_minor' => $total, 'currency' => 'INR', 'status' => $status, 'created_at' => now(), 'updated_at' => now()]);

        return DB::table('orders')->find($id);
    }

    private function settledPayment(object $order): void
    {
        DB::table('payments')->insert(['public_id' => (string) Str::ulid(), 'business_id' => $order->business_id, 'order_id' => $order->id, 'provider' => 'instamojo', 'provider_payment_id' => 'PAY-'.$order->id,
            'amount_minor' => $order->total_minor, 'currency' => 'INR', 'status' => 'paid', 'paid_at' => $order->created_at, 'created_at' => $order->created_at, 'updated_at' => $order->created_at]);
    }

    private function plan(int $price, int $trialDays = 0): int
    {
        return (int) DB::table('plans')->insertGetId(['public_id' => (string) Str::ulid(), 'code' => 'plan-'.Str::lower(Str::random(6)), 'name' => 'Test plan '.$price, 'price_minor' => $price, 'currency' => 'INR', 'billing_interval' => 'month', 'trial_days' => $trialDays,
            'is_active' => true, 'sort_order' => 50, 'created_at' => now(), 'updated_at' => now()]);
    }

    /** Answers for the given training topics, saved like the training chat does. */
    private function train(array $topics, ?int $branchId = null, float $savedPercentage = 0): BusinessTrainingSession
    {
        $session = BusinessTrainingSession::create(['public_id' => (string) Str::ulid(), 'business_id' => $this->business->id, 'branch_id' => $branchId, 'status' => 'in_progress', 'completion_percentage' => $savedPercentage, 'started_by' => $this->owner->id, 'started_at' => now()]);
        foreach ($topics as $topic) {
            $question = TrainingQuestion::create(['training_category_id' => DB::table('training_categories')->value('id'), 'business_id' => $this->business->id, 'question' => 'Tell us about '.$topic, 'answer_type' => 'text', 'options' => ['topic' => $topic], 'is_required' => true, 'status' => 'active', 'sort_order' => 1]);
            BusinessTrainingAnswer::create(['training_session_id' => $session->id, 'question_id' => $question->id, 'answer_text' => 'We sell steel bottles in Pune', 'answered_by' => $this->owner->id, 'approval_status' => 'pending']);
        }

        return $session;
    }

    private function fakeAi(string $text): void
    {
        $this->app->instance(AiProviderManager::class, new class($text) extends AiProviderManager
        {
            public ?ChatRequest $request = null;

            public function __construct(private string $text) {}

            public function configured(string $code): bool
            {
                return true;
            }

            public function driver(string $code): AiProvider
            {
                return new class($this->text, fn (ChatRequest $request) => $this->request = $request) implements AiProvider
                {
                    public function __construct(private string $text, private \Closure $seen) {}

                    public function chat(ChatRequest $request): ChatResult
                    {
                        ($this->seen)($request);

                        return new ChatResult($this->text, 10, 5, 1);
                    }
                };
            }
        });
    }

    public function test_reconcile_finishes_what_the_records_prove_and_never_marks_an_order_paid(): void
    {
        DB::table('subscriptions')->where('business_id', $this->business->id)->delete();
        DB::table('orders')->delete();
        $overdue = $this->order('pending', 99900, ['created_at' => now()->subDays(60)]);
        $fresh = $this->order('pending', 99900);
        $manual = $this->order('pending_payment', 99900, ['created_at' => now()->subDays(3)]);
        $noMoney = $this->order('paid', 299900, ['plan_id' => $this->plan(299900), 'created_at' => now()->subDays(40)]);
        $settled = $this->order('paid', 199900, ['plan_id' => $this->plan(199900), 'created_at' => now()->subDays(5)]);
        $this->settledPayment($settled);

        // Without --execute the command only reports.
        $this->artisan('billing:reconcile')->expectsOutputToContain('Nothing was changed')->assertSuccessful();
        $this->assertSame('pending', DB::table('orders')->where('id', $overdue->id)->value('status'));
        $this->assertSame(0, DB::table('invoices')->count());

        $this->artisan('billing:reconcile', ['--execute' => true])->expectsOutputToContain('marked paid without a settled payment')->assertSuccessful();
        $this->assertSame(['expired', 'pending', 'pending_payment', 'paid', 'paid'], collect([$overdue, $fresh, $manual, $noMoney, $settled])->map(fn ($o) => DB::table('orders')->where('id', $o->id)->value('status'))->all());
        $this->assertSame([$settled->id], DB::table('invoices')->pluck('order_id')->map(fn ($id) => (int) $id)->all());
        $subscription = DB::table('subscriptions')->where('business_id', $this->business->id)->sole();
        $this->assertSame([(int) $settled->plan_id, 'active'], [(int) $subscription->plan_id, $subscription->status]);
        $this->assertSame(now()->subDays(5)->toDateString(), substr($subscription->starts_at, 0, 10));
        $this->assertSame(0, DB::table('payments')->where('order_id', $noMoney->id)->count());

        // A second run has nothing left to do.
        $this->artisan('billing:reconcile', ['--execute' => true])->assertSuccessful();
        $this->assertSame([1, 1], [DB::table('invoices')->count(), DB::table('subscriptions')->where('business_id', $this->business->id)->count()]);
    }

    public function test_old_trial_orders_get_an_expired_subscription_and_not_a_new_free_period(): void
    {
        DB::table('subscriptions')->where('business_id', $this->business->id)->delete();
        $this->order('paid', 0, ['plan_id' => $this->plan(0, 7), 'created_at' => now()->subDays(30)]);
        $this->artisan('billing:reconcile', ['--execute' => true])->assertSuccessful();
        $this->assertSame('expired', DB::table('subscriptions')->where('business_id', $this->business->id)->value('status'));
    }

    public function test_orders_page_counts_settled_money_only_and_fixes_overdue_orders(): void
    {
        DB::table('subscriptions')->where('business_id', $this->business->id)->delete();
        DB::table('orders')->delete();
        $this->order('pending', 99900, ['created_at' => now()->subDays(60)]);
        $noMoney = $this->order('paid', 299900, ['plan_id' => $this->plan(299900)]);
        $this->settledPayment($this->order('paid', 50000));
        $admin = $this->admin();

        $page = $this->actingAs($admin)->get(route('platform-admin.orders.index'))->assertOk()->assertSee('1 unpaid past the time limit')->assertSee('has not run its scheduled tasks');
        $this->assertSame([50000, 299900, 1], [$page->viewData('stats')['total_revenue_minor'], $page->viewData('stats')['unreconciled_minor'], $page->viewData('stats')['settled_orders']]);
        $this->assertSame(50000, $this->actingAs($admin)->get(route('platform-admin.dashboard'))->assertOk()->viewData('metrics')['orders_revenue_minor']);
        $this->actingAs($admin)->get(route('platform-admin.plans.index'))->assertOk()->assertSee('1 paid plan order without a recorded payment');

        SchedulerHeartbeat::beat();
        $this->actingAs($admin)->get(route('platform-admin.orders.index'))->assertDontSee('has not run its scheduled tasks');
        $this->actingAs($admin)->post(route('platform-admin.orders.reconcile'))->assertRedirect()->assertSessionHas('success');
        $this->assertSame(0, DB::table('orders')->where('status', 'pending')->count());
        $this->assertTrue(DB::table('audit_logs')->where('event', 'platform.billing.reconciled')->where('user_id', $admin->id)->exists());
        $this->web()->post(route('platform-admin.orders.reconcile'))->assertForbidden();

        // Recording the real payment of an old paid order also adds the subscription it never gave.
        $this->actingAs($admin)->post(route('platform-admin.orders.payments.store', $noMoney->public_id), ['method' => 'upi', 'reference' => 'UPI-778899', 'paid_on' => now()->toDateString(), 'reason' => 'Found in the bank statement'])
            ->assertSessionHasNoErrors()->assertSessionHas('success', fn ($text) => str_contains($text, 'no subscription'));
        $this->assertSame('active', DB::table('subscriptions')->where('business_id', $this->business->id)->value('status'));
        $this->assertSame(349900, $this->actingAs($admin)->get(route('platform-admin.orders.index'))->viewData('stats')['total_revenue_minor']);
    }

    public function test_health_page_shows_whether_the_scheduler_really_runs(): void
    {
        $admin = $this->admin();
        Cache::flush();
        $this->actingAs($admin)->get(route('platform-admin.health'))->assertOk()->assertSee('not running')->assertSee('No run recorded');
        $this->artisan('schedule:list')->expectsOutputToContain('scheduler-heartbeat')->assertSuccessful();
        SchedulerHeartbeat::beat();
        $this->assertSame('healthy', $this->actingAs($admin)->get(route('platform-admin.health'))->assertOk()->viewData('probes')['scheduler']['status']);
        $this->travel(6)->minutes();
        $this->assertFalse(SchedulerHeartbeat::running());
    }

    public function test_paid_success_is_not_100_percent_without_orders(): void
    {
        DB::table('orders')->delete();
        $html = $this->actingAs($this->admin())->get(route('platform-admin.dashboard'))->assertOk()->getContent();
        $this->assertStringContainsString('color:#059669;">No orders</span>', $html);
    }

    public function test_credit_report_separates_bought_credits_from_added_credits(): void
    {
        DB::table('credit_transactions')->delete();
        DB::table('credit_wallets')->delete();
        $ledger = app(CreditLedgerService::class);
        $ledger->adjust($this->business->id, 100, $this->owner->id, 'Welcome credits', 'seed');
        $ledger->debit($this->business->id, null, $this->owner->id, 2, 'ai_marketing_prompt', 'ai_generation', 'RUN-1', 'AI marketing prompt generation');
        $admin = $this->admin();

        $page = $this->actingAs($admin)->get(route('platform-admin.credits'))->assertOk()->assertSee('2% utilized')->assertDontSee('Gross Top-ups');
        $this->assertSame([0, 0, 100], [$page->viewData('summary')['bought'], $page->viewData('summary')['bought_minor'], $page->viewData('summary')['granted']]);

        // A paid credit order counts as bought, with the money that was really received.
        $order = $this->order('pending', 99900);
        DB::table('payments')->insert(['public_id' => (string) Str::ulid(), 'business_id' => $this->business->id, 'order_id' => $order->id, 'provider' => 'instamojo', 'amount_minor' => 99900, 'currency' => 'INR', 'status' => 'initiated', 'provider_payload' => json_encode(['credits' => 120]), 'created_at' => now(), 'updated_at' => now()]);
        $this->actingAs($admin)->post(route('platform-admin.orders.payments.store', $order->public_id), ['method' => 'upi', 'reference' => 'UPI-112233', 'paid_on' => now()->toDateString(), 'reason' => 'Found in the bank statement'])->assertSessionHasNoErrors();
        $page = $this->actingAs($admin)->get(route('platform-admin.credits'))->assertOk()->assertSee('₹999 received');
        $this->assertSame([120, 99900, 100], [$page->viewData('summary')['bought'], $page->viewData('summary')['bought_minor'], $page->viewData('summary')['granted']]);
        $this->actingAs($admin)->get(route('platform-admin.businesses.show', $this->business->public_id))->assertOk()->assertSee('100 added without payment');

        $usage = $this->web()->get(route('admin.billing-credits.credit-wallet'))->assertOk()->viewData('featureUsage');
        // In wallet units: 200 units = 2.00 credits.
        $this->assertSame([200, 0], [$usage['prompt']['total'], $usage['image']['total']]);
    }

    public function test_image_rule_and_training_page_show_the_same_progress_for_the_same_scope(): void
    {
        // The saved percentage is older than the answers: only the answers count.
        $this->train(['business_info', 'offerings'], null, 88);
        $branch = DB::table('branches')->where('business_id', $this->business->id)->whereNull('deleted_at')->first();
        $gate = app(MediaTrainingGateService::class);
        $this->assertSame([25.0, 0.0], [$gate->status($this->business->id)['completion_percentage'], $gate->status($this->business->id, $branch->id)['completion_percentage']]);

        $business = $this->web()->get(route('admin.ai-training.training-session', ['branch_id' => 'business']))->assertOk()->assertSee('25% trained');
        $this->assertNull($business->viewData('branch'));
        $this->web()->get(route('admin.ai-training.training-answers', ['branch_id' => 'business']))->assertOk()->assertSee('25% complete')->assertSee('whole business');
        $this->web()->get(route('admin.ai-content.image-generation'))->assertOk()->assertSee('is 25% complete')->assertSee('branch_id=business', false);

        // With an active branch every page speaks about that branch, and the list shows it as selected.
        $active = fn () => $this->actingAs($this->owner)->withSession(['active_business_id' => $this->business->id, 'active_branch_id' => $branch->id]);
        $active()->get(route('admin.ai-training.training-session'))->assertOk()->assertSee('0% trained')->assertSee('<option value="'.$branch->public_id.'" selected', false);
        $active()->get(route('admin.ai-content.image-generation'))->assertOk()->assertSee('is 0% complete')->assertSee('branch_id='.$branch->public_id, false);
        // Videos have no training rule: no progress banner and no "Finish AI Training" note.
        foreach (['video-generation', 'motion-studio'] as $page) {
            $active()->get(route('admin.ai-content.'.$page))->assertOk()->assertDontSee('is 0% complete')->assertDontSee('Open AI Training')
                ->assertSee('trainingReady = true', false);
        }

        $this->train(['business_info', 'offerings', 'pricing_taxes', 'policies'], $branch->id);
        $active()->get(route('admin.ai-content.image-generation'))->assertOk()->assertDontSee('need at least 50%');
        $this->assertTrue($gate->status($this->business->id, $branch->id)['eligible']);
    }

    public function test_prompt_studio_asks_the_real_ai_with_the_typed_instructions(): void
    {
        $this->web()->get(route('admin.ai-content.prompt-studio'))->assertOk()->assertSee(route('admin.ai-content.prompt-studio.test'), false)->assertDontSee('How can I assist your business growth today?');
        $url = route('admin.ai-content.prompt-studio.test');
        $this->web()->postJson($url, ['instructions' => '', 'message' => ''])->assertUnprocessable()->assertJsonValidationErrors(['instructions', 'message']);

        $this->fakeAi('Our bottles start at 499 rupees.');
        $balance = (int) DB::table('credit_wallets')->where('business_id', $this->business->id)->value('balance');
        $this->web()->postJson($url, ['instructions' => 'Always mention the Diwali offer first.', 'message' => 'What does a bottle cost?'])->assertOk()->assertJson(['reply' => 'Our bottles start at 499 rupees.', 'sources' => []]);
        $this->assertStringContainsString('Always mention the Diwali offer first.', app(AiProviderManager::class)->request->systemPrompt);
        $run = DB::table('ai_generations')->where('business_id', $this->business->id)->where('generation_type', 'prompt_test')->sole();
        $this->assertSame(['completed', 0], [$run->status, (int) $run->credits_charged]);
        $this->assertSame($balance, (int) DB::table('credit_wallets')->where('business_id', $this->business->id)->value('balance'));
        $this->assertFalse(DB::table('business_ai_settings')->where('system_instructions', 'like', '%Diwali%')->exists());
    }

    public function test_content_studio_shows_real_times_statuses_and_results(): void
    {
        $model = DB::table('ai_models')->first();
        $time = '2026-12-01 10:00:00';
        $make = function (string $title, string $status, array $files, string $purpose = 'marketing') use ($model, $time): int {
            $run = DB::table('ai_generations')->insertGetId(['public_id' => (string) Str::ulid(), 'business_id' => $this->business->id, 'user_id' => $this->owner->id, 'provider_id' => $model->provider_id, 'model_id' => $model->id, 'generation_type' => 'marketing_image', 'prompt_hash' => 'x', 'status' => 'completed', 'credits_charged' => 0, 'created_at' => $time, 'updated_at' => $time]);
            $project = DB::table('content_projects')->insertGetId(['public_id' => (string) Str::ulid(), 'business_id' => $this->business->id, 'created_by' => $this->owner->id, 'title' => $title, 'content_type' => 'image', 'purpose' => $purpose, 'status' => $status]);
            $prompt = DB::table('content_prompts')->insertGetId(['content_project_id' => $project, 'prompt_type' => 'image', 'prompt' => $title, 'ai_generation_id' => $run, 'created_by' => $this->owner->id]);
            foreach ($files as [$path, $state]) {
                DB::table('generated_assets')->insert(['public_id' => (string) Str::ulid(), 'business_id' => $this->business->id, 'content_project_id' => $project, 'content_prompt_id' => $prompt, 'asset_type' => 'image', 'provider_id' => $model->provider_id, 'model_id' => $model->id, 'ai_generation_id' => $run, 'file_path' => $path, 'status' => $state]);
            }

            return $project;
        };
        Storage::disk('public')->put('generated-assets/ok.png', 'x');
        $ids = ['prompt_ready' => $make('Only a prompt', 'active', []), 'completed' => $make('With a file', 'active', [['generated-assets/ok.png', 'ready']]), 'failed' => $make('Broken video', 'processing', [[null, 'failed']])];
        $make('Lost file', 'completed', [['generated-assets/lost.png', 'ready']]);
        $make('Own photo', 'completed', [['generated-assets/ok.png', 'ready']], 'video_reference_upload');

        (require database_path('migrations/2026_12_14_100000_complete_content_project_dates_and_statuses.php'))->up();
        foreach ($ids as $status => $id) {
            $this->assertSame([$status, $time], [DB::table('content_projects')->where('id', $id)->value('status'), DB::table('content_projects')->where('id', $id)->value('created_at')]);
        }
        $this->assertSame(0, DB::table('content_prompts')->whereNull('created_at')->count() + DB::table('generated_assets')->whereNull('created_at')->count());
        $this->web()->get(route('admin.ai-content.content-projects'))->assertOk()->assertSee('Prompt ready')->assertSee('01 Dec 2026')->assertSee('IST')->assertDontSee($time)->assertDontSee('Not recorded')
            ->assertSee('Prompt only.')->assertSee('1 file in the Library')->assertSee('Generation failed.')->assertSee('The file is missing on the server.')->assertSee('It is not shown in the Library.');
        $this->web()->get('/admin/ai-content/generation-job-status')->assertRedirect(route('admin.ai-content.content-projects'));

        // New projects get their time from the model.
        $new = ContentProject::create(['public_id' => (string) Str::ulid(), 'business_id' => $this->business->id, 'created_by' => $this->owner->id, 'title' => 'New', 'content_type' => 'image', 'purpose' => 'marketing', 'status' => 'prompt_ready']);
        $this->assertNotNull($new->fresh()->created_at);
    }

    private function saveLead(array $values, string $url = '/admin/leads/create-lead')
    {
        return $this->web()->post($url, $values + ['first_name' => 'Asha Patil', 'mobile_country_code' => '+91', 'mobile' => '9876500011', 'requirement' => 'Enquiry', 'priority' => 'NORMAL']);
    }

    public function test_lead_mobile_has_ten_digits_in_india_and_old_numbers_stay_editable(): void
    {
        $this->saveLead(['mobile' => '9876543'])->assertSessionHasErrors(['mobile' => 'Enter a 10-digit mobile number.']);
        $this->saveLead(['mobile' => '98765432101'])->assertSessionHasErrors('mobile');
        $this->saveLead(['mobile' => '+91 98765 43210'])->assertSessionHasNoErrors();
        $this->saveLead(['mobile_country_code' => '+65', 'mobile' => '91234567'])->assertSessionHasNoErrors();
        $this->assertSame(['9876543210', '91234567'], DB::table('leads')->where('business_id', $this->business->id)->orderBy('id')->pluck('mobile')->all());

        // A lead saved before this rule can still be changed, but its number cannot become another short one.
        $lead = DB::table('leads')->where('mobile', '9876543210')->first();
        DB::table('leads')->where('id', $lead->id)->update(['mobile' => '9876543']);
        $this->saveLead(['mobile' => '9876543', 'company_name' => 'Patil Stores'], '/admin/leads/edit-lead/'.$lead->id)->assertSessionHasNoErrors();
        $this->assertSame('Patil Stores', DB::table('leads')->where('id', $lead->id)->value('company_name'));
        $this->saveLead(['mobile' => '9876544'], '/admin/leads/edit-lead/'.$lead->id)->assertSessionHasErrors('mobile');

        $api = $this->withToken($this->owner->createToken('lead')->plainTextToken)->withHeader('X-Business-Id', $this->business->public_id);
        $url = '/api/v1/businesses/'.$this->business->public_id.'/leads';
        $api->postJson($url, ['first_name' => 'Asha', 'mobile' => '9876543', 'requirement' => 'Enquiry'])->assertUnprocessable();
        $api->putJson($url.'/'.$lead->public_id, ['mobile' => '12345678'])->assertUnprocessable();
    }

    public function test_lead_source_list_has_one_manual_option(): void
    {
        $page = $this->web()->get('/admin/leads/create-lead')->assertOk()->assertDontSee('Manual / default')->assertDontSee('Not recorded');
        $this->assertSame(1, substr_count($page->getContent(), '>Manual</option>'));
        // Saving without a source creates the Manual source, and from then on it is the chosen one.
        $this->saveLead([])->assertSessionHasNoErrors();
        $manual = DB::table('leads')->where('business_id', $this->business->id)->value('source_id');
        $this->assertSame('manual', DB::table('lead_sources')->where('id', $manual)->value('code'));
        $page = $this->web()->get('/admin/leads/create-lead')->assertSee('<option value="'.$manual.'" selected>', false);
        $this->assertSame(1, substr_count($page->getContent(), '>Manual</option>'));

        $lead = DB::table('leads')->where('business_id', $this->business->id)->value('id');
        DB::table('lead_sources')->where('id', $manual)->update(['is_active' => false]);
        $this->web()->get('/admin/leads/edit-lead/'.$lead)->assertOk()->assertSee('Save Changes')->assertSee('<option value="">Manual</option>', false);
    }

    public function test_same_email_with_another_mobile_asks_before_linking_the_customer(): void
    {
        $existing = DB::table('customers')->insertGetId(['public_id' => (string) Str::ulid(), 'business_id' => $this->business->id, 'first_name' => 'Ravi', 'last_name' => 'Kale', 'email' => 'office@example.test', 'mobile_country_code' => '+91', 'mobile' => '9000000001', 'lifecycle_status' => 'active', 'created_at' => now(), 'updated_at' => now()]);
        $lead = function (string $mobile) {
            $this->saveLead(['email' => 'Office@example.test', 'mobile' => $mobile])->assertSessionHasNoErrors();

            return DB::table('leads')->where('mobile', $mobile)->latest('id')->first();
        };
        $customerOf = fn (object $lead) => (int) DB::table('leads')->where('id', $lead->id)->value('customer_id');

        // The same mobile is the same person, also when the email is the same.
        $this->assertSame($existing, $customerOf($lead('9000000001')));

        $same = $lead('9000000002');
        $this->assertSame(0, $customerOf($same));
        $this->web()->get('/admin/leads/lead-details/'.$same->id)->assertOk()->assertSee('Is this an existing customer?')->assertSee('Ravi Kale')->assertDontSee('ending in 0001.0')->assertSee('ending in 0001.');
        $this->web()->post(route('admin.leads.customer', $same->id), ['choice' => 'maybe'])->assertSessionHasErrors('choice');
        $this->web()->post(route('admin.leads.customer', $same->id), ['choice' => 'existing'])->assertSessionHasNoErrors();
        $this->assertSame($existing, $customerOf($same));
        $this->web()->get('/admin/leads/lead-details/'.$same->id)->assertOk()->assertDontSee('Is this an existing customer?');

        $other = $lead('9000000003');
        $this->web()->post(route('admin.leads.customer', $other->id), ['choice' => 'new'])->assertSessionHasNoErrors();
        $new = DB::table('customers')->where('id', $customerOf($other))->first();
        $this->assertSame(['Asha', '9000000003', null], [explode(' ', $new->first_name)[0], $new->mobile, $new->email]);
        $this->web()->get('/admin/leads/lead-details/'.$other->id)->assertOk()->assertDontSee('Is this an existing customer?');

        // A wrong link made before this rule can be corrected the same way.
        DB::table('leads')->where('id', $other->id)->update(['customer_id' => $existing]);
        $this->web()->get('/admin/leads/lead-details/'.$other->id)->assertSee('Is this an existing customer?');
        $this->web()->post(route('admin.leads.customer', $other->id), ['choice' => 'new'])->assertSessionHasNoErrors();
        $this->assertSame((int) $new->id, $customerOf($other));

        // A won deal always gets a customer, on the web and in the app.
        $web = $lead('9000000004');
        $this->web()->post(route('admin.leads.status', $web->id), ['status' => 'won', 'deal_value' => 500])->assertSessionHasNoErrors();
        $app = $lead('9000000005');
        $this->withToken($this->owner->createToken('lead')->plainTextToken)->withHeader('X-Business-Id', $this->business->public_id)
            ->postJson('/api/v1/businesses/'.$this->business->public_id.'/leads/'.$app->public_id.'/convert', ['deal_value' => 700])->assertOk();
        foreach ([[$web, '9000000004'], [$app, '9000000005']] as [$won, $mobile]) {
            $this->assertSame($mobile, DB::table('customers')->where('id', $customerOf($won))->value('mobile'));
            $this->assertSame(1, DB::table('customer_services')->where('lead_id', $won->id)->where('customer_id', $customerOf($won))->count());
        }
    }

    public function test_branch_form_shows_every_error_next_to_its_field(): void
    {
        $bad = ['name' => '', 'phone' => '12', 'email' => 'wrong', 'postal_code' => '1', 'city_name' => 'Pune', 'manager_user_id' => 999999];
        $branch = DB::table('branches')->where('business_id', $this->business->id)->value('id');
        foreach (['/admin/branches/create-branch', '/admin/branches/edit-branch/'.$branch] as $url) {
            $this->web()->from($url)->followingRedirects()->post($url, $bad)->assertOk()->assertSee('novalidate', false)
                ->assertSee('Please enter the branch name.')->assertSee('Enter a 10-digit phone number.')->assertSee('id="email-error"', false)->assertSee('The PIN code has 6 digits.')
                ->assertSee('Please add address line 1.')->assertSee('Choose an active employee of this business as manager.');
        }
    }

    public function test_signed_in_people_skip_the_sign_in_pages(): void
    {
        $pages = ['/login', '/admin/registration-onboarding/registration-start'];
        foreach ([...$pages, '/admin/ganpatibappa.morya2027'] as $url) {
            $this->get($url)->assertOk();
        }
        foreach ($pages as $url) {
            $this->web()->get($url)->assertRedirect(route('admin.dashboard.owner-dashboard'));
        }
        // A business owner is not a platform admin, so that sign-in page stays open.
        $this->web()->get('/admin/ganpatibappa.morya2027')->assertOk();
        $this->actingAs($this->admin())->get('/admin/ganpatibappa.morya2027')->assertRedirect(route('platform-admin.dashboard'));
        // Somebody without a working business is not sent in circles and can use another account.
        DB::table('businesses')->update(['status' => 'suspended']);
        $this->web()->get('/login')->assertOk();
    }

    public function test_sign_in_and_menu_controls_have_names_and_times_are_in_ist(): void
    {
        $login = $this->get('/admin/ganpatibappa.morya2027')->assertOk()->getContent();
        foreach (['email', 'password', 'two_factor_code'] as $field) {
            $this->assertStringContainsString('<label for="'.$field.'">', $login);
            $this->assertStringContainsString('id="'.$field.'"', $login);
        }
        $this->get('/admin/registration-onboarding/registration-start')->assertOk()->assertSee('Letters, spaces, dots, apostrophes and hyphens only.')
            // Browsers refuse a pattern with a plain "-" in it and then check nothing.
            ->assertSee("pattern=\"[\\p{L}\\p{M} .'\\-]+\"", false);
        $this->travelTo(Carbon::parse('2026-12-14 06:30:00', 'UTC'));
        $this->web()->get('/admin/dashboard/owner-dashboard')->assertOk()->assertSee('Updated 14 Dec, 12:00 PM IST')->assertSee('aria-label="Open menu"', false);
    }

    public function test_privacy_terms_and_contact_pages_are_public_and_linked(): void
    {
        $this->withoutVite(); // The contact page is a website page. Its details are also in a <noscript> block.
        $this->get('/privacy')->assertRedirect('/privacy-policy');
        $footer = file_get_contents(resource_path('js/website/data/content.js'));
        foreach (['/privacy-policy' => 'Privacy Policy', '/terms' => 'Terms of Service', '/contact' => 'Contact us'] as $url => $title) {
            $this->get($url)->assertOk()->assertSee('<h1>'.$title.'</h1>', false)->assertSee(config('company.email'))->assertSee(config('company.name'))->assertSee('href="'.route('website.privacy').'"', false);
            $this->assertStringContainsString("href: '".$url."'", $footer);
        }
        foreach (['name', 'address', 'phone', 'email'] as $detail) {
            $this->assertStringContainsString("'".config('company.'.$detail)."'", $footer);
        }
        // The stated periods are the ones the product uses.
        config(['privacy.deletion_grace_days' => 45, 'privacy.export_link_days' => 9]);
        $this->get('/privacy-policy')->assertSee('Nothing is changed for 45 days')->assertSee('After 45 days we delete')->assertSee('download it for 9 days')->assertSee('Meta Pixel')->assertSee('currently Razorpay');
    }

    public function test_google_features_and_revocation_are_disclosed_on_public_pages(): void
    {
        $this->withoutVite();
        $this->get('/privacy-policy')->assertOk()
            ->assertSee('id="google-data"', false)
            ->assertSeeText(['Sign in with Google', 'Google Sheets', 'Google Calendar and Meet',
                'Visitor reminders', 'Google Ads', 'YouTube API Services', 'Limited Use',
                'Disconnecting does not erase past imports or bookings'])
            ->assertSee('https://policies.google.com/privacy')
            ->assertSee('https://developers.google.com/terms/api-services-user-data-policy')
            ->assertSee('https://myaccount.google.com/connections');
        $this->get('/terms')->assertOk()
            ->assertSee('https://www.youtube.com/t/terms')
            ->assertSee(route('website.privacy').'#google-data');
    }

    public function test_voice_and_video_are_shown_the_same_way_on_the_website_and_in_the_menu(): void
    {
        $menu = fn () => substr_count($this->web()->get('/admin/leads/lead-list')->assertOk()->getContent(), 'Coming soon');
        config(['obd.key' => null]);
        $this->withoutVite()->get('/')->assertInertia(fn ($page) => $page->where('ready', ['voice' => false, 'video' => false]));
        $before = $menu();
        $this->assertGreaterThan(0, $before);

        config(['obd.key' => 'k', 'obd.username' => 'u', 'obd.push_url' => 'https://v.hspsms.com/push', 'obd.webhook_secret' => 's']);
        $this->get('/')->assertInertia(fn ($page) => $page->where('ready.voice', true)->where('ready.video', false));
        // The list is on the page twice: the sidebar and the mobile menu. Voice loses its label in both.
        $this->assertSame($before - 2, $menu());
    }

    public function test_customer_mobile_follows_the_same_rule_as_leads(): void
    {
        $customer = ['first_name' => 'Ravi', 'mobile_country_code' => '+91', 'lifecycle_status' => 'active'];
        $this->web()->get(route('admin.customers.create-edit-customer'))->assertOk()->assertSee('for="customer-mobile"', false)->assertSee('10-digit number');
        $this->web()->post(route('admin.customers.store'), $customer + ['mobile' => '9876543'])->assertSessionHasErrors(['mobile' => 'Enter a 10-digit mobile number.']);
        $this->web()->post(route('admin.customers.store'), $customer + ['mobile' => '9876543210'])->assertSessionHasNoErrors();
        $id = DB::table('customers')->where('business_id', $this->business->id)->where('mobile', '9876543210')->value('id');
        DB::table('customers')->where('id', $id)->update(['mobile' => '9876543']);
        $this->web()->put(route('admin.customers.update', $id), ['first_name' => 'Ravindra', 'mobile' => '9876543'] + $customer)->assertSessionHasNoErrors();
        $this->assertSame('Ravindra', DB::table('customers')->where('id', $id)->value('first_name'));
        $this->web()->put(route('admin.customers.update', $id), $customer + ['mobile' => '9876544'])->assertSessionHasErrors('mobile');
    }

    public function test_imported_customers_and_profile_changes_follow_the_mobile_rule(): void
    {
        $csv = "first_name,mobile,mobile_country_code\nAsha,919876543210,+91\nRavi,9876543,+91\nMei,91234567,+65\nNeha,9876500022,\n";
        $this->web()->post(route('admin.customers.import'), ['file' => UploadedFile::fake()->createWithContent('customers.csv', $csv)])->assertSessionHas('success', 'Imported 3 customers; skipped 1 invalid rows.');
        $this->assertSame(['9876543210', '91234567', '9876500022'], DB::table('customers')->where('business_id', $this->business->id)->whereIn('first_name', ['Asha', 'Ravi', 'Mei', 'Neha'])->orderBy('id')->pluck('mobile')->all());

        $this->owner->update(['mobile_country_code' => '+91', 'mobile' => '9876543']);
        $api = $this->withToken($this->owner->createToken('profile')->plainTextToken);
        $api->putJson('/api/v1/me/profile', ['mobile_country_code' => '+91', 'mobile' => '98765'])->assertUnprocessable();
        $api->putJson('/api/v1/me/profile', ['name' => 'Parity Owner', 'mobile_country_code' => '+91', 'mobile' => '9876543'])->assertOk();
        $api->putJson('/api/v1/me/profile', ['mobile_country_code' => '+91', 'mobile' => '9876500033'])->assertOk();
    }

    public function test_old_sample_pages_open_the_real_content_pages(): void
    {
        $this->web()->get('/admin/ai-content/create-content-project')->assertRedirect(route('admin.ai-content.image-generation'));
        $model = DB::table('ai_models')->first();
        $asset = function (int $business) use ($model): int {
            $project = ContentProject::create(['public_id' => (string) Str::ulid(), 'business_id' => $business, 'created_by' => $this->owner->id, 'title' => 'Poster', 'content_type' => 'image', 'purpose' => 'marketing', 'status' => 'completed']);
            $prompt = DB::table('content_prompts')->insertGetId(['content_project_id' => $project->id, 'prompt_type' => 'image', 'prompt' => 'Poster', 'created_by' => $this->owner->id]);
            $run = DB::table('ai_generations')->insertGetId(['public_id' => (string) Str::ulid(), 'business_id' => $business, 'user_id' => $this->owner->id, 'provider_id' => $model->provider_id, 'model_id' => $model->id, 'generation_type' => 'marketing_image', 'prompt_hash' => 'x', 'status' => 'completed', 'credits_charged' => 0]);

            return DB::table('generated_assets')->insertGetId(['public_id' => (string) Str::ulid(), 'business_id' => $business, 'content_project_id' => $project->id, 'content_prompt_id' => $prompt, 'ai_generation_id' => $run, 'asset_type' => 'image', 'provider_id' => $model->provider_id, 'model_id' => $model->id, 'status' => 'ready']);
        };
        $this->web()->get('/admin/ai-content/asset-preview-download/'.$asset($this->business->id))->assertRedirect(route('admin.ai-content.generated-assets'));
        $other = DB::table('businesses')->where('id', '!=', $this->business->id)->value('id');
        $this->web()->get('/admin/ai-content/asset-preview-download/'.$asset($other))->assertNotFound();
    }
}
