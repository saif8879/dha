<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * People who asked a business to stop messaging them on WhatsApp (Acceptable Use Policy: honour every opt-out
 * at once). Phone numbers are stored as full international digits, for example 919876543210.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('whatsapp_opt_outs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('business_id');
            $table->string('phone', 20);
            $table->string('source', 30);
            $table->string('keyword', 40)->nullable();
            $table->timestamp('opted_out_at');
            $table->timestamps();
            $table->unique(['business_id', 'phone'], 'uq_whatsapp_opt_outs_business_phone');
            $table->foreign('business_id')->references('id')->on('businesses')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('whatsapp_opt_outs');
    }
};
