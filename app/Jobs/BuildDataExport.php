<?php

namespace App\Jobs;

use App\Services\Privacy\DataExportService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Builds the ZIP of one self-service data export (see DataExportService and ExportMap).
 * Holds only the id of the request, never personal data.
 */
class BuildDataExport implements ShouldQueue
{
    use Queueable;

    // One try: a second run would only repeat a heavy read. The user can ask again.
    public int $tries = 1;

    // Must stay below the queue's retry_after (1200 s), or a second worker would pick the job up.
    public int $timeout = 900;

    public bool $failOnTimeout = true;

    public function __construct(public readonly int $exportId) {}

    public function handle(DataExportService $exports): void
    {
        $exports->process($this->exportId);
    }

    /** Reached when the worker stops the job (time limit, crash): leave no half-made export behind. */
    public function failed(?\Throwable $error = null): void
    {
        app(DataExportService::class)->markFailed($this->exportId, DataExportService::FAILURE_TIMEOUT);
    }
}
