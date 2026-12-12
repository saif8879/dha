<?php

namespace App\Services\Privacy;

use App\Jobs\BuildDataExport;
use App\Models\DataExport;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Self-service data export (owner decisions, 10 Dec 2026):
 * - one ZIP with the user's personal data and, for business owners, the data of the
 *   businesses they own (see ExportMap for the exact list);
 * - the download works for 7 days after the export is ready, then the file is deleted.
 *
 * The ZIP is built by a queued job (BuildDataExport), stored on the private "local" disk and
 * only ever sent through the signed download route. AccountErasureService removes the rows
 * and files through ErasureMap when an account is erased.
 */
class DataExportService
{
    public const DISK = 'local';

    public const FOLDER = 'privacy-exports';

    public const DOWNLOAD_ROUTE = 'api.v1.data-exports.download';

    public const STATUS_QUEUED = 'queued';

    public const STATUS_PROCESSING = 'processing';

    public const STATUS_READY = 'ready';

    public const STATUS_FAILED = 'failed';

    public const STATUS_EXPIRED = 'expired';

    /** Shown to the user. Never built from an error message: those can quote personal data. */
    public const FAILURE_GENERAL = 'The export could not be created. Please request it again.';

    public const FAILURE_ACCOUNT = 'The account is no longer active.';

    public const FAILURE_TIMEOUT = 'The export took too long and was stopped. Please request it again.';

    public function __construct(private readonly DataExportBuilder $builder) {}

    public function activeExport(User $user): ?DataExport
    {
        return DataExport::query()
            ->where('requested_by', $user->id)
            ->whereIn('status', [self::STATUS_QUEUED, self::STATUS_PROCESSING])
            ->latest('id')
            ->first();
    }

    public function latestExport(User $user): ?DataExport
    {
        return DataExport::query()->where('requested_by', $user->id)->latest('id')->first();
    }

    public function findForUser(User $user, string $publicId): ?DataExport
    {
        return DataExport::query()->where('public_id', $publicId)->where('requested_by', $user->id)->first();
    }

    /** Businesses this user owns that are not deleted. */
    public function ownedBusinesses(User $user): array
    {
        return DB::table('businesses')
            ->where('owner_user_id', $user->id)
            ->whereNull('deleted_at')
            ->orderBy('id')
            ->get(['id', 'public_id', 'name'])
            ->all();
    }

    /**
     * Asks for a new export. One export at a time per user: while one is waiting or being
     * built, that one is returned. A repeated call with the same Idempotency-Key also
     * returns the export it created.
     *
     * @return array{0: DataExport, 1: bool} the export and whether it was created now
     */
    public function request(User $user, string $idempotencyKey, bool $includeSecurityLog = false): array
    {
        [$export, $created] = DB::transaction(function () use ($user, $idempotencyKey, $includeSecurityLog) {
            // Lock the user row so two quick requests cannot create two exports.
            DB::table('users')->where('id', $user->id)->lockForUpdate()->first();
            if ($active = $this->activeExport($user)) {
                return [$active, false];
            }

            $recent = DataExport::query()->where('requested_by', $user->id)->where('created_at', '>', now()->subDay())->latest('id')->get();
            if ($same = $recent->first(fn (DataExport $export): bool => ($export->filters['request_key'] ?? null) === hash('sha256', $idempotencyKey))) {
                return [$same, false];
            }
            $limit = max(1, (int) config('privacy.export_daily_limit', 3));
            abort_if($recent->count() >= $limit, 429, "You can request up to {$limit} data exports in 24 hours. Please try again later.");

            $owned = $this->ownedBusinesses($user);
            $export = DataExport::create([
                'public_id' => (string) Str::ulid(),
                'business_id' => $owned ? (int) $owned[0]->id : null,
                'requested_by' => $user->id,
                'export_type' => 'privacy',
                'scope' => $owned ? 'personal_and_business' : 'personal',
                // Only a fingerprint of the client's key is kept, to recognise a repeated request.
                'filters' => [
                    'request_key' => hash('sha256', $idempotencyKey),
                    // Owner's choice: add the business security log (staff IP addresses). Off unless asked.
                    'include_security_log' => $owned !== [] && $includeSecurityLog,
                ],
                'status' => self::STATUS_QUEUED,
            ]);
            $this->audit((int) $user->id, 'data_export.requested', $export);

            return [$export, true];
        });

        if ($created) {
            BuildDataExport::dispatch($export->id);
            $export->refresh();
        }

        return [$export, $created];
    }

    /**
     * Builds the ZIP for one export. Called by the queued job. Never throws: every problem
     * ends in status "failed" with a short neutral reason and no file left behind.
     */
    public function process(int $exportId): void
    {
        // Claim it: a job that is delivered twice must not build twice.
        $claimed = DataExport::query()->where('id', $exportId)->where('status', self::STATUS_QUEUED)
            ->update(['status' => self::STATUS_PROCESSING, 'started_at' => now(), 'updated_at' => now()]);
        $export = $claimed ? DataExport::query()->find($exportId) : null;
        if (! $export) {
            return;
        }

        $workDir = $this->workPath().'/'.$export->public_id;
        $target = self::FOLDER.'/'.$export->public_id.'.zip';
        try {
            $user = User::query()->find($export->requested_by);
            if (! $user || $user->status !== 'active') {
                $this->markFailed($exportId, self::FAILURE_ACCOUNT);

                return;
            }
            $businesses = $this->ownedBusinesses($user);

            File::deleteDirectory($workDir);
            if (! File::makeDirectory($workDir, 0700, true)) {
                throw new RuntimeException('The export work folder could not be created.');
            }
            $zipPath = $this->builder->build($user, $businesses, $workDir, (bool) ($export->filters['include_security_log'] ?? false));

            $stream = fopen($zipPath, 'rb');
            try {
                if ($stream === false || ! Storage::disk(self::DISK)->writeStream($target, $stream, ['visibility' => 'private'])) {
                    throw new RuntimeException('The export archive could not be stored.');
                }
            } finally {
                if (is_resource($stream)) {
                    fclose($stream);
                }
            }

            $now = now();
            $finished = DataExport::query()->where('id', $exportId)->where('status', self::STATUS_PROCESSING)->update([
                'status' => self::STATUS_READY,
                'file_path' => $target,
                'business_id' => $businesses ? (int) $businesses[0]->id : null,
                'scope' => $businesses ? 'personal_and_business' : 'personal',
                'failure_reason' => null,
                'completed_at' => $now,
                'expires_at' => $now->copy()->addDays($this->linkDays()),
                'updated_at' => $now,
            ]);
            if (! $finished) {
                // The request disappeared meanwhile (account erased) or was stopped: keep no file.
                Storage::disk(self::DISK)->delete($target);
            }
        } catch (\Throwable $error) {
            // Class and place only: the message of a database error can quote personal data.
            Log::error('Data export failed', ['export' => $export->public_id, 'error' => $error::class, 'at' => basename($error->getFile()).':'.$error->getLine()]);
            Storage::disk(self::DISK)->delete($target);
            $this->markFailed($exportId, self::FAILURE_GENERAL);
        } finally {
            File::deleteDirectory($workDir);
        }
    }

    /** Marks a waiting or running export as failed and removes anything it left behind. */
    public function markFailed(int $exportId, string $reason): void
    {
        $export = DataExport::query()->find($exportId);
        if (! $export || ! in_array($export->status, [self::STATUS_QUEUED, self::STATUS_PROCESSING], true)) {
            return;
        }
        Storage::disk(self::DISK)->delete(self::FOLDER.'/'.$export->public_id.'.zip');
        File::deleteDirectory($this->workPath().'/'.$export->public_id);
        DataExport::query()->where('id', $exportId)->whereIn('status', [self::STATUS_QUEUED, self::STATUS_PROCESSING])->update([
            'status' => self::STATUS_FAILED, 'failure_reason' => Str::limit($reason, 190, ''), 'file_path' => null,
            'completed_at' => now(), 'updated_at' => now(),
        ]);
    }

    /** True while the ZIP may be downloaded: ready, inside its 7 days, requester still active. */
    public function isDownloadable(?DataExport $export): bool
    {
        if (! $export || $export->status !== self::STATUS_READY || blank($export->file_path)) {
            return false;
        }
        if (! $export->expires_at || $export->expires_at->isPast()) {
            return false;
        }

        return DB::table('users')->where('id', $export->requested_by)->where('status', 'active')->whereNull('deleted_at')->exists();
    }

    /**
     * Sends the ZIP of one export. The caller has already decided WHO may have it (the signed
     * link in the API, the signed-in requester on the website); this checks that the export is
     * still ready and inside its 7 days, records the download and streams the private file.
     */
    public function downloadResponse(?DataExport $export): StreamedResponse
    {
        abort_unless(
            $this->isDownloadable($export) && Storage::disk(self::DISK)->exists($export->file_path),
            404,
            'This data export is no longer available.'
        );
        $this->audit((int) $export->requested_by, 'data_export.downloaded', $export);

        return Storage::disk(self::DISK)->download(
            $export->file_path,
            'dhanode-data-export-'.$export->completed_at->format('Y-m-d').'.zip',
            ['Content-Type' => 'application/zip', 'Cache-Control' => 'no-store, private', 'X-Content-Type-Options' => 'nosniff']
        );
    }

    /**
     * A fresh, short-lived link to the download route.
     *
     * Only the path and query are signed (a "relative" signature), not the scheme and host.
     * The app sits behind Cloudflare, which may talk to the server over plain HTTP; a
     * signature over "https://host/..." would then fail to verify on a server that sees
     * "http://host/...". The path is the same on both sides.
     */
    public function downloadUrl(DataExport $export): string
    {
        $minutes = max(1, (int) config('privacy.export_download_link_minutes', 15));
        $path = URL::temporarySignedRoute(self::DOWNLOAD_ROUTE, now()->addMinutes($minutes), ['export' => $export->public_id], false);
        $root = rtrim((string) url('/'), '/');
        // Never hand out a plain-HTTP link when the site itself is HTTPS.
        if (Str::startsWith((string) config('app.url'), 'https://') && Str::startsWith($root, 'http://')) {
            $root = 'https://'.Str::after($root, 'http://');
        }

        return $root.$path;
    }

    /** Safe shape for API responses (no internal ids, no file path). */
    public function present(?DataExport $export): ?array
    {
        if (! $export) {
            return null;
        }
        $downloadable = $this->isDownloadable($export);
        $overdue = $export->status === self::STATUS_READY && ! $downloadable;
        $minutes = max(1, (int) config('privacy.export_download_link_minutes', 15));

        return [
            'id' => $export->public_id,
            'status' => $overdue ? self::STATUS_EXPIRED : $export->status,
            'scope' => $export->scope,
            'include_security_log' => (bool) ($export->filters['include_security_log'] ?? false),
            'created_at' => $export->created_at?->toIso8601String(),
            'completed_at' => $export->completed_at?->toIso8601String(),
            'expires_at' => $export->expires_at?->toIso8601String(),
            'failure_reason' => $export->status === self::STATUS_FAILED ? $export->failure_reason : null,
            'download_url' => $downloadable ? $this->downloadUrl($export) : null,
            'download_url_expires_at' => $downloadable ? now()->addMinutes($minutes)->toIso8601String() : null,
        ];
    }

    /** Deletes the ZIP of one export and marks it expired. False when the file could not be removed. */
    public function expire(DataExport $export): bool
    {
        if (! $this->deleteFile($export->file_path)) {
            return false;
        }
        $export->forceFill(['status' => self::STATUS_EXPIRED, 'file_path' => null])->save();

        return true;
    }

    /**
     * Daily clean-up, independent of RETENTION_ENABLED:
     *  - exports past their 7 days: file deleted, status "expired";
     *  - failed or expired rows that still point at a file: file deleted;
     *  - exports stuck waiting or running: marked failed so the user can ask again;
     *  - ZIP files and work folders that belong to no export any more: deleted.
     *
     * @return array{expired: int, stuck: int, orphans: int, problems: int}
     */
    public function prune(): array
    {
        $result = ['expired' => 0, 'stuck' => 0, 'orphans' => 0, 'problems' => 0];

        DataExport::query()
            ->whereNotNull('file_path')
            ->where(fn ($query) => $query
                ->whereIn('status', [self::STATUS_FAILED, self::STATUS_EXPIRED])
                ->orWhere(fn ($ready) => $ready->where('status', self::STATUS_READY)->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '<=', now()))))
            ->orderBy('id')->pluck('id')
            ->each(function ($id) use (&$result): void {
                $export = DataExport::query()->find($id);
                if (! $export) {
                    return;
                }
                if ($export->status !== self::STATUS_READY) {
                    $this->deleteFile($export->file_path) ? $export->forceFill(['file_path' => null])->save() : $result['problems']++;

                    return;
                }
                $this->expire($export) ? $result['expired']++ : $result['problems']++;
            });

        $staleBefore = now()->subHours(max(1, (int) config('privacy.export_stale_hours', 6)));
        DataExport::query()
            ->whereIn('status', [self::STATUS_QUEUED, self::STATUS_PROCESSING])
            ->where('updated_at', '<', $staleBefore)
            ->orderBy('id')->pluck('id')
            ->each(function ($id) use (&$result): void {
                $this->markFailed((int) $id, self::FAILURE_TIMEOUT);
                $result['stuck']++;
            });

        // Files without a row (for example the row was removed while the ZIP was being stored).
        $disk = Storage::disk(self::DISK);
        $dayAgo = now()->subDay()->getTimestamp();
        foreach ($disk->files(self::FOLDER) as $file) {
            if (DataExport::query()->where('file_path', $file)->exists() || $disk->lastModified($file) > $dayAgo) {
                continue;
            }
            $this->deleteFile($file) ? $result['orphans']++ : $result['problems']++;
        }
        // Work folders left by a build that was killed.
        if (File::isDirectory($this->workPath())) {
            foreach (File::directories($this->workPath()) as $directory) {
                if (File::lastModified($directory) <= $dayAgo) {
                    File::deleteDirectory($directory);
                }
            }
        }

        return $result;
    }

    public function audit(int $userId, string $event, DataExport $export): void
    {
        DB::table('audit_logs')->insert([
            'business_id' => $export->business_id,
            'user_id' => $userId,
            'event' => $event,
            'auditable_type' => 'data_export',
            'auditable_id' => $export->public_id,
            'new_values' => json_encode(['status' => $export->status, 'scope' => $export->scope]),
            'url' => request()->path(),
            'ip_address' => request()->ip(),
            'user_agent' => Str::limit((string) request()->userAgent(), 500, ''),
            'request_id' => request()->header('X-Request-Id'),
            'created_at' => now(),
        ]);
    }

    private function deleteFile(?string $path): bool
    {
        // Only ever inside the export folder, whatever a row says.
        if (blank($path) || ! Str::startsWith($path, self::FOLDER.'/') || Str::contains($path, '..')) {
            return true;
        }
        $disk = Storage::disk(self::DISK);
        $disk->delete($path);

        return ! $disk->exists($path);
    }

    private function linkDays(): int
    {
        return max(1, (int) config('privacy.export_link_days', 7));
    }

    private function workPath(): string
    {
        return rtrim((string) config('privacy.export_work_path'), '/');
    }
}
