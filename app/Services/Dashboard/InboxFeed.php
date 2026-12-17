<?php

namespace App\Services\Dashboard;

use App\Services\Auth\RbacService;
use App\Support\IndiaTime;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * The short list of live chats beside the dashboard: WhatsApp chats (the same as the WhatsApp inbox page) and, for people
 * who may answer them, Instagram Direct chats. Each row says its channel and, separately, where the customer came from.
 */
class InboxFeed
{
    private const LIMIT = 30;

    public function for(int $businessId, ?int $branchId, int $userId, string $channel = 'all'): array
    {
        $expression = ConversationChannel::origin();
        $whatsapp = (int) $this->conversations($businessId, $branchId)->count();
        $fromMeta = (int) $this->conversations($businessId, $branchId)->whereRaw("$expression = 'meta'")->count();
        $instagram = $this->instagramAllowed($businessId, $userId) ? $this->instagram($businessId) : null;
        $instagramTotal = $instagram ? (int) (clone $instagram)->count() : 0;
        $instagramFromMeta = $instagram ? (int) (clone $instagram)->whereRaw("$expression = 'meta'")->count() : 0;
        // WhatsApp and Instagram are channels; "Meta ads" picks chats, on either channel, with customers won by a Meta ad.
        $filters = [
            ['key' => 'all', 'label' => 'All', 'total' => $whatsapp + $instagramTotal],
            ['key' => 'whatsapp', 'label' => 'WhatsApp', 'total' => $whatsapp],
            ['key' => 'instagram', 'label' => 'Instagram', 'total' => $instagramTotal],
            ['key' => 'meta', 'label' => 'Meta ads', 'total' => $fromMeta + $instagramFromMeta],
        ];

        $latest = DB::table('whatsapp_messages')->where('business_id', $businessId)->selectRaw('conversation_id, MAX(id) as last_message_id')->groupBy('conversation_id');
        $rows = $this->conversations($businessId, $branchId)
            ->join('whatsapp_contacts as contacts', 'contacts.id', '=', 'conversations.whatsapp_contact_id')
            ->leftJoinSub($latest, 'latest', fn ($join) => $join->on('latest.conversation_id', '=', 'conversations.id'))
            ->leftJoin('whatsapp_messages as last_message', 'last_message.id', '=', 'latest.last_message_id')
            ->leftJoin('lead_statuses as statuses', 'statuses.id', '=', 'channel_leads.status_id')
            ->leftJoin('lead_pipeline_stages as stages', 'stages.id', '=', 'channel_leads.stage_id')
            ->when($channel === 'instagram', fn ($query) => $query->whereRaw('1 = 0'))
            ->when($channel === 'meta', fn ($query) => $query->whereRaw("$expression = 'meta'"))
            ->orderByDesc('conversations.last_message_at')->orderByDesc('conversations.id')->limit(self::LIMIT)
            ->select(['conversations.id', 'conversations.public_id', 'conversations.handling_mode', 'conversations.last_message_at', 'contacts.profile_name', 'contacts.mobile', 'contacts.wa_id',
                'contacts.profile_picture_url', 'channel_leads.requirement', 'channel_leads.converted_at', 'channel_leads.ai_temperature', 'statuses.code as status_code', 'stages.code as stage_code',
                'last_message.direction as last_direction', 'last_message.text_body as last_text', 'last_message.message_type as last_type'])
            ->selectRaw("$expression as origin")
            ->selectSub(fn ($query) => $query->from('lead_followups')->selectRaw('COUNT(*)')->whereColumn('lead_followups.lead_id', 'conversations.lead_id')
                ->whereColumn('lead_followups.business_id', 'conversations.business_id')->whereIn('lead_followups.status', ['pending', 'open', 'scheduled']), 'open_followups')
            ->selectSub(fn ($query) => $query->from('whatsapp_messages as unread')->selectRaw('COUNT(*)')->whereColumn('unread.conversation_id', 'conversations.id')->where('unread.direction', 'inbound')
                ->whereRaw("unread.created_at > COALESCE((SELECT MAX(read_at) FROM whatsapp_conversation_reads WHERE conversation_id = conversations.id AND user_id = ?), '1970-01-01 00:00:00')", [$userId]), 'unread_count')
            ->get();

        $items = $rows->map(fn ($row) => $this->row($row));
        if ($instagram && in_array($channel, ['all', 'instagram', 'meta'], true)) {
            $items = $items->concat($this->instagramRows($instagram, $channel, $expression, $businessId))
                ->sortByDesc(fn ($item) => $item['last_message_at'] ?? '')->take(self::LIMIT)->values();
        }

        return ['filters' => $filters, 'conversations' => $items->all()];
    }

    /** Instagram chats need the social inbox permission (business admins always have it). */
    private function instagramAllowed(int $businessId, int $userId): bool
    {
        if (! DB::getSchemaBuilder()->hasTable('social_conversations')) {
            return false;
        }
        $rbac = app(RbacService::class);
        if ($rbac->isBusinessAdmin($userId, $businessId)) {
            return true;
        }
        $roleId = DB::table('business_user')->where('business_id', $businessId)->where('user_id', $userId)->where('employment_status', 'active')->value('role_id');

        return $roleId && $rbac->allows($rbac->effectivePermissions($userId, $businessId, (int) $roleId), 'social.inbox');
    }

    private function instagram(int $businessId): Builder
    {
        return ConversationChannel::join(DB::table('social_conversations as conversations')->where('conversations.business_id', $businessId)
            ->where('conversations.provider', 'instagram')->where('conversations.status', 'open'));
    }

    private function instagramRows(Builder $query, string $channel, string $expression, int $businessId): Collection
    {
        $publicId = DB::table('businesses')->where('id', $businessId)->value('public_id');
        $latest = DB::table('social_messages')->selectRaw('conversation_id, MAX(id) as last_message_id')->groupBy('conversation_id');

        return $query->when($channel === 'meta', fn ($q) => $q->whereRaw("$expression = 'meta'"))
            ->leftJoinSub($latest, 'latest', fn ($join) => $join->on('latest.conversation_id', '=', 'conversations.id'))
            ->leftJoin('social_messages as last_message', 'last_message.id', '=', 'latest.last_message_id')
            ->leftJoin('lead_statuses as statuses', 'statuses.id', '=', 'channel_leads.status_id')
            ->orderByDesc('conversations.last_message_at')->limit(self::LIMIT)
            ->select(['conversations.id', 'conversations.public_id', 'conversations.handling_mode', 'conversations.last_message_at', 'conversations.unread_count',
                'conversations.participant_name', 'conversations.participant_username', 'conversations.participant_picture_url', 'channel_leads.requirement', 'channel_leads.converted_at',
                'channel_leads.ai_temperature', 'statuses.code as status_code', 'last_message.direction as last_direction', 'last_message.text as last_text', 'last_message.message_type as last_type'])
            ->selectRaw("$expression as origin")->get()
            ->map(function ($row) use ($publicId) {
                $handle = $row->participant_username ? '@'.$row->participant_username : 'Instagram user';
                $name = trim((string) $row->participant_name) ?: $handle;
                $words = preg_split('/\s+/u', trim(preg_replace('/[^\pL\pM\s]/u', '', $name))) ?: [];
                $initials = Str::upper(Str::substr($words[0] ?? '', 0, 1).(count($words) > 1 ? Str::substr(end($words), 0, 1) : ''));
                $topic = trim((string) $row->requirement) ?: trim((string) $row->last_text) ?: ($row->last_type && $row->last_type !== 'text' ? Str::headline($row->last_type) : 'No messages yet');
                $row->stage_code = null;
                $row->open_followups = 0;

                return [
                    'id' => $row->public_id, 'name' => $name, 'phone' => $handle, 'initials' => $initials ?: '#', 'tone' => $row->id % 5,
                    'avatar_url' => $row->participant_picture_url, 'channel' => 'instagram', 'origin' => $row->origin,
                    'source' => 'Instagram'.($row->origin === 'meta' ? ' · Meta ad lead' : ''), 'topic' => Str::limit(preg_replace('/\s+/u', ' ', $topic), 80),
                    'status' => $this->status($row), 'unread' => (int) $row->unread_count, 'mode' => $row->handling_mode,
                    'last_message_at' => $row->last_message_at ? Carbon::parse($row->last_message_at)->toIso8601String() : null,
                    'last_message_title' => IndiaTime::show($row->last_message_at, ''),
                    'messages_url' => route('admin.social.messages', $row->public_id), 'send_url' => route('admin.social.messages.send', $row->public_id),
                    'read_url' => route('admin.social.read', $row->public_id), 'inbox_url' => '/admin/instagram?tab=messages&conversation='.$row->public_id,
                    'channel_name' => 'private-social.business.'.$publicId,
                ];
            });
    }

    private function conversations(int $businessId, ?int $branchId): Builder
    {
        return ConversationChannel::join(DB::table('whatsapp_conversations as conversations')->where('conversations.business_id', $businessId)
            ->when($branchId, fn ($query) => $query->where(fn ($scope) => $scope->where('conversations.branch_id', $branchId)->orWhereNull('conversations.branch_id')))
            ->whereNotIn('conversations.status', ['resolved', 'closed', 'archived']));
    }

    private function row(object $row): array
    {
        $name = trim((string) $row->profile_name) ?: ($row->mobile ?: $row->wa_id);
        $words = preg_split('/\s+/u', trim(preg_replace('/[^\pL\pM\s]/u', '', $name))) ?: [];
        $initials = Str::upper(Str::substr($words[0] ?? '', 0, 1).(count($words) > 1 ? Str::substr(end($words), 0, 1) : ''));
        $topic = trim((string) $row->requirement) ?: trim((string) $row->last_text) ?: ($row->last_type && $row->last_type !== 'text' ? Str::headline($row->last_type) : 'No messages yet');

        return [
            'id' => $row->public_id,
            'name' => $name,
            'phone' => $row->mobile ?: $row->wa_id,
            'initials' => $initials ?: '#',
            // A fixed colour per chat, so a person keeps the same colour after every refresh.
            'tone' => $row->id % 5,
            'avatar_url' => $row->profile_picture_url,
            'channel' => 'whatsapp',
            'origin' => $row->origin,
            'source' => 'WhatsApp'.(['instagram' => ' · Instagram lead', 'meta' => ' · Meta ad lead'][$row->origin] ?? ''),
            'topic' => Str::limit(preg_replace('/\s+/u', ' ', $topic), 80),
            'status' => $this->status($row),
            'unread' => (int) $row->unread_count,
            'mode' => $row->handling_mode,
            'last_message_at' => $row->last_message_at ? Carbon::parse($row->last_message_at)->toIso8601String() : null,
            'last_message_title' => IndiaTime::show($row->last_message_at, ''),
            'messages_url' => route('admin.whatsapp.messages', $row->public_id),
            'send_url' => route('admin.whatsapp.messages.send', $row->public_id),
            'read_url' => route('admin.whatsapp.read', $row->public_id),
            'inbox_url' => route('admin.whatsapp.whatsapp-inbox', ['conversation' => $row->public_id]),
            'channel_name' => 'private-whatsapp.conversation.'.$row->public_id,
        ];
    }

    /** Waiting customers come first, then promising ones. Everything else has been answered. */
    private function status(object $row): string
    {
        return match (true) {
            $row->last_direction !== 'outbound' || $row->open_followups > 0 => 'follow_up',
            $row->converted_at || $row->ai_temperature === 'hot' || in_array($row->status_code, ['hot', 'qualified', 'appointment_booked', 'proposal_shared', 'won'], true)
                || in_array($row->stage_code, ['qualified', 'appointment_booked', 'proposal_sent', 'negotiation', 'converted'], true) => 'qualified',
            default => 'replied',
        };
    }
}
