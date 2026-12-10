<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\DataExport;
use App\Services\Api\ApiEndpointService;
use App\Services\Privacy\AccountDeletionService;
use App\Services\Privacy\DataExportService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\Response;

class AccountController extends Controller
{
    public function __construct(
        private readonly ApiEndpointService $endpoints,
        private readonly AuthController $authentication,
        private readonly AccountDeletionService $deletion,
        private readonly DataExportService $exports,
    ) {}

    public function createMe2FaSetup(Request $request): Response
    {
        return $this->authentication->execute($request, 210);
    }

    public function createMe2FaVerify(Request $request): Response
    {
        return $this->authentication->execute($request, 211);
    }

    public function deleteMe2Fa(Request $request): Response
    {
        return $this->authentication->execute($request, 212);
    }

    public function getMeSessions(Request $request): Response
    {
        return $this->authentication->execute($request, 213);
    }

    public function deleteMeSessions(Request $request): Response
    {
        return $this->authentication->execute($request, 214);
    }

    public function getMePrivacy(Request $request): Response
    {
        return $this->authentication->execute($request, 215);
    }

    public function getBusinessesConnectedApps(Request $request): Response
    {
        $business = $request->attributes->get('business');

        return ApiResponse::success([
            'integrations' => DB::table('integration_connections')
                ->where('business_id', $business->id)
                ->orderBy('provider')
                ->get(['public_id', 'provider', 'connection_name', 'status', 'connected_at', 'last_synced_at', 'settings']),
            'whatsapp' => DB::table('whatsapp_accounts')
                ->where('business_id', $business->id)
                ->whereNull('deleted_at')->where('connection_status', 'connected')
                ->orderByDesc('id')
                ->get(['public_id', 'phone_number_id', 'display_phone_number', 'provider', 'status', 'last_synced_at']),
            'social_accounts' => DB::table('social_accounts')
                ->where('business_id', $business->id)
                ->orderBy('provider')
                ->get(['public_id', 'provider', 'provider_account_id', 'account_name', 'account_type', 'status', 'connected_at', 'last_synced_at']),
            'ai_settings' => DB::table('business_ai_settings')
                ->where('business_id', $business->id)
                ->get(['feature_key', 'status', 'daily_credit_limit', 'monthly_credit_limit']),
        ], 'Connected apps loaded');
    }

    /**
     * Asks for a ZIP of the user's data. One export at a time: while one is waiting or being
     * built, that one is returned. The ZIP is built by a queued job.
     */
    public function createDataExports(Request $request): Response
    {
        // Same rule as before for this endpoint: the app sends an Idempotency-Key so a retried tap is not a second export.
        $key = trim((string) ($request->header('Idempotency-Key') ?: $request->input('idempotency_key')));
        if ($key === '') {
            return ApiResponse::error('Idempotency-Key header is required', 'IDEMPOTENCY_KEY_REQUIRED', 422);
        }

        $options = $request->validate(['include_security_log' => 'sometimes|boolean']);
        [$export, $created] = $this->exports->request($request->user(), $key, (bool) ($options['include_security_log'] ?? false));

        return ApiResponse::success(
            ['export' => $this->exports->present($export)],
            $created ? 'Data export requested' : 'This data export was already requested',
            $created ? 202 : 200
        );
    }

    public function getDataExports(Request $request): Response
    {
        $export = $this->exports->findForUser($request->user(), (string) $request->route('export'));
        abort_unless($export, 404, 'Data export not found.');

        return ApiResponse::success(['export' => $this->exports->present($export)], 'Data export loaded');
    }

    /**
     * Sends the ZIP. No login here: the link itself is the permission (signed, short-lived,
     * made by getDataExports for the requester only). The export must also still be ready
     * and inside its 7 days.
     */
    public function downloadDataExport(Request $request): Response
    {
        abort_unless(URL::hasValidRelativeSignature($request), 403, 'This download link is not valid or has expired. Open the export again to get a new link.');

        $export = DataExport::query()->where('public_id', (string) $request->route('export'))->first();
        abort_unless(
            $this->exports->isDownloadable($export) && Storage::disk(DataExportService::DISK)->exists($export->file_path),
            404,
            'This data export is no longer available.'
        );
        $this->exports->audit((int) $export->requested_by, 'data_export.downloaded', $export);

        return Storage::disk(DataExportService::DISK)->download(
            $export->file_path,
            'dhanode-data-export-'.$export->completed_at->format('Y-m-d').'.zip',
            ['Content-Type' => 'application/zip', 'Cache-Control' => 'no-store, private', 'X-Content-Type-Options' => 'nosniff']
        );
    }

    /**
     * Step 1 (no "otp"): sends a deletion OTP to the chosen channel.
     * Step 2 (with "otp" and "confirmation"): schedules deletion after the grace period.
     */
    public function createAccountDeletionRequests(Request $request): Response
    {
        $data = $request->validate([
            'channel' => 'required|in:email,mobile',
            'otp' => 'nullable|digits:6',
            'confirmation' => 'required_with:otp|nullable|string|max:40',
            'reason' => 'nullable|string|max:500',
        ]);
        $user = $request->user();

        if (empty($data['otp'])) {
            if ($active = $this->deletion->activeRequest($user)) {
                return ApiResponse::success(['otp_sent' => false, 'request' => $this->deletion->present($active)], 'Account deletion is already scheduled');
            }
            $this->deletion->sendOtp($user, $data['channel']);

            return ApiResponse::success([
                'otp_sent' => true,
                'channel' => $data['channel'],
                'otp_expires_in' => (int) config('auth_otp.expires_minutes') * 60,
                'confirmation_phrase' => AccountDeletionService::CONFIRMATION_PHRASE,
            ], 'OTP sent to confirm account deletion', 202);
        }

        $deletion = $this->deletion->schedule($user, $data['channel'], $data['otp'], (string) $data['confirmation'], $data['reason'] ?? null);
        $present = $this->deletion->present($deletion);

        return ApiResponse::success([
            'request' => $present,
            'scheduled_deletion_at' => $present['scheduled_deletion_at'],
            'cancellation_deadline' => $present['cancellation_deadline'],
        ], 'Account deletion scheduled', 201);
    }

    public function deleteAccountDeletionRequests(Request $request): Response
    {
        // The route parameter is named {request}; read it explicitly so it is not confused with the HTTP request.
        $cancelled = $this->deletion->cancel($request->user(), (string) $request->route('request'));

        return ApiResponse::success([
            'request' => $this->deletion->present($cancelled),
            'cancelled_at' => $cancelled->cancelled_at?->toIso8601String(),
        ], 'Account deletion cancelled');
    }
}
