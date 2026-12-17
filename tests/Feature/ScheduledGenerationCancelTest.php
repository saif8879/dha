<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Billing\BundleWallet;
use App\Services\Billing\CreditReservationService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Fixtures\BundleAccounts;
use Tests\TestCase;

/** Refund and Cancellation Policy, section 4: cancelling a scheduled creative before it runs returns its credits at once. */
class ScheduledGenerationCancelTest extends TestCase
{
    use BundleAccounts, RefreshDatabase;

    public function test_the_website_can_cancel_a_planned_image_and_the_credits_come_back(): void
    {
        $this->seed(DatabaseSeeder::class);
        $owner = $this->bundleUser();
        $business = $this->bundleBusiness($owner);
        $wallet = app(BundleWallet::class);
        $wallet->add($business, 2000, ['key' => 'test-top-up', 'type' => 'top_up', 'description' => 'Top-up']);
        $reservation = app(CreditReservationService::class)->reserve($business, 8, 'ai_image', 'scheduled_job', 'plan-1', 'plan-1');
        $this->assertSame(1200, $wallet->available($business));
        $job = DB::table('scheduled_jobs')->insertGetId(['business_id' => $business, 'job_type' => 'ai_image_generation', 'scheduled_at' => now()->addDay(), 'status' => 'pending',
            'payload' => json_encode(['requested_by' => $owner->id, 'credit_reservation_id' => $reservation->id, 'prompt' => 'Diwali offer']), 'created_at' => now(), 'updated_at' => now()]);
        $web = fn (User $user) => $this->actingAs($user)->withSession(['active_business_id' => $business]);

        $web($owner)->get(route('admin.integrations-system.scheduled-jobs'))->assertOk()->assertSee(route('admin.integrations-system.scheduled-jobs.cancel', $job), false);
        $stranger = $this->bundleUser('Other Owner');
        $this->bundleBusiness($stranger, 'Other Business');
        $this->actingAs($stranger)->withSession(['active_business_id' => $business])->post(route('admin.integrations-system.scheduled-jobs.cancel', $job))->assertStatus(404);

        $web($owner)->post(route('admin.integrations-system.scheduled-jobs.cancel', $job))->assertSessionHas('success', 'Cancelled. Its credits are back in your wallet.');
        $this->assertSame('cancelled', DB::table('scheduled_jobs')->where('id', $job)->value('status'));
        $this->assertSame(2000, $wallet->available($business));
        // Once cancelled, it has no Cancel button and cannot be cancelled again.
        $web($owner)->get(route('admin.integrations-system.scheduled-jobs'))->assertDontSee(route('admin.integrations-system.scheduled-jobs.cancel', $job), false);
        $web($owner)->post(route('admin.integrations-system.scheduled-jobs.cancel', $job))->assertStatus(404);
    }
}
