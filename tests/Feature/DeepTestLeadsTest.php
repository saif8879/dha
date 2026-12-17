<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Crm\LeadCatalog;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\WebParityStagingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** Keeps the lead and dashboard findings of the "Dhanode deep test report" (17 December 2026) fixed. */
class DeepTestLeadsTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private object $business;

    private int $mobile = 9876500100;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([DatabaseSeeder::class, WebParityStagingSeeder::class]);
        Http::preventStrayRequests();
        $this->travelTo(Carbon::parse('2026-12-17 10:00:00', 'Asia/Kolkata'));
        $this->owner = User::where('email', 'parity.owner@example.test')->firstOrFail();
        $this->business = DB::table('businesses')->where('slug', 'web-parity-north')->first();
    }

    private function web(): static
    {
        return $this->actingAs($this->owner)->withSession(['active_business_id' => $this->business->id]);
    }

    private function api(): static
    {
        return $this->withToken($this->owner->createToken('leads')->plainTextToken)->withHeader('X-Business-Id', $this->business->public_id);
    }

    /** Adds a lead through the Add Lead form and returns its saved row. */
    private function addLead(array $values = []): object
    {
        $this->web()->post('/admin/leads/create-lead', $values + ['first_name' => 'Asha', 'last_name' => 'Patil', 'mobile_country_code' => '+91',
            'mobile' => (string) $this->mobile++, 'requirement' => 'Needs a quotation', 'priority' => 'NORMAL'])->assertSessionHasNoErrors();

        return DB::table('leads')->where('business_id', $this->business->id)->latest('id')->first();
    }

    private function stageId(string $code): int
    {
        return (int) DB::table('lead_statuses')->whereNull('business_id')->where('code', $code)->value('id');
    }

    private function editValues(object $lead, array $changes = []): array
    {
        return $changes + ['first_name' => $lead->first_name, 'last_name' => $lead->last_name, 'mobile_country_code' => $lead->mobile_country_code,
            'mobile' => $lead->mobile, 'requirement' => $lead->requirement, 'priority' => $lead->priority, 'status_id' => $lead->status_id, 'source_id' => $lead->source_id];
    }

    // DN-24
    public function test_lead_stages_follow_the_website_and_a_won_lead_is_counted_and_alerted(): void
    {
        $codes = DB::table('lead_statuses')->whereNull('business_id')->orderBy('sort_order')->pluck('code')->all();
        $this->assertSame(['new', 'contacted', 'qualified', 'appointment_booked', 'proposal_shared', 'follow_up'], array_slice($codes, 0, 6));
        $this->assertSame(array_keys(LeadCatalog::STATUSES), $codes);
        $this->assertTrue(array_search('won', $codes, true) < array_search('lost', $codes, true));
        $this->assertSame(['won', 1], [DB::table('lead_statuses')->where('code', 'won')->value('category'), (int) DB::table('lead_statuses')->where('code', 'won')->value('is_final')]);

        // The migration can run again on a database that already has the stages, without making copies.
        (require database_path('migrations/2026_12_17_203000_add_website_lead_stages_and_sources.php'))->up();
        $this->assertSame(1, DB::table('lead_statuses')->whereNull('business_id')->where('code', 'won')->count());
        $this->assertSame(1, DB::table('lead_sources')->whereNull('business_id')->where('code', 'indiamart')->count());

        $this->web()->get('/admin/leads/create-lead')->assertOk()->assertSee('Qualified')->assertSee('Appointment Booked');
        $lead = $this->addLead();
        $this->web()->post(route('admin.leads.status', $lead->id), ['status' => 'won', 'deal_value' => 25000])->assertSessionHasNoErrors();
        $lead = DB::table('leads')->find($lead->id);
        $this->assertSame($this->stageId('won'), (int) $lead->status_id);
        $this->assertNotNull($lead->converted_at);
        $this->assertSame(1, DB::table('notifications')->where('notifiable_id', (string) $this->owner->id)->where('type', 'lead_won')->count());
        $this->assertSame(1, $this->web()->getJson('/admin/dashboard/owner-dashboard/metrics')->assertOk()->json('kpis.won.value'));

        // A lead given a won stage in another way still gets its won time, so the dashboard counts it.
        $other = $this->addLead();
        DB::table('leads')->where('id', $other->id)->update(['status_id' => $this->stageId('completed')]);
        app(\App\Services\Crm\LeadNotificationService::class)->changed($other->id, $other);
        $this->assertNotNull(DB::table('leads')->where('id', $other->id)->value('converted_at'));
        $this->assertSame(2, $this->web()->getJson('/admin/dashboard/owner-dashboard/metrics')->json('kpis.won.value'));
    }

    // DN-25
    public function test_sales_board_has_a_column_for_every_stage_and_moves_leads(): void
    {
        $names = [];
        foreach (['hot' => 'Harish', 'warm' => 'Wasim', 'follow_up' => 'Farhan', 'lost' => 'Lata', 'qualified' => 'Kavya'] as $code => $name) {
            $lead = $this->addLead(['first_name' => $name]);
            DB::table('leads')->where('id', $lead->id)->update(['status_id' => $this->stageId($code)]);
            $names[$code] = $lead;
        }
        $page = $this->web()->get('/admin/leads/pipeline-kanban')->assertOk()->assertSee('Sales Board')->assertDontSee('Pipeline Board');
        $columns = $page->viewData('columns');
        $this->assertSame(array_keys(LeadCatalog::STATUSES), $columns->pluck('status.code')->all());
        foreach (['Harish', 'Wasim', 'Farhan', 'Lata', 'Kavya', 'Appointment Booked', 'Won'] as $text) {
            $page->assertSee($text);
        }
        $this->assertSame(1, $columns->firstWhere('status.code', 'hot')->total);
        $this->assertSame(0, $columns->firstWhere('status.code', 'appointment_booked')->total);

        // The Move form on a card (and a drop on another column) moves the lead like "Update stage".
        $this->web()->from('/admin/leads/pipeline-kanban')->post(route('admin.leads.progress', $names['hot']->id), ['status' => 'appointment_booked'])
            ->assertRedirect('/admin/leads/pipeline-kanban')->assertSessionHasNoErrors();
        $this->assertSame($this->stageId('appointment_booked'), (int) DB::table('leads')->where('id', $names['hot']->id)->value('status_id'));
        $this->assertSame('appointment_booked', DB::table('lead_pipeline_stages')->where('id', DB::table('leads')->where('id', $names['hot']->id)->value('stage_id'))->value('code'));
        $this->web()->get('/admin/leads/lead-list')->assertOk()->assertSee('Sales Board');
    }

    // DN-26
    public function test_add_lead_offers_the_main_lead_sources(): void
    {
        $page = $this->web()->get('/admin/leads/create-lead')->assertOk();
        foreach (LeadCatalog::SOURCES as $label) {
            $page->assertSee('>'.$label.'</option>', false);
        }
        $indiamart = DB::table('lead_sources')->whereNull('business_id')->where('code', 'indiamart')->value('id');
        $this->assertSame((int) $indiamart, LeadCatalog::sourceId('indiamart'));
        $this->assertNull(LeadCatalog::sourceId('unknown_place'));
        $lead = $this->addLead(['first_name' => 'Imran', 'source_id' => $indiamart]);
        $this->assertSame((int) $indiamart, (int) $lead->source_id);
        $this->web()->get('/admin/leads/lead-list?source=indiamart')->assertOk()->assertSee('Imran');
        $this->web()->get('/admin/leads/lead-list?source=justdial')->assertOk()->assertDontSee('Imran');
        $this->web()->get('/admin/leads/lead-details/'.$lead->id)->assertOk()->assertSee('IndiaMART');
        $this->api()->getJson('/api/v1/businesses/'.$this->business->public_id.'/leads?source=indiamart')->assertOk()->assertJsonPath('data.0.source', 'indiamart');
    }

    // DN-27
    public function test_priority_is_in_normal_case_and_branch_shows_only_when_branches_exist(): void
    {
        $page = $this->web()->get('/admin/leads/create-lead')->assertOk()->assertSee('<option value="NORMAL" selected>Normal</option>', false)
            ->assertDontSee('>NORMAL</option>', false)->assertSee('name="branch_id"', false);
        DB::table('branches')->where('business_id', $this->business->id)->update(['deleted_at' => now()]);
        $this->web()->get('/admin/leads/create-lead')->assertOk()->assertDontSee('name="branch_id"', false);
        $lead = $this->addLead();
        $this->web()->get('/admin/leads/lead-details/'.$lead->id)->assertOk()->assertSee('Normal')->assertDontSee('>NORMAL<', false);
    }

    // DN-28
    public function test_empty_lead_list_invites_the_first_lead_and_filters_say_no_match(): void
    {
        $this->web()->get('/admin/leads/lead-list')->assertOk()->assertSee('No leads yet - add your first lead')->assertSee('Add lead')
            ->assertDontSee('No leads match the selected filters')->assertDontSee('Database-driven')->assertSee('<h1 class="h3 mb-0 fw-bold text-navy">Leads</h1>', false)
            ->assertSee('>Download</a>', false)->assertDontSee('>Export</a>', false);
        $this->web()->get('/admin/leads/lead-list?search=nobody')->assertOk()->assertSee('No leads match the selected filters')->assertDontSee('No leads yet');
    }

    // DN-30
    public function test_follow_ups_page_schedules_a_follow_up_for_a_chosen_lead(): void
    {
        $lead = $this->addLead(['first_name' => 'Pooja']);
        $closed = $this->addLead(['first_name' => 'Closedlead']);
        $this->web()->post(route('admin.leads.status', $closed->id), ['status' => 'rejected'])->assertSessionHasNoErrors();
        $this->web()->get('/admin/leads/follow-up-calendar')->assertOk()->assertSee('Schedule a follow-up')->assertDontSee('Select a lead to schedule')
            ->assertSee('value="'.$lead->public_id.'"', false)->assertDontSee('Closedlead')
            ->assertSee(route('admin.leads.followups.store', '__LEAD__'), false);
        $this->web()->from('/admin/leads/follow-up-calendar')->post(route('admin.leads.followups.store', $lead->public_id), [
            'lead_pick' => $lead->public_id, 'followup_type' => 'call', 'scheduled_at' => '2026-12-18T18:00', 'notes' => 'Share the price list', 'reminder_minutes' => 15,
        ])->assertRedirect('/admin/leads/follow-up-calendar')->assertSessionHasNoErrors();
        $this->assertDatabaseHas('lead_followups', ['lead_id' => $lead->id, 'followup_type' => 'call', 'notes' => 'Share the price list', 'status' => 'pending']);
    }

    // DN-31
    public function test_dashboard_attendance_card_is_about_employees(): void
    {
        $this->web()->get('/admin/dashboard/owner-dashboard')->assertOk()->assertSee('Employee Attendance Today')
            ->assertSee('Owner not counted')->assertDontSee('Team Attendance Today')->assertSee('Sales Board');
    }

    // DN-55
    public function test_hot_leads_card_counts_the_hot_stage_and_ai_hot_once(): void
    {
        foreach ([['hot', null], ['new', 'hot'], ['hot', 'hot'], ['warm', null]] as [$code, $temperature]) {
            $lead = $this->addLead();
            DB::table('leads')->where('id', $lead->id)->update(['status_id' => $this->stageId($code), 'ai_temperature' => $temperature]);
        }
        $this->assertSame(3, $this->web()->get('/admin/leads/lead-list')->assertOk()->viewData('summary')['hot']);
        $this->assertSame(3, $this->web()->getJson('/admin/dashboard/owner-dashboard/metrics')->json('kpis.hot.value'));
        $this->api()->getJson('/api/v1/businesses/'.$this->business->public_id.'/leads')->assertOk()->assertJsonPath('meta.summary.hot', 3);
    }

    // DN-56
    public function test_search_finds_a_lead_by_full_name_in_any_case(): void
    {
        $this->addLead(['first_name' => 'QA Test', 'last_name' => 'Lead Edited']);
        $this->addLead(['first_name' => 'Other', 'last_name' => 'Person']);
        foreach (['QA Test Lead Edited', 'qa test lead edited', 'Test Lead', 'LEAD EDITED'] as $term) {
            $this->web()->get('/admin/leads/lead-list?search='.urlencode($term))->assertOk()->assertSee('QA Test Lead Edited')->assertDontSee('Other Person');
            $this->api()->getJson('/api/v1/businesses/'.$this->business->public_id.'/leads?search='.urlencode($term))->assertOk()
                ->assertJsonCount(1, 'data')->assertJsonPath('data.0.name', 'QA Test Lead Edited');
        }
    }

    // DN-58
    public function test_customer_made_from_a_lead_follows_the_lead_name_until_someone_renames_it(): void
    {
        $lead = $this->addLead(['first_name' => 'Ravi', 'last_name' => 'Kale']);
        $customer = fn () => DB::table('customers')->where('id', DB::table('leads')->where('id', $lead->id)->value('customer_id'))->first();
        $this->assertSame(['Ravi', 'Kale'], [$customer()->first_name, $customer()->last_name]);

        $this->web()->post('/admin/leads/edit-lead/'.$lead->id, $this->editValues($lead, ['first_name' => 'Ravindra', 'last_name' => 'Kale Patil']))->assertSessionHasNoErrors();
        $this->assertSame(['Ravindra', 'Kale Patil'], [$customer()->first_name, $customer()->last_name]);
        $this->assertDatabaseHas('audit_logs', ['auditable_type' => 'customer', 'auditable_id' => (string) $customer()->id, 'event' => 'customer.updated']);

        // A name typed on the customer is kept.
        DB::table('customers')->where('id', $customer()->id)->update(['first_name' => 'Ravi Sir']);
        $lead = DB::table('leads')->find($lead->id);
        $this->web()->post('/admin/leads/edit-lead/'.$lead->id, $this->editValues($lead, ['first_name' => 'Ravi K']))->assertSessionHasNoErrors();
        $this->assertSame('Ravi Sir', $customer()->first_name);

        // A customer that existed before the lead is never renamed by the lead.
        $existing = $this->addLead(['first_name' => 'Meena', 'mobile' => '9876599999']);
        $second = $this->addLead(['first_name' => 'Meena Second', 'mobile' => '9876599999']);
        $this->assertSame((int) $existing->customer_id, (int) $second->customer_id);
        $this->web()->post('/admin/leads/edit-lead/'.$second->id, $this->editValues($second, ['first_name' => 'Renamed']))->assertSessionHasNoErrors();
        $this->assertSame('Meena', DB::table('customers')->where('id', $second->customer_id)->value('first_name'));
    }

    // DN-59
    public function test_edit_log_names_the_changes_and_a_stage_change_is_a_stage_move(): void
    {
        $lead = $this->addLead();
        $this->web()->post('/admin/leads/edit-lead/'.$lead->id, $this->editValues($lead, ['first_name' => 'Asha Rani', 'mobile' => '9876511111',
            'budget_min' => 50000, 'budget_max' => 100000, 'status_id' => $this->stageId('qualified')]))->assertSessionHasNoErrors();
        $activities = DB::table('lead_activities')->where('lead_id', $lead->id)->get();
        $move = $activities->firstWhere('activity_type', 'status_changed');
        $this->assertSame('Lead moved to Qualified', $move->subject);
        $this->assertSame('Changed: name, mobile, budget.', $activities->firstWhere('activity_type', 'lead_updated')->description);
        $this->assertSame(1, DB::table('notifications')->where('notifiable_id', (string) $this->owner->id)->where('type', 'lead_status_changed')->count());

        // "Update stage" writes the same kind of entry.
        $this->web()->post(route('admin.leads.progress', $lead->id), ['status' => 'appointment_booked'])->assertSessionHasNoErrors();
        $this->assertSame(['Lead moved to Qualified', 'Lead moved to Appointment Booked'], DB::table('lead_activities')->where('lead_id', $lead->id)
            ->where('activity_type', 'status_changed')->orderBy('id')->pluck('subject')->all());
        $this->assertSame(2, DB::table('notifications')->where('notifiable_id', (string) $this->owner->id)->where('type', 'lead_status_changed')->count());

        // Saving without changes adds nothing to the history.
        $count = DB::table('lead_activities')->where('lead_id', $lead->id)->count();
        $lead = DB::table('leads')->find($lead->id);
        $this->web()->post('/admin/leads/edit-lead/'.$lead->id, $this->editValues($lead, ['budget_min' => 50000, 'budget_max' => 100000]))->assertSessionHasNoErrors();
        $this->assertSame($count, DB::table('lead_activities')->where('lead_id', $lead->id)->count());
    }

    // DN-60
    public function test_budget_range_shows_in_indian_format(): void
    {
        $lead = $this->addLead(['first_name' => 'Budget', 'budget_min' => 50000, 'budget_max' => 100000]);
        $this->web()->get('/admin/leads/lead-details/'.$lead->id)->assertOk()->assertSee('₹50,000 – ₹1,00,000');
        $this->web()->get('/admin/leads/lead-list')->assertOk()->assertSee('₹50,000 – ₹1,00,000')->assertDontSee('INR 100,000');
        $this->assertSame('Up to ₹12,50,000', LeadCatalog::budget(null, 125000000, 'INR'));
        $this->assertSame('From ₹5,000', LeadCatalog::budget(500000, null, 'INR'));
        $this->assertNull(LeadCatalog::budget(null, null, 'INR'));
        // The edit form shows an empty budget as empty, not 0.
        $plain = $this->addLead();
        $this->assertMatchesRegularExpression('/name="budget_min"[^>]*value=""/', $this->web()->get('/admin/leads/edit-lead/'.$plain->id)->assertOk()->getContent());
    }

    // DN-61
    public function test_requirement_is_required_on_add_and_edit(): void
    {
        $lead = $this->addLead();
        $this->web()->post('/admin/leads/edit-lead/'.$lead->id, $this->editValues($lead, ['requirement' => '']))
            ->assertSessionHasErrors(['requirement' => 'Write what the customer is looking for.']);
        $this->web()->post('/admin/leads/create-lead', ['first_name' => 'No need', 'mobile' => '9876512345', 'priority' => 'NORMAL'])
            ->assertSessionHasErrors(['requirement' => 'Write what the customer is looking for.']);
        $this->web()->get('/admin/leads/edit-lead/'.$lead->id)->assertOk()->assertSee('Requirement <span class="text-danger">*</span>', false);
    }

    // DN-65
    public function test_add_lead_errors_are_friendly_shown_under_each_field_and_in_indian_date_format(): void
    {
        $bad = ['first_name' => 'Asha', 'mobile' => '9876500999', 'requirement' => 'Enquiry', 'priority' => 'NORMAL',
            'budget_min' => 100000, 'budget_max' => 50000, 'expected_purchase_at' => '2026-12-16'];
        $this->web()->from('/admin/leads/create-lead')->post('/admin/leads/create-lead', $bad)->assertSessionHasErrors([
            'budget_max' => 'Maximum budget must be the same as or more than the minimum budget.',
            'expected_purchase_at' => 'Expected purchase date cannot be in the past. Choose 17 Dec 2026 or a later date.',
        ]);
        $page = $this->web()->from('/admin/leads/create-lead')->followingRedirects()->post('/admin/leads/create-lead', $bad)->assertOk()
            ->assertSee('novalidate', false)->assertSee('Please check the fields marked in red.')
            ->assertSee('Maximum budget must be the same as or more than the minimum budget.')->assertSee('Choose 17 Dec 2026 or a later date.')
            ->assertDontSee('12/17/2026')->assertDontSee('The budget max field');
        $this->assertDoesNotMatchRegularExpression('/<input[^>]*name="expected_purchase_at"[^>]*\smin=/', $page->getContent());
        // Exactly the two wrong fields are marked.
        $this->assertSame(2, preg_match_all('/class="[^"]*\bis-invalid\b[^"]*"/', $page->getContent()));

        // A saved date that is now in the past does not stop other changes.
        $lead = $this->addLead(['expected_purchase_at' => '2026-12-20']);
        $this->travelTo(Carbon::parse('2026-12-25 10:00:00', 'Asia/Kolkata'));
        $this->web()->post('/admin/leads/edit-lead/'.$lead->id, $this->editValues($lead, ['company_name' => 'Patil Traders', 'expected_purchase_at' => '2026-12-20']))->assertSessionHasNoErrors();
        $this->web()->post('/admin/leads/edit-lead/'.$lead->id, $this->editValues($lead, ['expected_purchase_at' => '2026-12-21']))->assertSessionHasErrors('expected_purchase_at');
    }
}
