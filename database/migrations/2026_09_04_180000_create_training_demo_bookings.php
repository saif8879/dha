<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('training_demo_timings', function (Blueprint $table) {
            $table->id();
            $table->string('time', 5);
            $table->timestamps();
        });
        foreach (['12:00', '15:00', '18:00'] as $time) {
            DB::table('training_demo_timings')->insert(['time' => $time, 'created_at' => now(), 'updated_at' => now()]);
        }
        Schema::create('training_requests', function (Blueprint $table) {
            $table->id();
            $table->string('public_id', 26)->unique();
            $table->unsignedBigInteger('scheduled_job_id');
            $table->unsignedBigInteger('business_id')->index();
            $table->unsignedBigInteger('user_id');
            $table->string('slot_id', 12);
            $table->dateTime('scheduled_at')->index();
            $table->string('timezone', 60);
            $table->string('name')->nullable();
            $table->string('email')->nullable();
            $table->string('mobile', 40)->nullable();
            $table->string('status', 30);
            $table->timestamps();
            $table->unique(['user_id', 'business_id', 'slot_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('training_requests');
        Schema::dropIfExists('training_demo_timings');
    }
};
