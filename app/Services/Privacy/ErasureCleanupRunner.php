<?php

namespace App\Services\Privacy;

use App\Services\WhatsApp\EvolutionApiGateway;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Does the part of an erasure that lives outside the database: stored files, the WhatsApp
 * session at the provider, the Google token. It works through the list that
 * AccountErasureService saved in account_deletion_cleanup_tasks and removes each line
 * once it is done, so a run that was interrupted simply continues next time.
 */
class ErasureCleanupRunner
{
    public const TABLE = 'account_deletion_cleanup_tasks';

    public const FILE = 'file';

    public const DIRECTORY = 'directory';

    public const WHATSAPP_LOGOUT = 'whatsapp_logout';

    public const GOOGLE_REVOKE = 'google_revoke';

    /**
     * Not a job: the WhatsApp instance names of an erased business, kept for a few days so
     * late webhook events can still be found and removed (see AccountErasureService::sweep).
     */
    public const SWEEP_REFERENCE = 'sweep_reference';

    /** Only the two application disks are ever touched. */
    private const DISKS = ['local', 'public'];

    /** Revoking at Google is a courtesy (the token is already gone here): stop after this many tries. */
    private const GOOGLE_MAX_ATTEMPTS = 5;

    public function __construct(private readonly EvolutionApiGateway $evolution) {}

    /** @return int number of tasks that could not be finished and stay for the next run */
    public function run(int $requestId): int
    {
        $left = 0;
        $tasks = DB::table(self::TABLE)->where('account_deletion_request_id', $requestId)
            ->where('kind', '!=', self::SWEEP_REFERENCE)->orderBy('id')->get();
        foreach ($tasks as $task) {
            try {
                $this->perform($task);
                DB::table(self::TABLE)->where('id', $task->id)->delete();
            } catch (\Throwable $e) {
                report($e);
                if ($task->kind === self::GOOGLE_REVOKE && (int) $task->attempts + 1 >= self::GOOGLE_MAX_ATTEMPTS) {
                    DB::table(self::TABLE)->where('id', $task->id)->delete();

                    continue;
                }
                // Only the kind of error is stored: a provider message could quote personal data.
                DB::table(self::TABLE)->where('id', $task->id)->update([
                    'attempts' => min(255, (int) $task->attempts + 1),
                    'last_error' => class_basename($e),
                    'updated_at' => now(),
                ]);
                $left++;
            }
        }

        return $left;
    }

    public function pending(int $requestId): int
    {
        return DB::table(self::TABLE)->where('account_deletion_request_id', $requestId)
            ->where('kind', '!=', self::SWEEP_REFERENCE)->count();
    }

    private function perform(object $task): void
    {
        match ($task->kind) {
            self::FILE => $this->deleteFile((string) $task->disk, (string) $task->target),
            self::DIRECTORY => $this->deleteDirectory((string) $task->disk, (string) $task->target),
            self::WHATSAPP_LOGOUT => $this->logoutWhatsapp((string) $task->target),
            self::GOOGLE_REVOKE => $this->revokeGoogleToken((string) $task->target),
            default => throw new RuntimeException('Unknown cleanup task.'),
        };
    }

    private function deleteFile(string $disk, string $path): void
    {
        $storage = $this->disk($disk);
        if (! $storage->delete($path) && $storage->exists($path)) {
            throw new RuntimeException('A stored file could not be deleted.');
        }
    }

    private function deleteDirectory(string $disk, string $path): void
    {
        $storage = $this->disk($disk);
        if (! $storage->deleteDirectory($path) && $storage->directoryExists($path)) {
            throw new RuntimeException('A storage folder could not be deleted.');
        }
    }

    private function disk(string $disk)
    {
        if (! in_array($disk, self::DISKS, true)) {
            throw new RuntimeException('Unknown storage disk.');
        }

        return Storage::disk($disk);
    }

    private function logoutWhatsapp(string $instance): void
    {
        // Without a configured provider there is no live WhatsApp session to end.
        if (! config('services.evolution.enabled') || ! config('services.evolution.base_url')) {
            return;
        }
        // The gateway treats "instance not found" as already logged out.
        $this->evolution->logout($instance);
    }

    private function revokeGoogleToken(string $encryptedToken): void
    {
        try {
            $token = Crypt::decryptString($encryptedToken);
        } catch (\Throwable) {
            return; // Unreadable token: nothing that could be revoked.
        }
        if ($token === '') {
            return;
        }
        // Same call the YouTube "disconnect" button makes. A 4xx answer means Google no longer
        // knows the token, which is the result we want.
        $response = Http::asForm()->timeout(10)->post('https://oauth2.googleapis.com/revoke', ['token' => $token]);
        if ($response->serverError()) {
            throw new RuntimeException('Google token revocation is temporarily unavailable.');
        }
    }
}
