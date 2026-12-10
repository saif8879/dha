<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class VideoReferenceUploadTest extends TestCase
{
    use RefreshDatabase;

    private string $businessId;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Storage::fake('public');
        Http::preventStrayRequests();
        Sanctum::actingAs(User::create([
            'public_id' => (string) Str::ulid(), 'name' => 'Upload owner',
            'email' => 'video-upload@example.test', 'mobile_country_code' => '+91',
            'timezone' => 'Asia/Kolkata', 'platform_role' => 'user', 'status' => 'active',
        ]));
        $category = DB::table('business_categories')->where('is_active', true)->first();
        $this->businessId = $this->postJson('/api/v1/businesses', [
            'name' => 'Video Upload Test', 'category_public_id' => $category->public_id,
            'language_code' => 'en',
        ])->assertCreated()->json('data.public_id');
    }

    public function test_phone_gallery_upload_registers_a_ready_image_without_provider_calls(): void
    {
        $response = $this->postJson("/api/v1/businesses/{$this->businessId}/generated-assets/image", [
            'media' => UploadedFile::fake()->image('product.jpg', 640, 480),
            'title' => 'Product / Start Frame',
        ])->assertCreated()->assertJsonPath('data.credits_charged', 0)
            ->assertJsonPath('data.width', 640)->assertJsonPath('data.height', 480);
        $asset = DB::table('generated_assets')->where('public_id', $response->json('data.public_id'))->first();
        $this->assertSame('ready', $asset->status);
        Storage::disk('public')->assertExists($asset->file_path);
        $this->assertNotEmpty($response->json('data.image_url'));
        $this->assertDatabaseHas('ai_generations', ['id' => $asset->ai_generation_id, 'credits_charged' => 0]);
        $this->getJson("/api/v1/businesses/{$this->businessId}/generated-images")
            ->assertOk()->assertJsonCount(0, 'data')->assertJsonPath('meta.pagination.total', 0);
        // Hiding a reference must not delete or invalidate it for video playback/generation.
        $this->assertDatabaseHas('generated_assets', ['id' => $asset->id, 'status' => 'ready']);
        Storage::disk('public')->assertExists($asset->file_path);
        Http::assertNothingSent();
    }

    public function test_library_filters_video_inputs_before_pagination_and_keeps_real_and_legacy_outputs(): void
    {
        $visible = [];
        foreach (['generated', 'legacy', 'used_by_video', 'project_reference', 'generation_reference', 'metadata_reference'] as $kind) {
            $id = $this->postJson("/api/v1/businesses/{$this->businessId}/generated-assets/image", [
                'media' => UploadedFile::fake()->image($kind.'.png'),
            ])->assertCreated()->json('data.public_id');
            $asset = DB::table('generated_assets')->where('public_id', $id)->first();
            // Simulate each historical classification independently, so any one
            // known video-input marker is enough to keep it out of the library.
            DB::table('content_projects')->where('id', $asset->content_project_id)->update([
                'purpose' => $kind === 'project_reference' ? 'video_reference_upload' : ($kind === 'legacy' ? null : 'marketing'),
            ]);
            DB::table('ai_generations')->where('id', $asset->ai_generation_id)->update([
                'generation_type' => $kind === 'generation_reference' ? 'uploaded_video_reference' : 'marketing_image',
            ]);
            DB::table('generated_assets')->where('id', $asset->id)->update([
                'metadata' => $kind === 'metadata_reference' ? json_encode(['purpose' => 'video_reference']) : null,
            ]);
            if (in_array($kind, ['generated', 'legacy', 'used_by_video'], true)) {
                $visible[] = $id;
            }
            if ($kind === 'used_by_video') {
                DB::table('ai_generations')->insert([
                    'public_id' => (string) Str::ulid(), 'business_id' => $asset->business_id,
                    'user_id' => auth()->id(), 'provider_id' => $asset->provider_id, 'model_id' => $asset->model_id,
                    'generation_type' => 'marketing_video', 'status' => 'processing',
                    'request_metadata' => json_encode(['source_asset_id' => $id, 'reference_asset_ids' => [$id]]),
                ]);
            }
        }
        $first = $this->getJson("/api/v1/businesses/{$this->businessId}/generated-images?limit=2&page=1")
            ->assertOk()->assertJsonCount(2, 'data')->assertJsonPath('meta.pagination.total', 3)
            ->assertJsonPath('meta.pagination.last_page', 2)->json('data');
        $second = $this->getJson("/api/v1/businesses/{$this->businessId}/generated-images?limit=2&page=2")
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('meta.pagination.total', 3)->json('data');
        $this->assertSame(array_reverse($visible), array_column(array_merge($first, $second), 'public_id'));
        $this->assertSame(6, DB::table('generated_assets')->where('status', 'ready')->count());
        Http::assertNothingSent();
    }

    public function test_upload_can_fall_back_to_an_active_video_model(): void
    {
        DB::table('ai_models')->where('model_type', '!=', 'video')->update(['is_active' => false]);
        DB::table('ai_models')->where('model_type', 'video')->update(['is_active' => true]);
        $this->postJson("/api/v1/businesses/{$this->businessId}/generated-assets/image", [
            'media' => UploadedFile::fake()->image('frame.png'),
        ])->assertCreated();
    }

    public function test_missing_models_does_not_leave_an_orphan_upload(): void
    {
        DB::table('ai_models')->update(['is_active' => false]);
        $this->postJson("/api/v1/businesses/{$this->businessId}/generated-assets/image", [
            'media' => UploadedFile::fake()->image('frame.jpg'),
        ])->assertUnprocessable();
        $this->assertSame([], Storage::disk('public')->allFiles());
    }
}
