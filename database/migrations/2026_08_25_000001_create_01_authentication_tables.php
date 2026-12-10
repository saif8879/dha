<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->string('name', 150);
            $table->string('email', 190)->nullable()->unique();
            $table->string('mobile_country_code', 8)->default('+91');
            $table->string('mobile', 20)->nullable();
            $table->string('password', 255)->nullable();
            $table->timestamp('email_verified_at')->nullable();
            $table->timestamp('mobile_verified_at')->nullable();
            $table->string('avatar_path', 500)->nullable();
            $table->unsignedBigInteger('preferred_language_id')->nullable();
            $table->string('timezone', 64);
            $table->string('platform_role', 30);
            $table->string('status', 30);
            $table->timestamp('last_login_at')->nullable();
            $table->string('last_login_ip', 45)->nullable();
            $table->timestamp('onboarding_completed_at')->nullable();
            $table->string('remember_token', 100)->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->timestamp('deleted_at')->nullable();
            $table->unique(['email'], 'uq_users_email');
            $table->unique(['mobile_country_code', 'mobile'], 'uq_users_mobile_country_code_mobile');
            $table->index(['platform_role', 'status'], 'idx_users_platform_role_status');
        });

        Schema::create('otp_requests', function (Blueprint $table) {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('channel', 20);
            $table->string('destination', 190);
            $table->string('purpose', 40);
            $table->string('otp_hash', 255);
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->unsignedTinyInteger('max_attempts')->default(5);
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->timestamp('blocked_until')->nullable();
            $table->string('request_ip', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->index(['destination', 'purpose', 'created_at'], 'idx_otp_requests_destination_purpose_created_at');
            $table->index(['expires_at'], 'idx_otp_requests_expires_at');
        });

        Schema::create('user_sessions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('token_id', 190)->unique();
            $table->string('device_name', 150)->nullable();
            $table->string('device_type', 20)->nullable();
            $table->string('platform', 20)->nullable();
            $table->string('app_version', 30)->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamp('last_activity_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->index(['user_id', 'revoked_at'], 'idx_user_sessions_user_id_revoked_at');
        });

        Schema::create('user_devices', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('device_uuid', 190);
            $table->text('fcm_token');
            $table->string('platform', 20);
            $table->string('app_version', 30)->nullable();
            $table->boolean('notification_enabled')->default(1);
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->unique(['user_id', 'device_uuid'], 'uq_user_devices_user_id_device_uuid');
        });

        Schema::create('registration_profiles', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->unique();
            $table->string('referral_code_entered', 50)->nullable();
            $table->string('organization_name', 190)->nullable();
            $table->string('team_size_range', 30)->nullable();
            $table->unsignedBigInteger('current_role_id')->nullable();
            $table->unsignedBigInteger('heard_from_id')->nullable();
            $table->unsignedTinyInteger('onboarding_step')->default(1);
            $table->json('completed_steps')->nullable();
            $table->boolean('training_call_requested')->default(0);
            $table->string('training_call_status', 30)->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->unique(['user_id'], 'uq_registration_profiles_user_id');
        });

        Schema::create('registration_customer_sources', function (Blueprint $table) {
            $table->unsignedBigInteger('registration_profile_id');
            $table->unsignedBigInteger('customer_source_id');
            $table->primary(['registration_profile_id', 'customer_source_id']);
        });

        Schema::create('registration_tool_usages', function (Blueprint $table) {
            $table->unsignedBigInteger('registration_profile_id');
            $table->unsignedBigInteger('tool_id');
            $table->string('usage_level', 30)->nullable();
            $table->primary(['registration_profile_id', 'tool_id']);
        });

        Schema::create('referral_codes', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->unsignedBigInteger('owner_user_id')->nullable();
            $table->string('campaign_name', 190)->nullable();
            $table->string('reward_type', 30);
            $table->bigInteger('reward_value')->default(0);
            $table->unsignedInteger('max_uses')->nullable();
            $table->unsignedInteger('used_count')->default(0);
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->string('status', 20);
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->unique(['code'], 'uq_referral_codes_code');
            $table->index(['status', 'expires_at'], 'idx_referral_codes_status_expires_at');
        });

        Schema::create('referral_uses', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('referral_code_id');
            $table->unsignedBigInteger('referred_user_id')->unique();
            $table->string('reward_status', 30);
            $table->unsignedBigInteger('reward_credit_transaction_id')->nullable();
            $table->timestamp('qualified_at')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->unique(['referred_user_id'], 'uq_referral_uses_referred_user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('referral_uses');
        Schema::dropIfExists('referral_codes');
        Schema::dropIfExists('registration_tool_usages');
        Schema::dropIfExists('registration_customer_sources');
        Schema::dropIfExists('registration_profiles');
        Schema::dropIfExists('user_devices');
        Schema::dropIfExists('user_sessions');
        Schema::dropIfExists('otp_requests');
        Schema::dropIfExists('users');
    }
};
