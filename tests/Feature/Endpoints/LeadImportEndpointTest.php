<?php

namespace Tests\Feature\Endpoints;

use App\Http\Controllers\Api\V1\LeadImportController;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class LeadImportEndpointTest extends TestCase
{
    public function test_create_businesses_lead_imports_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.085');

        $this->assertNotNull($route);
        $this->assertContains('POST', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/lead-imports', $route->uri());
        $this->assertSame(LeadImportController::class.'@createBusinessesLeadImports', $route->getActionName());
    }

    public function test_get_businesses_lead_imports_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.086');

        $this->assertNotNull($route);
        $this->assertContains('GET', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/lead-imports/{import}', $route->uri());
        $this->assertSame(LeadImportController::class.'@getBusinessesLeadImports', $route->getActionName());
    }

    public function test_get_businesses_leads_export_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.087');

        $this->assertNotNull($route);
        $this->assertContains('GET', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/leads/export', $route->uri());
        $this->assertSame(LeadImportController::class.'@getBusinessesLeadsExport', $route->getActionName());
    }
}
