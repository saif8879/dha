<?php

namespace App\Services\Crm;

use App\Models\User;
use App\Services\Auth\RbacService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Internal alerts only. Never sends messages to a lead/customer. */
class LeadNotificationService
{
    public function changed(int $leadId, object|array|null $before = null): void
    {
        $lead = DB::table('leads')->where('id', $leadId)->whereNull('deleted_at')->first();
        if (! $lead) {
            return;
        }
        $old = (array) $before;
        $events = [];
        if ($before === null) {
            $events['new_lead'] = ['New lead', 'A new lead is available.'];
        }
        if ((string) ($old['assigned_to'] ?? '') !== (string) $lead->assigned_to) {
            $events['lead_assigned'] = $lead->assigned_to
                ? ['Lead assigned', 'Lead responsibility has been assigned.']
                : ['Lead unassigned', 'This lead needs an employee assignment.'];
        }
        if ((string) ($old['status_id'] ?? '') !== (string) $lead->status_id) {
            $status = DB::table('lead_statuses')->where('id', $lead->status_id)->first();
            if ($status && ($before !== null || $status->category === 'won')) {
                $type = match (true) {
                    $status->category === 'won' => 'lead_won',
                    in_array($status->code, ['hot', 'warm', 'cold'], true) => $status->code.'_lead',
                    default => 'lead_status_changed',
                };
                $events[$type] = ['Lead '.($status->name ?: $status->code), 'Status changed to '.($status->name ?: $status->code).'.'];
            }
        }
        if (($old['ai_temperature'] ?? null) !== $lead->ai_temperature && in_array($lead->ai_temperature, ['hot', 'warm', 'cold'], true)) {
            $events[$lead->ai_temperature.'_lead'] ??= [ucfirst($lead->ai_temperature).' lead', 'Lead temperature is now '.$lead->ai_temperature.'.'];
        }
        if (! $events) {
            return;
        }
        $business = DB::table('businesses')->where('id', $lead->business_id)->whereNull('deleted_at')->first();
        if (! $business) {
            return;
        }
        $members = DB::table('business_user')->where('business_id', $business->id)->where('employment_status', 'active')->get()->keyBy('user_id');
        $users = User::whereIn('id', $members->keys()->push($business->owner_user_id)->unique())->where('status', 'active')->get();
        $visibility = app(LeadVisibility::class);
        $rbac = app(RbacService::class);
        $name = trim($lead->first_name.' '.$lead->last_name) ?: 'Lead';
        DB::transaction(function () use ($users, $members, $business, $lead, $events, $visibility, $rbac, $name) {
            foreach ($users as $user) {
                $request = Request::create('/api/notification-recipient');
                $request->setUserResolver(fn () => $user);
                if (! $visibility->apply(DB::table('leads'), $request, $business->id)->where('leads.id', $lead->id)->exists()) {
                    continue;
                }
                $member = $members->get($user->id);
                if ($user->id !== $business->owner_user_id && (! $member || ! $rbac->allows($rbac->effectivePermissions($user->id, $business->id, $member->role_id, $lead->branch_id), 'leads.view'))) {
                    continue;
                }
                foreach ($events as $type => [$title, $message]) {
                    $preference = DB::table('notification_preferences')->where('user_id', $user->id)->where('notification_type', $type)
                        ->where(fn ($q) => $q->where('business_id', $business->id)->orWhereNull('business_id'))
                        ->orderByRaw('business_id IS NULL')->latest('id')->first();
                    if ($preference && $preference->in_app_enabled !== null && ! filter_var($preference->in_app_enabled, FILTER_VALIDATE_BOOLEAN)) {
                        continue;
                    }
                    DB::table('notifications')->insert([
                        'id' => (string) Str::uuid(), 'type' => $type, 'notifiable_type' => User::class, 'notifiable_id' => (string) $user->id,
                        'data' => json_encode(['title' => $title, 'message' => $name.': '.$message,
                            'category' => 'lead', 'lead_id' => $lead->public_id, 'resource_type' => 'lead', 'resource_id' => $lead->public_id,
                            'business_id' => $business->public_id, 'route' => '/leads/detail/'.$lead->public_id,
                            'action_label' => 'View lead', 'status_id' => $lead->status_id, 'temperature' => $lead->ai_temperature], JSON_UNESCAPED_UNICODE),
                        'read_at' => null, 'created_at' => now(), 'updated_at' => now(),
                    ]);
                }
            }
        });
    }
}
