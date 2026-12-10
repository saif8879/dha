<?php

namespace Tests\Feature\Endpoints;

use App\Http\Controllers\Api\V1\DashboardController;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class DashboardEndpointTest extends TestCase
{
    public function test_get_employee_dashboard_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.221');

        $this->assertNotNull($route);
        $this->assertContains('GET', $route->methods());
        $this->assertSame('api/v1/employee/dashboard', $route->uri());
        $this->assertSame(DashboardController::class.'@getEmployeeDashboard', $route->getActionName());
    }

    public function test_get_employee_my_leads_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.222');

        $this->assertNotNull($route);
        $this->assertContains('GET', $route->methods());
        $this->assertSame('api/v1/employee/my-leads', $route->uri());
        $this->assertSame(DashboardController::class.'@getEmployeeMyLeads', $route->getActionName());
    }

    public function test_get_employee_performance_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.223');

        $this->assertNotNull($route);
        $this->assertContains('GET', $route->methods());
        $this->assertSame('api/v1/employee/performance', $route->uri());
        $this->assertSame(DashboardController::class.'@getEmployeePerformance', $route->getActionName());
    }

    public function test_get_branch_manager_dashboard_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.224');

        $this->assertNotNull($route);
        $this->assertContains('GET', $route->methods());
        $this->assertSame('api/v1/branch-manager/dashboard', $route->uri());
        $this->assertSame(DashboardController::class.'@getBranchManagerDashboard', $route->getActionName());
    }

    public function test_get_business_owner_dashboard_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.225');

        $this->assertNotNull($route);
        $this->assertContains('GET', $route->methods());
        $this->assertSame('api/v1/business-owner/dashboard', $route->uri());
        $this->assertSame(DashboardController::class.'@getBusinessOwnerDashboard', $route->getActionName());
    }
}
