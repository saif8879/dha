<?php

namespace Tests\Feature\Endpoints;

use App\Http\Controllers\Api\V1\LeadAssignmentController;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class LeadAssignmentEndpointTest extends TestCase
{
    public function test_create_businesses_leads_assign_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.074');

        $this->assertNotNull($route);
        $this->assertContains('POST', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/leads/{lead}/assign', $route->uri());
        $this->assertSame(LeadAssignmentController::class.'@createBusinessesLeadsAssign', $route->getActionName());
    }

    public function test_get_businesses_leads_eligible_employees_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.075');

        $this->assertNotNull($route);
        $this->assertContains('GET', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/leads/{lead}/eligible-employees', $route->uri());
        $this->assertSame(LeadAssignmentController::class.'@getBusinessesLeadsEligibleEmployees', $route->getActionName());
    }

    public function test_create_businesses_leads_auto_assign_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.076');

        $this->assertNotNull($route);
        $this->assertContains('POST', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/leads/{lead}/auto-assign', $route->uri());
        $this->assertSame(LeadAssignmentController::class.'@createBusinessesLeadsAutoAssign', $route->getActionName());
    }

    public function test_create_businesses_leads_status_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.077');

        $this->assertNotNull($route);
        $this->assertContains('POST', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/leads/{lead}/status', $route->uri());
        $this->assertSame(LeadAssignmentController::class.'@createBusinessesLeadsStatus', $route->getActionName());
    }
}
