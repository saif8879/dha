<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class LeadActivityController extends Controller
{
    public function getBusinessesLeadsActivities(Request $request): Response
    {
        [$business, $lead] = $this->lead($request);
        $rows = DB::table('lead_activities')->leftJoin('users', 'users.id', '=', 'lead_activities.actor_user_id')
            ->where('lead_activities.business_id', $business->id)->where('lead_activities.lead_id', $lead->id)
            ->orderByDesc('lead_activities.activity_at')->orderByDesc('lead_activities.id')
            ->paginate(min(100, max(1, $request->integer('limit', 30))));
        return ApiResponse::success(collect($rows->items())->map(fn ($row) => [
            'id' => $row->public_id, 'type' => $row->activity_type,
            'title' => $row->subject ?: Str::headline($row->activity_type), 'description' => $row->description,
            'performed_by_name' => $row->name, 'performed_at' => $row->activity_at ?: $row->created_at,
            'metadata' => json_decode((string) ($row->metadata ?? ''), true) ?: [],
        ])->values(), 'Lead activities loaded', 200, ['pagination' => ['current_page' => $rows->currentPage(), 'total' => $rows->total(), 'last_page' => $rows->lastPage()]]);
    }

    public function createBusinessesLeadsRemarks(Request $request): Response
    {
        [$business, $lead] = $this->lead($request);
        $data = $request->validate(['remark' => ['required', 'string', 'max:5000'], 'visibility' => ['nullable', 'in:internal,private'], 'is_pinned' => ['nullable', 'boolean']]);
        $id = DB::table('lead_remarks')->insertGetId(['business_id' => $business->id, 'lead_id' => $lead->id,
            'user_id' => $request->user()->id, 'remark' => trim($data['remark']), 'visibility' => $data['visibility'] ?? 'internal',
            'is_pinned' => (bool) ($data['is_pinned'] ?? false), 'created_at' => now(), 'updated_at' => now()]);
        $this->activity($business->id, $lead, $request->user()->id, 'remark_added', 'Remark added', trim($data['remark']));
        return ApiResponse::success($this->remark($id), 'Remark added', 201);
    }

    public function updateBusinessesLeadsRemarks(Request $request): Response
    {
        [$business, $lead] = $this->lead($request);
        $data = $request->validate(['remark' => ['required', 'string', 'max:5000'], 'is_pinned' => ['nullable', 'boolean']]);
        $remark = DB::table('lead_remarks')->where('business_id', $business->id)->where('lead_id', $lead->id)
            ->where('id', $request->route('remark'))->whereNull('deleted_at')->first();
        abort_unless($remark, 404, 'Remark not found.');
        abort_unless((int) $remark->user_id === (int) $request->user()->id, 403, 'Only the remark author can edit it.');
        DB::table('lead_remarks')->where('id', $remark->id)->update(['remark' => trim($data['remark']),
            'is_pinned' => (bool) ($data['is_pinned'] ?? $remark->is_pinned), 'updated_at' => now()]);
        $this->activity($business->id, $lead, $request->user()->id, 'remark_updated', 'Remark updated', trim($data['remark']));
        return ApiResponse::success($this->remark($remark->id), 'Remark updated');
    }

    /** Call summary from a voice agent or the app: send a transcript, or the three summary fields. */
    public function createBusinessesLeadsCallSummaries(Request $request): Response
    {
        [$business, $lead] = $this->lead($request);
        app(\App\Services\Crm\LeadVisibility::class)->assertVisible($request, $business->id, $lead->public_id);
        $data = $request->validate(['transcript' => ['required_without_all:requirement,details,next_action', 'nullable', 'string', 'min:20', 'max:20000'],
            'requirement' => ['nullable', 'string', 'max:1000'], 'details' => ['nullable', 'string', 'max:4000'], 'next_action' => ['nullable', 'string', 'max:1000'],
            'call_id' => ['nullable', 'string', 'max:100']]);
        $calls = app(\App\Services\Crm\CallSummaryService::class);
        $given = array_filter(array_intersect_key($data, array_flip(['requirement', 'details', 'next_action'])), 'filled');
        $summary = $given ?: $calls->summarise($lead, $request->user()->id, $data['transcript']);
        $id = $calls->save($lead, $request->user()->id, $summary, 'api', array_filter(['call_id' => $data['call_id'] ?? null]));

        return ApiResponse::success(['id' => $id, 'summary' => array_merge(['requirement' => '', 'details' => '', 'next_action' => ''], $summary)], 'Call summary saved', 201);
    }

    private function lead(Request $request): array
    {
        $business = $request->attributes->get('business');
        $lead = DB::table('leads')->where('business_id', $business->id)->where('public_id', $request->route('lead'))->whereNull('deleted_at')->first();
        abort_unless($lead, 404, 'Lead not found.');
        return [$business, $lead];
    }

    private function remark(int $id): object
    {
        return DB::table('lead_remarks')->leftJoin('users', 'users.id', '=', 'lead_remarks.user_id')->where('lead_remarks.id', $id)
            ->first(['lead_remarks.id', 'lead_remarks.remark', 'lead_remarks.visibility', 'lead_remarks.is_pinned', 'lead_remarks.created_at', 'lead_remarks.updated_at', 'users.name as created_by_name']);
    }

    private function activity(int $businessId, object $lead, int $actor, string $type, string $subject, string $description): void
    {
        DB::table('lead_activities')->insert(['public_id' => (string) Str::ulid(), 'business_id' => $businessId,
            'branch_id' => $lead->branch_id, 'lead_id' => $lead->id, 'actor_user_id' => $actor, 'activity_type' => $type,
            'subject' => $subject, 'description' => $description, 'activity_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
        DB::table('leads')->where('id', $lead->id)->update(['last_activity_at' => now(), 'updated_at' => now()]);
    }
}
