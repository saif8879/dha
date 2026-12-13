<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\BusinessTrainingAnswer;
use App\Models\BusinessTrainingSession;
use App\Models\TrainingQuestion;
use App\Models\User;
use App\Services\AI\TrainingService;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\WebParityStagingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** The training chat once showed "{" as the question and accepted "hii" as the answer. */
class TrainingQuestionTextTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private object $business;

    private BusinessTrainingSession $training;

    private string $reply = '{';

    /** @var array<int, int> */
    private array $limits = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([DatabaseSeeder::class, WebParityStagingSeeder::class]);
        $this->owner = User::where('email', 'parity.owner@example.test')->firstOrFail();
        $this->business = DB::table('businesses')->where('slug', 'web-parity-north')->first();
        $this->training = app(TrainingService::class)->start(Business::findOrFail($this->business->id), $this->owner);
        $this->training->update(['selected_model_id' => DB::table('ai_models')->where('model_type', 'chat')
            ->where('provider_id', DB::table('ai_providers')->where('code', 'gemini')->value('id'))->value('id')]);

        config(['services.gemini.api_key' => 'test-only']);
        Http::preventStrayRequests();
        Http::fake(['generativelanguage.googleapis.com/*' => function ($request) {
            $this->limits[] = $request['generationConfig']['maxOutputTokens'];

            return Http::response(['candidates' => [['content' => ['parts' => [['text' => $this->reply]]], 'finishReason' => 'MAX_TOKENS']]]);
        }]);
    }

    public function test_a_cut_off_reply_shows_the_ready_made_question(): void
    {
        foreach (['{', "```json\n{", '{"question": "What does your bus', 'Here is the JSON requested:', '{"question": "{"}'] as $reply) {
            TrainingQuestion::where('business_id', $this->business->id)->where('is_ai_generated', true)->delete();
            $this->reply = $reply;
            $this->assertStringStartsWith('What should customers know about your business', $this->next()['question'], $reply);
        }
        // Thinking uses the same limit, so a small one cuts the reply off.
        $this->assertGreaterThanOrEqual(2048, min($this->limits));
    }

    public function test_a_complete_reply_is_used_also_with_text_around_it(): void
    {
        $this->reply = "Here is the JSON:\n```json\n{\"question\": \"What do you sell?\", \"help_text\": \"List your products.\"}\n```";

        $question = $this->next();
        $this->assertSame(['What do you sell?', 'List your products.'], [$question['question'], $question['help_text']]);
    }

    public function test_a_greeting_is_not_saved_as_an_answer(): void
    {
        $id = $this->next()['id'];

        foreach (['hii', 'Hello sir', 'नमस्ते'] as $greeting) {
            $this->answer($id, $greeting)->assertUnprocessable()->assertJson(['accepted' => false]);
        }
        $this->assertSame(0, BusinessTrainingAnswer::where('training_session_id', $this->training->id)->count());
        $this->assertTrue(TrainingService::isSubstantiveAnswer('Hinjewadi branch sells flats'));
        $this->assertTrue(TrainingService::isSubstantiveAnswer('Hi-tech machine repair'));
    }

    public function test_a_broken_saved_question_is_repaired_and_asked_again(): void
    {
        $id = $this->next()['id'];
        TrainingQuestion::whereKey($id)->update(['question' => '{']);
        app(TrainingService::class)->saveAnswers($this->training, $this->owner, [['question_id' => $id, 'answer_text' => 'hii', 'ai_normalized_answer' => 'hii']]);
        $this->assertEquals(0, app(TrainingService::class)->completion($this->training->fresh()));

        $again = $this->next();
        $this->assertSame($id, $again['id']);
        $this->assertStringStartsWith('What should customers know about your business', $again['question']);

        $this->reply = '{"relevant": true, "normalized_answer": "We sell flats in Pune.", "feedback": "", "retry_question": "", "language_style": "english"}';
        $this->answer($id, 'We sell flats in Pune.')->assertOk();
        $this->assertSame('We sell flats in Pune.', BusinessTrainingAnswer::where('question_id', $id)->sole()->answer_text);
        $this->assertNotSame($id, $this->next()['id']);
    }

    public function test_the_chat_page_shows_why_an_answer_was_refused(): void
    {
        $this->web()->get('/admin/ai-training/training-session')->assertOk()->assertSee('j.feedback||j.message', false);
    }

    private function web(): static
    {
        return $this->actingAs($this->owner)->withSession(['active_business_id' => $this->business->id]);
    }

    private function next(): array
    {
        return $this->web()->postJson(route('admin.ai-training.next-question', $this->training->public_id))->assertOk()->json('question');
    }

    private function answer(int $question, string $text): \Illuminate\Testing\TestResponse
    {
        return $this->web()->postJson(route('admin.ai-training.answer', $this->training->public_id), ['question_id' => $question, 'answer' => $text]);
    }
}
