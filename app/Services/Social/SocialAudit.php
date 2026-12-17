<?php

namespace App\Services\Social;

use App\Models\SocialAuditLog;
use Illuminate\Support\Facades\Log;

/** Who did what to which Instagram or Threads item. Never stores tokens; a failure to write never blocks the action. */
final class SocialAudit
{
    private const SECRET_KEYS = ['access_token', 'token', 'secret', 'app_secret', 'code', 'password'];

    public static function record(?int $businessId, ?int $userId, string $provider, string $action, ?string $subjectType = null, ?int $subjectId = null, array $details = []): void
    {
        try {
            SocialAuditLog::create(['business_id' => $businessId, 'user_id' => $userId, 'provider' => $provider, 'action' => $action,
                'subject_type' => $subjectType, 'subject_id' => $subjectId, 'details' => self::clean($details) ?: null]);
        } catch (\Throwable $e) {
            Log::warning('Social audit not written', ['action' => $action, 'error' => class_basename($e)]);
        }
    }

    private static function clean(array $details): array
    {
        foreach ($details as $key => $value) {
            if (is_string($key) && in_array(strtolower($key), self::SECRET_KEYS, true)) {
                $details[$key] = '[hidden]';
            } elseif (is_array($value)) {
                $details[$key] = self::clean($value);
            }
        }

        return $details;
    }
}
