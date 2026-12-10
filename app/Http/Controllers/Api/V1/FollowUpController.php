<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\Crm\FollowupService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FollowUpController extends Controller
{
    public function __construct(private FollowupService $service) {}

    private function business(Request $r): int
    {
        return $r->attributes->get('business')->id;
    }

    public function index(Request $r)
    {
        return ApiResponse::success($this->service->listing($r, $this->business($r)));
    }

    public function getBusinessesLeadsFollowups(Request $r)
    {
        $b = $this->business($r);
        $lead = $this->service->lead($r, $b, (string) $r->route('lead'));

        return ApiResponse::success($this->service->listing($r, $b, $lead) + ['employees' => $this->service->employees($lead), 'default_assigned_to' => $lead->assigned_to ?? $r->user()->id]);
    }

    public function createBusinessesLeadsFollowups(Request $r)
    {
        $b = $this->business($r);

        return ApiResponse::success($this->service->create($r, $b, $this->service->lead($r, $b, (string) $r->route('lead'))), 'Follow-up scheduled', 201);
    }

    public function updateBusinessesLeadsFollowups(Request $r)
    {
        $b = $this->business($r);
        if ($r->route('lead')) {
            $lead = $this->service->lead($r, $b, (string) $r->route('lead'));
            abort_unless(DB::table('lead_followups')->where('id', $r->route('followup'))->where('lead_id', $lead->id)->exists(), 404);
        }

        return ApiResponse::success($this->service->change($r, $b, (int) $r->route('followup')), 'Follow-up updated');
    }
}
