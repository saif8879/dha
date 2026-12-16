<?php

namespace App\Services\Api;

use App\Services\Crm\LeadVisibility;
use App\Services\Tenancy\PrimaryAddressWriter;
use App\Support\ApiResponse;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class ApiEndpointService
{
    private const IDEMPOTENT = [32, 35, 74, 76, 81, 83, 84, 85, 87, 89, 90, 93, 98, 100, 105, 109, 113, 118, 120, 121, 123, 126, 127, 134, 136, 141, 142, 143, 145, 150, 152, 154, 155, 159, 161, 162, 163, 165, 166, 167, 169, 174, 178, 182, 183, 185, 187, 188, 201, 204, 207, 217, 219];

    private const QUEUED = [32, 35, 85, 87, 89, 90, 93, 98, 99, 100, 105, 109, 113, 118, 120, 121, 123, 126, 127, 134, 142, 143, 150, 152, 154, 155, 161, 162, 165, 166, 167, 169, 174, 178, 182, 183, 185, 191, 201, 217, 219];

    private const WEBHOOKS = [93 => 'WHATSAPP_WEBHOOK_SECRET', 174 => 'META_WEBHOOK_SECRET', 185 => 'PAYMENT_WEBHOOK_SECRET'];

    // ------------------------------------------------------------------------------------
    // SECURITY HARDENING (audit fix). The rules below close holes where this generic engine
    // listed other businesses' rows, inserted rows nobody asked for, or let a client write
    // money/identity columns directly. Read SECURITY-AUDIT-REPORT before changing them.
    // ------------------------------------------------------------------------------------

    /** Public (no login) contract endpoints that may reach this engine. Anything else public is refused. */
    private const PUBLIC_ALLOWED = [46, 135, 136, 185];

    /** These endpoints only inserted junk rows before; there is no real feature behind them yet. */
    private const NOT_IMPLEMENTED = [63, 83, 84];

    /** Subscription changes must go through the payment flow, never through this engine. */
    // 187 and 188 (cancel and resume) are handled in BillingController with PlanChanges.
    private const BILLING_WRITES = [177];

    /** Tables this engine may never insert into or update (money, identity, access control). */
    private const WRITE_BLOCKED_TABLES = [
        'businesses', 'users', 'business_user', 'branch_user', 'roles', 'permissions', 'permission_role',
        'user_permission_overrides', 'business_role_permission_overrides', 'employee_invitations',
        'subscriptions', 'payments', 'orders', 'invoices', 'plans', 'credit_wallets', 'credit_transactions',
        'credit_orders', 'credit_reservations', 'audit_logs', 'api_refresh_tokens', 'personal_access_tokens',
        'otp_requests', 'user_sessions', 'data_exports', 'account_deletion_requests', 'feedback_responses',
        'social_accounts', 'whatsapp_accounts', 'ai_generations', 'generated_assets',
    ];

    /** The only tables this engine may delete from (each still scoped to the caller's business or user). */
    private const DELETE_ALLOWED_TABLES = ['leads', 'generated_assets', 'account_deletion_requests'];

    /** Columns a client may never set directly. They are filled by the server or not at all. */
    private const PROTECTED_COLUMNS = [
        'id', 'public_id', 'business_id', 'branch_id', 'created_by', 'updated_by',
        'deleted_at', 'created_at', 'updated_at',
    ];

    /** Child tables without business_id: [parent column, parent table that has business_id]. */
    private const TENANT_PARENTS = [
        'feedback_responses' => ['feedback_request_id', 'feedback_requests'],
        'content_prompts' => ['content_project_id', 'content_projects'],
        'customer_preferences' => ['customer_id', 'customers'],
        'branch_working_hours' => ['branch_id', 'branches'],
    ];

    /** Child tables reached without a business: [parent column, parent table that has user_id]. */
    private const OWNER_PARENTS = [
        'support_ticket_messages' => ['ticket_id', 'support_tickets'],
    ];

    /** Route parameter names that point at a differently named column. */
    private const PARAM_COLUMNS = [
        'website_scrape_results' => ['job' => 'scrape_job_id'],
    ];

    public function execute(Request $request, int $number)
    {
        $endpoint = config("api_contract.endpoints.$number");
        abort_unless($endpoint, 404);
        $this->authorizeContract($request, $number, $endpoint);
        if (isset(self::WEBHOOKS[$number])) {
            return $this->webhook($request, $number, self::WEBHOOKS[$number]);
        }
        if ($number === 46) {
            // The real acceptance flow is the web link in the invitation email
            // (EmployeeInvitationController). This API used to insert junk rows.
            return ApiResponse::error('Open the invitation link from your email to accept this invitation.', 'USE_INVITATION_LINK', 410);
        }
        if (in_array($number, [135, 136], true)) {
            return $this->publicFeedback($request, $number);
        }
        if (in_array($number, self::NOT_IMPLEMENTED, true)) {
            return ApiResponse::error('This action is not available yet.', 'NOT_IMPLEMENTED', 501);
        }
        if (in_array($number, self::BILLING_WRITES, true)) {
            return ApiResponse::error('Plan changes are done through checkout. Please contact support for cancellation or resume.', 'BILLING_ACTION_UNAVAILABLE', 409);
        }
        if (in_array($number, self::IDEMPOTENT, true)) {
            return $this->idempotent($request, fn () => $this->dispatch($request, $number, $endpoint));
        }

        return $this->dispatch($request, $number, $endpoint);
    }

    private function authorizeContract(Request $request, int $number, array $endpoint): void
    {
        if ($endpoint['public']) {
            abort_unless(in_array($number, self::PUBLIC_ALLOWED, true), 404);

            return;
        }
        abort_unless($request->user(), 401, 'Unauthenticated.');
        if ($number >= 226 && $number <= 230) {
            abort_unless($request->user()?->platform_role === 'super_admin', 403, 'Platform administrator access required.');
        }
        if (in_array($number, [221, 222, 223, 224, 225], true)) {
            $publicId = (string) $request->header('X-Business-Id');
            abort_if($publicId === '', 422, 'X-Business-Id header is required.');
            $business = DB::table('businesses')->where('public_id', $publicId)->whereNull('deleted_at')->first();
            abort_unless($business && DB::table('business_user')->where('business_id', $business->id)->where('user_id', $request->user()->id)->where('employment_status', 'active')->exists(), 403, 'Business access denied.');
            abort_if(($business->status ?? null) === 'suspended', 403, 'This business is suspended. Please contact Dhanode support.');
            $request->attributes->set('business', $business);
        }
    }

    private function dispatch(Request $request, int $number, array $endpoint)
    {
        if (in_array($number, self::QUEUED, true)) {
            return $this->queued($request, $number, $endpoint);
        }
        if ($number === 20) {
            return $this->businesses($request);
        }
        if ($number === 21) {
            return $this->createBusiness($request);
        }
        if ($number === 26) {
            // Profile completion is about the caller's own business only (it used to list every business).
            $business = $request->attributes->get('business');
            abort_unless($business, 404);

            return ApiResponse::success($this->safe(DB::table('businesses')->where('id', $business->id)->first()), $endpoint['purpose']);
        }
        if ($number === 64) {
            return $this->leadDashboard($request);
        }
        if (in_array($number, [221, 224, 225, 226], true)) {
            return $this->dashboard($request, $number);
        }
        if ($number === 228) {
            return $this->providerHealth();
        }

        return match ($request->method()) {
            'GET' => $this->read($request, $number, $endpoint),
            'POST' => $this->createOrAction($request, $number, $endpoint),
            'PUT','PATCH' => $this->update($request, $number, $endpoint),
            'DELETE' => $this->delete($request, $number, $endpoint),
            default => ApiResponse::error('Method unavailable', 'METHOD_NOT_ALLOWED', 405),
        };
    }

    private function businesses(Request $request)
    {
        $rows = DB::table('businesses')
            ->join('business_user', 'business_user.business_id', '=', 'businesses.id')
            ->leftJoin('business_categories', 'business_categories.id', '=', 'businesses.category_id')
            ->where('business_user.user_id', $request->user()->id)
            ->where('business_user.employment_status', 'active')
            ->where('businesses.status', 'active')
            ->whereNull('businesses.deleted_at')
            ->select([
                'businesses.*',
                'business_categories.name as category',
                'business_user.is_primary as is_default',
            ])
            ->selectSub(
                DB::table('branches')
                    ->selectRaw('count(*)')
                    ->whereColumn('branches.business_id', 'businesses.id')
                    ->whereNull('branches.deleted_at'),
                'branch_count'
            )
            ->selectSub(
                DB::table('business_user as members')
                    ->selectRaw('count(*)')
                    ->whereColumn('members.business_id', 'businesses.id')
                    ->where('members.employment_status', 'active'),
                'employee_count'
            )
            ->orderByDesc('business_user.is_primary')
            ->orderBy('businesses.name')
            ->paginate($this->limit($request));

        return $this->page($rows, 'Businesses loaded');
    }

    private function createBusiness(Request $request)
    {
        $website = trim((string) $request->input('website_url', ''));
        if ($website !== '' && ! preg_match('#^https?://#i', $website)) {
            $request->merge(['website_url' => 'https://'.preg_replace('#^www\\.#i', '', $website)]);
        }

        $d = $request->validate([
            'name' => 'required|string|max:190',
            'category_public_id' => 'required|string|exists:business_categories,public_id',
            'address' => 'nullable|string|max:255',
            'legal_name' => 'nullable|string|max:190',
            'description' => 'nullable|string|max:2000',
            'website_url' => 'nullable|url:http,https|max:500',
            'email' => 'nullable|email:rfc|max:190',
            'phone_country_code' => ['nullable', 'regex:/^\+[1-9]\d{0,3}$/', 'max:8'],
            'phone' => ['nullable', 'regex:/^[0-9]{8,15}$/', 'max:20'],
            'gst_number' => 'nullable|string|max:30',
            'registration_number' => 'nullable|string|max:100',
        ]);

        $address = $d['address'] ?? null;
        unset($d['address']);
        $d['gst_number'] = filled($d['gst_number'] ?? null)
            ? Str::upper(trim((string) $d['gst_number']))
            : null;
        $d['category_id'] = DB::table('business_categories')
            ->where('public_id', $d['category_public_id'])
            ->value('id');
        $d['default_language_id'] = DB::table('languages')->where('code', 'en')->value('id')
            ?? DB::table('languages')->orderBy('sort_order')->value('id');
        $d['timezone'] = 'Asia/Kolkata';
        $d['currency_code'] = 'INR';
        unset($d['category_public_id']);
        $existing = DB::table('businesses')
            ->where('owner_user_id', $request->user()->id)
            ->whereRaw('LOWER(name) = ?', [Str::lower($d['name'])])
            ->whereNull('deleted_at')
            ->first();
        if ($d['gst_number']) {
            $gstInUse = DB::table('businesses')->where('gst_number', $d['gst_number'])
                ->whereNull('deleted_at')
                ->when($existing, fn ($query) => $query->where('id', '!=', $existing->id))
                ->exists();
            abort_if($gstInUse, 422, 'GST number is already registered to another business.');
        }

        if ($existing) {
            $update = $d;
            $update['updated_at'] = now();
            DB::transaction(function () use ($existing, $update, $address) {
                DB::table('businesses')->where('id', $existing->id)->lockForUpdate()->first();
                DB::table('businesses')->where('id', $existing->id)->update($update);
                app(PrimaryAddressWriter::class)->save('business', $existing->id, $address);
            });

            return ApiResponse::success(
                $this->safe(DB::table('businesses')->where('id', $existing->id)->first()),
                'Existing business details updated'
            );
        }
        $row = DB::transaction(function () use ($request, $d, $address) {
            $id = DB::table('businesses')->insertGetId(array_merge($d, [
                'public_id' => (string) Str::ulid(),
                'owner_user_id' => $request->user()->id,
                'slug' => Str::slug($d['name']).'-'.Str::lower(Str::random(6)),
                'currency_code' => $d['currency_code'] ?? 'INR',
                'date_format' => 'd-m-Y',
                'status' => 'active',
                'created_by' => $request->user()->id,
                'created_at' => now(),
                'updated_at' => now(),
            ]));

            $role = DB::table('roles')
                ->whereNull('business_id')
                ->where('code', 'business_owner')
                ->first();

            DB::table('business_user')->insert([
                'business_id' => $id,
                'user_id' => $request->user()->id,
                'role_id' => $role->id,
                'employment_status' => 'active',
                'joined_at' => now(),
                'is_primary' => false,
                'created_by' => $request->user()->id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            app(PrimaryAddressWriter::class)->save('business', $id, $address);

            // Monthly Bundle: a business above the package limit is never blocked; the account goes to review.
            app(\App\Services\Billing\AccountLimits::class)->assertCanAdd((int) $id, 'businesses', 0);

            return DB::table('businesses')->where('id', $id)->first();
        });

        return ApiResponse::success($this->safe($row), 'Business created', 201);
    }

    private function read(Request $request, int $number, array $endpoint)
    {
        $table = $endpoint['table'];
        if (! $table || ! Schema::hasTable($table)) {
            return ApiResponse::success(['contract' => $endpoint['response'], 'items' => []], $endpoint['purpose']);
        }
        $query = DB::table($table);
        $this->scopeOrFail($request, $number, $query, $table);
        [$record, $parents, $hasParams] = $this->routeTarget($request, $query, $table);
        if ($record) {
            return ApiResponse::success($this->safe($record), $endpoint['purpose']);
        }
        // A route that names a record must never fall back to "list everything".
        abort_if($hasParams && $parents === [], 404, 'Resource not found.');
        foreach ($parents as $column => $id) {
            $query->where("$table.$column", $id);
        }
        $sort = Schema::hasColumn($table, 'created_at') ? 'created_at' : (Schema::hasColumn($table, 'sort_order') ? 'sort_order' : 'id');
        $rows = $query->orderByDesc("$table.$sort")->select("$table.*")->paginate($this->limit($request));

        return $this->page($rows, $endpoint['purpose']);
    }

    private function createOrAction(Request $request, int $number, array $endpoint)
    {
        $table = $endpoint['table'];
        if (! $table || ! Schema::hasTable($table)) {
            return ApiResponse::success(['accepted' => true, 'contract' => $endpoint['response']], $endpoint['purpose'], 202);
        }
        $query = DB::table($table);
        $this->scopeOrFail($request, $number, $query, $table);
        [$record, $parents, $hasParams] = $this->routeTarget($request, $query, $table);
        if ($record) {
            return ApiResponse::success(['resource' => $this->safe($record), 'action' => $endpoint['purpose']], $endpoint['purpose']);
        }
        // An action on a record that does not exist (or belongs to someone else) must not create a new row.
        abort_if($hasParams && $parents === [], 404, 'Resource not found.');

        return $this->insert($request, $table, $endpoint, $parents);
    }

    private function insert(Request $request, string $table, array $endpoint, array $parents = [])
    {
        abort_if(in_array($table, self::WRITE_BLOCKED_TABLES, true), 403, 'This record cannot be created here.');
        $columns = Schema::getColumnListing($table);
        $data = $this->writableData($request, $table, $columns);
        foreach ($parents as $column => $id) {
            $data[$column] = $id;
        }
        $business = $request->attributes->get('business');
        $branch = $request->attributes->get('branch');
        if ($business && in_array('business_id', $columns, true)) {
            $data['business_id'] = $business->id;
        }
        if ($branch && in_array('branch_id', $columns, true)) {
            $data['branch_id'] = $branch->id;
        }
        if (in_array('public_id', $columns, true)) {
            $data['public_id'] = (string) Str::ulid();
        }
        if (in_array('created_by', $columns, true)) {
            $data['created_by'] = $request->user()?->id;
        }
        if (in_array('created_at', $columns, true)) {
            $data['created_at'] = now();
        }
        if (in_array('updated_at', $columns, true)) {
            $data['updated_at'] = now();
        }
        $data = $this->applyTableRules($request, $table, $data, $parents);
        $this->assertReferencesInTenant($request, $table, $data, array_keys($parents));
        try {
            $id = DB::table($table)->insertGetId($data);
            if ($table === 'leads') {
                app(\App\Services\Crm\LeadNotificationService::class)->changed($id);
            }
            if ($table === 'support_ticket_messages') {
                \App\Services\Support\SupportDesk::customerWrote($data['ticket_id']);
            }
            $row = DB::table($table)->where('id', $id)->first();

            return ApiResponse::success($this->safe($row), $endpoint['purpose'], 201);
        } catch (QueryException $e) {
            report($e);

            return ApiResponse::error('Required domain fields are missing or invalid', 'DOMAIN_VALIDATION_ERROR', 422);
        }
    }

    private function update(Request $request, int $number, array $endpoint)
    {
        $table = $endpoint['table'];
        abort_unless($table && Schema::hasTable($table), 404);
        abort_if(in_array($table, self::WRITE_BLOCKED_TABLES, true), 403, 'This record cannot be changed here.');
        $query = DB::table($table);
        $this->scopeOrFail($request, $number, $query, $table);
        [$row] = $this->routeTarget($request, $query, $table);
        abort_unless($row, 404);
        $columns = Schema::getColumnListing($table);
        $data = $this->writableData($request, $table, $columns);
        $data = $this->applyTableRules($request, $table, $data, []);
        $this->assertReferencesInTenant($request, $table, $data, []);
        if (in_array('updated_by', $columns, true)) {
            $data['updated_by'] = $request->user()?->id;
        }
        if (in_array('updated_at', $columns, true)) {
            $data['updated_at'] = now();
        }
        try {
            DB::table($table)->where('id', $row->id)->update($data);
        } catch (QueryException $e) {
            report($e);

            return ApiResponse::error('Required domain fields are missing or invalid', 'DOMAIN_VALIDATION_ERROR', 422);
        }
        if ($table === 'leads') {
            app(\App\Services\Crm\LeadNotificationService::class)->changed($row->id, $row);
        }

        return ApiResponse::success($this->safe(DB::table($table)->where('id', $row->id)->first()), $endpoint['purpose']);
    }

    private function delete(Request $request, int $number, array $endpoint)
    {
        $table = $endpoint['table'];
        abort_unless($table && Schema::hasTable($table), 404);
        abort_unless(in_array($table, self::DELETE_ALLOWED_TABLES, true), 403, 'This record cannot be deleted here.');
        $query = DB::table($table);
        $this->scopeOrFail($request, $number, $query, $table);
        [$row] = $this->routeTarget($request, $query, $table);
        abort_unless($row, 404);
        if (Schema::hasColumn($table, 'deleted_at')) {
            DB::table($table)->where('id', $row->id)->update(['deleted_at' => now()]);
        } else {
            DB::table($table)->where('id', $row->id)->delete();
        }

        return response()->noContent();
    }

    /**
     * Public customer feedback link (/feedback/{token}). The token is matched only by its
     * SHA-256 hash and every response is tied to that one request. Before this fix the GET
     * listed every business's feedback requests and the POST let anyone insert any row.
     */
    private function publicFeedback(Request $request, int $number)
    {
        $token = (string) $request->route('token');
        abort_unless(strlen($token) >= 20 && strlen($token) <= 200, 404, 'Feedback link is invalid or expired.');
        $feedback = DB::table('feedback_requests')->where('token_hash', hash('sha256', $token))->first();
        abort_unless(
            $feedback && (! $feedback->expires_at || now()->lessThan($feedback->expires_at)),
            404,
            'Feedback link is invalid or expired.'
        );
        $alreadyAnswered = $feedback->completed_at
            || DB::table('feedback_responses')->where('feedback_request_id', $feedback->id)->exists();
        if ($number === 135) {
            return ApiResponse::success([
                'public_id' => $feedback->public_id,
                'business_name' => DB::table('businesses')->where('id', $feedback->business_id)->value('name'),
                'status' => $feedback->status,
                'expires_at' => $feedback->expires_at,
                'submitted' => (bool) $alreadyAnswered,
            ], 'Feedback request');
        }
        abort_if($alreadyAnswered, 409, 'Feedback has already been submitted for this link.');
        $data = $request->validate([
            'rating' => ['nullable', 'numeric', 'min:1', 'max:5'],
            'nps_score' => ['nullable', 'integer', 'min:0', 'max:10'],
            'comment' => ['nullable', 'string', 'max:2000'],
            'response_data' => ['nullable', 'array', 'max:50'],
        ]);
        abort_if(! isset($data['rating']) && ! isset($data['nps_score']) && blank($data['comment'] ?? null), 422, 'Please give a rating or a comment.');
        DB::transaction(function () use ($feedback, $data): void {
            $locked = DB::table('feedback_requests')->where('id', $feedback->id)->lockForUpdate()->first();
            abort_if($locked->completed_at || DB::table('feedback_responses')->where('feedback_request_id', $feedback->id)->exists(), 409, 'Feedback has already been submitted for this link.');
            DB::table('feedback_responses')->insert([
                'feedback_request_id' => $feedback->id,
                'rating' => $data['rating'] ?? null,
                'nps_score' => $data['nps_score'] ?? null,
                'response_data' => json_encode($data['response_data'] ?? []),
                'comment' => $data['comment'] ?? null,
                'submitted_at' => now()->toDateTimeString(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            DB::table('feedback_requests')->where('id', $feedback->id)->update(['completed_at' => now(), 'status' => 'completed', 'updated_at' => now()]);
        });

        return ApiResponse::success(['submitted' => true], 'Thank you for your feedback', 201);
    }

    /** Client input limited to real, non-protected, non-secret columns of the table. */
    private function writableData(Request $request, string $table, array $columns): array
    {
        $input = $request instanceof FormRequest ? $request->validated() : $request->all();

        return collect($input)
            ->only($columns)
            ->reject(fn ($value, $column) => in_array($column, self::PROTECTED_COLUMNS, true)
                || preg_match('/(secret|password|token|hash|encrypted)/i', (string) $column))
            ->all();
    }

    /** Extra per-table rules for the few tables this engine writes that need them. */
    private function applyTableRules(Request $request, string $table, array $data, array $parents): array
    {
        if ($table === 'support_ticket_messages') {
            abort_unless(isset($parents['ticket_id']), 404, 'Support ticket not found.');
            $message = $request->validate(['message' => ['required', 'string', 'max:10000']])['message'];
            abort_if(DB::table('support_tickets')->where('id', $parents['ticket_id'])->whereIn('status', \App\Services\Support\SupportDesk::FINISHED)->exists(), 422, 'This ticket is closed.');

            // Sender is always the logged-in user; customers can never post internal notes.
            return [
                'ticket_id' => $parents['ticket_id'],
                'sender_user_id' => $request->user()->id,
                'message' => $message,
                'is_internal' => '0',
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }
        if ($table === 'brand_kits') {
            $request->validate([
                'name' => ['sometimes', 'required', 'string', 'max:150'],
                'primary_color' => ['nullable', 'regex:/^#([a-f0-9]{3}|[a-f0-9]{6})$/i'],
                'secondary_color' => ['nullable', 'regex:/^#([a-f0-9]{3}|[a-f0-9]{6})$/i'],
                'accent_color' => ['nullable', 'regex:/^#([a-f0-9]{3}|[a-f0-9]{6})$/i'],
                'font_heading' => ['nullable', 'string', 'max:100'],
                'font_body' => ['nullable', 'string', 'max:100'],
                'tone_of_voice' => ['nullable', 'string', 'max:500'],
                'brand_rules' => ['nullable', 'string', 'max:5000'],
                'logo_path' => ['prohibited'],
            ]);
        }

        return $data;
    }

    /**
     * Every id the client sends (customer_id, assigned_to, status_id ...) must point to a row of the
     * same business, a member of the same business, or a shared lookup row. Stops cross-tenant links.
     */
    private function assertReferencesInTenant(Request $request, string $table, array $data, array $skip): void
    {
        foreach (TenantReferences::forTable($table) as $column => $referencedTable) {
            if (in_array($column, $skip, true) || in_array($column, self::PROTECTED_COLUMNS, true)) {
                continue;
            }
            if (! array_key_exists($column, $data) || $data[$column] === null || $data[$column] === '') {
                continue;
            }
            $value = $data[$column];
            abort_unless(is_scalar($value) && ctype_digit((string) $value), 422, "Invalid value for $column.");
            abort_unless($this->referenceAllowed($request, $referencedTable, (int) $value), 422, "Invalid value for $column.");
        }
    }

    private function referenceAllowed(Request $request, string $referencedTable, int $id): bool
    {
        if (! Schema::hasTable($referencedTable)) {
            return false;
        }
        $business = $request->attributes->get('business');
        $user = $request->user();
        if ($referencedTable === 'users') {
            if ($business) {
                return DB::table('business_user')->where('business_id', $business->id)->where('user_id', $id)->exists();
            }

            return $user && (int) $user->id === $id;
        }
        if ($referencedTable === 'businesses') {
            return $business && (int) $business->id === $id;
        }
        $row = DB::table($referencedTable)->where('id', $id)->first();
        if (! $row) {
            return false;
        }
        if (property_exists($row, 'business_id')) {
            return $row->business_id === null || ($business && (int) $row->business_id === (int) $business->id);
        }
        // No business_id of its own: every parent it points to must be shared or belong to this business.
        foreach (TenantReferences::forTable($referencedTable) as $column => $parentTable) {
            if ($parentTable === 'users' || ! isset($row->{$column}) || ! Schema::hasColumn($parentTable, 'business_id')) {
                continue;
            }
            $parentBusiness = DB::table($parentTable)->where('id', $row->{$column})->value('business_id');
            if ($parentBusiness !== null && (! $business || (int) $parentBusiness !== (int) $business->id)) {
                return false;
            }
        }

        return true;
    }

    private function queued(Request $request, int $number, array $endpoint)
    {
        $provider = $this->providerFor($number);
        $providerConfigured = $provider ? (bool) config("services.$provider.enabled") : null;

        return ApiResponse::success([
            'job_id' => (string) Str::ulid(),
            'status' => $providerConfigured === false ? 'pending_provider_configuration' : 'queued',
            'endpoint' => $number,
            'provider' => $provider,
            'provider_configured' => $providerConfigured,
        ], $endpoint['purpose'], 202);
    }

    private function webhook(Request $request, int $number, string $env)
    {
        $secret = env($env);
        if (! $secret) {
            return ApiResponse::error('Webhook provider is not configured', 'PROVIDER_NOT_CONFIGURED', 503);
        }$signature = (string) $request->header('X-Signature');
        $expected = hash_hmac('sha256', $request->getContent(), $secret);
        if (! hash_equals($expected, $signature)) {
            return ApiResponse::error('Invalid webhook signature', 'INVALID_SIGNATURE', 401);
        }

        return ApiResponse::success(['accepted' => true, 'event_id' => (string) Str::ulid()], 'Webhook accepted', 202);
    }

    private function idempotent(Request $request, callable $callback)
    {
        $key = $request->header('Idempotency-Key') ?? $request->input('idempotency_key');
        if ($key === null || $key === '') {
            return ApiResponse::error('Idempotency-Key header is required', 'IDEMPOTENCY_KEY_REQUIRED', 422);
        }
        if (! is_string($key) || ! preg_match('/\A[!-~]{1,190}\z/', $key)) {
            return ApiResponse::error('Idempotency-Key must contain 1 to 190 visible ASCII characters', 'IDEMPOTENCY_KEY_INVALID', 422);
        }

        $user = $request->user();
        $business = $request->attributes->get('business');
        $hash = hash('sha256', $request->method().'|'.$request->path().'|'.$request->getContent());

        return DB::transaction(function () use ($user, $business, $key, $hash, $callback) {
            // A stable row serializes claims even when the business scope is null.
            DB::table('users')->where('id', $user->id)->lockForUpdate()->firstOrFail();
            $scope = ['user_id' => $user->id, 'business_id' => $business?->id, 'key' => $key];
            $requests = DB::table('api_idempotency_keys')->where($scope);
            $existing = (clone $requests)->latest('id')->first();
            $now = now();
            if ($existing && (! $existing->expires_at || $now->lessThan($existing->expires_at))) {
                if (! hash_equals($existing->request_hash, $hash)) {
                    return ApiResponse::error('Idempotency key reused with different request', 'IDEMPOTENCY_CONFLICT', 409);
                }
                if ($existing->response_body !== null) {
                    return response()->json(json_decode($existing->response_body, true), $existing->response_status);
                }

                return ApiResponse::error('The previous request outcome is unavailable', 'IDEMPOTENCY_RESULT_UNAVAILABLE', 409);
            }

            $response = $callback();
            if ($existing) {
                $requests->delete();
            }
            DB::table('api_idempotency_keys')->insert($scope + [
                'request_hash' => $hash,
                'response_status' => $response->getStatusCode(),
                'response_body' => $response->getContent(),
                'expires_at' => $now->copy()->addDay(),
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            return $response;
        });
    }

    private function leadDashboard(Request $request)
    {
        $b = $request->attributes->get('business');
        $base = DB::table('leads')->where('business_id', $b->id)->whereNull('deleted_at');
        app(\App\Services\Crm\LeadVisibility::class)->apply($base, $request, $b->id);

        return ApiResponse::success(['total' => (clone $base)->count(), 'new' => (clone $base)->whereDate('created_at', today())->count(), 'unassigned' => (clone $base)->whereNull('assigned_to')->count(), 'followups_due' => (clone $base)->where('next_followup_at', '<=', now())->count()]);
    }

    private function dashboard(Request $request, int $number)
    {
        $b = $request->attributes->get('business');
        $businessId = $b?->id;

        return ApiResponse::success(['scope' => $number === 226 ? 'platform' : 'tenant', 'business_public_id' => $b?->public_id, 'leads' => $businessId ? DB::table('leads')->where('business_id', $businessId)->count() : DB::table('leads')->count(), 'customers' => $businessId ? DB::table('customers')->where('business_id', $businessId)->count() : DB::table('customers')->count(), 'employees' => $businessId ? DB::table('business_user')->where('business_id', $businessId)->count() : DB::table('users')->count()]);
    }

    private function providerHealth()
    {
        return ApiResponse::success(collect(['whatsapp', 'meta', 'payment', 'ai'])->map(fn ($p) => ['provider' => $p, 'configured' => (bool) config("services.$p")])->values());
    }

    /**
     * Finds the row a route points at. Returns [record, parent filters, route-has-params].
     * The own record is looked up by public_id inside the already-scoped query. Parent route
     * params ({user}, {lead}, {ticket}, {job} ...) are resolved inside the caller's business.
     */
    private function routeTarget(Request $request, $query, string $table): array
    {
        $params = collect($request->route()?->parameters() ?? [])->except(['business']);
        if ($params->isEmpty()) {
            return [null, [], false];
        }
        $value = (string) $params->last();
        if (Schema::hasColumn($table, 'public_id')) {
            $record = (clone $query)->where("$table.public_id", $value)->first();
            if ($record) {
                return [$record, [], true];
            }
        }
        $parents = [];
        foreach ($params as $name => $paramValue) {
            $column = self::PARAM_COLUMNS[$table][$name] ?? $name.'_id';
            if (! Schema::hasColumn($table, $column)) {
                continue;
            }
            $parentId = $this->resolveParent($request, $table, $column, (string) $paramValue);
            abort_unless($parentId, 404, 'Resource not found.');
            $parents[$column] = $parentId;
        }

        return [null, $parents, true];
    }

    private function resolveParent(Request $request, string $table, string $column, string $publicId): ?int
    {
        $parentTable = TenantReferences::target($table, $column);
        if (! $parentTable || ! Schema::hasTable($parentTable) || $publicId === '') {
            return null;
        }
        $business = $request->attributes->get('business');
        $user = $request->user();
        if ($parentTable === 'users') {
            $id = DB::table('users')->where('public_id', $publicId)->value('id');
            if (! $id) {
                return null;
            }
            if ($business) {
                return DB::table('business_user')->where('business_id', $business->id)->where('user_id', $id)->exists() ? (int) $id : null;
            }

            return $user && (int) $user->id === (int) $id ? (int) $id : null;
        }
        if (! Schema::hasColumn($parentTable, 'public_id')) {
            return null;
        }
        $query = DB::table($parentTable)->where("$parentTable.public_id", $publicId);
        if (Schema::hasColumn($parentTable, 'deleted_at')) {
            $query->whereNull("$parentTable.deleted_at");
        }
        if ($business && Schema::hasColumn($parentTable, 'business_id')) {
            $query->where("$parentTable.business_id", $business->id);
            if ($parentTable === 'leads') {
                app(LeadVisibility::class)->apply($query, $request, $business->id, 'leads');
            }
        } elseif (! $business && $user && Schema::hasColumn($parentTable, 'user_id')) {
            $query->where("$parentTable.user_id", $user->id);
        } else {
            return null; // fail closed: no way to prove the parent belongs to the caller
        }
        $id = $query->value("$parentTable.id");

        return $id ? (int) $id : null;
    }

    /** Applies tenant scoping and refuses the request when no tenant or owner filter could be applied. */
    private function scopeOrFail(Request $request, int $number, $query, string $table): void
    {
        $scoped = $this->scope($request, $query, $table);
        $platformAdmin = $number >= 226 && $number <= 230 && $request->user()?->platform_role === 'super_admin';
        abort_unless($scoped || $platformAdmin, 404, 'Resource not found.');
    }

    private function scope(Request $request, $query, string $table): bool
    {
        $scoped = false;
        $b = $request->attributes->get('business');
        if ($b && $table === 'businesses') {
            $query->where('businesses.id', $b->id);
            $scoped = true;
        }
        if ($b && $table === 'leads') {
            app(LeadVisibility::class)->apply($query, $request, $b->id);
        }
        $branch = $request->attributes->get('branch');
        if ($b && Schema::hasColumn($table, 'business_id')) {
            $query->where("$table.business_id", $b->id);
            $scoped = true;
        } elseif ($b && isset(self::TENANT_PARENTS[$table])) {
            [$column, $parentTable] = self::TENANT_PARENTS[$table];
            $query->whereIn("$table.$column", DB::table($parentTable)->select('id')->where('business_id', $b->id));
            $scoped = true;
        }
        if ($branch && Schema::hasColumn($table, 'branch_id')) {
            $query->where("$table.branch_id", $branch->id);
        }
        if (Schema::hasColumn($table, 'deleted_at')) {
            $query->whereNull("$table.deleted_at");
        }
        if (! $b && $request->user()) {
            foreach (['user_id', 'recipient_user_id', 'requested_by'] as $ownerColumn) {
                if (Schema::hasColumn($table, $ownerColumn)) {
                    $query->where("$table.$ownerColumn", $request->user()->id);
                    $scoped = true;
                    break;
                }
            }
            if (! $scoped && isset(self::OWNER_PARENTS[$table])) {
                [$column, $parentTable] = self::OWNER_PARENTS[$table];
                $query->whereIn("$table.$column", DB::table($parentTable)->select('id')->where('user_id', $request->user()->id));
                $scoped = true;
            }
        }

        return $scoped;
    }

    private function safe(object $row): array
    {
        return collect((array) $row)
            ->reject(fn ($v, $k) => $k === 'id'
                || (str_ends_with($k, '_id') && ! str_ends_with($k, 'public_id'))
                || preg_match('/(secret|password|hash|encrypted|token|payload)/i', $k)
            )
            ->map(fn ($v, $k) => str_ends_with($k, '_at') && $v
                ? now()->parse($v)->utc()->toIso8601String()
                : $v)
            ->all();
    }

    private function page($rows, string $message)
    {
        return ApiResponse::success(collect($rows->items())->map(fn ($r) => $this->safe($r))->values(), $message, 200, ['pagination' => ['current_page' => $rows->currentPage(), 'per_page' => $rows->perPage(), 'total' => $rows->total(), 'last_page' => $rows->lastPage()]]);
    }

    private function limit(Request $r): int
    {
        return max(1, min(100, (int) $r->input('limit', 20)));
    }

    private function providerFor(int $n): ?string
    {
        return match (true) {
            in_array($n, [89, 90, 93, 98, 100, 105, 109], true) => 'whatsapp',in_array($n, [161, 162, 165, 166, 167, 169, 174], true) => 'meta',in_array($n, [178, 182, 183, 185], true) => 'payment',in_array($n, [99, 113, 118, 120, 121, 123, 126, 127, 142, 150, 152, 154, 155], true) => 'ai',default => null
        };
    }
}
