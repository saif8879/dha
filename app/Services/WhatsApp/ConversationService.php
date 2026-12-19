<?php

namespace App\Services\WhatsApp;

use App\Events\WhatsAppMessageCreated;
use App\Models\AiGeneration;
use App\Models\BusinessAiSetting;
use App\Models\User;
use App\Models\WhatsappConversation;
use App\Models\WhatsappHumanTakeover;
use App\Models\WhatsappMessage;
use App\Services\AI\ContentSafetyService;
use App\Services\AI\ConversationAiService;
use App\Services\Billing\BundleWallet;
use App\Services\Billing\CreditLedgerService;
use App\Services\Billing\MonthlyBundle;
use App\Services\Notifications\MemberNotifier;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class ConversationService
{
    private const LEGACY_SAMPLE_MARKER = '[[GENERATE_CONCEPT_SAMPLE]]';

    private ?CreditLedgerService $ledger = null;

    private ?BundleWallet $wallet = null;

    public function __construct(
        private ConversationAiService $ai,
        private EvolutionApiGateway $evolution,
        private MetaCloudApiGateway $meta,
        private ConversationLeadAnalyzer $leadAnalyzer,
        private ContentSafetyService $safety,
        ?CreditLedgerService $ledger = null,
        ?BundleWallet $wallet = null,
    ) {
        $this->ledger = $ledger;
        $this->wallet = $wallet;
    }

    public function generate(WhatsappConversation $conversation, ?User $user = null): AiGeneration
    {
        return $this->ai->generate($conversation, $user?->id);
    }

    public function sendGeneration(WhatsappConversation $conversation, AiGeneration $generation): WhatsappMessage
    {
        abort_unless($generation->conversation_id === $conversation->id, 404);
        $text = $generation->contents()->where('content_type', 'text')->value('content');
        if (! $text) {
            throw new RuntimeException('AI generation has no sendable text.');
        }
        $sampleRequest = str_contains($text, self::LEGACY_SAMPLE_MARKER)
            || $this->requestsConceptSample($conversation, $text);
        $text = $this->safety->safeWhatsAppReply(
            trim(str_replace(self::LEGACY_SAMPLE_MARKER, '', $text)),
            (string) $conversation->messages()->where('direction', 'inbound')->latest('id')->value('text_body')
        );

        return $sampleRequest
            ? $this->escalateSampleRequest($conversation, $generation)
            : $this->sendText($conversation, $text, $generation);
    }

    public function sendText(WhatsappConversation $conversation, string $text, ?AiGeneration $generation = null, ?User $sender = null): WhatsappMessage
    {
        $conversation->loadMissing(['whatsappAccount', 'whatsappContact']);
        $account = $conversation->whatsappAccount;
        $contact = $conversation->whatsappContact;
        if ($account->provider === MetaCloudApiGateway::PROVIDER) {
            $provider = $this->meta->sendText($account, $contact->mobile, $text);
        } elseif ($account->provider === 'evolution') {
            $instance = data_get($account->settings, 'instance_name') ?: $account->waba_id;
            $provider = $this->evolution->sendText($instance, $contact->mobile, $text);
        } else {
            throw new RuntimeException('This WhatsApp number uses a provider Dhanode cannot send through.');
        }

        $message = DB::transaction(function () use ($conversation, $account, $text, $generation, $sender, $provider) {
            $message = WhatsappMessage::create([
                'public_id' => (string) Str::ulid(), 'business_id' => $conversation->business_id,
                'conversation_id' => $conversation->id, 'whatsapp_account_id' => $account->id,
                'provider_message_id' => data_get($provider, 'key.id') ?? data_get($provider, 'messages.0.id') ?? data_get($provider, 'id'),
                'direction' => 'outbound', 'sender_type' => $generation ? 'ai' : 'human',
                'sender_user_id' => $sender?->id, 'message_type' => 'text', 'text_body' => $text,
                'status' => 'sent', 'sent_at' => now(), 'ai_generation_id' => $generation?->id,
                'provider_payload' => $provider,
            ]);
            $conversation->update(['last_message_at' => now()]);
            DB::afterCommit(fn () => event(new WhatsAppMessageCreated($message)));

            return $message;
        });
        if ($generation) {
            $this->chargeAiReply($conversation, $message, $generation, $sender);
        }

        return $message;
    }

    /**
     * Monthly Bundle: a standard AI reply costs 0.25 credit, charged once per sent message. The message is already
     * with the customer, so a failed charge is logged and never undoes the send.
     */
    private function chargeAiReply(WhatsappConversation $conversation, WhatsappMessage $message, AiGeneration $generation, ?User $sender): void
    {
        $rate = MonthlyBundle::rateUnits('ai_reply');
        try {
            ($this->ledger ?? app(CreditLedgerService::class))->debitUnits((int) $conversation->business_id, $conversation->branch_id, $sender?->id, $rate, 'ai_reply', 'whatsapp_message', $message->public_id,
                'AI reply on WhatsApp', ['conversation_id' => $conversation->public_id, 'ai_generation_id' => $generation->public_id], 1, $rate);
        } catch (\Throwable $e) {
            Log::warning('An AI reply was sent but its credit was not charged.', ['message' => $message->public_id, 'error' => $e->getMessage()]);
        }
    }

    /** With too few credits the AI stays quiet: a person on the team takes the chat and the owner is asked to top up. */
    private function waitForTopUp(WhatsappConversation $conversation): bool
    {
        $rate = MonthlyBundle::rateUnits('ai_reply');
        $available = ($this->wallet ?? app(BundleWallet::class))->available((int) $conversation->business_id);
        if ($available >= $rate) {
            return false;
        }
        if (! $conversation->assigned_to && ($employee = $this->employeeFor($conversation))) {
            $conversation->update(['assigned_to' => $employee]);
        }
        DB::afterCommit(fn () => rescue(fn () => MemberNotifier::creditsShortfall((int) $conversation->business_id, $available, $rate)));

        return true;
    }

    public function sendMedia(WhatsappConversation $conversation, UploadedFile $file, string $caption = '', ?User $sender = null, ?WhatsappMessage $replyTo = null): WhatsappMessage
    {
        $conversation->loadMissing(['whatsappAccount', 'whatsappContact']);
        $account = $conversation->whatsappAccount;
        if (! in_array($account->provider, ['evolution', MetaCloudApiGateway::PROVIDER], true)) {
            throw new RuntimeException('This WhatsApp number uses a provider Dhanode cannot send media through.');
        }

        $mime = (string) ($file->getMimeType() ?: 'application/octet-stream');
        $name = preg_replace('/[^A-Za-z0-9._-]/', '-', $file->getClientOriginalName()) ?: 'attachment';
        // SECURITY: the stored file gets an extension from its checked content type, never the
        // uploader's own extension (a text file named "x.html" would otherwise be served as a web page).
        $path = $file->storeAs('whatsapp/outbound/'.$conversation->public_id, Str::ulid().'.'.($file->extension() ?: 'bin'), 'public');
        $storageUrl = Storage::disk('public')->url($path);
        $url = str_starts_with($storageUrl, 'http://') || str_starts_with($storageUrl, 'https://')
            ? $storageUrl
            : url($storageUrl);
        if ($account->provider === MetaCloudApiGateway::PROVIDER) {
            $provider = $this->meta->sendMedia($account, $conversation->whatsappContact->mobile, $url, $mime, $name, $caption);
        } else {
            $instance = data_get($account->settings, 'instance_name') ?: $account->waba_id;
            $provider = $this->evolution->sendMedia($instance, $conversation->whatsappContact->mobile, $url, $mime, $name, $caption);
        }
        $type = str_starts_with($mime, 'image/') ? 'image' : (str_starts_with($mime, 'video/') ? 'video' : 'document');

        return DB::transaction(function () use ($conversation, $account, $sender, $replyTo, $provider, $path, $url, $mime, $name, $caption, $type) {
            $payload = array_merge($provider, [
                '_dhanode_cached_media_path' => $path,
                '_dhanode_cached_media_disk' => 'public',
                '_dhanode_cached_media_mimetype' => $mime,
                '_dhanode_cached_media_filename' => $name,
                '_dhanode_reply_to_public_id' => $replyTo?->public_id,
            ]);
            $message = WhatsappMessage::create([
                'public_id' => (string) Str::ulid(), 'business_id' => $conversation->business_id,
                'conversation_id' => $conversation->id, 'whatsapp_account_id' => $account->id,
                'provider_message_id' => data_get($provider, 'key.id') ?? data_get($provider, 'messages.0.id') ?? data_get($provider, 'id'),
                'reply_to_message_id' => $replyTo?->id, 'direction' => 'outbound', 'sender_type' => 'human',
                'sender_user_id' => $sender?->id, 'message_type' => $type, 'text_body' => $caption ?: null,
                'media_url' => $url, 'status' => 'sent', 'sent_at' => now(), 'provider_payload' => $payload,
            ]);
            $conversation->update(['last_message_at' => now()]);
            DB::afterCommit(fn () => event(new WhatsAppMessageCreated($message)));

            return $message;
        });
    }

    public function autoReply(WhatsappConversation $conversation): ?WhatsappMessage
    {
        $settings = BusinessAiSetting::where('business_id', $conversation->business_id)
            ->where(fn ($query) => $query->where('branch_id', $conversation->branch_id)->orWhereNull('branch_id'))
            ->orderByRaw('branch_id IS NULL')->first();
        if (! $settings || ! $settings->auto_reply_enabled || ! $conversation->ai_enabled || $conversation->handling_mode !== 'ai') {
            return null;
        }
        if ($this->waitForTopUp($conversation)) {
            return null;
        }
        if ($this->requestsConceptSample($conversation, '')) {
            return $this->escalateSampleRequest($conversation);
        }
        $generation = $this->generate($conversation);
        if ((float) $generation->confidence_score * 100 < (float) $settings->confidence_threshold) {
            $conversation->refresh();
            if (! $conversation->ai_enabled || $conversation->handling_mode !== 'ai') {
                return null;
            }
            return $this->sendText($conversation, 'Could you share a little more detail about your request so we can help accurately?', $generation);
        }

        $conversation->refresh();
        if (! $conversation->ai_enabled || $conversation->handling_mode !== 'ai') {
            return null;
        }
        return $this->sendGeneration($conversation, $generation);
    }

    public function sendConceptSample(WhatsappConversation $conversation, AiGeneration $replyGeneration): ?WhatsappMessage
    {
        // Kept for compatibility with already queued legacy jobs. Never sends media.
        return null;
    }

    private function escalateSampleRequest(WhatsappConversation $conversation, ?AiGeneration $generation = null): WhatsappMessage
    {
        $lead = $this->leadAnalyzer->markSampleRequestHot($conversation);
        $assignee = $this->employeeFor($conversation);
        DB::transaction(function () use ($conversation, $lead, $assignee): void {
            $conversation->update([
                'assigned_to' => $conversation->assigned_to ?: $assignee, 'sentiment' => 'hot',
            ]);
            $lead->update([
                'ai_temperature' => 'hot', 'priority' => 'HIGH',
                'ai_score' => max(90, (float) $lead->ai_score),
                'final_score' => max(90, (float) $lead->final_score),
                'assigned_to' => $assignee ?: $lead->assigned_to, 'last_activity_at' => now(),
            ]);
            // Assignment/escalation does not pause AI. Only an explicit chat takeover does.
        });
        // Use the same scoped business knowledge and recent conversation, with a
        // dedicated acknowledgment instruction. Send directly to avoid sample recursion.
        $acknowledgement = $this->ai->generate($conversation, null, true);
        $text = $acknowledgement->contents()->where('content_type', 'text')->value('content');
        if (! filled($text)) {
            throw new RuntimeException('Sample acknowledgment returned no text.');
        }
        return $this->sendText($conversation, $text, $acknowledgement);
    }

    private function employeeFor(WhatsappConversation $conversation): ?int
    {
        return DB::table('business_user')->join('users', 'users.id', '=', 'business_user.user_id')
            ->join('roles', 'roles.id', '=', 'business_user.role_id')
            ->where('business_user.business_id', $conversation->business_id)
            ->where('business_user.employment_status', 'active')->where('users.status', 'active')
            ->whereNotIn('roles.code', ['business_owner', 'owner'])
            ->when($conversation->branch_id, fn ($query) => $query->whereExists(
                fn ($branch) => $branch->selectRaw('1')->from('branch_user')
                    ->whereColumn('branch_user.user_id', 'users.id')->where('branch_user.branch_id', $conversation->branch_id)
            ))
            ->orderByRaw('(select count(*) from whatsapp_conversations wc where wc.assigned_to = users.id and wc.status = ?) asc', ['open'])
            ->value('users.id');
    }

    private function handoffReply(string $message): string
    {
        $lower = Str::lower($message);
        $hinglish = preg_match('/\p{Devanagari}/u', $message) === 1
            || Str::contains($lower, ['bhej', 'dikha', 'bana', 'chahiye', 'kya', 'sample do', 'image do']);

        return $hinglish
            ? 'Bilkul, aapki sample/reference requirement note kar li hai. Aapki enquiry priority par hai aur hamari team details review karke relevant sample aur next steps isi chat par share karegi. Preferred style ya use-case bata denge to hum aur accurate response de payenge.'
            : 'Absolutely - we have noted your sample/reference requirement and marked your enquiry as a priority. Our team will review the details and share the most relevant sample and next steps in this chat. If you share your preferred style or use case, we can respond more precisely.';
    }

    private function requestsConceptSample(WhatsappConversation $conversation, string $reply): bool
    {
        $inbound = Str::lower((string) $conversation->messages()->where('direction', 'inbound')->latest('id')->value('text_body'));
        $visualTerms = ['image', 'photo', 'picture', 'sample', 'mockup', 'concept', 'reference', 'poster', 'creative', 'design'];
        $requestTerms = ['send', 'show', 'create', 'generate', 'make', 'share', 'want', 'need', 'bhej', 'dikha', 'bana', 'chahiye'];
        $reply = Str::lower($reply);

        return (Str::contains($inbound, $visualTerms) && Str::contains($inbound, $requestTerms))
            || (Str::contains($reply, $visualTerms) && Str::contains($reply, ['here is', 'sharing', 'sample']));
    }
}
