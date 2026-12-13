<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Branch addresses get a typed city and state, the same as business addresses. The form asks for no country. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('branch_addresses', function (Blueprint $table) {
            foreach (['city_name', 'state_name'] as $column) {
                if (! Schema::hasColumn('branch_addresses', $column)) {
                    $table->string($column, 150)->nullable();
                }
            }
            $table->unsignedBigInteger('country_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('branch_addresses', fn (Blueprint $table) => $table->dropColumn(['city_name', 'state_name']));
    }
};
