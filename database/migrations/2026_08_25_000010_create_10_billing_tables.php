<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plans', function (Blueprint $table) {
            $table->id();
            $table->char('public_id', 26);
            $table->string('code', 255)->unique();
            $table->string('name', 255)->nullable();
            $table->string('description', 255)->nullable();
            $table->string('billing_interval', 255)->nullable();
            $table->bigInteger('price_minor');
            $table->char('currency', 3);
            $table->integer('trial_days');
            $table->string('is_active', 255)->nullable();
            $table->string('is_featured', 255)->nullable();
            $table->string('sort_order', 255)->nullable();
            $table->timestamps();
        });

        Schema::create('features', function (Blueprint $table) {
            $table->id();
            $table->string('code', 255)->unique();
            $table->string('name', 255)->nullable();
            $table->string('feature_type', 255)->nullable();
            $table->string('unit', 255)->nullable();
            $table->string('description', 255)->nullable();
            $table->timestamps();
        });

        Schema::create('plan_features', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('plan_id');
            $table->unsignedBigInteger('feature_id');
            $table->string('is_enabled', 255)->nullable();
            $table->bigInteger('limit_value')->nullable();
            $table->json('config')->nullable();
        });

        Schema::create('subscriptions', function (Blueprint $table) {
            $table->id();
            $table->char('public_id', 26);
            $table->unsignedBigInteger('business_id');
            $table->unsignedBigInteger('plan_id');
            $table->string('provider', 255)->nullable();
            $table->string('provider_subscription_id', 255)->nullable();
            $table->string('status', 255)->nullable();
            $table->string('starts_at', 255)->nullable();
            $table->string('trial_ends_at', 255)->nullable();
            $table->string('current_period_start', 255)->nullable();
            $table->string('current_period_end', 255)->nullable();
            $table->string('cancelled_at', 255)->nullable();
            $table->string('ends_at', 255)->nullable();
            $table->string('auto_renew', 255)->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
        });

        Schema::create('subscription_changes', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('subscription_id');
            $table->unsignedBigInteger('old_plan_id')->nullable();
            $table->unsignedBigInteger('new_plan_id');
            $table->string('change_type', 255)->nullable();
            $table->string('effective_at', 255)->nullable();
            $table->bigInteger('proration_amount_minor');
            $table->unsignedBigInteger('requested_by');
            $table->json('metadata')->nullable();
            $table->timestamps();
        });

        Schema::create('credit_wallets', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('business_id')->unique();
            $table->bigInteger('balance');
            $table->bigInteger('reserved_balance');
            $table->bigInteger('lifetime_purchased');
            $table->bigInteger('lifetime_consumed');
            $table->string('last_transaction_at', 255)->nullable();
            $table->bigInteger('version');
            $table->timestamps();
        });

        Schema::create('credit_transactions', function (Blueprint $table) {
            $table->id();
            $table->char('public_id', 26);
            $table->unsignedBigInteger('business_id');
            $table->unsignedBigInteger('wallet_id');
            $table->string('transaction_type', 255)->nullable();
            $table->string('direction', 255)->nullable();
            $table->bigInteger('credits');
            $table->bigInteger('balance_before');
            $table->bigInteger('balance_after');
            $table->string('reference_type', 255)->nullable();
            $table->string('reference_id', 255)->nullable();
            $table->string('idempotency_key', 255)->unique();
            $table->string('description', 255)->nullable();
            $table->string('expires_at', 255)->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->json('metadata')->nullable();
            $table->string('created_at', 255)->nullable();
        });

        Schema::create('credit_reservations', function (Blueprint $table) {
            $table->id();
            $table->char('public_id', 26);
            $table->unsignedBigInteger('business_id');
            $table->unsignedBigInteger('wallet_id');
            $table->bigInteger('credits');
            $table->string('purpose', 255)->nullable();
            $table->string('reference_type', 255)->nullable();
            $table->string('reference_id', 255)->nullable();
            $table->string('idempotency_key', 255)->unique();
            $table->string('status', 255)->nullable();
            $table->string('reserved_at', 255)->nullable();
            $table->string('expires_at', 255)->nullable();
            $table->string('consumed_at', 255)->nullable();
            $table->string('released_at', 255)->nullable();
            $table->timestamps();
        });

        Schema::create('credit_rate_cards', function (Blueprint $table) {
            $table->id();
            $table->string('feature_code', 255)->nullable();
            $table->unsignedBigInteger('provider_id')->nullable();
            $table->unsignedBigInteger('model_id')->nullable();
            $table->string('unit_type', 255)->nullable();
            $table->bigInteger('unit_size');
            $table->bigInteger('credits_per_unit');
            $table->bigInteger('minimum_credits');
            $table->string('effective_from', 255)->nullable();
            $table->string('effective_until', 255)->nullable();
            $table->string('is_active', 255)->nullable();
            $table->timestamps();
        });

        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->char('public_id', 26);
            $table->unsignedBigInteger('business_id');
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('plan_id')->nullable();
            $table->string('order_number', 255)->unique();
            $table->string('order_type', 255)->nullable();
            $table->bigInteger('subtotal_minor');
            $table->bigInteger('tax_minor');
            $table->bigInteger('discount_minor');
            $table->bigInteger('total_minor');
            $table->string('currency', 255)->nullable();
            $table->string('status', 255)->nullable();
            $table->unsignedBigInteger('coupon_id')->nullable();
            $table->timestamps();
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->char('public_id', 26);
            $table->unsignedBigInteger('business_id');
            $table->unsignedBigInteger('order_id');
            $table->string('provider', 255)->nullable();
            $table->string('provider_payment_id', 255)->nullable();
            $table->string('provider_order_id', 255)->nullable();
            $table->bigInteger('amount_minor');
            $table->string('currency', 255)->nullable();
            $table->string('method', 255)->nullable();
            $table->string('status', 255)->nullable();
            $table->string('paid_at', 255)->nullable();
            $table->string('failed_at', 255)->nullable();
            $table->string('failure_reason', 255)->nullable();
            $table->json('provider_payload')->nullable();
            $table->timestamps();
        });

        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->char('public_id', 26);
            $table->unsignedBigInteger('business_id');
            $table->unsignedBigInteger('order_id');
            $table->string('invoice_number', 255)->unique();
            $table->string('invoice_date', 255)->nullable();
            $table->string('due_date', 255)->nullable();
            $table->bigInteger('subtotal_minor');
            $table->bigInteger('tax_minor');
            $table->bigInteger('total_minor');
            $table->string('currency', 255)->nullable();
            $table->json('billing_details');
            $table->string('file_path', 255)->nullable();
            $table->string('status', 255)->nullable();
            $table->string('paid_at', 255)->nullable();
            $table->timestamps();
        });

        Schema::create('coupons', function (Blueprint $table) {
            $table->id();
            $table->string('code', 255)->unique();
            $table->string('name', 255)->nullable();
            $table->string('discount_type', 255)->nullable();
            $table->bigInteger('discount_value');
            $table->string('max_discount_minor', 255)->nullable();
            $table->string('usage_limit', 255)->nullable();
            $table->string('usage_count', 255)->nullable();
            $table->string('per_business_limit', 255)->nullable();
            $table->string('minimum_order_minor', 255)->nullable();
            $table->string('starts_at', 255)->nullable();
            $table->string('expires_at', 255)->nullable();
            $table->string('is_active', 255)->nullable();
            $table->json('config')->nullable();
            $table->timestamps();
        });

        Schema::create('coupon_uses', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('coupon_id');
            $table->unsignedBigInteger('business_id');
            $table->unsignedBigInteger('order_id');
            $table->bigInteger('discount_minor');
            $table->string('used_at', 255)->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('coupon_uses');
        Schema::dropIfExists('coupons');
        Schema::dropIfExists('invoices');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('orders');
        Schema::dropIfExists('credit_rate_cards');
        Schema::dropIfExists('credit_reservations');
        Schema::dropIfExists('credit_transactions');
        Schema::dropIfExists('credit_wallets');
        Schema::dropIfExists('subscription_changes');
        Schema::dropIfExists('subscriptions');
        Schema::dropIfExists('plan_features');
        Schema::dropIfExists('features');
        Schema::dropIfExists('plans');
    }
};
