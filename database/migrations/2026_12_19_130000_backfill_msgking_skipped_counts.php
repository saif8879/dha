<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Broadcasts sent before skipped_count existed start at 0. Count their skipped numbers (customers who asked
 * to stop) from the recipient rows, so sent + failed + skipped adds up on old broadcasts too.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('msgking_bulk_campaigns')
            ->whereExists(fn (Builder $query) => $query->select(DB::raw(1))
                ->from('msgking_bulk_recipients')
                ->whereColumn('msgking_bulk_recipients.campaign_id', 'msgking_bulk_campaigns.id')
                ->where('msgking_bulk_recipients.status', 'skipped'))
            ->update(['skipped_count' => DB::raw(
                "(SELECT COUNT(*) FROM msgking_bulk_recipients WHERE msgking_bulk_recipients.campaign_id = msgking_bulk_campaigns.id AND msgking_bulk_recipients.status = 'skipped')"
            )]);
    }

    public function down(): void
    {
        // Keep the counts: they match the recipient rows, and the earlier migration's rollback drops the column.
    }
};
