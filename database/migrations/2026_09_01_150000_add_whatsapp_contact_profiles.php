<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('whatsapp_contacts', function (Blueprint $table): void {
            $table->string('profile_picture_url', 2048)->nullable()->after('profile_name');
            $table->timestamp('profile_picture_synced_at')->nullable()->after('profile_picture_url');
        });
    }

    public function down(): void
    {
        Schema::table('whatsapp_contacts', function (Blueprint $table): void {
            $table->dropColumn(['profile_picture_url', 'profile_picture_synced_at']);
        });
    }
};
