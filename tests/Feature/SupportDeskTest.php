<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\WebParityStagingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/** The platform team answers the tickets that businesses send. */
class SupportDeskTest extends TestCase
{
    use RefreshDatabase;

    private const DESK = '/super-admin/operations-support/';

    private User $admin;

    private User $customer;

    private object $business;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->seed([DatabaseSeeder::class, WebParityStagingSeeder::class]);
        $this->customer = User::where('email', 'parity.owner@example.test')->firstOrFail();
        $this->business = DB::table('businesses')->where('slug', 'web-parity-north')->first();
        $this->admin = User::factory()->create(['public_id' => (string) Str::ulid(), 'name' => 'Asha Support', 'platform_role' => 'super_admin', 'status' => 'active']);
    }

    public function test_team_answers_and_the_customer_is_told_and_can_write_back(): void
    {
        $ticket = $this->sendTicket();
        $this->assertNotNull($ticket->created_at);
        $this->asAdmin()->get('/admin/dashboard')->assertOk()->assertSee('Support Tickets')->assertViewHas('metrics', fn ($metrics) => $metrics['support']['open'] === 1);

        $this->write($ticket, 'We sent it again. <b>Please check</b>', 'reply')->assertSessionHas('success', 'Answer sent to the customer.');
        $saved = $this->fresh($ticket);
        $this->assertSame('waiting', $saved->status);
        $this->get(self::DESK.'support-ticket-queue')->assertSee('Waiting for customer')->assertViewHas('reportMetrics', ['Need an answer' => 0, 'Waiting for customer' => 1, 'Resolved or closed' => 0]);
        $this->get(self::DESK.'ticket-details-internal-notes/'.$ticket->id)->assertSee('We sent it again. <b>Please check</b>')->assertSee('Dhanode team');

        $alert = DB::table('notifications')->where('type', 'support_reply')->get();
        $this->assertCount(1, $alert);
        $this->assertSame((string) $this->customer->id, (string) $alert[0]->notifiable_id);
        $this->assertStringContainsString('Invoice is missing: We sent it again.', json_decode($alert[0]->data, true)['message']);

        $this->asCustomer()->get('/admin/integrations-system/notifications')->assertOk()->assertSee('Support answered your ticket')->assertSee('Open ticket');
        // Opening the alert marks it read and goes to the ticket.
        $this->get(route('admin.integrations-system.notifications.open', $alert[0]->id))->assertRedirect('/admin/integrations-system/ticket-conversation/'.$ticket->public_id);
        $this->assertNotNull(DB::table('notifications')->where('id', $alert[0]->id)->value('read_at'));
        $this->get('/admin/integrations-system/support-tickets')->assertSee('WAITING FOR YOUR REPLY');
        $this->get('/admin/integrations-system/ticket-conversation/'.$ticket->public_id)->assertOk()->assertSee('We sent it again.');
        $this->post('/admin/integrations-system/ticket-conversation/'.$ticket->public_id, ['message' => 'Still not here'])->assertSessionHas('success', 'Reply sent.');
        $this->assertSame('open', $this->fresh($ticket)->status);

        $log = DB::table('audit_logs')->where('event', 'platform.support_ticket.replied')->first();
        $this->assertSame([$this->admin->id, $ticket->public_id], [(int) $log->user_id, $log->auditable_id]);
        $this->assertStringNotContainsString('sent it again', $log->new_values);
    }

    public function test_internal_note_never_reaches_the_business(): void
    {
        $ticket = $this->sendTicket();
        $this->write($ticket, 'HIDDEN note', 'note')->assertSessionHas('success');
        $this->get(self::DESK.'ticket-details-internal-notes/'.$ticket->id)->assertSee('HIDDEN note')->assertSee('Internal note');
        $this->assertSame('open', $this->fresh($ticket)->status);
        $this->assertSame(0, DB::table('notifications')->where('type', 'support_reply')->count());
        $this->assertStringNotContainsString('HIDDEN', DB::table('audit_logs')->get()->toJson());

        // A file on an internal note stays inside too.
        $note = DB::table('support_ticket_messages')->where('message', 'HIDDEN note')->value('id');
        Storage::disk('local')->put('support/note.txt', 'x');
        $file = DB::table('support_ticket_attachments')->insertGetId(['ticket_message_id' => $note, 'file_path' => 'support/note.txt', 'original_name' => 'HIDDEN.txt', 'file_size' => 1]);

        $this->asCustomer()->get('/admin/integrations-system/ticket-conversation/'.$ticket->public_id)->assertOk()->assertDontSee('HIDDEN');
        $this->get('/admin/integrations-system/support-attachments/'.$file.'/download')->assertNotFound();
        $this->get('/admin/integrations-system/notifications')->assertDontSee('HIDDEN');

        Sanctum::actingAs($this->customer);
        $this->getJson('/api/v1/support-tickets/'.$ticket->public_id)->assertOk()->assertJsonCount(1, 'data.messages')->assertDontSee('HIDDEN');
        $this->getJson('/api/v1/support-tickets')->assertOk()->assertDontSee('HIDDEN');
        $this->get('/api/v1/support-tickets/'.$ticket->public_id.'/attachments/'.$file)->assertNotFound();
    }

    public function test_status_change_saves_dates_and_a_finished_ticket_takes_no_messages(): void
    {
        $ticket = $this->sendTicket();
        $this->setStatus($ticket, 'resolved');
        $this->assertNotNull($this->fresh($ticket)->resolved_at);
        $this->setStatus($ticket, 'closed');
        $saved = $this->fresh($ticket);
        $this->assertTrue($saved->status === 'closed' && $saved->closed_at !== null && $saved->resolved_at !== null);

        $this->write($ticket, 'Too late', 'reply')->assertSessionHasErrors('message');
        $this->get(self::DESK.'ticket-details-internal-notes/'.$ticket->id)->assertDontSee('Send to customer')->assertSee('Save as internal note');
        $this->write($ticket, 'For our records', 'note')->assertSessionHasNoErrors();
        $this->asCustomer()->get('/admin/integrations-system/ticket-conversation/'.$ticket->public_id)->assertSee('This ticket is closed.');
        Sanctum::actingAs($this->customer);
        $this->withHeader('Idempotency-Key', 'late')->postJson('/api/v1/support-tickets/'.$ticket->public_id.'/messages', ['message' => 'Too late'])->assertStatus(422);
        $this->assertDatabaseMissing('support_ticket_messages', ['message' => 'Too late']);

        $this->setStatus($ticket, 'open');
        $saved = $this->fresh($ticket);
        $this->assertTrue($saved->closed_at === null && $saved->resolved_at === null);
        $this->setStatus($ticket, 'open')->assertSessionHas('success', 'The ticket already has this status.');
        $this->setStatus($ticket, 'lost')->assertSessionHasErrors('status');
        $this->assertSame(3, DB::table('audit_logs')->where('event', 'platform.support_ticket.status_changed')->count());
    }

    public function test_message_from_the_app_brings_the_ticket_back(): void
    {
        $ticket = $this->sendTicket();
        DB::table('support_tickets')->where('id', $ticket->id)->update(['business_id' => null]);
        $this->write($ticket, 'Which invoice?', 'reply')->assertSessionHasNoErrors();
        Sanctum::actingAs($this->customer);
        $this->withHeader('Idempotency-Key', 'again')->postJson('/api/v1/support-tickets/'.$ticket->public_id.'/messages', ['message' => 'The one of May'])->assertCreated();
        $this->assertSame('open', $this->fresh($ticket)->status);
        // Sent without choosing a business: the person can still read the answer on the website.
        $this->asCustomer()->get('/admin/integrations-system/ticket-conversation/'.$ticket->public_id)->assertOk()->assertSee('Which invoice?');
        $this->get('/admin/integrations-system/notifications')->assertSee('Open ticket');
        $alert = DB::table('notifications')->where('type', 'support_reply')->where('data', 'like', '%'.$ticket->public_id.'%')->value('id');
        $this->get(route('admin.integrations-system.notifications.open', $alert))->assertRedirect('/admin/integrations-system/ticket-conversation/'.$ticket->public_id);
    }

    public function test_app_lists_only_the_persons_own_tickets_and_gets_times_with_a_zone(): void
    {
        $ticket = $this->sendTicket();
        $colleague = User::where('email', 'parity.employee@example.test')->firstOrFail();
        DB::table('support_tickets')->insert(['public_id' => (string) Str::ulid(), 'business_id' => $this->business->id, 'user_id' => $colleague->id, 'ticket_number' => 'TCK-OTHER', 'description' => 'Private', 'status' => 'open', 'created_at' => now(), 'updated_at' => now()]);
        $this->write($ticket, 'On its way', 'reply')->assertSessionHasNoErrors();
        Sanctum::actingAs($this->customer);
        $list = $this->withHeader('X-Business-Id', $this->business->public_id)->getJson('/api/v1/support-tickets')->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.public_id', $ticket->public_id)->assertJsonPath('data.0.status', 'waiting')->assertJsonPath('meta.pagination.last_page', 1);
        $details = $this->getJson('/api/v1/support-tickets/'.$ticket->public_id)->assertOk()->assertJsonPath('data.ticket.user_id', $this->customer->id)
            ->assertJsonPath('data.messages.1.sender_user_id', $this->admin->id)->assertJsonPath('data.messages.0.attachments.0.name', 'bill.pdf');
        $this->assertMatchesRegularExpression('/^\d{4}-\d\d-\d\dT[\d:]+\+00:00$/', $details->json('data.messages.0.created_at'));
        $this->assertSame($list->json('data.0.created_at'), $details->json('data.ticket.created_at'));
    }

    public function test_team_downloads_the_file_of_a_customer(): void
    {
        $this->sendTicket();
        $file = DB::table('support_ticket_attachments')->first();
        $address = self::DESK.'support-attachments/'.$file->id.'/download';
        $this->asAdmin()->get($address)->assertOk()->assertDownload('bill.pdf')->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertDatabaseHas('audit_logs', ['event' => 'platform.support_ticket.file_downloaded', 'user_id' => $this->admin->id]);
        $this->get(self::DESK.'support-attachments/999999/download')->assertNotFound();
        Storage::disk('local')->delete($file->file_path);
        $this->get($address)->assertNotFound();
    }

    public function test_only_the_platform_team_can_do_this(): void
    {
        $ticket = $this->sendTicket();
        $file = DB::table('support_ticket_attachments')->value('id');
        $this->asCustomer();
        $this->post(self::DESK.'support-tickets/'.$ticket->id.'/messages', ['message' => 'No', 'send_as' => 'reply'])->assertForbidden();
        $this->post(self::DESK.'support-tickets/'.$ticket->id.'/status', ['status' => 'closed'])->assertForbidden();
        $this->get(self::DESK.'support-attachments/'.$file.'/download')->assertForbidden();
        $this->assertSame('open', $this->fresh($ticket)->status);
        $this->assertDatabaseMissing('support_ticket_messages', ['message' => 'No']);

        $this->asAdmin()->post(self::DESK.'support-tickets/999999/messages', ['message' => 'No', 'send_as' => 'reply'])->assertNotFound();
        $this->write($ticket, '', 'reply')->assertSessionHasErrors('message');
        $this->write($ticket, 'No', 'other')->assertSessionHasErrors('send_as');
    }

    private function asAdmin(): self
    {
        return $this->actingAs($this->admin);
    }

    private function asCustomer(): self
    {
        return $this->actingAs($this->customer)->withSession(['active_business_id' => $this->business->id]);
    }

    private function sendTicket(): object
    {
        $this->asCustomer()->post('/admin/integrations-system/create-support-ticket', ['subject' => 'Invoice is missing', 'category' => 'billing', 'priority' => 'high',
            'description' => 'Where is my invoice?', 'attachments' => [UploadedFile::fake()->create('bill.pdf', 10, 'application/pdf')]])->assertSessionHasNoErrors();

        return DB::table('support_tickets')->latest('id')->first();
    }

    private function fresh(object $ticket): object
    {
        return DB::table('support_tickets')->where('id', $ticket->id)->first();
    }

    private function write(object $ticket, string $text, string $as)
    {
        return $this->asAdmin()->post(self::DESK.'support-tickets/'.$ticket->id.'/messages', ['message' => $text, 'send_as' => $as]);
    }

    private function setStatus(object $ticket, string $status)
    {
        return $this->asAdmin()->post(self::DESK.'support-tickets/'.$ticket->id.'/status', ['status' => $status]);
    }
}
