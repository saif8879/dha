<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\Api\ApiEndpointService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class LeadImportController extends Controller
{
    public function __construct(private readonly ApiEndpointService $endpoints) {}

    public function createBusinessesLeadImports(Request $request): Response
    {
        return $this->endpoints->execute($request, 85);
    }

    public function getBusinessesLeadImports(Request $request): Response
    {
        return $this->endpoints->execute($request, 86);
    }

    public function getBusinessesLeadsExport(Request $request): Response
    {
        return $this->endpoints->execute($request, 87);
    }
}
