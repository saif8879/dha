<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class MigrateMediaToS3 extends Command
{
    protected $signature = 'media:migrate-s3 {--execute} {--report=} {--verified-report=}';

    protected $description = 'Copy existing application media to S3 with SHA256 verification; never delete source files or overwrite conflicting objects.';

    public function handle(): int
    {
        $publicOnly = config('filesystems.disks.public.driver') === 'media-s3'
            && config('filesystems.disks.local.driver') === 'local';
        $disk = config('filesystems.disks.public.driver') === 'media-s3'
            ? Storage::disk('public')
            : Storage::disk('s3');
        $client = $disk->getClient();
        $bucket = $disk->getConfig()['bucket'];
        $report = ['copied' => 0, 'verified' => 0, 'bytes' => 0, 'failed' => 0, 'files' => []];
        $previous = [];
        if ($this->option('verified-report')) {
            $verified = json_decode(file_get_contents($this->option('verified-report')), true, 512, JSON_THROW_ON_ERROR);
            if ($verified['failed']) throw new RuntimeException('Prior verification has failures.');
            foreach ($verified['files'] as $row) {
                if (! empty($row['verified'])) $previous[$row['key']] = $row;
            }
        }
        foreach (['public' => ['generated-assets', 'businesses', 'whatsapp', 'catalog-products', 'creative-collections', 'brand-ambassadors', 'marketplace', 'obd-audio'],
            'private' => ['whatsapp-media', 'knowledge', 'support', 'support-tickets', 'original-videos', 'invoices']] as $area => $prefixes) {
            if ($area === 'private' && $publicOnly) {
                continue;
            }
            foreach ($prefixes as $prefix) {
                $root = storage_path('app/'.$area.'/'.$prefix);
                if (! is_dir($root)) {
                    continue;
                }
                foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS)) as $file) {
                    if (! $file->isFile() || $file->isLink()) {
                        continue;
                    }
                    $relative = str_replace('\\', '/', substr($file->getPathname(), strlen(storage_path('app/'.$area)) + 1));
                    if (preg_match('~(^|/)\.|\.(sql|env|key|pem|log)$~i', $relative)) {
                        continue;
                    }
                    $key = ($area === 'private' ? 'private/' : '').$relative;
                    try {
                        $sha = hash_file('sha256', $file->getPathname());
                        $size = $file->getSize();
                        if ($this->option('execute') && isset($previous[$key])
                            && $previous[$key]['bytes'] === $size && hash_equals($previous[$key]['sha256'], $sha)) {
                            // Immediate cutover delta: unchanged immutable objects were fully downloaded
                            // and hashed in the preceding run; do not download those bytes a second time.
                            $report['verified']++;
                            $report['bytes'] += $size;
                            $report['files'][] = $previous[$key];
                            continue;
                        }
                        if (! $this->option('execute')) {
                            $report['files'][] = ['key' => $key, 'bytes' => $size];

                            continue;
                        }
                        $exists = $disk->exists($key);
                        if (! $exists) {
                            $client->putObject(['Bucket' => $bucket, 'Key' => $key, 'SourceFile' => $file->getPathname(),
                                'ContentMD5' => base64_encode(md5_file($file->getPathname(), true)),
                                'ContentType' => mime_content_type($file->getPathname()) ?: 'application/octet-stream',
                                'ServerSideEncryption' => 'AES256', 'Metadata' => ['sha256' => $sha], 'IfNoneMatch' => '*']);
                            $report['copied']++;
                        }
                        $object = $client->getObject(['Bucket' => $bucket, 'Key' => $key]);
                        $hash = hash_init('sha256');
                        $body = $object['Body'];
                        while (! $body->eof()) {
                            hash_update($hash, $body->read(1048576));
                        }
                        $body->close();
                        if ($size !== (int) $object['ContentLength'] || ! hash_equals($sha, hash_final($hash))) {
                            throw new RuntimeException('S3 content does not match local source; no overwrite performed.');
                        }
                        $report['verified']++;
                        $report['bytes'] += $size;
                        $report['files'][] = ['key' => $key, 'bytes' => $size, 'sha256' => $sha, 'verified' => true];
                    } catch (\Throwable $e) {
                        $report['failed']++;
                        $report['files'][] = ['key' => $key, 'error_class' => get_class($e)];
                        $this->warn('Verification failed: '.hash('sha256', $key));
                    }
                    if (($report['verified'] + $report['failed']) % 100 === 0) {
                        $this->line('Verified '.$report['verified'].'; failures '.$report['failed']);
                    }
                }
            }
        }
        if ($this->option('report')) {
            $path = $this->option('report');
            file_put_contents($path, json_encode($report, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
            chmod($path, 0600);
        }
        $this->line(json_encode(array_diff_key($report, ['files' => true])));

        return $report['failed'] ? self::FAILURE : self::SUCCESS;
    }
}
