<?php

namespace Tests\Unit;

use App\Services\AI\Video\Mp4Inspector;
use App\Services\AI\Video\VideoOutputVerifier;
use RuntimeException;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class VideoOutputVerifierTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        VideoOutputVerifier::forgetTools();
    }

    public function test_without_ffmpeg_the_built_in_reader_measures_and_silences_the_video(): void
    {
        config(['services.video_post_processing.enabled' => false]);
        $verifier = new VideoOutputVerifier;
        $verifier->assertAvailable(false);
        $this->assertNull($verifier->tool('ffprobe'));
        $bytes = Mp4InspectorTest::mp4(['seconds' => 2])['bytes'];

        $same = $verifier->verify($bytes, 2, '1:1', true);
        $this->assertSame($bytes, $same['bytes']);
        $this->assertFalse($same['audio_removed']);
        $this->assertSame([128, 128], [$same['width'], $same['height']]);
        $this->assertEqualsWithDelta(2.0, $same['duration_seconds'], 0.001);

        $silent = $verifier->verify($bytes, 2, '1:1', false);
        $this->assertTrue($silent['audio_removed']);
        $this->assertSame(['video'], array_column(Mp4Inspector::probe($silent['bytes'])['streams'], 'codec_type'));

        $wide = Mp4InspectorTest::mp4(['seconds' => 4, 'width' => 640, 'height' => 360])['bytes'];
        foreach ([[$bytes, 5, '1:1', null, 'instead of the requested 5s'], [$bytes, 2, '9:16', null, 'instead of 9:16'],
            [$wide, -1, 'adaptive', '720p', 'below requested 720p'], ['not a video', 2, '1:1', null, 'could not be checked']] as [$file, $seconds, $ratio, $quality, $message]) {
            try {
                $verifier->verify($file, $seconds, $ratio, true, $quality);
                $this->fail('Expected: '.$message);
            } catch (RuntimeException $error) {
                $this->assertStringContainsString($message, $error->getMessage());
            }
        }
    }

    public function test_a_wrong_ffmpeg_path_no_longer_stops_video_generation(): void
    {
        config(['services.video_post_processing.ffprobe_binary' => '/no/such/folder/ffprobe-missing',
            'services.video_post_processing.ffmpeg_binary' => '/no/such/folder/ffmpeg-missing']);
        $verifier = new VideoOutputVerifier;
        $verifier->assertAvailable(false);
        $result = $verifier->verify(Mp4InspectorTest::mp4()['bytes'], 2, '1:1', false);

        $this->assertSame(128, $result['width']);
        $this->assertTrue($result['audio_removed']);
    }

    public function test_audio_off_removes_audio_without_changing_video_packets(): void
    {
        $path = $this->clip();
        try {
            $bytes = file_get_contents($path);
            $verifier = new VideoOutputVerifier;
            $verifier->assertAvailable(false);
            $unchanged = $verifier->verify($bytes, 2, '1:1', true);
            $this->assertSame($bytes, $unchanged['bytes']);
            $silent = $verifier->verify($bytes, 2, '1:1', false);
            $this->assertTrue($silent['audio_removed']);
            $this->assertSame(128, $silent['width']);
            $before = $this->videoHash($path);
            file_put_contents($path, $silent['bytes']);
            $this->assertSame($before, $this->videoHash($path));
            $probe = new Process(['ffprobe', '-v', 'error', '-select_streams', 'a',
                '-show_entries', 'stream=index', '-of', 'json', $path]);
            $probe->mustRun();
            $this->assertSame([], json_decode($probe->getOutput(), true)['streams']);
        } finally {
            @unlink($path);
        }
    }

    public function test_wrong_duration_and_ratio_are_not_published_as_success(): void
    {
        $path = $this->clip();
        try {
            foreach ([[5, '1:1'], [2, '9:16']] as [$duration, $ratio]) {
                try {
                    (new VideoOutputVerifier)->verify(file_get_contents($path), $duration, $ratio, true);
                    $this->fail('Expected a verified output mismatch.');
                } catch (RuntimeException $error) {
                    $this->assertStringContainsString('instead of', $error->getMessage());
                }
            }
        } finally {
            @unlink($path);
        }
    }

    public function test_auto_duration_and_resolution_are_checked_against_real_media(): void
    {
        $path = $this->clip(4);
        try {
            $bytes = file_get_contents($path);
            $result = (new VideoOutputVerifier)->verify($bytes, -1, 'adaptive', true);
            $this->assertEqualsWithDelta(4, $result['duration_seconds'], 0.15);
            try {
                (new VideoOutputVerifier)->verify($bytes, -1, 'adaptive', true, '720p');
                $this->fail('Low-resolution output must not be labelled 720p');
            } catch (RuntimeException $e) {
                $this->assertStringContainsString('below requested 720p', $e->getMessage());
            }
        } finally {
            @unlink($path);
        }
    }

    private function clip(int $seconds = 2): string
    {
        if ((new ExecutableFinder)->find('ffmpeg') === null || (new ExecutableFinder)->find('ffprobe') === null) {
            $this->markTestSkipped('ffmpeg is not installed here; the built-in MP4 reader is tested without it.');
        }
        $path = tempnam(sys_get_temp_dir(), 'dhanode-fixture-');
        $process = new Process(['ffmpeg', '-hide_banner', '-loglevel', 'error', '-y',
            '-f', 'lavfi', '-i', 'color=c=blue:s=128x128:r=24:d='.$seconds,
            '-f', 'lavfi', '-i', 'sine=frequency=440:duration='.$seconds,
            '-c:v', 'libx264', '-c:a', 'aac', '-shortest', '-f', 'mp4', $path]);
        $process->setTimeout(30);
        $process->mustRun();

        return $path;
    }

    private function videoHash(string $path): string
    {
        $process = new Process(['ffmpeg', '-v', 'error', '-i', $path,
            '-map', '0:v:0', '-c', 'copy', '-f', 'hash', '-hash', 'sha256', '-']);
        $process->mustRun();

        return trim($process->getOutput());
    }
}
