<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * WhatsApp Broadcast delivery updates: each recipient keeps whether WhatsApp delivered or read the message,
 * and each broadcast keeps the totals for its report, including numbers skipped because they asked to stop.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('msgking_bulk_recipients', function (Blueprint $table): void {
            $table->string('delivery_status', 20)->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('read_at')->nullable();
            // Delivery updates find their recipient by the message ID WhatsApp gave it.
            $table->index('provider_message_id', 'idx_msgking_recipient_message');
        });

        Schema::table('msgking_bulk_campaigns', function (Blueprint $table): void {
            $table->unsignedInteger('delivered_count')->default(0);
            $table->unsignedInteger('read_count')->default(0);
            // Numbers not sent because the customer asked to stop, so sent + failed + skipped adds up to the total.
            $table->unsignedInteger('skipped_count')->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('msgking_bulk_campaigns', function (Blueprint $table): void {
            $table->dropColumn(['delivered_count', 'read_count', 'skipped_count']);
        });

        Schema::table('msgking_bulk_recipients', function (Blueprint $table): void {
            $table->dropIndex('idx_msgking_recipient_message');
            $table->dropColumn(['delivery_status', 'delivered_at', 'read_at']);
        });
    }
};
