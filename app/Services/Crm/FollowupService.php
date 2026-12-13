<?php

namespace App\Services\Crm;

use App\Models\User;
use App\Services\Auth\RbacService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;

class FollowupService
{
    const OPEN = ['pending', 'scheduled'];

    public function authorize(Request $r, int $business, bool $write = false, ?int $branchId = null): void
    {
        $ctx = app(LeadVisibility::class)->context($r, $business);
        abort_unless($ctx['allowed'], 403);
        $owner = DB::table('businesses')->where('id', $business)->value('owner_user_id');
        if ($r->user()->id == $owner || $r->user()->platform_role === 'super_admin') {
            return;
        }
        $role = DB::table('business_user')->where('business_id', $business)->where('user_id', $r->user()->id)->where('employment_status', 'active')->value('role_id');
        $rbac = app(RbacService::class);
        $permissions = $role ? $rbac->effectivePermissions($r->user()->id, $business, $role, $branchId ?? $r->attributes->get('branch')?->id) : [];
        abort_unless($role && $rbac->allows($permissions, 'leads.view') && (! $write || $rbac->allows($permissions, 'leads.followups')), 403, 'Your role does not allow follow-ups.');
    }

    public function lead(Request $r, int $business, string $id): object
    {
        $this->authorize($r, $business);

        return app(LeadVisibility::class)->apply(DB::table('leads'), $r, $business)
            ->where(is_numeric($id) ? 'leads.id' : 'leads.public_id', $id)->whereNull('leads.deleted_at')->firstOrFail();
    }

    public function canWrite(Request $r, int $business): bool
    {
        try {
            $this->authorize($r, $business, true);

            return true;
        } catch (HttpException $e) {
            return false;
        }
    }

    public function scope(Request $r, int $business)
    {
        $this->authorize($r, $business);
        $ctx = app(LeadVisibility::class)->context($r, $business);
        $q = DB::table('lead_followups as f')->join('leads as l', 'l.id', '=', 'f.lead_id')
            ->join('users as u', 'u.id', '=', 'f.assigned_to')->where('f.business_id', $business)->whereNull('l.deleted_at');
        if (! $ctx['manager']) {
            $q->where('f.assigned_to', $r->user()->id);
        }
        if ($ctx['branches']) {
            $q->whereIn('l.branch_id', $ctx['branches']);
        }
        $branch = $r->attributes->get('branch')?->id;
        if (! $branch && $r->hasSession() && ! $r->is('api/*')) {
            $branch = $r->session()->get('active_branch_id');
        }
        if ($branch) {
            $q->where('l.branch_id', $branch);
        }

        return $q;
    }

    public function timezone(int $business): string
    {
        return 'Asia/Kolkata';
    }

    private function bucket($q, string $tab, int $business)
    {
        $end = Carbon::now($this->timezone($business))->endOfDay()->timezone(config('app.timezone'));

        return match ($tab) {
            'today' => $q->whereIn('f.status', self::OPEN)->whereBetween('f.scheduled_at', [now(), $end]),
            'upcoming' => $q->whereIn('f.status', self::OPEN)->where('f.scheduled_at', '>', $end),
            'overdue' => $q->whereIn('f.status', self::OPEN)->where('f.scheduled_at', '<', now()),
            'history' => $q->whereNotIn('f.status', self::OPEN),
            default => $q,
        };
    }

    public function listing(Request $r, int $business, ?object $lead = null): array
    {
        $r->validate(['tab' => 'nullable|in:today,upcoming,overdue,history,all', 'page' => 'nullable|integer|min:1']);
        $q = $this->scope($r, $business);
        if ($lead) {
            // A visible lead's owner may read its complete history, including delegated work.
            $q = DB::table('lead_followups as f')->join('leads as l', 'l.id', '=', 'f.lead_id')
                ->join('users as u', 'u.id', '=', 'f.assigned_to')->where('f.business_id', $business)->where('f.lead_id', $lead->id);
        }
        $counts = [];
        foreach (['today', 'upcoming', 'overdue', 'history'] as $tab) {
            $counts[$tab] = $this->bucket(clone $q, $tab, $business)->count();
        }
        $tab = $r->input('tab', $lead ? 'all' : 'today');
        $page = $this->bucket($q, $tab, $business)->select('f.*', 'l.public_id as lead_public_id', 'l.first_name', 'l.last_name', 'u.name as assigned_name')
            ->orderBy('f.scheduled_at')->orderBy('f.id')->paginate(20)->withQueryString();
        $ctx = app(LeadVisibility::class)->context($r, $business);
        $canWrite = $this->canWrite($r, $business);
        $page->setCollection($page->getCollection()->map(function ($f) use ($r, $ctx, $canWrite) {
            $f->lead_name = trim($f->first_name.' '.$f->last_name);
            $f->display_status = in_array($f->status, self::OPEN) && Carbon::parse($f->scheduled_at)->lt(now()) ? 'overdue' : $f->status;
            $f->can_act = $canWrite && ($ctx['manager'] || $f->assigned_to == $r->user()->id) && in_array($f->status, self::OPEN);
            foreach (['scheduled_at', 'completed_at', 'rescheduled_at', 'reminder_at'] as $field) {
                $f->$field = $f->$field ? Carbon::parse($f->$field)->toIso8601String() : null;
            }

            return $f;
        }));

        return ['items' => $page, 'counts' => $counts, 'timezone' => $this->timezone($business), 'tab' => $tab, 'can_schedule' => $canWrite];
    }

    public function employees(object $lead): array
    {
        $owner = DB::table('businesses')->where('id', $lead->business_id)->value('owner_user_id');

        return User::where('status', 'active')->where(function ($q) use ($lead, $owner) {
            $q->where('id', $owner)->orWhereIn('id', DB::table('business_user')->where('business_id', $lead->business_id)->where('employment_status', 'active')->select('user_id'));
        })->orderBy('name')->get()->filter(function ($u) use ($lead, $owner) {
            if ($u->id == $owner) {
                return true;
            }
            $member = DB::table('business_user')->where('business_id', $lead->business_id)->where('user_id', $u->id)->first();
            $branches = DB::table('branch_user')->where('business_user_id', $member->id)->pluck('branch_id');
            if ($branches->isNotEmpty() && (! $lead->branch_id || ! $branches->contains($lead->branch_id))) {
                return false;
            }
            $rbac = app(RbacService::class);
            $permissions = $rbac->effectivePermissions($u->id, $lead->business_id, $member->role_id, $lead->branch_id);

            return $rbac->allows($permissions, 'leads.view') && $rbac->allows($permissions, 'leads.followups');
        })->map(fn ($u) => ['id' => $u->id, 'name' => $u->name])->values()->all();
    }

    private function data(Request $r, object $lead): array
    {
        $d = $r->validate(['followup_type' => 'required|in:call,whatsapp,meeting', 'scheduled_at' => 'required|date',
            'assigned_to' => 'nullable|integer', 'notes' => 'nullable|string|max:2000', 'reminder_minutes' => 'nullable|integer|in:5,15,30,60',
            'request_key' => 'nullable|string|max:64']);
        $at = Carbon::parse($d['scheduled_at'], $this->timezone($lead->business_id))->timezone(config('app.timezone'));
        if ($at->lte(now())) {
            throw ValidationException::withMessages(['scheduled_at' => 'Choose a future date and time.']);
        }
        $assignee = $d['assigned_to'] ?? $lead->assigned_to ?? $r->user()->id;
        if (! collect($this->employees($lead))->contains('id', (int) $assignee)) {
            throw ValidationException::withMessages(['assigned_to' => 'Choose an active employee with lead access in this branch.']);
        }
        $minutes = $d['reminder_minutes'] ?? 15;

        return ['business_id' => $lead->business_id, 'branch_id' => $lead->branch_id, 'lead_id' => $lead->id,
            'assigned_to' => $assignee, 'created_by' => $r->user()->id, 'followup_type' => $d['followup_type'], 'scheduled_at' => $at,
            'notes' => $d['notes'] ?? null, 'status' => 'pending', 'reminder_minutes' => $minutes,
            'reminder_at' => $at->copy()->subMinutes($minutes), 'auto_reply_enabled' => false,
            'created_at' => now(), 'updated_at' => now(), 'request_key' => $d['request_key'] ?? null];
    }

    public function create(Request $r, int $business, object $lead): object
    {
        $this->authorize($r, $business, true, $lead->branch_id);
        $d = $this->data($r, $lead);

        return DB::transaction(function () use ($r, $lead, $d) {
            DB::table('users')->where('id', $r->user()->id)->lockForUpdate()->first();
            DB::table('leads')->where('id', $lead->id)->lockForUpdate()->first();
            $lead = $this->lead($r, $lead->business_id, $lead->public_id);
            $this->authorize($r, $lead->business_id, true, $lead->branch_id);
            if (app(LeadLifecycleService::class)->closed($lead)) {
                throw ValidationException::withMessages(['scheduled_at' => 'This lead is closed, so new follow-ups cannot be scheduled.']);
            }
            $d = $this->data($r, $lead);
            if ($d['request_key']) {
                $existing = DB::table('lead_followups')->where('created_by', $r->user()->id)->where('request_key', $d['request_key'])->first();
                if ($existing) {
                    abort_unless($existing->lead_id == $lead->id, 409, 'This submission was already used for another lead.');
                    foreach (['followup_type', 'assigned_to', 'notes', 'reminder_minutes'] as $field) {
                        abort_unless((string) $existing->$field === (string) $d[$field], 409, 'This submission was already saved with different values. Refresh before scheduling another follow-up.');
                    }
                    abort_unless(Carbon::parse($existing->scheduled_at)->eq($d['scheduled_at']), 409, 'This submission was already saved with another date.');

                    return $existing;
                }
            }
            $id = DB::table('lead_followups')->insertGetId($d);
            $this->syncNext($lead->id);

            return DB::table('lead_followups')->find($id);
        });
    }

    public function change(Request $r, int $business, int $id): object
    {
        $this->authorize($r, $business, true);
        $d = $r->validate(['action' => 'required|in:done,reschedule,cancel', 'result_note' => 'required|string|max:2000']);
        if (trim($d['result_note']) === '') {
            throw ValidationException::withMessages(['result_note' => 'Enter a short result or reason.']);
        }
        $visible = $this->scope($r, $business)->where('f.id', $id)->select('f.*')->firstOrFail();

        return DB::transaction(function () use ($r, $visible, $d, $id) {
            $lead = DB::table('leads')->where('id', $visible->lead_id)->lockForUpdate()->firstOrFail();
            $this->authorize($r, $lead->business_id, true, $lead->branch_id);
            $f = DB::table('lead_followups')->where('id', $id)->lockForUpdate()->firstOrFail();
            if ($f->status === 'completed' && $d['action'] === 'done') {
                return $f;
            }
            if ($f->status === 'rescheduled' && $d['action'] === 'reschedule') {
                return DB::table('lead_followups')->where('rescheduled_from_id', $id)->firstOrFail();
            }
            if ($f->status === 'cancelled' && $d['action'] === 'cancel') {
                return $f;
            }
            abort_unless(in_array($f->status, self::OPEN), 409, 'This follow-up has already been closed. Refresh the list.');
            $update = ['status' => ['done' => 'completed', 'cancel' => 'cancelled', 'reschedule' => 'rescheduled'][$d['action']], 'result_note' => trim($d['result_note']), 'updated_at' => now(),
                'auto_reply_enabled' => false, 'auto_reply_status' => $f->auto_reply_enabled ? 'cancelled' : $f->auto_reply_status];
            if ($d['action'] === 'done') {
                $update['completed_at'] = now();
            } elseif ($d['action'] === 'reschedule') {
                $update['rescheduled_at'] = now();
            }
            $newId = null;
            if ($d['action'] === 'reschedule') {
                $r->merge(['followup_type' => $r->input('followup_type', $f->followup_type), 'assigned_to' => $r->input('assigned_to', $f->assigned_to),
                    'notes' => $r->input('notes', $f->notes), 'reminder_minutes' => $r->input('reminder_minutes', $f->reminder_minutes), 'request_key' => null]);
                $next = $this->data($r, $lead);
                $next['rescheduled_from_id'] = $id;
                $newId = DB::table('lead_followups')->insertGetId($next);
            }
            DB::table('lead_followups')->where('id', $id)->update($update);
            $this->syncNext($lead->id);

            return DB::table('lead_followups')->find($newId ?? $id);
        });
    }

    public function syncNext(int $lead): void
    {
        $next = DB::table('lead_followups')->where('lead_id', $lead)->whereIn('status', self::OPEN)->orderBy('scheduled_at')->orderBy('id')->first();
        DB::table('leads')->where('id', $lead)->update(['next_followup_at' => $next?->scheduled_at, 'updated_at' => now()]);
    }

    public function next(int $lead): ?array
    {
        $f = DB::table('lead_followups')->where('lead_id',$lead)->whereIn('status',self::OPEN)->orderBy('scheduled_at')->orderBy('id')->first();

        return $f ? ['id' => $f->id, 'action' => $f->followup_type, 'scheduled_at' => Carbon::parse($f->scheduled_at)->toIso8601String(), 'overdue' => Carbon::parse($f->scheduled_at)->lt(now())] : null;
    }
}
