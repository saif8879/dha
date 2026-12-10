<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\Api\ApiEndpointService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PlatformController extends Controller
{
    public function __construct(private readonly ApiEndpointService $endpoints) {}

    public function getPlatformDashboard(Request $request): Response
    {
        return $this->endpoints->execute($request, 226);
    }

    public function getPlatformBusinesses(Request $request): Response
    {
        return $this->endpoints->execute($request, 227);
    }

    public function getPlatformProviderHealth(Request $request): Response
    {
        return $this->endpoints->execute($request, 228);
    }

    public function getPlatformCreditAnalytics(Request $request): Response
    {
        return $this->endpoints->execute($request, 229);
    }

    public function getPlatformAuditLogs(Request $request): Response
    {
        return $this->endpoints->execute($request, 230);
    }
}
