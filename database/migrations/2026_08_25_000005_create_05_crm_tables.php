<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lead_sources', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('business_id')->nullable();
            $table->string('code', 60);
            $table->string('name', 100);
            $table->string('source_type', 30);
            $table->boolean('is_system')->default(0);
            $table->boolean('is_active')->default(1);
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->unique(['business_id', 'code'], 'uq_lead_sources_business_id_code');
        });

        Schema::create('lead_statuses', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('business_id')->nullable();
            $table->string('code', 60);
            $table->string('name', 100);
            $table->string('category', 20);
            $table->string('color', 10)->nullable();
            $table->smallInteger('sort_order')->default(0);
            $table->boolean('is_system')->default(0);
            $table->boolean('is_final')->default(0);
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->unique(['business_id', 'code'], 'uq_lead_statuses_business_id_code');
        });

        Schema::create('lead_pipelines', function (Blueprint $table) {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->unsignedBigInteger('business_id');
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->string('name', 150);
            $table->text('description')->nullable();
            $table->boolean('is_default')->default(0);
            $table->string('status', 20);
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->index(['business_id', 'status'], 'idx_lead_pipelines_business_id_status');
        });

        Schema::create('lead_pipeline_stages', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('pipeline_id');
            $table->unsignedBigInteger('lead_status_id')->nullable();
            $table->string('name', 120);
            $table->string('code', 60);
            $table->string('color', 10)->nullable();
            $table->smallInteger('sort_order');
            $table->decimal('win_probability', 5, 2)->default(0);
            $table->boolean('is_won')->default(0);
            $table->boolean('is_lost')->default(0);
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->unique(['pipeline_id', 'code'], 'uq_lead_pipeline_stages_pipeline_id_code');
        });

        Schema::create('leads', function (Blueprint $table) {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->unsignedBigInteger('business_id');
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->unsignedBigInteger('pipeline_id');
            $table->unsignedBigInteger('stage_id');
            $table->unsignedBigInteger('status_id');
            $table->unsignedBigInteger('source_id');
            $table->unsignedBigInteger('customer_id')->nullable();
            $table->unsignedBigInteger('assigned_to')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('campaign_id')->nullable();
            $table->string('external_source', 50)->nullable();
            $table->string('external_lead_id', 190)->nullable();
            $table->string('first_name', 100);
            $table->string('last_name', 100)->nullable();
            $table->string('email', 190)->nullable();
            $table->string('mobile_country_code', 8)->nullable();
            $table->string('mobile', 20)->nullable();
            $table->string('company_name', 190)->nullable();
            $table->longText('requirement')->nullable();
            $table->unsignedBigInteger('budget_min_minor')->nullable();
            $table->unsignedBigInteger('budget_max_minor')->nullable();
            $table->char('currency', 3)->default('INR');
            $table->string('location_text', 255)->nullable();
            $table->date('expected_purchase_at')->nullable();
            $table->string('priority', 20)->default('NORMAL');
            $table->string('ai_temperature', 30)->nullable();
            $table->decimal('ai_score', 8, 4)->default(0);
            $table->decimal('manual_score', 8, 4)->nullable();
            $table->decimal('final_score', 8, 4)->default(0);
            $table->timestamp('last_activity_at')->nullable();
            $table->timestamp('next_followup_at')->nullable();
            $table->timestamp('converted_at')->nullable();
            $table->timestamp('lost_at')->nullable();
            $table->unsignedBigInteger('lost_reason_id')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->timestamp('deleted_at')->nullable();
            $table->index(['business_id', 'branch_id', 'status_id'], 'idx_leads_business_id_branch_id_status_id');
            $table->index(['business_id', 'assigned_to', 'next_followup_at'], 'idx_leads_business_id_assigned_to_next_followup_at');
            $table->index(['business_id', 'mobile'], 'idx_leads_business_id_mobile');
        });

        Schema::create('lead_custom_fields', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('business_id');
            $table->string('name', 120);
            $table->string('field_key', 80);
            $table->string('field_type', 30);
            $table->json('options')->nullable();
            $table->boolean('is_required')->default(0);
            $table->boolean('is_searchable')->default(0);
            $table->smallInteger('sort_order')->default(0);
            $table->string('status', 20);
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->unique(['business_id', 'field_key'], 'uq_lead_custom_fields_business_id_field_key');
        });

        Schema::create('lead_custom_field_values', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('lead_id');
            $table->unsignedBigInteger('custom_field_id');
            $table->longText('value_text')->nullable();
            $table->decimal('value_number', 20, 6)->nullable();
            $table->date('value_date')->nullable();
            $table->json('value_json')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->unique(['lead_id', 'custom_field_id'], 'uq_lead_custom_field_values_lead_id_custom_field_id');
        });

        Schema::create('lead_assignments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('business_id');
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->unsignedBigInteger('lead_id');
            $table->unsignedBigInteger('assigned_from')->nullable();
            $table->unsignedBigInteger('assigned_to');
            $table->string('assignment_type', 30);
            $table->decimal('assignment_score', 8, 4)->nullable();
            $table->json('assignment_factors')->nullable();
            $table->text('reason')->nullable();
            $table->unsignedBigInteger('assigned_by')->nullable();
            $table->timestamp('assigned_at')->nullable();
            $table->timestamp('unassigned_at')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->index(['lead_id', 'assigned_at'], 'idx_lead_assignments_lead_id_assigned_at');
            $table->index(['business_id', 'assigned_to', 'unassigned_at'], 'idx_lead_assignments_business_id_assigned_to_unassigned_at');
        });

        Schema::create('lead_assignment_rules', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('business_id');
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->string('name', 150);
            $table->string('mode', 30);
            $table->smallInteger('priority')->default(0);
            $table->json('conditions')->nullable();
            $table->decimal('availability_weight', 6, 3)->default(30);
            $table->decimal('performance_weight', 6, 3)->default(25);
            $table->decimal('conversion_weight', 6, 3)->default(20);
            $table->decimal('workload_weight', 6, 3)->default(15);
            $table->decimal('rating_weight', 6, 3)->default(10);
            $table->integer('max_active_leads')->nullable();
            $table->boolean('is_active')->default(1);
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->index(['business_id', 'branch_id', 'is_active'], 'idx_lead_assignment_rules_business_id_branch_id_is_active');
        });

        Schema::create('lead_activities', function (Blueprint $table) {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->unsignedBigInteger('business_id');
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->unsignedBigInteger('lead_id');
            $table->unsignedBigInteger('actor_user_id')->nullable();
            $table->string('activity_type', 50);
            $table->string('subject', 255)->nullable();
            $table->longText('description')->nullable();
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->timestamp('activity_at')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->index(['lead_id', 'activity_at'], 'idx_lead_activities_lead_id_activity_at');
        });

        Schema::create('lead_remarks', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('business_id');
            $table->unsignedBigInteger('lead_id');
            $table->unsignedBigInteger('user_id');
            $table->longText('remark');
            $table->boolean('is_pinned')->default(0);
            $table->string('visibility', 20);
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->timestamp('deleted_at')->nullable();
            $table->index(['lead_id', 'created_at'], 'idx_lead_remarks_lead_id_created_at');
        });

        Schema::create('lead_followups', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('business_id');
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->unsignedBigInteger('lead_id');
            $table->unsignedBigInteger('assigned_to');
            $table->unsignedBigInteger('created_by');
            $table->string('followup_type', 30);
            $table->timestamp('scheduled_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->string('status', 20);
            $table->string('outcome', 100)->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('reminder_sent_at')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->index(['assigned_to', 'status', 'scheduled_at'], 'idx_lead_followups_assigned_to_status_scheduled_at');
        });

        Schema::create('lead_tags', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('business_id');
            $table->string('name', 80);
            $table->string('color', 10)->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->unique(['business_id', 'name'], 'uq_lead_tags_business_id_name');
        });

        Schema::create('lead_tag', function (Blueprint $table) {
            $table->unsignedBigInteger('lead_id');
            $table->unsignedBigInteger('tag_id');
            $table->primary(['lead_id', 'tag_id']);
        });

        Schema::create('lead_lost_reasons', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('business_id')->nullable();
            $table->string('code', 60);
            $table->string('name', 120);
            $table->boolean('is_active')->default(1);
            $table->smallInteger('sort_order')->default(0);
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->unique(['business_id', 'code'], 'uq_lead_lost_reasons_business_id_code');
        });

        Schema::create('lead_imports', function (Blueprint $table) {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->unsignedBigInteger('business_id');
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->unsignedBigInteger('uploaded_by');
            $table->string('file_path', 500);
            $table->string('original_filename', 255);
            $table->integer('total_rows')->default(0);
            $table->integer('processed_rows')->default(0);
            $table->integer('success_rows')->default(0);
            $table->integer('failed_rows')->default(0);
            $table->integer('duplicate_rows')->default(0);
            $table->string('status', 30);
            $table->json('column_mapping')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->string('error_file_path', 500)->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->index(['business_id', 'status'], 'idx_lead_imports_business_id_status');
        });

        Schema::create('lead_import_rows', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('lead_import_id');
            $table->integer('row_number');
            $table->json('raw_data');
            $table->unsignedBigInteger('lead_id')->nullable();
            $table->string('status', 20);
            $table->json('error_messages')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->unique(['lead_import_id', 'row_number'], 'uq_lead_import_rows_lead_import_id_row_number');
        });

        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->unsignedBigInteger('business_id');
            $table->unsignedBigInteger('primary_branch_id')->nullable();
            $table->string('first_name', 100);
            $table->string('last_name', 100)->nullable();
            $table->string('email', 190)->nullable();
            $table->string('mobile_country_code', 8)->nullable();
            $table->string('mobile', 20);
            $table->string('gender', 20)->nullable();
            $table->date('birthdate')->nullable();
            $table->date('anniversary_date')->nullable();
            $table->unsignedBigInteger('preferred_language_id')->nullable();
            $table->text('address')->nullable();
            $table->unsignedBigInteger('city_id')->nullable();
            $table->unsignedBigInteger('source_id')->nullable();
            $table->string('lifecycle_status', 30);
            $table->decimal('engagement_score', 8, 4)->default(0);
            $table->decimal('reengagement_probability', 8, 4)->default(0);
            $table->boolean('whatsapp_opt_in')->default(0);
            $table->timestamp('whatsapp_opt_in_at')->nullable();
            $table->timestamp('whatsapp_opt_out_at')->nullable();
            $table->timestamp('last_interaction_at')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->timestamp('deleted_at')->nullable();
            $table->index(['business_id', 'mobile'], 'idx_customers_business_id_mobile');
            $table->index(['business_id', 'email'], 'idx_customers_business_id_email');
        });

        Schema::create('customer_special_dates', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('customer_id');
            $table->string('event_type', 30);
            $table->string('event_name', 120);
            $table->date('event_date');
            $table->boolean('recurs_yearly')->default(1);
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(1);
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->index(['customer_id', 'event_date'], 'idx_customer_special_dates_customer_id_event_date');
        });

        Schema::create('customer_preferences', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('customer_id')->unique();
            $table->string('preferred_contact_channel', 30)->nullable();
            $table->time('preferred_contact_time_start')->nullable();
            $table->time('preferred_contact_time_end')->nullable();
            $table->json('interests')->nullable();
            $table->string('communication_frequency', 30)->nullable();
            $table->boolean('do_not_call')->default(0);
            $table->boolean('do_not_email')->default(0);
            $table->boolean('do_not_whatsapp')->default(0);
            $table->json('settings')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->unique(['customer_id'], 'uq_customer_preferences_customer_id');
        });

        Schema::create('customer_consents', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('business_id');
            $table->unsignedBigInteger('customer_id');
            $table->string('channel', 20);
            $table->string('consent_type', 40);
            $table->string('status', 20);
            $table->string('source', 40);
            $table->text('evidence')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('granted_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->index(['customer_id', 'channel', 'status'], 'idx_customer_consents_customer_id_channel_status');
        });

        Schema::create('customer_services', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('business_id');
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->unsignedBigInteger('customer_id');
            $table->unsignedBigInteger('lead_id')->nullable();
            $table->string('service_name', 190);
            $table->string('service_reference', 100)->nullable();
            $table->unsignedBigInteger('amount_minor')->nullable();
            $table->char('currency', 3)->default('INR');
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->string('status', 30);
            $table->unsignedBigInteger('assigned_employee_id')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->index(['customer_id', 'status'], 'idx_customer_services_customer_id_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_services');
        Schema::dropIfExists('customer_consents');
        Schema::dropIfExists('customer_preferences');
        Schema::dropIfExists('customer_special_dates');
        Schema::dropIfExists('customers');
        Schema::dropIfExists('lead_import_rows');
        Schema::dropIfExists('lead_imports');
        Schema::dropIfExists('lead_lost_reasons');
        Schema::dropIfExists('lead_tag');
        Schema::dropIfExists('lead_tags');
        Schema::dropIfExists('lead_followups');
        Schema::dropIfExists('lead_remarks');
        Schema::dropIfExists('lead_activities');
        Schema::dropIfExists('lead_assignment_rules');
        Schema::dropIfExists('lead_assignments');
        Schema::dropIfExists('lead_custom_field_values');
        Schema::dropIfExists('lead_custom_fields');
        Schema::dropIfExists('leads');
        Schema::dropIfExists('lead_pipeline_stages');
        Schema::dropIfExists('lead_pipelines');
        Schema::dropIfExists('lead_statuses');
        Schema::dropIfExists('lead_sources');
    }
};
