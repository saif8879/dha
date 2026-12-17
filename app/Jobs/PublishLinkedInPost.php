<?php

namespace App\Jobs;

use App\Models\LinkedInConnection;
use App\Models\LinkedInPost;
use App\Models\LinkedInPublishAttempt;
use App\Services\Auth\RbacService;
use App\Services\LinkedIn\LinkedInApiException;
use App\Services\LinkedIn\LinkedInAudit;
use App\Services\LinkedIn\LinkedInEntitlements;
use App\Services\LinkedIn\LinkedInMediaUploader;
use App\Services\LinkedIn\LinkedInNotifier;
use App\Services\LinkedIn\LinkedInOAuthService;
use App\Services\LinkedIn\LinkedInPublisher;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Publishes one approved LinkedIn post.
 *
 * Safety rules:
 *  - only a post in "queued" is taken, by a conditional update (two workers cannot both take it);
 *  - a lock per post stops a second copy of this job from running at the same time;
 *  - the content must still match what the person approved;
 *  - once the create request was sent, a missing answer never leads to a second post:
 *    the post goes to "verification_required" and a person checks LinkedIn.
 */
class PublishLinkedInPost implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    /** Waiting for video processing releases the job many times, so the limit is a time window, not a count. */
    public function retryUntil(): \DateTimeInterface
    {
        return now()->addHours(12);
    }

    public const MAX_RETRIES = 5;

    public int $timeout = 900;

    public int $uniqueFor = 1800;

    /** LinkedIn work has its own queue, so it never waits behind other modules (see routes/console.php for the fallback worker). */
    public const QUEUE = 'linkedin';

    /** Publish Now runs in the click itself when the files are small enough to send within a web request. */
    public const INLINE_MAX_BYTES = 25 * 1024 * 1024;

    public function __construct(public int $postId)
    {
        $this->onQueue(self::QUEUE);
    }

    public function uniqueId(): string
    {
        return 'linkedin-post-'.$this->postId;
    }

    public function backoff(): array
    {
        return [60, 300, 900, 1800, 3600];
    }

    public function handle(LinkedInOAuthService $oauth, LinkedInMediaUploader $uploader, LinkedInPublisher $publisher, LinkedInEntitlements $entitlements): void
    {
        $lock = Cache::lock(self::lockKey($this->postId), $this->timeout + 60);
        if (! $lock->get()) {
            $this->release(60);

            return;
        }
        try {
            $delay = $this->process($oauth, $uploader, $publisher, $entitlements);
        } finally {
            $lock->release();
        }
        if ($delay !== null) {
            $this->release($delay);
        }
    }

    /**
     * Publish Now: does the work during the request, so the person sees LinkedIn's real answer at once.
     * Video, large files and media that LinkedIn still processes continue in the background queue.
     */
    public static function runNow(int $postId): void
    {
        $post = LinkedInPost::with('media')->find($postId);
        if (! $post || ! self::fitsInRequest($post)) {
            static::dispatch($postId);

            return;
        }
        $lock = Cache::lock(self::lockKey($postId), 180);
        if (! $lock->get()) {
            // Another run holds this post. A background copy takes over once it is free (a duplicate job is dropped as not unique).
            static::dispatch($postId)->delay(now()->addMinute());

            return;
        }
        // Not in tests: there the limit would cover the rest of the whole test run, not just this post.
        if (! app()->runningUnitTests()) {
            @set_time_limit(180);
        }
        $job = new static($postId);
        try {
            $delay = app()->call([$job, 'process']);
        } catch (\Throwable $e) {
            report($e);
            $delay = $job->recoverFromCrash($e);
        } finally {
            $lock->release();
        }
        if ($delay !== null) {
            static::dispatch($postId)->delay(now()->addSeconds($delay));
        }
    }

    public static function fitsInRequest(LinkedInPost $post): bool
    {
        return $post->media->where('kind', 'video')->isEmpty() && (int) $post->media->sum('size_bytes') <= self::INLINE_MAX_BYTES;
    }

    public static function lockKey(int $postId): string
    {
        return 'linkedin-publish-'.$postId;
    }

    /** An unexpected error during Publish Now: never leave the post stuck and never send it twice. */
    private function recoverFromCrash(\Throwable $e): ?int
    {
        $post = LinkedInPost::find($this->postId);
        if (! $post || ! in_array($post->status, ['queued', 'publishing'], true)) {
            return null;
        }
        if ($post->post_request_sent_at) {
            $this->uncertain($post, 'Publishing stopped after the post was sent. Check LinkedIn before publishing again.', null);

            return null;
        }
        $post->update(['status' => 'queued', 'last_error' => 'Publishing was interrupted. Dhanode tries again in the background.']);

        return 60;
    }

    /**
     * One publishing step. Returns null when finished (published, failed or needs a check),
     * or the number of seconds after which it should run again (media still processing, rate limit, outage).
     */
    public function process(LinkedInOAuthService $oauth, LinkedInMediaUploader $uploader, LinkedInPublisher $publisher, LinkedInEntitlements $entitlements): ?int
    {
        $post = LinkedInPost::find($this->postId);
        if (! $post || $post->linkedin_post_urn || ! in_array($post->status, ['queued', 'publishing'], true)) {
            return null;
        }
        // A previous run sent the create request and then stopped (crash, timeout): never send it again.
        if ($post->post_request_sent_at) {
            $this->uncertain($post, 'The last attempt stopped after sending the post to LinkedIn. Check LinkedIn before publishing again.', null);

            return null;
        }
        if ($post->status === 'queued' && ! LinkedInPost::whereKey($post->id)->where('status', 'queued')->update(['status' => 'publishing', 'publish_started_at' => now()])) {
            return null;
        }
        $post->refresh();
        $attempt = LinkedInPublishAttempt::create(['post_id' => $post->id, 'attempt' => $post->attempts + 1, 'outcome' => 'started', 'started_at' => now()]);
        $post->increment('attempts');

        try {
            $connection = $this->checks($post, $entitlements);
            $connection = $oauth->ensureFreshToken($connection);
            $author = $post->destination->urn;

            $media = [];
            foreach ($post->media as $item) {
                if ($uploader->prepare($item, $author, $connection->access_token) !== 'available') {
                    // Video and document processing can take minutes: wait without counting a failed attempt.
                    $post->update(['status' => 'queued', 'last_error' => 'LinkedIn is processing the '.$item->kind.'. Dhanode publishes the post automatically when it is ready.']);
                    $attempt->update(['outcome' => 'waiting_media', 'finished_at' => now()]);

                    return 60;
                }
                $media[] = ['kind' => $item->kind, 'urn' => $item->linkedin_urn, 'title' => $item->original_name, 'alt' => $item->alt_text];
            }
            $body = $publisher->body($post, $author, $media, (string) (DB::table('linkedin_settings')->where('business_id', $post->business_id)->value('utm_campaign') ?: 'dhanode-'.Str::lower(substr($post->public_id, -8))));

            // From here on LinkedIn may create the post even if we never hear back.
            if (! LinkedInPost::whereKey($post->id)->where('status', 'publishing')->whereNull('post_request_sent_at')->update(['post_request_sent_at' => now()])) {
                return null;
            }
            $result = $publisher->create($body, $connection->access_token);
            if (! $result['urn']) {
                $this->uncertain($post, 'LinkedIn accepted the post but did not return its id. Open LinkedIn to confirm it.', $attempt, 201);

                return null;
            }
            $post->update(['status' => 'published', 'published_at' => now(), 'linkedin_post_urn' => $result['urn'], 'linkedin_post_url' => $result['url'],
                'last_error' => null, 'error_code' => null]);
            $attempt->update(['outcome' => 'published', 'http_status' => 201, 'finished_at' => now()]);
            LinkedInAudit::record($post->business_id, null, 'post.published', 'linkedin_post', $post->public_id, ['urn' => $result['urn'], 'destination' => $post->destination?->public_id]);
            LinkedInNotifier::post($post, 'linkedin_post_result', 'LinkedIn post published', 'Published to '.$post->destination?->name.'.');
        } catch (LinkedInApiException $e) {
            return $this->handleApiError($post->fresh(), $attempt, $e);
        } catch (ValidationException $e) {
            $this->markFailed($post, $attempt, 'LINKEDIN_NOT_ALLOWED', collect($e->errors())->flatten()->first() ?: 'Publishing is not allowed.');
        }

        return null;
    }

    /** Everything that must still be true at the moment of publishing, not only when it was scheduled. */
    private function checks(LinkedInPost $post, LinkedInEntitlements $entitlements): LinkedInConnection
    {
        $business = DB::table('businesses')->where('id', $post->business_id)->first(['status', 'deleted_at', 'owner_user_id']);
        if (! $business || $business->deleted_at || $business->status === 'suspended') {
            throw new LinkedInApiException('The business is no longer active.', 'BUSINESS_INACTIVE');
        }
        if (! $post->approved_at || ! $post->approved_by || ! hash_equals((string) $post->approved_hash, $post->contentHash())) {
            throw new LinkedInApiException('The post changed after it was approved. Approve it again before publishing.', 'LINKEDIN_NOT_APPROVED');
        }
        $destination = $post->destination;
        $connection = $destination ? LinkedInConnection::where('id', $destination->connection_id)->where('business_id', $post->business_id)->first() : null;
        if (! $destination || ! $destination->is_active || ! $connection) {
            throw new LinkedInApiException('The LinkedIn destination is no longer available. Choose another account or page.', 'LINKEDIN_DESTINATION_GONE');
        }
        if ($connection->status !== 'connected') {
            throw new LinkedInApiException('The LinkedIn account was disconnected or must be reconnected.', 'LINKEDIN_NOT_CONNECTED', reconnect: $connection->status === 'reconnect_required');
        }
        $required = $destination->type === 'organization' ? 'w_organization_social' : 'w_member_social';
        if (! $connection->hasScope($required)) {
            throw new LinkedInApiException('The LinkedIn permission to post here was not granted. Reconnect and allow posting.', 'LINKEDIN_SCOPE_MISSING', reconnect: true);
        }
        if ($destination->type === 'organization' && ! $entitlements->for($post->business_id)['company_pages']) {
            throw new LinkedInApiException('Company page publishing is not available for this business.', 'LINKEDIN_PAGES_DISABLED');
        }
        // The approver must still be an active member allowed to publish.
        $approver = (int) $post->approved_by;
        $member = DB::table('business_user')->where('business_id', $post->business_id)->where('user_id', $approver)->where('employment_status', 'active')->first();
        if ((int) $business->owner_user_id !== $approver) {
            $rbac = app(RbacService::class);
            if (! $member || (! $rbac->isBusinessAdmin($approver, $post->business_id) && ! $rbac->allows($rbac->effectivePermissions($approver, $post->business_id, $member->role_id), 'linkedin.create'))) {
                throw new LinkedInApiException('The person who approved this post can no longer publish. Approve it again.', 'LINKEDIN_APPROVER_REMOVED');
            }
        }
        if ($destination->type === 'person' && (int) $connection->user_id !== $approver) {
            throw new LinkedInApiException('Only the owner of this LinkedIn profile can approve posts to it.', 'LINKEDIN_NOT_PROFILE_OWNER');
        }
        $entitlements->assertPublishing($post->business_id);

        return $connection;
    }

    private function handleApiError(LinkedInPost $post, LinkedInPublishAttempt $attempt, LinkedInApiException $e): ?int
    {
        if ($e->uncertain && $post->post_request_sent_at) {
            $this->uncertain($post, $e->getMessage(), $attempt, $e->status);

            return null;
        }
        if ($e->reconnect) {
            $connection = $post->destination?->connection;
            if ($connection) {
                app(LinkedInOAuthService::class)->markReconnect($connection, $e->getMessage());
            }
        }
        $retries = $post->attemptsLog()->where('outcome', 'retry')->count();
        if ($e->retryable && $retries < self::MAX_RETRIES) {
            // Nothing was created at LinkedIn: undo the "sent" mark and try again later.
            $post->update(['status' => 'queued', 'post_request_sent_at' => null, 'error_code' => $e->errorCode, 'last_error' => $e->getMessage()]);
            $attempt->update(['outcome' => 'retry', 'http_status' => $e->status, 'error_code' => $e->errorCode, 'message' => $e->getMessage(), 'finished_at' => now()]);
            $delay = $e->retryAfter ? min(max($e->retryAfter, 60), 3600) : ($this->backoff()[$retries] ?? 3600);
            return $delay;
        }
        if ($e->errorCode === 'LINKEDIN_MEDIA_FAILED' || $e->errorCode === 'LINKEDIN_MEDIA_TIMEOUT' || $e->errorCode === 'LINKEDIN_MEDIA_MISSING') {
            $post->update(['metadata' => array_merge($post->metadata ?? [], ['media_failure' => true])]);
        }
        $this->markFailed($post, $attempt, $e->errorCode, $e->getMessage(), $e->status);

        return null;
    }

    private function uncertain(LinkedInPost $post, string $message, ?LinkedInPublishAttempt $attempt, ?int $status = null): void
    {
        $post->update(['status' => 'verification_required', 'error_code' => 'LINKEDIN_VERIFY', 'last_error' => $message]);
        $attempt?->update(['outcome' => 'uncertain', 'http_status' => $status, 'error_code' => 'LINKEDIN_VERIFY', 'message' => $message, 'finished_at' => now()]);
        LinkedInNotifier::post($post, 'linkedin_post_result', 'Check this LinkedIn post', $message);
    }

    private function markFailed(LinkedInPost $post, LinkedInPublishAttempt $attempt, string $code, string $message, ?int $status = null): void
    {
        $post->update(['status' => 'failed', 'post_request_sent_at' => null, 'error_code' => $code, 'last_error' => Str::limit($message, 490)]);
        $attempt->update(['outcome' => 'failed', 'http_status' => $status, 'error_code' => $code, 'message' => Str::limit($message, 490), 'finished_at' => now()]);
        LinkedInNotifier::post($post, 'linkedin_post_result', 'LinkedIn post failed', $message);
    }

    public function failed(?\Throwable $error): void
    {
        $post = LinkedInPost::find($this->postId);
        if (! $post || in_array($post->status, ['published', 'verification_required', 'failed', 'cancelled'], true)) {
            return;
        }
        if ($post->post_request_sent_at) {
            $post->update(['status' => 'verification_required', 'error_code' => 'LINKEDIN_VERIFY', 'last_error' => 'Publishing stopped after the post was sent. Check LinkedIn before publishing again.']);

            return;
        }
        $post->update(['status' => 'failed', 'error_code' => 'LINKEDIN_JOB_FAILED', 'last_error' => 'LinkedIn publishing could not finish. Retry the post.']);
        LinkedInNotifier::post($post, 'linkedin_post_result', 'LinkedIn post failed', 'LinkedIn publishing could not finish. Retry the post.');
    }
}
