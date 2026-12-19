<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** The "current" WhatsApp number of a business: the one shown first and used where one number must be picked. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('whatsapp_accounts', function (Blueprint $table) {
            $table->boolean('is_default')->default(false)->after('connection_status');
        });

        // Businesses with exactly one connected number: that number is the current one.
        $single = DB::table('whatsapp_accounts')->whereNull('deleted_at')->where('connection_status', 'connected')
            ->groupBy('business_id')->havingRaw('COUNT(*) = 1')->pluck('business_id');
        foreach ($single as $businessId) {
            DB::table('whatsapp_accounts')->where('business_id', $businessId)->whereNull('deleted_at')
                ->where('connection_status', 'connected')->update(['is_default' => true]);
        }
    }

    public function down(): void
    {
        Schema::table('whatsapp_accounts', fn (Blueprint $table) => $table->dropColumn('is_default'));
    }
};
