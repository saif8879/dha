<?php

namespace App\Services\Social;

use App\Jobs\PublishSocialDestination;
use App\Models\SocialConnection;
use App\Models\SocialMedia;
use App\Models\SocialPost;
use App\Models\SocialPostDestination;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Write once, publish to several Instagram and Threads accounts. Each destination succeeds or fails on its own;
 * the post's status is worked out from its destinations (published, partially published, failed ...).
 *
 * Nothing is published without approval: publishing or scheduling records who approved which exact content
 * (a hash of the text, destinations and files). If the content changes afterwards, the publisher refuses it.
 */
class SocialPostService
{
    public const FORMATS = [
        'instagram' => ['image', 'carousel', 'reel', 'story'],
        'threads' => ['text', 'image', 'video', 'carousel'],
        'facebook' => ['text', 'image', 'carousel', 'video'],
    ];

    /** Destinations that are waiting for or in the middle of publishing. */
    public const ACTIVE = ['scheduled', 'queued', 'processing', 'publishing'];

    public const MAX_SCHEDULE_DAYS = 90;

    public function __construct(private readonly SocialEntitlements $entitlements, private readonly SocialMediaService $media) {}

    /** @param array<string, mixed> $data */
    public function create(int $businessId, int $userId, array $data): SocialPost
    {
        return DB::transaction(function () use ($businessId, $userId, $data) {
            $post = SocialPost::create([
                'public_id' => (string) Str::ulid(), 'business_id' => $businessId, 'created_by' => $userId,
                'title' => $data['title'] ?? null, 'caption' => $data['caption'] ?? '', 'status' => 'draft',
                'source' => $data['source'] ?? 'manual', 'timezone' => $data['timezone'] ?? self::timezone($businessId),
                'metadata' => $this->metadata([], $data),
            ]);
            $this->syncDestinations($post, $data['destinations'] ?? []);

            return $post->fresh(['destinations.connection', 'media']);
        });
    }

    /**
     * Drafts and scheduled posts can be edited. Editing a scheduled post approves the new content in the editor's
     * name (the editor needs the publish permission, checked by the controller), so no unapproved text goes out.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(SocialPost $post, int $userId, array $data): SocialPost
    {
        $this->assertEditable($post);

        return DB::transaction(function () use ($post, $userId, $data) {
            if (array_key_exists('title', $data)) {
                $post->title = $data['title'];
            }
            if (array_key_exists('caption', $data)) {
                $post->caption = (string) $data['caption'];
            }
            if (! empty($data['timezone'])) {
                $post->timezone = $data['timezone'];
            }
            $post->metadata = $this->metadata((array) $post->metadata, $data);
            $post->save();
            if (array_key_exists('destinations', $data)) {
                $this->syncDestinations($post, (array) $data['destinations']);
            }
            $post->refresh();
            if ($post->status === 'scheduled') {
                $this->validateForPublishing($post);
                $post->forceFill(['approved_by' => $userId, 'approved_at' => now(), 'approved_hash' => $this->contentHash($post)])->save();
            }

            return $post->fresh(['destinations.connection', 'media']);
        });
    }

    public function assertEditable(SocialPost $post): void
    {
        if (! in_array($post->status, ['draft', 'scheduled'], true)) {
            throw ValidationException::withMessages(['post' => 'Only drafts and scheduled posts can be edited. Duplicate this post to change it.']);
        }
    }

    /** Publish now: approve, queue every destination, and start the work in the background queue. */
    public function publishNow(SocialPost $post, int $userId): SocialPost
    {
        $this->approve($post, $userId);
        DB::transaction(function () use ($post) {
            $post->forceFill(['status' => 'queued', 'scheduled_at' => null])->save();
            $post->destinations()->whereIn('status', ['pending', 'scheduled', 'failed'])->update(['status' => 'queued', 'next_attempt_at' => now(), 'error_code' => null, 'last_error' => null]);
        });
        $this->dispatchQueued($post);

        return $post->fresh(['destinations.connection', 'media']);
    }

    public function schedule(SocialPost $post, int $userId, string $localDateTime, ?string $timezone = null): SocialPost
    {
        $timezone = $timezone ?: $post->timezone ?: self::timezone($post->business_id);
        try {
            // Dhanode stores dates in the app timezone (APP_TIMEZONE); the moment is the same whatever zone the person picked.
            $at = Carbon::parse($localDateTime, $timezone)->setTimezone(config('app.timezone'));
        } catch (\Throwable) {
            throw ValidationException::withMessages(['scheduled_at' => 'Choose a valid date and time.']);
        }
        if ($at->lt(now()->addMinutes(2))) {
            throw ValidationException::withMessages(['scheduled_at' => 'Choose a time at least 2 minutes from now.']);
        }
        if ($at->gt(now()->addDays(self::MAX_SCHEDULE_DAYS))) {
            throw ValidationException::withMessages(['scheduled_at' => 'Posts can be scheduled up to '.self::MAX_SCHEDULE_DAYS.' days ahead.']);
        }
        foreach ($post->destinations->pluck('provider')->unique() as $provider) {
            $adding = $post->destinations->where('provider', $provider)->whereNotIn('status', ['scheduled'])->count();
            $this->entitlements->assertCanSchedule($post->business_id, $provider, $adding);
        }
        $this->approve($post, $userId);
        DB::transaction(function () use ($post, $at, $timezone) {
            $post->forceFill(['status' => 'scheduled', 'scheduled_at' => $at, 'timezone' => $timezone])->save();
            $post->destinations()->whereIn('status', ['pending', 'scheduled', 'failed'])->update(['status' => 'scheduled', 'next_attempt_at' => null, 'error_code' => null, 'last_error' => null]);
        });
        SocialAudit::record($post->business_id, $userId, 'social', 'post.scheduled', 'social_post', $post->id, ['at' => $at->toIso8601String()]);

        return $post->fresh(['destinations.connection', 'media']);
    }

    /** Back to draft: nothing will be published until it is approved again. */
    public function unschedule(SocialPost $post, int $userId): SocialPost
    {
        if ($post->status !== 'scheduled') {
            throw ValidationException::withMessages(['post' => 'Only scheduled posts can be moved back to drafts.']);
        }
        $this->claimTransition($post, 'scheduled', ['status' => 'draft', 'scheduled_at' => null, 'approved_at' => null, 'approved_by' => null, 'approved_hash' => null]);
        $post->destinations()->where('status', 'scheduled')->update(['status' => 'pending']);
        SocialAudit::record($post->business_id, $userId, 'social', 'post.unscheduled', 'social_post', $post->id);

        return $post->fresh(['destinations.connection', 'media']);
    }

    /** Cancels whatever has not started yet. A destination already handed to Meta cannot be called back. */
    public function cancel(SocialPost $post, int $userId, ?string $destinationId = null): SocialPost
    {
        $query = $post->destinations()->whereIn('status', ['pending', 'scheduled', 'queued'])->whereNull('publish_requested_at')
            ->when($destinationId, fn ($q) => $q->where('public_id', $destinationId));
        $cancelled = $query->update(['status' => 'cancelled', 'next_attempt_at' => null, 'last_error' => 'Cancelled in Dhanode.']);
        if ($cancelled === 0) {
            throw ValidationException::withMessages(['post' => 'Nothing to cancel: the post is already being published or finished.']);
        }
        $this->rollup($post->fresh());
        SocialAudit::record($post->business_id, $userId, 'social', 'post.cancelled', 'social_post', $post->id, ['destinations' => $cancelled]);

        return $post->fresh(['destinations.connection', 'media']);
    }

    /** Retries only the destinations that failed; published ones are never sent again. */
    public function retry(SocialPost $post, int $userId, ?string $destinationId = null): SocialPost
    {
        $failed = $post->destinations()->where('status', 'failed')->when($destinationId, fn ($q) => $q->where('public_id', $destinationId))->get();
        if ($failed->isEmpty()) {
            throw ValidationException::withMessages(['post' => 'There is no failed destination to retry.']);
        }
        foreach ($failed as $destination) {
            $connection = $destination->connection;
            if (! $connection || ! $connection->isUsable()) {
                throw ValidationException::withMessages(['post' => 'Reconnect '.SocialEntitlements::label($destination->provider).' first: the account is no longer connected.']);
            }
        }
        $this->validateForPublishing($post, $failed->pluck('id')->all());
        // The person retrying approves the (unchanged) content again.
        $post->forceFill(['approved_by' => $userId, 'approved_at' => now(), 'approved_hash' => $this->contentHash($post)])->save();
        SocialPostDestination::whereIn('id', $failed->pluck('id'))->where('status', 'failed')->update([
            'status' => 'queued', 'attempts' => 0, 'next_attempt_at' => now(), 'error_code' => null, 'last_error' => null,
            'container_id' => null, 'child_container_ids' => null, 'container_created_at' => null, 'publish_requested_at' => null,
        ]);
        $this->rollup($post->fresh());
        $this->dispatchQueued($post);
        SocialAudit::record($post->business_id, $userId, 'social', 'post.retried', 'social_post', $post->id, ['destinations' => $failed->count()]);

        return $post->fresh(['destinations.connection', 'media']);
    }

    /**
     * "Check on Instagram/Threads": the person looked and says whether the post went out.
     * Published needs the post link; not published lets it be retried.
     */
    public function resolve(SocialPostDestination $destination, int $userId, bool $published, ?string $permalink = null): void
    {
        if ($destination->status !== 'verification_required') {
            throw ValidationException::withMessages(['destination' => 'This destination does not need checking.']);
        }
        $destination->forceFill($published
            ? ['status' => 'published', 'published_at' => now(), 'permalink' => $permalink, 'last_error' => null, 'error_code' => null]
            : ['status' => 'failed', 'error_code' => 'CONFIRMED_NOT_PUBLISHED', 'last_error' => 'Checked by a person: it was not published. Retry to publish it.',
                'container_id' => null, 'child_container_ids' => null, 'publish_requested_at' => null])->save();
        $this->rollup($destination->post);
        SocialAudit::record($destination->business_id, $userId, $destination->provider, 'post.verified', 'social_post_destination', $destination->id, ['published' => $published]);
    }

    public function duplicate(SocialPost $post, int $userId): SocialPost
    {
        return DB::transaction(function () use ($post, $userId) {
            $copy = SocialPost::create([
                'public_id' => (string) Str::ulid(), 'business_id' => $post->business_id, 'created_by' => $userId,
                'title' => $post->title ? Str::limit('Copy of '.$post->title, 145, '') : null, 'caption' => $post->caption, 'status' => 'draft',
                'source' => 'duplicate', 'timezone' => $post->timezone, 'metadata' => Arr::except((array) $post->metadata, ['thread_progress']),
            ]);
            foreach ($post->media as $media) {
                $path = 'social/'.$copy->business_id.'/'.$copy->public_id.'/'.Str::ulid().'.'.pathinfo($media->path, PATHINFO_EXTENSION);
                if (Storage::disk($media->disk)->exists($media->path)) {
                    Storage::disk($media->disk)->copy($media->path, $path);
                    SocialMedia::create(Arr::except($media->getAttributes(), ['id', 'public_id', 'post_id', 'path', 'created_at', 'updated_at'])
                        + ['public_id' => (string) Str::ulid(), 'post_id' => $copy->id, 'path' => $path, 'uploaded_by' => $userId]);
                }
            }
            foreach ($post->destinations as $d) {
                if ($d->connection && $d->connection->status !== 'disconnected') {
                    SocialPostDestination::create(['public_id' => (string) Str::ulid(), 'business_id' => $copy->business_id, 'post_id' => $copy->id,
                        'connection_id' => $d->connection_id, 'provider' => $d->provider, 'format' => $d->format, 'caption' => $d->caption, 'options' => $d->options, 'status' => 'pending']);
                }
            }

            return $copy->fresh(['destinations.connection', 'media']);
        });
    }

    public function delete(SocialPost $post): void
    {
        if (! in_array($post->status, ['draft', 'cancelled', 'failed'], true) || $post->destinations()->whereIn('status', ['published', 'publishing', 'processing'])->exists()) {
            throw ValidationException::withMessages(['post' => 'Only drafts, cancelled and failed posts can be deleted. Published history stays.']);
        }
        foreach ($post->media as $media) {
            $this->media->delete($media);
        }
        $post->delete();
    }

    /** Scheduled posts and recovery: called every minute by social:dispatch. Returns how many jobs were sent. */
    public function dispatchDue(): int
    {
        $count = 0;
        SocialPost::where('status', 'scheduled')->where('scheduled_at', '<=', now())->orderBy('scheduled_at')->limit(200)->get()
            ->each(function (SocialPost $post) use (&$count) {
                if (! $this->claimTransition($post, 'scheduled', ['status' => 'queued'])) {
                    return;
                }
                $post->destinations()->where('status', 'scheduled')->update(['status' => 'queued', 'next_attempt_at' => now()]);
                $count += $this->dispatchQueued($post);
            });
        // Recovery: a destination whose job was lost (worker restart, cleared queue) is picked up again.
        // The publisher works from the saved progress, so running it again never posts twice.
        SocialPostDestination::whereIn('status', ['queued', 'processing', 'publishing'])->where('next_attempt_at', '<=', now()->subMinutes(10))
            ->limit(200)->get()->each(function (SocialPostDestination $d) use (&$count) {
                $d->forceFill(['next_attempt_at' => now()])->save();
                PublishSocialDestination::dispatch($d->id);
                $count++;
            });

        return $count;
    }

    public function dispatchQueued(SocialPost $post): int
    {
        $ids = $post->destinations()->where('status', 'queued')->pluck('id');
        foreach ($ids as $id) {
            PublishSocialDestination::dispatch((int) $id);
        }

        return $ids->count();
    }

    /** Works out the post status from its destinations. */
    public function rollup(SocialPost $post): void
    {
        $statuses = $post->destinations()->pluck('status');
        if ($statuses->isEmpty()) {
            return;
        }
        $published = $statuses->filter(fn ($s) => $s === 'published')->count();
        $active = $statuses->intersect(self::ACTIVE)->count();
        $open = $statuses->filter(fn ($s) => in_array($s, ['failed', 'verification_required'], true))->count();
        $status = match (true) {
            $statuses->every(fn ($s) => $s === 'cancelled') => 'cancelled',
            $statuses->every(fn ($s) => $s === 'pending') => 'draft',
            $active > 0 => $statuses->contains(fn ($s) => in_array($s, ['processing', 'publishing'], true)) || $published > 0 ? 'processing' : ($statuses->contains('scheduled') && ! $statuses->contains('queued') ? 'scheduled' : 'queued'),
            $published > 0 && $open === 0 => 'published',
            $published > 0 => 'partially_published',
            default => 'failed',
        };
        $post->forceFill(['status' => $status, 'published_at' => $published > 0 ? ($post->published_at ?? now()) : $post->published_at])->save();
    }

    public function cancelForConnection(SocialConnection $connection, string $reason): void
    {
        $posts = SocialPostDestination::where('connection_id', $connection->id)->whereIn('status', ['pending', 'scheduled', 'queued'])
            ->whereNull('publish_requested_at')->pluck('post_id')->unique();
        SocialPostDestination::where('connection_id', $connection->id)->whereIn('status', ['pending', 'scheduled', 'queued'])->whereNull('publish_requested_at')
            ->update(['status' => 'cancelled', 'next_attempt_at' => null, 'last_error' => $reason]);
        SocialPost::whereIn('id', $posts)->get()->each(fn ($p) => $this->rollup($p));
    }

    /** Everything that makes up the approved content. */
    public function contentHash(SocialPost $post): string
    {
        $post->loadMissing(['destinations', 'media']);

        return hash('sha256', json_encode([
            $post->caption, Arr::only((array) $post->metadata, ['thread_parts', 'alt_text', 'link_attachment', 'topic_tag', 'reply_control', 'share_to_feed', 'thumb_offset']),
            $post->destinations->sortBy('id')->map(fn ($d) => [$d->connection_id, $d->format, $d->caption, $d->options])->values(),
            $post->media->sortBy('id')->map(fn ($m) => [$m->id, $m->role, $m->path, $m->size_bytes])->values(),
        ], JSON_UNESCAPED_UNICODE));
    }

    /** @param array<int, int>|null $onlyIds */
    public function validateForPublishing(SocialPost $post, ?array $onlyIds = null): void
    {
        $post->loadMissing(['destinations.connection', 'media']);
        $destinations = $post->destinations->whereNotIn('status', ['published', 'cancelled'])->when($onlyIds, fn ($c) => $c->whereIn('id', $onlyIds));
        if ($destinations->isEmpty()) {
            throw ValidationException::withMessages(['destinations' => 'Choose at least one account to publish to.']);
        }
        $problems = [];
        foreach ($destinations as $d) {
            $label = SocialEntitlements::label($d->provider).' @'.($d->connection?->username ?: '?');
            if ($d->provider === 'facebook' && ! SocialOAuthService::configured('facebook')) {
                $problems[] = SocialOAuthService::notReadyMessage('facebook');

                continue;
            }
            if (! $d->connection || ! $d->connection->isUsable()) {
                $problems[] = $label.': the account must be reconnected first.';

                continue;
            }
            $scope = SocialConnection::PUBLISHING_SCOPES[$d->provider];
            if (! $d->connection->hasScope($scope)) {
                $problems[] = $label.': publishing permission was not granted. Reconnect and allow publishing.';
            }
            foreach ($this->media->problems($post, $d->provider, $d->format, $d->caption ?? $post->caption, (array) $d->options) as $problem) {
                $problems[] = $label.': '.$problem;
            }
        }
        if ($problems) {
            throw ValidationException::withMessages(['post' => array_values(array_unique($problems))]);
        }
    }

    private function approve(SocialPost $post, int $userId): void
    {
        if (! in_array($post->status, ['draft', 'scheduled', 'failed', 'partially_published'], true)) {
            throw ValidationException::withMessages(['post' => 'This post is already being published or is finished.']);
        }
        $this->validateForPublishing($post);
        foreach ($post->destinations->pluck('provider')->unique() as $provider) {
            $this->entitlements->assertPublishing($post->business_id, $provider, $post->destinations->where('provider', $provider)->whereNotIn('status', ['published', 'cancelled'])->count());
        }
        $post->forceFill(['approved_by' => $userId, 'approved_at' => now(), 'approved_hash' => $this->contentHash($post)])->save();
        SocialAudit::record($post->business_id, $userId, 'social', 'post.approved', 'social_post', $post->id);
    }

    /** Conditional update: only one caller can move a post out of a status. */
    private function claimTransition(SocialPost $post, string $from, array $to): bool
    {
        return SocialPost::whereKey($post->id)->where('status', $from)->update($to + ['updated_at' => now()]) === 1;
    }

    /** @param array<int, array<string, mixed>> $destinations */
    private function syncDestinations(SocialPost $post, array $destinations): void
    {
        $keep = [];
        foreach ($destinations as $item) {
            $connection = SocialConnection::where('business_id', $post->business_id)->where('public_id', $item['connection_id'] ?? '')->where('status', '!=', 'disconnected')->first();
            if (! $connection) {
                throw ValidationException::withMessages(['destinations' => 'One of the chosen accounts is not connected to this business.']);
            }
            $format = (string) ($item['format'] ?? '');
            if (! in_array($format, self::FORMATS[$connection->provider], true)) {
                throw ValidationException::withMessages(['destinations' => SocialEntitlements::label($connection->provider).' does not support the format "'.$format.'".']);
            }
            $destination = SocialPostDestination::firstOrNew(['post_id' => $post->id, 'connection_id' => $connection->id, 'format' => $format]);
            $destination->fill([
                'public_id' => $destination->public_id ?: (string) Str::ulid(), 'business_id' => $post->business_id, 'provider' => $connection->provider,
                'caption' => isset($item['caption']) && trim((string) $item['caption']) !== '' ? (string) $item['caption'] : null,
                'options' => Arr::only((array) ($item['options'] ?? []), ['share_to_feed', 'thumb_offset', 'reply_control', 'topic_tag', 'link_attachment', 'alt_text']) ?: null,
                'status' => $destination->exists ? $destination->status : ($post->status === 'scheduled' ? 'scheduled' : 'pending'),
            ])->save();
            $keep[] = $destination->id;
        }
        $post->destinations()->whereNotIn('id', $keep)->whereIn('status', ['pending', 'scheduled'])->delete();
    }

    private function metadata(array $current, array $data): array
    {
        foreach (['thread_parts', 'alt_text', 'link_attachment', 'topic_tag', 'reply_control', 'share_to_feed', 'thumb_offset', 'ai_generation_id'] as $key) {
            if (array_key_exists($key, $data)) {
                $current[$key] = $data[$key];
            }
        }

        return array_filter($current, fn ($v) => $v !== null && $v !== '' && $v !== []);
    }

    public static function timezone(int $businessId): string
    {
        $timezone = DB::table('businesses')->where('id', $businessId)->value('timezone');

        return is_string($timezone) && in_array($timezone, timezone_identifiers_list(), true) ? $timezone : 'Asia/Kolkata';
    }
}
