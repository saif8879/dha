<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('brand_ambassadors', function (Blueprint $table) {
            $table->index('purchased_by_business_id', 'brand_ambassadors_purchased_by_business_id_index');
            $table->dropUnique('brand_ambassadors_purchased_by_business_id_unique');
        });
        Schema::table('brand_ambassadors', function (Blueprint $table) {
            $table->unsignedBigInteger('legacy_source_id')->nullable()->unique()->after('public_id');
            $table->string('industry', 150)->nullable()->after('tagline');
        });
    }

    public function down(): void
    {
        Schema::table('brand_ambassadors', function (Blueprint $table) {
            $table->dropColumn(['legacy_source_id', 'industry']);
            $table->unique('purchased_by_business_id');
            $table->dropIndex('brand_ambassadors_purchased_by_business_id_index');
        });
    }
};
