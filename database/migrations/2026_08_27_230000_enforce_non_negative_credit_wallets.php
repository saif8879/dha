<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        DB::table('credit_wallets')->where('balance', '<', 0)->update(['balance' => 0]);
        DB::table('credit_wallets')->where('reserved_balance', '<', 0)->update(['reserved_balance' => 0]);
        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE credit_wallets ADD CONSTRAINT credit_wallets_balance_non_negative CHECK (balance >= 0)');
            DB::statement('ALTER TABLE credit_wallets ADD CONSTRAINT credit_wallets_reserved_non_negative CHECK (reserved_balance >= 0)');
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE credit_wallets DROP CHECK credit_wallets_balance_non_negative');
            DB::statement('ALTER TABLE credit_wallets DROP CHECK credit_wallets_reserved_non_negative');
        }
    }
};
