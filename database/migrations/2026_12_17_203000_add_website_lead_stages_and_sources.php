<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The lead stages now match the website: Qualified, Appointment Booked and Won are added, and the built-in stages
 * are put in board order. The main lead sources (Facebook, Meta Lead Ads, Google Ads, IndiaMART ...) are added.
 * The lists are written out here, so later changes to the app code do not change what this migration did.
 */
return new class extends Migration
{
    private const NEW_STATUSES = [
        'qualified' => ['Qualified', 'open', '#2563EB', false],
        'appointment_booked' => ['Appointment Booked', 'open', '#7C3AED', false],
        'won' => ['Won', 'won', '#16A34A', true],
    ];

    private const ORDER = ['new', 'contacted', 'qualified', 'appointment_booked', 'proposal_shared', 'follow_up', 'hot', 'warm', 'cold',
        're_engagement', 'won', 'converted', 'completed', 'not_interested', 'rejected', 'lost'];

    private const SOURCES = [
        'facebook' => ['Facebook', 'social'],
        'meta_lead_ads' => ['Meta Lead Ads', 'meta'],
        'website_form' => ['Website form', 'website'],
        'google_ads' => ['Google Ads', 'ads'],
        'indiamart' => ['IndiaMART', 'marketplace'],
        'justdial' => ['Justdial', 'marketplace'],
        'phone_call' => ['Phone call', 'manual'],
    ];

    public function up(): void
    {
        foreach (self::NEW_STATUSES as $code => [$name, $category, $color, $final]) {
            if (! DB::table('lead_statuses')->whereNull('business_id')->where('code', $code)->exists()) {
                DB::table('lead_statuses')->insert([
                    'business_id' => null, 'code' => $code, 'name' => $name, 'category' => $category, 'color' => $color,
                    'sort_order' => 0, 'is_system' => true, 'is_final' => $final, 'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        }
        foreach (self::ORDER as $index => $code) {
            DB::table('lead_statuses')->whereNull('business_id')->where('code', $code)->update(['sort_order' => $index + 1]);
        }
        // Pipelines made earlier already have a "Qualified" stage without a status. It now has one.
        $qualified = DB::table('lead_statuses')->whereNull('business_id')->where('code', 'qualified')->value('id');
        DB::table('lead_pipeline_stages')->where('code', 'qualified')->whereNull('lead_status_id')->update(['lead_status_id' => $qualified]);

        foreach (self::SOURCES as $code => [$name, $type]) {
            if (! DB::table('lead_sources')->whereNull('business_id')->where('code', $code)->exists()) {
                DB::table('lead_sources')->insert([
                    'business_id' => null, 'code' => $code, 'name' => $name, 'source_type' => $type,
                    'is_system' => true, 'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        // Only rows that no lead uses are removed. The stage order is kept.
        foreach (array_keys(self::SOURCES) as $code) {
            $id = DB::table('lead_sources')->whereNull('business_id')->where('code', $code)->value('id');
            if ($id && ! DB::table('leads')->where('source_id', $id)->exists()) {
                DB::table('lead_sources')->where('id', $id)->delete();
            }
        }
        foreach (array_keys(self::NEW_STATUSES) as $code) {
            $id = DB::table('lead_statuses')->whereNull('business_id')->where('code', $code)->value('id');
            if ($id && ! DB::table('leads')->where('status_id', $id)->exists()) {
                DB::table('lead_pipeline_stages')->where('lead_status_id', $id)->update(['lead_status_id' => null]);
                DB::table('lead_statuses')->where('id', $id)->delete();
            }
        }
    }
};
