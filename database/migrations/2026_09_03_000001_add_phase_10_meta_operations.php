<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('social_oauth_states', function (Blueprint $table) {
            $table->text('code_verifier_encrypted')->nullable()->after('redirect_uri');
        });
        Schema::create('meta_operations', function (Blueprint $table) {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->unsignedBigInteger('business_id');
            $table->unsignedBigInteger('campaign_id')->nullable();
            $table->unsignedBigInteger('requested_by')->nullable();
            $table->string('operation', 50);
            $table->string('idempotency_key', 100);
            $table->string('status', 30)->default('queued');
            $table->unsignedInteger('attempts')->default(0);
            $table->json('payload')->nullable();
            $table->json('provider_response')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->unique(['business_id', 'operation', 'idempotency_key'], 'meta_operation_idempotency');
            $table->index(['business_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('meta_operations');
        Schema::table('social_oauth_states', function (Blueprint $table) {
            $table->dropColumn('code_verifier_encrypted');
        });
    }
};