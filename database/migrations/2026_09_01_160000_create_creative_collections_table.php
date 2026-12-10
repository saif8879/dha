<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('creative_collections', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->string('media_type', 20);
            $table->string('title', 190);
            $table->text('description')->nullable();
            $table->string('media_path', 1000);
            $table->string('thumbnail_path', 1000)->nullable();
            $table->longText('original_prompt');
            $table->longText('adaptive_prompt_template');
            $table->string('aspect_ratio', 20)->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->string('status', 20)->default('active');
            $table->unsignedBigInteger('uploaded_by');
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->foreign('uploaded_by')->references('id')->on('users')->restrictOnDelete();
            $table->index(['media_type', 'status', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('creative_collections');
    }
};
