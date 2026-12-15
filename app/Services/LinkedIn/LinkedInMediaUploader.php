<?php

namespace App\Services\LinkedIn;

use App\Models\LinkedInMedia;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Sends a stored file to LinkedIn (Images, Videos and Documents APIs) and tracks its processing.
 * A media URN belongs to one owner (person or page), so a changed destination means a new upload.
 * Uploading again is always safe: nothing is visible on LinkedIn until the post itself is created.
 */
class LinkedInMediaUploader
{
    private const ENDPOINTS = ['image' => 'images', 'video' => 'videos', 'document' => 'documents'];

    public function __construct(private readonly LinkedInClient $client) {}

    /** @return string 'available' when the media can be used in a post, 'processing' while LinkedIn still works on it */
    public function prepare(LinkedInMedia $media, string $owner, string $token): string
    {
        if ($media->linkedin_urn && $media->owner_urn === $owner && $media->upload_status === 'available') {
            return 'available';
        }
        if (! ($media->linkedin_urn && $media->owner_urn === $owner && $media->upload_status === 'processing')) {
            $this->upload($media, $owner, $token);
        }

        return $this->checkProcessing($media, $token);
    }

    public function upload(LinkedInMedia $media, string $owner, string $token): void
    {
        $file = $this->localFile($media);
        $size = (int) filesize($file);
        // Re-check the stored bytes, not the size the browser reported: an empty or cut-off file is never sent.
        $minBytes = (int) config('linkedin.media.'.$media->kind.'.min_kb', 0) * 1024;
        if ($size < max(1, $minBytes) || $size > (int) config('linkedin.media.'.$media->kind.'.max_kb') * 1024) {
            $media->update(['upload_status' => 'failed', 'error' => 'The stored file is empty, damaged or outside LinkedIn\'s size limits. Upload it again.']);

            throw new LinkedInApiException('"'.$media->original_name.'" is empty, damaged or outside LinkedIn\'s size limits. Remove it and upload it again.', 'LINKEDIN_MEDIA_MISSING');
        }
        $media->update(['upload_status' => 'uploading', 'upload_started_at' => now(), 'owner_urn' => $owner, 'linkedin_urn' => null, 'error' => null]);
        $endpoint = self::ENDPOINTS[$media->kind] ?? throw new RuntimeException('Unsupported media type.');
        $request = ['owner' => $owner];
        if ($media->kind === 'video') {
            $request += ['fileSizeBytes' => $size, 'uploadCaptions' => false, 'uploadThumbnail' => false];
        }
        $value = $this->client->send(fn () => $this->client->rest($token)->post($this->client->url('/rest/'.$endpoint.'?action=initializeUpload'), ['initializeUploadRequest' => $request]),
            action: 'the '.$media->kind.' upload')->json('value', []);
        $urn = $value[$media->kind] ?? null;
        if (! is_string($urn) || ! str_starts_with($urn, 'urn:li:'.$media->kind.':')) {
            throw new LinkedInApiException('LinkedIn did not start the '.$media->kind.' upload. Try again.', 'LINKEDIN_UPLOAD_INIT');
        }

        if ($media->kind === 'video') {
            $this->uploadVideoParts($file, $value, $urn, $token);
        } else {
            $this->putBytes((string) ($value['uploadUrl'] ?? ''), $token, file_get_contents($file), 'the '.$media->kind.' upload');
        }
        $media->update(['linkedin_urn' => $urn, 'upload_status' => 'processing']);
    }

    /** Asks LinkedIn whether the media finished processing. */
    public function checkProcessing(LinkedInMedia $media, string $token): string
    {
        $endpoint = self::ENDPOINTS[$media->kind];
        try {
            $status = $this->client->send(fn () => $this->client->rest($token)->get($this->client->url('/rest/'.$endpoint.'/'.rawurlencode((string) $media->linkedin_urn))),
                action: 'the '.$media->kind.' status check')->json('status');
        } catch (LinkedInApiException $e) {
            // Some apps may not read media status with w_member_social alone (Images API). Give LinkedIn a short
            // processing window, then continue: the Posts API itself rejects media that is not ready.
            if ($e->status === 403) {
                $ready = $media->kind === 'image' || ($media->upload_started_at && $media->upload_started_at->lt(now()->subMinutes(2)));
                $media->update(['upload_status' => $ready ? 'available' : 'processing']);

                return $ready ? 'available' : 'processing';
            }
            throw $e;
        }
        if ($status === 'AVAILABLE') {
            $media->update(['upload_status' => 'available']);

            return 'available';
        }
        if ($status === 'PROCESSING_FAILED') {
            $media->update(['upload_status' => 'failed', 'error' => 'LinkedIn could not process this '.$media->kind.'.']);
            throw new LinkedInApiException('LinkedIn could not process the '.$media->kind.' "'.($media->original_name ?: 'file').'". Replace it and try again.', 'LINKEDIN_MEDIA_FAILED');
        }
        $limit = (int) config('linkedin.media.processing_timeout_minutes', 30);
        if ($media->upload_started_at && $media->upload_started_at->lt(now()->subMinutes($limit))) {
            $media->update(['upload_status' => 'failed', 'error' => 'LinkedIn processing took longer than '.$limit.' minutes.']);
            throw new LinkedInApiException('LinkedIn is still processing the '.$media->kind.' after '.$limit.' minutes. Retry the post to upload it again.', 'LINKEDIN_MEDIA_TIMEOUT');
        }
        if ($status === 'WAITING_UPLOAD') {
            // The bytes did not arrive: start again on the next attempt.
            $media->update(['upload_status' => 'pending', 'linkedin_urn' => null]);
        }

        return 'processing';
    }

    /** Video: 4 MB parts as LinkedIn assigns them, then finalize with the ETags in the same order. */
    private function uploadVideoParts(string $file, array $value, string $urn, string $token): void
    {
        $parts = $value['uploadInstructions'] ?? [];
        if (! is_array($parts) || ! $parts) {
            throw new LinkedInApiException('LinkedIn did not return upload instructions for the video.', 'LINKEDIN_UPLOAD_INIT');
        }
        $etags = [];
        $stream = fopen($file, 'rb');
        try {
            foreach ($parts as $part) {
                $first = (int) ($part['firstByte'] ?? -1);
                $last = (int) ($part['lastByte'] ?? -1);
                if ($first < 0 || $last < $first) {
                    throw new LinkedInApiException('LinkedIn sent an invalid video upload range.', 'LINKEDIN_UPLOAD_INIT');
                }
                fseek($stream, $first);
                // LinkedIn's documented part upload sends only the bytes: each part URL is already signed.
                $etag = $this->putBytes((string) ($part['uploadUrl'] ?? ''), null, (string) fread($stream, $last - $first + 1), 'a video part upload');
                if (! $etag) {
                    throw new LinkedInApiException('LinkedIn did not confirm a video part. Try again.', 'LINKEDIN_UPLOAD_PART');
                }
                $etags[] = $etag;
            }
        } finally {
            fclose($stream);
        }
        $this->client->send(fn () => $this->client->rest($token)->post($this->client->url('/rest/videos?action=finalizeUpload'), ['finalizeUploadRequest' => [
            'video' => $urn, 'uploadToken' => (string) ($value['uploadToken'] ?? ''), 'uploadedPartIds' => $etags,
        ]]), action: 'finishing the video upload');
    }

    /** File bytes only ever go to an https upload URL on a LinkedIn host (no SSRF through a crafted response). */
    private function putBytes(string $url, ?string $token, string $bytes, string $action): ?string
    {
        if (! LinkedInClient::isLinkedInUploadUrl($url)) {
            throw new LinkedInApiException('LinkedIn returned an upload address that is not on LinkedIn. Upload stopped.', 'LINKEDIN_UPLOAD_URL');
        }
        $response = $this->client->send(fn () => ($token ? Http::withToken($token) : Http::withHeaders([]))->withOptions(['allow_redirects' => false])->connectTimeout(15)->timeout(300)
            ->withBody($bytes, 'application/octet-stream')->put($url), action: $action);

        return $response->header('ETag') ?: $response->header('etag') ?: null;
    }

    /** The stored file, checked to be inside its disk (no path tricks). */
    public function localFile(LinkedInMedia $media): string
    {
        if (! in_array($media->disk, ['local', 'public'], true)) {
            throw new RuntimeException('Unknown storage disk.');
        }
        $root = realpath(Storage::disk($media->disk)->path(''));
        $file = realpath(Storage::disk($media->disk)->path($media->path));
        if (! $root || ! $file || ! str_starts_with($file, rtrim($root, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR) || ! is_file($file)) {
            throw new LinkedInApiException('The file "'.($media->original_name ?: 'attachment').'" is no longer available. Upload it again.', 'LINKEDIN_MEDIA_MISSING');
        }

        return $file;
    }
}
