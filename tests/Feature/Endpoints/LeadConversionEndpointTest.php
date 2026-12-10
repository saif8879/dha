<?php

namespace Tests\Feature\Endpoints;

use App\Http\Controllers\Api\V1\LeadConversionController;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class LeadConversionEndpointTest extends TestCase
{
    public function test_create_businesses_leads_convert_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.081');

        $this->assertNotNull($route);
        $this->assertContains('POST', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/leads/{lead}/convert', $route->uri());
        $this->assertSame(LeadConversionController::class.'@createBusinessesLeadsConvert', $route->getActionName());
    }

    public function test_create_businesses_leads_service_completion_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.082');

        $this->assertNotNull($route);
        $this->assertContains('POST', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/leads/{lead}/service-completion', $route->uri());
        $this->assertSame(LeadConversionController::class.'@createBusinessesLeadsServiceCompletion', $route->getActionName());
    }

    public function test_create_businesses_leads_bulk_assign_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.083');

        $this->assertNotNull($route);
        $this->assertContains('POST', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/leads/bulk-assign', $route->uri());
        $this->assertSame(LeadConversionController::class.'@createBusinessesLeadsBulkAssign', $route->getActionName());
    }

    public function test_create_businesses_leads_bulk_status_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.084');

        $this->assertNotNull($route);
        $this->assertContains('POST', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/leads/bulk-status', $route->uri());
        $this->assertSame(LeadConversionController::class.'@createBusinessesLeadsBulkStatus', $route->getActionName());
    }
}
