<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('brand_ambassadors', function (Blueprint $table) {
            $table->string('video_url', 2048)->nullable()->after('image_url');
            $table->string('video_mime_type', 100)->nullable()->after('video_url');
            $table->unsignedBigInteger('video_size_bytes')->default(0)->after('video_mime_type');
        });
    }
    public function down(): void
    {
        Schema::table('brand_ambassadors', fn (Blueprint $table) => $table->dropColumn(['video_url', 'video_mime_type', 'video_size_bytes']));
    }
};