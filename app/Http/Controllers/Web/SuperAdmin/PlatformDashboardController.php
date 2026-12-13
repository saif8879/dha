<?php

namespace App\Http\Controllers\Web\SuperAdmin;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;

class PlatformDashboardController extends Controller
{
    // 167: Platform Overview Dashboard
    public function overview()
    {
        $totalBusinesses = DB::table('businesses')->count();
        $totalUsers = DB::table('users')->count();
        $totalSubscriptions = DB::table('subscriptions')->count();

        return view('super-admin.platform-dashboard.platform-overview-dashboard', compact('totalBusinesses', 'totalUsers', 'totalSubscriptions'));
    }
}
