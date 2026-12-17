<?php

namespace App\Services\Social;

use App\Models\SocialConnection;
use App\Models\SocialPostDestination;

/**
 * Pulls Threads replies and mentions through the API (works without the Threads webhooks, which need advanced
 * access). New items go through the same automation and lead rules as webhook items.
 */
class ThreadsEngagementService
{
    private const REPLY_FIELDS = 'id,text,username,permalink,timestamp,hide_status,replied_to,root_post,is_reply_owned_by_me';

    public function __construct(private readonly MetaGraphClient $client, private readonly SocialInboxService $inbox, private readonly SocialAutomation $automation) {}

    /** @return array{replies: int, mentions: int} */
    public function sync(SocialConnection $c): array
    {
        $counts = ['replies' => 0, 'mentions' => 0];
        if ($c->provider !== 'threads' || ! $c->isUsable()) {
            return $counts;
        }
        if ($c->hasScope('threads_read_replies')) {
            $posts = SocialPostDestination::where('connection_id', $c->id)->where('status', 'published')->whereNotNull('provider_post_id')
                ->where('published_at', '>=', now()->subDays(14))->latest('published_at')->limit(25)->pluck('provider_post_id');
            foreach ($posts as $postId) {
                $replies = (array) $this->client->send('threads', fn () => $this->client->request($c->access_token)
                    ->get($this->client->url('threads', $postId.'/replies'), ['fields' => self::REPLY_FIELDS, 'limit' => 50]), action: 'reading replies')->json('data', []);
                foreach ($replies as $reply) {
                    if ($comment = $this->inbox->receiveThreadsItem($c, (array) $reply, 'reply')) {
                        $counts['replies']++;
                        $this->automation->onComment($comment);
                    }
                }
            }
        }
        if ($c->hasScope('threads_manage_mentions')) {
            $mentions = (array) $this->client->send('threads', fn () => $this->client->request($c->access_token)
                ->get($this->client->url('threads', $c->provider_user_id.'/mentions'), ['fields' => 'id,text,username,permalink,timestamp', 'limit' => 50]), action: 'reading mentions')->json('data', []);
            foreach ($mentions as $mention) {
                if ($comment = $this->inbox->receiveThreadsItem($c, (array) $mention, 'mention')) {
                    $counts['mentions']++;
                    $this->automation->onComment($comment);
                }
            }
        }
        $c->forceFill(['last_synced_at' => now()])->save();

        return $counts;
    }

    /** The account's own posts as Threads lists them (including posts made outside Dhanode). */
    public function posts(SocialConnection $c, ?string $after = null): array
    {
        $response = $this->client->send('threads', fn () => $this->client->request($c->access_token)->get($this->client->url('threads', $c->provider_user_id.'/threads'),
            array_filter(['fields' => 'id,text,permalink,timestamp,media_type,media_url,thumbnail_url,is_quote_post', 'limit' => 25, 'after' => $after])), action: 'listing posts');

        return ['data' => (array) $response->json('data', []), 'next' => $response->json('paging.cursors.after')];
    }
}
