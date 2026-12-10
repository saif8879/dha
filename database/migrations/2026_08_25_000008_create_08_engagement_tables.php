<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('feedback_forms', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('business_id');
            $table->string('name', 255)->nullable();
            $table->string('trigger_type', 255)->nullable();
            $table->json('questions');
            $table->unsignedBigInteger('whatsapp_template_id')->nullable();
            $table->string('is_default', 255)->nullable();
            $table->string('is_active', 255)->nullable();
            $table->timestamps();
        });

        Schema::create('feedback_requests', function (Blueprint $table) {
            $table->id();
            $table->char('public_id', 26);
            $table->unsignedBigInteger('business_id');
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->unsignedBigInteger('customer_id');
            $table->unsignedBigInteger('lead_id')->nullable();
            $table->unsignedBigInteger('customer_service_id')->nullable();
            $table->unsignedBigInteger('feedback_form_id');
            $table->string('token_hash', 255)->nullable();
            $table->string('channel', 255)->nullable();
            $table->string('scheduled_at', 255)->nullable();
            $table->string('sent_at', 255)->nullable();
            $table->string('opened_at', 255)->nullable();
            $table->string('completed_at', 255)->nullable();
            $table->string('expires_at', 255)->nullable();
            $table->string('status', 255)->nullable();
            $table->timestamps();
        });

        Schema::create('feedback_responses', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('feedback_request_id');
            $table->decimal('rating', 4, 2)->nullable();
            $table->tinyInteger('nps_score')->nullable();
            $table->json('response_data');
            $table->longText('comment')->nullable();
            $table->string('sentiment', 255)->nullable();
            $table->decimal('potential_score', 8, 4)->nullable();
            $table->string('submitted_at', 255)->nullable();
            $table->timestamps();
        });

        Schema::create('reengagement_scores', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('business_id');
            $table->unsignedBigInteger('customer_id');
            $table->decimal('score', 8, 4);
            $table->string('segment', 255)->nullable();
            $table->json('calculation_factors');
            $table->string('calculated_at', 255)->nullable();
            $table->string('expires_at', 255)->nullable();
            $table->timestamps();
        });

        Schema::create('reengagement_campaigns', function (Blueprint $table) {
            $table->id();
            $table->char('public_id', 26);
            $table->unsignedBigInteger('business_id');
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->string('name', 255)->nullable();
            $table->json('segment_conditions');
            $table->json('message_strategy');
            $table->unsignedBigInteger('whatsapp_template_id')->nullable();
            $table->string('status', 255)->nullable();
            $table->string('scheduled_at', 255)->nullable();
            $table->string('started_at', 255)->nullable();
            $table->string('completed_at', 255)->nullable();
            $table->unsignedBigInteger('created_by');
            $table->timestamps();
        });

        Schema::create('reengagement_campaign_customers', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('campaign_id');
            $table->unsignedBigInteger('customer_id');
            $table->string('score_at_selection', 255)->nullable();
            $table->string('status', 255)->nullable();
            $table->string('scheduled_at', 255)->nullable();
            $table->string('sent_at', 255)->nullable();
            $table->string('responded_at', 255)->nullable();
            $table->unsignedBigInteger('converted_lead_id')->nullable();
            $table->string('failure_reason', 255)->nullable();
            $table->timestamps();
        });

        Schema::create('greeting_automations', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('business_id');
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->string('event_type', 255)->nullable();
            $table->string('name', 255)->nullable();
            $table->unsignedBigInteger('whatsapp_template_id')->nullable();
            $table->text('message_prompt')->nullable();
            $table->time('send_time');
            $table->integer('days_before');
            $table->json('offer_details')->nullable();
            $table->string('is_active', 255)->nullable();
            $table->timestamps();
        });

        Schema::create('scheduled_customer_messages', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('business_id');
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->unsignedBigInteger('customer_id');
            $table->string('automation_type', 255)->nullable();
            $table->string('automation_id', 255)->nullable();
            $table->string('channel', 255)->nullable();
            $table->string('scheduled_at', 255)->nullable();
            $table->longText('message_content')->nullable();
            $table->unsignedBigInteger('template_id')->nullable();
            $table->string('status', 255)->nullable();
            $table->string('sent_at', 255)->nullable();
            $table->unsignedBigInteger('credit_transaction_id')->nullable();
            $table->string('failure_reason', 255)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('scheduled_customer_messages');
        Schema::dropIfExists('greeting_automations');
        Schema::dropIfExists('reengagement_campaign_customers');
        Schema::dropIfExists('reengagement_campaigns');
        Schema::dropIfExists('reengagement_scores');
        Schema::dropIfExists('feedback_responses');
        Schema::dropIfExists('feedback_requests');
        Schema::dropIfExists('feedback_forms');
    }
};
