<?php

namespace Tests\Feature;

use App\Services\Storage\MediaS3Adapter;
use Aws\S3\S3Client;
use Illuminate\Support\Facades\Storage;
use League\Flysystem\Filesystem;
use League\Flysystem\Local\LocalFilesystemAdapter;
use Tests\TestCase;

class MediaCloudStorageTest extends TestCase
{
    use \Illuminate\Foundation\Testing\RefreshDatabase;

    public function test_archive_batches_validate_shards_and_respect_the_single_run_lock(): void
    {
        $this->artisan('media:archive-whatsapp', ['--shards' => 4, '--shard' => 5])->assertExitCode(1);
        $this->artisan('media:archive-whatsapp', ['--shards' => 4, '--shard' => 0])->assertExitCode(0);
        $lock = \Illuminate\Support\Facades\Cache::lock('media:archive-whatsapp', 60);
        $this->assertTrue($lock->get());
        try {
            $this->artisan('media:archive-whatsapp')->expectsOutput('A media archive pass is already running.')->assertExitCode(0);
        } finally {
            $lock->release();
        }
    }

    public function test_orphaned_cached_file_is_relinked_only_to_its_own_account(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('whatsapp-media/account-a/message-one.mp4', 'video');
        $account = new \App\Models\WhatsappAccount;
        $account->public_id = 'account-a';
        $command = new \App\Console\Commands\ArchiveWhatsAppMedia;
        $this->assertSame('whatsapp-media/account-a/message-one.mp4', $command->existingArchive($account, 'message-one')['_dhanode_cached_media_path']);
        $account->public_id = 'account-b';
        $this->assertNull($command->existingArchive($account, 'message-one'));
    }

    public function test_legacy_public_links_work_but_private_paths_are_never_redirected(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('generated-assets/test.jpg', 'image');
        config()->set('filesystems.disks.public.driver', 'media-s3');
        $this->get('/storage/generated-assets/test.jpg')->assertRedirect();
        $this->get('/storage/private/whatsapp-media/test.jpg')->assertNotFound();
        $this->get('/storage/.env')->assertNotFound();
    }

    public function test_whatsapp_video_is_archived_without_sending_a_message(): void
    {
        Storage::fake('local');
        $account = new \App\Models\WhatsappAccount;
        $account->forceFill(['id' => 123, 'public_id' => 'test-account', 'waba_id' => 'instance', 'provider' => 'evolution']);
        $gateway = \Mockery::mock(\App\Services\WhatsApp\EvolutionApiGateway::class);
        $gateway->shouldReceive('mediaBase64')->once()->andReturn(['base64' => base64_encode('original-mp4-bytes'), 'mimetype' => 'video/mp4']);
        $conversations = \Mockery::mock(\App\Services\WhatsApp\ConversationService::class);
        $importer = new \App\Services\WhatsApp\EvolutionMessageImporter($conversations, $gateway);
        $result = $importer->cacheMedia($account, ['key' => ['id' => 'message-id'], 'message' => ['videoMessage' => []]], 'video');
        $this->assertSame('local', $result['_dhanode_cached_media_disk']);
        $this->assertStringEndsWith('.mp4', $result['_dhanode_cached_media_path']);
        $this->assertSame('original-mp4-bytes', Storage::disk('local')->get($result['_dhanode_cached_media_path']));
    }

    public function test_both_legacy_aliases_switch_without_changing_database_paths(): void
    {
        $prior = $_SERVER['MEDIA_STORAGE_DRIVER'] ?? null;
        try {
            $_SERVER['MEDIA_STORAGE_DRIVER'] = 's3';
            $config = require base_path('config/filesystems.php');
            $this->assertSame('media-s3', $config['disks']['public']['driver']);
            $this->assertSame('media-s3', $config['disks']['local']['driver']);
            $this->assertSame('private', $config['disks']['local']['root']);
            $this->assertTrue($config['disks']['public']['throw']);
            $_SERVER['MEDIA_STORAGE_DRIVER'] = 'public-s3';
            $config = require base_path('config/filesystems.php');
            $this->assertSame('media-s3', $config['disks']['public']['driver']);
            $this->assertSame('local', $config['disks']['local']['driver']);
            $this->assertSame(storage_path('app/private'), $config['disks']['local']['root']);
            $this->assertFalse($config['disks']['local']['serve']);
            $_SERVER['MEDIA_STORAGE_DRIVER'] = 'local';
            $config = require base_path('config/filesystems.php');
            $this->assertSame('local', $config['disks']['public']['driver']);
            $this->assertSame('local', $config['disks']['local']['driver']);
        } finally {
            if ($prior === null) {
                unset($_SERVER['MEDIA_STORAGE_DRIVER']);
            } else {
                $_SERVER['MEDIA_STORAGE_DRIVER'] = $prior;
            }
        }
    }

    public function test_public_only_migration_omits_private_files_even_from_the_inventory(): void
    {
        Storage::fake('inventory');
        $temp = Storage::disk('inventory');
        $temp->put('app/public/generated-assets/video.mp4', 'sample');
        $temp->put('app/private/original-videos/video.mp4', 'private');
        config()->set('filesystems.disks.public', [
            'driver' => 'media-s3', 'region' => 'eu-north-1', 'bucket' => 'test-media',
            'key' => 'test', 'secret' => 'test',
        ]);
        $original = storage_path();
        try {
            $this->app->useStoragePath(rtrim($temp->path(''), DIRECTORY_SEPARATOR));
            $this->artisan('media:migrate-s3', ['--report' => $temp->path('report.json')])->assertSuccessful();
            $this->assertSame(['generated-assets/video.mp4'], array_column($temp->json('report.json')['files'], 'key'));
        } finally {
            $this->app->useStoragePath($original);
        }
    }

    public function test_s3_backed_path_is_seekable_and_refreshes_original_bytes(): void
    {
        Storage::fake('cloud-test');
        $source = Storage::disk('cloud-test')->path('source');
        $work = Storage::disk('cloud-test')->path('working');
        $local = new LocalFilesystemAdapter($source);
        $driver = new Filesystem($local);
        $client = new S3Client(['version' => 'latest', 'region' => 'eu-north-1', 'credentials' => ['key' => 'test', 'secret' => 'test']]);
        $media = new MediaS3Adapter($driver, $local, ['bucket' => 'test-bucket', 'working_directory' => $work], $client);
        $media->put('generated-assets/test.mp4', 'original-video');
        $file = $media->path('generated-assets/test.mp4');
        $this->assertSame('original-video', file_get_contents($file));
        $this->assertSame($work, $media->path(''));
        $this->assertStringStartsWith($work.DIRECTORY_SEPARATOR, $file);
        $media->put('generated-assets/test.mp4', 'new-original');
        $this->assertSame('new-original', file_get_contents($media->path('generated-assets/test.mp4')));
        $this->assertStringContainsString('test-bucket.s3.eu-north-1.amazonaws.com/generated-assets/test.mp4', $media->url('generated-assets/test.mp4'));
    }

    public function test_private_url_is_prefix_scoped_and_signed(): void
    {
        $disk = Storage::build(['driver' => 'media-s3', 'bucket' => 'test-bucket', 'root' => 'private', 'region' => 'eu-north-1', 'key' => 'test', 'secret' => 'test', 'working_directory' => storage_path('framework/testing/private')]);
        $url = $disk->temporaryUrl('whatsapp-media/test.mp4', now()->addMinutes(5));
        $this->assertStringContainsString('/private/whatsapp-media/test.mp4?', $url);
        $this->assertStringContainsString('X-Amz-Signature=',$url);
    }
}
