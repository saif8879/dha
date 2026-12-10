<?php

namespace App\Http\Controllers\Web\SuperAdmin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class UserAccessController extends Controller
{
    // 183: Platform User List
    public function userList()
    {
        $users = DB::table('users')->paginate(15);
        return view('super-admin.user-access.platform-user-list', compact('users'));
    }

    // 184: User Details
    public function userDetails($id)
    {
        $user = DB::table('users')->where('id', $id)->first();
        return view('super-admin.user-access.user-details', compact('user'));
    }

    // 185: Verify / Suspend User
    public function verifySuspend($id)
    {
        return view('super-admin.user-access.verify-suspend-user', compact('id'));
    }

    // 186: User Businesses
    public function userBusinesses($id)
    {
        $businesses = DB::table('business_user')
            ->join('businesses', 'business_user.business_id', '=', 'businesses.id')
            ->where('business_user.user_id', $id)
            ->get();

        return view('super-admin.user-access.user-businesses', compact('businesses', 'id'));
    }

    // 187: User Sessions & Devices
    public function userSessionsDevices($id)
    {
        $sessions = DB::table('user_sessions')->where('user_id', $id)->get();
        return view('super-admin.user-access.user-sessions-devices', compact('sessions', 'id'));
    }

    // 188: Global Roles & Permissions
    public function globalRolesPermissions()
    {
        $roles = DB::table('roles')->whereNull('business_id')->get();
        return view('super-admin.user-access.global-roles-permissions', compact('roles'));
    }

    // 189: Platform Admin Accounts
    public function adminAccounts()
    {
        return view('super-admin.user-access.platform-admin-accounts');
    }

    // 190: Admin Permission Assignment
    public function adminPermissionAssignment()
    {
        return view('super-admin.user-access.admin-permission-assignment');
    }

    // 191: Referral Codes
    public function referralCodes()
    {
        $codes = DB::table('referral_codes')->get();
        return view('super-admin.user-access.referral-codes', compact('codes'));
    }

    // 192: Referral Usage
    public function referralUsage()
    {
        $uses = DB::table('referral_uses')->get();
        return view('super-admin.user-access.referral-usage', compact('uses'));
    }
}
