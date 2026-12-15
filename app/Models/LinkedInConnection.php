<?php

namespace App\Models;

use App\Models\Concerns\SavesDatesInAppTimezone;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** One LinkedIn member who signed in for a business. Tokens are encrypted and never serialized. */
class LinkedInConnection extends Model
{
    use SavesDatesInAppTimezone;

    protected $table = 'linkedin_connections';

    protected $guarded = ['id'];

    protected $hidden = ['id', 'access_token', 'refresh_token', 'business_id', 'user_id', 'member_sub'];

    protected function casts(): array
    {
        return [
            'access_token' => 'encrypted', 'refresh_token' => 'encrypted', 'scopes' => 'array',
            'expires_at' => 'datetime', 'refresh_expires_at' => 'datetime', 'last_checked_at' => 'datetime', 'expiry_warned_at' => 'datetime',
        ];
    }

    public function destinations(): HasMany
    {
        return $this->hasMany(LinkedInDestination::class, 'connection_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function hasScope(string $scope): bool
    {
        return in_array($scope, $this->scopes ?? [], true);
    }

    public function usable(): bool
    {
        return $this->status === 'connected' && (! $this->expires_at || $this->expires_at->isFuture());
    }
}
