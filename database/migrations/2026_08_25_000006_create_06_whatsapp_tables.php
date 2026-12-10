<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('whatsapp_accounts', function (Blueprint $table) {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->unsignedBigInteger('business_id');
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->string('provider', 30);
            $table->string('waba_id', 190);
            $table->string('phone_number_id', 190);
            $table->string('display_phone_number', 30);
            $table->string('business_account_name', 190)->nullable();
            $table->longText('access_token_encrypted');
            $table->timestamp('token_expires_at')->nullable();
            $table->text('webhook_secret_encrypted')->nullable();
            $table->string('quality_rating', 30)->nullable();
            $table->string('messaging_limit', 50)->nullable();
            $table->string('connection_status', 30);
            $table->unsignedBigInteger('connected_by');
            $table->timestamp('connected_at')->nullable();
            $table->timestamp('disconnected_at')->nullable();
            $table->json('settings')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->timestamp('deleted_at')->nullable();
            $table->unique(['provider', 'phone_number_id'], 'uq_whatsapp_accounts_provider_phone_number_id');
        });

        Schema::create('whatsapp_contacts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('business_id');
            $table->unsignedBigInteger('whatsapp_account_id');
            $table->unsignedBigInteger('customer_id')->nullable();
            $table->unsignedBigInteger('lead_id')->nullable();
            $table->string('wa_id', 190);
            $table->string('profile_name', 190)->nullable();
            $table->string('mobile', 30);
            $table->timestamp('last_message_at')->nullable();
            $table->boolean('is_blocked')->default(0);
            $table->json('metadata')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->unique(['whatsapp_account_id', 'wa_id'], 'uq_whatsapp_contacts_whatsapp_account_id_wa_id');
        });

        Schema::create('whatsapp_conversations', function (Blueprint $table) {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->unsignedBigInteger('business_id');
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->unsignedBigInteger('whatsapp_account_id');
            $table->unsignedBigInteger('whatsapp_contact_id');
            $table->unsignedBigInteger('customer_id')->nullable();
            $table->unsignedBigInteger('lead_id')->nullable();
            $table->unsignedBigInteger('assigned_to')->nullable();
            $table->string('status', 20);
            $table->string('handling_mode', 20);
            $table->boolean('ai_enabled')->default(1);
            $table->timestamp('started_at')->nullable();
            $table->timestamp('last_message_at')->nullable();
            $table->timestamp('human_takeover_at')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->longText('summary')->nullable();
            $table->string('sentiment', 30)->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->index(['business_id', 'branch_id', 'status'], 'idx_whatsapp_conversations_business_id_branch_id_status');
            $table->index(['assigned_to', 'status', 'last_message_at'], 'idx_whatsapp_conversations_assigned_to_status_la_e5c79737b3');
        });

        Schema::create('whatsapp_messages', function (Blueprint $table) {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->unsignedBigInteger('business_id');
            $table->unsignedBigInteger('conversation_id');
            $table->unsignedBigInteger('whatsapp_account_id');
            $table->string('provider_message_id', 190)->nullable();
            $table->unsignedBigInteger('reply_to_message_id')->nullable();
            $table->string('direction', 10);
            $table->string('sender_type', 20);
            $table->unsignedBigInteger('sender_user_id')->nullable();
            $table->string('message_type', 30);
            $table->longText('text_body')->nullable();
            $table->string('media_id', 190)->nullable();
            $table->string('media_url', 1000)->nullable();
            $table->string('template_name', 190)->nullable();
            $table->string('status', 20);
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamp('failed_at')->nullable();
            $table->string('failure_code', 100)->nullable();
            $table->text('failure_message')->nullable();
            $table->unsignedBigInteger('ai_generation_id')->nullable();
            $table->unsignedBigInteger('credit_transaction_id')->nullable();
            $table->json('provider_payload')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->unique(['whatsapp_account_id', 'provider_message_id'], 'uq_whatsapp_messages_whatsapp_account_id_provider_message_id');
            $table->index(['conversation_id', 'created_at'], 'idx_whatsapp_messages_conversation_id_created_at');
        });

        Schema::create('whatsapp_templates', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('business_id');
            $table->unsignedBigInteger('whatsapp_account_id');
            $table->string('provider_template_id', 190)->nullable();
            $table->string('name', 190);
            $table->string('language_code', 10);
            $table->string('category', 30);
            $table->string('header_type', 30)->nullable();
            $table->json('header_content')->nullable();
            $table->longText('body_text');
            $table->text('footer_text')->nullable();
            $table->json('buttons')->nullable();
            $table->json('variables')->nullable();
            $table->string('status', 30);
            $table->text('rejection_reason')->nullable();
            $table->timestamp('last_synced_at')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->unique(['whatsapp_account_id', 'name', 'language_code'], 'uq_whatsapp_templates_whatsapp_account_id_name_language_code');
        });

        Schema::create('whatsapp_webhook_events', function (Blueprint $table) {
            $table->id();
            $table->string('provider', 30);
            $table->string('event_id', 190)->nullable();
            $table->string('phone_number_id', 190)->nullable();
            $table->string('event_type', 80);
            $table->boolean('signature_valid')->default(0);
            $table->json('payload');
            $table->string('processing_status', 20);
            $table->tinyInteger('attempts')->default(0);
            $table->timestamp('processed_at')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->index(['processing_status', 'created_at'], 'idx_whatsapp_webhook_events_processing_status_created_at');
            $table->index(['phone_number_id', 'created_at'], 'idx_whatsapp_webhook_events_phone_number_id_created_at');
        });

        Schema::create('whatsapp_automation_rules', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('business_id');
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->string('name', 190);
            $table->string('trigger_type', 80);
            $table->json('conditions');
            $table->json('actions');
            $table->smallInteger('priority')->default(0);
            $table->boolean('is_active')->default(1);
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->unsignedBigInteger('created_by');
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->index(['business_id', 'branch_id', 'is_active'], 'idx_whatsapp_automation_rules_business_id_branch_ebe94ae42b');
        });

        Schema::create('whatsapp_human_takeovers', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('business_id');
            $table->unsignedBigInteger('conversation_id');
            $table->string('requested_by_type', 20);
            $table->unsignedBigInteger('requested_by_user_id')->nullable();
            $table->unsignedBigInteger('assigned_to')->nullable();
            $table->text('reason')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('ended_at')->nullable();
            $table->text('resolution')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->index(['conversation_id', 'started_at'], 'idx_whatsapp_human_takeovers_conversation_id_started_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('whatsapp_human_takeovers');
        Schema::dropIfExists('whatsapp_automation_rules');
        Schema::dropIfExists('whatsapp_webhook_events');
        Schema::dropIfExists('whatsapp_templates');
        Schema::dropIfExists('whatsapp_messages');
        Schema::dropIfExists('whatsapp_conversations');
        Schema::dropIfExists('whatsapp_contacts');
        Schema::dropIfExists('whatsapp_accounts');
    }
};
