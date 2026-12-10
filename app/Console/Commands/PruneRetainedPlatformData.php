<?php

namespace App\Console\Commands;

use App\Models\DataExport;
use App\Services\Privacy\DataExportService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class PruneRetainedPlatformData extends Command
{
    protected $signature = 'platform:retention {--execute : Apply retention changes; default is dry-run}';

    protected $description = 'Report or apply launch-approved retention rules without deleting immutable audit logs';

    public function handle(DataExportService $exports): int
    {
        $execute = (bool) $this->option('execute');
        $targets = [
            'ai_payloads' => ['table' => 'ai_generation_audits', 'date' => 'requested_at', 'days' => config('launch.retention.ai_payload_days')],
            'whatsapp_media' => ['table' => 'whatsapp_messages', 'date' => 'created_at', 'days' => config('launch.retention.whatsapp_media_days')],
            'exports' => ['table' => 'data_exports', 'date' => 'created_at', 'days' => config('launch.retention.export_days')],
        ];

        foreach ($targets as $name => $target) {
            if (! Schema::hasTable($target['table']) || $target['days'] < 1) {
                $this->warn("{$name}: skipped");

                continue;
            }
            $query = DB::table($target['table'])->where($target['date'], '<', now()->subDays($target['days']));
            if ($name === 'exports') {
                // Never before the download period of a finished export is over, and not twice.
                $query->where('status', '!=', DataExportService::STATUS_EXPIRED)
                    ->where(fn ($open) => $open->whereNull('expires_at')->orWhere('expires_at', '<=', now()));
            }
            $count = (clone $query)->count();
            $this->line("{$name}: {$count} records eligible");
            if (! $execute || $count === 0) {
                continue;
            }
            match ($name) {
                'ai_payloads' => $query->update(['input_json' => null, 'prompt_text' => null, 'response_text' => null, 'response_json' => null, 'error_message' => null, 'updated_at' => now()]),
                'whatsapp_media' => $query->whereNotNull('media_url')->update(['media_url' => null, 'media_id' => null, 'provider_payload' => null, 'updated_at' => now()]),
                // Through the export service, so the ZIP file is deleted with the row's link to it
                // (privacy:prune-exports does the same every day, also when retention is off).
                'exports' => $query->orderBy('id')->pluck('id')->each(fn ($id) => ($export = DataExport::query()->find($id)) && $exports->expire($export)),
            };
        }

        $this->info($execute ? 'Retention rules applied.' : 'Dry-run only. Re-run with --execute after backup verification.');

        return self::SUCCESS;
    }
}
