<?php

namespace App\Console\Commands;

use App\Services\WebParity\WebParityAuditService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class AuditWebParity extends Command
{
    protected $signature = 'web:audit-parity {--output=storage/app/audits/web-parity.json} {--write-api-contract}';

    protected $description = 'Audit Flutter-to-Laravel web parity without changing app or API behavior';

    public function handle(WebParityAuditService $audit): int
    {
        $snapshot = $audit->snapshot();
        $output = base_path($this->option('output'));
        File::ensureDirectoryExists(dirname($output));
        File::put($output, json_encode($snapshot, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES).PHP_EOL);
        if ($this->option('write-api-contract')) {
            File::ensureDirectoryExists(base_path('contracts'));
            File::put(base_path('contracts/api_v1_routes.json'), json_encode($snapshot['api_contract'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES).PHP_EOL);
        } $this->table(['Metric', 'Count'], collect($snapshot['summary'])->map(fn ($value, $key) => [$key, $value])->values()->all());
        $this->info('Audit written to '.$output);

        return self::SUCCESS;
    }
}
