<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ImportLegacyBrandAmbassadors extends Command
{
    protected $signature = 'brand-ambassadors:import-legacy {--source=autoblue} {--file=} {--dry-run}';
    protected $description = 'Idempotently import the legacy Dhanode brand ambassador catalog';

    public function handle(): int
    {
        $source = preg_replace('/[^a-zA-Z0-9_]/', '', (string) $this->option('source'));
        if ($source === '') return self::FAILURE;

        if ($file = $this->option('file')) {
            if (! is_file($file)) {
                $this->error('Legacy export file was not found.');
                return self::FAILURE;
            }
            $rows = collect(json_decode((string) file_get_contents($file)))->map(fn ($row) => (object) $row);
        } else {
            $rows = DB::table("{$source}.brand_ambassadors as ambassadors")
                ->leftJoin(DB::raw("(select brand_ambassador_id, count(*) purchase_count from {$source}.brand_ambassador_purchases group by brand_ambassador_id) purchases"),
                    'purchases.brand_ambassador_id', '=', 'ambassadors.id')
                ->orderBy('ambassadors.id')->get(['ambassadors.*', DB::raw('coalesce(purchases.purchase_count, 0) as purchase_count')]);
        }

        if ($this->option('dry-run')) {
            $this->info("Found {$rows->count()} legacy ambassadors; ".$rows->where('is_active', 1)->whereNull('archived_at')->count().' active.');
            return self::SUCCESS;
        }

        DB::transaction(function () use ($rows) {
            foreach ($rows as $row) {
                $photoUrl = $row->photo_url ?? ($row->disk === 's3'
                    ? 'https://amzn-s3-dhanode-bucket.s3.eu-north-1.amazonaws.com/'.ltrim($row->photo_path, '/')
                    : 'https://dhanode.com/storage/'.ltrim($row->photo_path, '/'));
                $videoUrl = $row->video_url ?? (blank($row->video_path ?? null) ? null : (($row->video_disk ?? 'public') === 's3'
                    ? 'https://amzn-s3-dhanode-bucket.s3.eu-north-1.amazonaws.com/'.ltrim($row->video_path, '/')
                    : 'https://dhanode.com/storage/'.ltrim($row->video_path, '/')));

                $active = (bool) $row->is_active && ! $row->archived_at;
                $status = ! $active ? 'archived' : ((int) $row->purchase_count > 0 ? 'sold' : 'available');
                $appearance = trim((string) ($row->trained_prompt ?: $row->reference_prompt ?: $row->bio));
                if ($appearance === '') $appearance = "Maintain the consistent visual identity and facial appearance of {$row->name} from the reference image.";

                $existing = DB::table('brand_ambassadors')->where('legacy_source_id', $row->id)->first();
                $payload = [
                    'legacy_source_id' => $row->id, 'name' => $row->name,
                    'tagline' => $row->industry ?: 'Digital Brand Ambassador', 'industry' => $row->industry,
                    'description' => $row->bio ?: null, 'appearance_prompt' => $appearance,
                    'image_url' => $photoUrl, 'video_url' => $videoUrl,
                    'video_mime_type' => $row->video_mime_type ?? null,
                    'video_size_bytes' => max(0, (int) ($row->video_size_bytes ?? 0)),
                    'monthly_credits' => max(0, (int) $row->price_credits),
                    'status' => $status, 'updated_at' => now(),
                ];
                if ($existing) DB::table('brand_ambassadors')->where('id', $existing->id)->update($payload);
                else DB::table('brand_ambassadors')->insert($payload + ['public_id' => (string) Str::ulid(), 'created_at' => now()]);
            }
        });

        $this->info("Imported {$rows->count()} legacy ambassadors.");
        return self::SUCCESS;
    }
}
