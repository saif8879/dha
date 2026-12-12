<?php

namespace App\Http\Controllers\Web\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Services\Privacy\PrivacyRequestMonitor;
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
    public function businessDetails(string $id, PrivacyRequestMonitor $monitor)
    {
        $business = $monitor->business($id);
        abort_unless($business && ! $business->deleted_at, 404);

        return redirect()->route('platform-admin.businesses.show', ['business' => $business->public_id]);
    }

    // 175: Approve / Suspend Business
    public function approveSuspend()
    {
        return redirect()->route('platform-admin.businesses.index');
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

    // 181: Business Data Export (read-only: the platform team cannot download a user's export)
    public function dataExport($id, PrivacyRequestMonitor $monitor)
    {
        $business = $monitor->business((string) $id);
        abort_unless($business, 404, 'Business not found.');
        $exports = $monitor->exports($business);

        return view('super-admin.business-management.business-data-export', compact('business', 'exports'));
    }

    // 182: Business Deletion / Anonymization (read-only: deletion is only ever started by the account owner)
    public function deletionAnonymization($id, PrivacyRequestMonitor $monitor)
    {
        $business = $monitor->business((string) $id);
        abort_unless($business, 404, 'Business not found.');
        $requests = $monitor->deletionRequests($business);

        return view('super-admin.business-management.business-deletion-anonymization', compact('business', 'requests'));
    }
}
