<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('businesses')->whereNotNull('gst_number')
            ->orderBy('id')
            ->get(['id', 'gst_number'])
            ->each(function (object $business): void {
                $normalized = strtoupper(trim((string) $business->gst_number));
                DB::table('businesses')->where('id', $business->id)
                    ->update(['gst_number' => $normalized !== '' ? $normalized : null]);
            });

        $duplicates = DB::table('businesses')->select('gst_number')
            ->whereNotNull('gst_number')->groupBy('gst_number')
            ->havingRaw('COUNT(*) > 1')->exists();
        if ($duplicates) {
            throw new RuntimeException('Duplicate GST numbers must be resolved before applying the unique constraint.');
        }

        Schema::table('businesses', function (Blueprint $table): void {
            $table->unique('gst_number', 'uq_businesses_gst_number');
        });
    }

    public function down(): void
    {
        Schema::table('businesses', function (Blueprint $table): void {
            $table->dropUnique('uq_businesses_gst_number');
        });
    }
};
