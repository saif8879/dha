<?php

namespace Tests\Feature;

use App\AI\AiProviderManager;
use App\AI\ChatModelResolver;
use App\Models\AiModel;
use App\Models\BusinessAiSetting;
use App\Models\User;
use App\Services\Voice\ObdAi;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * The platform picks the chat model for every business (AI_DEFAULT_CHAT_MODEL). Without it the old order holds:
 * the model stored for the business, then Gemini, then the oldest active model.
 */
class DefaultChatModelTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private int $businessId;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        config(['services.openai.api_key' => 'test-openai', 'services.gemini.api_key' => 'test-gemini', 'services.ollama.base_url' => null,
            'services.ai.default_chat_model' => null]);
        $this->owner = User::create(['public_id' => (string) Str::ulid(), 'name' => 'Model owner', 'email' => 'model-owner@example.test',
            'mobile_country_code' => '+91', 'timezone' => 'Asia/Kolkata', 'platform_role' => 'user', 'status' => 'active']);
        Sanctum::actingAs($this->owner);
        $category = DB::table('business_categories')->where('is_active', true)->first();
        $public = $this->postJson('/api/v1/businesses', ['name' => 'Model Test', 'category_public_id' => $category->public_id, 'language_code' => 'en'])
            ->assertCreated()->json('data.public_id');
        $this->businessId = (int) DB::table('businesses')->where('public_id', $public)->value('id');
    }

    private function id(string $code): int
    {
        return (int) AiModel::where('code', $code)->value('id');
    }

    public function test_gpt_6_luna_is_in_the_model_list_as_an_active_openai_chat_model(): void
    {
        $luna = AiModel::with('provider')->where('code', 'gpt-6-luna')->firstOrFail();
        $this->assertSame(['openai', 'chat', true], [$luna->provider->code, $luna->model_type, $luna->is_active]);
    }

    public function test_the_platform_default_wins_when_its_provider_has_a_key(): void
    {
        $resolver = app(ChatModelResolver::class);
        $this->assertSame('gemini-2.5-flash', $resolver->resolve()->code, 'Without a default, Gemini comes first.');

        config(['services.ai.default_chat_model' => 'gpt-6-luna']);
        $this->assertSame('gpt-6-luna', $resolver->resolve()->code);
        $this->assertSame('gpt-6-luna', $resolver->resolve($this->id('gemini-2.5-flash'))->code, 'The default beats the model stored for a business.');
        $this->assertSame('gpt-6-luna', ChatModelResolver::defaultCode());
    }

    public function test_an_unknown_or_unconfigured_default_falls_back_to_the_old_order(): void
    {
        $resolver = app(ChatModelResolver::class);
        config(['services.ai.default_chat_model' => 'model-that-does-not-exist']);
        $this->assertSame('gemini-2.5-flash', $resolver->resolve()->code);

        config(['services.ai.default_chat_model' => 'gpt-6-luna', 'services.openai.api_key' => '']);
        $this->assertSame('gemini-2.5-flash', $resolver->resolve()->code, 'OpenAI has no key, so Gemini is used.');

        config(['services.gemini.api_key' => '']);
        $this->assertSame('gpt-6-luna', $resolver->resolve()->code, 'No provider has a key: the default itself is returned so callers report its missing key.');
        config(['services.ai.default_chat_model' => null]);
        $this->assertSame('gemini-2.5-flash', $resolver->resolve()->code, 'No default and no key: Gemini is returned so callers report its missing key.');

        AiModel::where('code', 'gpt-6-luna')->update(['is_active' => false]);
        config(['services.openai.api_key' => 'test-openai', 'services.gemini.api_key' => 'test-gemini']);
        $this->assertSame('gemini-2.5-flash', $resolver->resolve()->code, 'A switched-off default is ignored.');
    }

    public function test_the_model_stored_for_a_business_is_honoured_without_a_default(): void
    {
        BusinessAiSetting::where('business_id', $this->businessId)->delete();
        BusinessAiSetting::create(['business_id' => $this->businessId, 'branch_id' => null, 'chat_model_id' => $this->id('gpt-4.1-mini'), 'embedding_model_id' => $this->id('text-embedding-3-small'), 'temperature' => 0.3, 'max_output_tokens' => 500, 'confidence_threshold' => 60]);

        $resolver = app(ChatModelResolver::class);
        $this->assertSame('gpt-4.1-mini', $resolver->forBusiness($this->businessId)->code);
        $this->assertSame('gemini-2.5-flash', $resolver->forBusiness($this->businessId + 1000)->code, 'A business without a stored model gets Gemini.');

        config(['services.ai.default_chat_model' => 'gpt-6-luna']);
        $this->assertSame('gpt-6-luna', $resolver->forBusiness($this->businessId)->code, 'The platform default overrides the stored model.');
    }

    public function test_vision_requests_only_return_models_that_can_see(): void
    {
        AiModel::where('model_type', 'chat')->update(['supports_vision' => false]);
        AiModel::where('code', 'gpt-6-luna')->update(['supports_vision' => true]);
        $this->assertSame('gpt-6-luna', app(ChatModelResolver::class)->resolve(null, true)->code);
    }

    public function test_ai_settings_shows_the_model_dhanode_chose(): void
    {
        config(['services.ai.default_chat_model' => 'gpt-6-luna']);
        $this->actingAs($this->owner)->withSession(['active_business_id' => $this->businessId])
            ->get('/admin/ai-training/ai-provider-settings')->assertOk()->assertSee('GPT-6 Luna')->assertDontSee('gpt-6-luna');
    }

    public function test_ai_calling_writes_scripts_with_the_platform_default(): void
    {
        config(['services.ai.default_chat_model' => 'gpt-6-luna']);
        $providers = $this->mock(AiProviderManager::class);
        $providers->shouldReceive('configured')->andReturn(true);
        $this->assertSame('gpt-6-luna', app(ObdAi::class)->model($this->businessId, null)->code);
    }
}
