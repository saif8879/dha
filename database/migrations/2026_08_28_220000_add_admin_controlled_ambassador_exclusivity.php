<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (! Schema::hasColumn('brand_ambassadors', 'is_exclusive')) {
            Schema::table('brand_ambassadors', function (Blueprint $table) {
                $table->boolean('is_exclusive')->default(false)->after('monthly_credits')->index();
            });
        }
        DB::table('brand_ambassadors')->where('status', 'sold')->update(['is_exclusive' => true]);
        Schema::table('brand_ambassador_subscriptions', function (Blueprint $table) {
            $table->dropForeign(['brand_ambassador_id']);
            $table->dropUnique(['brand_ambassador_id']);
            $table->unique(['brand_ambassador_id', 'business_id'], 'brand_ambassador_business_unique');
            $table->foreign('brand_ambassador_id')->references('id')->on('brand_ambassadors')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('brand_ambassador_subscriptions', function (Blueprint $table) {
            $table->dropForeign(['brand_ambassador_id']);
            $table->dropUnique('brand_ambassador_business_unique');
            $table->unique('brand_ambassador_id');
            $table->foreign('brand_ambassador_id')->references('id')->on('brand_ambassadors')->restrictOnDelete();
        });
        Schema::table('brand_ambassadors', function (Blueprint $table) {
            $table->dropIndex(['is_exclusive']);
            $table->dropColumn('is_exclusive');
        });
    }
};