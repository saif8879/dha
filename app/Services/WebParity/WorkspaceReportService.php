<?php

namespace App\Services\WebParity;

use App\Services\Auth\WebTenantAccessService;
use App\Support\IndiaTime;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** Read models for legacy report screens that previously displayed demo records. */
class WorkspaceReportService
{
    public function show(string $key)
    {
        $definitions = [
            'availability' => ['employee_availability', 'Employee Availability', 'employees.view', ['user_id' => 'Employee ID', 'status' => 'Availability', 'available_from' => 'From', 'available_until' => 'Until', 'updated_at' => 'Updated']],
            'performance' => ['employee_performance_daily', 'Employee Performance', 'analytics.view', ['user_id' => 'Employee ID', 'performance_date' => 'Date', 'leads_assigned' => 'Assigned leads', 'leads_contacted' => 'Contacted', 'leads_converted' => 'Converted', 'response_time_seconds' => 'Response time (s)', 'followups_completed' => 'Follow-ups completed', 'performance_score' => 'Score']],
            'ratings' => ['employee_ratings', 'Employee Ratings', 'employees.view', ['employee_user_id' => 'Employee ID', 'rating' => 'Rating', 'comment' => 'Comment', 'source' => 'Source', 'created_at' => 'Received']],
            'projects' => ['content_projects', 'Content Planner', 'content.view', ['title' => 'Project', 'content_type' => 'Type', 'status' => 'Status', 'created_at' => 'Created']],
            'assignment' => ['leads', 'Lead Assignment', 'leads.view', ['first_name' => 'First name', 'last_name' => 'Last name', 'mobile' => 'Mobile', 'assigned_to' => 'Assigned employee ID', 'created_at' => 'Created']],
            'rules' => ['lead_assignment_rules', 'Lead Assignment Rules', 'leads.view', ['name' => 'Rule', 'strategy' => 'Strategy', 'assignment_type' => 'Type', 'priority' => 'Priority', 'is_active' => 'Active', 'updated_at' => 'Updated']],
            'followups' => ['lead_followups', 'Follow-up Calendar', 'leads.view', ['lead_id' => 'Lead ID', 'assigned_to' => 'Employee ID', 'followup_type' => 'Type', 'scheduled_at' => 'Scheduled · IST', 'status' => 'Status', 'completed_at' => 'Completed · IST', 'notes' => 'Notes']],
            'imports' => ['lead_imports', 'Lead Import Results', 'leads.view', ['original_filename' => 'File', 'file_name' => 'File', 'status' => 'Status', 'total_rows' => 'Total rows', 'imported_rows' => 'Imported', 'success_rows' => 'Successful', 'failed_rows' => 'Failed', 'duplicate_rows' => 'Duplicates', 'created_at' => 'Created']],
            'lost' => ['leads', 'Lost Lead Reasons', 'leads.view', ['first_name' => 'First name', 'last_name' => 'Last name', 'lost_reason_id' => 'Reason ID', 'lost_at' => 'Lost at', 'updated_at' => 'Updated']],
            'scheduled' => ['scheduled_customer_messages', 'Scheduled Customer Messages', 'customers.view', ['customer_id' => 'Customer ID', 'channel' => 'Channel', 'message_type' => 'Type', 'scheduled_at' => 'Scheduled · IST', 'status' => 'Status', 'sent_at' => 'Sent · IST']],
            'documents' => ['knowledge_documents', 'Document Processing Status', 'ai_training.view', ['title' => 'Document', 'language_code' => 'Language', 'approval_status' => 'Approval', 'version' => 'Version', 'approved_at' => 'Approved', 'updated_at' => 'Updated']],
            'analysis' => ['ai_lead_analyses', 'AI Lead Analysis', 'leads.view', ['lead_id' => 'Lead ID', 'temperature' => 'Temperature', 'score' => 'Score', 'intent' => 'Intent', 'sentiment' => 'Sentiment', 'recommended_action' => 'Recommended action', 'created_at' => 'Analysed']],
            'ads' => ['ad_insights_daily', 'FB & Insta Ads results', 'analytics.view', ['campaign_id' => 'Campaign ID', 'insight_date' => 'Date', 'impressions' => 'Impressions', 'clicks' => 'Clicks', 'leads' => 'Leads', 'spend_minor' => 'Spend (minor units)', 'currency' => 'Currency']],
            'media' => ['whatsapp_messages', 'WhatsApp Media & Attachments', 'whatsapp.view', ['conversation_id' => 'Conversation ID', 'message_type' => 'Media type', 'direction' => 'Direction', 'status' => 'Status', 'created_at' => 'Created']],
        ];
        if ($key === 'nps') {
            return $this->nps();
        }
        if ($key === 'segments') {
            return $this->segments();
        }
        abort_unless(isset($definitions[$key]), 404);
        [$table,$title,$permission,$fields] = $definitions[$key];
        $context = app(WebTenantAccessService::class)->authorize(auth()->user(), $permission);
        $schema = Schema::getColumnListing($table);
        $query = DB::table($table)->where('business_id', $context->business_id);
        if (in_array('deleted_at', $schema, true)) {
            $query->whereNull('deleted_at');
        }
        if (in_array('branch_id', $schema, true) && $context->branch_id) {
            $query->where('branch_id', $context->branch_id);
        }
        if (! $context->is_owner) {
            $branches = DB::table('branch_user')->where('business_user_id', $context->membership_id)->pluck('branch_id');
            if (in_array('branch_id', $schema, true) && $branches->isNotEmpty()) {
                $query->whereIn('branch_id', $branches);
            }
            foreach (['employee_user_id', 'user_id', 'assigned_to', 'created_by', 'uploaded_by'] as $ownerColumn) {
                if (in_array($ownerColumn, $schema, true)) {
                    $query->where($ownerColumn, auth()->id());
                    break;
                }
            }
        }
        if ($key === 'lost') {
            $query->whereNotNull('lost_at');
        }
        if ($key === 'scheduled') {
            $query->whereIn('customer_id', $this->customers($context)->select('id'));
        }
        if ($key === 'ads') {
            $campaigns = DB::table('ad_campaigns')->where('business_id', $context->business_id)
                ->when($context->branch_id, fn ($q) => $q->where('branch_id', $context->branch_id))
                ->when(! $context->is_owner, fn ($q) => $q->where('created_by', auth()->id()));
            if (! $context->is_owner && $branches->isNotEmpty()) {
                $campaigns->whereIn('branch_id', $branches);
            }
            $query->whereIn('campaign_id', $campaigns->select('id'));
        }
        if ($key === 'media') {
            $conversations = DB::table('whatsapp_conversations')->where('business_id', $context->business_id)
                ->when($context->branch_id, fn ($q) => $q->where('branch_id', $context->branch_id))
                ->when(! $context->is_owner, fn ($q) => $q->where('assigned_to', auth()->id()));
            $query->whereIn('conversation_id', $conversations->select('id'))->whereIn('message_type', ['image', 'video', 'audio', 'document', 'sticker']);
        }
        if ($key === 'analysis') {
            $leads = DB::table('leads')->where('business_id', $context->business_id)->whereNull('deleted_at')
                ->when($context->branch_id, fn ($q) => $q->where('branch_id', $context->branch_id))
                ->when(! $context->is_owner, fn ($q) => $q->where('assigned_to', auth()->id()));
            $query->whereIn('lead_id', $leads->select('id'));
        }
        $columns = array_intersect_key($fields, array_flip($schema));
        $metrics = ['Total records' => (clone $query)->count()];
        if (in_array('status', $schema, true)) {
            foreach ((clone $query)->selectRaw('status, COUNT(*) as total')->groupBy('status')->limit(6)->get() as $status) {
                $metrics[ucfirst($status->status ?: 'Unspecified')] = $status->total;
            }
        }
        if ($key === 'ratings') {
            $average = (clone $query)->avg('rating');
            $metrics['Average recorded rating'] = $average === null ? 'No ratings yet' : round($average, 2);
        }
        if ($key === 'followups') {
            $metrics['Due today'] = (clone $query)->whereDate('scheduled_at', today())->count();
            $metrics['Overdue'] = (clone $query)->whereIn('status', ['open', 'pending'])->where('scheduled_at', '<', now())->count();
        }
        $links = match ($key) {
            'assignment' => ['Open Leads CRM' => route('admin.leads.lead-list'), 'Assignment rules' => route('admin.leads.assignment-rules')],
            'followups','lost','rules','imports','analysis' => ['Open Leads CRM' => route('admin.leads.lead-list')],
            'media' => ['Upload / manage in inbox' => route('admin.whatsapp.whatsapp-inbox')],
            'projects' => ['AI Images' => route('admin.ai-content.image-generation'), 'AI Videos' => route('admin.ai-content.video-generation')],
            'segments','scheduled' => ['Customer directory' => route('admin.customers.customer-list')],
            default => [],
        };
        $rowRoute = in_array($key, ['assignment', 'followups', 'lost', 'analysis'], true)
            ? ['name' => 'admin.leads.lead-details', 'key' => in_array($key, ['assignment', 'lost'], true) ? 'id' : 'lead_id', 'label' => 'Open lead'] : null;

        $rows = $query->select(array_unique(['id', ...array_keys($columns)]))->orderByDesc('id')->paginate(20);
        if ($key === 'projects') {
            $this->projectResults($rows->getCollection());
            $columns = array_slice($columns, 0, 3) + ['result' => 'Result'] + $columns;
            $metrics = collect($metrics)->mapWithKeys(fn ($total, $label) => [$label === 'Total records' ? 'All projects' : Str::ucfirst(str_replace('_', ' ', $label)) => $total])->all();
        }
        foreach ($rows as $row) {
            foreach (array_keys($columns) as $field) {
                if (str_ends_with($field, '_at') && filled($row->$field)) {
                    $row->$field = IndiaTime::show($row->$field);
                }
            }
        }

        return view('admin.live-records', ['reportRowRoute' => $rowRoute, 'reportTitle' => $title, 'reportColumns' => $columns, 'reportRows' => $rows,
            'reportMetrics' => $metrics, 'reportLinks' => $links,
            // Content Planner speaks to the business owner; the other reports keep their note.
            'reportSubtitle' => $key === 'projects' ? 'Every image and video you asked the AI to make, and what came out of it' : null,
            'reportNote' => $key === 'projects' ? null : 'Only saved records are shown. An empty report means no records have been recorded in this scope; no sample data, inferred health score or invented trend is used.']);
    }

    /** Says what each content project produced, so a finished project without a library file is explained. */
    private function projectResults(Collection $projects): void
    {
        $ids = $projects->pluck('id');
        $assets = DB::table('generated_assets')->whereIn('content_project_id', $ids)->get(['content_project_id', 'status', 'file_path'])->groupBy('content_project_id');
        $references = DB::table('content_projects')->whereIn('id', $ids)->whereIn('purpose', ['video_reference_upload', 'video_reference'])->pluck('id')->flip();
        foreach ($projects as $project) {
            $files = $assets->get($project->id, collect());
            $ready = $files->where('status', 'ready');
            $saved = $ready->filter(fn ($file) => str_starts_with((string) $file->file_path, 'http') || ($file->file_path && Storage::disk('public')->exists($file->file_path)));
            $project->result = match (true) {
                $references->has($project->id) => 'Uploaded reference photo for a video. It is not shown in the Library.',
                $saved->isNotEmpty() => $saved->count().' '.Str::plural('file', $saved->count()).' in the Library',
                $ready->isNotEmpty() => 'The file is missing on the server. Generate it again.',
                $files->contains('status', 'processing') => 'Being generated',
                $files->isNotEmpty() => 'Generation failed. No file was saved.',
                default => 'Prompt only. No image or video was generated yet.',
            };
            $project->status = Str::ucfirst(str_replace('_', ' ', (string) $project->status)) ?: null;
        }
    }

    private function nps()
    {
        $context = app(WebTenantAccessService::class)->authorize(auth()->user(), 'customers.view');
        $requests = DB::table('feedback_requests')->where('business_id', $context->business_id);
        $customers = $this->customers($context);
        $requests->whereIn('customer_id', $customers->select('id'));
        $base = DB::table('feedback_responses')->whereIn('feedback_request_id', $requests->select('id'));
        $valid = (clone $base)->whereBetween('nps_score', [0, 10]);
        $count = (clone $valid)->count();
        $promoters = (clone $valid)->where('nps_score', '>=', 9)->count();
        $detractors = (clone $valid)->where('nps_score', '<=', 6)->count();

        return view('admin.live-records', ['reportTitle' => 'NPS & Sentiment Dashboard',
            'reportMetrics' => ['NPS responses' => $count, 'Net promoter score' => $count ? round(($promoters - $detractors) / $count * 100, 1) : 'No responses yet', 'Promoters' => $promoters, 'Detractors' => $detractors],
            'reportRows' => $base->select('id', 'nps_score', 'rating', 'sentiment', 'submitted_at')->latest('id')->paginate(20),
            'reportColumns' => ['nps_score' => 'NPS score', 'rating' => 'Rating', 'sentiment' => 'Sentiment', 'submitted_at' => 'Submitted'],
            'reportNote' => 'NPS is calculated only from recorded scores between 0 and 10.']);
    }

    /** The customers the signed-in member may see. */
    public function customers(object $context)
    {
        $query = DB::table('customers')->where('business_id', $context->business_id)->whereNull('deleted_at')
            ->when($context->branch_id, fn ($q) => $q->where('primary_branch_id', $context->branch_id));
        if (! $context->is_owner) {
            $branches = DB::table('branch_user')->where('business_user_id', $context->membership_id)->pluck('branch_id');
            if ($branches->isNotEmpty()) {
                $query->whereIn('primary_branch_id', $branches);
            }
            $query->whereIn('id', DB::table('leads')->where('business_id', $context->business_id)
                ->where('assigned_to', auth()->id())->whereNull('deleted_at')->whereNotNull('customer_id')->select('customer_id'));
        }

        return $query;
    }

    private function segments()
    {
        $context = app(WebTenantAccessService::class)->authorize(auth()->user(), 'customers.view');
        $base = $this->customers($context);
        $rows = (clone $base)->selectRaw('lifecycle_status, COUNT(*) as customer_count, SUM(CASE WHEN whatsapp_opt_in THEN 1 ELSE 0 END) as opted_in')
            ->groupBy('lifecycle_status')->orderBy('lifecycle_status')->paginate(20);

        return view('admin.live-records', ['reportTitle' => 'Customer Segments', 'reportRows' => $rows,
            'reportColumns' => ['lifecycle_status' => 'Lifecycle segment', 'customer_count' => 'Customers', 'opted_in' => 'WhatsApp opted in'],
            'reportMetrics' => ['Customers' => (clone $base)->count()],
            'reportLinks' => ['Customer directory' => route('admin.customers.customer-list')],
            'reportNote' => 'Segments are grouped from the saved customer lifecycle status for your current scope.']);
    }
}
