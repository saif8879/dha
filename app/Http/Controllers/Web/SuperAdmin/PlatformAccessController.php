<?php

namespace App\Http\Controllers\Web\SuperAdmin;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;

class PlatformAccessController extends Controller
{
    // 165: Admin Sessions
    public function sessions()
    {
        $sessions = DB::table('user_sessions')->where('user_id', auth()->id())
            ->latest('last_activity_at')->orderByDesc('id')
            ->paginate(25, ['device_name', 'platform', 'last_activity_at', 'expires_at', 'revoked_at']);

        return view('super-admin.platform-access.admin-sessions', compact('sessions'));
    }
}
