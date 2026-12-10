<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\Api\ApiEndpointService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CustomerEngagementController extends Controller
{
    public function __construct(private readonly ApiEndpointService $endpoints) {}

    public function getBusinessesReengagementCampaigns(Request $request): Response
    {
        return $this->endpoints->execute($request, 140);
    }

    public function createBusinessesReengagementCampaigns(Request $request): Response
    {
        return $this->endpoints->execute($request, 141);
    }

    public function createReengagementCampaignsGenerateMessage(Request $request): Response
    {
        return $this->endpoints->execute($request, 142);
    }

    public function createBusinessesReengagementCampaignsPublish(Request $request): Response
    {
        return $this->endpoints->execute($request, 143);
    }

    public function getBusinessesGreetingAutomations(Request $request): Response
    {
        return $this->endpoints->execute($request, 144);
    }

    public function createBusinessesGreetingAutomations(Request $request): Response
    {
        return $this->endpoints->execute($request, 145);
    }

    public function updateBusinessesGreetingAutomations(Request $request): Response
    {
        return $this->endpoints->execute($request, 146);
    }

    public function getBusinessesReengagementAnalytics(Request $request): Response
    {
        return $this->endpoints->execute($request, 147);
    }
}
