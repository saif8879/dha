<?php

namespace App\Services\Social;

use App\Models\SocialConnection;
use App\Models\SocialPost;
use App\Models\SocialPostDestination;
use App\Models\SocialPublishAttempt;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Publishes one destination in small steps and saves progress after each Meta call, so a restart continues
 * where it stopped. Both APIs work the same way: create a media container, wait until Meta has processed it,
 * then publish it.
 *
 * Never twice: a container can be published only once. If the publish call gets no answer, the next step asks
 * Meta for the container's status first: Instagram "PUBLISHED" -> find the post; "FINISHED" -> safe to publish;
 * Threads returns the existing post when an already published container is published again. When the answer
 * stays unknown, the destination goes to "verification_required" for a person to check.
 */
class SocialPublisher
{
    public const MAX_ATTEMPTS = 5;

    private const BACKOFF = [60, 300, 900, 1800, 3600];

    public function __construct(
        private readonly MetaGraphClient $client,
        private readonly SocialMediaService $media,
        private readonly SocialPostService $posts,
        private readonly SocialEntitlements $entitlements,
        private readonly SocialOAuthService $oauth,
    ) {}

    /** @return int|null seconds until the next step, or null when nothing more is to be done */
    public function run(int $destinationId): ?int
    {
        $destination = SocialPostDestination::with(['post.media', 'connection'])->find($destinationId);
        if (! $destination || ! in_array($destination->status, ['queued', 'processing', 'publishing'], true)) {
            return null;
        }
        $post = $destination->post;
        try {
            $delay = match ($destination->provider) {
                'instagram' => $this->instagram($destination, $post),
                'threads' => $this->threads($destination, $post),
                'facebook' => $this->facebook($destination, $post),
            };
            $destination->forceFill(['next_attempt_at' => $delay ? now()->addSeconds($delay) : null])->save();
        } catch (SocialApiException $e) {
            $delay = $this->handleFailure($destination, $e);
        } catch (ValidationException $e) {
            $this->fail($destination, 'BLOCKED', (string) collect($e->errors())->flatten()->first());
            $delay = null;
        }
        $this->posts->rollup($post->fresh());
        if (in_array($destination->fresh()->status, ['published', 'failed', 'verification_required'], true)) {
            $this->notify($destination->fresh(), $post->fresh());
        }

        return $delay;
    }

    private function facebook(SocialPostDestination $d, SocialPost $post): ?int
    {
        if ($d->publish_requested_at && ! $d->container_id) {
            $this->verification($d, 'Facebook may have published this post. Check the Page before trying again.');

            return null;
        }
        $c = $this->usableConnection($d);
        if ($d->container_id && $d->format === 'video') {
            return $this->facebookVideoStatus($d, $c);
        }
        if (! SocialOAuthService::configured('facebook')) {
            throw new SocialApiException(SocialOAuthService::notReadyMessage('facebook'), 'SOCIAL_NOT_CONFIGURED');
        }
        $this->preflight($d, $post);
        $url = $this->client->url('facebook', $c->provider_user_id.'/feed');
        $caption = $d->caption ?? $post->caption ?? '';
        $items = $post->media->where('role', 'item')->values();
        $params = ['message' => $caption];
        if ($d->format === 'text') {
            $link = data_get($d->options, 'link_attachment') ?? data_get($post->metadata, 'link_attachment');
            $params = array_filter($params + ['link' => $link], fn ($value) => filled($value));
        } elseif ($d->format === 'image') {
            $url = $this->client->url('facebook', $c->provider_user_id.'/photos');
            $params = ['url' => $this->media->publicUrl($items[0]), 'caption' => $caption];
        } elseif ($d->format === 'carousel') {
            $photos = (array) $d->child_container_ids;
            foreach ($items as $index => $item) {
                if (! isset($photos[$index])) {
                    $photos[$index] = $this->createContainer('facebook', $c, $c->provider_user_id.'/photos', [
                        'url' => $this->media->publicUrl($item), 'published' => 'false',
                    ], $d, 'photo');
                    $d->forceFill(['child_container_ids' => $photos])->save();
                }
                $params['attached_media['.$index.']'] = json_encode(['media_fbid' => $photos[$index]], JSON_THROW_ON_ERROR);
            }
        } elseif ($d->format === 'video') {
            $url = 'https://graph-video.facebook.com/'.config('facebook.graph_version').'/'.$c->provider_user_id.'/videos';
            $params = ['file_url' => $this->media->publicUrl($items[0]), 'description' => $caption, 'published' => 'true'];
        }

        // Claim before sending a non-idempotent request. A crash after this point requires a Page check.
        if (! SocialPostDestination::whereKey($d->id)->whereIn('status', ['queued', 'processing', 'publishing'])
            ->whereNull('publish_requested_at')->update(['status' => 'publishing', 'publish_requested_at' => now()])) {
            return null;
        }
        $d->refresh();
        try {
            $response = $this->client->send('facebook', fn () => $this->client->request($c->access_token)->asForm()->post($url, $params),
                creates: true, action: 'publishing the Page post');
        } catch (SocialApiException $e) {
            if (! $e->uncertain) {
                $d->forceFill(['publish_requested_at' => null])->save();
            }
            throw $e;
        }
        $id = (string) ($response->json('post_id') ?: $response->json('id'));
        if ($id !== '' && $d->format === 'video') {
            $d->forceFill(['container_id' => $id, 'container_created_at' => now()])->save();

            return 30;
        }

        return $this->markPublished($d, $c, $id, $id === '' ? null : $this->facebookPermalink($c, $id));
    }

    private function facebookVideoStatus(SocialPostDestination $d, SocialConnection $c): ?int
    {
        $data = $this->client->send('facebook', fn () => $this->client->request($c->access_token)
            ->get($this->client->url('facebook', $d->container_id), ['fields' => 'status,permalink_url']),
            action: 'checking the Page video')->json();
        $phase = data_get($data, 'status.publishing_phase.publish_status');
        if ($phase === 'published' ||
            ($phase === null && data_get($data, 'status.video_status') === 'ready' && filled($data['permalink_url'] ?? null))) {
            return $this->markPublished($d, $c, $d->container_id, $this->facebookPermalink($c, $d->container_id, $data['permalink_url'] ?? null, true));
        }
        if (in_array('error', [
            data_get($data, 'status.video_status'),
            data_get($data, 'status.processing_phase.status'),
            data_get($data, 'status.publishing_phase.status'),
            $phase,
        ], true)) {
            return $this->fail($d, 'META_VIDEO_FAILED', 'Facebook could not process the video. Check the file before retrying.');
        }
        if ($d->container_created_at->lt(now()->subMinutes((int) config('facebook.processing_timeout_minutes')))) {
            $this->verification($d, 'Facebook has not confirmed this video. Check the Page before trying again.');

            return null;
        }

        return 60;
    }

    private function facebookPermalink(SocialConnection $c, string $id, ?string $link = null, bool $video = false): string
    {
        $link ??= $video ? null : rescue(fn () => $this->client->send('facebook', fn () => $this->client->request($c->access_token)
            ->get($this->client->url('facebook', $id), ['fields' => 'permalink_url']), action: 'reading the Page post link')->json('permalink_url'), null, false);
        if (is_string($link) && str_starts_with($link, '/') && ! str_starts_with($link, '//')) {
            $link = 'https://www.facebook.com'.$link;
        }

        return is_string($link) && parse_url($link, PHP_URL_SCHEME) === 'https'
            && in_array(parse_url($link, PHP_URL_HOST), ['facebook.com', 'www.facebook.com', 'm.facebook.com'], true)
            ? $link : 'https://www.facebook.com/'.rawurlencode($id);
    }

    // ---- Instagram ---------------------------------------------------------------------------------------

    private function instagram(SocialPostDestination $d, SocialPost $post): ?int
    {
        $c = $this->usableConnection($d);
        if ($d->publish_requested_at && $d->container_id) {
            return $this->instagramReconcile($d, $c, $post);
        }
        if (! $d->container_id) {
            $this->preflight($d, $post);
            $this->instagramContainer($d, $c, $post);

            return $this->instagramStatus($d, $c, $post, true);
        }
        if ($d->container_created_at && $d->container_created_at->lt(now()->subHours(23))) {
            // Containers expire after 24 hours; nothing was published, so start again.
            $d->forceFill(['container_id' => null, 'child_container_ids' => null, 'container_created_at' => null])->save();

            return 5;
        }

        return $this->instagramStatus($d, $c, $post, false);
    }

    private function instagramContainer(SocialPostDestination $d, SocialConnection $c, SocialPost $post): void
    {
        $items = $post->media->where('role', 'item')->values();
        $caption = (string) ($d->caption ?? $post->caption);
        $options = array_merge((array) $post->metadata, (array) $d->options);
        $params = match ($d->format) {
            'image' => array_filter(['image_url' => $this->media->publicUrl($items[0], forInstagramFeed: true), 'caption' => $caption, 'alt_text' => $options['alt_text'] ?? null]),
            'reel' => array_filter([
                'media_type' => 'REELS', 'video_url' => $this->media->publicUrl($items[0]), 'caption' => $caption,
                'share_to_feed' => array_key_exists('share_to_feed', $options) ? ($options['share_to_feed'] ? 'true' : 'false') : null,
                'thumb_offset' => isset($options['thumb_offset']) ? (int) $options['thumb_offset'] : null,
                'cover_url' => ($cover = $post->media->firstWhere('role', 'cover')) ? $this->media->publicUrl($cover) : null,
            ], fn ($v) => $v !== null && $v !== ''),
            'story' => ['media_type' => 'STORIES', $items[0]->kind === 'video' ? 'video_url' : 'image_url' => $this->media->publicUrl($items[0])],
            'carousel' => ['media_type' => 'CAROUSEL', 'caption' => $caption, 'children' => implode(',', $this->instagramChildren($d, $c, $items))],
        };
        $id = $this->createContainer('instagram', $c, 'me/media', $params, $d, 'container');
        $d->forceFill(['container_id' => $id, 'container_created_at' => now(), 'status' => 'processing'])->save();
    }

    /** @return array<int, string> */
    private function instagramChildren(SocialPostDestination $d, SocialConnection $c, $items): array
    {
        $done = (array) $d->child_container_ids;
        foreach ($items as $i => $item) {
            if (isset($done[$i])) {
                continue;
            }
            $params = $item->kind === 'video'
                ? ['media_type' => 'VIDEO', 'video_url' => $this->media->publicUrl($item), 'is_carousel_item' => 'true']
                : ['image_url' => $this->media->publicUrl($item, forInstagramFeed: true), 'is_carousel_item' => 'true'];
            $done[$i] = $this->createContainer('instagram', $c, 'me/media', $params, $d, 'carousel_item');
            $d->forceFill(['child_container_ids' => $done])->save();
        }

        return array_values($done);
    }

    private function instagramStatus(SocialPostDestination $d, SocialConnection $c, SocialPost $post, bool $justCreated): ?int
    {
        foreach (array_values((array) $d->child_container_ids) as $child) {
            $status = $this->containerStatus('instagram', $c, $child);
            if (in_array($status['code'], ['ERROR', 'EXPIRED'], true)) {
                $this->fail($d, 'META_MEDIA_ERROR', 'Instagram could not process one of the carousel files.'.($status['detail'] ? ' Instagram said: '.$status['detail'] : ''));

                return null;
            }
            if ($status['code'] !== 'FINISHED') {
                return $this->waitForProcessing($d, $justCreated);
            }
        }
        $status = $this->containerStatus('instagram', $c, $d->container_id);

        return match ($status['code']) {
            'FINISHED' => $this->instagramPublish($d, $c, $post),
            'PUBLISHED' => $this->instagramReconcile($d->forceFill(['publish_requested_at' => $d->publish_requested_at ?? now()]), $c, $post),
            'ERROR', 'EXPIRED' => $this->fail($d, 'META_MEDIA_ERROR', 'Instagram could not process the file. Check the format and length, then retry.'.($status['detail'] ? ' Instagram said: '.$status['detail'] : '')),
            default => $this->waitForProcessing($d, $justCreated),
        };
    }

    private function instagramPublish(SocialPostDestination $d, SocialConnection $c, SocialPost $post): ?int
    {
        $this->assertDailyLimit($d);
        $d->forceFill(['publish_requested_at' => now(), 'status' => 'publishing'])->save();
        $response = $this->client->send('instagram', fn () => $this->client->request($c->access_token)->asForm()
            ->post($this->client->url('instagram', 'me/media_publish'), ['creation_id' => $d->container_id]), creates: true, action: 'publishing the post');
        $id = (string) $response->json('id');
        $this->log($d, 'publish', 'success', $response->status(), null, ['id' => $id]);

        return $this->markPublished($d, $c, $id);
    }

    /** The publish call may have worked without an answer: ask Instagram before doing anything else. */
    private function instagramReconcile(SocialPostDestination $d, SocialConnection $c, SocialPost $post): ?int
    {
        $status = $this->containerStatus('instagram', $c, $d->container_id);
        if ($status['code'] === 'FINISHED') {
            return $this->instagramPublish($d, $c, $post);
        }
        if (in_array($status['code'], ['ERROR', 'EXPIRED'], true)) {
            return $this->fail($d, 'META_MEDIA_ERROR', 'Instagram did not publish the post (the upload '.strtolower($status['code']).'). Retry to publish it.');
        }
        if ($status['code'] !== 'PUBLISHED') {
            return $this->waitForProcessing($d, false);
        }
        $caption = trim((string) ($d->caption ?? $post->caption));
        $recent = (array) $this->client->send('instagram', fn () => $this->client->request($c->access_token)
            ->get($this->client->url('instagram', 'me/media'), ['fields' => 'id,caption,permalink,timestamp', 'limit' => 15]), action: 'finding the published post')->json('data', []);
        $since = $d->publish_requested_at->copy()->subMinutes(5);
        $match = collect($recent)->first(fn ($m) => isset($m['timestamp']) && now()->parse($m['timestamp'])->gte($since) && trim((string) ($m['caption'] ?? '')) === $caption);
        if ($match) {
            return $this->markPublished($d, $c, (string) $match['id'], $match['permalink'] ?? null);
        }
        $this->verification($d, 'Instagram reports the post as published, but Dhanode could not find it. Check Instagram and confirm.');

        return null;
    }

    // ---- Threads -----------------------------------------------------------------------------------------

    private function threads(SocialPostDestination $d, SocialPost $post): ?int
    {
        $c = $this->usableConnection($d);
        $parts = $this->media->threadParts((string) ($d->caption ?? $post->caption), $post);
        $progress = (array) data_get($d->metadata, 'parts', []);
        if (! $d->container_id && empty($progress)) {
            $this->preflight($d, $post);
        }
        foreach ($parts as $i => $text) {
            if (! empty($progress[$i]['post_id'])) {
                continue;
            }
            if (empty($progress[$i]['container_id'])) {
                $params = $i === 0 ? $this->threadsMainParams($d, $post, $text) : ['media_type' => 'TEXT', 'text' => $text, 'reply_to_id' => $progress[$i - 1]['post_id']];
                if ($i === 0 && $d->format === 'carousel') {
                    $params['children'] = implode(',', $this->threadsChildren($d, $c, $post));
                }
                $progress[$i] = ['container_id' => $this->createContainer('threads', $c, $c->provider_user_id.'/threads', $params, $d, $i === 0 ? 'container' : 'reply_container')];
                $this->saveParts($d, $progress, $i === 0 ? ['container_id' => $progress[0]['container_id'], 'container_created_at' => now(), 'status' => 'processing'] : []);
                if (($params['media_type'] ?? 'TEXT') !== 'TEXT') {
                    // Meta asks to wait about 30 seconds before publishing photos and videos.
                    return 30;
                }
            }
            $status = $this->containerStatus('threads', $c, $progress[$i]['container_id'], 'status,error_message');
            if (in_array($status['code'], ['ERROR', 'EXPIRED'], true)) {
                return $this->fail($d, 'META_MEDIA_ERROR', 'Threads could not process '.($i === 0 ? 'the post' : 'part '.($i + 1)).'.'.($status['detail'] ? ' Threads said: '.$status['detail'] : ''));
            }
            if (! in_array($status['code'], ['FINISHED', 'PUBLISHED'], true)) {
                return $this->waitForProcessing($d, false);
            }
            if ($i === 0) {
                $this->assertDailyLimit($d);
            }
            $this->saveParts($d, $progress, ['publish_requested_at' => $d->publish_requested_at ?? now(), 'status' => 'publishing']);
            // Publishing an already published container returns the same post, so this is safe to repeat.
            $response = $this->client->send('threads', fn () => $this->client->request($c->access_token)->asForm()
                ->post($this->client->url('threads', $c->provider_user_id.'/threads_publish'), ['creation_id' => $progress[$i]['container_id']]), creates: true, action: 'publishing the thread');
            $progress[$i]['post_id'] = (string) $response->json('id');
            $this->log($d, $i === 0 ? 'publish' : 'publish_reply', 'success', $response->status(), null, ['id' => $progress[$i]['post_id']]);
            $this->saveParts($d, $progress, $i === 0 ? ['provider_post_id' => $progress[0]['post_id']] : []);
        }

        return $this->markPublished($d, $c, (string) $progress[0]['post_id']);
    }

    private function threadsMainParams(SocialPostDestination $d, SocialPost $post, string $text): array
    {
        $items = $post->media->where('role', 'item')->values();
        $options = array_merge((array) $post->metadata, (array) $d->options);
        $params = match ($d->format) {
            'text' => ['media_type' => 'TEXT', 'text' => $text, 'link_attachment' => $options['link_attachment'] ?? null],
            'image' => ['media_type' => 'IMAGE', 'image_url' => $this->media->publicUrl($items[0]), 'text' => $text, 'alt_text' => $options['alt_text'] ?? null],
            'video' => ['media_type' => 'VIDEO', 'video_url' => $this->media->publicUrl($items[0]), 'text' => $text, 'alt_text' => $options['alt_text'] ?? null],
            'carousel' => ['media_type' => 'CAROUSEL', 'text' => $text],
        };
        $params['reply_control'] = in_array($options['reply_control'] ?? null, ['everyone', 'accounts_you_follow', 'mentioned_only', 'parent_post_author_only', 'followers_only'], true) ? $options['reply_control'] : null;
        $params['topic_tag'] = isset($options['topic_tag']) ? Str::limit(preg_replace('/[.&]/', '', (string) $options['topic_tag']), 50, '') : null;

        return array_filter($params, fn ($v) => $v !== null && $v !== '');
    }

    /** @return array<int, string> */
    private function threadsChildren(SocialPostDestination $d, SocialConnection $c, SocialPost $post): array
    {
        $done = (array) $d->child_container_ids;
        foreach ($post->media->where('role', 'item')->values() as $i => $item) {
            if (! isset($done[$i])) {
                $done[$i] = $this->createContainer('threads', $c, $c->provider_user_id.'/threads', [
                    'media_type' => $item->kind === 'video' ? 'VIDEO' : 'IMAGE', $item->kind === 'video' ? 'video_url' : 'image_url' => $this->media->publicUrl($item), 'is_carousel_item' => 'true',
                ], $d, 'carousel_item');
                $d->forceFill(['child_container_ids' => $done])->save();
            }
        }

        return array_values($done);
    }

    private function saveParts(SocialPostDestination $d, array $progress, array $extra = []): void
    {
        $d->forceFill(array_merge(['metadata' => array_merge((array) $d->metadata, ['parts' => $progress])], $extra))->save();
    }

    // ---- shared steps ------------------------------------------------------------------------------------

    private function usableConnection(SocialPostDestination $d): SocialConnection
    {
        $c = $d->connection;
        if (! $c || $c->status === 'disconnected') {
            throw new SocialApiException('The account was disconnected, so nothing was published.', 'ACCOUNT_DISCONNECTED');
        }
        if (! $c->isUsable()) {
            throw new SocialApiException('The '.SocialEntitlements::label($d->provider).' sign-in expired. Reconnect the account, then retry.', 'META_TOKEN_INVALID', reconnect: true);
        }

        return $c;
    }

    /** Checks done once, before the first call to Meta. */
    private function preflight(SocialPostDestination $d, SocialPost $post): void
    {
        if (! $post->approved_hash || ! hash_equals($post->approved_hash, $this->posts->contentHash($post))) {
            throw ValidationException::withMessages(['post' => 'The content changed after it was approved. Open the post and publish or schedule it again.']);
        }
        $scope = SocialConnection::PUBLISHING_SCOPES[$d->provider];
        if (! $d->connection->hasScope($scope)) {
            throw new SocialApiException('Publishing permission was revoked. Reconnect the account and allow publishing.', 'META_PERMISSION');
        }
        if ($problems = $this->media->problems($post, $d->provider, $d->format, $d->caption ?? $post->caption, (array) $d->options)) {
            throw ValidationException::withMessages(['post' => $problems[0]]);
        }
        $this->entitlements->assertPublishing($post->business_id, $d->provider);
    }

    /** Instagram allows 100 published posts and Threads 250 per account in 24 hours. */
    private function assertDailyLimit(SocialPostDestination $d): void
    {
        $limit = (int) config($d->provider.'.daily_publish_limit');
        $used = SocialPostDestination::where('connection_id', $d->connection_id)->where('status', 'published')->where('published_at', '>=', now()->subDay())->count();
        if ($used >= $limit) {
            throw new SocialApiException(SocialEntitlements::label($d->provider).' allows '.$limit.' posts per account in 24 hours. It will be published when the limit resets.', 'META_DAILY_LIMIT', retryable: true, retryAfter: 3600);
        }
    }

    private function createContainer(string $provider, SocialConnection $c, string $path, array $params, SocialPostDestination $d, string $stage): string
    {
        $response = $this->client->send($provider, fn () => $this->client->request($c->access_token)->asForm()->post($this->client->url($provider, $path), $params), action: 'uploading the media');
        $id = (string) $response->json('id');
        if ($id === '') {
            throw new SocialApiException(SocialEntitlements::label($provider).' did not return a media container.', 'META_NO_CONTAINER', retryable: true);
        }
        $this->log($d, $stage, 'success', $response->status(), null, ['id' => $id]);

        return $id;
    }

    /** @return array{code: string, detail: ?string} */
    private function containerStatus(string $provider, SocialConnection $c, string $containerId, ?string $fields = null): array
    {
        $fields ??= $provider === 'instagram' ? 'status_code,status' : 'status,error_message';
        $data = $this->client->send($provider, fn () => $this->client->request($c->access_token)->get($this->client->url($provider, $containerId), ['fields' => $fields]),
            action: 'checking the upload')->json();

        return ['code' => strtoupper((string) ($data['status_code'] ?? $data['status'] ?? '')),
            'detail' => MetaGraphClient::cleanDetail($provider === 'instagram' ? ($data['status'] ?? null) : ($data['error_message'] ?? null))];
    }

    private function waitForProcessing(SocialPostDestination $d, bool $justCreated): ?int
    {
        $started = $d->container_created_at ?? now();
        if ($started->lt(now()->subMinutes((int) config($d->provider.'.processing_timeout_minutes', 30)))) {
            return $this->fail($d, 'META_PROCESSING_TIMEOUT', SocialEntitlements::label($d->provider).' did not finish processing the media in time. Retry, or use a smaller file.');
        }
        $d->forceFill(['status' => $d->publish_requested_at ? 'publishing' : 'processing'])->save();

        return $justCreated ? 30 : 60;
    }

    private function markPublished(SocialPostDestination $d, SocialConnection $c, string $id, ?string $permalink = null): ?int
    {
        if ($id === '') {
            $this->verification($d, SocialEntitlements::label($d->provider).' accepted the post but returned no id. Check the account and confirm.');

            return null;
        }
        $d->forceFill(['provider_post_id' => $id, 'status' => 'published', 'published_at' => now(), 'error_code' => null, 'last_error' => null])->save();
        if (! $permalink) {
            $permalink = rescue(fn () => $this->client->send($d->provider, fn () => $this->client->request($c->access_token)->get($this->client->url($d->provider, $id), ['fields' => 'permalink']),
                action: 'reading the post link')->json('permalink'), null, false);
        }
        $d->forceFill(['permalink' => is_string($permalink) && str_starts_with($permalink, 'https://') ? $permalink : null])->save();
        SocialAudit::record($d->business_id, null, $d->provider, 'post.published', 'social_post_destination', $d->id, ['provider_post_id' => $id]);

        return null;
    }

    private function handleFailure(SocialPostDestination $d, SocialApiException $e): ?int
    {
        $this->log($d, 'error', $e->uncertain ? 'uncertain' : 'failed', $e->status, $e->errorCode, ['message' => $e->getMessage()]);
        if ($e->reconnect && $d->connection) {
            $this->oauth->markReconnect($d->connection, $e->getMessage());
        }
        $attempts = $d->attempts + 1;
        $d->forceFill(['attempts' => $attempts])->save();
        if ($e->uncertain) {
            if ($attempts >= self::MAX_ATTEMPTS) {
                $this->verification($d, $e->getMessage());

                return null;
            }
            $d->forceFill(['status' => 'publishing', 'publish_requested_at' => $d->publish_requested_at ?? now(), 'next_attempt_at' => now()->addSeconds(60), 'last_error' => $e->getMessage()])->save();

            return 60;
        }
        if ($e->retryable && $attempts < self::MAX_ATTEMPTS) {
            $delay = max($e->retryAfter ?? 0, self::BACKOFF[min($attempts - 1, count(self::BACKOFF) - 1)]);
            $d->forceFill(['next_attempt_at' => now()->addSeconds($delay), 'error_code' => $e->errorCode, 'last_error' => $e->getMessage()])->save();

            return $delay;
        }
        // A failure after the publish call was sent may still have created the post.
        if ($d->publish_requested_at && ! $d->provider_post_id) {
            $this->verification($d, $e->getMessage());

            return null;
        }

        return $this->fail($d, $e->errorCode, $e->getMessage());
    }

    private function fail(SocialPostDestination $d, string $code, string $message): ?int
    {
        $d->forceFill(['status' => 'failed', 'error_code' => Str::limit($code, 58, ''), 'last_error' => Str::limit($message, 495), 'next_attempt_at' => null])->save();

        return null;
    }

    private function verification(SocialPostDestination $d, string $message): void
    {
        $d->forceFill(['status' => 'verification_required', 'error_code' => 'VERIFY', 'last_error' => Str::limit($message, 495), 'next_attempt_at' => null])->save();
    }

    private function log(SocialPostDestination $d, string $stage, string $outcome, ?int $status, ?string $code, array $response): void
    {
        SocialPublishAttempt::create(['destination_id' => $d->id, 'attempt' => $d->attempts + 1, 'stage' => $stage, 'outcome' => $outcome,
            'http_status' => $status, 'error_code' => $code, 'message' => isset($response['message']) ? Str::limit((string) $response['message'], 495) : null,
            'response' => array_diff_key($response, ['message' => true]) ?: null]);
    }

    private function notify(SocialPostDestination $d, SocialPost $post): void
    {
        $label = SocialEntitlements::label($d->provider);
        $account = '@'.($d->connection?->username ?: $d->connection?->name ?: '?');
        match ($d->status) {
            'published' => SocialNotifier::post($post, $d->provider, 'social_post_published', $label.' post published', 'Published on '.$account.'.'),
            'failed' => SocialNotifier::post($post, $d->provider, 'social_post_failed', $label.' post failed', $account.': '.$d->last_error),
            'verification_required' => SocialNotifier::post($post, $d->provider, 'social_post_failed', 'Check '.$label, $account.': '.$d->last_error),
            default => null,
        };
    }
}
