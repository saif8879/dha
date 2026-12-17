<?php

namespace App\Services\WhatsApp;

use App\Events\WhatsAppMessageCreated;
use App\Jobs\AnalyzeWhatsAppConversationLead;
use App\Models\BusinessAiSetting;
use App\Models\WhatsappAccount;
use App\Models\WhatsappContact;
use App\Models\WhatsappConversation;
use App\Models\WhatsappMessage;
use App\Services\Crm\CustomerLinkService;
use Carbon\Carbon;
use App\Services\Notifications\MemberNotifier;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class EvolutionMessageImporter
{
    public function __construct(private readonly ConversationService $conversations, private readonly EvolutionApiGateway $evolution) {}

    public function import(WhatsappAccount $account, array $items, bool $allowAutoReply = false): array
    {
        $created = 0;
        $contacts = [];
        $settings = BusinessAiSetting::where('business_id', $account->business_id)
            ->where(fn ($query) => $query->where('branch_id', $account->branch_id)->orWhereNull('branch_id'))
            ->orderByRaw('branch_id IS NULL')->first();
        $aiEnabled = (bool) $settings?->auto_reply_enabled;

        foreach ($items as $item) {
            if (! is_array($item)) {
                continue;
            }

            $remote = (string) (data_get($item, 'key.remoteJidAlt') ?: data_get($item, 'key.remoteJid'));
            if ($remote === '' || str_contains($remote, '@g.us') || str_contains($remote, 'status@broadcast')) {
                continue;
            }

            $waId = preg_replace('/[^0-9A-Za-z_-]+/', '', strtok($remote, '@'));
            $phoneJid = (string) data_get($item, 'key.remoteJidAlt');
            $phone = str_contains($phoneJid, '@s.whatsapp.net')
                ? preg_replace('/\D+/', '', strtok($phoneJid, '@'))
                : (str_contains($remote, '@s.whatsapp.net') ? preg_replace('/\D+/', '', strtok($remote, '@')) : null);
            $providerId = (string) data_get($item, 'key.id');
            if ($waId === '' || $providerId === '') {
                continue;
            }

            $fromMe = (bool) data_get($item, 'key.fromMe', false);
            [$type, $text, $mediaUrl] = $this->content($item);
            $cachedMedia = $this->cacheMedia($account, $item, $type);
            $occurredAt = $this->timestamp(data_get($item, 'messageTimestamp'));
            if ($account->connected_at && $occurredAt->lt($account->connected_at->copy()->startOfSecond())) {
                continue;
            }

            [$message, $conversation] = DB::transaction(function () use ($account, $item, $waId, $phone, $providerId, $fromMe, $type, $text, $mediaUrl, $cachedMedia, $occurredAt, $aiEnabled) {
                $contact = WhatsappContact::firstOrCreate(
                    ['whatsapp_account_id' => $account->id, 'wa_id' => $waId],
                    [
                        'business_id' => $account->business_id,
                        'profile_name' => data_get($item, 'pushName'),
                        'mobile' => $phone ?: $waId,
                        'last_message_at' => $occurredAt,
                        'is_blocked' => false,
                        'metadata' => ['remote_jid' => data_get($item, 'key.remoteJid')],
                    ]
                );
                if (filled(data_get($item, 'pushName')) && blank($contact->profile_name)) {
                    $contact->profile_name = data_get($item, 'pushName');
                }
                if ($phone && $contact->mobile !== $phone) {
                    $contact->mobile = $phone;
                }
                if (! $contact->last_message_at || $contact->last_message_at->lt($occurredAt)) {
                    $contact->last_message_at = $occurredAt;
                }
                $contact->save();

                $conversation = WhatsappConversation::firstOrCreate(
                    [
                        'business_id' => $account->business_id,
                        'whatsapp_account_id' => $account->id,
                        'whatsapp_contact_id' => $contact->id,
                        'status' => 'open',
                    ],
                    [
                        'public_id' => (string) Str::ulid(),
                        'branch_id' => $account->branch_id,
                        'handling_mode' => $aiEnabled ? 'ai' : 'human',
                        'ai_enabled' => $aiEnabled,
                        'started_at' => $occurredAt,
                        'last_message_at' => $occurredAt,
                    ]
                );

                app(CustomerLinkService::class)->linkContact((int) $contact->id);

                $message = WhatsappMessage::firstOrCreate(
                    ['whatsapp_account_id' => $account->id, 'provider_message_id' => $providerId],
                    [
                        'public_id' => (string) Str::ulid(),
                        'business_id' => $account->business_id,
                        'conversation_id' => $conversation->id,
                        'direction' => $fromMe ? 'outbound' : 'inbound',
                        'sender_type' => $fromMe ? 'human' : 'customer',
                        'message_type' => $type,
                        'text_body' => $text,
                        'media_url' => $mediaUrl,
                        'status' => $fromMe ? strtolower((string) ($item['status'] ?? 'sent')) : 'received',
                        'sent_at' => $fromMe ? $occurredAt : null,
                        'provider_payload' => array_merge($item, $cachedMedia ?: []),
                    ]
                );

                if ($message->wasRecentlyCreated) {
                    $message->forceFill(['created_at' => $occurredAt, 'updated_at' => $occurredAt])->saveQuietly();
                } elseif ($cachedMedia && ! data_get($message->provider_payload, '_dhanode_cached_media_path')) {
                    $message->provider_payload = array_merge($message->provider_payload ?: [], $cachedMedia);
                    $message->save();
                }
                if (! $conversation->last_message_at || $conversation->last_message_at->lt($occurredAt)) {
                    $conversation->update(['last_message_at' => $occurredAt]);
                }

                return [$message, $conversation];
            });

            $contacts[$waId] = true;
            $this->enrichProfile($account, $conversation->whatsappContact, $phone ?: $waId);
            if ($message->wasRecentlyCreated) {
                $created++;
                event(new WhatsAppMessageCreated($message));
                // $allowAutoReply is true only for messages arriving now, not for imported chat history.
                if ($allowAutoReply && ! $fromMe) {
                    rescue(fn () => MemberNotifier::customerReplied((int) $conversation->id, $text));
                }
                // STOP / START replies change the person's choice. They get no AI reply (Acceptable Use Policy).
                $optChoice = $allowAutoReply && ! $fromMe && $type === 'text'
                    ? app(WhatsAppOptOuts::class)->handleIncoming((int) $account->business_id, $phone ?: $waId, $text) : null;
                if ($allowAutoReply && ! $fromMe && ! $optChoice && in_array($type, ['text', 'image', 'document'], true)) {
                    DB::afterCommit(fn () => $this->conversations->autoReply($conversation->fresh()));
                }
                if (! $fromMe && in_array($type, ['text', 'image', 'document'], true)) {
                    DB::afterCommit(fn () => AnalyzeWhatsAppConversationLead::dispatch($conversation->id));
                }
            }
        }

        return ['received' => count($items), 'imported' => $created, 'contacts' => count($contacts)];
    }

    private function enrichProfile(WhatsappAccount $account, WhatsappContact $contact, string $number): void
    {
        if ($contact->profile_picture_synced_at?->gt(now()->subDays(7))) {
            return;
        }
        try {
            $instance = data_get($account->settings, 'instance_name') ?: $account->waba_id;
            $contact->update([
                'profile_picture_url' => $this->evolution->profilePicture($instance, $number) ?: $contact->profile_picture_url,
                'profile_picture_synced_at' => now(),
            ]);
        } catch (\Throwable $error) {
            report($error);
            $contact->update(['profile_picture_synced_at' => now()]);
        }
    }

    private function content(array $item): array
    {
        $message = (array) ($item['message'] ?? []);
        if (filled(data_get($message, 'conversation'))) {
            return ['text', trim((string) data_get($message, 'conversation')), null];
        }
        if (filled(data_get($message, 'extendedTextMessage.text'))) {
            return ['text', trim((string) data_get($message, 'extendedTextMessage.text')), null];
        }
        foreach (['imageMessage' => 'image', 'videoMessage' => 'video', 'audioMessage' => 'audio', 'documentMessage' => 'document', 'stickerMessage' => 'sticker'] as $key => $type) {
            if (isset($message[$key])) {
                $caption = data_get($message, "$key.caption") ?: data_get($message, "$key.fileName");

                // SECURITY (second pass): the media "url" is written by the sender's WhatsApp client. Keep it only
                // when it is a normal https link, so a "javascript:" link can never reach an admin page.
                $url = data_get($message, "$key.url");
                $url = is_string($url) && strlen($url) <= 1000 && preg_match('#^https://[^\s<>"\']+$#i', $url) ? $url : null;

                return [$type, $caption ? trim((string) $caption) : null, $url];
            }
        }

        return [strtolower(str_replace('Message', '', (string) ($item['messageType'] ?? 'unknown'))) ?: 'unknown', null, null];
    }

    private function timestamp(mixed $raw): Carbon
    {
        $seconds = is_array($raw) ? ($raw['low'] ?? null) : $raw;
        if (is_numeric($seconds) && (int) $seconds > 0) {
            return Carbon::createFromTimestamp((int) $seconds);
        }

        return now();
    }

    public function cacheMedia(WhatsappAccount $account, array $item, string $type): ?array
    {
        if (! in_array($type, ['image', 'video', 'audio', 'sticker', 'document'], true)) {
            return null;
        }
        try {
            $existing = WhatsappMessage::where('whatsapp_account_id', $account->id)->where('provider_message_id', data_get($item, 'key.id'))->first();
            $cached = data_get($existing?->provider_payload, '_dhanode_cached_media_path');
            $disk = data_get($existing?->provider_payload, '_dhanode_cached_media_disk', 'local');
            if ($cached && Storage::disk($disk)->exists($cached)) {
                return array_filter($existing->provider_payload, fn ($key) => str_starts_with($key, '_dhanode_cached_media_'), ARRAY_FILTER_USE_KEY);
            }
            $instance = data_get($account->settings, 'instance_name') ?: $account->waba_id;
            if (! $instance) {
                return null;
            }
            if (! data_get($item, 'message')) {
                $item = $this->evolution->message($instance, (string) data_get($item, 'key.id')) ?: [];
                if (! $item) return null;
            }
            $media = $this->evolution->mediaBase64($instance, $item);
            $encoded = (string) data_get($media, 'base64');
            if ($encoded === '') {
                return null;
            }
            if (str_contains($encoded, ',')) {
                $encoded = explode(',', $encoded, 2)[1];
            }
            $binary = base64_decode($encoded, true);
            if ($binary === false) {
                return null;
            }
            $mime = (string) (data_get($media, 'mimetype') ?: 'application/octet-stream');
            $original = (string) (data_get($item, 'message.documentMessage.fileName') ?: ($type.'-'.data_get($item, 'key.id')));
            $extension = strtolower(pathinfo($original, PATHINFO_EXTENSION));
            if ($extension === '') {
                $extension = match ($mime) {
                    'video/mp4' => 'mp4', 'video/webm' => 'webm', 'audio/ogg' => 'ogg', 'audio/mpeg' => 'mp3',
                    'application/pdf' => 'pdf', 'text/plain' => 'txt', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx', 'image/png' => 'png', 'image/webp' => 'webp', 'image/jpeg' => 'jpg', default => 'bin'
                };
            }
            // SECURITY: message id and extension come from the sender's side; keep only safe characters so the
            // saved file can never leave this account's media folder or carry an odd extension.
            $extension = preg_match('/^[a-z0-9]{1,8}$/', $extension) ? $extension : 'bin';
            $messageKey = preg_replace('/[^A-Za-z0-9_-]/', '', (string) data_get($item, 'key.id')) ?: (string) Str::ulid();
            $path = 'whatsapp-media/'.$account->public_id.'/'.$messageKey.'.'.$extension;
            if (! Storage::disk('local')->put($path, $binary)) {
                throw new \RuntimeException('WhatsApp media archive failed.');
            }

            return ['_dhanode_cached_media_path' => $path, '_dhanode_cached_media_disk' => 'local', '_dhanode_cached_media_mimetype' => $mime, '_dhanode_cached_media_filename' => basename($original)];
        } catch (\Throwable $error) {
            Log::warning('WhatsApp media archive pending', ['account_id' => $account->id, 'type' => $type, 'error_class' => get_class($error)]);

            return null;
        }
    }
}
