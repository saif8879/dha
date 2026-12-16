<?php

namespace Tests\Feature;

use App\Jobs\ExecuteScheduledAiGeneration;
use App\Jobs\ImportWebsiteKnowledge;
use App\Jobs\PollVideoGeneration;
use App\Jobs\PublishYouTubeVideo;
use App\Models\AiGeneration;
use App\Models\AiModel;
use App\Models\Business;
use App\Models\BusinessAiSetting;
use App\Models\BusinessTrainingSession;
use App\Models\ContentProject;
use App\Models\ContentPrompt;
use App\Models\GeneratedAsset;
use App\Models\User;
use App\Models\YouTubeConnection;
use App\Models\YouTubePost;
use App\Services\AI\MarketingVideoService;
use App\Services\AI\MediaTrainingGateService;
use App\Services\AI\PublicWebsiteReader;
use App\Services\AI\TrainingLanguagePreference;
use App\Services\YouTube\YouTubePublisher;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class YouTubeWebsiteTrainingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Http::preventStrayRequests();
    }

    private function tenant(): array
    {
        $user = User::create(['public_id' => (string) Str::ulid(), 'name' => 'Publishing Owner', 'email' => Str::random(8).'@example.test', 'mobile_country_code' => '+91', 'timezone' => 'Asia/Kolkata', 'platform_role' => 'user', 'status' => 'active']);
        $id = DB::table('businesses')->insertGetId(['public_id' => (string) Str::ulid(), 'owner_user_id' => $user->id, 'category_id' => DB::table('business_categories')->value('id'), 'name' => 'Test Business', 'slug' => Str::random(12), 'default_language_id' => DB::table('languages')->value('id'), 'timezone' => 'Asia/Kolkata', 'currency_code' => 'INR', 'date_format' => 'd-m-Y', 'status' => 'active', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('business_user')->insert(['business_id' => $id, 'user_id' => $user->id, 'role_id' => DB::table('roles')->where('code', 'business_owner')->value('id'), 'employment_status' => 'active', 'joined_at' => now(), 'is_primary' => true]);
        Sanctum::actingAs($user);

        return [$user, Business::findOrFail($id), '/api/v1/businesses/'.DB::table('businesses')->where('id', $id)->value('public_id')];
    }

    private function connection(User $user, Business $b): YouTubeConnection
    {
        return YouTubeConnection::create(['business_id' => $b->id, 'user_id' => $user->id, 'channel_id' => 'UCtest', 'channel_title' => 'My channel', 'access_token' => 'secret-access', 'refresh_token' => 'secret-refresh', 'expires_at' => now()->addHour(), 'status' => 'connected']);
    }

    private function asset(Business $b): GeneratedAsset
    {
        $model = AiModel::firstOrFail();
        $project = ContentProject::create(['public_id' => (string) Str::ulid(), 'business_id' => $b->id, 'created_by' => $b->owner_user_id, 'status' => 'completed']);
        $prompt = ContentPrompt::create(['content_project_id' => $project->id, 'prompt' => 'Original video', 'created_by' => $b->owner_user_id]);
        $generation = AiGeneration::create(['public_id' => (string) Str::ulid(), 'business_id' => $b->id, 'user_id' => $b->owner_user_id, 'provider_id' => $model->provider_id, 'model_id' => $model->id, 'generation_type' => 'marketing_video', 'status' => 'completed']);

        return GeneratedAsset::create(['public_id' => (string) Str::ulid(), 'business_id' => $b->id, 'content_project_id' => $project->id, 'content_prompt_id' => $prompt->id, 'asset_type' => 'video', 'provider_id' => $model->provider_id, 'model_id' => $model->id, 'file_path' => 'videos/original.mp4', 'status' => 'ready', 'ai_generation_id' => $generation->id]);
    }

    public function test_website_extraction_preserves_text_and_removes_page_chrome(): void
    {
        $page = (new PublicWebsiteReader)->extract('<html><head><title>Products</title><script>hidden</script></head><body><nav>Menu</nav><h1>Our services</h1><p>We provide installation and support from Monday through Saturday.</p><footer>Footer tracking</footer></body></html>', 'https://example.test/services');
        $this->assertSame('Products', $page['title']);
        $this->assertStringContainsString('Our services', $page['content']);
        $this->assertStringNotContainsString('hidden', $page['content']);
        $this->assertStringNotContainsString('Menu', $page['content']);
        $this->assertStringNotContainsString('Footer', $page['content']);
    }

    public function test_private_website_and_unsafe_schemes_are_rejected_without_network(): void
    {
        foreach (['http://127.0.0.1', 'http://10.0.0.1', 'http://169.254.169.254', 'file:///etc/passwd', 'https://user:pass@example.com', 'https://example.com:8080'] as $url) {
            try {
                (new PublicWebsiteReader)->publicAddress($url);
                $this->fail('Unsafe URL accepted');
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('url', $e->errors());
            }
        }
        Http::assertNothingSent();
    }

    public function test_website_import_is_queued_and_requires_approval(): void
    {
        [$user, $b, $base] = $this->tenant();
        Queue::fake();
        $this->mock(PublicWebsiteReader::class, function ($mock) {
            $mock->shouldReceive('publicAddress')->once()->andReturn('93.184.216.34');
        });
        $source = $this->postJson($base.'/knowledge-sources/website', ['url' => 'https://example.test/services'])->assertStatus(202)->assertJsonPath('data.status', 'queued')->json('data');
        Queue::assertPushed(ImportWebsiteKnowledge::class);
        $this->postJson($base.'/knowledge-sources/'.$source['public_id'].'/approve')->assertStatus(422);
        $reader = \Mockery::mock(PublicWebsiteReader::class);
        $reader->shouldReceive('read')->once()->andReturn(['title' => 'Our services', 'url' => 'https://example.test/services', 'content' => str_repeat('We provide installation and customer support. ', 8)]);
        (new ImportWebsiteKnowledge($source['id']))->handle($reader);
        $this->assertDatabaseHas('knowledge_sources', ['id' => $source['id'], 'status' => 'pending_approval']);
        $this->assertDatabaseHas('knowledge_documents', ['knowledge_source_id' => $source['id'], 'approval_status' => 'pending']);
        $this->assertSame(0, DB::table('knowledge_chunks')->where('business_id', $b->id)->count());
        $embedding = DB::table('ai_models')->where('model_type', 'embedding')->value('id');
        BusinessAiSetting::create(['business_id' => $b->id, 'branch_id' => null, 'embedding_model_id' => $embedding, 'chat_model_id' => DB::table('ai_models')->where('model_type', 'chat')->value('id')]);
        $this->postJson($base.'/knowledge-sources/'.$source['public_id'].'/approve')->assertOk()->assertJsonPath('data.status', 'approved');
        $this->assertGreaterThan(0, DB::table('knowledge_chunks')->where('business_id', $b->id)->count());
    }

    public function test_language_commands_do_not_misclassify_business_facts(): void
    {
        foreach (['Please speak in English' => 'English', 'Hindi me baat karo' => 'Hindi', 'Hinglish mein continue karo' => 'Hinglish', 'हिंदी में बात करो' => 'Hindi'] as $text => $expected) {
            $this->assertSame($expected, TrainingLanguagePreference::detect($text));
        }
        $this->assertNull(TrainingLanguagePreference::detect('Our staff speak Hindi and English to customers.'));
    }

    public function test_training_language_is_saved_per_session(): void
    {
        [$user, $b, $base] = $this->tenant();
        $session = BusinessTrainingSession::create(['public_id' => (string) Str::ulid(), 'business_id' => $b->id, 'started_by' => $user->id, 'status' => 'in_progress', 'completion_percentage' => 0, 'version' => 1]);
        $this->putJson($base.'/training-sessions/'.$session->public_id.'/language', ['language' => 'Hinglish'])->assertOk()->assertJsonPath('data.language', 'Hinglish');
        $this->assertSame('Hinglish', $session->fresh()->conversation_language);
        $this->assertDatabaseCount('business_training_answers', 0);
        Http::assertNothingSent();
    }

    public function test_scheduler_worker_consumes_existing_video_and_delayed_polls_without_resubmitting(): void
    {
        [$user, $business] = $this->tenant();
        $worker = collect(Schedule::events())->firstWhere('description', 'work-ai-generation-queue');
        $this->assertNotNull($worker);
        $this->assertTrue($worker->runInBackground);
        $this->assertTrue($worker->withoutOverlapping);
        $this->assertStringContainsString('queue:work --queue=ai-generation ', $worker->command);
        $this->assertFalse($worker->filtersPass($this->app));
        config(['queue.default' => 'database']);
        $this->assertFalse($worker->filtersPass($this->app));
        $id = DB::table('scheduled_jobs')->insertGetId([
            'business_id' => $business->id, 'job_type' => 'ai_video_generation',
            'scheduled_at' => now(), 'status' => 'queued', 'attempts' => 0,
            'payload' => json_encode(['requested_by' => $user->id]),
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $asset = $this->asset($business);
        $asset->update(['status' => 'processing']);
        $asset->aiGeneration->update(['request_metadata' => ['scheduled_job_id' => $id]]);
        $this->mock(MediaTrainingGateService::class)->shouldReceive('ensureEligible')->once()->andReturn([]);
        $videos = $this->mock(MarketingVideoService::class);
        $videos->shouldReceive('start')->once()->andReturnUsing(function () use ($asset) {
            PollVideoGeneration::dispatch($asset->public_id)->delay(now()->addSeconds(10));

            return ['asset_id' => $asset->public_id, 'status' => 'processing'];
        });
        $videos->shouldReceive('status')->twice()->andReturn(
            ['status' => 'processing'],
            ['asset_id' => $asset->public_id, 'status' => 'ready', 'video_url' => '/clip.mp4']
        );
        ExecuteScheduledAiGeneration::dispatch($id);
        $this->assertTrue($worker->filtersPass($this->app));
        $run = fn () => $this->artisan('queue:work', ['--queue' => 'ai-generation', '--once' => true, '--sleep' => 0])->assertSuccessful()->run();
        $run();
        $this->assertDatabaseHas('scheduled_jobs', ['id' => $id, 'status' => 'processing']);
        $this->assertSame(1, Queue::delayedSize('ai-generation'));
        $this->assertTrue($worker->filtersPass($this->app));
        $this->travel(11)->seconds();
        $run();
        $this->assertSame(1, Queue::delayedSize('ai-generation'));
        $this->travel(16)->seconds();
        $run();
        $this->assertDatabaseHas('scheduled_jobs', ['id' => $id, 'status' => 'completed', 'attempts' => 1]);
        $this->assertFalse($worker->filtersPass($this->app));
        Http::assertNothingSent();
    }

    public function test_video_status_keeps_the_job_id_for_repeat_polls_before_publishing(): void
    {
        [$user, $business] = $this->tenant();
        $this->actingAs($user, 'web');
        $id = DB::table('scheduled_jobs')->insertGetId([
            'business_id' => $business->id, 'job_type' => 'ai_video_generation',
            'scheduled_at' => now(), 'status' => 'queued', 'attempts' => 0,
            'payload' => json_encode(['requested_by' => $user->id]),
            'created_at' => now(), 'updated_at' => now(),
        ]);

        foreach (['video-generation', 'motion-studio'] as $studio) {
            $base = "/admin/ai-content/{$studio}/jobs/";
            $nextId = $id;
            foreach (['queued', 'processing', 'completed', 'failed'] as $status) {
                DB::table('scheduled_jobs')->where('id', $id)->update(['status' => $status]);
                $nextId = $this->getJson($base.$nextId)->assertOk()
                    ->assertJsonPath('id', $id)->assertJsonPath('job_id', $id)
                    ->assertJsonPath('status', $status)->json('job_id');
            }
            foreach (['undefined', 'null', '0', '-1', '9223372036854775808'] as $invalid) {
                $this->getJson($base.$invalid)->assertNotFound();
            }
        }
        DB::table('scheduled_jobs')->where('id', $id)->update(['job_type' => 'ai_image_generation']);
        $this->getJson('/admin/ai-content/video-generation/jobs/'.$id)->assertNotFound();
    }

    public function test_web_youtube_can_connect_without_a_video_and_returns_to_the_correct_admin_page(): void
    {
        [$user, $business] = $this->tenant();
        $this->actingAs($user, 'web');
        config(['youtube.client_id' => 'client', 'youtube.client_secret' => 'secret',
            'youtube.redirect_uri' => 'https://dhanode.com/api/v1/youtube/callback']);
        $this->get('/admin/integrations-system/connect-integration')->assertOk()->assertSee('Connect YouTube');
        $this->get('/admin/ai-content/generated-assets')->assertOk()->assertSee('youtubeLibrary');
        $this->get('/admin/youtube')->assertOk()->assertSee('Connect YouTube')->assertSee('No completed videos');
        $url = $this->post('/admin/youtube/connect')->assertRedirect()->headers->get('Location');
        $this->assertSame('accounts.google.com', parse_url($url, PHP_URL_HOST));
        parse_str(parse_url($url, PHP_URL_QUERY), $params);
        $this->assertSame(config('youtube.redirect_uri'), $params['redirect_uri']);
        $this->assertSame('https://www.googleapis.com/auth/youtube.upload https://www.googleapis.com/auth/youtube.readonly', $params['scope']);
        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::response(['access_token' => 'access-test', 'refresh_token' => 'refresh-test', 'scope' => $params['scope'], 'expires_in' => 3600]),
            'https://www.googleapis.com/youtube/v3/channels*' => Http::response(['items' => [['id' => 'UCtest', 'snippet' => ['title' => 'Dhanode Demo Channel']]]]),
            'https://oauth2.googleapis.com/revoke' => Http::response([], 200),
        ]);
        $callback = '/api/v1/youtube/callback?code=demo&state='.$params['state'];
        $this->get($callback)->assertRedirect('/admin/youtube?result=connected')->assertHeader('Referrer-Policy', 'no-referrer');
        $this->get($callback)->assertStatus(410);
        $this->get('/admin/youtube')->assertOk()->assertSee('Dhanode Demo Channel')->assertDontSee('access-test')->assertDontSee('refresh-test');
        $this->get('/admin/integrations-system/integration-connections')->assertOk()->assertSee('Dhanode Demo Channel');
        $this->post('/admin/youtube/disconnect')->assertRedirect('/admin/youtube');
        $this->assertDatabaseHas('youtube_connections', ['business_id' => $business->id, 'status' => 'disconnected']);
    }

    public function test_admin_youtube_callback_rejects_another_session_before_contacting_google(): void
    {
        [$user] = $this->tenant();
        $this->actingAs($user, 'web');
        config(['youtube.client_id' => 'client', 'youtube.client_secret' => 'secret']);
        $url = $this->post('/admin/youtube/connect')->assertRedirect()->headers->get('Location');
        parse_str(parse_url($url, PHP_URL_QUERY), $params);
        $this->withSession(['_token' => Str::random(40)])
            ->get('/api/v1/youtube/callback?code=demo&state='.$params['state'])->assertForbidden();
        Http::assertNothingSent();
        $this->assertDatabaseCount('youtube_connections', 0);
    }

    public function test_admin_youtube_schedule_preserves_indian_time_and_hides_other_business_videos(): void
    {
        [$user, $business] = $this->tenant();
        $this->connection($user, $business);
        $video = $this->asset($business);
        [, $other] = $this->tenant();
        $otherVideo = $this->asset($other);
        $otherVideo->update(['file_path' => 'other-business.mp4']);
        $this->actingAs($user, 'web');
        config(['youtube.client_id' => 'client', 'youtube.client_secret' => 'secret']);
        Queue::fake();
        $this->get('/admin/youtube')->assertOk()->assertDontSee('other-business.mp4');
        $time = now('Asia/Kolkata')->addDay()->startOfMinute();
        $data = ['channel_id' => 'UCtest', 'asset_id' => $video->public_id, 'title' => 'Scheduled upload',
            'made_for_kids' => '0', 'privacy_status' => 'scheduled', 'idempotency_key' => 'web-scheduled',
            'confirmed' => '1', 'publish_at' => $time->format('Y-m-d\TH:i')];
        $this->post('/admin/youtube/uploads', ['asset_id' => $otherVideo->public_id] + $data)->assertNotFound();
        $this->post('/admin/youtube/uploads', $data)->assertRedirect('/admin/youtube');
        $this->assertSame($time->timestamp, YouTubePost::sole()->publish_at->timestamp);
        Queue::assertPushed(PublishYouTubeVideo::class, 1);
    }

    public function test_admin_youtube_upload_requires_review_and_the_selected_channel_and_deduplicates(): void
    {
        [$user, $business] = $this->tenant();
        $this->actingAs($user, 'web');
        $this->connection($user, $business);
        $video = $this->asset($business);
        Queue::fake();
        config(['youtube.client_id' => 'client', 'youtube.client_secret' => 'secret']);
        $this->get('/admin/youtube?asset='.$video->public_id)->assertOk()->assertSee('Review upload')
            ->assertSee($video->public_id)->assertDontSee('secret-access')->assertDontSee('secret-refresh');
        $data = ['channel_id' => 'UCtest', 'asset_id' => $video->public_id, 'title' => 'Private test',
            'made_for_kids' => '0', 'privacy_status' => 'private', 'idempotency_key' => 'web-first'];
        $this->post('/admin/youtube/uploads', $data)->assertSessionHasErrors('confirmed');
        $data['confirmed'] = '1';
        $this->post('/admin/youtube/uploads', ['channel_id' => 'UCother'] + $data)->assertNotFound();
        $this->post('/admin/youtube/uploads', ['privacy_status' => 'scheduled'] + $data)->assertSessionHasErrors('publish_at');
        Queue::assertNothingPushed();
        $this->post('/admin/youtube/uploads', $data + ['publish_at' => now()->addDay()->toDateTimeString()])->assertRedirect('/admin/youtube');
        $this->post('/admin/youtube/uploads', $data)->assertRedirect('/admin/youtube');
        Queue::assertPushed(PublishYouTubeVideo::class, 1);
        $this->assertDatabaseHas('youtube_posts', ['privacy_status' => 'private', 'asset_id' => $video->id, 'publish_at' => null]);
        $this->get('/admin/youtube')->assertOk()->assertSee('Private test')->assertSee('Queued');
        $video->update(['status' => 'failed']);
        $this->post('/admin/youtube/uploads', ['idempotency_key' => 'second'] + $data)->assertNotFound();
        $this->get('/admin/youtube')->assertDontSee('videos/original.mp4');
    }

    public function test_admin_youtube_respects_business_permissions_and_configuration(): void
    {
        [$user, $business] = $this->tenant();
        $this->actingAs($user, 'web');
        config(['youtube.client_id' => '', 'youtube.client_secret' => '']);
        $this->get('/admin/youtube')->assertOk()->assertSee('configure YouTube OAuth')->assertDontSee('Connect YouTube');
        $this->post('/admin/youtube/connect')->assertStatus(422);
        $member = $user->replicate();
        $member->public_id = (string) Str::ulid();
        $member->email = 'readonly@example.test';
        $member->save();
        $role = DB::table('roles')->insertGetId(['business_id' => $business->id, 'code' => 'readonly_test', 'name' => 'Reader', 'scope_type' => 'business', 'is_system' => false]);
        DB::table('business_user')->insert(['business_id' => $business->id, 'user_id' => $member->id, 'role_id' => $role, 'employment_status' => 'active', 'joined_at' => now(), 'is_primary' => true]);
        $this->actingAs($member, 'web');
        $this->get('/admin/youtube')->assertForbidden();
        $this->post('/admin/youtube/connect')->assertForbidden();
        Http::assertNothingSent();
    }

    public function test_youtube_queue_is_idempotent_and_hides_tokens(): void
    {
        [$user, $b, $base] = $this->tenant();
        Queue::fake();
        $c = $this->connection($user, $b);
        $asset = $this->asset($b);
        $payload = ['asset_id' => $asset->public_id, 'title' => 'Our product', 'privacy_status' => 'private', 'made_for_kids' => false, 'idempotency_key' => 'test-upload-1'];
        $this->postJson($base.'/youtube/posts', $payload)->assertStatus(202);
        $this->postJson($base.'/youtube/posts', $payload)->assertOk();
        $this->assertDatabaseCount('youtube_posts', 1);
        Queue::assertPushed(PublishYouTubeVideo::class, 1);
        $result = $this->getJson($base.'/youtube')->assertOk();
        $this->assertStringNotContainsString('secret-access', $result->getContent());
        $this->assertNotSame('secret-access', DB::table('youtube_connections')->where('id', $c->id)->value('access_token'));
    }

    public function test_youtube_rejects_past_schedule_and_other_tenant_asset(): void
    {
        [$user, $b, $base] = $this->tenant();
        Queue::fake();
        $this->connection($user, $b);
        $asset = $this->asset($b);
        $payload = ['asset_id' => $asset->public_id, 'title' => 'Test', 'privacy_status' => 'public', 'made_for_kids' => false, 'idempotency_key' => 'past', 'publish_at' => now()->subMinute()->toIso8601String()];
        $this->postJson($base.'/youtube/posts', $payload)->assertStatus(422);
        unset($payload['publish_at']);
        [$otherUser, $otherBusiness] = $this->tenant();
        $asset->update(['business_id' => $otherBusiness->id]);
        Sanctum::actingAs($user);
        $this->postJson($base.'/youtube/posts', $payload)->assertNotFound();
        Queue::assertNothingPushed();
    }

    public function test_youtube_upload_sends_original_bytes_and_private_publish_at(): void
    {
        [$user, $b] = $this->tenant();
        Storage::fake('public');
        Storage::disk('public')->put('videos/original.mp4', 'original-video-bytes');
        $c = $this->connection($user, $b);
        $asset = $this->asset($b);
        $p = YouTubePost::create(['public_id' => (string) Str::ulid(), 'business_id' => $b->id, 'user_id' => $user->id, 'connection_id' => $c->id, 'asset_id' => $asset->id, 'channel_id' => $c->channel_id, 'idempotency_key' => 'original', 'title' => 'My video', 'description' => '', 'privacy_status' => 'public', 'made_for_kids' => false, 'publish_at' => now()->addDay()]);
        Http::fake(['https://www.googleapis.com/upload/*' => Http::response([], 200, ['Location' => 'https://www.googleapis.com/resumable/test']), 'https://www.googleapis.com/resumable/test' => Http::response(['id' => 'yt123', 'status' => ['privacyStatus' => 'private', 'publishAt' => now()->addDay()->toIso8601String()]])]);
        app(YouTubePublisher::class)->upload($p, $c);
        Http::assertSent(fn ($r) => $r->method() === 'POST' && $r['status']['privacyStatus'] === 'private' && ! empty($r['status']['publishAt']) && $r['status']['containsSyntheticMedia'] === true);
        Http::assertSent(fn ($r) => $r->method() === 'PUT' && $r->body() === 'original-video-bytes');
        $this->assertSame('scheduled', $p->fresh()->status);
    }

    public function test_youtube_uploads_use_their_own_queue_and_the_scheduler_runs_it(): void
    {
        $post = $this->queuedVideo('0123456789');
        Queue::assertPushedOn('youtube', PublishYouTubeVideo::class, fn ($job) => $job->postId === $post->id);
        $worker = collect(Schedule::events())->firstWhere('description', 'work-youtube-queue');
        $this->assertNotNull($worker);
        $this->assertTrue($worker->runInBackground);
        $this->assertTrue($worker->withoutOverlapping);
        $this->assertStringContainsString('queue:work --queue=youtube ', $worker->command);
        $this->assertStringContainsString('--timeout=900', $worker->command);
        $this->assertTrue(collect(Schedule::events())->contains(fn ($event) => str_contains((string) $event->command, 'youtube:recover-uploads')));
        // Worker timeout above the job's, retry interval above both, lock longer than the job.
        $job = new PublishYouTubeVideo($post->id);
        $this->assertSame(900, $job->timeout);
        $this->assertGreaterThan(900, (int) config('queue.connections.database.retry_after'));
    }

    public function test_a_queued_upload_reaches_youtube_through_the_scheduler_worker_with_the_database_queue(): void
    {
        [$user, $business, $base] = $this->tenant();
        $this->connection($user, $business)->update(['expires_at' => now()->addHour()]);
        $asset = $this->asset($business);
        Storage::fake('public');
        Storage::disk('public')->put($asset->file_path, 'original-video-bytes');
        config(['queue.default' => 'database']);
        Http::fake([
            'https://www.googleapis.com/upload/*' => Http::response([], 200, ['Location' => 'https://www.googleapis.com/resumable/e2e']),
            'https://www.googleapis.com/resumable/e2e' => Http::response(['id' => 'yt-e2e', 'status' => ['privacyStatus' => 'unlisted']], 201),
        ]);
        $this->postJson($base.'/youtube/posts', ['asset_id' => $asset->public_id, 'title' => 'Launch video',
            'privacy_status' => 'unlisted', 'made_for_kids' => false, 'idempotency_key' => 'e2e'])->assertStatus(202);
        $post = YouTubePost::sole();

        // The live failure: a worker for "default" alone never starts the upload.
        $this->artisan('queue:work', ['--queue' => 'default', '--once' => true, '--sleep' => 0])->assertSuccessful();
        $this->assertSame('queued', $post->fresh()->status);
        Http::assertNothingSent();

        $worker = collect(Schedule::events())->firstWhere('description', 'work-youtube-queue');
        $this->assertTrue($worker->filtersPass($this->app));
        $this->artisan('queue:work', ['--queue' => 'youtube', '--once' => true, '--sleep' => 0])->assertSuccessful();
        $this->assertSame(['status' => 'uploaded', 'youtube_video_id' => 'yt-e2e'], $post->fresh()->only('status', 'youtube_video_id'));
        Http::assertSent(fn ($r) => $r->method() === 'PUT' && $r->body() === 'original-video-bytes');
        $this->assertFalse($worker->filtersPass($this->app));
    }

    public function test_uploads_still_waiting_are_sent_again_without_touching_running_or_finished_ones(): void
    {
        $post = $this->queuedVideo('0123456789');
        $uploading = $post->replicate(['public_id', 'idempotency_key']);
        $uploading->fill(['public_id' => (string) Str::ulid(), 'idempotency_key' => 'uploading', 'status' => 'uploading'])->save();
        $failed = $post->replicate(['public_id', 'idempotency_key']);
        $failed->fill(['public_id' => (string) Str::ulid(), 'idempotency_key' => 'failed', 'status' => 'failed'])->save();
        $done = $post->replicate(['public_id', 'idempotency_key']);
        $done->fill(['public_id' => (string) Str::ulid(), 'idempotency_key' => 'done', 'status' => 'uploaded', 'youtube_video_id' => 'abc'])->save();
        Queue::fake();

        $this->artisan('youtube:recover-uploads')->expectsOutputToContain('No YouTube upload is waiting')->assertSuccessful();
        Queue::assertNothingPushed();

        $this->travel(11)->minutes();
        $this->artisan('youtube:recover-uploads')->expectsOutputToContain('Sent 1 waiting')->assertSuccessful();
        Queue::assertPushedOn('youtube', PublishYouTubeVideo::class, fn ($job) => $job->postId === $post->id);
        Queue::assertPushed(PublishYouTubeVideo::class, 1);
        // The same upload is not sent again at once.
        $this->artisan('youtube:recover-uploads')->assertSuccessful();
        Queue::assertPushed(PublishYouTubeVideo::class, 1);

        // An upload that stopped mid-way is resumed after the job timeout has long passed.
        $this->travel(25)->minutes();
        $this->artisan('youtube:recover-uploads')->expectsOutputToContain('Sent 2 waiting')->assertSuccessful();
        Queue::assertPushed(PublishYouTubeVideo::class, fn ($job) => $job->postId === $uploading->id);
        Queue::assertNotPushed(PublishYouTubeVideo::class, fn ($job) => in_array($job->postId, [$failed->id, $done->id], true));
        Http::assertNothingSent();
    }

    public function test_a_second_copy_of_the_upload_job_never_uploads_or_fails_the_post(): void
    {
        $post = $this->queuedVideo('0123456789');
        $lock = Cache::lock('youtube-post-'.$post->id, 60);
        $this->assertTrue($lock->get());
        $copy = new PublishYouTubeVideo($post->id);
        $copy->handle(app(YouTubePublisher::class));
        $this->assertSame('queued', $post->fresh()->status);
        $lock->release();

        // A failed or cancelled upload is left alone, even by a stale copy of the job.
        foreach (['failed', 'cancelled'] as $status) {
            $post->update(['status' => $status]);
            (new PublishYouTubeVideo($post->id))->handle(app(YouTubePublisher::class));
            $this->assertSame($status, $post->fresh()->status);
        }
        Http::assertNothingSent();
    }

    public function test_web_retry_requeues_only_a_failed_upload_of_the_same_user(): void
    {
        $post = $this->queuedVideo('0123456789');
        $user = User::findOrFail($post->user_id);
        $this->actingAs($user, 'web');
        config(['youtube.client_id' => 'client', 'youtube.client_secret' => 'secret']);
        $post->update(['status' => 'failed', 'error_message' => 'YouTube upload could not finish.']);
        Queue::fake();

        $this->get('/admin/youtube')->assertOk()->assertSee('Retry upload');
        $this->post('/admin/youtube/uploads/'.$post->public_id.'/retry')->assertRedirect('/admin/youtube');
        $this->assertDatabaseHas('youtube_posts', ['id' => $post->id, 'status' => 'queued', 'error_message' => null]);
        Queue::assertPushedOn('youtube', PublishYouTubeVideo::class, fn ($job) => $job->postId === $post->id);

        // Queued, uploaded and other people's uploads are not sent again.
        $this->post('/admin/youtube/uploads/'.$post->public_id.'/retry')->assertRedirect('/admin/youtube');
        $post->update(['status' => 'failed', 'youtube_video_id' => 'already-there']);
        $this->post('/admin/youtube/uploads/'.$post->public_id.'/retry')->assertRedirect('/admin/youtube');
        Queue::assertPushed(PublishYouTubeVideo::class, 1);
        $other = User::create(['public_id' => (string) Str::ulid(), 'name' => 'Other', 'email' => 'other-yt@example.test', 'mobile_country_code' => '+91', 'timezone' => 'Asia/Kolkata', 'status' => 'active']);
        DB::table('business_user')->insert(['business_id' => $post->business_id, 'user_id' => $other->id, 'role_id' => DB::table('roles')->where('code', 'business_owner')->value('id'), 'employment_status' => 'active', 'joined_at' => now(), 'is_primary' => true]);
        $this->actingAs($other, 'web');
        $this->post('/admin/youtube/uploads/'.$post->public_id.'/retry')->assertNotFound();

        // An upload still waiting after 10 minutes says so.
        $this->actingAs($user, 'web');
        $post->update(['status' => 'queued', 'youtube_video_id' => null]);
        $this->travel(11)->minutes();
        $this->get('/admin/youtube')->assertOk()->assertSee("Still waiting for the server's upload worker", false);
        Http::assertNothingSent();
    }

    public function test_youtube_check_explains_the_setup_without_secrets(): void
    {
        $this->queuedVideo('0123456789');
        config(['youtube.client_id' => 'client', 'youtube.client_secret' => 'top-secret-value']);
        $this->artisan('youtube:check')
            ->expectsOutputToContain('OK   YouTube client ID and secret are set')
            ->expectsOutputToContain('Queue "youtube"')
            ->expectsOutputToContain('Uploads queued           1')
            ->expectsOutputToContain('artisan schedule:run')
            ->doesntExpectOutputToContain('top-secret-value')
            ->assertFailed();
        Http::assertNothingSent();
    }

    private function queuedVideo(string $bytes): YouTubePost
    {
        [$user, $business, $base] = $this->tenant();
        $this->connection($user, $business);
        $asset = $this->asset($business);
        Storage::fake('public');
        Storage::disk('public')->put($asset->file_path, $bytes);
        Queue::fake();
        $this->postJson($base.'/youtube/posts', [
            'asset_id' => $asset->public_id,
            'title' => 'Resumable video',
            'privacy_status' => 'private',
            'made_for_kids' => false,
            'idempotency_key' => 'resumable',
        ])->assertStatus(202);

        return YouTubePost::sole();
    }

    public function test_youtube_large_video_sends_one_range_per_chunk(): void
    {
        $chunkSize = 8 * 1024 * 1024;
        $size = $chunkSize + 4;
        $post = $this->queuedVideo(str_repeat('a', $chunkSize).'tail');
        $session = 'https://www.googleapis.com/resumable/large';
        Http::fake([
            'https://www.googleapis.com/upload/*' => Http::response([], 200, ['Location' => $session]),
            $session => Http::sequence()
                ->push('', 308, ['Range' => 'bytes=0-'.($chunkSize - 1)])
                ->push(['id' => 'large', 'status' => ['privacyStatus' => 'private']], 201),
        ]);

        (new PublishYouTubeVideo($post->id))->handle(app(YouTubePublisher::class));

        Http::assertSentCount(3);
        $puts = Http::recorded(fn ($r) => $r->method() === 'PUT')->values();
        $this->assertCount(2, $puts);
        $this->assertSame(['bytes 0-'.($chunkSize - 1).'/'.$size], $puts[0][0]->header('Content-Range'));
        $this->assertSame($chunkSize, strlen($puts[0][0]->body()));
        $this->assertSame(['bytes '.$chunkSize.'-'.($size - 1).'/'.$size], $puts[1][0]->header('Content-Range'));
        $this->assertSame('tail', $puts[1][0]->body());
        $this->assertFalse($puts[1][0]->hasHeader('X-Upload-Content-Length'));
        $this->assertSame('large', $post->fresh()->youtube_video_id);
    }

    public function test_youtube_retry_resumes_after_last_confirmed_byte_in_same_session(): void
    {
        $post = $this->queuedVideo('0123456789');
        $session = 'https://www.googleapis.com/resumable/interrupted';
        Http::fake([
            'https://www.googleapis.com/upload/*' => Http::response([], 200, ['Location' => $session]),
            $session => Http::sequence()
                ->push('', 503)
                ->push('', 308, ['Range' => 'bytes=0-4'])
                ->push(['id' => 'resumed', 'status' => ['privacyStatus' => 'private']], 201),
        ]);

        try {
            (new PublishYouTubeVideo($post->id))->handle(app(YouTubePublisher::class));
            $this->fail('An interrupted upload should trigger a queue retry.');
        } catch (RequestException $e) {
            $this->assertSame(503, $e->response->status());
        }
        $this->assertSame($session, $post->fresh()->upload_session);
        (new PublishYouTubeVideo($post->id))->handle(app(YouTubePublisher::class));

        Http::assertSentCount(4);
        $puts = Http::recorded(fn ($r) => $r->method() === 'PUT' && $r->url() === $session)->values();
        $this->assertCount(3, $puts);
        $this->assertSame(['bytes */10'], $puts[1][0]->header('Content-Range'));
        $this->assertSame('', $puts[1][0]->body());
        $this->assertSame(['bytes 5-9/10'], $puts[2][0]->header('Content-Range'));
        $this->assertSame('56789', $puts[2][0]->body());
        $this->assertSame('resumed', $post->fresh()->youtube_video_id);
    }

    public function test_retry_reconciles_completed_upload_instead_of_creating_duplicate(): void
    {
        [$user, $b] = $this->tenant();
        Storage::fake('public');
        Storage::disk('public')->put('videos/original.mp4', 'original');
        $c = $this->connection($user, $b);
        $asset = $this->asset($b);
        $p = YouTubePost::create(['public_id' => (string) Str::ulid(), 'business_id' => $b->id, 'user_id' => $user->id, 'connection_id' => $c->id, 'asset_id' => $asset->id, 'channel_id' => $c->channel_id, 'idempotency_key' => 'retry', 'title' => 'Retry', 'description' => '', 'privacy_status' => 'private', 'made_for_kids' => false, 'upload_session' => 'https://www.googleapis.com/resumable/test']);
        Http::fake(['https://www.googleapis.com/resumable/test' => Http::response(['id' => 'already-created', 'status' => ['privacyStatus' => 'private']])]);
        app(YouTubePublisher::class)->upload($p, $c);
        Http::assertSentCount(1);
        Http::assertNotSent(fn ($r) => $r->method() === 'POST');
        $this->assertSame('already-created', $p->fresh()->youtube_video_id);
    }

    public function test_expired_oauth_state_does_not_exchange_code(): void
    {
        $this->get('/api/v1/youtube/callback?state='.str_repeat('a', 64).'&code=not-a-real-code')->assertStatus(410);
        Http::assertNothingSent();
    }

    public function test_schedule_preserves_absolute_time_from_app_utc_request(): void
    {
        [$user, $b, $base] = $this->tenant();
        Queue::fake();
        $this->connection($user, $b);
        $asset = $this->asset($b);
        $when = now()->addDay()->utc()->startOfMinute();
        $this->postJson($base.'/youtube/posts', ['asset_id' => $asset->public_id, 'title' => 'Scheduled', 'privacy_status' => 'public', 'made_for_kids' => false, 'idempotency_key' => 'timezone', 'publish_at' => $when->toIso8601String()])->assertStatus(202);
        $this->assertSame($when->timestamp, YouTubePost::firstOrFail()->publish_at->timestamp);
    }

    public function test_oauth_requires_upload_permission_and_state_is_single_use(): void
    {
        [$user, $b, $base] = $this->tenant();
        config(['youtube.client_id' => 'test-client', 'youtube.client_secret' => 'test-secret']);
        $url = $this->postJson($base.'/youtube/connect')->assertOk()->json('data.url');
        parse_str(parse_url($url, PHP_URL_QUERY), $query);
        Http::fake(['https://oauth2.googleapis.com/token' => Http::response(['access_token' => 'test', 'scope' => 'https://www.googleapis.com/auth/youtube.readonly'])]);
        $callback = '/api/v1/youtube/callback?state='.$query['state'].'&code=test';
        $this->get($callback)->assertStatus(422);
        $this->get($callback)->assertStatus(410);
        $this->assertDatabaseCount('youtube_connections', 0);
        Http::assertSentCount(1);
    }
}
