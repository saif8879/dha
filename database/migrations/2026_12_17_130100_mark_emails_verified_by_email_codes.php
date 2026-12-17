<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/*
 * Signing in with a code sent to an email address proves the person owns that mailbox, but until now
 * only the sign-up code marked an email as verified. People who signed up with their mobile number and
 * later signed in with an email code still showed an unverified email, so Google sign-in turned them away.
 *
 * This marks an email as verified only where a code sent to exactly that address (the user's current
 * email) was entered correctly. Nothing else changes.
 */
return new class extends Migration
{
    public function up(): void
    {
        $proven = DB::table('otp_requests')
            ->join('users', 'users.id', '=', 'otp_requests.user_id')
            ->where('otp_requests.channel', 'email')
            ->whereIn('otp_requests.purpose', ['login', 'registration'])
            ->whereNotNull('otp_requests.verified_at')
            ->whereNotNull('users.email')
            ->whereNull('users.email_verified_at')
            ->whereRaw('LOWER(TRIM(otp_requests.destination)) = LOWER(TRIM(users.email))')
            ->groupBy('users.id')
            ->selectRaw('users.id AS id, MIN(otp_requests.verified_at) AS verified_at')
            ->get();

        foreach ($proven as $row) {
            DB::table('users')->where('id', $row->id)->whereNull('email_verified_at')
                ->update(['email_verified_at' => $row->verified_at]);
        }
    }

    public function down(): void
    {
        // Nothing to undo: the addresses were proven by a code.
    }
};
