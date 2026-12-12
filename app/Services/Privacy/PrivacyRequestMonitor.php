<?php

namespace App\Services\Privacy;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Read-only lists of account deletion requests and data exports for the super admin panel.
 *
 * Only safe columns are ever selected: no file path, no OTP, no request fingerprint and not
 * the free-text reason a user typed. Nothing here changes a row, starts a deletion or hands
 * out a download: the platform team can watch these queues, not act for a user.
 */
class PrivacyRequestMonitor
{
    public const PER_PAGE = 25;

    /**
     * Deletion requests, newest first. With a business: the requests that delete that business
     * (the request points at it, or it was made by its owner together with their businesses).
     */
    public function deletionRequests(?object $business = null, string $pageName = 'page'): LengthAwarePaginator
    {
        $query = DB::table('account_deletion_requests as r')
            ->leftJoin('users as u', 'u.id', '=', 'r.user_id')
            ->leftJoin('businesses as b', 'b.id', '=', 'r.business_id');
        if ($business) {
            $query->where(fn ($where) => $where
                ->where('r.business_id', $business->id)
                ->orWhere(fn ($owner) => $owner->where('r.user_id', $business->owner_user_id)->where('r.scope', 'account_and_businesses')));
        }

        return $query->orderByDesc('r.id')
            ->paginate(self::PER_PAGE, [
                'r.public_id', 'r.scope', 'r.status', 'r.requested_at', 'r.scheduled_deletion_at',
                'r.completed_at', 'r.cancelled_at', 'r.failure_reason',
                'u.name as user_name', 'u.email as user_email', 'u.status as user_status', 'u.deleted_at as user_deleted_at',
                'b.name as business_name',
            ], $pageName)
            ->through(fn (object $row): array => [
                'public_id' => $row->public_id,
                'user' => $this->person($row),
                'business_name' => $row->business_name,
                'scope' => $row->scope,
                'status' => $row->status,
                'requested_at' => $this->time($row->requested_at),
                'scheduled_deletion_at' => $this->time($row->scheduled_deletion_at),
                'completed_at' => $this->time($row->completed_at),
                'cancelled_at' => $this->time($row->cancelled_at),
                'failure_reason' => $row->failure_reason,
            ]);
    }

    /**
     * Data exports, newest first. With a business: the exports that contain that business
     * (the export points at it, or its owner asked for personal and business data).
     */
    public function exports(?object $business = null, string $pageName = 'page'): LengthAwarePaginator
    {
        $query = DB::table('data_exports as e')
            ->leftJoin('users as u', 'u.id', '=', 'e.requested_by')
            ->leftJoin('businesses as b', 'b.id', '=', 'e.business_id');
        if ($business) {
            $query->where(fn ($where) => $where
                ->where('e.business_id', $business->id)
                ->orWhere(fn ($owner) => $owner->where('e.requested_by', $business->owner_user_id)->where('e.scope', 'personal_and_business')));
        }

        return $query->orderByDesc('e.id')
            ->paginate(self::PER_PAGE, [
                'e.public_id', 'e.export_type', 'e.scope', 'e.status', 'e.filters', 'e.failure_reason',
                'e.created_at', 'e.completed_at', 'e.expires_at',
                'u.name as user_name', 'u.email as user_email', 'u.status as user_status', 'u.deleted_at as user_deleted_at',
                'b.name as business_name',
            ], $pageName)
            ->through(function (object $row): array {
                $filters = json_decode((string) $row->filters, true);
                $overdue = $row->status === DataExportService::STATUS_READY
                    && (! $row->expires_at || Carbon::parse($row->expires_at)->isPast());

                return [
                    'public_id' => $row->public_id,
                    'user' => $this->person($row),
                    'business_name' => $row->business_name,
                    'export_type' => $row->export_type,
                    'scope' => $row->scope,
                    'status' => $overdue ? DataExportService::STATUS_EXPIRED : $row->status,
                    // Only this one yes/no is read from the stored options; the rest stays private.
                    'include_security_log' => is_array($filters) && ! empty($filters['include_security_log']),
                    'created_at' => $this->time($row->created_at),
                    'completed_at' => $this->time($row->completed_at),
                    'expires_at' => $this->time($row->expires_at),
                    'failure_reason' => $row->status === DataExportService::STATUS_FAILED ? $row->failure_reason : null,
                ];
            });
    }

    /** The business a super admin page is about, by number or public id. Soft-deleted ones included. */
    public function business(string $id): ?object
    {
        return DB::table('businesses')
            ->where(fn ($where) => $where->where('public_id', $id)->orWhere('id', ctype_digit($id) ? (int) $id : 0))
            ->first(['id', 'public_id', 'name', 'status', 'owner_user_id', 'deleted_at']);
    }

    private function person(object $row): array
    {
        $erased = $row->user_name === null || $row->user_status === 'deleted' || $row->user_deleted_at !== null;

        return [
            'name' => $erased ? AccountErasureService::DELETED_USER_NAME : $row->user_name,
            'email' => $erased ? null : $row->user_email,
        ];
    }

    private function time(mixed $value): ?string
    {
        return filled($value) ? Carbon::parse($value)->format('d M Y, H:i') : null;
    }
}
