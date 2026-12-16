<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('website_demo_requests', function (Blueprint $table) {
            $table->string('booked_for', 80)->nullable();
        });
        Schema::table('google_calendar_connections', function (Blueprint $table) {
            $table->json('availability')->nullable();
        });
        Schema::create('google_sync_sources', function (Blueprint $table) {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->foreignId('connection_id')->constrained('integration_connections')->cascadeOnDelete();
            $table->string('source_key', 64);
            $table->unique(['connection_id', 'source_key']);
            $table->json('options');
            $table->boolean('enabled')->default(false);
            $table->timestamp('synced_at')->nullable();
            $table->json('report')->nullable();
            $table->string('error')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::table('website_demo_requests', fn (Blueprint $table) => $table->dropColumn('booked_for'));
        Schema::dropIfExists('google_sync_sources');
        Schema::table('google_calendar_connections', fn (Blueprint $table) => $table->dropColumn('availability'));
    }
};
