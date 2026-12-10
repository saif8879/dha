<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\Api\ApiEndpointService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AssignmentRuleController extends Controller
{
    public function __construct(private readonly ApiEndpointService $endpoints) {}

    public function getBusinessesAssignmentRules(Request $request): Response
    {
        return $this->endpoints->execute($request, 60);
    }

    public function createBusinessesAssignmentRules(Request $request): Response
    {
        return $this->endpoints->execute($request, 61);
    }

    public function updateBusinessesAssignmentRules(Request $request): Response
    {
        return $this->endpoints->execute($request, 62);
    }

    public function createBusinessesAssignmentRulesSimulate(Request $request): Response
    {
        return $this->endpoints->execute($request, 63);
    }
}
