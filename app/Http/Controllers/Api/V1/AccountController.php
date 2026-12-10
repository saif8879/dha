<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\Api\ApiEndpointService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class AccountController extends Controller
{
    public function __construct(
        private readonly ApiEndpointService $endpoints,
        private readonly AuthController $authentication,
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

    public function createAccountDeletionRequests(Request $request): Response
    {
        return $this->endpoints->execute($request, 219);
    }

    public function deleteAccountDeletionRequests(Request $request): Response
    {
        return $this->endpoints->execute($request, 220);
    }
}
