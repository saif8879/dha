<?php

namespace App\Services\Audit;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Sign-ups and sign-ins in a business's Activity Log (Settings > Activity Log), so the owner can see who opened
 * the business and who signed in, and when. Before this a new account's Activity Log was empty.
 * Call it after the sign-up or sign-in is saved: a failure here is reported and never stops anyone signing in.
 */
final class AccountActivityLog
{
    public const BUSINESS_CREATED = 'business.created';

    public const SIGNED_IN_WEBSITE = 'auth.signed_in.website';

    public const SIGNED_IN_APP = 'auth.signed_in.app';

    /** @param 'website'|'app' $via */
    public function businessCreated(int $businessId, int $userId, Request $request, string $via): void
    {
        $this->write($businessId, $userId, self::BUSINESS_CREATED, ['via' => $via], $request);
    }

    /**
     * One row, in the business the person's session opens into: the one the business panel picks first
     * (their primary business, then by name). Other businesses they belong to do not see this sign-in.
     *
     * @param 'website'|'app' $via
     */
    public function signedIn(User $user, Request $request, string $via): void
    {
        $businessId = rescue(fn () => DB::table('businesses')
            ->leftJoin('business_user', function ($join) use ($user): void {
                $join->on('business_user.business_id', '=', 'businesses.id')->where('business_user.user_id', '=', $user->id);
            })
            ->whereNull('businesses.deleted_at')
            ->where(fn ($query) => $query->where('businesses.owner_user_id', $user->id)
                ->orWhere('business_user.employment_status', 'active'))
            ->orderByDesc('business_user.is_primary')->orderBy('businesses.name')
            ->value('businesses.id'), null);
        if ($businessId) {
            $this->write((int) $businessId, (int) $user->id, $via === 'app' ? self::SIGNED_IN_APP : self::SIGNED_IN_WEBSITE, [], $request);
        }
    }

    private function write(int $businessId, int $userId, string $event, array $values, Request $request): void
    {
        rescue(fn () => DB::table('audit_logs')->insert([
            'business_id' => $businessId, 'branch_id' => null, 'user_id' => $userId, 'event' => $event,
            'auditable_type' => null, 'auditable_id' => null, 'old_values' => null,
            'new_values' => $values === [] ? null : json_encode($values, JSON_UNESCAPED_SLASHES),
            'url' => Str::limit($request->path(), 250, ''), 'ip_address' => $request->ip(),
            'user_agent' => Str::limit((string) $request->userAgent(), 1000, ''),
            'request_id' => $request->header('X-Request-Id') ?: (string) Str::uuid(), 'created_at' => now(),
        ]));
    }
}
