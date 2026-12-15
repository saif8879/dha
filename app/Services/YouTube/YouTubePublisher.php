<?php

namespace App\Services\YouTube;

use App\Models\GeneratedAsset;
use App\Models\YouTubeConnection;
use App\Models\YouTubePost;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

class YouTubePublisher
{
    public function client(YouTubeConnection $connection)
    {
        if (! $connection->expires_at || $connection->expires_at->lte(now()->addMinute())) {
            $token = Http::asForm()->timeout(20)->post('https://oauth2.googleapis.com/token', [
                'client_id' => config('youtube.client_id'), 'client_secret' => config('youtube.client_secret'),
                'refresh_token' => $connection->refresh_token, 'grant_type' => 'refresh_token',
            ])->throw()->json();
            $connection->update(['access_token' => $token['access_token'], 'expires_at' => now()->addSeconds($token['expires_in'] ?? 3600)]);
        }

        return Http::withToken($connection->access_token)->acceptJson()->connectTimeout(15)->timeout(60);
    }

    public function upload(YouTubePost $post, YouTubeConnection $connection): void
    {
        $asset = GeneratedAsset::whereKey($post->asset_id)->where('business_id', $post->business_id)->where('asset_type', 'video')->where('status', 'ready')->firstOrFail();
        $root = realpath(Storage::disk('public')->path(''));
        $file = realpath(Storage::disk('public')->path($asset->file_path));
        if (! $root || ! $file || ! str_starts_with($file, $root.DIRECTORY_SEPARATOR) || ! is_file($file)) {
            throw new \RuntimeException('Original generated video file is unavailable.');
        }
        $size = filesize($file);
        if (! $size || $size > 200 * 1024 * 1024) {
            throw new \RuntimeException('Video must be smaller than 200 MB.');
        }
        // Laravel appends headers on reuse. Clone the authenticated request for each upload step.
        $client = $this->client($connection);
        if (! $post->upload_session) {
            if ($post->publish_at && $post->publish_at->lte(now())) {
                throw new \RuntimeException('Scheduled time has passed. Create a new schedule.');
            }
            $status = ['privacyStatus' => $post->publish_at ? 'private' : $post->privacy_status, 'selfDeclaredMadeForKids' => $post->made_for_kids, 'containsSyntheticMedia' => true];
            if ($post->publish_at) {
                $status['publishAt'] = $post->publish_at->toIso8601String();
            }
            $response = (clone $client)->withHeaders(['X-Upload-Content-Type' => 'video/mp4', 'X-Upload-Content-Length' => (string) $size])
                ->post('https://www.googleapis.com/upload/youtube/v3/videos?uploadType=resumable&part=snippet,status', [
                    'snippet' => ['title' => $post->title, 'description' => $post->description], 'status' => $status,
                ])->throw();
            $session = $response->header('Location');
            if (parse_url($session, PHP_URL_SCHEME) !== 'https' || parse_url($session, PHP_URL_HOST) !== 'www.googleapis.com') {
                throw new \RuntimeException('Invalid YouTube upload session.');
            }
            $post->update(['upload_session' => $session]);
            $offset = 0;
        } else {
            // Query the existing session after an ambiguous response; never blindly create another video.
            $response = (clone $client)->withOptions(['allow_redirects' => false])
                ->withHeaders(['Content-Range' => 'bytes */'.$size])
                ->withBody('', 'video/mp4')->put($post->upload_session);
            if ($response->successful() && $response->json('id')) {
                $this->complete($post, $response->json());

                return;
            }
            if ($response->status() !== 308) {
                $response->throw();
            }
            if ($response->status() !== 308) {
                throw new \RuntimeException('YouTube upload status could not be verified.');
            }
            $offset = $this->nextOffset($response->header('Range'));
        }
        $stream = fopen($file, 'rb');
        try {
            fseek($stream, $offset);
            while ($offset < $size) {
                if ($connection->fresh()?->status !== 'connected' || $connection->fresh()?->channel_id !== $post->channel_id) {
                    throw new \RuntimeException('YouTube channel disconnected or changed.');
                }
                $bytes = fread($stream, min(8 * 1024 * 1024, $size - $offset));
                $end = $offset + strlen($bytes) - 1;
                $response = (clone $client)->withOptions(['allow_redirects' => false])
                    ->withHeaders(['Content-Range' => "bytes {$offset}-{$end}/{$size}"])
                    ->withBody($bytes, 'video/mp4')->put($post->upload_session);
                if ($response->successful() && $response->json('id')) {
                    $this->complete($post, $response->json());

                    return;
                }
                if ($response->status() !== 308) {
                    $response->throw();
                }
                $next = $this->nextOffset($response->header('Range'));
                if ($next <= $offset) {
                    throw new \RuntimeException('Upload did not advance. Retry this existing upload.');
                }
                $offset = $next;
                fseek($stream, $offset);
            }
            throw new \RuntimeException('Waiting for YouTube upload confirmation. Retry to check the existing upload.');
        } finally {
            fclose($stream);
        }
    }

    private function nextOffset(?string $range): int
    {
        return preg_match('/bytes=0-(\d+)/', $range ?? '', $m) ? (int) $m[1] + 1 : 0;
    }

    private function complete(YouTubePost $post, array $video): void
    {
        $actual = data_get($video, 'status.privacyStatus');
        $scheduled = $post->publish_at && data_get($video, 'status.publishAt');
        $post->update(['youtube_video_id' => $video['id'], 'status' => $scheduled ? 'scheduled' : ($actual === 'private' ? 'uploaded_private' : 'uploaded'),
            'error_message' => ! $scheduled && ($post->publish_at || ($actual === 'private' && $post->privacy_status !== 'private'))
                ? 'YouTube kept this upload private. Check Google project verification and the video in YouTube Studio.' : null]);
    }
}
