<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_generation_audits', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('ai_generation_id')->unique()->constrained('ai_generations')->cascadeOnDelete();
            $table->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('provider_id')->constrained('ai_providers');
            $table->foreignId('model_id')->constrained('ai_models');
            $table->string('generation_type', 50);
            $table->string('status', 20);
            $table->longText('input_json')->nullable();
            $table->longText('prompt_text')->nullable();
            $table->longText('response_text')->nullable();
            $table->longText('response_json')->nullable();
            $table->unsignedBigInteger('input_tokens')->default(0);
            $table->unsignedBigInteger('output_tokens')->default(0);
            $table->unsignedBigInteger('total_tokens')->default(0);
            $table->unsignedBigInteger('provider_cost_minor')->default(0);
            $table->char('provider_currency', 3)->default('INR');
            $table->unsignedBigInteger('credits_charged')->default(0);
            $table->unsignedBigInteger('credit_value_inr_minor')->default(0);
            $table->timestamp('requested_at');
            $table->timestamp('responded_at')->nullable();
            $table->unsignedBigInteger('duration_ms')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamps();
            $table->index(['business_id', 'generation_type', 'requested_at'], 'ai_audit_business_type_requested');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_generation_audits');
    }
};
