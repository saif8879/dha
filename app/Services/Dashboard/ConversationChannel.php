<?php

namespace App\Services\Dashboard;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Two different things about a chat:
 * - its channel: where the messages are sent (WhatsApp chats live in whatsapp_conversations, Instagram Direct chats in social_conversations);
 * - its origin: where the customer was first won (the linked lead's source: Instagram, a Meta ad, or WhatsApp itself).
 */
class ConversationChannel
{
    /** Origins (where the customer came from). */
    public const LABELS = ['whatsapp' => 'WhatsApp', 'instagram' => 'Instagram', 'meta' => 'Meta Ads'];

    /** Channels (where the conversation actually happens). */
    public const CHANNELS = ['whatsapp' => 'WhatsApp', 'instagram' => 'Instagram'];

    /** Adds the joins that the origin expression reads. */
    public static function join(Builder $query, string $conversations = 'conversations'): Builder
    {
        return $query->leftJoin('leads as channel_leads', fn ($join) => $join->on('channel_leads.id', '=', $conversations.'.lead_id')
            ->on('channel_leads.business_id', '=', $conversations.'.business_id')->whereNull('channel_leads.deleted_at'))
            ->leftJoin('lead_sources as channel_sources', 'channel_sources.id', '=', 'channel_leads.source_id');
    }

    /** Where the customer behind a chat came from (instagram, meta or whatsapp). Needs join(). */
    public static function origin(): string
    {
        $origin = "LOWER(COALESCE(channel_leads.external_source, '') || ' ' || COALESCE(channel_sources.code, ''))";
        if (DB::connection()->getDriverName() === 'mysql') {
            $origin = "LOWER(CONCAT(COALESCE(channel_leads.external_source, ''), ' ', COALESCE(channel_sources.code, '')))";
        }

        return "CASE WHEN $origin LIKE '%lead_ads%' OR $origin LIKE '%meta%' OR $origin LIKE '%facebook%' THEN 'meta' WHEN $origin LIKE '%instagram%' THEN 'instagram' ELSE 'whatsapp' END";
    }

    /** @deprecated Kept for callers that read the origin; use origin(). */
    public static function expression(): string
    {
        return self::origin();
    }
}
