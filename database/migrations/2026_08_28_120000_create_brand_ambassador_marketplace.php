<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('brand_ambassadors', function (Blueprint $table) {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->string('name');
            $table->string('tagline')->nullable();
            $table->text('description')->nullable();
            $table->text('appearance_prompt');
            $table->string('image_url', 2048);
            $table->unsignedBigInteger('monthly_credits');
            $table->string('status')->default('available')->index();
            $table->foreignId('purchased_by_business_id')->nullable()->unique()->constrained('businesses')->nullOnDelete();
            $table->timestamp('purchased_at')->nullable();
            $table->timestamps();
        });

        Schema::create('brand_ambassador_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->foreignId('brand_ambassador_id')->unique()->constrained()->restrictOnDelete();
            $table->foreignId('business_id')->constrained('businesses')->restrictOnDelete();
            $table->foreignId('credit_transaction_id')->nullable()->constrained('credit_transactions')->nullOnDelete();
            $table->unsignedBigInteger('monthly_credits');
            $table->string('status')->default('active');
            $table->timestamp('current_period_start');
            $table->timestamp('current_period_end');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('brand_ambassador_subscriptions');
        Schema::dropIfExists('brand_ambassadors');
    }
};
