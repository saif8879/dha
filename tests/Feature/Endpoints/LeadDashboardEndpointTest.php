<?php

namespace Tests\Feature\Endpoints;

use App\Http\Controllers\Api\V1\LeadDashboardController;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class LeadDashboardEndpointTest extends TestCase
{
    public function test_get_businesses_lead_dashboard_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.064');

        $this->assertNotNull($route);
        $this->assertContains('GET', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/lead-dashboard', $route->uri());
        $this->assertSame(LeadDashboardController::class.'@getBusinessesLeadDashboard', $route->getActionName());
    }
}
