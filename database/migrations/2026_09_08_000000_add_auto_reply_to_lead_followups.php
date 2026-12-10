<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lead_followups', function (Blueprint $table): void {
            $table->boolean('auto_reply_enabled')->default(false)->after('notes');
            $table->text('auto_reply_message')->nullable()->after('auto_reply_enabled');
            $table->string('auto_reply_status', 20)->nullable()->after('auto_reply_message');
            $table->unsignedTinyInteger('auto_reply_attempts')->default(0)->after('auto_reply_status');
            $table->unsignedBigInteger('auto_reply_message_id')->nullable()->after('auto_reply_attempts');
            $table->timestamp('auto_reply_sent_at')->nullable()->after('auto_reply_message_id');
            $table->text('auto_reply_error')->nullable()->after('auto_reply_sent_at');
            $table->index(
                ['auto_reply_enabled', 'auto_reply_status', 'scheduled_at'],
                'idx_lead_followups_auto_reply_due'
            );
        });
    }

    public function down(): void
    {
        Schema::table('lead_followups', function (Blueprint $table): void {
            $table->dropIndex('idx_lead_followups_auto_reply_due');
            $table->dropColumn([
                'auto_reply_enabled',
                'auto_reply_message',
                'auto_reply_status',
                'auto_reply_attempts',
                'auto_reply_message_id',
                'auto_reply_sent_at',
                'auto_reply_error',
            ]);
        });
    }
};
