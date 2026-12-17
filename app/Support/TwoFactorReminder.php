<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/** The "turn on two-factor" reminder: shown to business owners without an authenticator, hidden for 30 days on request. */
class TwoFactorReminder
{
    public const HIDE_DAYS = 30;

    public static function due(?User $user): bool
    {
        if (! $user || $user->two_factor_confirmed_at) {
            return false;
        }
        if (! DB::table('businesses')->where('owner_user_id', $user->id)->whereNull('deleted_at')->exists()) {
            return false;
        }
        $dismissed = DB::table('user_ui_preferences')->where('user_id', $user->id)->value('two_factor_reminder_dismissed_at');

        return blank($dismissed) || Carbon::parse($dismissed)->addDays(self::HIDE_DAYS)->isPast();
    }

    public static function dismiss(User $user): void
    {
        DB::table('user_ui_preferences')->updateOrInsert(['user_id' => $user->id], ['two_factor_reminder_dismissed_at' => now(), 'updated_at' => now()]);
    }
}
