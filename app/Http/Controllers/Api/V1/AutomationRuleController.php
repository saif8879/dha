<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\Api\ApiEndpointService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AutomationRuleController extends Controller
{
    public function __construct(private readonly ApiEndpointService $endpoints) {}

    public function getBusinessesWhatsappAutomationRules(Request $request): Response
    {
        return $this->endpoints->execute($request, 106);
    }

    public function createBusinessesWhatsappAutomationRules(Request $request): Response
    {
        return $this->endpoints->execute($request, 107);
    }

    public function updateBusinessesWhatsappAutomationRules(Request $request): Response
    {
        return $this->endpoints->execute($request, 108);
    }

    public function createWhatsappAutomationRulesTest(Request $request): Response
    {
        return $this->endpoints->execute($request, 109);
    }
}
