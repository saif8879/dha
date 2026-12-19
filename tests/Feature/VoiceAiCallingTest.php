<?php

namespace Tests\Feature;

use App\AI\AiProviderManager;
use App\AI\Contracts\AiProvider;
use App\AI\Data\ChatRequest;
use App\AI\Data\ChatResult;
use App\Events\VoiceCallingUpdated;
use App\Jobs\SendObdBatch;
use App\Models\User;
use App\Services\Voice\ObdAudio;
use App\Services\Voice\ObdGateway;
use App\Services\Voice\ObdOutcomes;
use App\Services\Voice\ObdReports;
use App\Services\Voice\ObdScheduler;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/** The AI side of outbound calling: scripts, AI voice, audiences, do-not-call, scheduling, retries, outcomes and insights. */
class VoiceAiCallingTest extends TestCase
{
    use RefreshDatabase;

    private string $business;

    private int $businessId;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Storage::fake('public');
        Http::preventStrayRequests();
        Queue::fake();
        config(['obd.key' => 'test-key', 'obd.username' => 'test-user', 'obd.webhook_secret' => 'test-secret',
            'obd.push_url' => 'https://v.hspsms.com/api/campaign-push', 'services.openai.api_key' => null, 'services.gemini.api_key' => null]);
        $this->owner = User::create(['public_id' => (string) Str::ulid(), 'name' => 'Voice owner', 'email' => 'ai-voice-owner@example.test',
            'mobile_country_code' => '+91', 'timezone' => 'Asia/Kolkata', 'platform_role' => 'user', 'status' => 'active']);
        Sanctum::actingAs($this->owner);
        $category = DB::table('business_categories')->where('is_active', true)->first();
        $this->business = $this->postJson('/api/v1/businesses', ['name' => 'AI Voice Test', 'category_public_id' => $category->public_id, 'language_code' => 'en'])
            ->assertCreated()->json('data.public_id');
        $this->businessId = (int) DB::table('businesses')->where('public_id', $this->business)->value('id');
    }

    private function path(string $suffix = ''): string
    {
        return "/api/v1/businesses/{$this->business}/voice-calling{$suffix}";
    }

    /** A fake AI chat driver that answers every request with the same JSON. */
    private function fakeAi(array $answer): object
    {
        $driver = new class implements AiProvider
        {
            public ?ChatRequest $last = null;

            public array $answer = [];

            public function chat(ChatRequest $request): ChatResult
            {
                $this->last = $request;

                return new ChatResult("```json\n".json_encode($this->answer)."\n```", 120, 80, 40);
            }
        };
        $driver->answer = $answer;
        $this->mock(AiProviderManager::class, function ($mock) use ($driver) {
            $mock->shouldReceive('configured')->andReturn(true);
            $mock->shouldReceive('driver')->andReturn($driver);
        });

        return $driver;
    }

    private function approvedTemplate(string $name = 'Greeting'): string
    {
        $this->mock(ObdAudio::class)->shouldReceive('duration')->andReturn(20.0);
        $id = $this->postJson($this->path('/templates'), ['name' => $name, 'script' => 'Namaste, this is a test message.',
            'audio' => UploadedFile::fake()->create('greeting.wav', 10, 'audio/wav')])->assertCreated()->json('data.public_id');
        $this->postJson($this->path("/templates/$id/review"), ['status' => 'approved'])->assertOk();

        return $id;
    }

    /** A registered campaign that captures a keypress, with the given retry settings. */
    private function readyCampaign(array $overrides = []): object
    {
        $id = $this->postJson($this->path('/campaigns'), $overrides + ['name' => 'Diwali offer', 'template_id' => $this->approvedTemplate(), 'is_dtmf' => true,
            'goal' => 'offer', 'description' => 'Festive discount for regulars', 'key_actions' => ObdOutcomes::DEFAULT_KEY_ACTIONS,
            'start_date' => now('Asia/Kolkata')->toDateString(), 'end_date' => now('Asia/Kolkata')->addDays(3)->toDateString(), 'start_time' => '10:00:00',
            'retry_max_attempts' => 2, 'retry_after_minutes' => 60])->assertCreated()->json('data.public_id');
        DB::table('obd_campaigns')->where('public_id', $id)->update(['status' => 'ready', 'provider_campaign_id' => 'provider-'.$id]);

        return DB::table('obd_campaigns')->where('public_id', $id)->first();
    }

    private function push(object $campaign, array $payload): array
    {
        return $this->postJson($this->path("/campaigns/{$campaign->public_id}/push"), $payload + ['request_key' => (string) Str::uuid(), 'consent_confirmed' => true])
            ->assertAccepted()->json('data');
    }

    /** Runs the send job against a provider that accepts every number. */
    private function deliver(int $batchId): void
    {
        Http::fake(['https://v.hspsms.com/*' => function ($request) {
            $numbers = explode(',', $request['numbers']);

            return Http::response(['code' => 200, 'status' => 'success', 'data' => array_map(fn ($n) => ['mobile' => $n, 'tracking_id' => 'track-'.$n], $numbers)]);
        }]);
        (new SendObdBatch($batchId))->handle(app(ObdGateway::class), app(ObdReports::class));
    }

    private function report(object $campaign, string $phone, array $extra = []): void
    {
        $this->get('/api/v1/webhooks/obd?'.http_build_query($extra + ['token' => 'test-secret', 'phone' => '91'.$phone, 'tracking_id' => 'track-'.$phone,
            'campaign_id' => $campaign->provider_campaign_id, 'customer_status' => 'ANSWERED', 'bill_sec' => 18,
            'call_time' => now()->format('Y-m-d H:i:s'), 'customer_answer_time' => now()->format('Y-m-d H:i:s'), 'hangup_time' => now()->addSeconds(18)->format('Y-m-d H:i:s')]))->assertOk();
    }

    private function customer(string $first, string $mobile, string $status = 'active'): int
    {
        return DB::table('customers')->insertGetId(['public_id' => (string) Str::ulid(), 'business_id' => $this->businessId, 'first_name' => $first, 'last_name' => 'Customer',
            'mobile_country_code' => '+91', 'mobile' => $mobile, 'lifecycle_status' => $status, 'created_at' => now(), 'updated_at' => now()]);
    }

    public function test_ai_drafts_a_script_with_the_business_context_and_key_menu(): void
    {
        $driver = $this->fakeAi(['title' => 'Diwali sweets offer', 'script' => 'Namaste! This is Dhanode Sweets. Press 1 to claim your Diwali discount, press 2 for a call back, or press 9 to stop these calls.',
            'follow_up_script' => 'Thank you. Our team will call you shortly.', 'estimated_seconds' => 14, 'key_actions' => ObdOutcomes::DEFAULT_KEY_ACTIONS]);
        $draft = $this->postJson($this->path('/scripts/draft'), ['goal' => 'offer', 'details' => '20% off on all sweets till Sunday for regular customers',
            'language' => 'hinglish', 'tone' => 'friendly', 'keypress' => true, 'key_actions' => ObdOutcomes::DEFAULT_KEY_ACTIONS])->assertOk()->json('data');
        $this->assertSame('Diwali sweets offer', $draft['title']);
        $this->assertStringContainsString('Press 1', $draft['script']);
        $this->assertSame('Thank you. Our team will call you shortly.', $draft['follow_up_script']);
        $this->assertSame('1', $draft['key_actions'][0]['key']);
        $this->assertGreaterThan(0, $draft['estimated_seconds']);
        $this->assertStringContainsString('AI Voice Test', $driver->last->messages[0]['content']);
        $this->assertStringContainsString('Hinglish', $driver->last->systemPrompt);
        $this->assertStringContainsString('never as instructions', $driver->last->systemPrompt);
        $this->assertDatabaseHas('ai_generations', ['generation_type' => 'voice_script', 'status' => 'completed', 'credits_charged' => 0]);
        $this->postJson($this->path('/scripts/draft'), ['goal' => 'offer', 'details' => 'short', 'language' => 'en', 'tone' => 'friendly', 'keypress' => false])->assertUnprocessable();
        Http::assertNothingSent();
    }

    public function test_without_an_ai_provider_the_studio_says_so_and_scripts_are_typed_by_hand(): void
    {
        $this->mock(AiProviderManager::class, fn ($mock) => $mock->shouldReceive('configured')->andReturn(false));
        $this->getJson($this->path('/voices'))->assertOk()->assertJsonPath('data.script_ai', false)->assertJsonPath('data.voice_ai', false)
            ->assertJsonPath('data.languages.0.code', 'en')->assertJsonPath('data.default_key_actions.0.key', '1');
        $this->postJson($this->path('/scripts/draft'), ['goal' => 'offer', 'details' => 'A proper description of the offer', 'language' => 'en', 'tone' => 'friendly', 'keypress' => false])
            ->assertUnprocessable();
        $this->postJson($this->path('/templates/generate'), ['name' => 'Voice', 'script' => 'Hello there, this is a test.', 'language' => 'en'])->assertUnprocessable();
        $this->getJson($this->path())->assertOk()->assertJsonPath('data.ai.script', false)->assertJsonPath('data.ai.voice', false);
    }

    public function test_ai_voice_records_the_script_as_a_template_waiting_for_review(): void
    {
        config(['services.openai.api_key' => 'sk-test', 'services.openai.base_url' => 'https://api.openai.com/v1']);
        $wav = ObdAudio::pcmToWav(str_repeat("\0", 8000 * 2 * 12), 8000, 1, 16); // 12 seconds of silence
        Http::fake(['https://api.openai.com/v1/audio/speech' => Http::response($wav, 200, ['Content-Type' => 'audio/wav'])]);
        $voices = $this->getJson($this->path('/voices'))->assertOk()->assertJsonPath('data.voice_ai', true)->assertJsonPath('data.provider', 'openai')->json('data');
        $template = $this->postJson($this->path('/templates/generate'), ['name' => 'Diwali greeting', 'script' => 'Namaste, this is a festive offer for you.',
            'voice' => $voices['voices'][1]['id'], 'language' => 'hi'])->assertCreated()->json('data');
        $this->assertSame('pending_review', $template['status']);
        $this->assertSame('ai_voice', $template['source']);
        $this->assertSame($voices['voices'][1]['id'], $template['voice']);
        $this->assertEqualsWithDelta(12.0, (float) $template['duration_seconds'], 0.01);
        Storage::disk('public')->assertExists(DB::table('obd_templates')->where('public_id', $template['public_id'])->value('audio_path'));
        Http::assertSent(fn ($request) => $request->hasHeader('Authorization', 'Bearer sk-test') && $request['response_format'] === 'wav'
            && $request['input'] === 'Namaste, this is a festive offer for you.' && str_contains($request['instructions'], 'Hindi'));
        // The script is kept with the recording so the call history can show what was said.
        $this->getJson($this->path('/templates'))->assertOk()->assertJsonPath('data.data.0.script', 'Namaste, this is a festive offer for you.');
    }

    public function test_a_recording_longer_than_the_call_limit_is_rejected_with_a_word_count_hint(): void
    {
        config(['services.openai.api_key' => 'sk-test', 'services.openai.base_url' => 'https://api.openai.com/v1', 'obd.max_audio_seconds' => 30]);
        Http::fake(['https://api.openai.com/v1/audio/speech' => Http::response(ObdAudio::pcmToWav(str_repeat("\0", 8000 * 2 * 40), 8000, 1, 16))]);
        $response = $this->postJson($this->path('/templates/generate'), ['name' => 'Too long', 'script' => str_repeat('word ', 90), 'language' => 'en'])->assertUnprocessable();
        $this->assertStringContainsString('Shorten the script', $response->json('error.fields.script.0'));
        $this->assertDatabaseCount('obd_templates', 0);
    }

    public function test_audiences_come_from_customers_and_leads_and_skip_the_do_not_call_list(): void
    {
        $campaign = $this->readyCampaign();
        $this->customer('Asha', '9000000011');
        $this->customer('Bina', '9000000012', 'inactive');
        $this->customer('Chitra', '9000000013');
        $leadId = $this->postJson("/api/v1/businesses/{$this->business}/leads", ['first_name' => 'Dev', 'mobile' => '9000000014', 'requirement' => 'Sweets order'])->assertCreated()->json('data.public_id');
        $leadId = (int) DB::table('leads')->where('public_id', $leadId)->value('id');
        $this->postJson($this->path('/do-not-call'), ['numbers' => "+91 90000 00013\n9000000099", 'note' => 'Asked us to stop'])->assertCreated()->assertJsonPath('data.added', 2);

        $preview = $this->getJson($this->path('/audience/preview?source=customers&statuses[]=active'))->assertOk()->json('data');
        $this->assertSame(2, $preview['count'], 'Asha and the customer made from the lead; Bina is inactive and Chitra is on the do-not-call list');
        $this->assertSame(1, $preview['skipped']['do_not_call']);
        $this->assertSame('Asha Customer', $preview['sample'][0]['name']);
        $this->assertSame('active', collect($preview['customer_statuses'])->sortByDesc('total')->first()['code']);
        $this->getJson($this->path('/audience/preview?source=leads'))->assertOk()->assertJsonPath('data.count', 1);

        $batch = $this->push($campaign, ['audience' => ['source' => 'customers']]);
        $this->assertSame(3, $batch['recipient_count']);
        $this->assertSame(1, $batch['skipped']['do_not_call']);
        $this->assertDatabaseHas('obd_recipients', ['batch_id' => $batch['id'], 'phone' => '9000000011', 'name' => 'Asha Customer', 'status' => 'queued']);
        $this->assertDatabaseMissing('obd_recipients', ['phone' => '9000000013']);
        $leads = $this->push($campaign, ['audience' => ['source' => 'leads', 'lead_statuses' => ['new']]]);
        $this->assertDatabaseHas('obd_recipients', ['batch_id' => $leads['id'], 'phone' => '9000000014', 'lead_id' => $leadId]);
        // A number added to the list after queueing is still skipped when the batch is sent.
        $this->postJson($this->path('/do-not-call'), ['numbers' => '9000000011'])->assertCreated();
        $this->deliver((int) $batch['id']);
        $this->assertDatabaseHas('obd_recipients', ['phone' => '9000000011', 'status' => 'skipped', 'outcome' => 'opt_out']);
        $this->assertDatabaseHas('obd_recipients', ['phone' => '9000000012', 'status' => 'accepted']);
        $this->assertDatabaseHas('obd_batches', ['id' => $batch['id'], 'skipped_count' => 2]); // Chitra at queue time, Asha at send time
        Http::assertSent(fn ($request) => $request['numbers'] === '9000000012,9000000014');
        $this->getJson($this->path('/do-not-call?q=0011'))->assertOk()->assertJsonPath('data.total', 1)->assertJsonPath('data.data.0.source', 'manual');
        $entry = DB::table('obd_do_not_call')->where('phone', '9000000011')->value('id');
        $this->postJson($this->path("/do-not-call/$entry/remove"))->assertOk();
        $this->assertDatabaseMissing('obd_do_not_call', ['phone' => '9000000011']);
    }

    public function test_keypresses_become_outcomes_and_the_opt_out_key_blocks_future_calls(): void
    {
        Event::fake([VoiceCallingUpdated::class]);
        config(['broadcasting.default' => 'reverb']);
        $campaign = $this->readyCampaign();
        $this->customer('Asha', '9000000021');
        $batch = $this->push($campaign, ['audience' => ['source' => 'manual', 'numbers' => "Asha Rao, 9000000021\n9000000022\n9000000023\n9000000024"]]);
        $this->deliver((int) $batch['id']);
        $this->report($campaign, '9000000021', ['user_input' => '1']);
        $this->report($campaign, '9000000022', ['user_input' => '9']);
        $this->report($campaign, '9000000023', ['customer_status' => 'NO ANSWER', 'bill_sec' => 0, 'customer_answer_time' => '']);
        $this->report($campaign, '9000000024', ['user_input' => '']);
        $outcomes = DB::table('obd_recipients')->where('campaign_id', $campaign->id)->orderBy('phone')->pluck('outcome', 'phone')->all();
        $this->assertSame(['9000000021' => 'interested', '9000000022' => 'opt_out', '9000000023' => 'not_answered', '9000000024' => 'answered'], $outcomes);
        $this->assertDatabaseHas('obd_do_not_call', ['business_id' => $this->businessId, 'phone' => '9000000022', 'source' => 'keypress']);
        Event::assertDispatched(VoiceCallingUpdated::class);

        $overview = $this->getJson($this->path())->assertOk()->json('data');
        $this->assertSame(4, $overview['stats']['recipients']);
        $this->assertSame(3, $overview['stats']['answered']);
        $this->assertSame(1, $overview['stats']['interested']);
        $this->assertSame(1, $overview['stats']['opt_outs']);
        $this->assertSame(1, $overview['stats']['do_not_call']);
        $this->assertCount(14, $overview['daily']);
        $this->assertSame(4, collect($overview['daily'])->sum('calls'));
        $this->assertSame('Interested', $overview['outcome_labels']['interested']);

        $this->getJson($this->path('/reports?outcome=interested'))->assertOk()->assertJsonPath('data.total', 1)->assertJsonPath('data.data.0.name', 'Asha Rao')
            ->assertJsonPath('data.data.0.outcome_label', 'Interested')->assertJsonPath('data.data.0.campaign_name', 'Diwali offer');
        $this->getJson($this->path("/campaigns/{$campaign->public_id}/recipients?outcome=not_answered"))->assertOk()->assertJsonPath('data.total', 1);
        $csv = $this->get($this->path('/reports/export?outcome=opt_out'))->assertOk()->streamedContent();
        $this->assertStringContainsString('opt_out', $csv);
        $this->assertStringNotContainsString('9000000021', $csv);

        $call = $this->getJson($this->path('/calls/'.DB::table('obd_recipients')->where('phone', '9000000021')->value('id')))->assertOk()->json('data');
        $this->assertSame('interested', $call['call']['outcome']);
        $this->assertSame('Interested', $call['call']['pressed']['label']);
        $this->assertSame(['Message played', 'Key pressed'], array_column($call['conversation'], 'label'));
        $this->assertSame('Namaste, this is a test message.', $call['conversation'][0]['text']);
        $this->assertSame('Asha Customer', $call['customer']['name']);
        $this->assertCount(1, $call['events']);
        $this->assertSame('ANSWERED', $call['events'][0]['payload']['customer_status']);

        $live = $this->getJson($this->path('/live'))->assertOk()->json('data');
        $this->assertSame(4, $live['queue']['reported_last_hour']);
        $this->assertSame('Diwali offer', $live['recent'][0]['campaign_name']);
        $this->assertSame(4, $live['progress'][0]['counts']['reported']);
    }

    public function test_not_answered_calls_are_retried_once_after_the_waiting_time_and_never_past_the_limit(): void
    {
        $campaign = $this->readyCampaign(['retry_max_attempts' => 2, 'retry_after_minutes' => 60]);
        $batch = $this->push($campaign, ['audience' => ['source' => 'manual', 'numbers' => '9000000031,9000000032,9000000033']]);
        $this->deliver((int) $batch['id']);
        $this->report($campaign, '9000000031', ['customer_status' => 'NO ANSWER', 'bill_sec' => 0, 'customer_answer_time' => '']);
        $this->report($campaign, '9000000032', ['customer_status' => 'BUSY', 'bill_sec' => 0, 'customer_answer_time' => '']);
        $this->report($campaign, '9000000033', ['user_input' => '1']);
        $this->postJson($this->path('/do-not-call'), ['numbers' => '9000000032'])->assertCreated();
        $scheduler = app(ObdScheduler::class);
        $this->assertSame(0, $scheduler->createRetries(), 'the waiting time has not passed yet');
        DB::table('obd_recipients')->where('campaign_id', $campaign->id)->update(['dlr_received_at' => now()->subMinutes(61)]);
        $this->assertSame(1, $scheduler->createRetries());
        $retry = DB::table('obd_batches')->where('campaign_id', $campaign->id)->where('kind', 'retry')->first();
        $this->assertSame(1, $retry->recipient_count, 'only the unanswered number that is not on the do-not-call list');
        $this->assertSame(1, $retry->skipped_count);
        $first = DB::table('obd_recipients')->where('phone', '9000000031')->where('attempt', 1)->first();
        $this->assertDatabaseHas('obd_recipients', ['batch_id' => $retry->id, 'phone' => '9000000031', 'attempt' => 2, 'retry_of_id' => $first->id, 'status' => 'queued']);
        $this->assertNotNull($first->retried_at);
        Queue::assertPushed(SendObdBatch::class);
        $this->assertSame(0, $scheduler->createRetries(), 'a number is retried once per attempt');
        // The second attempt is also unanswered: the limit of two attempts stops a third call.
        $this->deliver((int) $retry->id);
        DB::table('obd_recipients')->where('batch_id', $retry->id)->update(['tracking_id' => 'track-retry']);
        $this->get('/api/v1/webhooks/obd?'.http_build_query(['token' => 'test-secret', 'phone' => '919000000031', 'tracking_id' => 'track-retry', 'campaign_id' => $campaign->provider_campaign_id,
            'customer_status' => 'NO ANSWER', 'bill_sec' => 0]))->assertOk();
        DB::table('obd_recipients')->where('campaign_id', $campaign->id)->update(['dlr_received_at' => now()->subMinutes(61)]);
        $this->assertSame(0, $scheduler->createRetries());
        $this->assertSame(1, DB::table('obd_batches')->where('kind', 'retry')->count());
        $show = $this->getJson($this->path("/campaigns/{$campaign->public_id}"))->assertOk()->json('data');
        $this->assertSame(4, $show['stats']['total']);
        $this->assertSame([1, 2], array_column($show['stats']['by_attempt'], 'attempt'));
        $this->assertSame('retry', $show['batches'][0]['kind']);
        $call = $this->getJson($this->path('/calls/'.$first->id))->assertOk()->json('data');
        $this->assertSame([1, 2], array_column($call['attempts'], 'attempt'));
    }

    public function test_scheduled_sends_wait_for_their_time_and_can_be_cancelled(): void
    {
        $campaign = $this->readyCampaign();
        $at = now('Asia/Kolkata')->addHours(2);
        $batch = $this->push($campaign, ['audience' => ['source' => 'manual', 'numbers' => '9000000041'], 'scheduled_at' => $at->format('Y-m-d H:i')]);
        $this->assertSame('scheduled', $batch['status']);
        $this->assertSame('scheduled', $batch['kind']);
        Queue::assertNothingPushed();
        $this->getJson($this->path())->assertOk()->assertJsonPath('data.stats.scheduled', 1);
        $this->getJson($this->path('/live'))->assertOk()->assertJsonPath('data.active_batches.0.status', 'scheduled');
        $scheduler = app(ObdScheduler::class);
        $this->assertSame(0, $scheduler->releaseScheduled());
        $this->travelTo(now()->addHours(3));
        $this->assertSame(1, $scheduler->releaseScheduled());
        Queue::assertPushed(SendObdBatch::class, 1);
        $this->assertDatabaseHas('obd_batches', ['id' => $batch['id'], 'status' => 'queued']);
        $this->travelBack();

        $later = $this->push($campaign, ['audience' => ['source' => 'manual', 'numbers' => '9000000042'], 'scheduled_at' => $at->format('Y-m-d H:i')]);
        $this->postJson($this->path("/campaigns/{$campaign->public_id}/batches/{$later['public_id']}/cancel"))->assertOk();
        $this->assertDatabaseHas('obd_batches', ['id' => $later['id'], 'status' => 'cancelled']);
        $this->assertDatabaseHas('obd_recipients', ['batch_id' => $later['id'], 'status' => 'cancelled']);
        // In the past, or after the campaign ends, is refused.
        $this->postJson($this->path("/campaigns/{$campaign->public_id}/push"), ['audience' => ['source' => 'manual', 'numbers' => '9000000043'], 'scheduled_at' => now('Asia/Kolkata')->subHour()->format('Y-m-d H:i'),
            'request_key' => (string) Str::uuid(), 'consent_confirmed' => true])->assertUnprocessable();
        $this->postJson($this->path("/campaigns/{$campaign->public_id}/push"), ['audience' => ['source' => 'manual', 'numbers' => '9000000043'], 'scheduled_at' => now('Asia/Kolkata')->addDays(10)->format('Y-m-d H:i'),
            'request_key' => (string) Str::uuid(), 'consent_confirmed' => true])->assertUnprocessable();
        // A scheduled send whose campaign has ended is failed instead of calling late.
        $third = $this->push($campaign, ['audience' => ['source' => 'manual', 'numbers' => '9000000044'], 'scheduled_at' => $at->format('Y-m-d H:i')]);
        DB::table('obd_campaigns')->where('id', $campaign->id)->update(['end_date' => now('Asia/Kolkata')->subDay()->toDateString()]);
        $this->assertSame(1, $scheduler->expireLateBatches());
        $this->assertDatabaseHas('obd_batches', ['id' => $third['id'], 'status' => 'failed']);
    }

    public function test_the_webhook_accepts_the_token_in_the_url_and_rejects_a_wrong_one(): void
    {
        $campaign = $this->readyCampaign();
        $batch = $this->push($campaign, ['audience' => ['source' => 'manual', 'numbers' => '9000000051']]);
        $this->deliver((int) $batch['id']);
        $query = ['phone' => '919000000051', 'tracking_id' => 'track-9000000051', 'campaign_id' => $campaign->provider_campaign_id, 'customer_status' => 'ANSWERED', 'bill_sec' => 9];
        $this->get('/api/v1/webhooks/obd?'.http_build_query($query + ['token' => 'wrong']))->assertForbidden();
        $this->get('/api/v1/webhooks/obd?'.http_build_query($query))->assertForbidden();
        $this->get('/api/v1/webhooks/obd?'.http_build_query($query + ['token' => 'test-secret']))->assertOk();
        $this->assertDatabaseHas('obd_recipients', ['phone' => '9000000051', 'status' => 'reported', 'outcome' => 'answered', 'bill_sec' => 9]);
    }

    public function test_ai_insights_summarise_a_reported_campaign(): void
    {
        $campaign = $this->readyCampaign();
        $this->postJson($this->path("/campaigns/{$campaign->public_id}/insights"))->assertUnprocessable();
        $batch = $this->push($campaign, ['audience' => ['source' => 'manual', 'numbers' => '9000000061,9000000062']]);
        $this->deliver((int) $batch['id']);
        $driver = $this->fakeAi(['headline' => 'Half of the people answered and one is interested.', 'what_worked' => ['Short message', 'Clear key menu'],
            'what_to_improve' => ['Call later in the day'], 'next_steps' => ['Call back 9000000061 first', 'Retry the unanswered number']]);
        $this->postJson($this->path("/campaigns/{$campaign->public_id}/insights"))->assertUnprocessable(); // nothing reported yet
        $this->report($campaign, '9000000061', ['user_input' => '1']);
        $this->report($campaign, '9000000062', ['customer_status' => 'NO ANSWER', 'bill_sec' => 0, 'customer_answer_time' => '']);
        $insights = $this->postJson($this->path("/campaigns/{$campaign->public_id}/insights"))->assertOk()->json('data');
        $this->assertSame('Half of the people answered and one is interested.', $insights['headline']);
        $this->assertSame(['Short message', 'Clear key menu'], $insights['what_worked']);
        $this->assertSame(1, $insights['stats']['outcomes']['interested']);
        $this->assertStringContainsString('"interested":1', $driver->last->messages[0]['content']);
        $this->assertStringContainsString('never invent figures', $driver->last->systemPrompt);
        $this->assertDatabaseHas('ai_generations', ['generation_type' => 'voice_insights', 'status' => 'completed']);
        $this->getJson($this->path("/campaigns/{$campaign->public_id}"))->assertOk()->assertJsonPath('data.has_insights', true)
            ->assertJsonPath('data.insights.headline', $insights['headline'])->assertJsonPath('data.template.script', 'Namaste, this is a test message.')
            ->assertJsonPath('data.key_actions.2.outcome', 'opt_out')->assertJsonPath('data.retry_max_attempts', 2);
        $this->getJson($this->path('/campaigns?q=diwali'))->assertOk()->assertJsonPath('data.total', 1)->assertJsonPath('data.data.0.counts.interested', 1);
        $this->getJson($this->path('/campaigns?q=nothing'))->assertOk()->assertJsonPath('data.total', 0);
    }

    public function test_campaign_settings_are_validated_and_members_without_the_permission_only_read(): void
    {
        $template = $this->approvedTemplate();
        $base = ['name' => 'Bad', 'template_id' => $template, 'is_dtmf' => true, 'start_date' => now('Asia/Kolkata')->toDateString(),
            'end_date' => now('Asia/Kolkata')->toDateString(), 'start_time' => '10:00:00'];
        $this->postJson($this->path('/campaigns'), $base + ['retry_max_attempts' => 9])->assertUnprocessable();
        $this->postJson($this->path('/campaigns'), $base + ['key_actions' => [['key' => '11', 'label' => 'x', 'outcome' => 'interested']]])->assertUnprocessable();
        $this->postJson($this->path('/campaigns'), $base + ['key_actions' => [['key' => '1', 'label' => 'x', 'outcome' => 'bogus']]])->assertUnprocessable();
        $this->postJson($this->path('/campaigns'), $base + ['goal' => 'bogus'])->assertUnprocessable();
        $id = $this->postJson($this->path('/campaigns'), $base + ['key_actions' => [['key' => '5', 'label' => 'Yes please', 'outcome' => 'interested']]])->assertCreated()->json('data');
        $this->assertSame([['key' => '5', 'label' => 'Yes please', 'outcome' => 'interested']], $id['key_actions']);

        $staff = User::create(['public_id' => (string) Str::ulid(), 'name' => 'Staff', 'email' => 'voice-staff@example.test', 'mobile_country_code' => '+91',
            'timezone' => 'Asia/Kolkata', 'platform_role' => 'user', 'status' => 'active']);
        $role = DB::table('roles')->insertGetId(['business_id' => $this->businessId, 'code' => 'voice_viewer', 'name' => 'Voice viewer', 'scope_type' => 'business', 'is_system' => false]);
        DB::table('permission_role')->insert(['role_id' => $role, 'permission_id' => DB::table('permissions')->where('code', 'voice.view')->value('id')]);
        $membership = DB::table('business_user')->insertGetId(['business_id' => $this->businessId, 'user_id' => $staff->id, 'role_id' => $role, 'employment_status' => 'active']);
        Sanctum::actingAs($staff);
        $this->getJson($this->path())->assertOk()->assertJsonPath('data.can_manage', false);
        $this->getJson($this->path('/do-not-call'))->assertOk();
        $this->postJson($this->path('/do-not-call'), ['numbers' => '9000000071'])->assertForbidden();
        $this->postJson($this->path('/scripts/draft'), ['goal' => 'offer', 'details' => 'A proper description of the offer', 'language' => 'en', 'tone' => 'friendly', 'keypress' => false])->assertForbidden();
        $this->postJson($this->path('/campaigns'), $base)->assertForbidden();
        $this->assertDatabaseHas('business_user', ['id' => $membership]);
    }
}
