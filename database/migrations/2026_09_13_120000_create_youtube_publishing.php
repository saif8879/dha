<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('youtube_connections', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('business_id');
            $t->unsignedBigInteger('user_id');
            $t->string('channel_id');
            $t->string('channel_title');
            $t->text('access_token');
            $t->text('refresh_token');
            $t->timestamp('expires_at')->nullable();
            $t->string('status')->default('connected');
            $t->timestamps();
            $t->unique(['business_id', 'user_id']);
        });
        Schema::create('youtube_posts', function (Blueprint $t) {
            $t->id();
            $t->char('public_id', 26)->unique();
            $t->unsignedBigInteger('business_id');
            $t->unsignedBigInteger('user_id');
            $t->unsignedBigInteger('connection_id');
            $t->unsignedBigInteger('asset_id');
            $t->string('channel_id');
            $t->string('idempotency_key', 100);
            $t->string('title', 100);
            $t->text('description');
            $t->string('privacy_status');
            $t->boolean('made_for_kids');
            $t->timestamp('publish_at')->nullable();
            $t->string('status')->default('queued');
            $t->text('upload_session')->nullable();
            $t->string('youtube_video_id')->nullable();
            $t->string('error_message', 500)->nullable();
            $t->timestamps();
            $t->unique(['business_id', 'user_id', 'idempotency_key'], 'youtube_post_request_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('youtube_posts');
        Schema::dropIfExists('youtube_connections');
    }
};
