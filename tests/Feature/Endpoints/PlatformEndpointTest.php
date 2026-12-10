<?php

namespace Tests\Feature\Endpoints;

use App\Http\Controllers\Api\V1\PlatformController;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class PlatformEndpointTest extends TestCase
{
    public function test_get_platform_dashboard_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.226');

        $this->assertNotNull($route);
        $this->assertContains('GET', $route->methods());
        $this->assertSame('api/v1/platform/dashboard', $route->uri());
        $this->assertSame(PlatformController::class.'@getPlatformDashboard', $route->getActionName());
    }

    public function test_get_platform_businesses_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.227');

        $this->assertNotNull($route);
        $this->assertContains('GET', $route->methods());
        $this->assertSame('api/v1/platform/businesses', $route->uri());
        $this->assertSame(PlatformController::class.'@getPlatformBusinesses', $route->getActionName());
    }

    public function test_get_platform_provider_health_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.228');

        $this->assertNotNull($route);
        $this->assertContains('GET', $route->methods());
        $this->assertSame('api/v1/platform/provider-health', $route->uri());
        $this->assertSame(PlatformController::class.'@getPlatformProviderHealth', $route->getActionName());
    }

    public function test_get_platform_credit_analytics_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.229');

        $this->assertNotNull($route);
        $this->assertContains('GET', $route->methods());
        $this->assertSame('api/v1/platform/credit-analytics', $route->uri());
        $this->assertSame(PlatformController::class.'@getPlatformCreditAnalytics', $route->getActionName());
    }

    public function test_get_platform_audit_logs_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.230');

        $this->assertNotNull($route);
        $this->assertContains('GET', $route->methods());
        $this->assertSame('api/v1/platform/audit-logs', $route->uri());
        $this->assertSame(PlatformController::class.'@getPlatformAuditLogs', $route->getActionName());
    }
}
