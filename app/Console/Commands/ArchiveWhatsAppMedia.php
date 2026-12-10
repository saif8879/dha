<?php

namespace App\Console\Commands;

use App\Models\WhatsappAccount;
use App\Models\WhatsappMessage;
use App\Services\WhatsApp\EvolutionMessageImporter;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class ArchiveWhatsAppMedia extends Command
{
    private array $archiveIndex = [];
    protected $signature = 'media:archive-whatsapp {--limit=30} {--shards=1} {--shard=0}';

    protected $description = 'Archive retrievable historical WhatsApp media without sending messages; retry unavailable provider media after six hours.';

    public function handle(EvolutionMessageImporter $importer): int
    {
        $shards = max(1, min(4, (int) $this->option('shards')));
        $shard = (int) $this->option('shard');
        if ($shard < 0 || $shard >= $shards) return self::FAILURE;
        $lock = \Illuminate\Support\Facades\Cache::lock('media:archive-whatsapp'.($shards > 1 ? ':'.$shard.'-of-'.$shards : ''), 3600);
        if (! $lock->get()) {
            $this->line('A media archive pass is already running.');
            return self::SUCCESS;
        }
        try {
            return $this->archive($importer);
        } finally {
            $lock->release();
        }
    }

    private function archive(EvolutionMessageImporter $importer): int
    {
        $checked = 0;
        $archived = 0;
        $pending = 0;
        $shards = max(1, min(4, (int) $this->option('shards')));
        foreach (WhatsappMessage::whereIn('message_type', ['image', 'video', 'audio', 'document', 'sticker'])
            ->whereRaw('id % ? = ?', [$shards, (int) $this->option('shard')])->orderByDesc('id')->cursor() as $message) {
            $payload = $message->provider_payload ?: [];
            $path = data_get($payload, '_dhanode_cached_media_path');
            $disk = data_get($payload, '_dhanode_cached_media_disk', 'local');
            if ($path && Storage::disk($disk)->exists($path)) {
                continue;
            }
            $attempt = data_get($payload, '_dhanode_archive_attempt');
            if ($attempt && Carbon::parse($attempt)->gt(now()->subHours(6))) {
                continue;
            }
            if ($checked++ >= max(1, (int) $this->option('limit'))) {
                break;
            }
            $account = WhatsappAccount::find($message->whatsapp_account_id);
            $result = $account ? $this->existingArchive($account, (string) $message->provider_message_id) : null;
            if (! $result && $account && $account->provider === 'evolution' && $message->provider_message_id) {
                if (! data_get($payload, 'key.id')) {
                    $payload['key']['id'] = $message->provider_message_id;
                }
                $result = $importer->cacheMedia($account, $payload, $message->message_type);
            }
            $message->refresh();
            $message->provider_payload = array_merge($message->provider_payload ?: [], $result ?: [], [
                '_dhanode_archive_attempt' => now()->toIso8601String(),
                '_dhanode_archive_status' => $result ? 'archived' : 'provider_unavailable',
            ]);
            $message->save();
            $result ? $archived++ : $pending++;
            if (($archived + $pending) % 20 === 0) {
                $this->line("Archived {$archived}; unavailable {$pending}");
            }
        }
        $this->line(json_encode(['archived' => $archived, 'provider_unavailable' => $pending]));

        return self::SUCCESS;
    }

    public function existingArchive(WhatsappAccount $account, string $providerId): ?array
    {
        if ($providerId === '') return null;
        if (! isset($this->archiveIndex[$account->public_id])) {
            $this->archiveIndex[$account->public_id] = [];
            foreach (Storage::disk('local')->files('whatsapp-media/'.$account->public_id) as $path) {
                $this->archiveIndex[$account->public_id][pathinfo($path, PATHINFO_FILENAME)] = $path;
            }
        }
        $path = $this->archiveIndex[$account->public_id][$providerId] ?? null;
        return $path ? [
            '_dhanode_cached_media_path' => $path,
            '_dhanode_cached_media_disk' => 'local',
            '_dhanode_cached_media_mimetype' => Storage::disk('local')->mimeType($path) ?: 'application/octet-stream',
            '_dhanode_cached_media_filename' => basename($path),
        ] : null;
    }
}
