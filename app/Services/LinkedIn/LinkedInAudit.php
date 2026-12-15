<?php

namespace App\Services\LinkedIn;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Connection and approval history in the shared audit log. Values never include tokens or file contents. */
final class LinkedInAudit
{
    public static function record(int $businessId, ?int $userId, string $event, string $type, string $id, array $values = []): void
    {
        $request = app()->runningInConsole() ? null : request();
        rescue(fn () => DB::table('audit_logs')->insert([
            'business_id' => $businessId, 'branch_id' => null, 'user_id' => $userId, 'event' => 'linkedin.'.$event,
            'auditable_type' => $type, 'auditable_id' => $id, 'old_values' => null, 'new_values' => json_encode($values, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'url' => $request ? Str::limit($request->path(), 250, '') : null, 'ip_address' => $request?->ip(),
            'user_agent' => $request ? Str::limit((string) $request->userAgent(), 500, '') : null,
            'request_id' => $request?->attributes->get('request_id') ?: (string) Str::uuid(), 'created_at' => now(),
        ]), null, false);
    }
}
