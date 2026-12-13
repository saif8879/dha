<?php

namespace App\Http\Controllers\Web\BusinessAdmin;

use App\Http\Controllers\Controller;
use App\Services\Auth\WebTenantAccessService;
use App\Services\Crm\FollowupService;
use App\Services\Crm\LeadVisibility;
use App\Support\CsvSafe;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Reports of the selected business only. The platform team's reports across all businesses stay under /admin/reports. */
class ReportsController extends Controller
{
    private const PERIODS = ['7' => 'Last 7 days', '30' => 'Last 30 days', '90' => 'Last 90 days', '365' => 'Last 12 months', 'all' => 'All time'];

    private const WON = "(leads.converted_at IS NOT NULL OR statuses.category = 'won')";

    private const LOST = "(leads.converted_at IS NULL AND (leads.lost_at IS NOT NULL OR statuses.category = 'lost'))";

    public function index(Request $request): View
    {
        [$businessId, $from, $period] = $this->scope($request);
        $leads = $this->leads($request, $businessId, $from);
        $totals = (clone $leads)->selectRaw($this->outcomes())->first();

        return view('admin.reports.index', [
            'periods' => self::PERIODS, 'period' => $period, 'totals' => $totals,
            'rate' => $this->rate((int) $totals->won, (int) $totals->total),
            'sources' => $this->grouped($leads, 'lead_sources as groups', 'leads.source_id', 'Direct / unknown'),
            'stages' => (clone $leads)->selectRaw("COALESCE(statuses.name, 'New') as label, COUNT(*) as total")->groupBy('statuses.name')->orderByDesc('total')->get(),
            'branches' => $this->grouped($leads, 'branches as groups', 'leads.branch_id', 'No branch'),
            'employees' => $this->performance($request, $businessId, $from),
        ]);
    }

    public function performanceReview(Request $request): View
    {
        [$businessId, $from, $period] = $this->scope($request);

        return view('admin.reports.performance', ['periods' => self::PERIODS, 'period' => $period, 'employees' => $this->performance($request, $businessId, $from)]);
    }

    public function export(Request $request): StreamedResponse
    {
        [$businessId, $from] = $this->scope($request);
        $employees = $this->performance($request, $businessId, $from);
        $leads = $this->leads($request, $businessId, $from);
        $sections = [
            'Sources' => $this->grouped($leads, 'lead_sources as groups', 'leads.source_id', 'Direct / unknown'),
            'Branches' => $this->grouped($leads, 'branches as groups', 'leads.branch_id', 'No branch'),
        ];

        return response()->streamDownload(function () use ($employees, $sections): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            foreach ($sections as $title => $rows) {
                fputcsv($out, [$title, 'Leads', 'Open', 'Won', 'Lost', 'Conversion %'], escape: '');
                foreach ($rows as $row) {
                    fputcsv($out, CsvSafe::row([$row->label, $row->total, $row->open, $row->won, $row->lost, $row->rate]), escape: '');
                }
                fputcsv($out, [], escape: '');
            }
            fputcsv($out, ['Employee', 'Leads', 'Contacted', 'Won', 'Lost', 'Conversion %', 'Follow-ups done', 'Follow-ups overdue', 'Average first contact (hours)'], escape: '');
            foreach ($employees as $row) {
                fputcsv($out, CsvSafe::row([$row->name, $row->total, $row->contacted, $row->won, $row->lost, $row->rate, $row->followups_done, $row->followups_overdue, $row->first_contact_hours ?? '']), escape: '');
            }
            fclose($out);
        }, 'business-report-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function scope(Request $request): array
    {
        $context = app(WebTenantAccessService::class)->authorize($request->user(), 'analytics.view');
        $period = array_key_exists((string) $request->query('period', '30'), self::PERIODS) ? (string) $request->query('period', '30') : '30';

        return [(int) $context->business_id, $period === 'all' ? null : now()->subDays((int) $period - 1)->startOfDay(), $period];
    }

    /** Uses the same visibility rule as the Leads screen, so a report never counts leads its reader cannot open. */
    private function leads(Request $request, int $businessId, ?Carbon $from)
    {
        return app(LeadVisibility::class)->apply(DB::table('leads'), $request, $businessId)
            ->leftJoin('lead_statuses as statuses', 'statuses.id', '=', 'leads.status_id')
            ->whereNull('leads.deleted_at')->when($from, fn ($q) => $q->where('leads.created_at', '>=', $from));
    }

    private function outcomes(): string
    {
        return 'COUNT(*) as total, COUNT(CASE WHEN '.self::WON.' THEN 1 END) as won, COUNT(CASE WHEN '.self::LOST.' THEN 1 END) as lost, '
            .'COUNT(*) - COUNT(CASE WHEN '.self::WON.' OR '.self::LOST.' THEN 1 END) as open';
    }

    private function grouped($leads, string $table, string $column, string $empty): Collection
    {
        return (clone $leads)->leftJoin($table, 'groups.id', '=', $column)
            ->selectRaw('groups.name as label, '.$this->outcomes())->groupBy('groups.name')->orderByDesc('total')->get()
            ->each(function ($row) use ($empty): void {
                $row->label = $row->label ?: $empty;
                $row->rate = $this->rate((int) $row->won, (int) $row->total);
            });
    }

    private function performance(Request $request, int $businessId, ?Carbon $from): Collection
    {
        $leads = $this->leads($request, $businessId, $from)->whereNotNull('leads.assigned_to');
        $rows = (clone $leads)->join('users as employees', 'employees.id', '=', 'leads.assigned_to')
            ->selectRaw('employees.id, employees.name, '.$this->outcomes())->groupBy('employees.id', 'employees.name')->orderByDesc('won')->orderByDesc('total')->get();

        // A lead counts as contacted from the first call, message, meeting or email saved on it.
        $contacts = (clone $leads)->join('lead_activities as contacts', 'contacts.lead_id', '=', 'leads.id')
            ->whereIn('contacts.activity_type', ['call', 'email', 'meeting', 'whatsapp'])
            ->groupBy('leads.id', 'leads.assigned_to', 'leads.created_at')
            ->selectRaw('leads.assigned_to, leads.created_at, MIN(contacts.activity_at) as first_contact_at')->get()->groupBy('assigned_to');
        $followups = DB::table('lead_followups')->where('lead_followups.business_id', $businessId)
            ->whereIn('lead_followups.lead_id', (clone $leads)->select('leads.id'))->get(['assigned_to', 'status', 'scheduled_at'])->groupBy('assigned_to');

        return $rows->each(function ($row) use ($contacts, $followups): void {
            $row->rate = $this->rate((int) $row->won, (int) $row->total);
            $mine = $contacts->get($row->id, collect());
            $row->contacted = $mine->count();
            $hours = $mine->map(fn ($c) => max(0, Carbon::parse($c->created_at)->diffInMinutes(Carbon::parse($c->first_contact_at)) / 60));
            $row->first_contact_hours = $hours->isEmpty() ? null : round($hours->avg(), 1);
            $tasks = $followups->get($row->id, collect());
            $row->followups_done = $tasks->where('status', 'completed')->count();
            $row->followups_overdue = $tasks->filter(fn ($t) => in_array($t->status, FollowupService::OPEN, true) && Carbon::parse($t->scheduled_at)->isPast())->count();
        });
    }

    private function rate(int $won, int $total): float
    {
        return $total > 0 ? round($won / $total * 100, 1) : 0.0;
    }
}
