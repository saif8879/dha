<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Copyright and Content Takedown Policy, section 4: content blocked after a valid notice or a court order.
 * The file is moved out of public storage while it is blocked, and a notice is shown at its address.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('content_takedowns', function (Blueprint $table) {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->unsignedBigInteger('business_id')->nullable();
            $table->string('path', 500);
            $table->string('reason', 30);
            $table->string('notice_reference', 120);
            $table->string('complainant', 190)->nullable();
            $table->timestamp('notice_received_at')->nullable();
            $table->text('note')->nullable();
            $table->unsignedBigInteger('generated_asset_id')->nullable();
            $table->string('asset_status_before', 30)->nullable();
            $table->unsignedBigInteger('blocked_by');
            $table->timestamp('blocked_at');
            $table->timestamp('review_after')->nullable();
            $table->unsignedBigInteger('restored_by')->nullable();
            $table->timestamp('restored_at')->nullable();
            $table->timestamps();
            $table->index(['path', 'restored_at'], 'idx_content_takedowns_path_restored');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('content_takedowns');
    }
};
