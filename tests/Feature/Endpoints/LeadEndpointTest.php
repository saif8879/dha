<?php

namespace Tests\Feature\Endpoints;

use App\Http\Controllers\Api\V1\LeadController;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class LeadEndpointTest extends TestCase
{
    public function test_get_businesses_leads_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.065');

        $this->assertNotNull($route);
        $this->assertContains('GET', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/leads', $route->uri());
        $this->assertSame(LeadController::class.'@getBusinessesLeads', $route->getActionName());
    }

    public function test_create_businesses_leads_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.066');

        $this->assertNotNull($route);
        $this->assertContains('POST', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/leads', $route->uri());
        $this->assertSame(LeadController::class.'@createBusinessesLeads', $route->getActionName());
    }

    public function test_get_businesses_leads_filter_options_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.067');

        $this->assertNotNull($route);
        $this->assertContains('GET', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/leads/filter-options', $route->uri());
        $this->assertSame(LeadController::class.'@getBusinessesLeadsFilterOptions', $route->getActionName());
    }

    public function test_get_businesses_leads2_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.068');

        $this->assertNotNull($route);
        $this->assertContains('GET', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/leads/{lead}', $route->uri());
        $this->assertSame(LeadController::class.'@getBusinessesLeads2', $route->getActionName());
    }

    public function test_update_businesses_leads_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.069');

        $this->assertNotNull($route);
        $this->assertContains('PUT', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/leads/{lead}', $route->uri());
        $this->assertSame(LeadController::class.'@updateBusinessesLeads', $route->getActionName());
    }

    public function test_delete_businesses_leads_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.070');

        $this->assertNotNull($route);
        $this->assertContains('DELETE', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/leads/{lead}', $route->uri());
        $this->assertSame(LeadController::class.'@deleteBusinessesLeads', $route->getActionName());
    }
}
