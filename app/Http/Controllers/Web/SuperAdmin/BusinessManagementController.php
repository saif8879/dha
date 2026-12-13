<?php

namespace App\Http\Controllers\Web\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Services\Privacy\PrivacyRequestMonitor;

class BusinessManagementController extends Controller
{
    // 174, 176-178 and 180: the business page shows its details, team, branches and credits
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
