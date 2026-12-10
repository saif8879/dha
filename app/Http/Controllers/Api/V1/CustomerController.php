<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\StoreCustomerRequest;
use App\Services\Api\ApiEndpointService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

class CustomerController extends Controller
{
    public function __construct(private readonly ApiEndpointService $endpoints) {}

    public function getBusinessesCustomers(Request $request): Response
    {
        if (! $request->boolean('directory')) {
            return $this->endpoints->execute($request, 128);
        }

        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:190'],
            'segment' => ['nullable', Rule::in(['all', 'vip', 'active', 'at_risk'])],
            'page' => ['nullable', 'integer', 'min:1'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);
        $business = $request->attributes->get('business');
        $branch = $request->attributes->get('branch');
        $this->syncWonLeadsToCustomers($business->id, $branch?->id);
        $page = (int) ($validated['page'] ?? 1);
        $limit = (int) ($validated['limit'] ?? 30);
        $segment = (string) ($validated['segment'] ?? 'all');

        $scope = DB::table('customers as customers')
            ->where('customers.business_id', $business->id)
            ->whereNull('customers.deleted_at');
        if ($branch) {
            $scope->where('customers.primary_branch_id', $branch->id);
        }

        $summaryScope = clone $scope;
        $summaryIds = (clone $summaryScope)->pluck('customers.id');
        $summary = [
            'total_customers' => $summaryIds->count(),
            'total_revenue_minor' => $summaryIds->isEmpty()
                ? 0
                : (int) DB::table('customer_services')
                    ->where('business_id', $business->id)
                    ->whereIn('customer_id', $summaryIds)
                    ->where(function ($query): void {
                        $query->whereNotNull('completed_at')->orWhere('status', 'completed');
                    })
                    ->sum('amount_minor'),
            'vip_customers' => $this->segmentScope(clone $summaryScope, 'vip')->count(),
            'active_customers' => $this->segmentScope(clone $summaryScope, 'active')->count(),
            'at_risk_customers' => $this->segmentScope(clone $summaryScope, 'at_risk')->count(),
        ];

        $search = trim((string) ($validated['search'] ?? ''));
        if ($search !== '') {
            $scope->where(function ($query) use ($search): void {
                $like = '%'.mb_strtolower($search).'%';
                $query->whereRaw('LOWER(customers.first_name) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(COALESCE(customers.last_name, ?)) LIKE ?', ['', $like])
                    ->orWhereRaw('LOWER(COALESCE(customers.email, ?)) LIKE ?', ['', $like])
                    ->orWhere('customers.mobile', 'like', '%'.$search.'%');
            });
        }
        $scope = $this->segmentScope($scope, $segment);
        $total = (clone $scope)->count();
        $rows = $scope
            ->orderByRaw('customers.last_interaction_at IS NULL')
            ->orderByDesc('customers.last_interaction_at')
            ->orderByDesc('customers.id')
            ->offset(($page - 1) * $limit)
            ->limit($limit)
            ->get(['customers.*']);
        $customerIds = $rows->pluck('id');

        $serviceStats = $customerIds->isEmpty() ? collect() : DB::table('customer_services')
            ->where('business_id', $business->id)
            ->whereIn('customer_id', $customerIds)
            ->groupBy('customer_id')
            ->get([
                'customer_id',
                DB::raw("SUM(CASE WHEN completed_at IS NOT NULL OR status = 'completed' THEN 1 ELSE 0 END) as completed_services"),
                DB::raw("SUM(CASE WHEN completed_at IS NOT NULL OR status = 'completed' THEN COALESCE(amount_minor, 0) ELSE 0 END) as total_spent_minor"),
            ])->keyBy('customer_id');
        $feedbackStats = $customerIds->isEmpty() ? collect() : DB::table('feedback_requests')
            ->join('feedback_responses', 'feedback_responses.feedback_request_id', '=', 'feedback_requests.id')
            ->where('feedback_requests.business_id', $business->id)
            ->whereIn('feedback_requests.customer_id', $customerIds)
            ->groupBy('feedback_requests.customer_id')
            ->get([
                'feedback_requests.customer_id',
                DB::raw('AVG(feedback_responses.rating) as average_rating'),
                DB::raw('COUNT(feedback_responses.id) as feedback_count'),
            ])->keyBy('customer_id');
        $conversations = collect();
        if ($customerIds->isNotEmpty()) {
            DB::table('whatsapp_conversations')
                ->where('business_id', $business->id)
                ->whereIn('customer_id', $customerIds)
                ->orderByDesc('last_message_at')
                ->orderByDesc('id')
                ->get(['customer_id', 'public_id'])
                ->each(function (object $conversation) use ($conversations): void {
                    if (! $conversations->has($conversation->customer_id)) {
                        $conversations->put($conversation->customer_id, $conversation->public_id);
                    }
                });
        }
        $scores = $customerIds->isEmpty() ? collect() : DB::table('reengagement_scores')
            ->where('business_id', $business->id)
            ->whereIn('customer_id', $customerIds)
            ->orderByDesc('id')
            ->get(['customer_id', 'segment'])
            ->unique('customer_id')
            ->keyBy('customer_id');

        $items = $rows->map(function (object $customer) use ($serviceStats, $feedbackStats, $conversations, $scores): array {
            $service = $serviceStats->get($customer->id);
            $feedback = $feedbackStats->get($customer->id);
            $scoreSegment = $scores->get($customer->id)?->segment;
            $metadata = is_string($customer->metadata ?? null)
                ? (json_decode($customer->metadata, true) ?: [])
                : ((array) ($customer->metadata ?? []));

            return array_merge($this->safe($customer), [
                'name' => trim($customer->first_name.' '.($customer->last_name ?? '')),
                'company' => $metadata['company'] ?? $metadata['company_name'] ?? null,
                'segment' => $this->customerSegment($customer, $scoreSegment),
                'completed_services' => (int) ($service->completed_services ?? 0),
                'total_spent_minor' => (int) ($service->total_spent_minor ?? 0),
                'average_rating' => $feedback?->average_rating === null ? null : round((float) $feedback->average_rating, 1),
                'feedback_count' => (int) ($feedback->feedback_count ?? 0),
                'conversation_public_id' => $conversations->get($customer->id),
            ]);
        })->values();

        return ApiResponse::success([
            'items' => $items,
            'summary' => $summary,
            'pagination' => [
                'page' => $page,
                'limit' => $limit,
                'total' => $total,
                'last_page' => max(1, (int) ceil($total / $limit)),
            ],
        ], 'Customer directory loaded');
    }

    public function createBusinessesCustomers(StoreCustomerRequest $request): Response
    {
        return $this->endpoints->execute($request, 129);
    }

    public function getBusinessesCustomers2(Request $request): Response
    {
        $business = $request->attributes->get('business');
        $customer = DB::table('customers')
            ->leftJoin('customer_sources', 'customer_sources.id', '=', 'customers.source_id')
            ->leftJoin('languages', 'languages.id', '=', 'customers.preferred_language_id')
            ->where('customers.business_id', $business->id)
            ->where('customers.public_id', (string) $request->route('customer'))
            ->whereNull('customers.deleted_at')
            ->first([
                'customers.*',
                'customer_sources.name as source_name',
                'languages.code as preferred_language_code',
                'languages.name as preferred_language_name',
            ]);

        abort_unless($customer, 404, 'Customer not found');

        $conversation = DB::table('whatsapp_conversations')
            ->where('business_id', $business->id)
            ->where('customer_id', $customer->id)
            ->latest('last_message_at')
            ->latest('id')
            ->first(['public_id', 'status', 'handling_mode', 'ai_enabled', 'last_message_at']);

        return ApiResponse::success([
            'customer' => $this->safe($customer),
            'conversation' => $conversation,
            'preferences' => DB::table('customer_preferences')->where('customer_id', $customer->id)->first(),
            'consents' => DB::table('customer_consents')->where('business_id', $business->id)->where('customer_id', $customer->id)->latest('id')->get(),
            'special_dates' => DB::table('customer_special_dates')->where('customer_id', $customer->id)->where('is_active', true)->orderBy('event_date')->get(),
            'services' => DB::table('customer_services')->where('business_id', $business->id)->where('customer_id', $customer->id)->latest('id')->get(),
            'feedback' => DB::table('feedback_requests')
                ->leftJoin('feedback_responses', 'feedback_responses.feedback_request_id', '=', 'feedback_requests.id')
                ->where('feedback_requests.business_id', $business->id)
                ->where('feedback_requests.customer_id', $customer->id)
                ->latest('feedback_requests.id')
                ->get([
                    'feedback_requests.public_id',
                    'feedback_requests.channel',
                    'feedback_requests.status',
                    'feedback_requests.sent_at',
                    'feedback_requests.completed_at',
                    'feedback_responses.rating',
                    'feedback_responses.nps_score',
                    'feedback_responses.sentiment',
                    'feedback_responses.comment',
                ]),
        ], 'Customer profile loaded');
    }

    public function updateBusinessesCustomers(Request $request): Response
    {
        return $this->endpoints->execute($request, 131);
    }

    public function updateBusinessesCustomersPreferences(Request $request): Response
    {
        return $this->endpoints->execute($request, 132);
    }

    public function createBusinessesCustomersConsents(Request $request): Response
    {
        return $this->endpoints->execute($request, 133);
    }

    public function createBusinessesFeedbackRequests(Request $request): Response
    {
        return $this->endpoints->execute($request, 134);
    }

    public function getFeedback(Request $request): Response
    {
        return $this->endpoints->execute($request, 135);
    }

    public function createFeedback(Request $request): Response
    {
        return $this->endpoints->execute($request, 136);
    }

    public function getBusinessesFeedbackAnalysis(Request $request): Response
    {
        return $this->endpoints->execute($request, 137);
    }

    public function getBusinessesCustomerSegments(Request $request): Response
    {
        return $this->endpoints->execute($request, 138);
    }

    public function getBusinessesReengagementEligibleCustomers(Request $request): Response
    {
        return $this->endpoints->execute($request, 139);
    }

    private function safe(object $row): array
    {
        return collect((array) $row)
            ->reject(fn ($value, string $key): bool => $key === 'id' || (str_ends_with($key, '_id') && ! str_ends_with($key, 'public_id')))
            ->all();
    }

    private function syncWonLeadsToCustomers(int $businessId, ?int $branchId): void
    {
        $leads = DB::table('leads as leads')
            ->leftJoin('lead_statuses as statuses', 'statuses.id', '=', 'leads.status_id')
            ->where('leads.business_id', $businessId)
            ->whereNull('leads.deleted_at')
            ->whereNull('leads.customer_id')
            ->where(function ($query): void {
                $query->where('statuses.category', 'won')->orWhereNotNull('leads.converted_at');
            })
            ->when($branchId, fn ($query) => $query->where('leads.branch_id', $branchId))
            ->orderByDesc('leads.converted_at')
            ->orderByDesc('leads.id')
            ->limit(50)
            ->get(['leads.*']);

        foreach ($leads as $lead) {
            DB::transaction(function () use ($businessId, $lead): void {
                $customer = null;
                if (filled($lead->mobile)) {
                    $customer = DB::table('customers')
                        ->where('business_id', $businessId)
                        ->whereNull('deleted_at')
                        ->where('mobile', $lead->mobile)
                        ->when(filled($lead->mobile_country_code), fn ($query) => $query->where('mobile_country_code', $lead->mobile_country_code))
                        ->first();
                }
                if (! $customer && filled($lead->email)) {
                    $customer = DB::table('customers')
                        ->where('business_id', $businessId)
                        ->whereNull('deleted_at')
                        ->where('email', $lead->email)
                        ->first();
                }
                $customerId = $customer?->id;
                if (! $customerId) {
                    $customerId = DB::table('customers')->insertGetId([
                        'public_id' => (string) Str::ulid(),
                        'business_id' => $businessId,
                        'primary_branch_id' => $lead->branch_id,
                        'first_name' => $lead->first_name,
                        'last_name' => $lead->last_name,
                        'email' => $lead->email,
                        'mobile_country_code' => $lead->mobile_country_code,
                        'mobile' => $lead->mobile ?: '',
                        'source_id' => $lead->source_id,
                        'lifecycle_status' => 'active',
                        'engagement_score' => max((float) ($lead->final_score ?? 0), (float) ($lead->ai_score ?? 0)),
                        'whatsapp_opt_in' => filled($lead->mobile),
                        'last_interaction_at' => $lead->converted_at ?: now(),
                        'metadata' => json_encode(['converted_from_lead_id' => $lead->public_id, 'company_name' => $lead->company_name, 'requirement' => $lead->requirement], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
                DB::table('leads')->where('id', $lead->id)->update(['customer_id' => $customerId, 'updated_at' => now()]);
                DB::table('whatsapp_contacts')->where('business_id', $businessId)->where('lead_id', $lead->id)->update(['customer_id' => $customerId, 'updated_at' => now()]);
                DB::table('whatsapp_conversations')->where('business_id', $businessId)->where('lead_id', $lead->id)->update(['customer_id' => $customerId, 'updated_at' => now()]);
                if (! DB::table('customer_services')->where('business_id', $businessId)->where('lead_id', $lead->id)->exists()) {
                    DB::table('customer_services')->insert([
                        'business_id' => $businessId,
                        'branch_id' => $lead->branch_id,
                        'customer_id' => $customerId,
                        'lead_id' => $lead->id,
                        'service_name' => Str::limit($lead->requirement ?: $lead->company_name ?: 'Won deal', 190, ''),
                        'amount_minor' => $lead->budget_max_minor,
                        'currency' => $lead->currency ?: 'INR',
                        'started_at' => $lead->created_at,
                        'completed_at' => $lead->converted_at ?: now(),
                        'status' => 'completed',
                        'assigned_employee_id' => $lead->assigned_to,
                        'metadata' => json_encode(['converted_from_lead_id' => $lead->public_id], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            });
        }
    }
    private function segmentScope($query, string $segment)
    {
        if ($segment === 'vip') {
            return $query->where(function ($query): void {
                $query->where('customers.engagement_score', '>=', 80)
                    ->orWhereExists(function ($scores): void {
                        $scores->selectRaw('1')->from('reengagement_scores')
                            ->whereColumn('reengagement_scores.customer_id', 'customers.id')
                            ->whereIn(DB::raw('LOWER(reengagement_scores.segment)'), ['vip', 'high_value', 'high value']);
                    });
            });
        }
        if ($segment === 'active') {
            return $query->whereRaw('LOWER(customers.lifecycle_status) = ?', ['active']);
        }
        if ($segment === 'at_risk') {
            return $query->where(function ($query): void {
                $query->whereIn(DB::raw('LOWER(customers.lifecycle_status)'), ['at_risk', 'at risk', 'churn_risk'])
                    ->orWhereExists(function ($scores): void {
                        $scores->selectRaw('1')->from('reengagement_scores')
                            ->whereColumn('reengagement_scores.customer_id', 'customers.id')
                            ->whereIn(DB::raw('LOWER(reengagement_scores.segment)'), ['at_risk', 'at risk', 'churn_risk']);
                    });
            });
        }

        return $query;
    }

    private function customerSegment(object $customer, ?string $scoreSegment): string
    {
        $normalized = strtolower(trim((string) $scoreSegment));
        if (in_array($normalized, ['at_risk', 'at risk', 'churn_risk'], true)
            || in_array(strtolower((string) $customer->lifecycle_status), ['at_risk', 'at risk', 'churn_risk'], true)) {
            return 'at_risk';
        }
        if (in_array($normalized, ['vip', 'high_value', 'high value'], true)
            || (float) $customer->engagement_score >= 80) {
            return 'vip';
        }

        return strtolower((string) $customer->lifecycle_status) === 'active' ? 'active' : 'standard';
    }
}
