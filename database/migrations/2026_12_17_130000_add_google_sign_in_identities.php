<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Google sign-in.
 * - user_oauth_identities: which Google account (its stable "sub" id) belongs to which Dhanode user.
 *   One Google account can belong to one user only, and a user has at most one Google account.
 * - users.terms_accepted_via: where the 18+ / Terms / Privacy confirmation was given
 *   (web_registration, app_registration or google_oauth).
 * - One account per email address, whatever the capital letters (PostgreSQL and SQLite compare
 *   case-sensitively; MySQL already ignores case).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_oauth_identities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('provider', 30);
            $table->string('provider_user_id', 190);
            $table->string('email', 190)->nullable();
            $table->timestamp('linked_at')->nullable();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamps();
            $table->unique(['provider', 'provider_user_id'], 'uq_user_oauth_identities_provider_subject');
            $table->unique(['user_id', 'provider'], 'uq_user_oauth_identities_user_provider');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('terms_accepted_via', 30)->nullable()->after('terms_version');
        });

        if (in_array(DB::getDriverName(), ['pgsql', 'sqlite'], true)) {
            $duplicates = DB::table('users')->whereNotNull('email')->selectRaw('LOWER(email) AS address')
                ->groupByRaw('LOWER(email)')->havingRaw('COUNT(*) > 1')->get()->count();
            if ($duplicates > 0) {
                throw new RuntimeException("$duplicates email address(es) belong to more than one account when capital letters are ignored. "
                    .'Change or merge those accounts, then run the migration again.');
            }
            DB::statement('CREATE UNIQUE INDEX uq_users_email_lower ON users (LOWER(email))');
        }
    }

    public function down(): void
    {
        if (in_array(DB::getDriverName(), ['pgsql', 'sqlite'], true)) {
            DB::statement('DROP INDEX IF EXISTS uq_users_email_lower');
        }
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('terms_accepted_via');
        });
        Schema::dropIfExists('user_oauth_identities');
    }
};
