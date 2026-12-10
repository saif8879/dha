<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('users', function (Blueprint $table) {
            $table->text('two_factor_secret')->nullable()->after('password');
            $table->text('two_factor_recovery_codes')->nullable()->after('two_factor_secret');
            $table->timestamp('two_factor_confirmed_at')->nullable()->after('two_factor_recovery_codes');
        });
        Schema::create('api_refresh_tokens', function (Blueprint $table) {
            $table->id(); $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->char('token_hash', 64)->unique(); $table->string('device_name', 150)->nullable();
            $table->string('ip_address', 45)->nullable(); $table->text('user_agent')->nullable();
            $table->timestamp('expires_at')->nullable(); $table->timestamp('last_used_at')->nullable();
            $table->timestamp('revoked_at')->nullable(); $table->timestamps();
            $table->index(['user_id', 'revoked_at', 'expires_at']);
        });
        Schema::create('api_idempotency_keys', function (Blueprint $table) {
            $table->id(); $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('business_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('key', 190); $table->char('request_hash', 64);
            $table->unsignedSmallInteger('response_status')->nullable(); $table->json('response_body')->nullable();
            $table->timestamp('locked_until')->nullable(); $table->timestamp('expires_at')->nullable(); $table->timestamps();
            $table->unique(['user_id', 'business_id', 'key'], 'api_idempotency_scope_key_unique');
        });
    }
    public function down(): void {
        Schema::dropIfExists('api_idempotency_keys'); Schema::dropIfExists('api_refresh_tokens');
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['two_factor_secret','two_factor_recovery_codes','two_factor_confirmed_at']));
    }
};