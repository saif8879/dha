<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\{DB, Storage};
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SupportTicketSubmissionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Sanctum::actingAs(User::factory()->create(['public_id' => (string) \Illuminate\Support\Str::ulid(), 'platform_role' => 'user', 'status' => 'active']));
    }

    public function test_other_ticket_stores_five_screenshots_and_video_privately_and_retries_once(): void
    {
        $files = [];
        for ($i = 0; $i < 5; $i++) {
            $files[] = $this->imageUpload("screen-{$i}.png");
        }
        $files[] = UploadedFile::fake()->create('recording.mp4', 100, 'video/mp4');
        $data = $this->fields() + ['attachments' => $files];
        $response = $this->withHeader('Idempotency-Key', 'ticket-one')->postJson('/api/v1/support-tickets', $data)
            ->assertCreated()->assertJsonPath('data.category', 'Other')->assertJsonCount(6, 'data.attachments');
        $id = $response->json('data.public_id');
        $this->assertDatabaseCount('support_tickets', 1);
        $this->assertDatabaseCount('support_ticket_messages', 1);
        foreach (DB::table('support_ticket_attachments')->get() as $attachment) {
            Storage::disk('local')->assertExists($attachment->file_path);
            $this->assertStringNotContainsString('/storage/', $response->json('data.attachments.0.url'));
        }
        $this->withHeader('Idempotency-Key', 'ticket-one')->postJson('/api/v1/support-tickets', $data)
            ->assertCreated()->assertJsonPath('data.public_id', $id);
        $this->assertDatabaseCount('support_ticket_attachments', 6);
        $this->getJson("/api/v1/support-tickets/{$id}")->assertOk()->assertJsonCount(6, 'data.messages.0.attachments');
        $url = $response->json('data.attachments.0.url');
        $this->get($url)->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        Sanctum::actingAs(User::factory()->create(['public_id' => (string) \Illuminate\Support\Str::ulid(), 'platform_role' => 'user', 'status' => 'active']));
        $this->getJson($url)->assertNotFound();
        $this->getJson("/api/v1/support-tickets/{$id}")->assertNotFound();
    }

    public function test_limits_and_invalid_files_do_not_create_partial_tickets(): void
    {
        $cases = [
            array_map(fn ($i) => $this->imageUpload("shot-{$i}.png"), range(1, 6)),
            [UploadedFile::fake()->create('one.mp4', 10, 'video/mp4'), UploadedFile::fake()->create('two.mp4', 10, 'video/mp4')],
            [$this->imageUpload('large.png')->size(10241)],
            [UploadedFile::fake()->create('large.mp4', 51201, 'video/mp4')],
            [UploadedFile::fake()->create('script.php', 1, 'text/plain')],
        ];
        foreach ($cases as $index => $files) {
            $this->withHeader('Idempotency-Key', 'invalid-'.$index)
                ->postJson('/api/v1/support-tickets', $this->fields() + ['attachments' => $files])
                ->assertUnprocessable();
        }
        $this->assertDatabaseCount('support_tickets', 0);
        $this->assertDatabaseCount('support_ticket_attachments', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_fields_are_required_and_idempotency_conflicts_are_rejected(): void
    {
        $this->withHeader('Idempotency-Key', 'validation')->postJson('/api/v1/support-tickets', [])
            ->assertUnprocessable();
        $this->withHeader('Idempotency-Key', 'valid')->postJson('/api/v1/support-tickets', $this->fields())->assertCreated();
        $this->withHeader('Idempotency-Key', 'valid')->postJson('/api/v1/support-tickets',
            array_merge($this->fields(), ['subject' => 'Changed']))->assertStatus(409);
        $this->assertDatabaseCount('support_tickets', 1);
    }

    public function test_internal_notes_and_attachments_are_hidden_from_ticket_owner(): void
    {
        $response = $this->withHeader('Idempotency-Key', 'notes')->postJson('/api/v1/support-tickets', $this->fields())->assertCreated();
        $ticket = DB::table('support_tickets')->first();
        DB::table('support_ticket_messages')->insert(['ticket_id' => $ticket->id, 'sender_user_id' => $ticket->user_id,
            'message' => 'Private staff note', 'is_internal' => '1', 'created_at' => now(), 'updated_at' => now()]);
        $this->getJson('/api/v1/support-tickets/'.$response->json('data.public_id'))
            ->assertOk()->assertJsonCount(1, 'data.messages')->assertDontSee('Private staff note');
    }

    public function test_ticket_reply_can_retry_after_validation_and_replays_one_saved_message(): void
    {
        $ticket = $this->withHeader('Idempotency-Key', 'new-ticket')
            ->postJson('/api/v1/support-tickets', $this->fields())
            ->assertCreated()->json('data.public_id');
        $url = '/api/v1/support-tickets/'.$ticket.'/messages';
        $this->withHeader('Idempotency-Key', str_repeat('x', 191))
            ->postJson($url, ['message' => 'An update'])
            ->assertUnprocessable()->assertJsonPath('error.code', 'IDEMPOTENCY_KEY_INVALID');

        $this->withHeader('Idempotency-Key', 'ticket-reply')->postJson($url, [])->assertUnprocessable();
        $payload = ['message' => 'An update'];
        $reply = $this->postJson($url, $payload)->assertCreated();
        $this->postJson($url, $payload)->assertCreated()->assertExactJson($reply->json());
        $this->postJson($url, ['message' => 'Another update'])->assertConflict();
        $this->assertDatabaseCount('support_ticket_messages', 2);
    }

    public function test_failed_attachment_write_rolls_back_ticket_and_cleans_private_files(): void
    {
        DB::listen(function ($query) {
            if (str_starts_with($query->sql, 'insert into "support_ticket_attachments"')) {
                throw new \RuntimeException('Simulated attachment database failure.');
            }
        });
        $this->withHeader('Idempotency-Key', 'rollback')->postJson('/api/v1/support-tickets',
            $this->fields() + ['attachments' => [$this->imageUpload('screen.png')]])
            ->assertStatus(500);
        $this->assertDatabaseCount('support_tickets', 0);
        $this->assertDatabaseCount('support_ticket_messages', 0);
        $this->assertDatabaseCount('support_ticket_attachments', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    private function fields(): array
    {
        return ['category' => 'Other', 'subject' => 'An issue on my phone', 'description' => 'Please check the attached evidence.', 'priority' => 'medium'];
    }
}
