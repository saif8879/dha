<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\TrainingDemoBookingService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class TrainingDemoBookingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->travelTo(Carbon::parse('2026-09-04 09:00', 'Asia/Kolkata'));
    }

    public function test_daily_slots_include_weekends_and_reject_unbounded_range(): void
    {
        $this->getJson('/api/v1/product-trainings/slots?date_from=2026-09-05&date_to=2026-09-05')
            ->assertOk()->assertJsonCount(3, 'data')->assertJsonPath('data.0.slot_id', '202609051200')
            ->assertJsonPath('data.1.slot_id', '202609051500')->assertJsonPath('data.2.slot_id', '202609051800');
        $this->getJson('/api/v1/product-trainings/slots?date_from=2026-09-05&date_to=2027-09-05')->assertUnprocessable();
    }

    public function test_booking_is_idempotent_and_stores_trusted_contact_and_india_time(): void
    {
        [$user, $business] = $this->tenant();
        $service = app(TrainingDemoBookingService::class);
        $id = $service->book($user, $business, '202609051200');
        $this->assertSame($id, $service->book($user, $business, '202609051200'));
        $this->assertDatabaseCount('training_requests', 1);
        $this->assertDatabaseHas('training_requests', ['email' => $user->email, 'mobile' => '9876543210', 'scheduled_at' => '2026-09-05 12:00:00', 'public_id' => $id]);
        $this->assertDatabaseHas('scheduled_jobs', ['reference_id' => $id, 'status' => 'booked']);
    }

    public function test_forged_or_past_slots_never_create_bookings(): void
    {
        [$user, $business] = $this->tenant();
        foreach (['202609051100', '202609031200', '202602301200', 'not-a-slot'] as $slot) {
            try {
                app(TrainingDemoBookingService::class)->book($user, $business, $slot);
                $this->fail('Invalid slot accepted');
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('slot_id', $e->errors());
            }
        }
        $this->assertDatabaseCount('training_requests', 0);
    }

    public function test_admin_settings_are_protected_audited_and_booked_time_is_immutable(): void
    {
        [$user, $business] = $this->tenant();
        app(TrainingDemoBookingService::class)->book($user, $business, '202609051200');
        $this->actingAs($user)->get('/admin/training-demo-timing')->assertForbidden();
        $this->post('/admin/training-demo-timing', ['times' => ['10:00', '14:00', '17:00'], 'reason' => 'New demo timetable'])->assertForbidden();
        $user->update(['platform_role' => 'super_admin']);
        $this->actingAs($user)->post('/admin/training-demo-timing', ['times' => ['10:00', '14:00', '17:00'], 'reason' => 'New demo timetable'])->assertRedirect();
        $this->get('/admin/training-demo-timing?date=2026-09-05')->assertOk()->assertSee($user->email)->assertSee('12:00 PM');
        $this->assertDatabaseHas('audit_logs', ['event' => 'training_demo.timings.updated']);
        $this->assertSame('202609051000', app(TrainingDemoBookingService::class)->slots('2026-09-05', '2026-09-05')[0]['slot_id']);
        $this->post('/admin/training-demo-timing', ['times' => ['10:00', '10:00', '17:00'], 'reason' => 'Duplicate slot rejected'])->assertSessionHasErrors('times.0');
        $this->assertDatabaseHas('training_requests', ['slot_id' => '202609051200']);
    }

    private function tenant(): array
    {
        $user = User::create(['public_id' => (string) Str::ulid(), 'name' => 'Training User', 'email' => 'training@example.test', 'mobile' => '9876543210', 'platform_role' => 'user', 'status' => 'active']);
        $business = DB::table('businesses')->insertGetId(['public_id' => (string) Str::ulid(), 'owner_user_id' => $user->id, 'category_id' => DB::table('business_categories')->value('id'), 'name' => 'Training business', 'slug' => 'training-test', 'default_language_id' => DB::table('languages')->value('id'), 'timezone' => 'Asia/Kolkata', 'currency_code' => 'INR', 'date_format' => 'd-m-Y', 'status' => 'active', 'created_at' => now(), 'updated_at' => now()]);

        return [$user, $business];
    }
}
