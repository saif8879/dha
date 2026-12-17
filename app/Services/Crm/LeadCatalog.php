<?php

namespace App\Services\Crm;

use App\Support\IndianNumber;
use Illuminate\Support\Facades\DB;

/** The built-in lead stages, lead sources and priorities that every screen, the app and lead capture use. */
class LeadCatalog
{
    /**
     * Built-in lead sources: code => label. Lead capture (webhooks, imports) saves leads with these codes.
     * Each one is a lead_sources row with no business (business_id null), added by a migration.
     */
    public const SOURCES = [
        'facebook' => 'Facebook',
        'meta_lead_ads' => 'Meta Lead Ads',
        'website_form' => 'Website form',
        'google_ads' => 'Google Ads',
        'indiamart' => 'IndiaMART',
        'justdial' => 'Justdial',
        'phone_call' => 'Phone call',
    ];

    /** The kind of each built-in source, saved in lead_sources.source_type. */
    public const SOURCE_TYPES = [
        'facebook' => 'social', 'meta_lead_ads' => 'meta', 'website_form' => 'website', 'google_ads' => 'ads',
        'indiamart' => 'marketplace', 'justdial' => 'marketplace', 'phone_call' => 'manual',
    ];

    /**
     * Built-in lead stages, in board order: code => [name, group, colour].
     * The first stages follow the website (New, Contacted, Qualified, Appointment booked, Proposal shared, Follow-up, Won, Lost).
     * Group "won" and "lost" close the lead. "Converted" and "Completed" are older names for a won lead and stay for old leads.
     */
    public const STATUSES = [
        'new' => ['New', 'open', null],
        'contacted' => ['Customer Contacted', 'open', '#0E8E8C'],
        'qualified' => ['Qualified', 'open', '#2563EB'],
        'appointment_booked' => ['Appointment Booked', 'open', '#7C3AED'],
        'proposal_shared' => ['Proposal Shared', 'open', '#D97706'],
        'follow_up' => ['Follow-up', 'open', null],
        'hot' => ['Hot', 'open', null],
        'warm' => ['Warm', 'open', null],
        'cold' => ['Cold', 'open', null],
        're_engagement' => ['Re-engagement', 'open', null],
        'won' => ['Won', 'won', '#16A34A'],
        'converted' => ['Converted', 'won', null],
        'completed' => ['Completed', 'won', null],
        'not_interested' => ['Not Interested', 'lost', null],
        'rejected' => ['Rejected', 'lost', '#DC2626'],
        'lost' => ['Lost', 'lost', null],
    ];

    /** Saved value => label shown to people. */
    public const PRIORITIES = ['LOW' => 'Low', 'NORMAL' => 'Normal', 'HIGH' => 'High', 'CRITICAL' => 'Critical'];

    /** The id of a built-in source. It is added if it is missing, so lead capture never fails on a fresh database. */
    public static function sourceId(string $code): ?int
    {
        if (! isset(self::SOURCES[$code])) {
            return null;
        }
        $id = DB::table('lead_sources')->whereNull('business_id')->where('code', $code)->value('id');

        return (int) ($id ?: DB::table('lead_sources')->insertGetId([
            'business_id' => null, 'code' => $code, 'name' => self::SOURCES[$code], 'source_type' => self::SOURCE_TYPES[$code],
            'is_system' => true, 'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
        ]));
    }

    public static function priority(?string $priority): string
    {
        $key = strtoupper(trim((string) $priority));

        return self::PRIORITIES[$key] ?? (self::PRIORITIES['NORMAL']);
    }

    /** "₹50,000 – ₹1,00,000", "From ₹50,000" or "Up to ₹1,00,000". Null when no budget is saved. */
    public static function budget(mixed $minMinor, mixed $maxMinor, ?string $currency = 'INR'): ?string
    {
        $currency = strtoupper(trim((string) $currency)) ?: 'INR';
        $money = fn ($minor) => ($currency === 'INR' ? '₹' : $currency.' ').IndianNumber::format(((int) $minor) / 100);
        $hasMin = $minMinor !== null && $minMinor !== '' && (int) $minMinor > 0;
        $hasMax = $maxMinor !== null && $maxMinor !== '' && (int) $maxMinor > 0;

        return match (true) {
            $hasMin && $hasMax && (int) $minMinor === (int) $maxMinor => $money($maxMinor),
            $hasMin && $hasMax => $money($minMinor).' – '.$money($maxMinor),
            $hasMin => 'From '.$money($minMinor),
            $hasMax => 'Up to '.$money($maxMinor),
            default => null,
        };
    }
}
