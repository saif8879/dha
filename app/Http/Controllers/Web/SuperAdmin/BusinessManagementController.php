<?php

namespace App\Http\Controllers\Web\SuperAdmin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BusinessManagementController extends Controller
{
    // 173: Business List
    public function businessList()
    {
        $businesses = DB::table('businesses')->paginate(15);
        return view('super-admin.business-management.business-list', compact('businesses'));
    }

    // 174: Business Details
    public function businessDetails($id)
    {
        $business = DB::table('businesses')->where('id', $id)->first();
        return view('super-admin.business-management.business-details', compact('business'));
    }

    // 175: Approve / Suspend Business
    public function approveSuspend()
    {
        return view('super-admin.business-management.approve-suspend-business');
    }

    // 176: Business Users & Memberships
    public function usersMemberships($id)
    {
        $members = DB::table('business_user')
            ->join('users', 'business_user.user_id', '=', 'users.id')
            ->where('business_user.business_id', $id)
            ->get();

        return view('super-admin.business-management.business-users-memberships', compact('members', 'id'));
    }

    // 177: Business Branches
    public function branches($id)
    {
        $branches = DB::table('branches')->where('business_id', $id)->get();
        return view('super-admin.business-management.business-branches', compact('branches', 'id'));
    }

    // 178: Business Usage
    public function usage($id)
    {
        return view('super-admin.business-management.business-usage', compact('id'));
    }

    // 179: Business Subscription Override
    public function subscriptionOverride($id)
    {
        return view('super-admin.business-management.business-subscription-override', compact('id'));
    }

    // 180: Business Credits Adjustment
    public function creditsAdjustment($id)
    {
        return view('super-admin.business-management.business-credits-adjustment', compact('id'));
    }

    // 181: Business Data Export
    public function dataExport($id)
    {
        return view('super-admin.business-management.business-data-export', compact('id'));
    }

    // 182: Business Deletion / Anonymization
    public function deletionAnonymization($id)
    {
        return view('super-admin.business-management.business-deletion-anonymization', compact('id'));
    }
}
