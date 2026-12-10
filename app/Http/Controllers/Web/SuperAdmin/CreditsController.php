<?php

namespace App\Http\Controllers\Web\SuperAdmin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CreditsController extends Controller
{
    // 217: Credit Wallets
    public function wallets()
    {
        $wallets = DB::table('credit_wallets')->paginate(15);
        return view('super-admin.credits.credit-wallets', compact('wallets'));
    }

    // 218: Credit Ledger
    public function ledger()
    {
        $ledger = DB::table('credit_transactions')->paginate(15);
        return view('super-admin.credits.credit-ledger', compact('ledger'));
    }

    // 219: Credit Reservations
    public function reservations()
    {
        $reservations = DB::table('credit_reservations')->get();
        return view('super-admin.credits.credit-reservations', compact('reservations'));
    }

    // 220: Credit Rate Cards
    public function rateCards()
    {
        $cards = DB::table('credit_rate_cards')->get();
        return view('super-admin.credits.credit-rate-cards', compact('cards'));
    }

    // 221: Manual Credit Adjustment
    public function manualAdjustment()
    {
        return view('super-admin.credits.manual-credit-adjustment');
    }

    // 222: Credit Expiry & Liability Report
    public function expiryLiabilityReport()
    {
        return view('super-admin.credits.credit-expiry-liability-report');
    }
}
