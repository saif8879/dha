<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * credit_wallets.credit_alert_level: the last wallet alert sent (0 none, 1 low credit, 2 top-up needed),
 * so each alert goes out once when the balance falls past its level, not on every charge.
 * user_ui_preferences.two_factor_reminder_dismissed_at: when the person hid the "turn on two-factor" reminder.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('credit_wallets', function (Blueprint $table): void {
            $table->unsignedSmallInteger('credit_alert_level')->default(0);
        });
        Schema::table('user_ui_preferences', function (Blueprint $table): void {
            $table->timestamp('two_factor_reminder_dismissed_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('credit_wallets', function (Blueprint $table): void {
            $table->dropColumn('credit_alert_level');
        });
        Schema::table('user_ui_preferences', function (Blueprint $table): void {
            $table->dropColumn('two_factor_reminder_dismissed_at');
        });
    }
};
