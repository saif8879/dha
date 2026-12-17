<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Lead;
use App\Models\SocialAutomationRule;
use App\Models\SocialComment;
use App\Models\SocialConnection;
use App\Models\SocialConversation;
use App\Models\SocialConversationNote;
use App\Services\Social\SocialAiService;
use App\Services\Social\SocialAudit;
use App\Services\Social\SocialEntitlements;
use App\Services\Social\SocialInboxService;
use App\Services\Social\SocialLeadService;
use App\Services\Social\SocialNotifier;
use App\Services\Social\SocialPresenter;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Instagram messages, comments (Instagram and Threads) and keyword automation rules. */
class SocialInboxController extends Controller
{
    public function __construct(private readonly SocialInboxService $inbox) {}

    /** Team members a chat or comment can be given to (their role includes the social inbox). */
    public function team(Request $r)
    {
        $bid = SocialController::authorizeSocial($r, 'social.inbox');

        return ApiResponse::success(SocialInboxService::assignableMembers($bid)->map(fn ($m) => ['id' => $m['id'], 'name' => $m['name'], 'role' => $m['role'],
            'is_me' => $m['user_id'] === (int) $r->user()->id])->values());
    }

    // ---- conversations -----------------------------------------------------------------------------------

    public function conversations(Request $r)
    {
        $bid = SocialController::authorizeSocial($r, 'social.inbox');
        $data = $r->validate(['status' => 'nullable|in:open,closed,all', 'mode' => 'nullable|in:ai,human', 'mine' => 'nullable|boolean', 'unread' => 'nullable|boolean',
            'assigned' => 'nullable|string|max:40', 'q' => 'nullable|string|max:100', 'account' => 'nullable|string|max:40', 'tag' => 'nullable|string|max:40', 'page' => 'nullable|integer|min:1']);
        $page = SocialConversation::with('connection')->where('business_id', $bid)
            ->when(($data['status'] ?? 'open') !== 'all', fn ($q) => $q->where('status', $data['status'] ?? 'open'))
            ->when($data['mode'] ?? null, fn ($q, $m) => $q->where('handling_mode', $m))
            ->when(! empty($data['mine']), fn ($q) => $q->where('assigned_to', $r->user()->id))
            ->when($data['assigned'] ?? null, fn ($q, $a) => $this->assignedFilter($q, $bid, $a, $r->user()->id))
            ->when(! empty($data['unread']), fn ($q) => $q->where('unread_count', '>', 0))
            ->when($data['account'] ?? null, fn ($q, $a) => $q->whereHas('connection', fn ($c) => $c->where('public_id', $a)))
            ->when($data['tag'] ?? null, fn ($q, $t) => $q->where('tags', 'like', '%"'.addcslashes($t, '%_\\"').'"%'))
            ->when($data['q'] ?? null, function ($q, $t) {
                $like = '%'.addcslashes($t, '%_\\').'%';
                $q->where(fn ($w) => $w->where('participant_username', 'like', $like)->orWhere('participant_name', 'like', $like)
                    ->orWhereHas('messages', fn ($m) => $m->where('text', 'like', $like)));
            })
            ->orderByDesc('last_message_at')->orderByDesc('id')->paginate(30);

        return ApiResponse::success(['items' => collect($page->items())->map(fn ($c) => SocialPresenter::conversation($c))->values(),
            'page' => $page->currentPage(), 'pages' => $page->lastPage(), 'total' => $page->total(),
            'unread_total' => (int) SocialConversation::where('business_id', $bid)->sum('unread_count')]);
    }

    public function conversation(Request $r)
    {
        $bid = SocialController::authorizeSocial($r, 'social.inbox');
        $c = $this->findConversation($bid, $r);
        $notes = SocialConversationNote::where('conversation_id', $c->id)->latest('id')->limit(50)->get()
            ->map(fn ($n) => ['body' => $n->body, 'author' => DB::table('users')->where('id', $n->user_id)->value('name'), 'at' => $n->created_at?->toIso8601String()]);

        return ApiResponse::success(SocialPresenter::conversation($c) + ['notes' => $notes]);
    }

    public function messages(Request $r)
    {
        $bid = SocialController::authorizeSocial($r, 'social.inbox');
        $c = $this->findConversation($bid, $r);
        $before = $r->validate(['before' => 'nullable|string|max:40'])['before'] ?? null;
        $beforeId = $before ? $c->messages()->where('public_id', $before)->value('id') : null;
        $messages = $c->messages()->when($beforeId, fn ($q) => $q->where('id', '<', $beforeId))->latest('id')->limit(50)->get()->sortBy('id');

        return ApiResponse::success($messages->map(fn ($m) => SocialPresenter::message($m))->values());
    }

    public function send(Request $r)
    {
        $bid = SocialController::authorizeSocial($r, 'social.inbox');
        $c = $this->findConversation($bid, $r);
        $text = $r->validate(['text' => 'required|string|max:1000'])['text'];
        $message = $this->inbox->sendMessage($c, $text, $r->user());
        SocialAudit::record($bid, $r->user()->id, 'instagram', 'message.sent', 'social_conversation', $c->id);

        return ApiResponse::success(SocialPresenter::message($message), status: 201);
    }

    public function read(Request $r)
    {
        $bid = SocialController::authorizeSocial($r, 'social.inbox');
        $c = $this->findConversation($bid, $r);
        $c->forceFill(['unread_count' => 0])->save();

        return ApiResponse::success(SocialPresenter::conversation($c));
    }

    public function takeover(Request $r)
    {
        $bid = SocialController::authorizeSocial($r, 'social.inbox');
        $c = $this->findConversation($bid, $r);
        $this->inbox->takeover($c, $r->user()->id);

        return ApiResponse::success(SocialPresenter::conversation($c->fresh()));
    }

    public function release(Request $r)
    {
        $bid = SocialController::authorizeSocial($r, 'social.inbox');
        $c = $this->findConversation($bid, $r);
        $this->inbox->release($c, $r->user()->id);

        return ApiResponse::success(SocialPresenter::conversation($c->fresh()));
    }

    /** Assignment, status, tags and the AI switch for one conversation. */
    public function updateConversation(Request $r)
    {
        $bid = SocialController::authorizeSocial($r, 'social.inbox');
        $c = $this->findConversation($bid, $r);
        $data = $r->validate(['assigned_to' => 'nullable|string|max:40', 'status' => 'nullable|in:open,closed', 'tags' => 'nullable|array|max:20', 'tags.*' => 'string|max:40',
            'ai_enabled' => 'nullable|boolean']);
        $before = $c->assigned_to;
        if (array_key_exists('assigned_to', $data)) {
            $c->assigned_to = $data['assigned_to'] ? $this->memberId($bid, $data['assigned_to']) : null;
        }
        if (isset($data['status'])) {
            $c->status = $data['status'];
        }
        if (array_key_exists('tags', $data)) {
            $c->tags = collect($data['tags'] ?? [])->map(fn ($t) => Str::limit(trim(strip_tags($t)), 38, ''))->filter()->unique()->values()->all();
        }
        if (array_key_exists('ai_enabled', $data)) {
            $c->ai_enabled = (bool) $data['ai_enabled'];
        }
        $c->save();
        SocialAudit::record($bid, $r->user()->id, 'instagram', 'conversation.updated', 'social_conversation', $c->id, array_keys($data));
        if ($c->assigned_to && $c->assigned_to !== $before && $c->assigned_to !== (int) $r->user()->id) {
            SocialNotifier::business($bid, 'instagram', 'social_assigned', 'Instagram chat assigned to you',
                $r->user()->name.' gave you the chat with '.($c->participant_name ?: '@'.($c->participant_username ?: 'an Instagram user')).'.', onlyUser: $c->assigned_to,
                extra: ['route' => '/instagram?tab=messages', 'web_url' => '/admin/instagram?tab=messages&conversation='.$c->public_id, 'action_label' => 'Open chat']);
        }

        return ApiResponse::success(SocialPresenter::conversation($c->fresh()));
    }

    public function note(Request $r)
    {
        $bid = SocialController::authorizeSocial($r, 'social.inbox');
        $c = $this->findConversation($bid, $r);
        $body = $r->validate(['body' => 'required|string|max:2000'])['body'];
        $note = SocialConversationNote::create(['conversation_id' => $c->id, 'user_id' => $r->user()->id, 'body' => $body]);
        if ($c->lead_id && ($lead = Lead::find($c->lead_id))) {
            app(SocialLeadService::class)->activity($lead, $r->user()->id, 'note', 'Instagram conversation note', $body);
        }

        return ApiResponse::success(['id' => $note->id, 'body' => $note->body, 'author' => $r->user()->name, 'at' => $note->created_at?->toIso8601String()], status: 201);
    }

    public function summarize(Request $r, SocialAiService $ai)
    {
        $bid = SocialController::authorizeSocial($r, 'social.inbox');
        $c = $this->findConversation($bid, $r);
        $summary = $ai->summarize($c, $r->user()->id);
        if ($c->lead_id && ($lead = Lead::find($c->lead_id))) {
            app(SocialLeadService::class)->activity($lead, $r->user()->id, 'ai_summary', 'AI summary of the Instagram conversation', $summary);
        }

        return ApiResponse::success(['summary' => $summary]);
    }

    public function suggest(Request $r, SocialAiService $ai)
    {
        $bid = SocialController::authorizeSocial($r, 'social.inbox');
        $c = $this->findConversation($bid, $r);
        $result = $ai->reply($c);

        return ApiResponse::success(['text' => $result['text'], 'confidence' => $result['confidence']]);
    }

    /** Follow-up reminder on the conversation's CRM lead. */
    public function followUp(Request $r)
    {
        $bid = SocialController::authorizeSocial($r, 'social.inbox');
        $c = $this->findConversation($bid, $r);
        $data = $r->validate(['at' => 'required|date|after:now', 'notes' => 'nullable|string|max:1000', 'assigned_to' => 'nullable|string|max:40']);
        $lead = $c->lead_id ? Lead::find($c->lead_id) : null;
        abort_unless($lead, 422, 'This conversation has no CRM lead yet.');
        $assignee = isset($data['assigned_to']) ? $this->memberId($bid, $data['assigned_to']) : ($c->assigned_to ?: $r->user()->id);
        app(SocialLeadService::class)->followUp($lead, $assignee, $r->user()->id, Carbon::parse($data['at']), $data['notes'] ?? null);

        return ApiResponse::success(['lead_id' => $lead->public_id, 'next_followup_at' => $lead->fresh()->next_followup_at?->toIso8601String()]);
    }

    // ---- comments ----------------------------------------------------------------------------------------

    public function comments(Request $r)
    {
        $bid = SocialController::authorizeSocial($r, 'social.inbox');
        $data = $r->validate(['provider' => 'nullable|in:instagram,threads', 'status' => 'nullable|in:new,replied,hidden,own,deleted,all', 'kind' => 'nullable|in:comment,reply,mention',
            'media' => 'nullable|string|max:40', 'account' => 'nullable|string|max:40', 'q' => 'nullable|string|max:100', 'mine' => 'nullable|boolean', 'assigned' => 'nullable|string|max:40']);
        $page = SocialComment::with('connection')->where('business_id', $bid)
            ->when($data['provider'] ?? null, fn ($q, $p) => $q->where('provider', $p))
            ->when(($data['status'] ?? 'all') !== 'all', fn ($q) => $q->where('status', $data['status']), fn ($q) => $q->where('status', '!=', 'deleted'))
            ->when($data['kind'] ?? null, fn ($q, $k) => $q->where('kind', $k))
            ->when($data['media'] ?? null, fn ($q, $m) => $q->where('provider_media_id', $m))
            ->when($data['account'] ?? null, fn ($q, $a) => $q->whereHas('connection', fn ($c) => $c->where('public_id', $a)))
            ->when(! empty($data['mine']), fn ($q) => $q->where('assigned_to', $r->user()->id))
            ->when($data['assigned'] ?? null, fn ($q, $a) => $this->assignedFilter($q, $bid, $a, $r->user()->id))
            ->when($data['q'] ?? null, fn ($q, $t) => $q->where(fn ($w) => $w->where('text', 'like', '%'.addcslashes($t, '%_\\').'%')->orWhere('author_username', 'like', '%'.addcslashes($t, '%_\\').'%')))
            ->orderByDesc('id')->paginate(30);

        return ApiResponse::success(['items' => collect($page->items())->map(fn ($c) => SocialPresenter::comment($c))->values(),
            'page' => $page->currentPage(), 'pages' => $page->lastPage(), 'total' => $page->total()]);
    }

    public function replyComment(Request $r)
    {
        $bid = SocialController::authorizeSocial($r, 'social.inbox');
        $comment = $this->findComment($bid, $r);
        $text = $r->validate(['text' => 'required|string|max:2200'])['text'];

        return ApiResponse::success(SocialPresenter::comment($this->inbox->replyToComment($comment, $text, $r->user()->id)));
    }

    public function privateReply(Request $r)
    {
        $bid = SocialController::authorizeSocial($r, 'social.inbox');
        $comment = $this->findComment($bid, $r);
        $text = $r->validate(['text' => 'required|string|max:1000'])['text'];

        return ApiResponse::success(SocialPresenter::comment($this->inbox->privateReply($comment, $text, $r->user()->id)));
    }

    public function hideComment(Request $r)
    {
        $bid = SocialController::authorizeSocial($r, 'social.inbox');
        $comment = $this->findComment($bid, $r);
        $hide = (bool) $r->validate(['hide' => 'required|boolean'])['hide'];

        return ApiResponse::success(SocialPresenter::comment($this->inbox->hideComment($comment, $hide, $r->user()->id)));
    }

    public function deleteComment(Request $r)
    {
        $bid = SocialController::authorizeSocial($r, 'social.inbox');
        $this->inbox->deleteComment($this->findComment($bid, $r), $r->user()->id);

        return ApiResponse::success(['deleted' => true]);
    }

    public function updateComment(Request $r)
    {
        $bid = SocialController::authorizeSocial($r, 'social.inbox');
        $comment = $this->findComment($bid, $r);
        $data = $r->validate(['assigned_to' => 'present|nullable|string|max:40']);
        $before = $comment->assigned_to;
        $comment->forceFill(['assigned_to' => $data['assigned_to'] ? $this->memberId($bid, $data['assigned_to']) : null])->save();
        SocialAudit::record($bid, $r->user()->id, $comment->provider, 'comment.assigned', 'social_comment', $comment->id, ['assigned' => (bool) $comment->assigned_to]);
        if ($comment->assigned_to && $comment->assigned_to !== $before && $comment->assigned_to !== (int) $r->user()->id) {
            $label = SocialEntitlements::label($comment->provider);
            SocialNotifier::business($bid, $comment->provider, 'social_assigned', $label.($comment->provider === 'threads' ? ' reply' : ' comment').' assigned to you',
                $r->user()->name.' gave you a '.($comment->provider === 'threads' ? 'reply' : 'comment').' from @'.($comment->author_username ?: 'unknown').': '.Str::limit((string) $comment->text, 120), onlyUser: $comment->assigned_to,
                extra: ['route' => '/'.$comment->provider.'?tab=comments', 'web_url' => '/admin/'.$comment->provider.'?tab=comments', 'action_label' => 'Open']);
        }

        return ApiResponse::success(SocialPresenter::comment($comment->fresh()));
    }

    public function commentLead(Request $r)
    {
        $bid = SocialController::authorizeSocial($r, 'social.inbox');
        $comment = $this->findComment($bid, $r);
        $leadId = $this->inbox->commentLead($comment, $r->user()->id);
        abort_unless($leadId, 422, 'A lead cannot be made from this comment (no author, or it is your own).');

        return ApiResponse::success(SocialPresenter::comment($comment->fresh()));
    }

    public function suggestComment(Request $r, SocialAiService $ai)
    {
        $bid = SocialController::authorizeSocial($r, 'social.inbox');

        return ApiResponse::success(['text' => $ai->commentReply($this->findComment($bid, $r), $r->user()->id)]);
    }

    // ---- automation rules --------------------------------------------------------------------------------

    public function rules(Request $r)
    {
        $bid = SocialController::authorizeSocial($r, 'social.view');

        return ApiResponse::success(SocialAutomationRule::where('business_id', $bid)->when($r->query('provider'), fn ($q, $p) => $q->where('provider', $p))
            ->orderBy('id')->get()->map(fn ($rule) => SocialPresenter::rule($rule))->values());
    }

    public function saveRule(Request $r)
    {
        $bid = SocialController::authorizeSocial($r, 'social.manage');
        $rule = $r->route('rule') ? SocialAutomationRule::where('business_id', $bid)->where('public_id', (string) $r->route('rule'))->firstOrFail() : null;
        $data = $r->validate([
            'provider' => ['required', Rule::in(SocialConnection::PROVIDERS)], 'trigger' => ['required', Rule::in(SocialAutomationRule::TRIGGERS)],
            'keywords' => 'required|array|min:1|max:20', 'keywords.*' => 'required|string|max:60', 'match_type' => 'nullable|in:contains,exact',
            'action' => ['required', Rule::in(SocialAutomationRule::ACTIONS)], 'response_text' => 'nullable|string|max:1000|required_if:action,reply',
            'comment_reply_text' => 'nullable|string|max:1000', 'create_lead' => 'nullable|boolean', 'is_active' => 'nullable|boolean', 'account_id' => 'nullable|string|max:40',
        ]);
        if ($data['trigger'] === 'dm_keyword' && $data['provider'] !== 'instagram') {
            throw ValidationException::withMessages(['trigger' => 'Direct message rules are available for Instagram only.']);
        }
        if ($data['action'] === 'private_reply' && ($data['provider'] !== 'instagram' || $data['trigger'] !== 'comment_keyword' || blank($data['response_text'] ?? null))) {
            throw ValidationException::withMessages(['action' => 'A private reply needs an Instagram comment rule and the message to send.']);
        }
        $connectionId = isset($data['account_id']) ? SocialConnection::where('business_id', $bid)->where('public_id', $data['account_id'])->value('id') : null;
        $values = ['business_id' => $bid, 'connection_id' => $connectionId, 'provider' => $data['provider'], 'trigger' => $data['trigger'],
            'keywords' => collect($data['keywords'])->map(fn ($k) => trim($k))->filter()->unique()->values()->all(), 'match_type' => $data['match_type'] ?? 'contains',
            'action' => $data['action'], 'response_text' => $data['response_text'] ?? null, 'comment_reply_text' => $data['comment_reply_text'] ?? null,
            'create_lead' => (bool) ($data['create_lead'] ?? true), 'is_active' => (bool) ($data['is_active'] ?? true)];
        $rule = $rule ? tap($rule)->update($values) : SocialAutomationRule::create($values + ['public_id' => (string) Str::ulid(), 'created_by' => $r->user()->id]);
        SocialAudit::record($bid, $r->user()->id, $data['provider'], 'rule.saved', 'social_automation_rule', $rule->id);

        return ApiResponse::success(SocialPresenter::rule($rule->fresh()));
    }

    public function deleteRule(Request $r)
    {
        $bid = SocialController::authorizeSocial($r, 'social.manage');
        $rule = SocialAutomationRule::where('business_id', $bid)->where('public_id', (string) $r->route('rule'))->firstOrFail();
        $rule->delete();
        SocialAudit::record($bid, $r->user()->id, $rule->provider, 'rule.deleted', 'social_automation_rule', $rule->id);

        return ApiResponse::success(['deleted' => true]);
    }

    // ---- helpers -----------------------------------------------------------------------------------------

    private function findConversation(int $bid, Request $r): SocialConversation
    {
        abort_unless(app(SocialEntitlements::class)->for($bid, 'instagram')['messaging'], 403, 'The Instagram inbox is not part of your plan.');

        return SocialConversation::with('connection')->where('business_id', $bid)->where('public_id', (string) $r->route('conversation'))->firstOrFail();
    }

    private function findComment(int $bid, Request $r): SocialComment
    {
        return SocialComment::with('connection')->where('business_id', $bid)->where('public_id', (string) $r->route('comment'))->firstOrFail();
    }

    /** Only active members of this business can be assigned. */
    private function memberId(int $bid, string $publicId): int
    {
        $member = SocialInboxService::assignableMembers($bid)->firstWhere('id', $publicId);
        if (! $member) {
            throw ValidationException::withMessages(['assigned_to' => 'Choose a team member whose role can use the social inbox.']);
        }

        return $member['user_id'];
    }

    /** "me", "none" or a team member's id. */
    private function assignedFilter($query, int $bid, string $assigned, int $me): void
    {
        match ($assigned) {
            'me' => $query->where('assigned_to', $me),
            'none' => $query->whereNull('assigned_to'),
            default => $query->where('assigned_to', (int) DB::table('users')->where('public_id', $assigned)->value('id')),
        };
    }
}
