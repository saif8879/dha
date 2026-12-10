<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void { Schema::table('ad_accounts', fn (Blueprint $table) => $table->unsignedBigInteger('social_account_id')->nullable()->change()); }
    public function down(): void { /* Manual accounts cannot safely be made non-null again. */ }
};
