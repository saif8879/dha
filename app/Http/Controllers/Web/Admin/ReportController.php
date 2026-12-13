<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    /**
     * Display the main Reports Hub with clickable report cards.
     * (Index file has no tabs or filters, just clean clickable cards)
     */
    public function index(Request $request)
    {
        $baseQuery = DB::table('leads')->whereNull('leads.deleted_at');

        $totalLeads = (clone $baseQuery)->count();
        $convertedLeads = (clone $baseQuery)->whereNotNull('leads.converted_at')->count();
        $activeLeads = (clone $baseQuery)->whereNull('leads.converted_at')->whereNull('leads.lost_at')->count();
        $lostLeads = (clone $baseQuery)->whereNotNull('leads.lost_at')->count();
        $overallConversionRate = $totalLeads > 0 ? round(($convertedLeads / $totalLeads) * 100, 1) : 0;
        $hotLeads = (clone $baseQuery)->whereRaw("LOWER(leads.ai_temperature) = 'hot'")->count();
        $recent7DayLeads = (clone $baseQuery)->where('leads.created_at', '>=', Carbon::now()->subDays(7))->count();

        $stageCount = $this->stageRows($baseQuery)->count();
        $tenantCount = DB::table('businesses')->whereNull('deleted_at')->count();

        // Compute top source for quick preview on the Source-Wise card
        $rawSource = (clone $baseQuery)
            ->leftJoin('lead_sources', 'lead_sources.id', '=', 'leads.source_id')
            ->selectRaw("
                COALESCE(lead_sources.name, leads.external_source, 'Direct / Organic') as source_name,
                COUNT(*) as total_leads,
                COUNT(CASE WHEN leads.converted_at IS NOT NULL THEN 1 END) as converted_leads
            ")
            ->groupBy('source_name')
            ->orderByDesc('total_leads')
            ->get();

        $sourceCount = count($rawSource);
        $topVolumeSource = $rawSource->first();

        return view('admin-panel.reports.index', compact(
            'totalLeads',
            'convertedLeads',
            'activeLeads',
            'lostLeads',
            'overallConversionRate',
            'hotLeads',
            'recent7DayLeads',
            'stageCount',
            'tenantCount',
            'sourceCount',
            'topVolumeSource'
        ));
    }

    /**
     * Display dedicated Source-Wise Leads Report page with filters and bar graphs.
     */
    public function sourceWise(Request $request)
    {
        $period = trim((string) $request->query('period', 'all_time'));
        $businessId = $request->query('business_id');
        $dateFrom = $request->query('date_from');
        $dateTo = $request->query('date_to');

        $dates = $this->resolveDateRange($period, $dateFrom, $dateTo);

        $businesses = $this->businessOptions();

        $baseQuery = DB::table('leads')->whereNull('leads.deleted_at');

        if ($businessId && $businessId !== 'all') {
            $baseQuery->where('leads.business_id', $businessId);
        }
        if ($dates['start']) {
            $baseQuery->where('leads.created_at', '>=', $dates['start']);
        }
        if ($dates['end']) {
            $baseQuery->where('leads.created_at', '<=', $dates['end']);
        }

        $totalLeads = (clone $baseQuery)->count();
        $convertedLeads = (clone $baseQuery)->whereNotNull('leads.converted_at')->count();
        $lostLeads = (clone $baseQuery)->whereNotNull('leads.lost_at')->count();
        $activeLeads = (clone $baseQuery)->whereNull('leads.converted_at')->whereNull('leads.lost_at')->count();
        $overallConversionRate = $totalLeads > 0 ? round(($convertedLeads / $totalLeads) * 100, 1) : 0;
        $overallLostRate = $totalLeads > 0 ? round(($lostLeads / $totalLeads) * 100, 1) : 0;
        $hotLeads = (clone $baseQuery)->whereRaw("LOWER(leads.ai_temperature) = 'hot'")->count();

        $rawSource = (clone $baseQuery)
            ->leftJoin('lead_sources', 'lead_sources.id', '=', 'leads.source_id')
            ->selectRaw("
                COALESCE(lead_sources.name, leads.external_source, 'Direct / Organic') as source_name,
                COALESCE(lead_sources.code, 'other') as source_code,
                COUNT(*) as total_leads,
                COUNT(CASE WHEN leads.converted_at IS NOT NULL THEN 1 END) as converted_leads,
                COUNT(CASE WHEN leads.lost_at IS NOT NULL THEN 1 END) as lost_leads,
                COUNT(CASE WHEN leads.converted_at IS NULL AND leads.lost_at IS NULL THEN 1 END) as active_leads,
                COUNT(CASE WHEN LOWER(leads.ai_temperature) = 'hot' THEN 1 END) as hot_leads,
                COUNT(CASE WHEN leads.priority IN ('HIGH', 'CRITICAL') THEN 1 END) as high_priority_count,
                COUNT(CASE WHEN leads.priority IN ('NORMAL', 'MEDIUM') THEN 1 END) as med_priority_count,
                COUNT(CASE WHEN leads.priority = 'LOW' THEN 1 END) as low_priority_count,
                COUNT(DISTINCT leads.business_id) as business_count,
                MIN(leads.created_at) as first_lead_at,
                MAX(leads.created_at) as last_lead_at
            ")
            ->groupBy('source_name', 'source_code')
            ->orderByDesc('total_leads')
            ->get();

        $sourceData = $rawSource->map(function ($row) use ($totalLeads) {
            $row->total_leads = (int) $row->total_leads;
            $row->converted_leads = (int) $row->converted_leads;
            $row->lost_leads = (int) $row->lost_leads;
            $row->active_leads = (int) $row->active_leads;
            $row->hot_leads = (int) $row->hot_leads;
            $row->high_priority = (int) $row->high_priority_count;
            $row->business_count = (int) $row->business_count;
            $row->conversion_rate = $row->total_leads > 0
                ? round(($row->converted_leads / $row->total_leads) * 100, 1)
                : 0;
            $row->lost_rate = $row->total_leads > 0
                ? round(($row->lost_leads / $row->total_leads) * 100, 1)
                : 0;
            $row->share_pct = $totalLeads > 0
                ? round(($row->total_leads / $totalLeads) * 100, 1)
                : 0;

            // Theme colors & gradients
            $code = strtolower((string) ($row->source_code ?: $row->source_name));
            if (str_contains($code, 'whatsapp')) {
                $row->color = '#10b981';
                $row->gradient = 'linear-gradient(180deg, #34d399 0%, #059669 100%)';
                $row->bg_light = '#ecfdf5';
                $row->border = '#a7f3d0';
                $row->icon_svg = '<path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"></path>';
            } elseif (str_contains($code, 'manual')) {
                $row->color = '#2563eb';
                $row->gradient = 'linear-gradient(180deg, #60a5fa 0%, #2563eb 100%)';
                $row->bg_light = '#eff6ff';
                $row->border = '#bfdbfe';
                $row->icon_svg = '<path d="M12 20h9"></path><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"></path>';
            } elseif (str_contains($code, 'meta') || str_contains($code, 'facebook') || str_contains($code, 'instagram')) {
                $row->color = '#0284c7';
                $row->gradient = 'linear-gradient(180deg, #38bdf8 0%, #0284c7 100%)';
                $row->bg_light = '#f0f9ff';
                $row->border = '#bae6fd';
                $row->icon_svg = '<rect x="2" y="2" width="20" height="20" rx="5" ry="5"></rect><path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"></path><line x1="17.5" y1="6.5" x2="17.51" y2="6.5"></line>';
            } elseif (str_contains($code, 'web') || str_contains($code, 'site')) {
                $row->color = '#8b5cf6';
                $row->gradient = 'linear-gradient(180deg, #c084fc 0%, #7c3aed 100%)';
                $row->bg_light = '#faf5ff';
                $row->border = '#e9d5ff';
                $row->icon_svg = '<circle cx="12" cy="12" r="10"></circle><line x1="2" y1="12" x2="22" y2="12"></line><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"></path>';
            } elseif (str_contains($code, 'referral')) {
                $row->color = '#f59e0b';
                $row->gradient = 'linear-gradient(180deg, #fbbf24 0%, #d97706 100%)';
                $row->bg_light = '#fffbeb';
                $row->border = '#fde68a';
                $row->icon_svg = '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M23 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path>';
            } else {
                $row->color = '#0891b2';
                $row->gradient = 'linear-gradient(180deg, #22d3ee 0%, #0891b2 100%)';
                $row->bg_light = '#ecfeff';
                $row->border = '#a5f3fc';
                $row->icon_svg = '<polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"></polygon>';
            }

            if ($row->conversion_rate >= 20 || ($row->total_leads >= 10 && $row->conversion_rate >= 15)) {
                $row->rating_label = 'High Performer';
                $row->rating_badge = 'background:#ecfdf5; color:#059669; border:1px solid #a7f3d0;';
            } elseif ($row->conversion_rate > 0) {
                $row->rating_label = 'Steady';
                $row->rating_badge = 'background:#eff6ff; color:#2563eb; border:1px solid #bfdbfe;';
            } else {
                $row->rating_label = 'In Progress';
                $row->rating_badge = 'background:#f8fafc; color:#64748b; border:1px solid #e2e8f0;';
            }

            return $row;
        });

        $topVolumeSource = $sourceData->first();
        $topConversionSource = $sourceData->sortByDesc('conversion_rate')->first();

        return view('admin-panel.reports.source-wise', compact(
            'period',
            'businessId',
            'dateFrom',
            'dateTo',
            'businesses',
            'totalLeads',
            'convertedLeads',
            'lostLeads',
            'activeLeads',
            'overallConversionRate',
            'overallLostRate',
            'hotLeads',
            'sourceData',
            'topVolumeSource',
            'topConversionSource'
        ));
    }

    /**
     * Display dedicated Pipeline & Status Funnel Report page with filters.
     */
    public function pipelineStatus(Request $request)
    {
        $period = trim((string) $request->query('period', 'all_time'));
        $businessId = $request->query('business_id');
        $dateFrom = $request->query('date_from');
        $dateTo = $request->query('date_to');

        $dates = $this->resolveDateRange($period, $dateFrom, $dateTo);

        $businesses = $this->businessOptions();

        $baseQuery = DB::table('leads')->whereNull('leads.deleted_at');

        if ($businessId && $businessId !== 'all') {
            $baseQuery->where('leads.business_id', $businessId);
        }
        if ($dates['start']) {
            $baseQuery->where('leads.created_at', '>=', $dates['start']);
        }
        if ($dates['end']) {
            $baseQuery->where('leads.created_at', '<=', $dates['end']);
        }

        $totalLeads = (clone $baseQuery)->count();
        $convertedLeads = (clone $baseQuery)->whereNotNull('leads.converted_at')->count();
        $lostLeads = (clone $baseQuery)->whereNotNull('leads.lost_at')->count();
        $activeLeads = (clone $baseQuery)->whereNull('leads.converted_at')->whereNull('leads.lost_at')->count();
        $overallConversionRate = $totalLeads > 0 ? round(($convertedLeads / $totalLeads) * 100, 1) : 0;

        $statusData = $this->stageRows($baseQuery);

        return view('admin-panel.reports.pipeline-status', compact(
            'period',
            'businessId',
            'dateFrom',
            'dateTo',
            'businesses',
            'totalLeads',
            'convertedLeads',
            'lostLeads',
            'activeLeads',
            'overallConversionRate',
            'statusData'
        ));
    }

    /**
     * Display dedicated Organization & Tenant Breakdown Report page with filters.
     */
    public function businessBreakdown(Request $request)
    {
        $period = trim((string) $request->query('period', 'all_time'));
        $businessId = $request->query('business_id');
        $dateFrom = $request->query('date_from');
        $dateTo = $request->query('date_to');

        $dates = $this->resolveDateRange($period, $dateFrom, $dateTo);

        $businesses = $this->businessOptions();

        $baseQuery = DB::table('leads')->whereNull('leads.deleted_at');

        if ($businessId && $businessId !== 'all') {
            $baseQuery->where('leads.business_id', $businessId);
        }
        if ($dates['start']) {
            $baseQuery->where('leads.created_at', '>=', $dates['start']);
        }
        if ($dates['end']) {
            $baseQuery->where('leads.created_at', '<=', $dates['end']);
        }

        $totalLeads = (clone $baseQuery)->count();
        $convertedLeads = (clone $baseQuery)->whereNotNull('leads.converted_at')->count();
        $activeLeads = (clone $baseQuery)->whereNull('leads.converted_at')->whereNull('leads.lost_at')->count();
        $overallConversionRate = $totalLeads > 0 ? round(($convertedLeads / $totalLeads) * 100, 1) : 0;

        $businessData = (clone $baseQuery)
            ->leftJoin('businesses', 'businesses.id', '=', 'leads.business_id')
            ->selectRaw("
                businesses.id as business_id,
                COALESCE(businesses.name, 'Unassigned Business') as business_name,
                businesses.public_id as business_public_id,
                COUNT(*) as total_leads,
                COUNT(CASE WHEN leads.converted_at IS NOT NULL THEN 1 END) as converted_leads,
                COUNT(CASE WHEN leads.lost_at IS NOT NULL THEN 1 END) as lost_leads,
                COUNT(CASE WHEN leads.converted_at IS NULL AND leads.lost_at IS NULL THEN 1 END) as active_leads
            ")
            ->groupBy('businesses.id', 'businesses.name', 'businesses.public_id')
            ->orderByDesc('total_leads')
            ->get()
            ->map(function ($row) use ($totalLeads) {
                $row->total_leads = (int) $row->total_leads;
                $row->converted_leads = (int) $row->converted_leads;
                $row->conversion_rate = $row->total_leads > 0 ? round(($row->converted_leads / $row->total_leads) * 100, 1) : 0;
                $row->share_pct = $totalLeads > 0 ? round(($row->total_leads / $totalLeads) * 100, 1) : 0;
                return $row;
            });

        return view('admin-panel.reports.business-breakdown', compact(
            'period',
            'businessId',
            'dateFrom',
            'dateTo',
            'businesses',
            'totalLeads',
            'convertedLeads',
            'activeLeads',
            'overallConversionRate',
            'businessData'
        ));
    }

    /**
     * Display dedicated Lead Acquisition Trends Report page with filters.
     */
    public function acquisitionTrends(Request $request)
    {
        $period = trim((string) $request->query('period', 'all_time'));
        $businessId = $request->query('business_id');
        $dateFrom = $request->query('date_from');
        $dateTo = $request->query('date_to');

        $dates = $this->resolveDateRange($period, $dateFrom, $dateTo);

        $businesses = $this->businessOptions();

        $baseQuery = DB::table('leads')->whereNull('leads.deleted_at');

        if ($businessId && $businessId !== 'all') {
            $baseQuery->where('leads.business_id', $businessId);
        }
        if ($dates['start']) {
            $baseQuery->where('leads.created_at', '>=', $dates['start']);
        }
        if ($dates['end']) {
            $baseQuery->where('leads.created_at', '<=', $dates['end']);
        }

        $totalLeads = (clone $baseQuery)->count();
        $convertedLeads = (clone $baseQuery)->whereNotNull('leads.converted_at')->count();
        $days = 14;

        $trendsData = collect(range($days - 1, 0))->map(function ($dayOffset) use ($baseQuery) {
            $targetDate = Carbon::today()->subDays($dayOffset);
            $dateStr = $targetDate->toDateString();

            $dayTotal = (clone $baseQuery)->whereDate('leads.created_at', $dateStr)->count();
            $dayConverted = (clone $baseQuery)->whereDate('leads.created_at', $dateStr)->whereNotNull('leads.converted_at')->count();

            return [
                'date' => $dateStr,
                'label' => $targetDate->format('d M'),
                'day_name' => $targetDate->format('D'),
                'total' => $dayTotal,
                'converted' => $dayConverted,
            ];
        });

        return view('admin-panel.reports.acquisition-trends', compact(
            'period',
            'businessId',
            'dateFrom',
            'dateTo',
            'businesses',
            'totalLeads',
            'convertedLeads',
            'trendsData'
        ));
    }

    /**
     * AI lead quality: leads and wins per AI temperature, and the open hot leads that need action.
     */
    public function leadQuality(Request $request)
    {
        $period = trim((string) $request->query('period', 'all_time'));
        $businessId = $request->query('business_id');
        $dates = $this->resolveDateRange($period, $request->query('date_from'), $request->query('date_to'));
        $businesses = $this->businessOptions();
        $baseQuery = DB::table('leads')->whereNull('leads.deleted_at')
            ->when($businessId && $businessId !== 'all', fn ($q) => $q->where('leads.business_id', (int) $businessId))
            ->when($dates['start'], fn ($q, $start) => $q->where('leads.created_at', '>=', $start))
            ->when($dates['end'], fn ($q, $end) => $q->where('leads.created_at', '<=', $end));
        $totalLeads = (clone $baseQuery)->count();
        $rows = (clone $baseQuery)->selectRaw("
                LOWER(COALESCE(leads.ai_temperature, '')) as temperature,
                COUNT(*) as total,
                AVG(CASE WHEN leads.ai_score > 0 THEN leads.ai_score ELSE leads.final_score END) as score,
                COUNT(CASE WHEN leads.converted_at IS NOT NULL THEN 1 END) as won,
                COUNT(CASE WHEN leads.converted_at IS NULL AND leads.lost_at IS NOT NULL THEN 1 END) as lost
            ")->groupByRaw("LOWER(COALESCE(leads.ai_temperature, ''))")->get()->keyBy('temperature');
        $temperatures = collect(['hot' => 'Hot', 'warm' => 'Warm', 'cold' => 'Cold', '' => 'Not rated yet'])->map(function ($label, $key) use ($rows, $totalLeads) {
            $row = $rows->get($key);
            $total = (int) ($row->total ?? 0);

            return (object) [
                'label' => $label, 'total' => $total, 'won' => (int) ($row->won ?? 0), 'lost' => (int) ($row->lost ?? 0),
                'score' => round((float) ($row->score ?? 0), 1), 'share' => $totalLeads ? round($total / $totalLeads * 100, 1) : 0,
                'rate' => $total ? round((int) $row->won / $total * 100, 1) : 0,
            ];
        });
        $hotLeads = (clone $baseQuery)->join('businesses', 'businesses.id', '=', 'leads.business_id')->leftJoin('users', 'users.id', '=', 'leads.assigned_to')
            ->whereRaw("LOWER(leads.ai_temperature) = 'hot'")->whereNull('leads.converted_at')->whereNull('leads.lost_at')
            ->select(['leads.public_id', 'leads.first_name', 'leads.last_name', 'leads.created_at', 'businesses.name as business_name', 'users.name as assignee'])
            ->selectRaw('CASE WHEN leads.ai_score > 0 THEN leads.ai_score ELSE leads.final_score END as score')->orderByDesc('score')->limit(25)->get();

        return view('admin-panel.reports.lead-quality', compact('period', 'businessId', 'businesses', 'totalLeads', 'temperatures', 'hotLeads'));
    }

    /**
     * Leads per pipeline stage. Every business has its own copy of the stages (with its own colours),
     * so stages with the same name are added together.
     */
    private function stageRows(Builder $leads): Collection
    {
        $total = (clone $leads)->count();

        return (clone $leads)->leftJoin('lead_pipeline_stages', 'lead_pipeline_stages.id', '=', 'leads.stage_id')
            ->selectRaw("COALESCE(lead_pipeline_stages.name, 'Unassigned Stage') as stage_name,
                MIN(COALESCE(lead_pipeline_stages.color, '#64748b')) as stage_color, COUNT(*) as stage_count,
                COUNT(CASE WHEN leads.converted_at IS NOT NULL THEN 1 END) as converted_count,
                COUNT(CASE WHEN leads.lost_at IS NOT NULL THEN 1 END) as lost_count")
            ->groupBy('stage_name')->orderByDesc('stage_count')->get()
            ->groupBy(fn ($row) => Str::lower(trim($row->stage_name)))
            ->map(fn ($same) => (object) [
                'stage_name' => trim($same->first()->stage_name), 'stage_color' => $same->first()->stage_color,
                'stage_count' => $count = (int) $same->sum('stage_count'),
                'converted_count' => (int) $same->sum('converted_count'), 'lost_count' => (int) $same->sum('lost_count'),
                'share_pct' => $total > 0 ? round($count / $total * 100, 1) : 0,
            ])->sortByDesc('stage_count')->values();
    }

    /** Businesses for the report filter. Equal names get the business ID, so they can be told apart. */
    private function businessOptions(): Collection
    {
        $businesses = DB::table('businesses')->whereNull('deleted_at')->orderBy('name')->get(['id', 'public_id', 'name']);
        $names = $businesses->countBy(fn ($business) => Str::lower(trim((string) $business->name)));

        return $businesses->each(function ($business) use ($names): void {
            if ($names[Str::lower(trim((string) $business->name))] > 1) {
                $business->name = trim((string) $business->name).' ('.$business->public_id.')';
            }
        });
    }

    /**
     * Export report data as CSV file.
     */
    public function export(Request $request): StreamedResponse
    {
        $period = trim((string) $request->query('period', 'all_time'));
        $businessId = $request->query('business_id');
        $dateFrom = $request->query('date_from');
        $dateTo = $request->query('date_to');

        $dates = $this->resolveDateRange($period, $dateFrom, $dateTo);

        $baseQuery = DB::table('leads')->whereNull('leads.deleted_at');
        if ($businessId && $businessId !== 'all') {
            $baseQuery->where('leads.business_id', $businessId);
        }
        if ($dates['start']) {
            $baseQuery->where('leads.created_at', '>=', $dates['start']);
        }
        if ($dates['end']) {
            $baseQuery->where('leads.created_at', '<=', $dates['end']);
        }

        $totalAll = (clone $baseQuery)->count();
        $filename = "source-wise-leads-report-" . Carbon::now()->format('Y-m-d_His') . ".csv";

        $rawSource = (clone $baseQuery)
            ->leftJoin('lead_sources', 'lead_sources.id', '=', 'leads.source_id')
            ->selectRaw("
                COALESCE(lead_sources.name, leads.external_source, 'Direct / Organic') as source_name,
                COALESCE(lead_sources.code, 'other') as source_code,
                COUNT(*) as total_leads,
                COUNT(CASE WHEN leads.converted_at IS NOT NULL THEN 1 END) as converted_leads,
                COUNT(CASE WHEN leads.lost_at IS NOT NULL THEN 1 END) as lost_leads,
                COUNT(CASE WHEN leads.converted_at IS NULL AND leads.lost_at IS NULL THEN 1 END) as active_leads,
                COUNT(CASE WHEN LOWER(leads.ai_temperature) = 'hot' THEN 1 END) as hot_leads,
                COUNT(DISTINCT leads.business_id) as business_count
            ")
            ->groupBy('source_name', 'source_code')
            ->orderByDesc('total_leads')
            ->get();

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        $callback = function () use ($rawSource, $totalAll) {
            $file = fopen('php://output', 'w');
            fputs($file, "\xEF\xBB\xBF");

            fputcsv($file, [
                'Lead Source',
                'Source Code',
                'Total Leads',
                'Share (%)',
                'Converted Leads',
                'Conversion Rate (%)',
                'Active In-Pipeline',
                'Lost / Dropped',
                'Lost Rate (%)',
                'Hot Leads (AI HOT)',
                'Distinct Businesses'
            ]);

            foreach ($rawSource as $row) {
                $total = (int) $row->total_leads;
                $conv = (int) $row->converted_leads;
                $lost = (int) $row->lost_leads;
                $active = (int) $row->active_leads;
                $convRate = $total > 0 ? round(($conv / $total) * 100, 2) : 0;
                $lostRate = $total > 0 ? round(($lost / $total) * 100, 2) : 0;
                $sharePct = $totalAll > 0 ? round(($total / $totalAll) * 100, 2) : 0;

                fputcsv($file, [
                    \App\Support\CsvSafe::cell($row->source_name),
                    \App\Support\CsvSafe::cell($row->source_code),
                    $total,
                    $sharePct . '%',
                    $conv,
                    $convRate . '%',
                    $active,
                    $lost,
                    $lostRate . '%',
                    (int) $row->hot_leads,
                    (int) $row->business_count
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Resolve date range start and end from period key or custom dates.
     */
    protected function resolveDateRange(string $period, ?string $dateFrom, ?string $dateTo): array
    {
        $now = Carbon::now();
        $start = null;
        $end = null;

        switch ($period) {
            case 'today':
                $start = $now->copy()->startOfDay();
                $end = $now->copy()->endOfDay();
                break;
            case 'yesterday':
                $start = $now->copy()->subDay()->startOfDay();
                $end = $now->copy()->subDay()->endOfDay();
                break;
            case 'last_7_days':
                $start = $now->copy()->subDays(6)->startOfDay();
                $end = $now->copy()->endOfDay();
                break;
            case 'last_30_days':
                $start = $now->copy()->subDays(29)->startOfDay();
                $end = $now->copy()->endOfDay();
                break;
            case 'this_month':
                $start = $now->copy()->startOfMonth();
                $end = $now->copy()->endOfMonth();
                break;
            case 'last_month':
                $start = $now->copy()->subMonth()->startOfMonth();
                $end = $now->copy()->subMonth()->endOfMonth();
                break;
            case 'custom':
                if ($dateFrom) {
                    $start = Carbon::parse($dateFrom)->startOfDay();
                }
                if ($dateTo) {
                    $end = Carbon::parse($dateTo)->endOfDay();
                }
                break;
            case 'all_time':
            default:
                break;
        }

        return ['start' => $start, 'end' => $end];
    }
}
