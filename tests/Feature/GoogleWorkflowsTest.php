<?php

namespace Tests\Feature;

use App\Jobs\SendLeadFollowupAutoReply;
use App\Models\GoogleSyncSource;
use App\Models\LeadFollowup;
use App\Models\User;
use App\Models\WhatsappAccount;
use App\Models\WhatsappMessage;
use App\Services\Google\GoogleWelcome;
use App\Services\WhatsApp\ConversationService;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\LeadConfigurationSeeder;
use Database\Seeders\WebParityStagingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class GoogleWorkflowsTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private int $business;

    private array $rows = [];

    private array $headings = ['Name', 'Phone', 'Email', 'Allow WhatsApp'];

    private array $busy = [];

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        $this->seed([DatabaseSeeder::class, WebParityStagingSeeder::class]);
        $this->owner = User::where('email', 'parity.owner@example.test')->firstOrFail();
        $this->business = DB::table('businesses')->where('slug', 'web-parity-north')->value('id');
        foreach (['visitor', 'calendar', 'sheets', 'ads'] as $flow) {
            config(["google.$flow.client_id" => 'demo-client', "google.$flow.client_secret" => 'fake-secret']);
        }
        config(['services.website.leads_business_id' => null, 'mail.website_enquiry_address' => null]);
    }

    private function account(string $provider): string
    {
        $this->actingAs($this->owner)->withSession(['active_business_id' => $this->business]);
        $account = (string) Str::ulid();
        DB::table('integration_connections')->insert([
            'public_id' => $account, 'business_id' => $this->business, 'provider' => 'google_'.$provider,
            'connection_name' => 'owner@example.test', 'status' => 'connected', 'connected_by' => $this->owner->id,
            'credentials_encrypted' => Crypt::encryptString('{"refresh_token":"fake-refresh"}'),
        ]);

        return '/integrations/google/accounts/'.$account;
    }

    private function sheets(): string
    {
        $path = $this->account('sheets');
        Http::fake(function (Request $request) {
            if ($request->url() === 'https://oauth2.googleapis.com/token') {
                $this->assertSame('fake-refresh', $request['refresh_token']);

                return Http::response(['access_token' => 'test-token']);
            }
            $this->assertTrue($request->hasHeader('Authorization', 'Bearer test-token'));
            $this->assertSame('GET', $request->method());
            $url = rawurldecode($request->url());
            $this->assertStringStartsWith('https://sheets.googleapis.com/v4/spreadsheets/abc123456789', $url);
            if (str_contains($url, '?fields=')) {
                return Http::response(['sheets' => [['properties' => ['title' => "Client's tab", 'gridProperties' => ['rowCount' => 500]]]]]);
            }

            return Http::response(['values' => str_contains($url, "'Client''s tab'!A1:AZ1") ? [$this->headings] : $this->rows]);
        });
        $location = $this->post($path.'/inspect', ['sheet' => 'https://docs.google.com/spreadsheets/d/abc123456789/edit', 'tab' => "Client's tab"])
            ->assertRedirect()->assertSessionHas('google_inspect')->headers->get('Location');
        $this->get($location)->assertOk()->assertSee('Map columns')->assertSee('Phone')->assertDontSee('fake-refresh');

        return $path;
    }

    private function mapping(): array
    {
        return ['preview' => session('google_inspect.nonce'), 'country' => '+91', 'enabled' => '1', 'map' => ['name' => '0', 'phone' => '1', 'email' => '2', 'company' => '', 'notes' => '', 'consent' => '3']];
    }

    public function test_sheet_maps_contacts_links_customers_rejects_duplicates_and_stops_on_changed_headings(): void
    {
        $this->seed(LeadConfigurationSeeder::class);
        $this->rows = [['Riya Shah', '+91 9876543210', 'riya@example.test'], ['Duplicate', '9876543210'], ['Bad', 'abc'], ['Email only', '', 'solo@example.test']];
        $path = $this->sheets();
        $this->post($path.'/sources', ['preview' => 'stale'] + $this->mapping())->assertSessionHas('error');
        $this->assertDatabaseCount('google_sync_sources', 0);
        $this->post($path.'/sources', $this->mapping())->assertSessionHasNoErrors()->assertSessionHas('success');
        $source = GoogleSyncSource::sole();
        $this->assertSame(2, $source->report['created']);
        $this->assertSame(1, $source->report['duplicate']);
        $this->assertSame(1, $source->report['invalid']);
        $this->assertDatabaseHas('leads', ['first_name' => 'Riya', 'last_name' => 'Shah', 'mobile' => '9876543210', 'external_source' => 'google_sheets']);
        $this->assertDatabaseHas('customers', ['email' => 'riya@example.test', 'business_id' => $this->business]);
        $this->artisan('google:sync')->assertSuccessful();
        $this->assertSame(0, $source->refresh()->report['created']);
        $this->headings[1] = 'Bank details';
        $this->artisan('google:sync')->assertFailed();
        $this->assertStringContainsString('column changed', $source->refresh()->error);
        $this->post('/integrations/google/sources/'.$source->public_id, ['action' => 'pause'])->assertSessionHas('success');
        $this->assertFalse($source->refresh()->enabled);
        $this->delete($path)->assertSessionHas('success');
        $this->assertDatabaseCount('google_sync_sources', 0);
        $this->assertDatabaseHas('leads', ['email' => 'riya@example.test']);
    }

    public function test_no_backfill_messages_and_opt_out_is_rechecked_on_delivery(): void
    {
        $path = $this->sheets();
        $account = WhatsappAccount::create(['public_id' => (string) Str::ulid(), 'business_id' => $this->business, 'provider' => 'evolution',
            'waba_id' => 'instance', 'phone_number_id' => 'a', 'display_phone_number' => '919999999999', 'access_token_encrypted' => 'test',
            'connection_status' => 'connected', 'connected_by' => $this->owner->id]);
        $this->rows = [['Previous', '9876543211', '', 'yes']];
        $this->post($path.'/sources', $this->mapping() + ['whatsapp' => $account->public_id, 'allow_welcome' => '1', 'message' => 'Welcome'])
            ->assertSessionHas('success');
        $this->assertDatabaseMissing('lead_followups', ['auto_reply_message' => 'Welcome']);
        $this->rows[] = ['Current', '9876543212', '', 'yes'];
        $this->rows[] = ['No consent', '9876543213', '', 'no'];
        $this->artisan('google:sync')->assertSuccessful();
        $followup = LeadFollowup::where('auto_reply_message', 'Welcome')->sole();
        $lead = DB::table('leads')->find($followup->lead_id);
        $chat = app(GoogleWelcome::class)->conversation($followup, $lead);
        $this->assertSame('919876543212', $chat->whatsappContact->mobile);
        DB::table('customers')->where('id', $lead->customer_id)->update(['whatsapp_opt_out_at' => now()]);
        $this->travel(6)->minutes();
        $mock = $this->mock(ConversationService::class);
        $mock->shouldNotReceive('sendText');
        (new SendLeadFollowupAutoReply($followup->id))->handle($mock);
        $this->assertSame('cancelled', $followup->refresh()->auto_reply_status);
        $this->assertSame('cancelled', $followup->status);
        $this->assertNull(DB::table('leads')->where('id', $lead->id)->value('next_followup_at'));

        $this->rows[] = ['Agreed', '9876543214', '', 'true'];
        $this->artisan('google:sync')->assertSuccessful();
        $pending = LeadFollowup::where('auto_reply_status', 'scheduled')->sole();
        $this->travel(6)->minutes();
        $sender = \Mockery::mock(ConversationService::class);
        $sender->shouldReceive('sendText')->once()->withArgs(fn ($chat, $text) => $chat->whatsappContact->mobile === '919876543214' && $text === 'Welcome')
            ->andReturn((new WhatsappMessage)->forceFill(['id' => 100]));
        (new SendLeadFollowupAutoReply($pending->id))->handle($sender);
        (new SendLeadFollowupAutoReply($pending->id))->handle($sender);
        $this->assertSame('completed', $pending->refresh()->status);
        $this->assertSame('sent', $pending->auto_reply_status);
    }

    public function test_ads_reports_paginated_results_import_leads_and_require_confirmation_for_live_changes(): void
    {
        config(['google.ads_enabled' => true]);
        $path = $this->account('ads');
        Http::fake(function (Request $request) {
            if (str_contains($request->url(), 'oauth2.')) {
                return Http::response(['access_token' => 'token']);
            }
            $this->assertTrue($request->hasHeader('login-customer-id', '9876543210'));
            if (str_ends_with($request->url(), 'campaigns:mutate')) {
                $this->assertSame('PAUSED', $request['operations'][0]['update']['status']);
                $this->assertSame('status', $request['operations'][0]['updateMask']);

                return Http::response(['results' => [['resourceName' => 'customers/1234567890/campaigns/123']]]);
            }
            if (str_contains($request['query'], 'FROM customer')) {
                return Http::response(['results' => [['customer' => ['timeZone' => 'Asia/Kolkata']]]]);
            }
            $this->assertStringContainsString("AND '".now('Asia/Kolkata')->toDateString()."'", $request['query']);
            if (str_contains($request['query'], 'FROM campaign')) {
                if (isset($request['pageToken'])) {
                    return Http::response(['results' => []]);
                }

                return Http::response(['nextPageToken' => 'page2', 'results' => [[
                    'campaign' => ['id' => '123', 'name' => 'Monsoon', 'status' => 'ENABLED'], 'customer' => ['currencyCode' => 'INR'],
                    'metrics' => ['costMicros' => '75250000', 'conversions' => 2, 'clicks' => '10', 'impressions' => '90'],
                ]]]);
            }

            return Http::response(['results' => [['leadFormSubmissionData' => [
                'id' => '555', 'campaign' => 'customers/1234567890/campaigns/123',
                'leadFormSubmissionFields' => [['fieldType' => 'FULL_NAME', 'fieldValue' => 'Test Person'], ['fieldType' => 'EMAIL', 'fieldValue' => 'google.lead@example.test']],
            ]]]]);
        });
        $this->post($path.'/sources', ['customer' => '123-456-7890', 'manager' => '9876543210', 'country' => '+91'])->assertSessionHas('success');
        $source = GoogleSyncSource::sole();
        $this->assertSame(1, $source->report['campaigns'][123]['forms']);
        $this->assertSame(75.25, $source->report['campaigns'][123]['spend']);
        $this->assertDatabaseHas('leads', ['external_lead_id' => '1234567890:555', 'email' => 'google.lead@example.test']);
        $this->assertDatabaseHas('lead_pipelines', ['business_id' => $this->business, 'is_default' => true]);
        $this->get('/integrations/google')->assertOk()->assertSee('Monsoon')->assertSee('INR 75.25');
        $url = '/integrations/google/sources/'.$source->public_id.'/campaign';
        $change = ['campaign' => '123', 'status' => 'PAUSED'];
        $this->post($url, $change)->assertSessionHasErrors('confirm');
        Http::assertSentCount(5);
        $this->post($url, $change + ['confirm' => 1])->assertSessionHas('success');
        $this->assertSame('PAUSED', $source->refresh()->report['campaigns'][123]['status']);

        $source->update(['enabled' => true]);
        $saved = $source->refresh()->getAttributes();
        $sent = Http::recorded()->count();
        config(['google.ads_enabled' => false]);
        $this->get('/integrations/google')->assertOk()->assertSee('Google Ads is paused')->assertDontSee('Monsoon');
        $this->post($path.'/sources', ['customer' => '1234567890', 'country' => '+91'])->assertNotFound();
        $this->post('/integrations/google/sources/'.$source->public_id, ['action' => 'sync'])->assertNotFound();
        $this->post($url, ['campaign' => '123', 'status' => 'ENABLED', 'confirm' => 1])->assertNotFound();
        $this->artisan('google:sync')->assertSuccessful();
        Http::assertSentCount($sent);
        $this->assertSame($saved, $source->refresh()->getAttributes());
    }

    public function test_accounts_cannot_be_used_across_businesses_or_by_employees(): void
    {
        config(['google.ads_enabled' => true]);
        Http::fake();
        $path = $this->account('ads');
        $other = DB::table('businesses')->where('slug', 'web-parity-south')->value('id');
        $this->withSession(['active_business_id' => $other])->post($path.'/sources', ['customer' => '1234567890', 'country' => '+91'])->assertNotFound();
        $this->actingAs(User::where('email', 'parity.employee@example.test')->firstOrFail())->get('/integrations/google')->assertForbidden();
        Http::assertNothingSent();
    }

    private function setupCalendar(): void
    {
        $this->travelTo(now('Asia/Kolkata')->setDate(2026, 12, 16)->setTime(8, 0));
        $this->owner->forceFill(['platform_role' => 'super_admin'])->save();
        DB::table('google_calendar_connections')->insert(['user_id' => $this->owner->id, 'credentials_encrypted' => Crypt::encryptString('{"refresh_token":"admin-token"}')]);
        $this->actingAs($this->owner)->get('/admin/demo-bookings/google/settings')->assertOk()->assertSee('Publish availability');
        $this->post('/admin/demo-bookings/google/settings', [
            'action' => 'publish', 'confirm' => 1, 'days' => [3, 4, 5], 'timezone' => 'Asia/Kolkata', 'start' => '10:00', 'end' => '12:00', 'minutes' => 30,
        ])->assertSessionHasNoErrors()->assertSessionHas('success');
        Auth::logout();
        Http::fake(function (Request $request) {
            if (str_contains($request->url(), 'oauth2.')) {
                return Http::response(['access_token' => isset($request['refresh_token']) ? 'host-token' : 'visitor-token']);
            }
            if (str_contains($request->url(), 'userinfo')) {
                return Http::response(['email_verified' => true, 'sub' => 'guest', 'email' => 'visitor@example.test']);
            }
            $this->assertTrue($request->hasHeader('Authorization', 'Bearer host-token'));
            if ($request->method() === 'GET') {
                return Http::response(['items' => $this->busy]);
            }

            return Http::response(['id' => 'event', 'hangoutLink' => 'https://meet.google.com/abc-defg-hij']);
        });
        $link = $this->withSession(['website_demo_verified' => ['phone' => '+919876543210', 'until' => now()->addMinutes(5)->timestamp]])
            ->postJson('/website/demo/request', ['name' => 'Customer', 'industry' => 'Retail', 'cc' => '91', 'phone' => '9876543210'])->assertOk()->json('booking');
        $location = $this->get($link)->assertRedirect()->headers->get('Location');
        parse_str(parse_url($location, PHP_URL_QUERY), $query);
        $this->assertSame('openid email', $query['scope']);
        $this->get('/website/demo/google/callback?code=abc&state='.$query['state'])->assertRedirect('/website/demo/google/slots');
    }

    public function test_booked_time_is_added_to_the_matching_crm_lead(): void
    {
        $this->seed(LeadConfigurationSeeder::class);
        config(['services.website.leads_business_id' => DB::table('businesses')->where('id', $this->business)->value('public_id')]);
        $this->setupCalendar();
        $lead = DB::table('leads')->where('mobile', '9876543210')->sole();
        $this->post('/website/demo/google/slots', ['slot' => now('Asia/Kolkata')->setTime(10, 0)->timestamp, 'invite' => 1])
            ->assertSessionHas('success');
        $this->assertDatabaseHas('lead_activities', ['lead_id' => $lead->id, 'subject' => 'Google Meet demo booked']);
        $this->assertDatabaseCount('website_demo_requests', 0);
    }

    public function test_booking_hides_busy_slots_rechecks_availability_and_sends_one_verified_invitation(): void
    {
        $this->setupCalendar();
        $this->busy = [
            ['start' => ['dateTime' => '2026-12-16T10:00:00+05:30'], 'end' => ['dateTime' => '2026-12-16T10:30:00+05:30']],
            ['start' => ['date' => '2026-12-17'], 'end' => ['date' => '2026-12-18']],
        ];
        $first = now('Asia/Kolkata')->setTime(10, 0)->timestamp;
        $this->get('/website/demo/google/slots')->assertOk()->assertDontSee((string) $first)->assertSee((string) ($first + 1800))->assertDontSee('Thu, 17 Dec');
        $this->post('/website/demo/google/slots', ['slot' => $first, 'invite' => 1])->assertSessionHas('error');
        $this->post('/website/demo/google/slots', ['slot' => $first + 1800])->assertSessionHasErrors('invite');
        $request = ['slot' => $first + 1800, 'invite' => 1, 'email' => 'other@example.test'];
        $other = array_replace(session('demo_calendar'), ['id' => bin2hex(random_bytes(16)), 'email' => 'second@example.test']);
        $this->post('/website/demo/google/slots', $request)->assertSessionHas('success')->assertSessionMissing('demo_calendar');
        $this->get('/website/demo/google/result')->assertOk()->assertSee('Open Google Meet');
        $this->assertStringContainsString('10:30 AM', DB::table('website_demo_requests')->sole()->booked_for);
        $this->post('/website/demo/google/slots', $request)->assertSessionHas('error');
        $this->withSession(['demo_calendar' => $other])->post('/website/demo/google/slots', $request)->assertSessionHas('error');
        $inserts = Http::recorded(fn (Request $r) => str_contains($r->url(), 'sendUpdates=all'));
        $this->assertCount(1, $inserts);
        $this->assertSame([['email' => 'visitor@example.test']], $inserts->first()[0]['attendees']);
        $this->assertSame('hangoutsMeet', $inserts->first()[0]['conferenceData']['createRequest']['conferenceSolutionKey']['type']);
    }
}
