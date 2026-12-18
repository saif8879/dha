<?php

namespace App\Services\Social;

use App\Models\SocialMedia;
use App\Models\SocialPost;
use App\Services\AI\Video\Mp4Inspector;
use App\Services\Storage\MediaS3Adapter;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

/**
 * Photos and videos for Instagram and Threads. Files are stored privately, and Meta downloads them through
 * short-lived signed URLs.
 */
class SocialMediaService
{
    public const DISK = 'local';

    private const IMAGE_MIMES = ['image/jpeg', 'image/png'];

    private const VIDEO_MIMES = ['video/mp4', 'video/quicktime'];

    /** Largest file read fully into memory to measure a video's length; bigger files are left for Meta to check. */
    private const PROBE_MAX_BYTES = 150 * 1024 * 1024;

    public function store(SocialPost $post, UploadedFile $file, int $userId, string $role = 'item', ?string $publicId = null): SocialMedia
    {
        $mime = (string) $file->getMimeType();
        $kind = in_array($mime, self::IMAGE_MIMES, true) ? 'image' : (in_array($mime, self::VIDEO_MIMES, true) ? 'video' : null);
        if (! $kind) {
            throw ValidationException::withMessages(['file' => 'Only JPEG or PNG photos and MP4 or MOV videos can be posted.']);
        }
        if ($role === 'cover' && $mime !== 'image/jpeg') {
            throw ValidationException::withMessages(['file' => 'A Reel cover must be a JPEG photo.']);
        }
        $maxKb = $kind === 'image' ? 8 * 1024 : 1024 * 1024;
        if ($file->getSize() > $maxKb * 1024) {
            throw ValidationException::withMessages(['file' => $kind === 'image' ? 'Photos can be at most 8 MB.' : 'Videos can be at most 1 GB.']);
        }
        $width = $height = $duration = null;
        if ($kind === 'image') {
            $size = @getimagesize($file->getRealPath());
            if (! $size) {
                throw ValidationException::withMessages(['file' => 'This photo could not be read. Save it again as JPEG and upload it.']);
            }
            [$width, $height] = $size;
        } elseif ($file->getSize() <= $this->videoProbeBudget()) {
            $probe = Mp4Inspector::probe((string) file_get_contents($file->getRealPath()));
            if ($probe) {
                $duration = (float) $probe['format']['duration'];
                $video = collect($probe['streams'])->firstWhere('codec_type', 'video');
                $width = $video['width'] ?? null;
                $height = $video['height'] ?? null;
            }
        }
        $extension = match ($mime) {
            'image/jpeg' => 'jpg', 'image/png' => 'png', 'video/quicktime' => 'mov', default => 'mp4'
        };
        $path = $file->storeAs('social/'.$post->business_id.'/'.$post->public_id, Str::ulid().'.'.$extension, self::DISK);
        if ($path === false) {
            throw new RuntimeException('Could not save the uploaded media.');
        }

        try {
            return SocialMedia::create([
                'public_id' => $publicId ?? (string) Str::ulid(), 'business_id' => $post->business_id, 'post_id' => $post->id, 'uploaded_by' => $userId,
                'kind' => $kind, 'role' => $role, 'disk' => self::DISK, 'path' => $path,
                'original_name' => Str::limit(preg_replace('/[^\pL\pN ._-]/u', '', $file->getClientOriginalName()) ?: 'file', 190, ''),
                'mime' => $mime, 'size_bytes' => (int) $file->getSize(), 'width' => $width, 'height' => $height, 'duration_seconds' => $duration,
                'sort_order' => (int) SocialMedia::where('post_id', $post->id)->max('sort_order') + 1,
            ]);
        } catch (Throwable $e) {
            Storage::disk(self::DISK)->delete($path);

            throw $e;
        }
    }

    private function videoProbeBudget(): int
    {
        $memoryLimit = ini_parse_quantity((string) ini_get('memory_limit'));
        if ($memoryLimit <= 0) {
            return self::PROBE_MAX_BYTES;
        }

        // Leave room for the request, the file buffer, and the parser's copies.
        return max(0, min(self::PROBE_MAX_BYTES, intdiv($memoryLimit - memory_get_usage(true), 2)));
    }

    /** The link Meta downloads the file from. Signed and short-lived; it only serves this one file. */
    public function publicUrl(SocialMedia $media, bool $forInstagramFeed = false): string
    {
        $expiresAt = now()->addMinutes((int) config('instagram.media_link_minutes', 120));
        $parameters = ['media' => $media->public_id];
        if ($forInstagramFeed) {
            $disk = Storage::disk($media->disk);
            if ($disk instanceof MediaS3Adapter) {
                $path = $this->prepareInstagramFeedPhoto($media, $disk);

                return $disk->temporaryUrl($path, $expiresAt, ['ResponseContentType' => 'image/jpeg']);
            }
            if (InstagramFeedPhoto::needsConversion($media)) {
                $parameters['instagram_feed'] = '1';
            }
        }

        return URL::temporarySignedRoute('social.media.public', $expiresAt, $parameters);
    }

    private function prepareInstagramFeedPhoto(SocialMedia $media, MediaS3Adapter $disk): string
    {
        $needsConversion = InstagramFeedPhoto::needsConversion($media);
        $path = $needsConversion ? $media->path.'.instagram-feed.jpg' : $media->path;
        if ($disk->fileExists($path)) {
            return $path;
        }
        if (! $needsConversion || ! $disk->fileExists($media->path)) {
            throw new SocialApiException('The original Instagram photo is missing. Upload it again.', 'SOCIAL_MEDIA_MISSING');
        }
        $jpeg = InstagramFeedPhoto::jpeg($disk->path($media->path));
        if ($jpeg === null) {
            throw new SocialApiException('Could not prepare the Instagram photo. Save it as a JPEG and upload it again.', 'INSTAGRAM_PHOTO_CONVERSION_FAILED');
        }
        if (! $disk->put($path, $jpeg, ['ContentType' => 'image/jpeg', 'visibility' => 'private'])) {
            throw new SocialApiException('Could not save the Instagram photo for publishing. It will be tried again.', 'SOCIAL_MEDIA_STORAGE_ERROR', retryable: true);
        }

        return $path;
    }

    public function delete(SocialMedia $media): void
    {
        $disk = Storage::disk($media->disk);
        if ($disk instanceof MediaS3Adapter && $media->kind === 'image' && InstagramFeedPhoto::needsConversion($media)) {
            $disk->delete($media->path.'.instagram-feed.jpg');
        }
        $disk->delete($media->path);
        $media->delete();
    }

    /**
     * Checks the post's files against one destination's format and the documented limits.
     *
     * @return array<int, string> problems in plain words; empty when it can be published
     */
    public function problems(SocialPost $post, string $provider, string $format, ?string $caption, array $options = []): array
    {
        $items = $post->media->where('role', 'item')->values();
        $images = $items->where('kind', 'image');
        $videos = $items->where('kind', 'video');
        $problems = [];
        $caption = (string) $caption;

        if ($provider === 'facebook') {
            $link = $options['link_attachment'] ?? data_get($post->metadata, 'link_attachment');
            if (mb_strlen($caption) > config('facebook.caption_max')) {
                $problems[] = 'The Facebook caption is longer than '.config('facebook.caption_max').' characters.';
            }
            $photoMax = (int) config('facebook.photo_max');
            match ($format) {
                'text' => $items->isNotEmpty() ? $problems[] = 'A Facebook text or link post cannot include uploaded media.' : null,
                'image' => $items->count() !== 1 || $images->count() !== 1 ? $problems[] = 'A Facebook photo post needs exactly one photo.' : null,
                'carousel' => $images->count() !== $items->count() || $images->count() < 2 || $images->count() > $photoMax
                    ? $problems[] = 'A Facebook multi-photo post needs 2 to '.$photoMax.' photos.' : null,
                'video' => $items->count() !== 1 || $videos->count() !== 1 ? $problems[] = 'A Facebook video post needs exactly one video.' : null,
                default => $problems[] = 'Unknown Facebook format.',
            };
            if ($format === 'text' && trim($caption) === '' && blank($link)) {
                $problems[] = 'Write text or add a link for the Facebook post.';
            }

            return $problems;
        }

        if ($provider === 'instagram') {
            if (mb_strlen($caption) > (int) config('instagram.caption_max')) {
                $problems[] = 'The Instagram caption is longer than '.config('instagram.caption_max').' characters.';
            }
            if (preg_match_all('/(^|\s)#[\pL\pN_]+/u', $caption) > (int) config('instagram.hashtags_max')) {
                $problems[] = 'Instagram allows at most '.config('instagram.hashtags_max').' hashtags.';
            }
            if (preg_match_all('/(^|\s)@[\w.]+/u', $caption) > (int) config('instagram.mentions_max')) {
                $problems[] = 'Instagram allows at most '.config('instagram.mentions_max').' @mentions.';
            }
            $isFeed = in_array($format, ['image', 'carousel'], true);
            match ($format) {
                'image' => $items->count() !== 1 || $images->count() !== 1 ? $problems[] = 'An Instagram photo post needs exactly one photo.' : null,
                'carousel' => $items->count() < 2 || $items->count() > (int) config('instagram.carousel_max') ? $problems[] = 'An Instagram carousel needs 2 to '.config('instagram.carousel_max').' photos or videos.' : null,
                'reel' => $videos->count() !== 1 || $items->count() !== 1 ? $problems[] = 'A Reel needs exactly one video.' : null,
                'story' => $items->count() !== 1 ? $problems[] = 'A story needs exactly one photo or video.' : null,
                default => $problems[] = 'Unknown Instagram format.',
            };
            foreach ($images as $m) {
                if ($isFeed && InstagramFeedPhoto::canConvert($m)) {
                    continue;
                }
                if ($m->mime !== 'image/jpeg') {
                    $problems[] = $m->original_name.': Instagram accepts JPEG photos only. Save it as JPEG.';
                }
                if ($format !== 'story' && ! InstagramFeedPhoto::ratioIsSupported($m)) {
                    $problems[] = $m->original_name.': feed photos must be between 4:5 (portrait) and 1.91:1 (landscape).';
                }
                if ($format !== 'story' && ! InstagramFeedPhoto::widthIsSupported($m)) {
                    $problems[] = $m->original_name.': feed photos must be 320 to 1440 pixels wide.';
                }
            }
            foreach ($videos as $m) {
                $limits = $format === 'story' ? config('instagram.media.story_video') : config('instagram.media.reel');
                if ($m->size_bytes > $limits['max_kb'] * 1024) {
                    $problems[] = $m->original_name.': too large for Instagram ('.round($limits['max_kb'] / 1024).' MB at most).';
                }
                if ($m->duration_seconds !== null && ($m->duration_seconds < $limits['min_seconds'] || $m->duration_seconds > $limits['max_seconds'])) {
                    $problems[] = $m->original_name.': must be '.$limits['min_seconds'].' seconds to '.($limits['max_seconds'] >= 120 ? ($limits['max_seconds'] / 60).' minutes' : $limits['max_seconds'].' seconds').' long.';
                }
            }
            if ($format === 'carousel' && $videos->contains(fn ($m) => $m->duration_seconds !== null && $m->duration_seconds > 60)) {
                $problems[] = 'Videos inside a carousel can be at most 60 seconds.';
            }
            if ($post->media->where('role', 'cover')->isNotEmpty() && $format !== 'reel') {
                $problems[] = 'A cover photo can only be used with a Reel.';
            }
        } else {
            $max = (int) config('threads.text_max');
            foreach ($this->threadParts($caption, $post) as $i => $part) {
                if (mb_strlen($part) > $max) {
                    $problems[] = 'Threads part '.($i + 1).' is longer than '.$max.' characters.';
                }
            }
            match ($format) {
                'text' => $items->isNotEmpty() ? $problems[] = 'A text thread cannot have photos or videos. Choose Image, Video or Carousel.' : (trim($caption) === '' ? $problems[] = 'Write the text of the thread.' : null),
                'image' => $items->count() !== 1 || $images->count() !== 1 ? $problems[] = 'A Threads image post needs exactly one photo.' : null,
                'video' => $items->count() !== 1 || $videos->count() !== 1 ? $problems[] = 'A Threads video post needs exactly one video.' : null,
                'carousel' => $items->count() < 2 || $items->count() > (int) config('threads.carousel_max') ? $problems[] = 'A Threads carousel needs 2 to '.config('threads.carousel_max').' photos or videos.' : null,
                default => $problems[] = 'Unknown Threads format.',
            };
            foreach ($videos as $m) {
                if ($m->size_bytes > config('threads.media.video.max_kb') * 1024) {
                    $problems[] = $m->original_name.': Threads videos can be at most 1 GB.';
                }
                if ($m->duration_seconds !== null && $m->duration_seconds > (int) config('threads.media.video.max_seconds')) {
                    $problems[] = $m->original_name.': Threads videos can be at most 5 minutes long.';
                }
            }
            foreach ($images as $m) {
                if ($m->width && $m->width < 320) {
                    $problems[] = $m->original_name.': Threads photos must be at least 320 pixels wide.';
                }
            }
        }

        return array_values(array_unique($problems));
    }

    /** A multi-post thread: the first part is the main post, each further part replies to the one before. */
    public function threadParts(string $caption, SocialPost $post): array
    {
        $extra = array_values(array_filter(array_map('trim', (array) data_get($post->metadata, 'thread_parts', [])), 'strlen'));

        return array_merge([$caption], array_slice($extra, 0, (int) config('threads.thread_max_parts') - 1));
    }
}
