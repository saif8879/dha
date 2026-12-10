<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('businesses', function (Blueprint $table) {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->unsignedBigInteger('owner_user_id');
            $table->unsignedBigInteger('category_id');
            $table->string('name', 190);
            $table->string('legal_name', 190)->nullable();
            $table->string('slug', 190)->unique();
            $table->string('logo_path', 500)->nullable();
            $table->longText('description')->nullable();
            $table->string('website_url', 500)->nullable();
            $table->string('email', 190)->nullable();
            $table->string('phone_country_code', 8)->nullable();
            $table->string('phone', 20)->nullable();
            $table->string('gst_number', 30)->nullable();
            $table->text('pan_number_encrypted')->nullable();
            $table->string('registration_number', 100)->nullable();
            $table->unsignedBigInteger('default_language_id');
            $table->string('timezone', 64);
            $table->char('currency_code', 3)->default('INR');
            $table->string('date_format', 30);
            $table->tinyInteger('fiscal_year_start_month')->default(4);
            $table->decimal('training_percentage', 5, 2)->default(0);
            $table->boolean('ai_enabled')->default(0);
            $table->boolean('whatsapp_enabled')->default(0);
            $table->string('status', 30);
            $table->timestamp('onboarding_completed_at')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->timestamp('deleted_at')->nullable();
            $table->index(['owner_user_id', 'status'], 'idx_businesses_owner_user_id_status');
            $table->index(['category_id'], 'idx_businesses_category_id');
        });

        Schema::create('business_user', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('business_id');
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('role_id');
            $table->string('employment_status', 30);
            $table->timestamp('joined_at')->nullable();
            $table->boolean('is_primary')->default(0);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->unique(['business_id', 'user_id'], 'uq_business_user_business_id_user_id');
        });

        Schema::create('business_addresses', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('business_id');
            $table->string('address_type', 30);
            $table->string('line1', 255);
            $table->string('line2', 255)->nullable();
            $table->unsignedBigInteger('city_id')->nullable();
            $table->string('city_name', 150)->nullable();
            $table->unsignedBigInteger('state_id')->nullable();
            $table->string('state_name', 150)->nullable();
            $table->unsignedBigInteger('country_id');
            $table->string('postal_code', 20)->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->boolean('is_primary')->default(0);
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->index(['business_id', 'address_type'], 'idx_business_addresses_business_id_address_type');
        });

        Schema::create('business_social_links', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('business_id');
            $table->string('platform', 30);
            $table->string('url', 500);
            $table->string('username', 190)->nullable();
            $table->boolean('is_verified')->default(0);
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->unique(['business_id', 'platform', 'url'], 'uq_business_social_links_business_id_platform_url');
        });

        Schema::create('business_working_hours', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('business_id');
            $table->unsignedTinyInteger('day_of_week');
            $table->boolean('is_closed')->default(0);
            $table->time('opens_at')->nullable();
            $table->time('closes_at')->nullable();
            $table->time('break_start_at')->nullable();
            $table->time('break_end_at')->nullable();
            $table->string('timezone', 64);
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->unique(['business_id', 'day_of_week'], 'uq_business_working_hours_business_id_day_of_week');
        });

        Schema::create('business_settings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('business_id')->unique();
            $table->boolean('auto_assignment_enabled')->default(0);
            $table->string('default_assignment_mode', 30);
            $table->smallInteger('lead_duplicate_window_days')->default(30);
            $table->integer('default_followup_minutes')->default(1440);
            $table->boolean('ai_auto_reply_enabled')->default(0);
            $table->decimal('ai_confidence_threshold', 5, 2)->default(75);
            $table->json('human_takeover_keywords')->nullable();
            $table->time('quiet_hours_start')->nullable();
            $table->time('quiet_hours_end')->nullable();
            $table->integer('customer_data_retention_days')->nullable();
            $table->json('settings')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->unique(['business_id'], 'uq_business_settings_business_id');
        });

        Schema::create('branches', function (Blueprint $table) {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->unsignedBigInteger('business_id');
            $table->unsignedBigInteger('manager_user_id')->nullable();
            $table->string('code', 50);
            $table->string('name', 190);
            $table->string('email', 190)->nullable();
            $table->string('phone_country_code', 8)->nullable();
            $table->string('phone', 20)->nullable();
            $table->text('description')->nullable();
            $table->string('timezone', 64);
            $table->boolean('is_head_office')->default(0);
            $table->string('status', 30);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->timestamp('deleted_at')->nullable();
            $table->unique(['business_id', 'code'], 'uq_branches_business_id_code');
            $table->index(['business_id', 'status'], 'idx_branches_business_id_status');
        });

        Schema::create('branch_addresses', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('branch_id');
            $table->string('line1', 255);
            $table->string('line2', 255)->nullable();
            $table->unsignedBigInteger('city_id')->nullable();
            $table->unsignedBigInteger('state_id')->nullable();
            $table->unsignedBigInteger('country_id');
            $table->string('postal_code', 20)->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->boolean('is_primary')->default(1);
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->index(['branch_id'], 'idx_branch_addresses_branch_id');
        });

        Schema::create('branch_working_hours', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('branch_id');
            $table->unsignedTinyInteger('day_of_week');
            $table->boolean('is_closed')->default(0);
            $table->time('opens_at')->nullable();
            $table->time('closes_at')->nullable();
            $table->time('break_start_at')->nullable();
            $table->time('break_end_at')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->unique(['branch_id', 'day_of_week'], 'uq_branch_working_hours_branch_id_day_of_week');
        });

        Schema::create('branch_user', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('branch_id');
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('business_user_id');
            $table->boolean('is_primary')->default(0);
            $table->timestamp('assigned_at')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->unique(['branch_id', 'user_id'], 'uq_branch_user_branch_id_user_id');
        });

        Schema::create('website_scrape_jobs', function (Blueprint $table) {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->unsignedBigInteger('business_id');
            $table->unsignedBigInteger('requested_by');
            $table->string('url', 1000);
            $table->string('status', 30);
            $table->string('provider', 50)->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('failed_at')->nullable();
            $table->text('error_message')->nullable();
            $table->json('raw_response')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->index(['business_id', 'status'], 'idx_website_scrape_jobs_business_id_status');
        });

        Schema::create('website_scrape_results', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('scrape_job_id');
            $table->unsignedBigInteger('business_id');
            $table->string('page_url', 1000);
            $table->string('page_type', 50)->nullable();
            $table->string('title', 500)->nullable();
            $table->text('meta_description')->nullable();
            $table->longText('content')->nullable();
            $table->string('logo_url', 1000)->nullable();
            $table->json('emails')->nullable();
            $table->json('phones')->nullable();
            $table->json('social_links')->nullable();
            $table->json('structured_data')->nullable();
            $table->longText('ai_summary')->nullable();
            $table->string('approval_status', 30);
            $table->unsignedBigInteger('approved_by')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->index(['scrape_job_id', 'approval_status'], 'idx_website_scrape_results_scrape_job_id_approval_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('website_scrape_results');
        Schema::dropIfExists('website_scrape_jobs');
        Schema::dropIfExists('branch_user');
        Schema::dropIfExists('branch_working_hours');
        Schema::dropIfExists('branch_addresses');
        Schema::dropIfExists('branches');
        Schema::dropIfExists('business_settings');
        Schema::dropIfExists('business_working_hours');
        Schema::dropIfExists('business_social_links');
        Schema::dropIfExists('business_addresses');
        Schema::dropIfExists('business_user');
        Schema::dropIfExists('businesses');
    }
};
