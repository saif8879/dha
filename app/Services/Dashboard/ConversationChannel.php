<?php

namespace App\Services\Dashboard;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Where the customer behind a chat came from. Every saved chat runs on WhatsApp; the linked lead says
 * whether that customer was first won through Instagram or a Meta ad.
 */
class ConversationChannel
{
    public const LABELS = ['whatsapp' => 'WhatsApp', 'instagram' => 'Instagram', 'meta' => 'Meta Ads'];

    /** Adds the joins that the channel expression reads. */
    public static function join(Builder $query, string $conversations = 'conversations'): Builder
    {
        return $query->leftJoin('leads as channel_leads', fn ($join) => $join->on('channel_leads.id', '=', $conversations.'.lead_id')
            ->on('channel_leads.business_id', '=', $conversations.'.business_id')->whereNull('channel_leads.deleted_at'))
            ->leftJoin('lead_sources as channel_sources', 'channel_sources.id', '=', 'channel_leads.source_id');
    }

    public static function expression(): string
    {
        $origin = "LOWER(COALESCE(channel_leads.external_source, '') || ' ' || COALESCE(channel_sources.code, ''))";
        if (DB::connection()->getDriverName() === 'mysql') {
            $origin = "LOWER(CONCAT(COALESCE(channel_leads.external_source, ''), ' ', COALESCE(channel_sources.code, '')))";
        }

        return "CASE WHEN $origin LIKE '%instagram%' THEN 'instagram' WHEN $origin LIKE '%meta%' OR $origin LIKE '%facebook%' THEN 'meta' ELSE 'whatsapp' END";
    }
}
