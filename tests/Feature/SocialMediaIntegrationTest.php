<?php

namespace Tests\Feature;

use App\AI\AiProviderManager;
use App\AI\Contracts\AiProvider;
use App\AI\Data\ChatRequest;
use App\AI\Data\ChatResult;
use App\Jobs\ProcessSocialWebhookEvent;
use App\Jobs\PublishSocialDestination;
use App\Models\Business;
use App\Models\SocialAnalyticsSnapshot;
use App\Models\SocialComment;
use App\Models\SocialConnection;
use App\Models\SocialConversation;
use App\Models\SocialMessage;
use App\Models\SocialPost;
use App\Models\SocialPostDestination;
use App\Models\SocialWebhookEvent;
use App\Models\User;
use App\Services\Social\MetaGraphClient;
use App\Services\Social\SocialAnalyticsService;
use App\Services\Social\SocialInboxService;
use App\Services\Social\SocialMediaService;
use App\Services\Social\SocialPublisher;
use App\Services\Social\SocialWebhookService;
use App\Services\Storage\MediaS3Adapter;
use Aws\S3\S3Client;
use Database\Seeders\DatabaseSeeder;
use GuzzleHttp\Promise\PromiseInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use League\Flysystem\Filesystem;
use League\Flysystem\Local\LocalFilesystemAdapter;
use Tests\TestCase;

/** Instagram and Threads. Every Meta call is faked: these tests never reach instagram.com, threads.net or facebook.com. */
class SocialMediaIntegrationTest extends TestCase
{
    use RefreshDatabase;

    /** @var array<int, array{method: string, url: string, data: array}> */
    private array $calls = [];

    /** @var array<string, mixed> path => response (array, int status, callable or Throwable) */
    private array $routes = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Storage::fake('local');
        config([
            'instagram.enabled' => true, 'instagram.app_id' => 'ig-app', 'instagram.app_secret' => 'ig-secret', 'instagram.redirect_uri' => 'https://dhanode.test/api/v1/instagram/callback',
            'instagram.webhook_verify_token' => 'verify-me', 'instagram.messaging_enabled' => true, 'instagram.comments_enabled' => true, 'instagram.insights_enabled' => false,
            'threads.enabled' => true, 'threads.app_id' => 'th-app', 'threads.app_secret' => 'th-secret', 'threads.redirect_uri' => 'https://dhanode.test/api/v1/threads/callback',
            'threads.replies_enabled' => true, 'instagram.ai_credits_per_caption' => 0,
        ]);
        Http::preventStrayRequests();
        Http::fake(function (HttpRequest $request) {
            $path = parse_url($request->url(), PHP_URL_HOST).parse_url($request->url(), PHP_URL_PATH);
            $this->calls[] = ['method' => $request->method(), 'url' => $request->url(), 'path' => $path, 'data' => $request->data()];
            foreach ($this->routes as $pattern => $response) {
                [$method, $pathPattern] = explode(' ', $pattern, 2);
                if ($method === $request->method() && Str::is($pathPattern, $path)) {
                    if (is_callable($response)) {
                        $response = $response($request);
                    }
                    if ($response instanceof \Throwable) {
                        throw $response;
                    }
                    if ($response instanceof PromiseInterface) {
                        return $response;
                    }

                    return is_int($response) ? Http::response(['error' => ['message' => 'Refused by test', 'code' => 100]], $response) : Http::response($response);
                }
            }

            return Http::response(['error' => ['message' => 'Unexpected call in test: '.$request->method().' '.$path, 'code' => 100]], 400);
        });
    }

    // ---- helpers ------------------------------------------------------------------------------------------

    private function tenant(string $role = 'business_owner'): array
    {
        $user = $this->user($role);
        $id = DB::table('businesses')->insertGetId(['public_id' => (string) Str::ulid(), 'owner_user_id' => $user->id, 'category_id' => DB::table('business_categories')->value('id'),
            'name' => 'Social Test Business', 'slug' => Str::random(12), 'default_language_id' => DB::table('languages')->value('id'), 'timezone' => 'Asia/Kolkata',
            'currency_code' => 'INR', 'date_format' => 'd-m-Y', 'status' => 'active', 'created_at' => now(), 'updated_at' => now()]);
        $this->join($user, $id, 'business_owner');
        Sanctum::actingAs($user);

        return [$user, Business::findOrFail($id), '/api/v1/businesses/'.DB::table('businesses')->where('id', $id)->value('public_id').'/social'];
    }

    private function user(string $name): User
    {
        return User::create(['public_id' => (string) Str::ulid(), 'name' => 'Social '.$name, 'email' => Str::random(8).'@example.test', 'mobile_country_code' => '+91',
            'timezone' => 'Asia/Kolkata', 'platform_role' => 'user', 'status' => 'active']);
    }

    private function join(User $user, int $businessId, string $role): void
    {
        DB::table('business_user')->insert(['business_id' => $businessId, 'user_id' => $user->id, 'role_id' => DB::table('roles')->where('code', $role)->value('id'),
            'employment_status' => 'active', 'joined_at' => now(), 'is_primary' => true]);
    }

    private function account(Business $business, string $provider = 'instagram', array $extra = []): SocialConnection
    {
        return SocialConnection::create(array_merge([
            'public_id' => (string) Str::ulid(), 'business_id' => $business->id, 'user_id' => $business->owner_user_id, 'provider' => $provider,
            'provider_user_id' => $provider === 'instagram' ? '17841400000000001' : '9000000001', 'username' => $provider === 'instagram' ? 'dhanode.shop' : 'dhanode.threads',
            'name' => 'Dhanode Shop', 'access_token' => 'secret-'.$provider.'-token', 'expires_at' => now()->addDays(50), 'status' => 'connected',
            'scopes' => $provider === 'instagram'
                ? ['instagram_business_basic', 'instagram_business_content_publish', 'instagram_business_manage_messages', 'instagram_business_manage_comments']
                : ['threads_basic', 'threads_content_publish', 'threads_read_replies', 'threads_manage_replies'],
        ], $extra));
    }

    private function draft(string $base, array $destinations, array $data = []): array
    {
        return $this->postJson($base.'/posts', array_merge(['caption' => "New arrivals ✨ #Diwali\nनमस्ते", 'destinations' => $destinations], $data))->assertCreated()->json('data');
    }

    private function upload(string $base, string $postId, UploadedFile $file, string $role = 'item'): void
    {
        $this->post($base.'/posts/'.$postId.'/media', ['file' => $file, 'role' => $role], ['Accept' => 'application/json'])->assertCreated();
    }

    /** Runs the publisher for a destination until it stops asking for another step. */
    private function runPublisher(string $destinationPublicId, int $maxSteps = 6): SocialPostDestination
    {
        $destination = SocialPostDestination::where('public_id', $destinationPublicId)->firstOrFail();
        for ($i = 0; $i < $maxSteps; $i++) {
            if (app(SocialPublisher::class)->run($destination->id) === null) {
                break;
            }
            $this->travel(2)->minutes();
        }

        return $destination->fresh();
    }

    private function calls(string $method, string $pathPattern): array
    {
        return array_values(array_filter($this->calls, fn ($c) => $c['method'] === $method && Str::is($pathPattern, $c['path'])));
    }

    private function signed(string $body, string $secret = 'ig-secret'): array
    {
        return ['X-Hub-Signature-256' => 'sha256='.hash_hmac('sha256', $body, $secret), 'Content-Type' => 'application/json'];
    }

    private function fakeAi(string $text = 'Yes, the kurta is available in M and L.'): object
    {
        $driver = new class($text) implements AiProvider
        {
            public array $requests = [];

            public function __construct(private string $text) {}

            public function chat(ChatRequest $request): ChatResult
            {
                $this->requests[] = $request;

                return new ChatResult($this->text, 50, 20, 10);
            }
        };
        $this->mock(AiProviderManager::class, function ($mock) use ($driver) {
            $mock->shouldReceive('configured')->andReturn(true);
            $mock->shouldReceive('driver')->andReturn($driver);
        });

        return $driver;
    }

    private function aiSettings(Business $business, bool $autoReply = true): void
    {
        DB::table('business_ai_settings')->insert(['business_id' => $business->id, 'branch_id' => null, 'chat_model_id' => DB::table('ai_models')->where('model_type', 'chat')->value('id'),
            'embedding_model_id' => DB::table('ai_models')->where('model_type', 'embedding')->value('id') ?? DB::table('ai_models')->value('id'), 'temperature' => .3,
            'max_output_tokens' => 500, 'confidence_threshold' => 0, 'auto_reply_enabled' => $autoReply, 'fallback_to_human' => true, 'created_at' => now(), 'updated_at' => now()]);
        DB::table('credit_wallets')->updateOrInsert(['business_id' => $business->id], ['balance' => 100000, 'reserved_balance' => 0, 'lifetime_purchased' => 100000, 'lifetime_consumed' => 0, 'version' => 1]);
    }

    private function dmPayload(SocialConnection $c, string $mid, string $text, string $sender = '5550001', bool $echo = false): string
    {
        return json_encode(['object' => 'instagram', 'entry' => [['id' => $c->provider_user_id, 'time' => time(), 'messaging' => [[
            'sender' => ['id' => $echo ? $c->provider_user_id : $sender], 'recipient' => ['id' => $echo ? $sender : $c->provider_user_id], 'timestamp' => (int) (microtime(true) * 1000),
            'message' => array_filter(['mid' => $mid, 'text' => $text, 'is_echo' => $echo ?: null]),
        ]]]]]);
    }

    /** Stores a webhook body and runs its jobs synchronously, as the queue worker would. */
    private function deliver(string $provider, string $body, string $secret): void
    {
        Queue::fake();
        $this->call('POST', '/api/v1/webhooks/'.$provider, [], [], [], ['HTTP_X_HUB_SIGNATURE_256' => 'sha256='.hash_hmac('sha256', $body, $secret), 'CONTENT_TYPE' => 'application/json'], $body)->assertOk();
        // A repeated delivery is stored once, so it may queue nothing.
        Queue::pushed(ProcessSocialWebhookEvent::class)->each(fn (ProcessSocialWebhookEvent $job) => $job->handle(app(SocialWebhookService::class)));
    }

    // ---- connection ---------------------------------------------------------------------------------------

    public function test_instagram_connects_with_single_use_state_and_token_stays_on_server(): void
    {
        [$user, $business, $base] = $this->tenant();
        $this->routes = [
            'POST api.instagram.com/oauth/access_token' => ['data' => [['access_token' => 'short-ig', 'user_id' => '17841400000000001', 'permissions' => 'instagram_business_basic,instagram_business_content_publish']]],
            'GET graph.instagram.com/access_token' => ['access_token' => 'long-lived-secret-ig', 'token_type' => 'bearer', 'expires_in' => 5183944],
            'GET graph.instagram.com/v27.0/me' => ['id' => '2600000000000001', 'username' => 'dhanode.shop', 'name' => 'Dhanode Shop', 'followers_count' => 1200, 'media_count' => 40],
            'POST graph.instagram.com/v27.0/17841400000000001/subscribed_apps' => ['success' => true],
        ];
        $url = $this->postJson($base.'/connect/instagram', ['client' => 'mobile'])->assertOk()->json('data.url');
        $this->assertStringStartsWith('https://www.instagram.com/oauth/authorize?', $url);
        parse_str((string) parse_url($url, PHP_URL_QUERY), $query);
        $this->assertSame('instagram_business_basic,instagram_business_content_publish,instagram_business_manage_messages,instagram_business_manage_comments', $query['scope']);
        // Connecting or reconnecting reuses the Instagram account already signed in. Only adding another account asks Instagram to sign in again.
        $this->assertArrayNotHasKey('force_reauth', $query);
        $another = $this->postJson($base.'/connect/instagram', ['client' => 'web', 'another_account' => true])->assertOk()->json('data.url');
        parse_str((string) parse_url($another, PHP_URL_QUERY), $anotherQuery);
        $this->assertSame('true', $anotherQuery['force_reauth']);

        $this->get('/api/v1/instagram/callback?state='.$query['state'].'&code=abc123%23_')->assertOk()->assertSee('Connected');
        $connection = SocialConnection::where('business_id', $business->id)->firstOrFail();
        $this->assertSame('dhanode.shop', $connection->username);
        $this->assertSame('2600000000000001', $connection->alt_user_id);
        $this->assertSame('long-lived-secret-ig', $connection->access_token);
        $this->assertNotSame('long-lived-secret-ig', DB::table('social_connections')->value('access_token'), 'token must be encrypted at rest');
        $this->assertNotNull($connection->webhook_subscribed_at);
        $this->assertSame('messages,comments', $this->calls('POST', 'graph.instagram.com/v27.0/17841400000000001/subscribed_apps')[0]['data']['subscribed_fields']);
        $this->assertSame('abc123', $this->calls('POST', 'api.instagram.com/oauth/access_token')[0]['data']['code']);

        // Replay of the same callback finds no state.
        $this->get('/api/v1/instagram/callback?state='.$query['state'].'&code=abc123')->assertStatus(410);
        // Tokens never reach the screens.
        $json = $this->getJson($base)->assertOk()->getContent();
        $this->assertStringNotContainsString('long-lived-secret-ig', $json);
        $this->assertStringNotContainsString('secret', strtolower((string) json_encode($this->getJson($base.'/accounts')->json('data'))));
    }

    public function test_instagram_account_check_can_restore_a_stale_webhook_subscription(): void
    {
        [, $business, $base] = $this->tenant();
        $connection = $this->account($business, 'instagram', ['webhook_subscribed_at' => now()->subDay()]);
        $check = $base.'/accounts/'.$connection->public_id.'/check';
        $subscribe = 'POST graph.instagram.com/v27.0/'.$connection->provider_user_id.'/subscribed_apps';
        $this->routes = [
            'GET graph.instagram.com/v27.0/me' => ['username' => $connection->username],
            $subscribe => ['success' => false],
        ];

        $this->postJson($check)->assertOk()->assertJsonPath('data.result.active', true)
            ->assertJsonPath('data.account.webhooks', 'error')
            ->assertJsonPath('data.account.webhook_error', 'Instagram did not confirm the webhook subscription. Check the account again to retry.');

        $this->routes[$subscribe] = ['success' => true];
        $this->postJson($check)->assertOk()->assertJsonPath('data.account.webhooks', 'subscribed')
            ->assertJsonPath('data.account.webhook_error', null);
        $this->assertTrue($connection->fresh()->webhook_subscribed_at->gt($connection->webhook_subscribed_at));
    }

    public function test_invalid_cancelled_and_unconfigured_connections(): void
    {
        [$user, $business, $base] = $this->tenant();
        $this->get('/api/v1/threads/callback?state=short&code=x')->assertStatus(400);
        $this->get('/api/v1/threads/callback?state='.str_repeat('a', 64).'&code=x')->assertStatus(410);
        $url = $this->postJson($base.'/connect/threads')->assertOk()->json('data.url');
        $this->assertStringStartsWith('https://threads.net/oauth/authorize?', $url);
        parse_str((string) parse_url($url, PHP_URL_QUERY), $query);
        $this->get('/api/v1/threads/callback?state='.$query['state'].'&error=access_denied')->assertOk()->assertSee('cancelled');
        // An Instagram state cannot be used on the Threads callback.
        $ig = $this->postJson($base.'/connect/instagram')->json('data.url');
        parse_str((string) parse_url($ig, PHP_URL_QUERY), $igQuery);
        $this->get('/api/v1/threads/callback?state='.$igQuery['state'].'&code=x')->assertStatus(410);
        config(['threads.app_secret' => '']);
        $this->postJson($base.'/connect/threads')->assertStatus(422)->assertJsonPath('error.code', 'SOCIAL_NOT_CONFIGURED');
        $this->assertSame(0, SocialConnection::count());
    }

    public function test_plan_limit_roles_and_cross_business_isolation(): void
    {
        [$owner, $business, $base] = $this->tenant();
        $this->account($business);
        config(['instagram.defaults.accounts' => 1]);
        // Adding a second account is refused; reconnecting the owner's own account is not (see the next test).
        $this->postJson($base.'/connect/instagram', ['another_account' => true])->assertStatus(422);

        $viewer = $this->user('viewer');
        $this->join($viewer, $business->id, 'viewer');
        Sanctum::actingAs($viewer);
        $this->getJson($base)->assertOk();
        $this->postJson($base.'/posts', ['caption' => 'x', 'destinations' => []])->assertForbidden();
        $this->postJson($base.'/connect/threads')->assertForbidden();

        [$other, $otherBusiness, $otherBase] = $this->tenant();
        Sanctum::actingAs($owner);
        $post = $this->draft($base, []);
        Sanctum::actingAs($other);
        $this->getJson($otherBase.'/posts/'.$post['id'])->assertNotFound();
        $this->getJson($base.'/posts')->assertForbidden();
    }

    public function test_a_full_plan_lets_a_person_reconnect_their_own_account_but_not_add_another(): void
    {
        [, $business, $base] = $this->tenant();
        $instagram = $this->account($business, 'instagram', ['status' => 'reconnect_required', 'expires_at' => now()->subDay(),
            'last_error' => 'Instagram access expired. Reconnect the account.']);
        $this->account($business, 'threads', ['status' => 'reconnect_required', 'expires_at' => now()->subDay()]);
        config(['instagram.defaults.accounts' => 1, 'threads.defaults.accounts' => 1]);
        $signedInAs = '17841400000000099';
        $this->routes = [
            'POST api.instagram.com/oauth/access_token' => function () use (&$signedInAs) {
                return ['data' => [['access_token' => 'short-ig', 'user_id' => $signedInAs, 'permissions' => 'instagram_business_basic,instagram_business_content_publish']]];
            },
            'GET graph.instagram.com/access_token' => ['access_token' => 'long-lived-secret-ig', 'token_type' => 'bearer', 'expires_in' => 5183944],
            'GET graph.instagram.com/v27.0/me' => ['id' => '2600000000000001', 'username' => 'dhanode.shop', 'name' => 'Dhanode Shop'],
            'POST graph.instagram.com/v27.0/*/subscribed_apps' => ['success' => true],
        ];
        $state = function (string $provider) use ($base) {
            $url = $this->postJson($base.'/connect/'.$provider, ['client' => 'mobile'])->assertOk()->json('data.url');
            parse_str((string) parse_url($url, PHP_URL_QUERY), $query);

            return $query['state'];
        };

        // The person whose sign-in expired can start signing in again although the plan is full (Threads too)...
        $state('threads');
        // ...but signing in as a different Instagram account would be a second account: refused, nothing stored.
        $this->get('/api/v1/instagram/callback?state='.$state('instagram').'&code=other')->assertStatus(422)
            ->assertSee('Your plan allows 1 connected Instagram account(s)');
        $this->assertSame(1, SocialConnection::where('business_id', $business->id)->where('provider', 'instagram')->count());
        $this->assertSame('reconnect_required', $instagram->fresh()->status);

        // Signing in as the same account renews the existing connection.
        $signedInAs = '17841400000000001';
        $this->get('/api/v1/instagram/callback?state='.$state('instagram').'&code=again')->assertOk()->assertSee('Connected');
        $this->assertSame('connected', $instagram->fresh()->status);
        $this->assertSame('long-lived-secret-ig', $instagram->fresh()->access_token);
        $this->assertSame(1, SocialConnection::where('business_id', $business->id)->where('provider', 'instagram')->count());

        // "Add another account" is a new account, and so is a colleague's first one: both are still refused.
        $this->postJson($base.'/connect/instagram', ['client' => 'web', 'another_account' => true])->assertStatus(422)->assertJsonValidationErrors('plan', 'error.fields');
        $admin = $this->user('admin');
        $this->join($admin, $business->id, 'business_admin');
        Sanctum::actingAs($admin);
        $this->postJson($base.'/connect/threads')->assertStatus(422)->assertJsonValidationErrors('plan', 'error.fields');
    }

    // ---- publishing ---------------------------------------------------------------------------------------

    public function test_facebook_page_selection_and_scheduled_post_use_only_the_selected_page_token(): void
    {
        Queue::fake();
        [, $business, $base] = $this->tenant();
        $this->enableFacebookPublishing();
        $this->routes = [
            'GET graph.facebook.com/v23.0/oauth/access_token' => fn (HttpRequest $r) => [
                'access_token' => str_contains($r->url(), 'fb_exchange_token') ? 'long-user-token' : 'short-user-token',
            ],
            'GET graph.facebook.com/v23.0/me' => fn (HttpRequest $r) => $r->hasHeader('Authorization', 'Bearer page-token')
                ? ['id' => '12345', 'name' => 'Selected Page'] : ['id' => '9000'],
            'GET graph.facebook.com/v23.0/me/permissions' => ['data' => collect(config('facebook.scopes.basic'))
                ->map(fn ($permission) => ['permission' => $permission, 'status' => 'granted'])->all()],
            'GET graph.facebook.com/v23.0/me/accounts' => ['data' => [
                ['id' => '12345', 'name' => 'Selected Page', 'tasks' => ['PROFILE_PLUS_CREATE_CONTENT'], 'access_token' => 'page-token'],
                ['id' => '12346', 'name' => 'Read Only Page', 'tasks' => ['ANALYZE'], 'access_token' => 'other-page-token'],
            ]],
            'POST graph.facebook.com/v23.0/12345/feed' => function (HttpRequest $r) {
                $this->assertTrue($r->hasHeader('Authorization', 'Bearer page-token'));
                $this->assertSame('https://example.test/store', $r['link']);

                return ['id' => '12345_67890'];
            },
            'GET graph.facebook.com/v23.0/12345_67890' => ['permalink_url' => 'https://www.facebook.com/12345/posts/67890'],
        ];
        $url = $this->postJson($base.'/connect/facebook', ['client' => 'web'])->assertOk()->json('data.url');
        parse_str(parse_url($url, PHP_URL_QUERY), $query);
        $this->assertSame('pages_show_list,pages_read_engagement,pages_manage_posts', $query['scope']);
        $callback = $this->get('/api/v1/facebook/callback?'.http_build_query(['state' => $query['state'], 'code' => 'test-code']));
        $callback->assertOk()->assertSee('Selected Page')->assertDontSee('Read Only Page')->assertDontSee('page-token');
        $selection = $callback->viewData('selection');
        $this->post('/api/v1/facebook/pages/select', ['selection' => $selection, 'page_id' => '12345'])->assertRedirectContains('/admin/social');
        $this->post('/api/v1/facebook/pages/select', ['selection' => $selection, 'page_id' => '12345'])->assertGone();
        $page = SocialConnection::where('provider', 'facebook')->sole();
        $this->assertSame($business->id, $page->business_id);
        $this->assertSame('9000', $page->alt_user_id);
        $this->assertNotSame('page-token', $page->getRawOriginal('access_token'));
        $this->getJson($base)->assertOk()->assertJsonPath('data.providers.facebook.accounts.0.name', 'Selected Page')->assertDontSee('page-token');

        $post = $this->draft($base, [['connection_id' => $page->public_id, 'format' => 'text']], [
            'caption' => null, 'link_attachment' => 'https://example.test/store',
        ]);
        $this->postJson($base.'/posts/'.$post['id'].'/schedule', [
            'scheduled_at' => now('Asia/Kolkata')->addHour()->format('Y-m-d\TH:i'),
        ])->assertOk()->assertJsonPath('data.status', 'scheduled');
        $this->artisan('social:dispatch')->assertSuccessful();
        Queue::assertNothingPushed();
        $this->travel(61)->minutes();
        $this->artisan('social:dispatch')->assertSuccessful();
        $destination = $this->runPublisher($post['destinations'][0]['id']);
        $this->assertSame('published', $destination->status);
        $this->assertSame('https://www.facebook.com/12345/posts/67890', $destination->permalink);
    }

    public function test_facebook_multi_photo_publish_resumes_without_reposting_after_an_uncertain_response(): void
    {
        Queue::fake();
        [, $business, $base] = $this->tenant();
        $this->enableFacebookPublishing();
        $page = $this->account($business, 'facebook', ['provider_user_id' => '12345', 'scopes' => config('facebook.scopes.basic')]);
        $post = $this->draft($base, [['connection_id' => $page->public_id, 'format' => 'carousel']]);
        $this->upload($base, $post['id'], $this->imageUpload('first.jpg'));
        $this->upload($base, $post['id'], $this->imageUpload('second.png'));
        $this->routes = [
            'POST graph.facebook.com/v23.0/12345/photos' => fn (HttpRequest $r) => [
                'id' => (string) (100 + count($this->calls('POST', 'graph.facebook.com/v23.0/12345/photos'))),
            ],
            'POST graph.facebook.com/v23.0/12345/feed' => new ConnectionException('Timed out after sending'),
        ];
        $this->postJson($base.'/posts/'.$post['id'].'/publish')->assertOk();
        $destination = $this->runPublisher($post['destinations'][0]['id']);
        $this->assertSame('verification_required', $destination->status);
        $uploads = $this->calls('POST', 'graph.facebook.com/v23.0/12345/photos');
        $this->assertCount(2, $uploads);
        $this->assertSame('false', $uploads[0]['data']['published']);
        $this->assertStringContainsString('signature=', $uploads[0]['data']['url']);
        $publishes = $this->calls('POST', 'graph.facebook.com/v23.0/12345/feed');
        $this->assertCount(1, $publishes);
        $media = $publishes[0]['data']['attached_media[0]'] ?? $publishes[0]['data']['attached_media'][0];
        $this->assertJsonStringEqualsJsonString('{"media_fbid":"101"}', $media);
        $this->postJson($base.'/destinations/'.$destination->public_id.'/resolve', [
            'published' => true, 'permalink' => 'https://www.facebook.com/12345/posts/67890',
        ])->assertOk()->assertJsonPath('data.status', 'published');
    }

    public function test_facebook_video_waits_for_publishing_confirmation(): void
    {
        Queue::fake();
        [, $business, $base] = $this->tenant();
        $this->enableFacebookPublishing();
        $page = $this->account($business, 'facebook', ['provider_user_id' => '12345', 'scopes' => config('facebook.scopes.basic')]);
        $post = $this->draft($base, [['connection_id' => $page->public_id, 'format' => 'video']]);
        $video = pack('N', 24).'ftypisom'.pack('N', 0).'isommp42'.pack('N', 8).'mdat';
        $this->post($base.'/posts/'.$post['id'].'/media/uploads/'.str_repeat('b', 26), [
            'chunk' => UploadedFile::fake()->createWithContent('video-part', $video),
            'offset' => 0, 'size' => strlen($video), 'name' => 'clip.mp4',
        ], ['Accept' => 'application/json'])->assertCreated();
        $this->routes = [
            'POST graph-video.facebook.com/v23.0/12345/videos' => function (HttpRequest $r) {
                $this->assertStringContainsString('signature=', $r['file_url']);

                return ['id' => '98765'];
            },
            'GET graph.facebook.com/v23.0/98765' => fn () => [
                'status' => ['publishing_phase' => ['publish_status' => count($this->calls('GET', 'graph.facebook.com/v23.0/98765')) === 1 ? 'draft' : 'published']],
                'permalink_url' => '/12345/videos/98765/',
            ],
        ];
        $this->postJson($base.'/posts/'.$post['id'].'/publish')->assertOk();
        $d = $this->runPublisher($post['destinations'][0]['id'], 2);
        $this->assertSame('publishing', $d->status);
        $d = $this->runPublisher($post['destinations'][0]['id']);
        $this->assertSame('published', $d->status);
        $this->assertSame('https://www.facebook.com/12345/videos/98765/', $d->permalink);
        $this->assertCount(1, $this->calls('POST', 'graph-video.facebook.com/v23.0/12345/videos'));
    }

    private function enableFacebookPublishing(): void
    {
        config(['facebook.enabled' => true, 'facebook.app_id' => 'fb-app', 'facebook.app_secret' => 'fb-secret',
            'facebook.graph_version' => 'v23.0', 'facebook.redirect_uri' => 'https://dhanode.test/api/v1/facebook/callback']);
    }

    public function test_instagram_photo_is_published_once_with_real_post_id(): void
    {
        Queue::fake();
        [$user, $business, $base] = $this->tenant();
        $c = $this->account($business);
        $post = $this->draft($base, [['connection_id' => $c->public_id, 'format' => 'image']], ['alt_text' => 'Red kurta']);
        $this->upload($base, $post['id'], UploadedFile::fake()->image('wide.png', 2000, 500));
        $this->routes = [
            'POST graph.instagram.com/v27.0/me/media' => ['id' => 'container-1'],
            'GET graph.instagram.com/v27.0/container-1' => ['status_code' => 'FINISHED'],
            'POST graph.instagram.com/v27.0/me/media_publish' => ['id' => '18000000000000001'],
            'GET graph.instagram.com/v27.0/18000000000000001' => ['permalink' => 'https://www.instagram.com/p/ABC123/'],
        ];
        $published = $this->postJson($base.'/posts/'.$post['id'].'/publish')->assertOk()->json('data');
        $this->assertSame('queued', $published['status']);
        Queue::assertPushed(PublishSocialDestination::class, fn ($job) => $job->queue === 'social');

        $d = $this->runPublisher($published['destinations'][0]['id']);
        $this->assertSame('published', $d->status);
        $this->assertSame('18000000000000001', $d->provider_post_id);
        $this->assertSame('https://www.instagram.com/p/ABC123/', $d->permalink);
        $this->assertSame('published', SocialPost::first()->status);
        $container = $this->calls('POST', 'graph.instagram.com/v27.0/me/media')[0]['data'];
        $this->assertStringContainsString('/api/v1/social/media/', $container['image_url']);
        $this->assertStringContainsString('signature=', $container['image_url']);
        $this->assertSame('Red kurta', $container['alt_text']);
        $this->assertCount(1, $this->calls('POST', 'graph.instagram.com/v27.0/me/media_publish'));
        // The signed link serves the file to Meta; a tampered link is refused.
        $imageUrl = str_replace('https://dhanode.test', '', $container['image_url']);
        $image = $this->get($imageUrl)->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        $this->assertSame([0 => 1440, 1 => 754, 'mime' => 'image/jpeg'], array_intersect_key(
            getimagesizefromstring($image->getContent()),
            [0 => true, 1 => true, 'mime' => true],
        ));
        $this->assertSame('image/png', $published['media'][0]['mime'], 'the original attachment stays available');
        $this->get(str_replace('&instagram_feed=1', '', $imageUrl))->assertForbidden();
        $this->get(preg_replace('/signature=[a-f0-9]+/', 'signature=bad', $container['image_url']))->assertForbidden();
        // Running again never publishes twice.
        app(SocialPublisher::class)->run($d->id);
        $this->assertCount(1, $this->calls('POST', 'graph.instagram.com/v27.0/me/media_publish'));
    }

    public function test_s3_instagram_photo_is_converted_before_meta_receives_its_download_url(): void
    {
        Queue::fake();
        $storage = Storage::disk('local');
        $adapter = new LocalFilesystemAdapter($storage->path('objects'));
        $client = new S3Client(['version' => 'latest', 'region' => 'eu-north-1', 'credentials' => ['key' => 'test', 'secret' => 'test']]);
        $disk = new MediaS3Adapter(new Filesystem($adapter), $adapter, [
            'bucket' => 'test-bucket', 'root' => 'private', 'working_directory' => $storage->path('working'),
        ], $client);
        Storage::set('local', $disk);

        [$user, $business, $base] = $this->tenant();
        $account = $this->account($business);
        $post = $this->draft($base, [['connection_id' => $account->public_id, 'format' => 'image']]);
        $this->upload($base, $post['id'], UploadedFile::fake()->image('wide.png', 2000, 500));
        $media = SocialPost::where('public_id', $post['id'])->firstOrFail()->media()->sole();
        $jpegPath = $media->path.'.instagram-feed.jpg';
        $this->routes = [
            'POST graph.instagram.com/v27.0/me/media' => function (HttpRequest $request) use ($disk, $jpegPath) {
                $image = getimagesizefromstring($disk->get($jpegPath));
                $this->assertSame([1440, 754, 'image/jpeg'], [$image[0], $image[1], $image['mime']]);
                $url = $request['image_url'];
                $this->assertSame('test-bucket.s3.eu-north-1.amazonaws.com', parse_url($url, PHP_URL_HOST));
                $this->assertSame('/private/'.$jpegPath, parse_url($url, PHP_URL_PATH));
                parse_str((string) parse_url($url, PHP_URL_QUERY), $query);
                $this->assertSame('image/jpeg', $query['response-content-type']);
                $this->assertArrayHasKey('X-Amz-Signature', $query);
                $this->assertStringNotContainsString($query['X-Amz-Signature'], MetaGraphClient::cleanDetail('Failed to fetch '.$url));

                return ['id' => 'container-s3'];
            },
            'GET graph.instagram.com/v27.0/container-s3' => ['status_code' => 'FINISHED'],
            'POST graph.instagram.com/v27.0/me/media_publish' => ['id' => '18000000000000004'],
            'GET graph.instagram.com/v27.0/18000000000000004' => ['permalink' => 'https://www.instagram.com/p/ABC124/'],
        ];
        $published = $this->postJson($base.'/posts/'.$post['id'].'/publish')->assertOk()->json('data');
        $destination = $this->runPublisher($published['destinations'][0]['id']);
        $this->assertSame('published', $destination->status);
        $this->assertSame('image/png', getimagesizefromstring($disk->get($media->path))['mime']);

        app(SocialMediaService::class)->delete($media);
        $this->assertFalse($disk->fileExists($jpegPath));
        $this->assertFalse($disk->fileExists($media->path));
    }

    public function test_media_rules_block_wrong_files_before_anything_is_sent(): void
    {
        Queue::fake();
        [$user, $business, $base] = $this->tenant();
        $c = $this->account($business);
        $post = $this->draft($base, [['connection_id' => $c->public_id, 'format' => 'story']]);
        $this->upload($base, $post['id'], UploadedFile::fake()->image('wide.png', 2000, 500));
        $errors = $this->postJson($base.'/posts/'.$post['id'].'/publish')->assertStatus(422)->json('error.fields.post');
        $text = implode(' ', (array) $errors);
        $this->assertStringContainsString('JPEG photos only', $text);
        $this->assertSame([], $this->calls);
        $reel = $this->draft($base, [['connection_id' => $c->public_id, 'format' => 'reel']]);
        $this->postJson($base.'/posts/'.$reel['id'].'/publish')->assertStatus(422);
        Queue::assertNothingPushed();
    }

    public function test_video_upload_joins_ordered_chunks_and_only_attaches_once(): void
    {
        [$user, $business, $base] = $this->tenant();
        $account = $this->account($business);
        $post = $this->draft($base, [['connection_id' => $account->public_id, 'format' => 'reel']]);
        $id = str_repeat('a', 26);
        $path = $base.'/posts/'.$post['id'].'/media/uploads/'.$id;
        $video = pack('N', 24).'ftypisom'.pack('N', 0).'isommp42'.pack('N', 8).'mdat';
        $send = fn (int $offset, string $bytes) => $this->post($path, [
            'chunk' => UploadedFile::fake()->createWithContent('video-part', $bytes),
            'offset' => $offset,
            'size' => strlen($video),
            'name' => 'reel.mp4',
        ], ['Accept' => 'application/json']);

        $first = substr($video, 0, 12);
        $last = substr($video, 12);
        $send(12, $last)->assertUnprocessable();
        $send(0, $first)->assertOk()->assertJsonPath('data.received', 12);
        $send(0, $first)->assertOk()->assertJsonPath('data.received', 12);
        $this->getJson($base.'/posts/'.$post['id'])->assertOk()->assertJsonCount(0, 'data.media');

        $completed = $send(12, $last)->assertCreated()->assertJsonPath('data.mime', 'video/mp4')->assertJsonPath('data.id', $id)->json('data');
        $send(12, $last)->assertCreated()->assertJsonPath('data.id', $id);
        $this->getJson($base.'/posts/'.$post['id'])->assertOk()->assertJsonCount(1, 'data.media');
        $download = $this->get($completed['url'])->assertOk()->assertHeader('Content-Type', 'video/mp4');
        $this->assertSame($video, $download->streamedContent());
        $this->assertSame([], Storage::disk('local')->allFiles('social-video-uploads'));
    }

    public function test_carousel_and_reel_wait_for_processing(): void
    {
        Queue::fake();
        [$user, $business, $base] = $this->tenant();
        $c = $this->account($business);
        $post = $this->draft($base, [['connection_id' => $c->public_id, 'format' => 'carousel']]);
        $this->upload($base, $post['id'], UploadedFile::fake()->image('a.jpg', 1080, 1080));
        $this->upload($base, $post['id'], UploadedFile::fake()->image('b.png', 200, 400));
        $n = 0;
        $statusCalls = 0;
        $this->routes = [
            'POST graph.instagram.com/v27.0/me/media' => function (HttpRequest $r) use (&$n) {
                $n++;

                return ['id' => ($r->data()['media_type'] ?? '') === 'CAROUSEL' ? 'parent-1' : 'child-'.$n];
            },
            'GET graph.instagram.com/v27.0/child-*' => ['status_code' => 'FINISHED'],
            'GET graph.instagram.com/v27.0/parent-1' => function () use (&$statusCalls) {
                return ['status_code' => ++$statusCalls === 1 ? 'IN_PROGRESS' : 'FINISHED'];
            },
            'POST graph.instagram.com/v27.0/me/media_publish' => ['id' => '18000000000000002'],
            'GET graph.instagram.com/v27.0/18000000000000002' => ['permalink' => 'https://www.instagram.com/p/CAR/'],
        ];
        $published = $this->postJson($base.'/posts/'.$post['id'].'/publish')->assertOk()->json('data');
        $destination = SocialPostDestination::where('public_id', $published['destinations'][0]['id'])->first();
        $this->assertSame(30, app(SocialPublisher::class)->run($destination->id), 'waits while Instagram processes');
        $this->assertSame('processing', $destination->fresh()->status);
        $d = $this->runPublisher($destination->public_id);
        $this->assertSame('published', $d->status);
        $parent = collect($this->calls('POST', 'graph.instagram.com/v27.0/me/media'))->firstWhere('data.media_type', 'CAROUSEL');
        $this->assertSame('child-1,child-2', $parent['data']['children']);
        $calls = $this->calls('POST', 'graph.instagram.com/v27.0/me/media');
        $this->assertCount(3, $calls, 'children are not created again while waiting');
        $image = $this->get(str_replace('https://dhanode.test', '', $calls[1]['data']['image_url']))->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        $size = getimagesizefromstring($image->getContent());
        $this->assertSame([320, 400], array_slice($size, 0, 2));
    }

    public function test_timeout_after_publish_call_never_posts_twice(): void
    {
        Queue::fake();
        [$user, $business, $base] = $this->tenant();
        $c = $this->account($business);
        $post = $this->draft($base, [['connection_id' => $c->public_id, 'format' => 'image']], ['caption' => 'Timeout test']);
        $this->upload($base, $post['id'], UploadedFile::fake()->image('a.jpg', 1080, 1080));
        $status = 'FINISHED';
        $this->routes = [
            'POST graph.instagram.com/v27.0/me/media' => ['id' => 'container-9'],
            'GET graph.instagram.com/v27.0/container-9' => function () use (&$status) {
                return ['status_code' => $status];
            },
            'POST graph.instagram.com/v27.0/me/media_publish' => function () use (&$status) {
                $status = 'PUBLISHED';

                return new ConnectionException('timed out');
            },
            'GET graph.instagram.com/v27.0/me/media' => ['data' => [['id' => '18000000000000009', 'caption' => 'Timeout test', 'permalink' => 'https://www.instagram.com/p/T/', 'timestamp' => now()->toIso8601String()]]],
        ];
        $published = $this->postJson($base.'/posts/'.$post['id'].'/publish')->assertOk()->json('data');
        $d = SocialPostDestination::where('public_id', $published['destinations'][0]['id'])->first();
        $this->assertSame(60, app(SocialPublisher::class)->run($d->id));
        $this->assertSame('publishing', $d->fresh()->status);
        $this->assertNotSame('published', SocialPost::first()->status, 'no success is shown before Instagram confirms');
        $d = $this->runPublisher($d->public_id);
        $this->assertSame('published', $d->status);
        $this->assertSame('18000000000000009', $d->provider_post_id);
        $this->assertCount(1, $this->calls('POST', 'graph.instagram.com/v27.0/me/media_publish'));
    }

    public function test_threads_multi_part_thread_and_partial_failure_retry(): void
    {
        Queue::fake();
        [$user, $business, $base] = $this->tenant();
        $ig = $this->account($business);
        $th = $this->account($business, 'threads');
        $post = $this->draft($base, [['connection_id' => $th->public_id, 'format' => 'text'], ['connection_id' => $ig->public_id, 'format' => 'image']],
            ['caption' => 'Part one', 'thread_parts' => ['Part two', 'Part three']]);
        $this->upload($base, $post['id'], UploadedFile::fake()->image('a.jpg', 1080, 1080));
        $this->postJson($base.'/posts', ['caption' => 'x', 'destinations' => [['connection_id' => $th->public_id, 'format' => 'reel']]])->assertStatus(422);
        // Threads text posts may not carry the photo uploaded for Instagram.
        $this->postJson($base.'/posts/'.$post['id'].'/publish')->assertStatus(422);
        $this->putJson($base.'/posts/'.$post['id'], ['destinations' => [['connection_id' => $th->public_id, 'format' => 'image'], ['connection_id' => $ig->public_id, 'format' => 'image']]])->assertOk();
        $n = 0;
        $this->routes = [
            'POST graph.threads.net/v1.0/9000000001/threads' => function (HttpRequest $r) use (&$n) {
                return ['id' => 'th-container-'.(++$n)];
            },
            'GET graph.threads.net/v1.0/th-container-*' => ['status' => 'FINISHED'],
            'POST graph.threads.net/v1.0/9000000001/threads_publish' => fn (HttpRequest $r) => ['id' => 'th-post-'.substr($r->data()['creation_id'], -1)],
            'GET graph.threads.net/v1.0/th-post-1' => ['permalink' => 'https://www.threads.net/@dhanode.threads/post/X'],
            'POST graph.instagram.com/v27.0/me/media' => 400,
        ];
        $published = $this->postJson($base.'/posts/'.$post['id'].'/publish')->assertOk()->json('data');
        $byProvider = collect($published['destinations'])->keyBy('provider');
        $threads = $this->runPublisher($byProvider['threads']['id'], 10);
        $instagram = $this->runPublisher($byProvider['instagram']['id']);
        $this->assertSame('published', $threads->status);
        $this->assertSame('th-post-1', $threads->provider_post_id);
        $replies = collect($this->calls('POST', 'graph.threads.net/v1.0/9000000001/threads'))->pluck('data');
        $this->assertSame(['IMAGE', 'TEXT', 'TEXT'], $replies->pluck('media_type')->all());
        $this->assertSame(['th-post-1', 'th-post-2'], $replies->pluck('reply_to_id')->filter()->values()->all());
        $this->assertSame('failed', $instagram->status);
        $this->assertStringContainsString('Refused by test', $instagram->last_error);
        $this->assertSame('partially_published', SocialPost::first()->status);

        // Retry only the failed Instagram destination; Threads is not sent again.
        $this->routes['POST graph.instagram.com/v27.0/me/media'] = ['id' => 'ig-c'];
        $this->routes['GET graph.instagram.com/v27.0/ig-c'] = ['status_code' => 'FINISHED'];
        $this->routes['POST graph.instagram.com/v27.0/me/media_publish'] = ['id' => '18000000000000003'];
        $this->routes['GET graph.instagram.com/v27.0/18000000000000003'] = ['permalink' => 'https://www.instagram.com/p/R/'];
        $this->postJson($base.'/posts/'.$post['id'].'/retry')->assertOk();
        $this->assertSame('published', $this->runPublisher($instagram->public_id)->status);
        $this->assertSame('published', SocialPost::first()->status);
        $this->assertCount(3, $this->calls('POST', 'graph.threads.net/v1.0/9000000001/threads_publish'));
    }

    public function test_scheduled_post_is_dispatched_when_due_and_disconnect_cancels_it(): void
    {
        Queue::fake();
        [$user, $business, $base] = $this->tenant();
        $c = $this->account($business, 'threads');
        $post = $this->draft($base, [['connection_id' => $c->public_id, 'format' => 'text']]);
        $this->postJson($base.'/posts/'.$post['id'].'/schedule', ['scheduled_at' => now('Asia/Kolkata')->subMinute()->format('Y-m-d\TH:i')])->assertStatus(422);
        $local = now('Asia/Kolkata')->addHour()->format('Y-m-d\TH:i');
        $scheduled = $this->postJson($base.'/posts/'.$post['id'].'/schedule', ['scheduled_at' => $local])->assertOk()->json('data');
        $this->assertSame('scheduled', $scheduled['status']);
        $this->assertSame($local, $scheduled['scheduled_local']);
        $this->artisan('social:dispatch')->assertSuccessful();
        Queue::assertNothingPushed();
        $this->travel(61)->minutes();
        $this->artisan('social:dispatch')->assertSuccessful();
        Queue::assertPushed(PublishSocialDestination::class, 1);
        // Content edited after approval is refused by the publisher.
        SocialPost::first()->update(['caption' => 'changed behind the approval']);
        $d = $this->runPublisher($scheduled['destinations'][0]['id']);
        $this->assertSame('failed', $d->status);
        $this->assertStringContainsString('changed after it was approved', $d->last_error);

        $second = $this->draft($base, [['connection_id' => $c->public_id, 'format' => 'text']]);
        $this->postJson($base.'/posts/'.$second['id'].'/schedule', ['scheduled_at' => now('Asia/Kolkata')->addDay()->format('Y-m-d\TH:i')])->assertOk();
        $this->postJson($base.'/accounts/'.$c->public_id.'/disconnect')->assertOk();
        $this->assertSame('cancelled', SocialPost::where('public_id', $second['id'])->first()->status);
        $this->assertSame('', $c->fresh()->access_token);
    }

    public function test_bulk_schedule_calendar_duplicate_back_to_draft_and_cancel(): void
    {
        Queue::fake();
        [$user, $business, $base] = $this->tenant();
        $threads = $this->account($business, 'threads');
        $ig = $this->account($business);
        $one = $this->draft($base, [['connection_id' => $threads->public_id, 'format' => 'text']], ['title' => 'One']);
        $two = $this->draft($base, [['connection_id' => $threads->public_id, 'format' => 'text']], ['title' => 'Two']);
        $noPhoto = $this->draft($base, [['connection_id' => $ig->public_id, 'format' => 'image']], ['title' => 'No photo']);
        $tomorrow = now('Asia/Kolkata')->addDay()->setTime(9, 0);

        // Each draft is scheduled or refused on its own; one bad draft does not stop the others.
        $result = $this->postJson($base.'/posts/bulk-schedule', ['timezone' => 'Asia/Kolkata', 'items' => [
            ['post_id' => $one['id'], 'scheduled_at' => $tomorrow->format('Y-m-d\TH:i')],
            ['post_id' => $two['id'], 'scheduled_at' => $tomorrow->copy()->addDay()->format('Y-m-d\TH:i')],
            ['post_id' => $noPhoto['id'], 'scheduled_at' => $tomorrow->format('Y-m-d\TH:i')],
            ['post_id' => '01NOTAPOSTOFTHISBUSINESS00', 'scheduled_at' => $tomorrow->format('Y-m-d\TH:i')],
        ]])->assertOk()->json('data');
        $this->assertSame([true, true, false, false], array_column($result, 'ok'));
        $this->assertStringContainsString('exactly one photo', $result[2]['error']);
        $this->assertSame('Post not found.', $result[3]['error']);
        $this->assertSame($tomorrow->format('Y-m-d\TH:i'), $result[0]['post']['scheduled_local']);

        // The calendar shows scheduled posts on their day and leaves drafts out.
        $calendar = $this->getJson($base.'/calendar?from='.$tomorrow->toDateString().'&to='.$tomorrow->copy()->addDays(3)->toDateString())->assertOk()->json('data');
        $this->assertSame(['One', 'Two'], array_column($calendar, 'title'));
        $this->getJson($base.'/calendar?from='.$tomorrow->toDateString().'&to='.$tomorrow->copy()->addDays(90)->toDateString())->assertStatus(422);

        // Back to draft, then cancel: nothing is sent and nothing was ever queued.
        $this->assertSame('draft', $this->postJson($base.'/posts/'.$one['id'].'/unschedule')->assertOk()->json('data.status'));
        $this->assertSame('cancelled', $this->postJson($base.'/posts/'.$two['id'].'/cancel')->assertOk()->json('data.status'));
        $this->artisan('social:dispatch')->assertSuccessful();
        Queue::assertNothingPushed();

        // Duplicate makes a new draft with the same content and accounts, never the published state.
        $copy = $this->postJson($base.'/posts/'.$two['id'].'/duplicate')->assertCreated()->json('data');
        $this->assertSame('draft', $copy['status']);
        $this->assertNotSame($two['id'], $copy['id']);
        $this->assertSame([$threads->public_id], array_column(array_column($copy['destinations'], 'account'), 'id'));
        $this->assertSame(['pending'], array_column($copy['destinations'], 'status'));
    }

    // ---- webhooks, inbox, automation ----------------------------------------------------------------------

    public function test_webhook_verification_and_signature(): void
    {
        $this->get('/api/v1/webhooks/instagram?hub.mode=subscribe&hub.verify_token=verify-me&hub.challenge=12345')->assertOk()->assertSeeText('12345');
        $this->get('/api/v1/webhooks/instagram?hub.mode=subscribe&hub.verify_token=wrong&hub.challenge=12345')->assertForbidden();
        $this->call('POST', '/api/v1/webhooks/instagram', [], [], [], ['HTTP_X_HUB_SIGNATURE_256' => 'sha256=bad', 'CONTENT_TYPE' => 'application/json'], '{"object":"instagram"}')->assertStatus(401);
        $this->postJson('/api/v1/webhooks/instagram', ['object' => 'instagram'])->assertStatus(401);
        $this->assertSame(0, SocialWebhookEvent::count());
    }

    public function test_dm_creates_conversation_and_lead_once_and_ai_replies_until_takeover(): void
    {
        [$user, $business, $base] = $this->tenant();
        $c = $this->account($business);
        $this->aiSettings($business);
        $this->putJson($base.'/settings/instagram', ['auto_reply' => true])->assertOk();
        $driver = $this->fakeAi();
        $this->routes = [
            'GET graph.instagram.com/v27.0/5550001' => ['name' => 'Asha Verma', 'username' => 'asha.v'],
            'POST graph.instagram.com/v27.0/me/messages' => fn () => ['recipient_id' => '5550001', 'message_id' => 'm_out_'.Str::random(6)],
        ];
        $body = $this->dmPayload($c, 'm_in_1', 'Is the red kurta available?');
        $this->deliver('instagram', $body, 'ig-secret');
        $this->deliver('instagram', $body, 'ig-secret');

        $conversation = SocialConversation::firstOrFail();
        $this->assertSame('instagram_dm', $conversation->channel);
        $this->getJson($base.'/conversations')->assertOk()->assertJsonPath('data.items.0.id', $conversation->public_id);
        $this->getJson($base.'/conversations/'.$conversation->public_id.'/messages')->assertOk()
            ->assertJsonPath('data.0.text', 'Is the red kurta available?');
        $this->assertSame(1, SocialMessage::where('direction', 'inbound')->count(), 'a webhook delivered twice is stored once');
        $this->assertSame(1, SocialMessage::where('sender_type', 'ai')->count(), 'and answered once');
        $sent = $this->calls('POST', 'graph.instagram.com/v27.0/me/messages')[0]['data'];
        $this->assertSame(['id' => '5550001'], $sent['recipient']);
        $this->assertStringContainsString('Instagram Direct', $driver->requests[0]->systemPrompt);
        $lead = DB::table('leads')->where('id', $conversation->lead_id)->first();
        $this->assertSame('instagram', $lead->external_source);
        $this->assertSame('asha.v', $lead->instagram_username);
        $this->assertSame('instagram_dm', DB::table('lead_sources')->where('id', $lead->source_id)->value('code'));
        $this->assertSame(1, DB::table('leads')->count());

        // Echo of the business's own message never starts a reply.
        $this->deliver('instagram', $this->dmPayload($c, 'm_echo_1', 'Sent from the Instagram app', '5550001', true), 'ig-secret');
        $this->assertSame('human', $conversation->fresh()->handling_mode, 'answering in the Instagram app pauses the AI');
        $this->deliver('instagram', $this->dmPayload($c, 'm_in_2', 'And the price?'), 'ig-secret');
        $this->assertSame(1, SocialMessage::where('sender_type', 'ai')->count());

        $this->postJson($base.'/conversations/'.$conversation->public_id.'/release')->assertOk()->assertJsonPath('data.handling_mode', 'ai');
        $this->deliver('instagram', $this->dmPayload($c, 'm_in_3', 'Do you deliver to Pune?'), 'ig-secret');
        $this->assertSame(2, SocialMessage::where('sender_type', 'ai')->count());
        $this->postJson($base.'/conversations/'.$conversation->public_id.'/takeover')->assertOk();
        $this->deliver('instagram', $this->dmPayload($c, 'm_in_4', 'Hello?'), 'ig-secret');
        $this->assertSame(2, SocialMessage::where('sender_type', 'ai')->count());

        // A person answers from Dhanode; outside the 24-hour window Instagram does not allow it.
        $this->postJson($base.'/conversations/'.$conversation->public_id.'/messages', ['text' => 'Yes, we deliver to Pune.'])->assertCreated();
        $this->travel(25)->hours();
        $this->postJson($base.'/conversations/'.$conversation->public_id.'/messages', ['text' => 'Following up'])->assertStatus(422);
        $this->assertSame(1, DB::table('leads')->count(), 'still one lead for one Instagram person');
    }

    public function test_price_comment_on_reel_sends_one_private_reply_and_creates_lead(): void
    {
        [$user, $business, $base] = $this->tenant();
        $c = $this->account($business);
        $this->postJson($base.'/rules', ['provider' => 'instagram', 'trigger' => 'comment_keyword', 'keywords' => ['PRICE'], 'action' => 'private_reply',
            'response_text' => 'Hi! The price is in your DMs.', 'comment_reply_text' => 'Sent you a DM 😊'])->assertOk();
        $this->routes = [
            'POST graph.instagram.com/v27.0/me/messages' => ['recipient_id' => '777', 'message_id' => 'm1'],
            'POST graph.instagram.com/v27.0/1790000000000*/replies' => ['id' => 'reply-1'],
        ];
        $comment = fn (string $id, string $text) => json_encode(['object' => 'instagram', 'entry' => [['id' => $c->provider_user_id, 'time' => time(), 'changes' => [[
            'field' => 'comments', 'value' => ['id' => $id, 'text' => $text, 'from' => ['id' => '777', 'username' => 'buyer.one'], 'media' => ['id' => '555', 'media_product_type' => 'REELS']],
        ]]]]]);
        $this->deliver('instagram', $comment('17900000000000001', 'price?'), 'ig-secret');
        $this->deliver('instagram', $comment('17900000000000001', 'price?'), 'ig-secret');
        $this->deliver('instagram', $comment('17900000000000002', 'PRICE please'), 'ig-secret');

        $private = $this->calls('POST', 'graph.instagram.com/v27.0/me/messages');
        $this->assertCount(1, $private, 'one private message per person per post');
        $this->assertSame(['comment_id' => '17900000000000001'], $private[0]['data']['recipient']);
        $this->assertCount(2, $this->calls('POST', 'graph.instagram.com/v27.0/1790000000000*/replies'));
        $this->assertSame(1, DB::table('leads')->count());
        $this->assertSame('instagram_reel', DB::table('lead_sources')->where('id', DB::table('leads')->value('source_id'))->value('code'));
        $this->assertSame(2, SocialComment::count());

        // Own comments never trigger automation.
        $this->deliver('instagram', json_encode(['object' => 'instagram', 'entry' => [['id' => $c->provider_user_id, 'changes' => [['field' => 'comments',
            'value' => ['id' => '17900000000000003', 'text' => 'PRICE', 'from' => ['id' => $c->provider_user_id, 'username' => 'dhanode.shop'], 'media' => ['id' => '555']]]]]]]), 'ig-secret');
        $this->assertCount(1, $this->calls('POST', 'graph.instagram.com/v27.0/me/messages'));
    }

    public function test_ai_comment_reply_drafts_with_the_configured_provider_without_business_ai_settings(): void
    {
        [, $business, $base] = $this->tenant();
        $account = $this->account($business);
        $comment = app(SocialInboxService::class)->receiveInstagramComment($account, [
            'id' => 'ig-comment-1', 'text' => 'Where can I find more details?',
            'from' => ['id' => '12345', 'username' => 'customer'],
        ]);
        config([
            'services.openai.api_key' => 'openai-test',
            'services.openai.base_url' => 'https://openai.test/v1',
            'services.gemini.api_key' => null,
            'services.ollama.base_url' => null,
        ]);
        $draft = 'Please send us a direct message and we will help you with the details.';
        $this->routes = ['POST openai.test/v1/responses' => ['output_text' => $draft]];
        $url = $base.'/comments/'.$comment->public_id.'/suggest';

        $this->postJson($url)->assertOk()->assertJsonPath('data.text', $draft);
        $this->assertCount(1, $this->calls('POST', 'openai.test/v1/responses'));
        $this->assertCount(0, $this->calls('POST', 'graph.instagram.com/*'));
        $this->assertNull($comment->fresh()->replied_at);
        $this->assertDatabaseMissing('business_ai_settings', ['business_id' => $business->id]);

        config(['services.openai.api_key' => null]);
        $this->postJson($url)->assertUnprocessable()->assertJsonValidationErrors('ai', 'error.fields');
        $this->assertCount(1, $this->calls('POST', 'openai.test/v1/responses'));
    }

    public function test_sales_member_can_answer_inbox_but_not_publish(): void
    {
        [$owner, $business, $base] = $this->tenant();
        $c = $this->account($business);
        $conversation = SocialConversation::create(['public_id' => (string) Str::ulid(), 'business_id' => $business->id, 'connection_id' => $c->id, 'provider' => 'instagram',
            'channel' => 'instagram_dm', 'participant_id' => '123', 'last_inbound_at' => now(), 'last_message_at' => now()]);
        $sales = $this->user('sales');
        $this->join($sales, $business->id, 'sales_employee');
        Sanctum::actingAs($sales);
        $this->routes = ['POST graph.instagram.com/v27.0/me/messages' => ['recipient_id' => '123', 'message_id' => 'm2']];
        $this->postJson($base.'/conversations/'.$conversation->public_id.'/messages', ['text' => 'Hello!'])->assertCreated();
        $this->postJson($base.'/posts', ['caption' => 'x', 'destinations' => []])->assertForbidden();
        $this->postJson($base.'/accounts/'.$c->public_id.'/disconnect')->assertForbidden();
    }

    public function test_threads_replies_sync_and_reply_publishing(): void
    {
        [$user, $business, $base] = $this->tenant();
        $c = $this->account($business, 'threads');
        $post = SocialPost::create(['public_id' => (string) Str::ulid(), 'business_id' => $business->id, 'caption' => 'Hello', 'status' => 'published']);
        SocialPostDestination::create(['public_id' => (string) Str::ulid(), 'business_id' => $business->id, 'post_id' => $post->id, 'connection_id' => $c->id,
            'provider' => 'threads', 'format' => 'text', 'status' => 'published', 'provider_post_id' => 'tp1', 'published_at' => now()]);
        $this->routes = [
            'GET graph.threads.net/v1.0/tp1/replies' => ['data' => [['id' => 'r1', 'text' => 'Interested! How to order?', 'username' => 'riya', 'timestamp' => now()->toIso8601String()],
                ['id' => 'r2', 'text' => 'thanks', 'username' => 'dhanode.threads', 'is_reply_owned_by_me' => true]]],
            'POST graph.threads.net/v1.0/9000000001/threads' => ['id' => 'rc1'],
            'POST graph.threads.net/v1.0/9000000001/threads_publish' => ['id' => 'rp1'],
        ];
        $this->postJson($base.'/threads/sync')->assertOk()->assertJsonPath('data.0.replies', 2);
        $this->postJson($base.'/threads/sync')->assertOk()->assertJsonPath('data.0.replies', 0);
        $reply = SocialComment::where('provider_comment_id', 'r1')->firstOrFail();
        $this->assertTrue(SocialComment::where('provider_comment_id', 'r2')->value('is_own'));
        $this->postJson($base.'/comments/'.$reply->public_id.'/reply', ['text' => 'DM us your size 🙂'])->assertOk()->assertJsonPath('data.status', 'replied');
        $this->assertSame('r1', $this->calls('POST', 'graph.threads.net/v1.0/9000000001/threads')[0]['data']['reply_to_id']);
        $this->postJson($base.'/comments/'.$reply->public_id.'/lead')->assertOk();
        $this->assertSame('threads_reply', DB::table('lead_sources')->where('id', DB::table('leads')->value('source_id'))->value('code'));
        $this->postJson($base.'/comments/'.$reply->public_id.'/private-reply', ['text' => 'x'])->assertStatus(422);
    }

    // ---- Meta Lead Ads ------------------------------------------------------------------------------------

    public function test_instagram_lead_ad_is_read_from_meta_and_saved_once(): void
    {
        [$user, $business, $base] = $this->tenant();
        config(['services.meta.app_secret' => 'meta-secret', 'services.meta.webhook_verify_token' => 'lead-verify', 'services.meta.graph_version' => 'v23.0']);
        $this->get('/api/v1/webhooks/meta/lead-ads?hub.mode=subscribe&hub.verify_token=lead-verify&hub.challenge=777')->assertOk()->assertSeeText('777');
        $this->get('/api/v1/webhooks/meta/lead-ads?hub.mode=subscribe&hub.verify_token=nope&hub.challenge=777')->assertForbidden();
        DB::table('social_accounts')->insert(['public_id' => (string) Str::ulid(), 'business_id' => $business->id, 'provider' => 'meta', 'provider_account_id' => '42',
            'account_name' => 'Owner', 'account_type' => 'facebook', 'connected_by' => $user->id, 'connected_at' => now(), 'access_token_encrypted' => Crypt::encryptString('meta-user-token'), 'status' => 'connected',
            'metadata' => json_encode(['pages' => [['id' => '1234567890', 'name' => 'Dhanode Page']]]), 'created_at' => now(), 'updated_at' => now()]);
        $this->routes = ['GET graph.facebook.com/v23.0/9988776655' => ['id' => '9988776655', 'platform' => 'ig', 'campaign_id' => '555', 'ad_id' => '66',
            'field_data' => [['name' => 'full_name', 'values' => ['Neha Kapoor']], ['name' => 'email', 'values' => ['Neha@Example.com']], ['name' => 'phone_number', 'values' => ['+91 98765 43210']],
                ['name' => 'which_product?', 'values' => ['Silk saree']]]]];
        $body = json_encode(['object' => 'page', 'entry' => [['id' => '1234567890', 'time' => time(), 'changes' => [['field' => 'leadgen',
            'value' => ['leadgen_id' => '9988776655', 'form_id' => '11223344', 'page_id' => '1234567890', 'created_time' => time()]]]]]]);
        $send = function () use (&$body) {
            return $this->call('POST', '/api/v1/webhooks/meta/lead-ads', [], [], [], ['HTTP_X_HUB_SIGNATURE_256' => 'sha256='.hash_hmac('sha256', $body, 'meta-secret'), 'CONTENT_TYPE' => 'application/json'], $body);
        };
        $send()->assertOk()->assertJsonPath('data.created', 1);
        $send()->assertOk()->assertJsonPath('data.duplicates', 1);
        $lead = DB::table('leads')->where('business_id', $business->id)->first();
        $this->assertSame('Neha', $lead->first_name);
        $this->assertSame('neha@example.com', $lead->email);
        $this->assertSame('instagram_lead_ads', DB::table('lead_sources')->where('id', $lead->source_id)->value('code'));
        $this->assertSame('555', json_decode($lead->metadata, true)['campaign_id']);
        $this->assertSame('meta-user-token', $this->calls[0]['data']['access_token'] ?? null);
        $this->assertSame(1, DB::table('ad_lead_forms')->where('business_id', $business->id)->count(), "the Page's form is linked to its only business");

        // Map the custom question, then a second form from the same person updates the same lead.
        $this->putJson($base.'/lead-forms', ['form_id' => '11223344', 'field_mapping' => ['which_product?' => 'requirement']])->assertOk();
        $this->routes = ['GET graph.facebook.com/v23.0/9988776656' => ['id' => '9988776656', 'platform' => 'fb', 'field_data' => [['name' => 'email', 'values' => ['neha@example.com']]]]];
        $body = str_replace('9988776655', '9988776656', $body);
        $send()->assertOk()->assertJsonPath('data.created', 1);
        $this->assertSame(1, DB::table('leads')->where('business_id', $business->id)->count());
        $this->assertSame(2, DB::table('lead_activities')->where('activity_type', 'meta_lead_form')->count());
        $this->getJson($base.'/lead-forms')->assertOk()->assertJsonPath('data.summary.instagram_leads', 1);
    }

    // ---- tokens, deletion, analytics ----------------------------------------------------------------------

    public function test_tokens_are_refreshed_and_failures_ask_for_reconnection(): void
    {
        [$user, $business, $base] = $this->tenant();
        $ok = $this->account($business, 'instagram', ['expires_at' => now()->addDays(5), 'token_refreshed_at' => now()->subDays(55)]);
        $bad = $this->account($business, 'threads', ['expires_at' => now()->addDays(3), 'token_refreshed_at' => now()->subDays(57)]);
        $this->routes = [
            'GET graph.instagram.com/refresh_access_token' => ['access_token' => 'refreshed-ig', 'expires_in' => 5184000],
            'GET graph.threads.net/refresh_access_token' => fn () => Http::response(['error' => ['message' => 'Session has expired', 'code' => 190]], 400),
        ];
        $this->artisan('social:maintain')->assertSuccessful();
        $this->assertSame('refreshed-ig', $ok->fresh()->access_token);
        $this->assertTrue($ok->fresh()->expires_at->gt(now()->addDays(50)));
        $this->assertSame('reconnect_required', $bad->fresh()->status);
        $this->assertSame('reconnect_required', collect($this->getJson($base.'/accounts')->json('data'))->firstWhere('provider', 'threads')['health']);
    }

    public function test_data_deletion_callback_needs_a_valid_signed_request(): void
    {
        [$user, $business] = $this->tenant();
        $c = $this->account($business);
        $payload = rtrim(strtr(base64_encode(json_encode(['user_id' => $c->provider_user_id, 'algorithm' => 'HMAC-SHA256'])), '+/', '-_'), '=');
        $sig = rtrim(strtr(base64_encode(hash_hmac('sha256', $payload, 'ig-secret', true)), '+/', '-_'), '=');
        $this->postJson('/api/v1/instagram/data-deletion', ['signed_request' => 'bad.'.$payload])->assertStatus(400);
        $result = $this->postJson('/api/v1/instagram/data-deletion', ['signed_request' => $sig.'.'.$payload])->assertOk()->json();
        $this->assertSame(0, SocialConnection::count());
        $this->getJson('/api/v1/social/deletion/'.$result['confirmation_code'])->assertJsonPath('status', 'completed');
    }

    public function test_analytics_never_show_missing_meta_metrics_as_zero(): void
    {
        [$user, $business, $base] = $this->tenant();
        $this->account($business);
        $data = $this->getJson($base.'/analytics?provider=instagram&range=30d')->assertOk()->json('data');
        $this->assertFalse($data['provider_metrics']['available']);
        $this->assertNull($data['provider_metrics']['totals']['reach']);
        $this->assertStringContainsString('instagram_business_manage_insights', $data['provider_metrics']['reason']);
        $this->assertSame(0, $data['local']['published']);
        $this->assertNull($data['local']['success_rate']);
        $csv = $this->get($base.'/analytics/export?provider=instagram&range=7d')->assertOk();
        $this->assertStringContainsString('Published at', $csv->getContent());
        Http::assertNothingSent();
    }

    public function test_chats_and_comments_can_be_given_to_team_members_with_inbox_access(): void
    {
        [$owner, $business, $base] = $this->tenant();
        $c = $this->account($business);
        $chat = SocialConversation::create(['public_id' => (string) Str::ulid(), 'business_id' => $business->id, 'connection_id' => $c->id, 'provider' => 'instagram',
            'channel' => 'instagram_dm', 'participant_id' => '321', 'participant_name' => 'Priya', 'last_inbound_at' => now(), 'last_message_at' => now()]);
        $other = SocialConversation::create(['public_id' => (string) Str::ulid(), 'business_id' => $business->id, 'connection_id' => $c->id, 'provider' => 'instagram',
            'channel' => 'instagram_dm', 'participant_id' => '654', 'last_inbound_at' => now(), 'last_message_at' => now()->subMinute()]);
        $comment = SocialComment::create(['public_id' => (string) Str::ulid(), 'business_id' => $business->id, 'connection_id' => $c->id, 'provider' => 'instagram',
            'provider_comment_id' => 'c-assign', 'author_username' => 'priya', 'text' => 'Price?', 'status' => 'new']);
        $sales = $this->user('sales');
        $this->join($sales, $business->id, 'sales_employee');
        $support = $this->user('support');
        $this->join($support, $business->id, 'support_employee');
        $outsider = $this->user('outsider');

        // Only people whose role can open the inbox are offered.
        $team = collect($this->getJson($base.'/team')->assertOk()->json('data'));
        $this->assertTrue($team->contains('id', $sales->public_id));
        $this->assertTrue($team->firstWhere('id', $owner->public_id)['is_me']);
        $this->assertFalse($team->contains('id', $support->public_id));
        $this->assertFalse($team->contains('id', $outsider->public_id));
        foreach ([$support, $outsider] as $nobody) {
            $this->putJson($base.'/conversations/'.$chat->public_id, ['assigned_to' => $nobody->public_id])->assertUnprocessable()
                ->assertJsonFragment(['Choose a team member whose role can use the social inbox.']);
        }

        // Giving a chat to someone else notifies them, with a link to that chat; taking it yourself does not.
        $this->putJson($base.'/conversations/'.$chat->public_id, ['assigned_to' => $owner->public_id])->assertOk();
        $this->assertSame(0, DB::table('notifications')->where('notifiable_id', (string) $owner->id)->where('type', 'social_assigned')->count());
        $this->putJson($base.'/conversations/'.$chat->public_id, ['assigned_to' => $sales->public_id])->assertOk()
            ->assertJsonPath('data.assigned_to.public_id', $sales->public_id)->assertJsonPath('data.assigned_to.name', $sales->name);
        $note = json_decode((string) DB::table('notifications')->where('notifiable_id', (string) $sales->id)->where('type', 'social_assigned')->value('data'), true);
        $this->assertStringContainsString('Priya', $note['message']);
        $this->assertSame('/admin/instagram?tab=messages&conversation='.$chat->public_id, $note['web_url']);

        $this->assertSame([$chat->public_id], array_column($this->getJson($base.'/conversations?assigned='.$sales->public_id)->json('data.items'), 'id'));
        $this->assertSame([$other->public_id], array_column($this->getJson($base.'/conversations?assigned=none')->json('data.items'), 'id'));
        $this->assertSame([], $this->getJson($base.'/conversations?assigned=me')->json('data.items'));

        // Comments work the same way.
        $this->putJson($base.'/comments/'.$comment->public_id, ['assigned_to' => $sales->public_id])->assertOk()->assertJsonPath('data.assigned_to.name', $sales->name);
        $this->assertSame(2, DB::table('notifications')->where('notifiable_id', (string) $sales->id)->where('type', 'social_assigned')->count());
        $this->assertCount(1, $this->getJson($base.'/comments?assigned='.$sales->public_id)->json('data.items'));
        $this->assertCount(0, $this->getJson($base.'/comments?assigned=none')->json('data.items'));
        $this->putJson($base.'/comments/'.$comment->public_id, ['assigned_to' => null])->assertOk()->assertJsonPath('data.assigned_to', null);

        // A sales member can pass a chat on; a support member cannot see the team list.
        Sanctum::actingAs($sales);
        $this->putJson($base.'/conversations/'.$chat->public_id, ['assigned_to' => $owner->public_id])->assertOk();
        $this->assertSame(1, DB::table('notifications')->where('notifiable_id', (string) $owner->id)->where('type', 'social_assigned')->count());
        Sanctum::actingAs($support);
        $this->getJson($base.'/team')->assertForbidden();
        Http::assertNothingSent();
    }

    public function test_follower_growth_uses_real_readings_and_instagram_follow_changes(): void
    {
        config(['instagram.insights_enabled' => true]);
        [$user, $business, $base] = $this->tenant();
        $c = $this->account($business, 'instagram', ['followers_count' => 1200, 'scopes' => ['instagram_business_basic', 'instagram_business_content_publish', 'instagram_business_manage_insights']]);
        // The count read at sign-in is kept as today's reading.
        $this->assertSame(1200, SocialAnalyticsSnapshot::where('connection_id', $c->id)->where('scope', 'followers')->first()->metrics['followers']);
        SocialAnalyticsService::noteFollowers($c, ['followers' => 1100], now()->subDays(10)->toDateString());
        SocialAnalyticsService::noteFollowers($c, ['followers' => 1150], now()->subDays(3)->toDateString());

        $this->routes = [
            'GET graph.instagram.com/v27.0/me' => ['id' => '17841400000000001', 'username' => 'dhanode.shop', 'followers_count' => 1210, 'media_count' => 5],
            'GET graph.instagram.com/v27.0/me/insights' => ['data' => [['name' => 'follows_and_unfollows', 'period' => 'day', 'total_value' => ['value' => 7,
                'breakdowns' => [['dimension_keys' => ['follow_type'], 'results' => [['dimension_values' => ['FOLLOWER'], 'value' => 5], ['dimension_values' => ['NON_FOLLOWER'], 'value' => 2]]]]]]]],
        ];
        $this->artisan('social:sync --followers')->assertExitCode(0);
        $reads = $this->calls('GET', 'graph.instagram.com/v27.0/me/insights');
        $this->assertCount(30, $reads, 'the first time, the last 30 days are read');
        foreach (['metric=follows_and_unfollows', 'period=day', 'metric_type=total_value', 'breakdown=follow_type'] as $part) {
            $this->assertStringContainsString($part, $reads[0]['url']);
        }
        $this->calls = [];
        $this->artisan('social:sync --followers')->assertExitCode(0);
        $this->assertCount(3, $this->calls('GET', 'graph.instagram.com/v27.0/me/insights'), 'afterwards only the last 3 days, which Meta may still correct');

        $g = $this->getJson($base.'/analytics?provider=instagram&range=7d')->assertOk()->json('data.followers_growth');
        $this->assertTrue($g['available']);
        $this->assertCount(7, $g['series']);
        $this->assertSame(1100, $g['series'][0]['followers'], 'a day without a reading keeps the last count Meta gave');
        $this->assertSame(1150, $g['series'][3]['followers']);
        $this->assertSame(1210, $g['total']['end']);
        $this->assertSame(110, $g['total']['change']);
        $this->assertEquals(10.0, $g['total']['change_percent']);
        $this->assertSame(30, $g['total']['follows']);
        $this->assertSame(12, $g['total']['unfollows']);
        $this->assertNull($g['series'][6]['follows'], 'today has no follow numbers yet and is not shown as 0');
        $this->assertTrue($g['follow_changes']['available']);

        $csv = $this->get($base.'/analytics/export?provider=instagram&range=7d&report=followers')->assertOk()->getContent();
        $this->assertStringContainsString('Date,Account,Followers,"New follows",Unfollows', $csv);
        $this->assertStringContainsString(now()->toDateString().',@dhanode.shop,1210,,', $csv);

        // An account with a single reading has no change, so the total change is unknown too (not 0).
        $this->account($business, 'instagram', ['provider_user_id' => '17841400000000002', 'username' => 'second.shop', 'followers_count' => 50]);
        $g = $this->getJson($base.'/analytics?provider=instagram&range=7d')->json('data.followers_growth');
        $this->assertNull(collect($g['accounts'])->firstWhere('username', 'second.shop')['change']);
        $this->assertSame(110, collect($g['accounts'])->firstWhere('username', 'dhanode.shop')['change']);
        $this->assertNull($g['total']['change']);

        // Threads gives the follower count only with its insights permission.
        $this->account($business, 'threads');
        $t = $this->getJson($base.'/analytics?provider=threads&range=7d')->json('data.followers_growth');
        $this->assertFalse($t['available']);
        $this->assertStringContainsString('threads_manage_insights', $t['reason']);
        $this->assertNull($t['total']['end']);
        $this->assertNull($t['follow_changes']);
    }

    public function test_follow_changes_need_insights_and_one_hundred_followers(): void
    {
        [$user, $business, $base] = $this->tenant();
        $this->account($business, 'instagram', ['followers_count' => 5000]);
        $this->routes = ['GET graph.instagram.com/v27.0/me' => ['id' => '17841400000000001', 'username' => 'dhanode.shop', 'followers_count' => 5000]];
        $this->artisan('social:sync --followers')->assertExitCode(0);
        $this->assertCount(0, $this->calls('GET', 'graph.instagram.com/v27.0/me/insights'), 'no insights permission, so nothing is asked');
        $g = $this->getJson($base.'/analytics?provider=instagram&range=7d')->json('data.followers_growth');
        $this->assertTrue($g['available']);
        $this->assertNull($g['total']['follows']);
        $this->assertStringContainsString('instagram_business_manage_insights', $g['follow_changes']['reason']);

        config(['instagram.insights_enabled' => true]);
        SocialConnection::where('business_id', $business->id)->update(['followers_count' => 40, 'scopes' => json_encode(['instagram_business_basic', 'instagram_business_manage_insights'])]);
        $this->routes = ['GET graph.instagram.com/v27.0/me' => ['id' => '17841400000000001', 'username' => 'dhanode.shop', 'followers_count' => 40]];
        $this->artisan('social:sync --followers')->assertExitCode(0);
        $this->assertCount(0, $this->calls('GET', 'graph.instagram.com/v27.0/me/insights'), 'under 100 followers Meta gives no follow numbers');
        $this->assertStringContainsString('100 or more followers', $this->getJson($base.'/analytics?provider=instagram&range=7d')->json('data.followers_growth.follow_changes.reason'));
    }

    public function test_threads_follower_count_is_read_from_insights_without_dates(): void
    {
        config(['threads.insights_enabled' => true]);
        [$user, $business, $base] = $this->tenant();
        $c = $this->account($business, 'threads', ['scopes' => ['threads_basic', 'threads_content_publish', 'threads_manage_insights']]);
        $this->routes = ['GET graph.threads.net/v1.0/9000000001/threads_insights' => ['data' => [['name' => 'followers_count', 'total_value' => ['value' => 420]]]]];
        $this->artisan('social:sync --followers')->assertExitCode(0);
        $read = $this->calls('GET', 'graph.threads.net/v1.0/9000000001/threads_insights');
        $this->assertCount(1, $read);
        $this->assertStringContainsString('metric=followers_count', $read[0]['url']);
        $this->assertStringNotContainsString('since=', $read[0]['url']);
        $this->assertSame(420, $c->fresh()->followers_count);
        $g = $this->getJson($base.'/analytics?provider=threads&range=7d')->json('data.followers_growth');
        $this->assertTrue($g['available']);
        $this->assertSame(420, $g['total']['end']);
        $this->assertNull($g['total']['change'], 'one reading is not a change');
        $this->assertNull($g['follow_changes']);
    }
}
