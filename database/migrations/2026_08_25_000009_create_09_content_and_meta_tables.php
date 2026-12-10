<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('content_projects', function (Blueprint $table) {
            $table->id();
            $table->char('public_id', 26);
            $table->unsignedBigInteger('business_id');
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->unsignedBigInteger('created_by');
            $table->string('title', 255)->nullable();
            $table->string('content_type', 255)->nullable();
            $table->string('purpose', 255)->nullable();
            $table->string('status', 255)->nullable();
            $table->timestamps();
        });

        Schema::create('content_prompts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('content_project_id');
            $table->string('prompt_type', 255)->nullable();
            $table->longText('prompt');
            $table->longText('negative_prompt')->nullable();
            $table->json('parameters')->nullable();
            $table->unsignedBigInteger('ai_generation_id')->nullable();
            $table->unsignedBigInteger('created_by');
            $table->timestamps();
        });

        Schema::create('generated_assets', function (Blueprint $table) {
            $table->id();
            $table->char('public_id', 26);
            $table->unsignedBigInteger('business_id');
            $table->unsignedBigInteger('content_project_id');
            $table->unsignedBigInteger('content_prompt_id');
            $table->string('asset_type', 255)->nullable();
            $table->unsignedBigInteger('provider_id');
            $table->unsignedBigInteger('model_id');
            $table->string('file_path', 255)->nullable();
            $table->string('thumbnail_path', 255)->nullable();
            $table->string('mime_type', 255)->nullable();
            $table->string('width', 255)->nullable();
            $table->string('height', 255)->nullable();
            $table->string('duration_seconds', 255)->nullable();
            $table->string('file_size', 255)->nullable();
            $table->string('status', 255)->nullable();
            $table->unsignedBigInteger('ai_generation_id');
            $table->unsignedBigInteger('credit_transaction_id')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
        });

        Schema::create('brand_kits', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('business_id');
            $table->string('name', 255)->nullable();
            $table->string('logo_path', 255)->nullable();
            $table->string('primary_color', 255)->nullable();
            $table->string('secondary_color', 255)->nullable();
            $table->string('accent_color', 255)->nullable();
            $table->string('font_heading', 255)->nullable();
            $table->string('font_body', 255)->nullable();
            $table->text('tone_of_voice')->nullable();
            $table->json('brand_rules')->nullable();
            $table->string('is_default', 255)->nullable();
            $table->timestamps();
        });

        Schema::create('social_accounts', function (Blueprint $table) {
            $table->id();
            $table->char('public_id', 26);
            $table->unsignedBigInteger('business_id');
            $table->string('provider', 255)->nullable();
            $table->string('provider_account_id', 255)->nullable();
            $table->string('account_name', 255)->nullable();
            $table->string('account_type', 255)->nullable();
            $table->longText('access_token_encrypted');
            $table->string('token_expires_at', 255)->nullable();
            $table->string('status', 255)->nullable();
            $table->unsignedBigInteger('connected_by');
            $table->string('connected_at', 255)->nullable();
            $table->string('last_synced_at', 255)->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
        });

        Schema::create('ad_accounts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('business_id');
            $table->unsignedBigInteger('social_account_id');
            $table->string('provider_ad_account_id', 255)->nullable();
            $table->string('name', 255)->nullable();
            $table->string('currency', 255)->nullable();
            $table->string('timezone', 255)->nullable();
            $table->string('status', 255)->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
        });

        Schema::create('ad_campaigns', function (Blueprint $table) {
            $table->id();
            $table->char('public_id', 26);
            $table->unsignedBigInteger('business_id');
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->unsignedBigInteger('ad_account_id');
            $table->string('provider_campaign_id', 255)->nullable();
            $table->string('name', 255)->nullable();
            $table->string('objective', 255)->nullable();
            $table->string('status', 255)->nullable();
            $table->string('daily_budget_minor', 255)->nullable();
            $table->string('lifetime_budget_minor', 255)->nullable();
            $table->string('currency', 255)->nullable();
            $table->string('starts_at', 255)->nullable();
            $table->string('ends_at', 255)->nullable();
            $table->unsignedBigInteger('created_by');
            $table->string('published_at', 255)->nullable();
            $table->string('last_synced_at', 255)->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
        });

        Schema::create('ad_sets', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('campaign_id');
            $table->string('provider_ad_set_id', 255)->nullable();
            $table->string('name', 255)->nullable();
            $table->string('optimization_goal', 255)->nullable();
            $table->string('billing_event', 255)->nullable();
            $table->string('budget_minor', 255)->nullable();
            $table->json('targeting');
            $table->string('starts_at', 255)->nullable();
            $table->string('ends_at', 255)->nullable();
            $table->string('status', 255)->nullable();
            $table->timestamps();
        });

        Schema::create('ads', function (Blueprint $table) {
            $table->id();
            $table->char('public_id', 26);
            $table->unsignedBigInteger('business_id');
            $table->unsignedBigInteger('campaign_id');
            $table->unsignedBigInteger('ad_set_id');
            $table->string('provider_ad_id', 255)->nullable();
            $table->string('name', 255)->nullable();
            $table->unsignedBigInteger('creative_id')->nullable();
            $table->string('status', 255)->nullable();
            $table->string('review_status', 255)->nullable();
            $table->string('rejection_reason', 255)->nullable();
            $table->string('published_at', 255)->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
        });

        Schema::create('ad_creatives', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('business_id');
            $table->unsignedBigInteger('generated_asset_id')->nullable();
            $table->unsignedBigInteger('brand_kit_id')->nullable();
            $table->string('name', 255)->nullable();
            $table->string('headline', 255)->nullable();
            $table->longText('primary_text');
            $table->text('description')->nullable();
            $table->string('call_to_action', 255)->nullable();
            $table->string('destination_url', 255)->nullable();
            $table->string('provider_creative_id', 255)->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
        });

        Schema::create('ad_lead_forms', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('business_id');
            $table->unsignedBigInteger('social_account_id');
            $table->string('provider_form_id', 255)->nullable();
            $table->string('name', 255)->nullable();
            $table->json('field_mapping');
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->unsignedBigInteger('pipeline_id')->nullable();
            $table->unsignedBigInteger('assignment_rule_id')->nullable();
            $table->string('status', 255)->nullable();
            $table->string('last_synced_at', 255)->nullable();
            $table->timestamps();
        });

        Schema::create('ad_lead_events', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('business_id')->nullable();
            $table->string('provider', 255)->nullable();
            $table->string('provider_event_id', 255)->nullable();
            $table->string('provider_form_id', 255)->nullable();
            $table->string('provider_lead_id', 255)->nullable();
            $table->json('payload');
            $table->string('processing_status', 255)->nullable();
            $table->unsignedBigInteger('lead_id')->nullable();
            $table->string('received_at', 255)->nullable();
            $table->string('processed_at', 255)->nullable();
            $table->string('error_message', 255)->nullable();
        });

        Schema::create('ad_insights_daily', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('business_id');
            $table->unsignedBigInteger('campaign_id')->nullable();
            $table->unsignedBigInteger('ad_set_id')->nullable();
            $table->unsignedBigInteger('ad_id')->nullable();
            $table->date('insight_date');
            $table->bigInteger('impressions');
            $table->bigInteger('reach');
            $table->bigInteger('clicks');
            $table->bigInteger('spend_minor');
            $table->integer('leads');
            $table->integer('conversions');
            $table->bigInteger('revenue_minor');
            $table->string('currency', 255)->nullable();
            $table->json('metrics')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ad_insights_daily');
        Schema::dropIfExists('ad_lead_events');
        Schema::dropIfExists('ad_lead_forms');
        Schema::dropIfExists('ad_creatives');
        Schema::dropIfExists('ads');
        Schema::dropIfExists('ad_sets');
        Schema::dropIfExists('ad_campaigns');
        Schema::dropIfExists('ad_accounts');
        Schema::dropIfExists('social_accounts');
        Schema::dropIfExists('brand_kits');
        Schema::dropIfExists('generated_assets');
        Schema::dropIfExists('content_prompts');
        Schema::dropIfExists('content_projects');
    }
};
