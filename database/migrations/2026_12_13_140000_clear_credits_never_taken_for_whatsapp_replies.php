<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * WhatsApp AI replies were saved with a "credits charged" figure, but no credits were ever taken from the wallet.
 * This made the platform's AI total higher than all credits used. Wallets and credit transactions are not changed.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function (): void {
            $neverTaken = DB::table('ai_generations')->where('generation_type', 'whatsapp_reply')->where('credits_charged', '>', 0)
                ->whereNotExists(fn ($q) => $q->selectRaw('1')->from('credit_transactions')
                    ->whereColumn('credit_transactions.reference_id', 'ai_generations.public_id')
                    ->where('credit_transactions.reference_type', 'ai_generation')->where('credit_transactions.direction', 'debit'));
            DB::table('ai_generation_audits')->whereIn('ai_generation_id', (clone $neverTaken)->select('ai_generations.id'))
                ->update(['credits_charged' => 0, 'credit_value_inr_minor' => 0]);
            $neverTaken->update(['credits_charged' => 0]);
        });
    }

    public function down(): void
    {
        // The removed figures were wrong, so there is nothing to bring back.
    }
};
