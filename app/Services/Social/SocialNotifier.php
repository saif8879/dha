<?php

namespace App\Services\Social;

use App\Models\SocialConnection;
use App\Models\SocialPost;
use App\Services\Notifications\MemberNotifier;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Instagram and Threads alerts through the existing in-app and push notification list. Each person can switch them off. */
final class SocialNotifier
{
    public static function connection(SocialConnection $connection, string $event, string $title, string $message): void
    {
        $users = collect([$connection->user_id])->merge(MemberNotifier::members($connection->business_id, null, 'social.manage')->pluck('user_id'))->filter()->unique();
        foreach ($users as $userId) {
            rescue(fn () => MemberNotifier::send((int) $userId, $connection->business_id, 'social_connection',
                self::payload($connection->business_id, $connection->provider, $title, $message, ['event' => $event, 'connection_id' => $connection->public_id])), null, false);
        }
    }

    public static function post(SocialPost $post, string $provider, string $type, string $title, string $message): void
    {
        foreach (array_unique(array_filter([$post->created_by, $post->approved_by])) as $userId) {
            rescue(fn () => MemberNotifier::send((int) $userId, $post->business_id, $type,
                self::payload($post->business_id, $provider, $title, Str::limit($message, 300), ['post_id' => $post->public_id])), null, false);
        }
    }

    public static function business(int $businessId, string $provider, string $type, string $title, string $message, string $permission = 'social.inbox', ?int $onlyUser = null, array $extra = []): void
    {
        $users = $onlyUser ? collect([$onlyUser]) : MemberNotifier::members($businessId, null, $permission)->pluck('user_id')->unique();
        foreach ($users as $userId) {
            rescue(fn () => MemberNotifier::send((int) $userId, $businessId, $type, self::payload($businessId, $provider, $title, Str::limit($message, 300), $extra)), null, false);
        }
    }

    private static function payload(int $businessId, string $provider, string $title, string $message, array $extra = []): array
    {
        $workspace = $provider === 'facebook' ? 'social' : $provider;
        $tab = $provider === 'facebook' ? (isset($extra['post_id']) ? '?tab=history' : '?tab=accounts') : '';

        return array_merge(['title' => $title, 'message' => $message, 'category' => $provider, 'route' => '/'.$workspace,
            'action_label' => $provider === 'facebook' ? 'Open Schedule Posts' : 'Open '.SocialEntitlements::label($provider),
            'web_url' => '/admin/'.$workspace.$tab,
            'business_id' => DB::table('businesses')->where('id', $businessId)->value('public_id')], $extra);
    }
}
