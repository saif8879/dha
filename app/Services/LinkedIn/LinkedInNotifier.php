<?php

namespace App\Services\LinkedIn;

use App\Models\LinkedInConnection;
use App\Models\LinkedInPost;
use App\Services\Notifications\MemberNotifier;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** LinkedIn alerts through the existing in-app notification list. Each person can switch them off. */
final class LinkedInNotifier
{
    public static function connection(LinkedInConnection $connection, string $event, string $title, string $message): void
    {
        $users = collect([$connection->user_id])->merge(MemberNotifier::members($connection->business_id, null, 'linkedin.manage')->pluck('user_id'))->unique();
        foreach ($users as $userId) {
            rescue(fn () => MemberNotifier::send((int) $userId, $connection->business_id, 'linkedin_connection', self::payload($connection->business_id, $title, $message, ['event' => $event, 'connection_id' => $connection->public_id])), null, false);
        }
    }

    public static function post(LinkedInPost $post, string $type, string $title, string $message): void
    {
        $users = array_unique(array_filter([$post->created_by, $post->approved_by]));
        foreach ($users as $userId) {
            rescue(fn () => MemberNotifier::send((int) $userId, $post->business_id, $type, self::payload($post->business_id, $title, Str::limit($message, 300), ['post_id' => $post->public_id])), null, false);
        }
    }

    public static function business(int $businessId, string $type, string $title, string $message, string $permission = 'linkedin.create'): void
    {
        foreach (MemberNotifier::members($businessId, null, $permission)->pluck('user_id')->unique() as $userId) {
            rescue(fn () => MemberNotifier::send((int) $userId, $businessId, $type, self::payload($businessId, $title, $message)), null, false);
        }
    }

    private static function payload(int $businessId, string $title, string $message, array $extra = []): array
    {
        return array_merge(['title' => $title, 'message' => $message, 'category' => 'linkedin', 'route' => '/linkedin', 'action_label' => 'Open LinkedIn',
            'web_url' => '/admin/linkedin', 'business_id' => DB::table('businesses')->where('id', $businessId)->value('public_id')], $extra);
    }
}
