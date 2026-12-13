<?php

namespace App\Http\Controllers\Web\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Services\WebParity\ListsPlatformRecords;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class UserAccessController extends Controller
{
    use ListsPlatformRecords;

    // 187: User Sessions & Devices
    public function userSessionsDevices(string $id): View
    {
        $user = DB::table('users')->where(ctype_digit($id) ? 'id' : 'public_id', $id)->whereNull('deleted_at')->first(['id', 'name']);
        abort_unless($user, 404);
        $rows = DB::table('user_sessions')->where('user_id', $user->id)->orderByDesc('last_activity_at')->orderByDesc('id')
            ->select('id', 'device_name', 'platform', 'app_version', 'last_activity_at', 'expires_at', 'revoked_at')->paginate(25)
            ->through(function ($row) {
                $row->state = $row->revoked_at ? 'Signed out' : ($row->expires_at && Carbon::parse($row->expires_at)->isPast() ? 'Ended' : 'Signed in');

                return $this->labels($this->dates($row, ['last_activity_at']), ['platform']);
            });

        return $this->platformPage('Sign-ins of '.$user->name, 'Devices this user signed in on.', $rows,
            ['device_name' => 'Device', 'platform' => 'Platform', 'app_version' => 'App version', 'last_activity_at' => 'Last active', 'state' => 'State'],
            ['Open user' => route('platform-admin.users.show', $user->id)]);
    }

    // 189: Platform Admin Accounts
    public function adminAccounts(): View
    {
        $rows = DB::table('users')->whereNull('deleted_at')->whereNotNull('platform_role')->where('platform_role', '!=', 'user')->orderBy('name')->orderBy('id')
            ->select('id', 'name', 'email', 'platform_role', 'status', 'two_factor_confirmed_at', 'last_login_at')->paginate(25)
            ->through(function ($row) {
                $row->two_factor = $row->two_factor_confirmed_at ? 'On' : 'Off';

                return $this->labels($this->dates($row, ['last_login_at']), ['platform_role', 'status']);
            });

        return $this->platformPage('Platform Team', 'Accounts that can open the platform panel.', $rows,
            ['name' => 'Name', 'email' => 'Email', 'platform_role' => 'Role', 'status' => 'Status', 'two_factor' => 'Two-factor', 'last_login_at' => 'Last sign-in'],
            ['All users' => route('platform-admin.users.index')], null, [],
            ['name' => 'platform-admin.users.show', 'key' => 'id', 'label' => 'Open user']);
    }

    // 191: Referral Codes
    public function referralCodes(): View
    {
        $rows = DB::table('referral_codes')->leftJoin('users', 'users.id', '=', 'referral_codes.owner_user_id')->orderByDesc('referral_codes.id')
            ->select('referral_codes.id', 'referral_codes.code', 'users.name as owner_name', 'referral_codes.campaign_name', 'referral_codes.used_count', 'referral_codes.max_uses', 'referral_codes.status', 'referral_codes.expires_at')->paginate(25)
            ->through(function ($row) {
                $row->max_uses ??= 'No limit';
                $this->labels($this->dates($row, ['expires_at']), ['status']);
                $row->expires_at ??= 'No end date';

                return $row;
            });

        return $this->platformPage('Referral Codes', 'Codes people share to invite others.', $rows,
            ['code' => 'Code', 'owner_name' => 'Owner', 'campaign_name' => 'Campaign', 'used_count' => 'Used', 'max_uses' => 'Limit', 'status' => 'Status', 'expires_at' => 'Ends on'],
            ['Who used a code' => route('super-admin.user-access.referral-usage'), 'Brand ambassadors' => route('platform-admin.brand-ambassadors.index')]);
    }

    // 192: Referral Usage
    public function referralUsage(): View
    {
        $rows = DB::table('referral_uses')->leftJoin('referral_codes', 'referral_codes.id', '=', 'referral_uses.referral_code_id')->leftJoin('users', 'users.id', '=', 'referral_uses.referred_user_id')->orderByDesc('referral_uses.id')
            ->select('referral_uses.id', 'referral_uses.created_at', 'referral_codes.code', 'users.name as user_name', 'referral_uses.reward_status', 'referral_uses.qualified_at')->paginate(25)
            ->through(fn ($row) => $this->labels($this->dates($row, ['created_at', 'qualified_at']), ['reward_status']));

        return $this->platformPage('Referral Use', 'People who joined with a referral code.', $rows,
            ['created_at' => 'Date', 'code' => 'Code', 'user_name' => 'New user', 'reward_status' => 'Reward', 'qualified_at' => 'Reward earned on'],
            ['Referral codes' => route('super-admin.user-access.referral-codes')]);
    }
}
