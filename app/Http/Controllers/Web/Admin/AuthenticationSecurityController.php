<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AuthenticationSecurityController extends Controller
{
    public function index(): View
    {
        $now = now();
        $metrics = [
            'active_sessions' => DB::table('user_sessions')->whereNull('revoked_at')->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', $now))->count(),
            'revoked_sessions' => DB::table('user_sessions')->whereNotNull('revoked_at')->count(),
            'two_factor_users' => DB::table('users')->whereNotNull('two_factor_confirmed_at')->count(),
            'pending_registrations' => DB::table('users')->where('status', 'pending')->count(),
            'otp_success_24h' => DB::table('otp_requests')->whereNotNull('verified_at')->where('created_at', '>=', $now->copy()->subDay())->count(),
            'otp_failed_24h' => DB::table('otp_requests')->where('attempts', '>', 0)->where('created_at', '>=', $now->copy()->subDay())->count(),
        ];
        $events = DB::table('otp_requests')->select('id', 'channel', 'purpose', 'destination', 'attempts', 'max_attempts', 'verified_at', 'expires_at', 'created_at')
            ->latest('id')->limit(50)->get()->map(function ($event) {
                $value = (string) $event->destination;
                $event->destination = str_contains($value, '@') ? substr($value, 0, 1).'***'.strstr($value, '@') : '******'.substr($value, -4);

                return $event;
            });

        return view('admin-panel.authentication-security.index', compact('metrics', 'events'));
    }
}
