<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('website_demo_requests', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('business', 190)->nullable();
            $table->string('mobile', 16);
            $table->string('industry', 60);
            $table->timestamp('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('website_demo_requests');
    }
};
