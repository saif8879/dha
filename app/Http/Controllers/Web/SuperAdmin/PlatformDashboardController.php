<?php

namespace App\Http\Controllers\Web\SuperAdmin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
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

    // 168: Revenue & Subscription Dashboard
    public function revenueSubscription()
    {
        return view('super-admin.platform-dashboard.revenue-subscription-dashboard');
    }

    // 169: Usage & Credit Dashboard
    public function usageCredit()
    {
        return view('super-admin.platform-dashboard.usage-credit-dashboard');
    }

    // 170: AI Cost Dashboard
    public function aiCost()
    {
        return view('super-admin.platform-dashboard.ai-cost-dashboard');
    }

    // 171: WhatsApp Health Dashboard
    public function whatsappHealth()
    {
        return view('super-admin.platform-dashboard.whatsapp-health-dashboard');
    }

    // 172: Growth & Conversion Analytics
    public function growthConversion()
    {
        return view('super-admin.platform-dashboard.growth-conversion-analytics');
    }
}
