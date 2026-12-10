<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('credit_packs', function (Blueprint $table) {
            $table->id(); $table->char('public_id', 26)->unique(); $table->string('code')->unique(); $table->string('name');
            $table->unsignedBigInteger('credits'); $table->unsignedBigInteger('price_minor'); $table->char('currency', 3)->default('INR');
            $table->boolean('is_active')->default(true); $table->boolean('is_featured')->default(false); $table->unsignedInteger('sort_order')->default(0); $table->json('metadata')->nullable(); $table->timestamps();
        });
        foreach ([['starter', 'Starter Pack', 500, 99900, false], ['growth', 'Growth Booster', 2000, 299900, true], ['scale', 'Enterprise Scale', 10000, 999900, false]] as $index => $pack) {
            DB::table('credit_packs')->insert(['public_id' => (string) Str::ulid(), 'code' => $pack[0], 'name' => $pack[1], 'credits' => $pack[2], 'price_minor' => $pack[3], 'currency' => 'INR', 'is_active' => true, 'is_featured' => $pack[4], 'sort_order' => $index + 1, 'created_at' => now(), 'updated_at' => now()]);
        }
    }
    public function down(): void { Schema::dropIfExists('credit_packs'); }
};
