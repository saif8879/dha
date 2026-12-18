<?php

namespace App\Models;

use App\Services\Social\SocialAnalyticsService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** One Instagram professional account or Threads profile connected to one business. The token never leaves the server. */
class SocialConnection extends Model
{
    public const PROVIDERS = ['instagram', 'threads'];

    public const PUBLISHING_PROVIDERS = [...self::PROVIDERS, 'facebook'];

    public const PUBLISHING_SCOPES = [
        'instagram' => 'instagram_business_content_publish',
        'threads' => 'threads_content_publish',
        'facebook' => 'pages_manage_posts',
    ];

    protected $guarded = ['id'];

    protected $hidden = ['access_token'];

    protected function casts(): array
    {
        return [
            'access_token' => 'encrypted',
            'scopes' => 'array',
            'expires_at' => 'datetime',
            'webhook_subscribed_at' => 'datetime',
            'last_checked_at' => 'datetime',
            'last_synced_at' => 'datetime',
            'token_refreshed_at' => 'datetime',
            'expiry_warned_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        // A follower count read from Meta (at sign-in, a health check or a sync) is kept as that day's number,
        // so follower growth builds up from real readings.
        static::saved(function (self $connection): void {
            if ($connection->followers_count !== null && ($connection->wasRecentlyCreated || $connection->wasChanged('followers_count'))) {
                SocialAnalyticsService::noteFollowers($connection, ['followers' => (int) $connection->followers_count]);
            }
        });
    }

    public function hasScope(string $scope): bool
    {
        return in_array($scope, (array) $this->scopes, true);
    }

    public function isUsable(): bool
    {
        return $this->status === 'connected' && (! $this->expires_at || $this->expires_at->isFuture());
    }

    public function conversations(): HasMany
    {
        return $this->hasMany(SocialConversation::class, 'connection_id');
    }
}
