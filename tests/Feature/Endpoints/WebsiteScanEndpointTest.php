<?php

namespace Tests\Feature\Endpoints;

use App\Http\Controllers\Api\V1\WebsiteScanController;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class WebsiteScanEndpointTest extends TestCase
{
    public function test_create_businesses_website_scan_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.032');

        $this->assertNotNull($route);
        $this->assertContains('POST', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/website-scan', $route->uri());
        $this->assertSame(WebsiteScanController::class.'@createBusinessesWebsiteScan', $route->getActionName());
    }

    public function test_get_businesses_website_scan_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.033');

        $this->assertNotNull($route);
        $this->assertContains('GET', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/website-scan/{job}', $route->uri());
        $this->assertSame(WebsiteScanController::class.'@getBusinessesWebsiteScan', $route->getActionName());
    }

    public function test_get_businesses_website_scan_results_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.034');

        $this->assertNotNull($route);
        $this->assertContains('GET', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/website-scan/{job}/results', $route->uri());
        $this->assertSame(WebsiteScanController::class.'@getBusinessesWebsiteScanResults', $route->getActionName());
    }

    public function test_create_businesses_website_scan_approve_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.035');

        $this->assertNotNull($route);
        $this->assertContains('POST', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/website-scan/{job}/approve', $route->uri());
        $this->assertSame(WebsiteScanController::class.'@createBusinessesWebsiteScanApprove', $route->getActionName());
    }
}
