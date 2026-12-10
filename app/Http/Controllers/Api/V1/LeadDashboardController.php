<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\Api\ApiEndpointService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class LeadDashboardController extends Controller
{
    public function __construct(private readonly ApiEndpointService $endpoints) {}

    public function getBusinessesLeadDashboard(Request $request): Response
    {
        return $this->endpoints->execute($request, 64);
    }
}
