<?php

namespace App\Http\Controllers\Web\BusinessAdmin;

use App\Http\Controllers\Controller;
use App\Models\SocialConversation;
use App\Models\SocialMessage;
use App\Services\Social\SocialEntitlements;
use App\Services\Social\SocialInboxService;
use Illuminate\Http\Request;

/** Instagram Direct chats inside the dashboard inbox: the same JSON shape as the WhatsApp chat endpoints. */
class SocialInboxWebController extends Controller
{
    public function messages(Request $request, string $conversation)
    {
        $chat = $this->conversation($conversation);
        $after = max(0, $request->integer('after_id'));
        $query = SocialMessage::where('conversation_id', $chat->id)->when($after, fn ($q) => $q->where('id', '>', $after));
        $rows = $request->boolean('latest') ? $query->latest('id')->limit(60)->get()->reverse()->values() : $query->orderBy('id')->limit(100)->get();
        if (! $request->boolean('preview')) {
            $chat->forceFill(['unread_count' => 0])->save();
        }

        return response()->json(['messages' => $rows->map(fn ($m) => $this->payload($m))->values(), 'unread_count' => $this->unread($chat->business_id)])
            ->header('Cache-Control', 'private, no-store');
    }

    public function send(Request $request, string $conversation, SocialInboxService $inbox)
    {
        $chat = $this->conversation($conversation);
        abort_if($request->files->has('file'), 422, 'Instagram replies from the dashboard are text only.');
        $text = trim($request->validate(['text' => ['required', 'string', 'max:1000']])['text']);

        return response()->json(['message' => $this->payload($inbox->sendMessage($chat, $text, $request->user()))], 201);
    }

    public function read(string $conversation)
    {
        $chat = $this->conversation($conversation);
        $chat->forceFill(['unread_count' => 0])->save();

        return response()->json(['unread_count' => $this->unread($chat->business_id)]);
    }

    private function conversation(string $publicId): SocialConversation
    {
        $businessId = (int) session('active_business_id');
        abort_unless($businessId, 422, 'Select a business first.');
        abort_unless(app(SocialEntitlements::class)->for($businessId, 'instagram')['messaging'], 403, 'The Instagram inbox is not part of your plan.');

        return SocialConversation::with('connection')->where('business_id', $businessId)->where('provider', 'instagram')->where('public_id', $publicId)->firstOrFail();
    }

    private function unread(int $businessId): int
    {
        return (int) SocialConversation::where('business_id', $businessId)->sum('unread_count');
    }

    private function payload(SocialMessage $m): array
    {
        $attachment = collect((array) $m->attachments)->first();
        $url = is_array($attachment) ? ($attachment['url'] ?? null) : null;

        return ['id' => $m->id, 'public_id' => $m->public_id, 'direction' => $m->direction, 'sender_type' => $m->sender_type, 'message_type' => $m->message_type,
            'text_body' => $m->text, 'status' => $m->status, 'reply_to_message_id' => null,
            'media_url' => is_string($url) && str_starts_with($url, 'https://') ? $url : null, 'download_url' => null,
            'created_at' => ($m->sent_at ?? $m->created_at)?->toIso8601String()];
    }
}
