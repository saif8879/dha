<?php

namespace App\Services\Social;

use App\Models\SocialMedia;
use App\Models\SocialPost;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use RuntimeException;

final class SocialVideoUpload
{
    public const MAX_KB = 1024 * 1024;

    public const CHUNK_KB = 16 * 1024;

    private const STAGING = 'social-video-uploads';

    /** @return array{received: int, media?: SocialMedia} */
    public function receive(SocialPost $post, int $userId, string $id, array $chunk, callable $attach): array
    {
        $folder = self::STAGING."/{$post->business_id}/{$post->id}/{$userId}";

        return Cache::lock($folder, 180)->block(5, function () use ($post, $userId, $id, $chunk, $attach, $folder) {
            $disk = Storage::disk(SocialMediaService::DISK);
            $part = $folder.'/'.$id.'.part';
            $existing = SocialMedia::where('post_id', $post->id)->where('uploaded_by', $userId)->where('public_id', $id)->first();
            if ($existing) {
                $disk->delete($part);

                return ['received' => $existing->size_bytes, 'media' => $existing];
            }

            $offset = (int) $chunk['offset'];
            $total = (int) $chunk['size'];
            $length = $chunk['chunk']->getSize();
            $received = $disk->exists($part) ? $disk->size($part) : 0;
            if ($length < 1 || $offset + $length > $total || $received > $total
                || $offset > $received || ($offset < $received && $offset + $length > $received)) {
                throw ValidationException::withMessages(['file' => 'This video upload is out of sequence. Select the file again to restart.']);
            }

            if ($received === 0) {
                $disk->delete(array_diff($disk->files($folder), [$part]));
                $disk->makeDirectory($folder);
            }
            if ($offset === $received) {
                $this->append($disk->path($part), $chunk['chunk'], $received, $length);
                $received += $length;
            }
            if ($received < $total) {
                return ['received' => $received];
            }

            $video = new UploadedFile($disk->path($part), $chunk['name'], null, null, true);
            try {
                Validator::make(['file' => $video], ['file' => 'required|file|max:'.self::MAX_KB.'|mimetypes:video/mp4,video/quicktime'])->validate();
                $media = $attach($video, $id);
            } catch (ValidationException $e) {
                $disk->delete($part);

                throw $e;
            }
            $disk->delete($part);

            return ['received' => $received, 'media' => $media];
        });
    }

    private function append(string $path, UploadedFile $chunk, int $offset, int $length): void
    {
        $input = @fopen($chunk->getPathname(), 'rb');
        if ($input === false) {
            throw new RuntimeException('Could not read the video upload part.');
        }
        try {
            $output = @fopen($path, 'c+b');
            if ($output === false) {
                throw new RuntimeException('Could not open storage for the video upload.');
            }
            try {
                if (fseek($output, $offset) !== 0 || stream_copy_to_stream($input, $output, $length) !== $length || ! fflush($output)) {
                    ftruncate($output, $offset);
                    throw new RuntimeException('Could not save the video upload part.');
                }
            } finally {
                fclose($output);
            }
        } finally {
            fclose($input);
        }
        clearstatcache(true, $path);
    }

    public function prune(): void
    {
        $disk = Storage::disk(SocialMediaService::DISK);
        $cutoff = now()->subDay()->getTimestamp();
        foreach ($disk->allFiles(self::STAGING) as $part) {
            Cache::lock(dirname($part), 60)->get(function () use ($disk, $part, $cutoff) {
                if ($disk->exists($part) && $disk->lastModified($part) < $cutoff) {
                    $disk->delete($part);
                }
            });
        }
    }
}
