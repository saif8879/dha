<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\Api\ApiEndpointService;
use App\Services\Privacy\AccountDeletionService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class AccountController extends Controller
{
    public function __construct(
        private readonly ApiEndpointService $endpoints,
        private readonly AuthController $authentication,
        private readonly AccountDeletionService $deletion,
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

    public function createDataExports(Request $request): Response
    {
        return $this->endpoints->execute($request, 217);
    }

    public function getDataExports(Request $request): Response
    {
        return $this->endpoints->execute($request, 218);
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
