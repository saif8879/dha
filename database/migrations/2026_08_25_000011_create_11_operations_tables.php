<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id');
            $table->string('type', 255)->nullable();
            $table->string('notifiable_type', 255)->nullable();
            $table->string('notifiable_id', 255)->nullable();
            $table->json('data');
            $table->string('read_at', 255)->nullable();
            $table->string('created_at', 255)->nullable();
            $table->string('updated_at', 255)->nullable();
        });

        Schema::create('notification_preferences', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('business_id')->nullable();
            $table->string('notification_type', 255)->nullable();
            $table->string('in_app_enabled', 255)->nullable();
            $table->string('push_enabled', 255)->nullable();
            $table->string('email_enabled', 255)->nullable();
            $table->string('whatsapp_enabled', 255)->nullable();
            $table->string('quiet_hours_start', 255)->nullable();
            $table->string('quiet_hours_end', 255)->nullable();
            $table->timestamps();
        });

        Schema::create('support_tickets', function (Blueprint $table) {
            $table->id();
            $table->char('public_id', 26);
            $table->unsignedBigInteger('business_id')->nullable();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('assigned_to')->nullable();
            $table->string('ticket_number', 255)->unique();
            $table->string('category', 255)->nullable();
            $table->string('subject', 255)->nullable();
            $table->longText('description');
            $table->string('priority', 255)->nullable();
            $table->string('status', 255)->nullable();
            $table->string('last_response_at', 255)->nullable();
            $table->string('resolved_at', 255)->nullable();
            $table->string('closed_at', 255)->nullable();
            $table->timestamps();
        });

        Schema::create('support_ticket_messages', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('ticket_id');
            $table->unsignedBigInteger('sender_user_id');
            $table->longText('message');
            $table->string('is_internal', 255)->nullable();
            $table->timestamps();
        });

        Schema::create('support_ticket_attachments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('ticket_message_id');
            $table->string('file_path', 255)->nullable();
            $table->string('original_name', 255)->nullable();
            $table->string('mime_type', 255)->nullable();
            $table->bigInteger('file_size');
            $table->timestamps();
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('business_id')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('event', 255)->nullable();
            $table->string('auditable_type', 255)->nullable();
            $table->string('auditable_id', 255)->nullable();
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->string('url', 255)->nullable();
            $table->string('ip_address', 255)->nullable();
            $table->text('user_agent')->nullable();
            $table->string('request_id', 255)->nullable();
            $table->string('created_at', 255)->nullable();
        });

        Schema::create('webhook_endpoints', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('business_id');
            $table->string('name', 255)->nullable();
            $table->string('url', 255)->nullable();
            $table->string('secret_encrypted', 255)->nullable();
            $table->json('events');
            $table->string('is_active', 255)->nullable();
            $table->string('last_success_at', 255)->nullable();
            $table->string('last_failure_at', 255)->nullable();
            $table->string('failure_count', 255)->nullable();
            $table->timestamps();
        });

        Schema::create('webhook_deliveries', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('webhook_endpoint_id');
            $table->string('event_id', 255)->nullable();
            $table->string('event_type', 255)->nullable();
            $table->json('payload');
            $table->string('status', 255)->nullable();
            $table->string('attempts', 255)->nullable();
            $table->string('response_code', 255)->nullable();
            $table->text('response_body')->nullable();
            $table->string('next_retry_at', 255)->nullable();
            $table->string('delivered_at', 255)->nullable();
            $table->timestamps();
        });

        Schema::create('integration_connections', function (Blueprint $table) {
            $table->id();
            $table->char('public_id', 26);
            $table->unsignedBigInteger('business_id');
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->string('provider', 255)->nullable();
            $table->string('connection_name', 255)->nullable();
            $table->longText('credentials_encrypted');
            $table->string('status', 255)->nullable();
            $table->unsignedBigInteger('connected_by');
            $table->string('connected_at', 255)->nullable();
            $table->string('last_synced_at', 255)->nullable();
            $table->json('settings')->nullable();
            $table->timestamps();
        });

        Schema::create('scheduled_jobs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('business_id')->nullable();
            $table->string('job_type', 255)->nullable();
            $table->string('reference_type', 255)->nullable();
            $table->string('reference_id', 255)->nullable();
            $table->string('scheduled_at', 255)->nullable();
            $table->string('started_at', 255)->nullable();
            $table->string('completed_at', 255)->nullable();
            $table->string('status', 255)->nullable();
            $table->string('attempts', 255)->nullable();
            $table->string('error_message', 255)->nullable();
            $table->json('payload')->nullable();
            $table->timestamps();
        });

        Schema::create('data_exports', function (Blueprint $table) {
            $table->id();
            $table->char('public_id', 26);
            $table->unsignedBigInteger('business_id');
            $table->unsignedBigInteger('requested_by');
            $table->string('export_type', 255)->nullable();
            $table->json('filters')->nullable();
            $table->string('status', 255)->nullable();
            $table->string('file_path', 255)->nullable();
            $table->string('expires_at', 255)->nullable();
            $table->string('started_at', 255)->nullable();
            $table->string('completed_at', 255)->nullable();
            $table->timestamps();
        });

        Schema::create('account_deletion_requests', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('business_id')->nullable();
            $table->text('reason')->nullable();
            $table->string('status', 255)->nullable();
            $table->string('requested_at', 255)->nullable();
            $table->string('scheduled_deletion_at', 255)->nullable();
            $table->string('cancelled_at', 255)->nullable();
            $table->string('completed_at', 255)->nullable();
            $table->unsignedBigInteger('processed_by')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('account_deletion_requests');
        Schema::dropIfExists('data_exports');
        Schema::dropIfExists('scheduled_jobs');
        Schema::dropIfExists('integration_connections');
        Schema::dropIfExists('webhook_deliveries');
        Schema::dropIfExists('webhook_endpoints');
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('support_ticket_attachments');
        Schema::dropIfExists('support_ticket_messages');
        Schema::dropIfExists('support_tickets');
        Schema::dropIfExists('notification_preferences');
        Schema::dropIfExists('notifications');
    }
};
