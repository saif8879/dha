<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\WebParityStagingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Tests\TestCase;

class WebWorkspaceDesignTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([DatabaseSeeder::class, WebParityStagingSeeder::class]);
        Http::preventStrayRequests();
    }

    public function test_business_lead_pages_are_not_intercepted_by_the_platform_admin_route(): void
    {
        foreach (['lead-list', 'create-lead', 'pipeline-kanban'] as $page) {
            $route = Route::getRoutes()->match(Request::create('/admin/leads/'.$page));
            $this->assertSame('admin.leads.'.$page, $route->getName());
        }
        $this->actingAs(User::where('email', 'parity.owner@example.test')->first());
        $this->get('/admin/leads/lead-list')->assertOk()->assertSee('dhanode-workspace.css');
        $this->get('/admin/leads/123')->assertForbidden();
    }

    public function test_dashboard_uses_real_counts_and_activity(): void
    {
        $owner = User::where('email', 'parity.owner@example.test')->first();
        $business = DB::table('businesses')->where('slug', 'web-parity-north')->first();
        DB::table('audit_logs')->insert(['business_id' => $business->id, 'event' => 'workspace.test_activity', 'created_at' => now()->toDateTimeString()]);
        $this->actingAs($owner)->withSession(['active_business_id' => $business->id])->get('/admin/dashboard/owner-dashboard')
            ->assertOk()->assertSee('Follow-up Tasks')->assertSee('Workspace Test Activity')->assertSee('AI Calling');
        $this->get('/admin/dashboard/branch-manager-dashboard')->assertOk()->assertViewHas('branchMembers', 2)->assertViewHas('branchFollowups', 0);
    }

    public function test_employee_dashboard_never_opens_owner_aggregate_data(): void
    {
        $employee = User::where('email', 'parity.employee@example.test')->first();
        $this->actingAs($employee)->get('/admin/dashboard/owner-dashboard')
            ->assertOk()->assertSee('Employee My Dashboard')->assertDontSee('Completed service revenue');
        $this->get('/admin/dashboard/branch-manager-dashboard')->assertOk()->assertSee('Employee My Dashboard');
        $this->get('/admin/voice-calling')->assertForbidden();
    }

    public function test_live_secondary_reports_replace_sample_rows_and_do_not_expose_secrets(): void
    {
        $this->actingAs(User::where('email', 'parity.owner@example.test')->first());
        foreach (['whatsapp/template-list', 'whatsapp/webhook-event-monitor', 'whatsapp/human-takeover-assignment', 'whatsapp/account-health-sync', 'ai-training/ai-generation-history', 'ai-training/ai-provider-settings'] as $page) {
            $this->get('/admin/'.$page)->assertOk()->assertSee('dhanode-workspace.css')
                ->assertDontSee('1,420 Events')->assertDontSee('Rahul Sharma')->assertDontSee('4,820 Queries');
        }
    }

    public function test_voice_web_uses_shared_authenticated_api_without_exposing_provider_key(): void
    {
        config(['obd.key' => 'never-expose-voice-secret', 'obd.username' => null]);
        $this->actingAs(User::where('email', 'parity.owner@example.test')->first());
        // Not set up yet: a short "coming soon" page instead of the setup screens.
        $this->get('/admin/voice-calling')->assertOk()->assertSee('AI Calling is coming soon')->assertDontSee('voice-workspace.js')->assertDontSee('never-expose-voice-secret');
        config(['obd.username' => 'voice-user', 'obd.push_url' => 'https://voice.example.test/push', 'obd.webhook_secret' => 'voice-webhook-secret']);
        $this->get('/admin/voice-calling')->assertOk()->assertSee('voice-workspace.js')->assertDontSee('AI Calling is coming soon')->assertDontSee('never-expose-voice-secret');
        config(['obd.username' => null]);
        $business = DB::table('businesses')->where('id', session('active_business_id'))->value('public_id');
        $this->getJson('/api/v1/businesses/'.$business.'/voice-calling')->assertOk()->assertJsonPath('data.configured', false);
        Http::assertNothingSent();
    }

    public function test_legacy_reports_are_database_backed_and_paginated(): void
    {
        $this->actingAs(User::where('email', 'parity.owner@example.test')->first());
        foreach (['customers/customer-segments', 'team-access/employee-availability', 'team-access/employee-ratings', 'ai-content/content-projects', 'leads/lead-assignment', 'leads/assignment-rules', 'leads/import-job-result', 'leads/lost-lead-reason', 'feedback-re-engagement/scheduled-customer-messages', 'feedback-re-engagement/nps-sentiment-dashboard', 'ai-training/document-processing-status', 'ai-training/ai-lead-analysis', 'meta-ads/ads-insights-dashboard', 'whatsapp/media-attachments'] as $page) {
            $this->get('/admin/'.$page)->assertOk()->assertViewIs('admin.live-records')->assertViewHas('reportRows');
        }
        // Employee performance shows the same live review as the owner Reports page, not a list of raw rows.
        $this->get('/admin/team-access/employee-performance')->assertOk()->assertViewIs('admin.reports.performance');
        // The follow-up calendar is no longer a generic report: it is the real follow-up workspace
        // (docs/INTERNAL-LEAD-FOLLOWUPS.md). It must still be database-backed and paginated.
        $this->get('/admin/leads/follow-up-calendar')->assertOk()->assertViewIs('admin.leads.followup-workspace')
            ->assertViewHas('items', fn ($items) => $items instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator && $items->perPage() === 20);
        auth()->logout();
        $this->get('/admin/leads/follow-up-calendar')->assertRedirect();
    }

    public function test_content_project_report_respects_business_branch_and_pagination(): void
    {
        $owner = User::where('email', 'parity.owner@example.test')->first();
        $north = DB::table('businesses')->where('slug', 'web-parity-north')->value('id');
        $south = DB::table('businesses')->where('slug', 'web-parity-south')->value('id');
        $branch = DB::table('branches')->where('business_id', $north)->value('id');
        foreach (range(1, 23) as $number) {
            DB::table('content_projects')->insert(['public_id' => (string) Str::ulid(), 'business_id' => $north, 'branch_id' => $branch, 'created_by' => $owner->id, 'title' => 'Recorded project '.$number, 'content_type' => 'image', 'status' => 'completed', 'created_at' => now(), 'updated_at' => now()]);
        }
        DB::table('content_projects')->insert(['public_id' => (string) Str::ulid(), 'business_id' => $south, 'created_by' => $owner->id, 'title' => 'Other business confidential project', 'created_at' => now()]);
        $this->actingAs($owner)->withSession(['active_business_id' => $north, 'active_branch_id' => $branch])
            ->get('/admin/ai-content/content-projects')->assertOk()->assertSee('Recorded project 23')
            ->assertDontSee('Other business confidential project')->assertViewHas('reportRows', fn ($rows) => $rows->total() === 23 && $rows->count() === 20);
        $this->get('/admin/ai-content/content-projects?page=2')->assertOk()->assertSee('Recorded project 1')->assertViewHas('reportRows', fn ($rows) => $rows->count() === 3);
    }

    public function test_platform_reports_show_recorded_data_and_reject_business_users(): void
    {
        $user = User::where('email', 'parity.owner@example.test')->first();
        $this->actingAs($user)->get('/super-admin/whatsapp-meta-ops/whatsapp-message-volume')->assertForbidden();
        $user->forceFill(['platform_role' => 'super_admin'])->save();
        foreach (['whatsapp-message-volume', 'webhook-event-failures'] as $page) {
            $this->get('/super-admin/whatsapp-meta-ops/'.$page)->assertOk()->assertViewIs('admin.live-records')->assertDontSee('48,250 Msgs');
        }
    }

    public function test_voice_navigation_is_only_advertised_to_supported_app_versions(): void
    {
        $this->actingAs(User::where('email', 'parity.owner@example.test')->first());
        $old = $this->getJson('/api/v1/me/navigation')->assertOk()->json('data.items');
        $this->assertNotContains('more_voice', array_column($old, 'code'));
        $new = $this->withHeader('X-App-Version', '1.1.60')->getJson('/api/v1/me/navigation')->assertOk()->json('data.items');
        $this->assertContains('more_voice', array_column($new, 'code'));
    }
}
