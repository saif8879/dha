<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Dashboard\DashboardPeriod;
use App\Support\IndianNumber;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/** The owner's CRM dashboard: its numbers, date ranges, live inbox and quick lead form. */
class OwnerCrmDashboardTest extends TestCase
{
    use RefreshDatabase;

    private const METRICS = '/admin/dashboard/owner-dashboard/metrics';

    private User $owner;

    private int $business;

    private int $pune;

    private int $mumbai;

    private int $pipeline;

    private int $stage;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->travelTo(Carbon::parse('2026-12-14 12:00:00', 'Asia/Kolkata'));
        $this->owner = $this->user('Dashboard Owner');
        $this->business = $this->business($this->owner, 'Dashboard Business');
        $this->pune = $this->branch('Pune', 'PN1');
        $this->mumbai = $this->branch('Mumbai', 'MB1');
        $this->pipeline = DB::table('lead_pipelines')->insertGetId(['public_id' => (string) Str::ulid(), 'business_id' => $this->business, 'name' => 'Sales', 'is_default' => true, 'status' => 'active', 'created_at' => now(), 'updated_at' => now()]);
        $this->stage = DB::table('lead_pipeline_stages')->insertGetId(['pipeline_id' => $this->pipeline, 'name' => 'New', 'code' => 'new', 'sort_order' => 1, 'created_at' => now(), 'updated_at' => now()]);
    }

    public function test_the_page_shows_real_numbers_and_every_widget(): void
    {
        $this->lead(['ai_temperature' => 'hot']);

        $page = $this->web()->get('/admin/dashboard/owner-dashboard')->assertOk()->assertSee('CRM Dashboard');
        foreach (['Total customers', 'Pipeline leads', 'Hot leads', 'Won leads', 'AI replies today', 'Completed service revenue', 'Customer Overview', 'Lead Management', 'Conversion', 'Sales Analytics', 'Conversations', 'Inbox', 'Add Lead', 'Switch Context'] as $text) {
            $page->assertSee($text);
        }
        $this->assertSame(1, $page->viewData('metrics')['kpis']['hot']['value']);
        $page->assertDontSee('href="#"', false);
    }

    public function test_growth_compares_this_range_with_the_one_before(): void
    {
        $this->lead(['created_at' => now()->subDays(9), 'converted_at' => now()->subDays(8)]);
        $this->lead(['created_at' => now()->subDays(3), 'converted_at' => now()->subDays(2), 'assigned_to' => $this->owner->id]);
        $this->lead(['created_at' => now()->subDay(), 'converted_at' => now()]);
        $this->lead(['created_at' => now()->subDay()]);
        $this->customer(now()->subDays(20));
        $this->customer(now()->subDay());

        $metrics = $this->web()->getJson(self::METRICS)->assertOk()->json();

        $this->assertSame('last_7_days', $metrics['period']['key']);
        $this->assertSame(['value' => 2, 'previous' => 1], array_intersect_key($metrics['kpis']['won'], ['value' => 1, 'previous' => 1]));
        $this->assertEquals(100, $metrics['kpis']['won']['change']);
        $this->assertSame(2, $metrics['kpis']['customers']['value']);
        $this->assertEquals(100, $metrics['kpis']['customers']['change']);
        $this->assertSame(['total' => 3, 'assigned' => 1, 'unassigned' => 2], array_intersect_key($metrics['assignment'], ['total' => 1, 'assigned' => 1, 'unassigned' => 1]));
        $this->assertSame([2, 3], [$metrics['conversion']['won'], $metrics['conversion']['total']]);
        $this->assertEquals(66.7, $metrics['conversion']['rate']);
        $this->assertCount(7, $metrics['sales']['trend']);
        $this->assertSame(3, array_sum(array_column($metrics['sales']['trend'], 'leads')));
        $this->assertSame(2, array_sum(array_column($metrics['sales']['trend'], 'won')));
        $this->assertSame(2, last($metrics['customers']['trend'])['value']);
    }

    public function test_days_start_at_midnight_in_india(): void
    {
        // 00:30 on 14 Dec in India is still 13 Dec in UTC.
        $this->lead(['created_at' => Carbon::parse('2026-12-14 00:30:00', 'Asia/Kolkata')->timezone(date_default_timezone_get())]);
        $this->lead(['created_at' => Carbon::parse('2026-12-13 23:30:00', 'Asia/Kolkata')->timezone(date_default_timezone_get())]);

        $today = $this->web()->getJson(self::METRICS.'?period=custom&from=2026-12-14&to=2026-12-14')->assertOk()->json();

        $this->assertSame(1, $today['sales']['leads']['value']);
        $this->assertSame('14 Dec 2026', $today['period']['label']);
        $this->assertSame('vs previous day', $today['period']['comparison']);
    }

    public function test_wrong_date_ranges_are_refused_but_the_page_still_opens(): void
    {
        foreach (['period=forever' => 'period', 'period=custom' => 'from', 'period=custom&from=2026-12-10&to=2026-12-01' => 'to', 'period=custom&from=2026-12-10&to=2026-12-20' => 'to', 'period=custom&from=abc&to=2026-12-10' => 'from'] as $query => $field) {
            $this->web()->getJson(self::METRICS.'?'.$query)->assertUnprocessable()->assertJsonValidationErrors($field);
        }
        $page = $this->web()->get('/admin/dashboard/owner-dashboard?period=custom&from=abc')->assertOk();
        $this->assertSame('last_7_days', $page->viewData('metrics')['period']['key']);
        $chosen = $this->web()->get('/admin/dashboard/owner-dashboard?period=last_30_days')->assertOk();
        $this->assertSame('last_30_days', $chosen->viewData('metrics')['period']['key']);
    }

    public function test_long_ranges_use_fewer_chart_points(): void
    {
        $this->assertCount(30, DashboardPeriod::make('last_30_days')->buckets());
        $this->assertCount(14, DashboardPeriod::make('this_month')->buckets());
        $this->assertLessThanOrEqual(13, count(DashboardPeriod::make('custom', '2026-01-01', '2026-12-14')->buckets()));
        $this->assertSame(366, DashboardPeriod::make('custom', '2000-01-01', '2026-12-14')->days());
    }

    public function test_numbers_stay_inside_the_active_branch_and_business(): void
    {
        $this->lead(['branch_id' => $this->pune]);
        $this->lead(['branch_id' => $this->mumbai]);
        $mine = $this->business;
        $this->business = $this->business($this->user('Someone Else'), 'Other Business');
        $this->lead(['branch_id' => null]);
        $this->business = $mine;

        $this->assertSame(2, $this->web()->getJson(self::METRICS)->json('kpis.pipeline.value'));
        $this->assertSame(1, $this->web($this->pune)->getJson(self::METRICS)->json('kpis.pipeline.value'));
    }

    public function test_only_the_owner_gets_the_numbers(): void
    {
        $employee = $this->employee();

        $this->actingAs($employee)->withSession(['active_business_id' => $this->business, 'active_branch_id' => $this->pune])->getJson(self::METRICS)->assertForbidden();
        $this->app['auth']->forgetGuards();
        $this->getJson(self::METRICS)->assertUnauthorized();
    }

    public function test_ai_replies_first_reply_time_and_channels_come_from_real_messages(): void
    {
        $instagram = $this->conversation($this->lead(['external_source' => 'instagram']), 'Priya Nair');
        $this->message($instagram, 'inbound', now()->subMinutes(30));
        $this->message($instagram, 'outbound', now()->subMinutes(30)->addSeconds(20), ai: true);
        $direct = $this->conversation(null, 'Rahul Sharma');
        $this->message($direct, 'inbound', now()->subMinutes(10));
        $this->message($direct, 'outbound', now()->subMinutes(10)->addSeconds(40));

        $metrics = $this->web()->getJson(self::METRICS)->assertOk()->json();

        $this->assertSame(1, $metrics['kpis']['ai_replies']['value']);
        $this->assertEquals(30, $metrics['conversations']['first_reply_seconds']);
        $this->assertEquals(100, $metrics['conversations']['ai_success_rate']);
        $this->assertSame(2, $metrics['conversations']['total']);
        $this->assertSame(['whatsapp' => 1, 'instagram' => 1, 'meta' => 0], array_column($metrics['conversations']['channels'], 'total', 'key'));
    }

    public function test_instagram_direct_chats_join_the_inbox_as_their_own_channel(): void
    {
        $whatsapp = $this->conversation($this->lead(), 'Rahul Sharma');
        $this->message($whatsapp, 'inbound', now()->subMinutes(20));
        $connection = DB::table('social_connections')->insertGetId(['public_id' => (string) Str::ulid(), 'business_id' => $this->business, 'user_id' => $this->owner->id, 'provider' => 'instagram',
            'provider_user_id' => '1784', 'username' => 'shop', 'access_token' => '', 'status' => 'connected', 'created_at' => now(), 'updated_at' => now()]);
        $chat = DB::table('social_conversations')->insertGetId(['public_id' => $publicId = (string) Str::ulid(), 'business_id' => $this->business, 'connection_id' => $connection,
            'provider' => 'instagram', 'channel' => 'instagram_dm', 'participant_id' => '555', 'participant_username' => 'priya.n', 'participant_name' => 'Priya Nair', 'handling_mode' => 'ai',
            'ai_enabled' => true, 'status' => 'open', 'unread_count' => 2, 'last_message_at' => now()->subMinutes(5), 'last_inbound_at' => now()->subMinutes(5), 'created_at' => now(), 'updated_at' => now()]);
        DB::table('social_messages')->insert(['public_id' => (string) Str::ulid(), 'business_id' => $this->business, 'conversation_id' => $chat, 'provider_message_id' => 'm1', 'direction' => 'inbound', 'sender_type' => 'customer',
            'message_type' => 'text', 'text' => 'Is the blue kurta in stock?', 'status' => 'received', 'sent_at' => now()->subMinutes(5), 'created_at' => now()->subMinutes(5), 'updated_at' => now()]);

        $inbox = $this->web()->getJson('/admin/whatsapp/conversations')->assertOk()->json();
        $this->assertSame(['all' => 2, 'whatsapp' => 1, 'instagram' => 1, 'meta' => 0], array_column($inbox['filters'], 'total', 'key'));
        $this->assertSame([['Priya Nair', 'instagram', 'Is the blue kurta in stock?', 2], ['Rahul Sharma', 'whatsapp', 'Hello', 1]],
            array_map(fn ($c) => [$c['name'], $c['channel'], $c['topic'], $c['unread']], $inbox['conversations']));
        $this->assertSame(['Priya Nair'], array_column($this->web()->getJson('/admin/whatsapp/conversations?channel=instagram')->json('conversations'), 'name'));
        $this->web()->getJson($inbox['conversations'][0]['messages_url'].'?latest=1')->assertOk()->assertJsonPath('messages.0.text_body', 'Is the blue kurta in stock?')->assertJsonPath('unread_count', 0);
        $this->assertSame(2, $this->web()->getJson(self::METRICS)->json('conversations.total'));

        // Support staff have no social inbox permission: they see WhatsApp chats only.
        $support = $this->user('Support Employee');
        DB::table('business_user')->insert(['business_id' => $this->business, 'user_id' => $support->id, 'role_id' => DB::table('roles')->where('code', 'support_employee')->value('id'),
            'employment_status' => 'active', 'joined_at' => now(), 'is_primary' => true, 'created_at' => now(), 'updated_at' => now()]);
        $session = ['active_business_id' => $this->business];
        $this->assertSame(['whatsapp'], array_values(array_unique(array_column($this->actingAs($support)->withSession($session)->getJson('/admin/whatsapp/conversations')->assertOk()->json('conversations'), 'channel'))));
        $this->actingAs($support)->withSession($session)->getJson('/admin/social/conversations/'.$publicId.'/messages')->assertForbidden();
        // Sales staff answer Instagram chats too.
        $this->assertContains('instagram', array_column($this->actingAs($this->employee())->withSession($session + ['active_branch_id' => $this->pune])->getJson('/admin/whatsapp/conversations')->json('conversations'), 'channel'));
    }

    public function test_an_empty_business_has_no_invented_numbers(): void
    {
        $metrics = $this->web()->getJson(self::METRICS)->assertOk()->json();

        $this->assertSame(0, $metrics['kpis']['customers']['value']);
        $this->assertNull($metrics['conversations']['first_reply_seconds']);
        $this->assertNull($metrics['conversations']['ai_success_rate']);
        $this->web()->get('/admin/dashboard/owner-dashboard')->assertOk();
    }

    public function test_inbox_filters_by_channel_and_shows_what_each_chat_needs(): void
    {
        $waiting = $this->conversation($this->lead(['external_source' => 'instagram', 'requirement' => 'Appointment request']), 'Priya Nair');
        $this->message($waiting, 'inbound', now()->subMinutes(5));
        $promising = $this->conversation($this->lead(['external_source' => 'meta_ads', 'ai_temperature' => 'hot']), 'Amit Verma');
        $this->message($promising, 'outbound', now()->subMinutes(12));
        $answered = $this->conversation($this->lead(), 'Rahul Sharma');
        $this->message($answered, 'outbound', now()->subMinutes(20));
        $closed = $this->conversation(null, 'Closed Chat', ['status' => 'resolved']);
        $this->message($closed, 'inbound', now()->subMinutes(1));

        $inbox = $this->web()->getJson('/admin/whatsapp/conversations')->assertOk()->json();

        // WhatsApp and Instagram are channels: all three chats run on WhatsApp. "Meta ads" is where a customer came from.
        $this->assertSame(['all' => 3, 'whatsapp' => 3, 'instagram' => 0, 'meta' => 1], array_column($inbox['filters'], 'total', 'key'));
        $this->assertSame(['Priya Nair' => 'instagram', 'Amit Verma' => 'meta', 'Rahul Sharma' => 'whatsapp'], array_column($inbox['conversations'], 'origin', 'name'));
        $this->assertSame(['whatsapp'], array_values(array_unique(array_column($inbox['conversations'], 'channel'))));
        $this->assertSame(['Priya Nair' => 'follow_up', 'Amit Verma' => 'qualified', 'Rahul Sharma' => 'replied'], array_column($inbox['conversations'], 'status', 'name'));
        $this->assertSame(['PN', 'Appointment request', 1], [$inbox['conversations'][0]['initials'], $inbox['conversations'][0]['topic'], $inbox['conversations'][0]['unread']]);
        $this->assertSame(['Amit Verma'], array_column($this->web()->getJson('/admin/whatsapp/conversations?channel=meta')->json('conversations'), 'name'));
        $this->web()->getJson('/admin/whatsapp/conversations?channel=sms')->assertUnprocessable();
        $this->assertSame([], $this->web($this->mumbai)->getJson('/admin/whatsapp/conversations')->json('conversations'));
    }

    public function test_a_previewed_chat_stays_unread_until_someone_opens_it(): void
    {
        $chat = $this->conversation(null, 'Rahul Sharma');
        foreach (range(1, 70) as $number) {
            $this->message($chat, 'inbound', now()->subMinutes(80 - $number), text: "Message $number");
        }
        $url = '/admin/whatsapp/conversations/'.DB::table('whatsapp_conversations')->where('id', $chat)->value('public_id').'/messages';
        $unread = fn () => $this->web()->getJson('/admin/whatsapp/conversations')->json('conversations.0.unread');

        $preview = $this->web()->getJson($url.'?latest=1&preview=1')->assertOk()->json('messages');
        $this->assertCount(60, $preview);
        $this->assertSame('Message 70', last($preview)['text_body']);
        $this->assertSame(70, $unread());

        $this->web()->getJson($url.'?latest=1')->assertOk();
        $this->assertSame(0, $unread());
    }

    public function test_quick_lead_form_saves_and_reports_mistakes_as_json(): void
    {
        $form = ['first_name' => 'Asha', 'mobile_country_code' => '+91', 'mobile' => '9876543210', 'requirement' => 'Wants a demo', 'priority' => 'NORMAL'];

        $this->web()->postJson('/admin/leads/create-lead', ['mobile' => '12345'] + $form)->assertUnprocessable()->assertJsonValidationErrors('mobile');
        $this->assertDatabaseCount('leads', 0);

        $answer = $this->web()->postJson('/admin/leads/create-lead', $form)->assertCreated()->json();
        $lead = DB::table('leads')->where('business_id', $this->business)->where('mobile', '9876543210')->value('id');
        $this->assertNotNull($lead);
        $this->assertStringEndsWith('/lead-details/'.$lead, $answer['url']);
        $this->assertFalse($answer['duplicate']);

        // The full page still works the old way.
        $this->web()->post('/admin/leads/create-lead', ['mobile' => '9876543211'] + $form)->assertRedirect();
    }

    public function test_rupees_are_grouped_the_indian_way(): void
    {
        foreach ([0 => '0', 999 => '999', 1000 => '1,000', 100000 => '1,00,000', 1248000 => '12,48,000', 123456789 => '12,34,56,789', -52000 => '-52,000'] as $number => $text) {
            $this->assertSame($text, IndianNumber::format($number));
        }
    }

    private function web(?int $branch = null): static
    {
        return $this->actingAs($this->owner)->withSession(['active_business_id' => $this->business, 'active_branch_id' => $branch]);
    }

    private function user(string $name): User
    {
        return User::create(['public_id' => (string) Str::ulid(), 'name' => $name, 'email' => Str::lower((string) Str::ulid()).'@example.test', 'mobile_country_code' => '+91', 'timezone' => 'Asia/Kolkata', 'platform_role' => 'user', 'status' => 'active']);
    }

    private function business(User $owner, string $name): int
    {
        $business = DB::table('businesses')->insertGetId(['public_id' => (string) Str::ulid(), 'owner_user_id' => $owner->id, 'category_id' => DB::table('business_categories')->value('id'), 'name' => $name, 'slug' => Str::slug($name), 'default_language_id' => DB::table('languages')->value('id'), 'timezone' => 'Asia/Kolkata', 'currency_code' => 'INR', 'date_format' => 'd-m-Y', 'status' => 'active', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('business_user')->insert(['business_id' => $business, 'user_id' => $owner->id, 'role_id' => DB::table('roles')->where('code', 'business_owner')->value('id'), 'employment_status' => 'active', 'joined_at' => now(), 'is_primary' => true, 'created_at' => now(), 'updated_at' => now()]);

        return $business;
    }

    private function branch(string $name, string $code): int
    {
        return DB::table('branches')->insertGetId(['public_id' => (string) Str::ulid(), 'business_id' => $this->business, 'code' => $code, 'name' => $name, 'timezone' => 'Asia/Kolkata', 'status' => 'active', 'created_by' => $this->owner->id, 'created_at' => now(), 'updated_at' => now()]);
    }

    private function employee(): User
    {
        $user = $this->user('Dashboard Employee');
        $member = DB::table('business_user')->insertGetId(['business_id' => $this->business, 'user_id' => $user->id, 'role_id' => DB::table('roles')->where('code', 'sales_employee')->value('id'), 'employment_status' => 'active', 'joined_at' => now(), 'is_primary' => true, 'created_at' => now(), 'updated_at' => now()]);
        DB::table('branch_user')->insert(['branch_id' => $this->pune, 'user_id' => $user->id, 'business_user_id' => $member, 'is_primary' => true, 'assigned_at' => now(), 'created_at' => now(), 'updated_at' => now()]);

        return $user;
    }

    private function customer(Carbon $savedAt): void
    {
        DB::table('customers')->insert(['public_id' => (string) Str::ulid(), 'business_id' => $this->business, 'first_name' => 'Customer', 'mobile_country_code' => '+91', 'mobile' => (string) random_int(7000000000, 7999999999), 'lifecycle_status' => 'active', 'created_at' => $savedAt, 'updated_at' => $savedAt]);
    }

    private function lead(array $values = []): int
    {
        $source = DB::table('lead_sources')->where('code', 'manual')->value('id')
            ?? DB::table('lead_sources')->insertGetId(['code' => 'manual', 'name' => 'Manual', 'source_type' => 'manual', 'is_system' => true, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);

        return DB::table('leads')->insertGetId($values + ['public_id' => (string) Str::ulid(), 'business_id' => $this->business, 'branch_id' => $this->pune, 'pipeline_id' => $this->pipeline, 'stage_id' => $this->stage, 'status_id' => DB::table('lead_statuses')->where('code', 'new')->value('id'), 'source_id' => $source, 'first_name' => 'Lead', 'mobile_country_code' => '+91', 'mobile' => (string) random_int(8000000000, 8999999999), 'currency' => 'INR', 'priority' => 'NORMAL', 'ai_temperature' => 'warm', 'created_at' => now(), 'updated_at' => now()]);
    }

    private function conversation(?int $lead, string $name, array $values = []): int
    {
        $account = DB::table('whatsapp_accounts')->value('id') ?? DB::table('whatsapp_accounts')->insertGetId(['public_id' => (string) Str::ulid(), 'business_id' => $this->business, 'provider' => 'evolution', 'waba_id' => 'dash', 'phone_number_id' => 'dash', 'display_phone_number' => '919999999999', 'access_token_encrypted' => encrypt('test'), 'connection_status' => 'connected', 'connected_by' => $this->owner->id, 'connected_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
        $mobile = (string) random_int(919000000000, 919999999999);
        $contact = DB::table('whatsapp_contacts')->insertGetId(['business_id' => $this->business, 'whatsapp_account_id' => $account, 'lead_id' => $lead, 'wa_id' => $mobile, 'profile_name' => $name, 'mobile' => $mobile, 'is_blocked' => false, 'created_at' => now(), 'updated_at' => now()]);

        return DB::table('whatsapp_conversations')->insertGetId($values + ['public_id' => (string) Str::ulid(), 'business_id' => $this->business, 'branch_id' => $this->pune, 'whatsapp_account_id' => $account, 'whatsapp_contact_id' => $contact, 'lead_id' => $lead, 'status' => 'open', 'handling_mode' => 'ai', 'ai_enabled' => true, 'started_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
    }

    private function message(int $chat, string $direction, Carbon $sentAt, bool $ai = false, string $text = 'Hello'): void
    {
        $model = DB::table('ai_models')->first();
        $generation = $ai ? DB::table('ai_generations')->insertGetId(['public_id' => (string) Str::ulid(), 'business_id' => $this->business, 'conversation_id' => $chat, 'provider_id' => $model->provider_id, 'model_id' => $model->id, 'generation_type' => 'whatsapp_reply', 'status' => 'completed', 'created_at' => $sentAt, 'updated_at' => $sentAt]) : null;
        DB::table('whatsapp_messages')->insert(['public_id' => (string) Str::ulid(), 'business_id' => $this->business, 'conversation_id' => $chat, 'whatsapp_account_id' => DB::table('whatsapp_accounts')->value('id'), 'direction' => $direction, 'sender_type' => $direction === 'inbound' ? 'customer' : ($ai ? 'ai' : 'human'), 'message_type' => 'text', 'text_body' => $text, 'status' => $direction === 'inbound' ? 'received' : 'sent', 'ai_generation_id' => $generation, 'created_at' => $sentAt, 'updated_at' => $sentAt]);
        DB::table('whatsapp_conversations')->where('id', $chat)->update(['last_message_at' => $sentAt]);
    }
}
