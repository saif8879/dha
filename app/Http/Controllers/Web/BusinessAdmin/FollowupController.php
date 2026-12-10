<?php

namespace App\Http\Controllers\Web\BusinessAdmin;

use App\Http\Controllers\Controller;
use App\Services\Crm\FollowupService;
use Illuminate\Http\Request;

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

        return view('admin.leads.followup-workspace', $this->service->listing($r, $b, $lead) + ['lead' => $lead,
            'employees' => $lead ? $this->service->employees($lead) : []]);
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

        return back()->with('success', $r->input('action') === 'done' ? 'Follow-up completed and result saved.' : 'Follow-up rescheduled. Previous record preserved in history.');
    }
}
