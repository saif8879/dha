<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\Api\ApiEndpointService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class WebsiteScanController extends Controller
{
    public function __construct(private readonly ApiEndpointService $endpoints) {}

    public function createBusinessesWebsiteScan(Request $request): Response
    {
        return $this->endpoints->execute($request, 32);
    }

    public function getBusinessesWebsiteScan(Request $request): Response
    {
        return $this->endpoints->execute($request, 33);
    }

    public function getBusinessesWebsiteScanResults(Request $request): Response
    {
        return $this->endpoints->execute($request, 34);
    }

    public function createBusinessesWebsiteScanApprove(Request $request): Response
    {
        return $this->endpoints->execute($request, 35);
    }
}
