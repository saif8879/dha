<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class LeadController extends Controller
{
    public function index(Request $request)
    {
        $tab = trim((string) $request->query('tab', 'leads'));
        if (!in_array($tab, ['leads', 'followups', 'pipelines', 'activities', 'assignments'])) {
            $tab = 'leads';
        }

        $q = trim((string) $request->query('q', ''));
        $status = trim((string) $request->query('status', ''));
        $priority = trim((string) $request->query('priority', ''));

        // Global Dynamic Statistics for KPI Cards & Tab Badges
        $stats = [
            'total' => DB::table('leads')->whereNull('deleted_at')->count(),
            'active' => DB::table('leads')->whereNull('deleted_at')->whereNull('lost_at')->whereNull('converted_at')->count(),
            'converted' => DB::table('leads')->whereNull('deleted_at')->whereNotNull('converted_at')->count(),
            'lost' => DB::table('leads')->whereNull('deleted_at')->whereNotNull('lost_at')->count(),
            'hot' => DB::table('leads')->whereNull('deleted_at')->where('ai_temperature', 'HOT')->count(),
            'followups_total' => DB::table('lead_followups')->count(),
            'followups_pending' => DB::table('lead_followups')->where('status', 'pending')->count(),
            'followups_completed' => DB::table('lead_followups')->where('status', 'completed')->count(),
            'pipelines_total' => DB::table('lead_pipelines')->count(),
            'stages_total' => DB::table('lead_pipeline_stages')->count(),
            'activities_total' => DB::table('lead_activities')->count(),
            'assignments_total' => DB::table('lead_assignments')->count(),
        ];

        $leads = null;
        $followups = null;
        $pipelines = null;
        $activities = null;
        $assignments = null;

        if ($tab === 'leads') {
            $query = DB::table('leads')
                ->leftJoin('businesses', 'businesses.id', '=', 'leads.business_id')
                ->leftJoin('branches', 'branches.id', '=', 'leads.branch_id')
                ->leftJoin('lead_pipelines', 'lead_pipelines.id', '=', 'leads.pipeline_id')
                ->leftJoin('lead_pipeline_stages', 'lead_pipeline_stages.id', '=', 'leads.stage_id')
                ->leftJoin('lead_sources', 'lead_sources.id', '=', 'leads.source_id')
                ->leftJoin('users as assigned_user', 'assigned_user.id', '=', 'leads.assigned_to')
                ->whereNull('leads.deleted_at');

            if ($q !== '') {
                $query->where(function ($w) use ($q) {
                    $w->where('leads.first_name', 'like', "%{$q}%")
                      ->orWhere('leads.last_name', 'like', "%{$q}%")
                      ->orWhere('leads.email', 'like', "%{$q}%")
                      ->orWhere('leads.mobile', 'like', "%{$q}%")
                      ->orWhere('leads.company_name', 'like', "%{$q}%")
                      ->orWhere('leads.public_id', 'like', "%{$q}%")
                      ->orWhere('businesses.name', 'like', "%{$q}%")
                      ->orWhere('branches.name', 'like', "%{$q}%");
                });
            }

            if ($status !== '' && $status !== 'all') {
                if ($status === 'converted') {
                    $query->whereNotNull('leads.converted_at');
                } elseif ($status === 'lost') {
                    $query->whereNotNull('leads.lost_at');
                } elseif ($status === 'active') {
                    $query->whereNull('leads.converted_at')->whereNull('leads.lost_at');
                }
            }

            if ($priority !== '' && $priority !== 'all') {
                $query->where('leads.priority', strtoupper($priority));
            }

            $leads = $query->select([
                'leads.*',
                'businesses.name as business_name',
                'businesses.public_id as business_public_id',
                'branches.name as branch_name',
                'branches.public_id as branch_public_id',
                'lead_pipelines.name as pipeline_name',
                'lead_pipeline_stages.name as stage_name',
                'lead_pipeline_stages.color as stage_color',
                'lead_sources.name as source_name',
                'assigned_user.name as assigned_user_name',
                'assigned_user.email as assigned_user_email',
            ])
            ->latest('leads.created_at')
            ->paginate(25)
            ->withQueryString();
        } elseif ($tab === 'followups') {
            $query = DB::table('lead_followups')
                ->leftJoin('leads', 'leads.id', '=', 'lead_followups.lead_id')
                ->leftJoin('businesses', 'businesses.id', '=', 'lead_followups.business_id')
                ->leftJoin('branches', 'branches.id', '=', 'lead_followups.branch_id')
                ->leftJoin('users as assigned_user', 'assigned_user.id', '=', 'lead_followups.assigned_to')
                ->leftJoin('users as creator', 'creator.id', '=', 'lead_followups.created_by');

            if ($q !== '') {
                $query->where(function ($w) use ($q) {
                    $w->where('leads.first_name', 'like', "%{$q}%")
                      ->orWhere('leads.last_name', 'like', "%{$q}%")
                      ->orWhere('leads.mobile', 'like', "%{$q}%")
                      ->orWhere('businesses.name', 'like', "%{$q}%")
                      ->orWhere('assigned_user.name', 'like', "%{$q}%")
                      ->orWhere('lead_followups.notes', 'like', "%{$q}%");
                });
            }

            if ($status !== '' && $status !== 'all') {
                $query->where('lead_followups.status', $status);
            }

            $followups = $query->select([
                'lead_followups.*',
                'leads.public_id as lead_public_id',
                'leads.first_name as lead_first_name',
                'leads.last_name as lead_last_name',
                'leads.mobile as lead_mobile',
                'leads.mobile_country_code as lead_mobile_code',
                'businesses.name as business_name',
                'businesses.public_id as business_public_id',
                'branches.name as branch_name',
                'assigned_user.name as assigned_user_name',
                'assigned_user.email as assigned_user_email',
                'creator.name as creator_name',
            ])
            ->orderByDesc('lead_followups.scheduled_at')
            ->paginate(25)
            ->withQueryString();
        } elseif ($tab === 'pipelines') {
            $pipelinesList = DB::table('lead_pipelines')
                ->leftJoin('businesses', 'businesses.id', '=', 'lead_pipelines.business_id')
                ->leftJoin('branches', 'branches.id', '=', 'lead_pipelines.branch_id')
                ->select([
                    'lead_pipelines.*',
                    'businesses.name as business_name',
                    'businesses.public_id as business_public_id',
                    'branches.name as branch_name',
                ])
                ->orderBy('lead_pipelines.business_id')
                ->orderBy('lead_pipelines.id')
                ->get();

            $pipelineIds = $pipelinesList->pluck('id')->all();
            $stages = DB::table('lead_pipeline_stages')
                ->whereIn('pipeline_id', $pipelineIds)
                ->orderBy('sort_order')
                ->get()
                ->groupBy('pipeline_id');

            $stageLeadCounts = DB::table('leads')
                ->whereNull('deleted_at')
                ->whereIn('pipeline_id', $pipelineIds)
                ->select('stage_id', DB::raw('count(*) as count'))
                ->groupBy('stage_id')
                ->pluck('count', 'stage_id')
                ->all();

            $pipelineLeadCounts = DB::table('leads')
                ->whereNull('deleted_at')
                ->whereIn('pipeline_id', $pipelineIds)
                ->select('pipeline_id', DB::raw('count(*) as count'))
                ->groupBy('pipeline_id')
                ->pluck('count', 'pipeline_id')
                ->all();

            $pipelines = $pipelinesList->map(function ($pipe) use ($stages, $stageLeadCounts, $pipelineLeadCounts) {
                $pipeStages = $stages->get($pipe->id, collect())->map(function ($stg) use ($stageLeadCounts) {
                    $stg->leads_count = $stageLeadCounts[$stg->id] ?? 0;
                    return $stg;
                });
                $pipe->stages = $pipeStages;
                $pipe->total_leads = $pipelineLeadCounts[$pipe->id] ?? 0;
                return $pipe;
            });
        } elseif ($tab === 'activities') {
            $query = DB::table('lead_activities')
                ->leftJoin('leads', 'leads.id', '=', 'lead_activities.lead_id')
                ->leftJoin('businesses', 'businesses.id', '=', 'lead_activities.business_id')
                ->leftJoin('branches', 'branches.id', '=', 'lead_activities.branch_id')
                ->leftJoin('users as actor', 'actor.id', '=', 'lead_activities.actor_user_id');

            if ($q !== '') {
                $query->where(function ($w) use ($q) {
                    $w->where('leads.first_name', 'like', "%{$q}%")
                      ->orWhere('leads.last_name', 'like', "%{$q}%")
                      ->orWhere('businesses.name', 'like', "%{$q}%")
                      ->orWhere('actor.name', 'like', "%{$q}%")
                      ->orWhere('lead_activities.subject', 'like', "%{$q}%")
                      ->orWhere('lead_activities.description', 'like', "%{$q}%");
                });
            }

            if ($status !== '' && $status !== 'all') {
                $query->where('lead_activities.activity_type', $status);
            }

            $activities = $query->select([
                'lead_activities.*',
                'leads.public_id as lead_public_id',
                'leads.first_name as lead_first_name',
                'leads.last_name as lead_last_name',
                'leads.mobile as lead_mobile',
                'businesses.name as business_name',
                'businesses.public_id as business_public_id',
                'branches.name as branch_name',
                'actor.name as actor_name',
                'actor.email as actor_email',
            ])
            ->orderByDesc('lead_activities.activity_at')
            ->paginate(30)
            ->withQueryString();
        } elseif ($tab === 'assignments') {
            $query = DB::table('lead_assignments')
                ->leftJoin('leads', 'leads.id', '=', 'lead_assignments.lead_id')
                ->leftJoin('businesses', 'businesses.id', '=', 'lead_assignments.business_id')
                ->leftJoin('branches', 'branches.id', '=', 'lead_assignments.branch_id')
                ->leftJoin('users as from_user', 'from_user.id', '=', 'lead_assignments.assigned_from')
                ->leftJoin('users as to_user', 'to_user.id', '=', 'lead_assignments.assigned_to')
                ->leftJoin('users as assigner', 'assigner.id', '=', 'lead_assignments.assigned_by');

            if ($q !== '') {
                $query->where(function ($w) use ($q) {
                    $w->where('leads.first_name', 'like', "%{$q}%")
                      ->orWhere('leads.last_name', 'like', "%{$q}%")
                      ->orWhere('businesses.name', 'like', "%{$q}%")
                      ->orWhere('to_user.name', 'like', "%{$q}%")
                      ->orWhere('from_user.name', 'like', "%{$q}%");
                });
            }

            $assignments = $query->select([
                'lead_assignments.*',
                'leads.public_id as lead_public_id',
                'leads.first_name as lead_first_name',
                'leads.last_name as lead_last_name',
                'businesses.name as business_name',
                'businesses.public_id as business_public_id',
                'branches.name as branch_name',
                'from_user.name as from_user_name',
                'to_user.name as to_user_name',
                'assigner.name as assigner_name',
            ])
            ->orderByDesc('lead_assignments.assigned_at')
            ->paginate(30)
            ->withQueryString();
        }

        return view('admin-panel.leads.index', compact(
            'tab', 'leads', 'followups', 'pipelines', 'activities', 'assignments',
            'q', 'status', 'priority', 'stats'
        ));
    }

    public function show(string $id)
    {
        $lead = DB::table('leads')
            ->leftJoin('businesses', 'businesses.id', '=', 'leads.business_id')
            ->leftJoin('branches', 'branches.id', '=', 'leads.branch_id')
            ->leftJoin('lead_pipelines', 'lead_pipelines.id', '=', 'leads.pipeline_id')
            ->leftJoin('lead_pipeline_stages', 'lead_pipeline_stages.id', '=', 'leads.stage_id')
            ->leftJoin('lead_sources', 'lead_sources.id', '=', 'leads.source_id')
            ->leftJoin('users as assigned_user', 'assigned_user.id', '=', 'leads.assigned_to')
            ->leftJoin('users as creator_user', 'creator_user.id', '=', 'leads.created_by')
            ->where(is_numeric($id) ? 'leads.id' : 'leads.public_id', $id)
            ->whereNull('leads.deleted_at')
            ->select([
                'leads.*',
                'businesses.name as business_name',
                'businesses.public_id as business_public_id',
                'businesses.email as business_email',
                'businesses.phone as business_phone',
                'branches.name as branch_name',
                'branches.public_id as branch_public_id',
                'branches.code as branch_code',
                'lead_pipelines.name as pipeline_name',
                'lead_pipeline_stages.name as stage_name',
                'lead_pipeline_stages.color as stage_color',
                'lead_sources.name as source_name',
                'assigned_user.name as assigned_user_name',
                'assigned_user.email as assigned_user_email',
                'creator_user.name as creator_user_name',
            ])
            ->first();

        abort_unless($lead, 404);

        // Dynamic Followups for this lead
        $followups = DB::table('lead_followups')
            ->leftJoin('users as assigned_user', 'assigned_user.id', '=', 'lead_followups.assigned_to')
            ->leftJoin('users as creator', 'creator.id', '=', 'lead_followups.created_by')
            ->where('lead_followups.lead_id', $lead->id)
            ->select('lead_followups.*', 'assigned_user.name as assigned_user_name', 'creator.name as creator_name')
            ->orderByDesc('lead_followups.scheduled_at')
            ->get();

        // Dynamic Activities for this lead
        $activities = DB::table('lead_activities')
            ->leftJoin('users as actor', 'actor.id', '=', 'lead_activities.actor_user_id')
            ->where('lead_activities.lead_id', $lead->id)
            ->select('lead_activities.*', 'actor.name as actor_name', 'actor.email as actor_email')
            ->orderByDesc('lead_activities.activity_at')
            ->get();

        // Dynamic Assignments for this lead
        $assignments = DB::table('lead_assignments')
            ->leftJoin('users as from_user', 'from_user.id', '=', 'lead_assignments.assigned_from')
            ->leftJoin('users as to_user', 'to_user.id', '=', 'lead_assignments.assigned_to')
            ->leftJoin('users as assigner', 'assigner.id', '=', 'lead_assignments.assigned_by')
            ->where('lead_assignments.lead_id', $lead->id)
            ->select('lead_assignments.*', 'from_user.name as from_user_name', 'to_user.name as to_user_name', 'assigner.name as assigner_name')
            ->orderByDesc('lead_assignments.assigned_at')
            ->get();

        // Dynamic Remarks / Notes for this lead
        $remarks = DB::table('lead_remarks')
            ->leftJoin('users', 'users.id', '=', 'lead_remarks.user_id')
            ->where('lead_remarks.lead_id', $lead->id)
            ->whereNull('lead_remarks.deleted_at')
            ->select('lead_remarks.*', 'users.name as user_name')
            ->orderByDesc('lead_remarks.created_at')
            ->get();

        // Pipeline stages for visual progression tracker
        $pipelineStages = collect();
        if ($lead->pipeline_id) {
            $pipelineStages = DB::table('lead_pipeline_stages')
                ->where('pipeline_id', $lead->pipeline_id)
                ->orderBy('sort_order')
                ->get();
        }

        // Dynamic Conversation and WhatsApp Chat Messages for this lead
        $conversation = DB::table('whatsapp_conversations')
            ->where('lead_id', $lead->id)
            ->first();

        if (!$conversation && !empty($lead->mobile)) {
            $conversation = DB::table('whatsapp_conversations')
                ->leftJoin('whatsapp_contacts', 'whatsapp_contacts.id', '=', 'whatsapp_conversations.whatsapp_contact_id')
                ->where(function ($q) use ($lead) {
                    $q->where('whatsapp_contacts.lead_id', $lead->id)
                      ->orWhere('whatsapp_contacts.mobile', $lead->mobile)
                      ->orWhere('whatsapp_contacts.wa_id', 'like', "%{$lead->mobile}%");
                })
                ->select('whatsapp_conversations.*')
                ->first();
        }

        $chatMessages = collect();
        if ($conversation) {
            $chatMessages = DB::table('whatsapp_messages')
                ->where('conversation_id', $conversation->id)
                ->orderBy('created_at', 'asc')
                ->get();
        }

        // Lead Tags
        $tags = collect();
        if (Schema::hasTable('lead_tag') && Schema::hasTable('lead_tags')) {
            $tags = DB::table('lead_tag')
                ->join('lead_tags', 'lead_tags.id', '=', 'lead_tag.tag_id')
                ->where('lead_tag.lead_id', $lead->id)
                ->select('lead_tags.*')
                ->get();
        }

        // Custom Fields
        $customFields = collect();
        if (Schema::hasTable('lead_custom_field_values') && Schema::hasTable('lead_custom_fields')) {
            $customFields = DB::table('lead_custom_field_values')
                ->join('lead_custom_fields', 'lead_custom_fields.id', '=', 'lead_custom_field_values.custom_field_id')
                ->where('lead_custom_field_values.lead_id', $lead->id)
                ->select('lead_custom_fields.name as field_name', 'lead_custom_fields.field_type', 'lead_custom_field_values.*')
                ->get();
        }

        // Fetch any AI analyses associated with this lead
        $aiAnalysis = Schema::hasTable('ai_lead_analyses')
            ? DB::table('ai_lead_analyses')->where('lead_id', $lead->id)->latest('id')->first()
            : null;

        // Fetch recent AI generations for this lead
        $aiGenerations = DB::table('ai_generations')
            ->where('lead_id', $lead->id)
            ->latest('created_at')
            ->limit(10)
            ->get();

        return view('admin-panel.leads.show', compact(
            'lead',
            'followups',
            'activities',
            'assignments',
            'remarks',
            'pipelineStages',
            'aiAnalysis',
            'aiGenerations',
            'conversation',
            'chatMessages',
            'tags',
            'customFields'
        ));
    }

    public function storeRemark(Request $request, string $id)
    {
        $lead = DB::table('leads')
            ->where(is_numeric($id) ? 'id' : 'public_id', $id)
            ->whereNull('deleted_at')
            ->first();

        abort_unless($lead, 404);

        $validated = $request->validate([
            'remark' => 'required|string|max:5000',
            'is_pinned' => 'nullable|boolean',
            'visibility' => 'nullable|string|in:internal,public,private',
        ]);

        $userId = auth()->id() ?? 1;

        DB::table('lead_remarks')->insert([
            'business_id' => $lead->business_id,
            'lead_id' => $lead->id,
            'user_id' => $userId,
            'remark' => $validated['remark'],
            'is_pinned' => !empty($request->input('is_pinned')) ? 1 : 0,
            'visibility' => $validated['visibility'] ?? 'internal',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        if (Schema::hasTable('lead_activities')) {
            DB::table('lead_activities')->insert([
                'public_id' => (string) \Illuminate\Support\Str::ulid(),
                'business_id' => $lead->business_id,
                'branch_id' => $lead->branch_id,
                'lead_id' => $lead->id,
                'activity_type' => 'remark_added',
                'subject' => 'Team Remark Added',
                'description' => \Illuminate\Support\Str::limit($validated['remark'], 200),
                'actor_user_id' => $userId,
                'activity_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        return redirect()->to(route('platform-admin.leads.show', $lead->public_id) . '#remarks')
            ->with('success', 'Remark added successfully.');
    }
}

