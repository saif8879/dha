<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('msgking_integrations', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('business_id')->unique();
            $table->text('read_api_key_encrypted')->nullable();
            $table->text('reply_api_key_encrypted')->nullable();
            $table->text('webhook_secret_encrypted')->nullable();
            $table->json('allowed_waba_ids')->nullable();
            $table->string('status', 20)->default('active');
            $table->timestamp('last_verified_at')->nullable();
            $table->text('last_error')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
            $table->index(['status', 'business_id']);
        });

        Schema::create('msgking_bulk_campaigns', function (Blueprint $table): void {
            $table->id();
            $table->string('public_id', 26)->unique();
            $table->unsignedBigInteger('business_id');
            $table->unsignedBigInteger('created_by');
            $table->string('waba_id', 120);
            $table->string('name', 160);
            $table->text('message_body');
            $table->string('status', 24)->default('draft');
            $table->unsignedInteger('total_recipients')->default(0);
            $table->unsignedInteger('queued_count')->default(0);
            $table->unsignedInteger('sent_count')->default(0);
            $table->unsignedInteger('failed_count')->default(0);
            $table->timestamp('scheduled_at')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->text('last_error')->nullable();
            $table->timestamps();
            $table->index(['business_id', 'status', 'scheduled_at'], 'idx_msgking_campaign_due');
        });

        Schema::create('msgking_bulk_recipients', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('campaign_id');
            $table->string('phone_number', 20);
            $table->string('status', 20)->default('pending');
            $table->string('idempotency_key', 64)->unique();
            $table->string('provider_message_id', 160)->nullable();
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestamp('sent_at')->nullable();
            $table->text('error')->nullable();
            $table->json('provider_response')->nullable();
            $table->timestamps();
            $table->unique(['campaign_id', 'phone_number']);
            $table->index(['campaign_id', 'status']);
        });

        Schema::create('msgking_webhook_events', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('business_id');
            $table->string('event_id', 160)->unique();
            $table->string('event_type', 80);
            $table->string('waba_id', 120)->nullable();
            $table->timestamp('provider_timestamp')->nullable();
            $table->json('payload');
            $table->timestamp('received_at');
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
            $table->index(['business_id', 'event_type', 'received_at'], 'idx_msgking_webhook_report');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('msgking_webhook_events');
        Schema::dropIfExists('msgking_bulk_recipients');
        Schema::dropIfExists('msgking_bulk_campaigns');
        Schema::dropIfExists('msgking_integrations');
    }
};
