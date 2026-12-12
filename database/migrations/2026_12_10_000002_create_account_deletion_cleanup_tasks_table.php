<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Work that must happen OUTSIDE the database when an account is erased: deleting stored
 * files, logging a WhatsApp number out at the provider, revoking a Google token.
 * The erasure writes this list in the same transaction that removes the database rows,
 * so a storage or network hiccup can be retried later instead of leaving files behind
 * that nothing points to any more. A row is removed as soon as its work is done.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('account_deletion_cleanup_tasks', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('account_deletion_request_id');
            $table->string('kind', 30);
            $table->string('disk', 30)->nullable();
            $table->text('target');
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->string('last_error', 255)->nullable();
            $table->timestamps();
            $table->index(['account_deletion_request_id', 'kind'], 'idx_account_deletion_cleanup_request_kind');
            $table->foreign('account_deletion_request_id', 'fk_account_deletion_cleanup_request_id')
                ->references('id')->on('account_deletion_requests')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('account_deletion_cleanup_tasks');
    }
};
