<?php

namespace App\Http\Controllers\Web\BusinessAdmin;

use App\Http\Controllers\Controller;
use App\Services\Crm\FollowupService;
use App\Services\Crm\LeadLifecycleService;
use App\Services\Crm\LeadVisibility;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FollowupController extends Controller
{
    public function __construct(private FollowupService $service) {}

    private function business(Request $r): int
    {
        $id = (int) $r->session()->get('active_business_id');
        abort_unless($id, 422, 'Select a business.');

        return $id;
    }

    public function index(Request $r)
    {
        $b = $this->business($r);
        $lead = $r->filled('lead') ? $this->service->lead($r, $b, (string) $r->input('lead')) : null;
        $listing = $this->service->listing($r, $b, $lead);

        return view('admin.leads.followup-workspace', $listing + ['lead' => $lead,
            'lead_closed' => $lead && app(LeadLifecycleService::class)->closed($lead),
            'employees' => $lead ? $this->service->employees($lead) : [],
            'pick_leads' => ! $lead && $listing['can_schedule'] ? $this->openLeads($r, $b) : collect()]);
    }

    /** Open leads this person can see, for the "Schedule a follow-up" form on the Follow-ups page. */
    private function openLeads(Request $r, int $business)
    {
        return app(LeadVisibility::class)->apply(DB::table('leads'), $r, $business)
            ->leftJoin('lead_statuses as statuses', 'statuses.id', '=', 'leads.status_id')
            ->whereNull('leads.deleted_at')->whereNull('leads.converted_at')->whereNull('leads.lost_at')
            ->where(fn ($q) => $q->whereNull('statuses.id')->orWhere(fn ($open) => $open->whereNotIn('statuses.category', ['won', 'lost'])->where('statuses.is_final', false)))
            ->orderByDesc('leads.last_activity_at')->orderByDesc('leads.id')->limit(500)
            ->get(['leads.public_id', 'leads.first_name', 'leads.last_name', 'leads.mobile', 'leads.company_name']);
    }

    public function store(Request $r, string $id)
    {
        $b = $this->business($r);
        $this->service->create($r, $b, $this->service->lead($r, $b, $id));

        return back()->with('success', 'Follow-up scheduled. The responsible employee will receive an internal reminder.');
    }

    public function update(Request $r, int $followup)
    {
        $this->service->change($r, $this->business($r), $followup);

        return back()->with('success', match ($r->input('action')) {
            'done' => 'Follow-up completed and result saved.',
            'cancel' => 'Follow-up cancelled. The reason is saved in history.',
            default => 'Follow-up rescheduled. Previous record preserved in history.',
        });
    }
}
