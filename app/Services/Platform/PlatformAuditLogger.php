<?php

namespace App\Services\Platform;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class PlatformAuditLogger
{
    public function record(Request $request, string $event, string $type, string|int $id, array $before, array $after, string $reason): void
    {
        DB::table('audit_logs')->insert(['business_id' => null, 'branch_id' => null, 'user_id' => $request->user()?->id, 'event' => $event, 'auditable_type' => $type, 'auditable_id' => (string) $id, 'old_values' => json_encode($before, JSON_UNESCAPED_SLASHES), 'new_values' => json_encode(['values' => $after, 'reason' => $reason], JSON_UNESCAPED_SLASHES), 'url' => $request->fullUrl(), 'ip_address' => $request->ip(), 'user_agent' => Str::limit((string) $request->userAgent(), 1000, ''), 'request_id' => $request->header('X-Request-Id') ?: (string) Str::uuid(), 'created_at' => now()]);
    }
}
