<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\Fixtures\BundleAccounts;
use Tests\TestCase;

/** Copyright and Content Takedown Policy, section 4: block within 36 hours, show a notice, tell the user, restore later. */
class ContentTakedownTest extends TestCase
{
    use BundleAccounts, RefreshDatabase;

    public function test_staff_block_a_file_show_a_notice_tell_the_business_and_can_restore_it(): void
    {
        $this->seed(DatabaseSeeder::class);
        Storage::fake('public');
        Storage::fake('local');
        $owner = $this->bundleUser();
        $business = $this->bundleBusiness($owner);
        $path = 'generated-assets/'.$business.'/poster.png';
        Storage::disk('public')->put($path, 'image-bytes');
        DB::statement('PRAGMA defer_foreign_keys = ON'); // A bare asset row; its project, prompt and model do not matter here.
        $asset = DB::table('generated_assets')->insertGetId(['public_id' => (string) Str::ulid(), 'business_id' => $business, 'content_project_id' => 0, 'content_prompt_id' => 0,
            'asset_type' => 'image', 'provider_id' => 0, 'model_id' => 0, 'file_path' => $path, 'status' => 'ready', 'ai_generation_id' => 0, 'created_at' => now(), 'updated_at' => now()]);
        $admin = User::create(['public_id' => (string) Str::ulid(), 'name' => 'Platform Admin', 'email' => 'takedown-admin@example.test', 'mobile_country_code' => '+91', 'timezone' => 'Asia/Kolkata', 'platform_role' => 'super_admin', 'status' => 'active']);
        $staff = fn () => $this->actingAs($admin);

        // Only Dhanode staff can do it.
        $this->actingAs($owner)->post(route('platform-admin.content-takedowns.store'), ['link' => $path, 'reason' => 'copyright', 'notice_reference' => 'N-1'])->assertForbidden();

        $staff()->post(route('platform-admin.content-takedowns.store'), ['link' => 'https://dhanode.com/storage/'.$path, 'reason' => 'copyright', 'notice_reference' => 'Email of 16 Dec', 'complainant' => 'Rights Owner'])
            ->assertRedirect(route('platform-admin.content-takedowns.index'));
        $takedown = DB::table('content_takedowns')->first();
        Storage::disk('public')->assertMissing($path);
        Storage::disk('local')->assertExists('takedowns/'.$takedown->public_id.'/'.$path);
        $this->assertSame([$business, 'blocked'], [(int) $takedown->business_id, DB::table('generated_assets')->where('id', $asset)->value('status')]);
        $this->get('/storage/'.$path)->assertStatus(451)->assertSee('Content blocked')->assertSee(route('website.copyright'), false);
        $this->assertSame(1, DB::table('notifications')->where('notifiable_id', (string) $owner->id)->where('type', 'content_blocked')->count());
        $staff()->get(route('platform-admin.content-takedowns.index'))->assertOk()->assertSee($path)->assertSee('Restore');

        $staff()->post(route('platform-admin.content-takedowns.restore', $takedown->public_id))->assertRedirect();
        Storage::disk('public')->assertExists($path);
        $this->assertSame('ready', DB::table('generated_assets')->where('id', $asset)->value('status'));
        $this->assertNotNull(DB::table('content_takedowns')->where('id', $takedown->id)->value('restored_at'));
    }

    public function test_only_customer_files_can_be_blocked(): void
    {
        $this->assertSame('', \App\Services\Moderation\ContentTakedowns::path('/storage/../.env'));
        $this->assertSame('', \App\Services\Moderation\ContentTakedowns::path('build/assets/app.js'));
        $this->assertSame('marketplace/a/b.png', \App\Services\Moderation\ContentTakedowns::path('https://dhanode.com/storage/marketplace/a/b.png'));
    }
}
