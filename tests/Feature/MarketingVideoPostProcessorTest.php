<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\User;
use App\Services\AI\Video\MarketingVideoPostProcessor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class MarketingVideoPostProcessorTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_adds_exact_logo_branding_and_fallback_audio_to_a_silent_video(): void
    {
        if (! $this->binaryAvailable('ffmpeg') || ! $this->binaryAvailable('ffprobe')) {
            $this->markTestSkipped('FFmpeg is not installed in this environment.');
        }

        Storage::fake('public');
        $logoPath = 'businesses/test/logo.png';
        Storage::disk('public')->makeDirectory('businesses/test');
        (new Process(['ffmpeg', '-hide_banner', '-loglevel', 'error', '-y', '-f', 'lavfi', '-i', 'color=c=0x1377ff:s=128x64', '-frames:v', '1', Storage::disk('public')->path($logoPath)]))->mustRun();
        $user = User::factory()->create(['public_id' => (string) Str::ulid()]);
        $languageId = DB::table('languages')->insertGetId([
            'code' => 'en', 'name' => 'English', 'native_name' => 'English',
        ]);
        $categoryId = DB::table('business_categories')->insertGetId([
            'public_id' => (string) Str::ulid(), 'code' => 'test', 'name' => 'Test',
        ]);
        $business = Business::create([
            'public_id' => (string) Str::ulid(),
            'owner_user_id' => $user->id,
            'category_id' => $categoryId,
            'name' => 'Test Brand',
            'slug' => 'test-brand',
            'logo_path' => $logoPath,
            'default_language_id' => $languageId,
            'timezone' => 'Asia/Kolkata',
            'date_format' => 'd-m-Y',
            'status' => 'active',
        ]);
        $input = tempnam(sys_get_temp_dir(), 'video-test-in-').'.mp4';
        $output = tempnam(sys_get_temp_dir(), 'video-test-out-').'.mp4';

        try {
            (new Process(['ffmpeg', '-hide_banner', '-loglevel', 'error', '-y', '-f', 'lavfi', '-i', 'color=c=0x123456:s=640x360:d=2', '-c:v', 'libx264', '-pix_fmt', 'yuv420p', $input]))->mustRun();
            $result = app(MarketingVideoPostProcessor::class)->process(
                file_get_contents($input),
                $business->id,
                true,
            );

            $this->assertTrue($result['branding_applied']);
            $this->assertTrue($result['fallback_audio_applied']);
            $this->assertNotEmpty($result['bytes']);
            file_put_contents($output, $result['bytes']);
            $probe = new Process(['ffprobe', '-v', 'error', '-select_streams', 'a:0', '-show_entries', 'stream=index', '-of', 'csv=p=0', $output]);
            $probe->mustRun();
            $this->assertNotSame('', trim($probe->getOutput()));
        } finally {
            @unlink($input);
            @unlink($output);
        }
    }

    private function binaryAvailable(string $binary): bool
    {
        $process = new Process([$binary, '-version']);
        $process->run();

        return $process->isSuccessful();
    }
}
