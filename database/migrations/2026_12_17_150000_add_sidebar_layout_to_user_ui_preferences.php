<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * How each person arranged the business menu: the order of its pages and the pages they hid.
 * Stored as {"order": [...keys], "hidden": [...keys]}; empty (null) means the standard menu.
 * The keys are the ones App\Services\Workspace\BusinessSidebar lists.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('user_ui_preferences', function (Blueprint $table): void {
            $table->json('sidebar_layout')->nullable()->after('theme');
        });
    }

    public function down(): void
    {
        Schema::table('user_ui_preferences', function (Blueprint $table): void {
            $table->dropColumn('sidebar_layout');
        });
    }
};
