<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Official WhatsApp (Meta Cloud API) is unlocked per business only after Dhanode has checked the
 * business's documents (KYC). One row per submission; the newest row is the one that counts.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('whatsapp_kyc_requests', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->unsignedBigInteger('business_id')->index();
            $table->string('status', 20)->default('pending'); // pending, approved, rejected
            $table->string('legal_name', 190);
            $table->string('business_type', 60)->nullable();
            $table->string('registration_number', 80)->nullable(); // GST, Udyam, CIN or similar
            $table->string('contact_name', 190);
            $table->string('contact_phone', 30);
            $table->string('website', 255)->nullable();
            $table->text('address')->nullable();
            $table->json('documents'); // [{type, path, name, mime, size}]
            $table->text('notes')->nullable();
            $table->unsignedBigInteger('submitted_by')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->unsignedBigInteger('reviewed_by')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_note')->nullable();
            $table->timestamps();
            $table->index(['status', 'submitted_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('whatsapp_kyc_requests');
    }
};
