<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('business_training_answer_audits', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('business_training_answer_id');
            $table->unsignedBigInteger('business_id');
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->longText('old_answer')->nullable();
            $table->longText('new_answer');
            $table->unsignedBigInteger('edited_by');
            $table->string('reason', 500)->nullable();
            $table->timestamps();
            $table->foreign('business_training_answer_id', 'training_answer_audit_answer_fk')->references('id')->on('business_training_answers')->cascadeOnDelete();
            $table->index(['business_id', 'branch_id', 'created_at'], 'training_answer_audit_scope');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('business_training_answer_audits');
    }
};
