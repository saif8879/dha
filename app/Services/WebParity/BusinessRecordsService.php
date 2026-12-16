<?php

namespace App\Services\WebParity;

use App\Services\Auth\WebTenantAccessService;
use App\Services\Crm\LeadVisibility;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Feedback, re-engagement, lead setup, brand and activity lists of the business panel. They show only what
 * is saved for this business, and say so when a feature cannot be used yet.
 */
class BusinessRecordsService
{
    use ListsSavedRecords;

    private const JOBS = ['ai_image_generation' => 'AI image', 'ai_video_generation' => 'AI video', 'product_training' => 'Product training session'];

    private const DAYS = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];

    public function __construct(private readonly WebTenantAccessService $access, private readonly WorkspaceReportService $reports, private readonly LeadVisibility $leads) {}

    public function brandKits(int $businessId): View
    {
        $rows = DB::table('brand_kits')->where('business_id', $businessId)->orderByRaw("CASE WHEN is_default = '1' THEN 0 ELSE 1 END")->orderByDesc('id')
            ->select('id', 'name', 'primary_color', 'secondary_color', 'accent_color', 'font_heading', 'font_body', 'tone_of_voice', 'is_default')->paginate(20)
            ->through(function ($row) {
                $row->colours = implode(', ', array_filter([$row->primary_color, $row->secondary_color, $row->accent_color])) ?: null;
                $row->fonts = implode(', ', array_unique(array_filter([$row->font_heading, $row->font_body]))) ?: null;
                $row->tone_of_voice = filled($row->tone_of_voice) ? Str::limit($row->tone_of_voice, 80) : null;
                $row->is_default = (string) $row->is_default === '1' ? 'Used by AI' : 'Not in use';

                return $row;
            });

        return $this->page('Brand Kits', 'Logo, colours and style of your brand.', $rows,
            ['name' => 'Brand kit', 'colours' => 'Colours', 'fonts' => 'Fonts', 'tone_of_voice' => 'Tone', 'is_default' => 'Use'],
            ['Create brand kit' => route('admin.ai-content.create-edit-brand-kit')], 'AI images use the logo, colours and tone of the kit marked "Used by AI".',
            ['name' => 'admin.ai-content.create-edit-brand-kit', 'key' => 'id', 'label' => 'Edit']);
    }

    public function feedbackForms(): View
    {
        $context = $this->customerAccess();
        $answers = DB::table('feedback_requests')->join('feedback_responses', 'feedback_responses.feedback_request_id', '=', 'feedback_requests.id')
            ->where('feedback_requests.business_id', $context->business_id)->whereIn('feedback_requests.customer_id', $this->reports->customers($context)->select('id'))
            ->groupBy('feedback_requests.feedback_form_id')->selectRaw('feedback_requests.feedback_form_id, COUNT(feedback_responses.id) as total, AVG(feedback_responses.rating) as average')->get()->keyBy('feedback_form_id');
        $rows = DB::table('feedback_forms')->where('business_id', $context->business_id)->orderByDesc('id')->select('id', 'name', 'trigger_type', 'is_active')->paginate(20)
            ->through(function ($row) use ($answers) {
                $row->responses = (int) ($answers[$row->id]->total ?? 0);
                $row->average = isset($answers[$row->id]->average) ? round((float) $answers[$row->id]->average, 1) : 'No ratings yet';

                return $this->labels($this->onOff($row), ['trigger_type']);
            });

        return $this->page('Feedback Forms', 'Feedback forms saved for this business.', $rows,
            ['name' => 'Form', 'trigger_type' => 'Sent after', 'responses' => 'Answers', 'average' => 'Average rating', 'is_active' => 'Setting'],
            ['Feedback requests' => route('admin.feedback-re-engagement.feedback-requests'), 'NPS results' => route('admin.feedback-re-engagement.nps-sentiment-dashboard')],
            'Feedback forms cannot be created or sent from the website yet.');
    }

    public function feedbackRequests(): View
    {
        $context = $this->customerAccess();
        $rows = DB::table('feedback_requests')->join('customers', 'customers.id', '=', 'feedback_requests.customer_id')
            ->leftJoin('feedback_forms', 'feedback_forms.id', '=', 'feedback_requests.feedback_form_id')->leftJoin('feedback_responses', 'feedback_responses.feedback_request_id', '=', 'feedback_requests.id')
            ->where('feedback_requests.business_id', $context->business_id)->whereIn('feedback_requests.customer_id', $this->reports->customers($context)->select('id'))->orderByDesc('feedback_requests.id')
            ->select('feedback_requests.id', 'customers.first_name', 'customers.last_name', 'feedback_forms.name as form_name', 'feedback_requests.channel', 'feedback_requests.sent_at', 'feedback_requests.status', 'feedback_responses.id as response_id', 'feedback_responses.rating')->paginate(20)
            ->through(function ($row) {
                $row->customer = trim($row->first_name.' '.$row->last_name);
                $row->rating = $row->rating !== null ? (float) $row->rating : ($row->response_id ? 'No rating given' : 'No answer yet');

                return $this->labels($this->dates($row, ['sent_at']), ['channel', 'status']);
            });

        return $this->page('Feedback Requests', 'Customers who were asked for feedback.', $rows,
            ['customer' => 'Customer', 'form_name' => 'Form', 'channel' => 'Channel', 'sent_at' => 'Sent', 'status' => 'Status', 'rating' => 'Rating'],
            ['Feedback forms' => route('admin.feedback-re-engagement.feedback-forms')], null,
            ['name' => 'admin.feedback-re-engagement.feedback-response-details', 'key' => 'response_id', 'label' => 'View answer']);
    }

    /** One answer, for a customer the signed-in member may see. */
    public function feedbackResponse(int|string $id): object
    {
        $context = $this->customerAccess();
        $row = DB::table('feedback_responses')->join('feedback_requests', 'feedback_requests.id', '=', 'feedback_responses.feedback_request_id')
            ->join('customers', 'customers.id', '=', 'feedback_requests.customer_id')->leftJoin('feedback_forms', 'feedback_forms.id', '=', 'feedback_requests.feedback_form_id')
            ->where('feedback_requests.business_id', $context->business_id)->whereIn('feedback_requests.customer_id', $this->reports->customers($context)->select('id'))
            ->where('feedback_responses.id', (int) $id)
            ->first(['feedback_responses.rating', 'feedback_responses.nps_score', 'feedback_responses.comment', 'feedback_responses.sentiment', 'feedback_responses.response_data', 'feedback_responses.submitted_at',
                'feedback_forms.name as form_name', 'customers.id as customer_id', 'customers.first_name', 'customers.last_name', 'customers.mobile_country_code', 'customers.mobile']);
        abort_unless($row, 404);
        $row->customer = trim($row->first_name.' '.$row->last_name);
        $row->answers = collect((array) json_decode((string) $row->response_data, true))->filter(fn ($value) => is_scalar($value) && filled($value));

        return $this->labels($this->dates($row, ['submitted_at']), ['sentiment']);
    }

    public function reengagementScores(): View
    {
        $context = $this->customerAccess();
        $rows = DB::table('reengagement_scores')->join('customers', 'customers.id', '=', 'reengagement_scores.customer_id')
            ->where('reengagement_scores.business_id', $context->business_id)->whereIn('reengagement_scores.customer_id', $this->reports->customers($context)->select('id'))->orderByDesc('reengagement_scores.id')
            ->select('reengagement_scores.id', 'reengagement_scores.customer_id', 'customers.first_name', 'customers.last_name', 'customers.last_interaction_at', 'reengagement_scores.segment', 'reengagement_scores.score', 'reengagement_scores.calculated_at')->paginate(20)
            ->through(function ($row) {
                $row->customer = trim($row->first_name.' '.$row->last_name);
                $row->score = round((float) $row->score, 2);

                return $this->labels($this->dates($row, ['last_interaction_at', 'calculated_at']), ['segment']);
            });

        return $this->page('Re-engagement Scores', 'Scores saved for your customers.', $rows,
            ['customer' => 'Customer', 'last_interaction_at' => 'Last contact', 'segment' => 'Group', 'score' => 'Score', 'calculated_at' => 'Scored on'],
            ['Inactive customers' => route('admin.feedback-re-engagement.customer-re-engagement-segments')], 'Dhanode does not score customers yet.',
            ['name' => 'admin.customers.customer-details', 'key' => 'customer_id', 'label' => 'Open customer']);
    }

    public function inactiveCustomers(): View
    {
        $context = $this->customerAccess();
        $services = DB::table('customer_services')->where('business_id', $context->business_id)->groupBy('customer_id')->selectRaw('customer_id, MAX(COALESCE(completed_at, started_at, created_at)) as last_at');
        $chats = DB::table('whatsapp_conversations')->join('leads', 'leads.id', '=', 'whatsapp_conversations.lead_id')->where('leads.business_id', $context->business_id)->whereNotNull('leads.customer_id')
            ->groupBy('leads.customer_id')->selectRaw('leads.customer_id, MAX(whatsapp_conversations.last_message_at) as last_at');
        $customers = DB::table('customers')->whereIn('customers.id', $this->reports->customers($context)->select('id'))
            ->leftJoinSub($services, 'services', 'services.customer_id', '=', 'customers.id')->leftJoinSub($chats, 'chats', 'chats.customer_id', '=', 'customers.id');
        $total = (clone $customers)->count();
        $activeSince = fn (int $days) => (clone $customers)->where(function ($query) use ($days) {
            foreach (['customers.created_at', 'customers.last_interaction_at', 'services.last_at', 'chats.last_at'] as $column) {
                $query->orWhere($column, '>=', now()->subDays($days));
            }
        })->count();
        [$month, $two, $three] = [$activeSince(30), $activeSince(60), $activeSince(90)];
        $rows = collect(['In the last 30 days' => $month, '30 to 60 days ago' => $two - $month, '60 to 90 days ago' => $three - $two, 'More than 90 days ago' => $total - $three])
            ->map(fn ($count, $group) => (object) ['group' => $group, 'customers' => $count])->values();

        return $this->page('Inactive Customers', 'Your customers, grouped by when you last dealt with them.', $total ? $rows : collect(),
            ['group' => 'Last activity', 'customers' => 'Customers'],
            ['Customer directory' => route('admin.customers.customer-list'), 'Bulk WhatsApp' => route('admin.whatsapp.msgking')],
            'Last activity is the newest of: date added, last contact, last service and last WhatsApp message.');
    }

    public function reengagementCampaigns(): View
    {
        $context = $this->customerAccess();
        $rows = $this->inBranch(DB::table('reengagement_campaigns')->where('business_id', $context->business_id), 'branch_id')->orderByDesc('id')
            ->select('id', 'name', 'status', 'scheduled_at', 'completed_at', 'created_at')->paginate(20)
            ->through(fn ($row) => $this->labels($this->dates($row, ['scheduled_at', 'completed_at', 'created_at']), ['status']));

        return $this->page('Re-engagement Campaigns', 'Campaigns saved to win back inactive customers.', $rows,
            ['name' => 'Campaign', 'status' => 'Status', 'created_at' => 'Saved on', 'scheduled_at' => 'Planned for', 'completed_at' => 'Finished'],
            ['Inactive customers' => route('admin.feedback-re-engagement.customer-re-engagement-segments'), 'Bulk WhatsApp' => route('admin.whatsapp.msgking')],
            'Re-engagement campaigns cannot be created or sent here yet. To message customers now, use Bulk WhatsApp.');
    }

    public function campaignCustomers(): View
    {
        $context = $this->customerAccess();
        $rows = DB::table('reengagement_campaign_customers')->join('customers', 'customers.id', '=', 'reengagement_campaign_customers.customer_id')
            ->whereIn('reengagement_campaign_customers.customer_id', $this->reports->customers($context)->select('id'))->orderByDesc('reengagement_campaign_customers.id')
            ->select('reengagement_campaign_customers.id', 'customers.first_name', 'customers.last_name', 'reengagement_campaign_customers.status', 'reengagement_campaign_customers.sent_at', 'reengagement_campaign_customers.responded_at', 'reengagement_campaign_customers.converted_lead_id')->paginate(20)
            ->through(function ($row) {
                $row->customer = trim($row->first_name.' '.$row->last_name);
                $row->converted = $row->converted_lead_id ? 'Yes' : 'No';

                return $this->labels($this->dates($row, ['sent_at', 'responded_at']), ['status']);
            });

        return $this->page('Campaign Customers', 'Customers included in your re-engagement campaigns.', $rows,
            ['customer' => 'Customer', 'status' => 'Status', 'sent_at' => 'Sent', 'responded_at' => 'Replied', 'converted' => 'Became a lead again'],
            ['Re-engagement campaigns' => route('admin.feedback-re-engagement.re-engagement-campaigns')]);
    }

    public function greetings(): View
    {
        $context = $this->customerAccess();
        $rows = $this->inBranch(DB::table('greeting_automations')->where('business_id', $context->business_id), 'branch_id')->orderByDesc('id')
            ->select('id', 'name', 'event_type', 'send_time', 'days_before', 'is_active')->paginate(20)
            ->through(function ($row) {
                $row->send_time = $this->time($row->send_time);
                $row->days_before = (int) $row->days_before === 0 ? 'On the day' : $row->days_before.' days before';

                return $this->labels($this->onOff($row), ['event_type']);
            });

        return $this->page('Greeting Automations', 'Greeting rules saved for this business.', $rows,
            ['name' => 'Rule', 'event_type' => 'Occasion', 'days_before' => 'Day', 'send_time' => 'Time', 'is_active' => 'Setting'],
            [], 'Saved greeting rules do not send messages yet, and rules cannot be added here.');
    }

    public function customFields(int $businessId): View
    {
        $rows = DB::table('lead_custom_fields')->where('business_id', $businessId)->orderBy('sort_order')->orderBy('id')->select('id', 'name', 'field_type', 'is_required', 'status')->paginate(20)
            ->through(function ($row) {
                $row->is_required = $row->is_required ? 'Yes' : 'No';

                return $this->labels($row, ['field_type', 'status']);
            });

        return $this->page('Custom Lead Fields', 'Extra details saved on your leads.', $rows,
            ['name' => 'Field', 'field_type' => 'Type', 'is_required' => 'Required', 'status' => 'Status'],
            ['Open Leads CRM' => route('admin.leads.lead-list')], 'Custom fields cannot be added or changed here yet.');
    }

    public function leadTags(Request $request, int $businessId): View
    {
        $rows = DB::table('lead_tags')->where('business_id', $businessId)->orderBy('name')->select('id', 'name', 'created_at')->paginate(20);
        // Counts only the leads this person can open in Leads CRM.
        $totals = $this->leads->apply(DB::table('leads')->join('lead_tag', 'lead_tag.lead_id', '=', 'leads.id')->whereNull('leads.deleted_at')->whereIn('lead_tag.tag_id', $rows->pluck('id')), $request, $businessId)
            ->groupBy('lead_tag.tag_id')->selectRaw('lead_tag.tag_id, COUNT(*) as total')->pluck('total', 'tag_id');
        $rows->through(function ($row) use ($totals) {
            $row->leads = (int) ($totals[$row->id] ?? 0);

            return $this->dates($row, ['created_at']);
        });

        return $this->page('Lead Tags', 'Tags used to group your leads.', $rows, ['name' => 'Tag', 'leads' => 'Leads', 'created_at' => 'Added on'],
            ['Open Leads CRM' => route('admin.leads.lead-list')], 'Tags cannot be added or changed here yet.');
    }

    public function leadImports(Request $request, int $businessId): View
    {
        $manager = $this->leads->context($request, $businessId)['manager'];
        $rows = $this->inBranch(DB::table('lead_imports')->where('business_id', $businessId), 'branch_id')->when(! $manager, fn ($q) => $q->where('uploaded_by', $request->user()->id))->orderByDesc('id')
            ->select('id', 'original_filename', 'column_mapping', 'total_rows', 'status', 'created_at')->paginate(20)
            ->through(function ($row) {
                $row->columns = collect((array) json_decode((string) $row->column_mapping, true))->filter(fn ($value) => is_string($value) && $value !== '')
                    ->map(fn ($value, $key) => is_int($key) ? $value : "$key → $value")->implode(', ') ?: null;

                return $this->labels($this->dates($row, ['created_at']), ['status']);
            });

        return $this->page('Lead Import', 'Lead files saved for this business.', $rows,
            ['original_filename' => 'File', 'columns' => 'Columns', 'total_rows' => 'Rows', 'status' => 'Status', 'created_at' => 'Added on'],
            ['Add a lead' => route('admin.leads.create-lead'), 'Import customers' => route('admin.customers.customer-import-export')],
            'Leads cannot be imported from a file yet. Add them one at a time, or import a customer list from a CSV file.');
    }

    public function auditLogs(int $businessId): View
    {
        $rows = DB::table('audit_logs')->leftJoin('users', 'users.id', '=', 'audit_logs.user_id')
            ->leftJoin('business_user', fn ($join) => $join->on('business_user.user_id', '=', 'audit_logs.user_id')->where('business_user.business_id', $businessId))
            ->where('audit_logs.business_id', $businessId)->orderByDesc('audit_logs.id')
            ->select('audit_logs.id', 'audit_logs.created_at', 'audit_logs.user_id', 'users.name as user_name', 'business_user.id as membership', 'audit_logs.event', 'audit_logs.auditable_type', 'audit_logs.auditable_id', 'audit_logs.ip_address')->paginate(15)
            ->through(function ($row) {
                // Dhanode staff are shown as a team, without a name or address.
                $row->person = $row->membership ? $row->user_name : ($row->user_id ? 'Dhanode team' : 'System');
                $row->ip_address = $row->membership ? $row->ip_address : null;
                $row->event = Str::ucfirst(str_replace(['.', '_'], ' ', (string) $row->event));
                $row->record = filled($row->auditable_type) ? trim(Str::headline(class_basename($row->auditable_type)).' '.$row->auditable_id) : null;

                return $this->dates($row, ['created_at']);
            });

        return $this->page('Activity Log', 'Important changes made in this business.', $rows,
            ['created_at' => 'When', 'person' => 'Who', 'event' => 'What', 'record' => 'Record', 'ip_address' => 'IP address'], [],
            'Customer changes, credit orders, lead and data exports, and account deletion requests are recorded. Other actions are not recorded yet.');
    }

    public function scheduledJobs(int $businessId): View
    {
        $cancellation = app(\App\Services\AI\ScheduledGenerationCancellation::class);
        $rows = DB::table('scheduled_jobs')->where('business_id', $businessId)->orderByDesc('id')->select('id', 'business_id', 'job_type', 'scheduled_at', 'completed_at', 'status', 'payload')->paginate(20)
            ->through(function ($row) use ($cancellation) {
                // Cancelling before it runs gives the credits back (Refund and Cancellation Policy, section 4).
                $row->cancel_id = $cancellation->allowed($row, (int) auth()->id()) ? $row->id : null;
                unset($row->payload);
                $row->job_type = self::JOBS[$row->job_type] ?? $row->job_type;

                return $this->labels($this->dates($row, ['scheduled_at', 'completed_at']), in_array($row->job_type, self::JOBS, true) ? ['status'] : ['status', 'job_type']);
            });

        return $this->page('Scheduled Work', 'AI images, AI videos and training sessions planned for this business.', $rows,
            ['job_type' => 'Work', 'scheduled_at' => 'Planned for', 'status' => 'Status', 'completed_at' => 'Finished'],
            ['Image studio' => route('admin.ai-content.image-generation'), 'Video studio' => route('admin.ai-content.video-generation')],
            'Cancel a planned image or video before it runs, and its credits go back to your wallet at once.', null,
            ['name' => 'admin.integrations-system.scheduled-jobs.cancel', 'key' => 'cancel_id', 'label' => 'Cancel', 'confirm' => 'Cancel this planned work? Its credits go back to your wallet.']);
    }

    public function schedules(int $businessId): View
    {
        $rows = $this->inBranch(DB::table('employee_schedules')->join('users', 'users.id', '=', 'employee_schedules.user_id')->leftJoin('branches', 'branches.id', '=', 'employee_schedules.branch_id')
            ->where('employee_schedules.business_id', $businessId), 'employee_schedules.branch_id')->orderBy('users.name')->orderBy('employee_schedules.id')
            ->get(['employee_schedules.*', 'users.name as employee', 'branches.name as branch'])
            ->groupBy(fn ($row) => $row->user_id.'-'.$row->branch_id)->map(function ($days) {
                $line = ['employee' => $days[0]->employee, 'branch' => $days[0]->branch];
                foreach (self::DAYS as $number => $name) {
                    $day = $days->firstWhere('day_of_week', $number);
                    $line[$name] = ! $day ? 'Not set' : ($day->is_working_day && $day->shift_start && $day->shift_end ? $this->time($day->shift_start).' – '.$this->time($day->shift_end) : ($day->is_working_day ? 'Working' : 'Off'));
                }

                return (object) $line;
            })->values();

        return $this->page('Employee Schedules', 'Weekly working hours of your team.', $rows, ['employee' => 'Employee', 'branch' => 'Branch'] + array_combine(self::DAYS, self::DAYS),
            ['Business working hours' => route('admin.business-setup.business-working-hours')], 'Employee shifts cannot be added here yet.');
    }

    private function customerAccess(): object
    {
        return $this->access->authorize(auth()->user(), 'customers.view');
    }

    private function onOff(object $row): object
    {
        $row->is_active = filter_var($row->is_active, FILTER_VALIDATE_BOOLEAN) ? 'On' : 'Off';

        return $row;
    }

    private function time(?string $time): ?string
    {
        return filled($time) ? Carbon::parse($time)->format('h:i A') : null;
    }
}
