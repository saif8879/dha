<?php

namespace Tests\Feature\Endpoints;

use App\Http\Controllers\Api\V1\EmployeeAvailabilityController;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class EmployeeAvailabilityEndpointTest extends TestCase
{
    public function test_get_businesses_employees_availability_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.056');

        $this->assertNotNull($route);
        $this->assertContains('GET', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/employees/{user}/availability', $route->uri());
        $this->assertSame(EmployeeAvailabilityController::class.'@getBusinessesEmployeesAvailability', $route->getActionName());
    }

    public function test_update_businesses_employees_availability_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.057');

        $this->assertNotNull($route);
        $this->assertContains('PUT', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/employees/{user}/availability', $route->uri());
        $this->assertSame(EmployeeAvailabilityController::class.'@updateBusinessesEmployeesAvailability', $route->getActionName());
    }

    public function test_update_businesses_employees_schedule_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.058');

        $this->assertNotNull($route);
        $this->assertContains('PUT', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/employees/{user}/schedule', $route->uri());
        $this->assertSame(EmployeeAvailabilityController::class.'@updateBusinessesEmployeesSchedule', $route->getActionName());
    }

    public function test_get_businesses_employees_performance_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.059');

        $this->assertNotNull($route);
        $this->assertContains('GET', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/employees/{user}/performance', $route->uri());
        $this->assertSame(EmployeeAvailabilityController::class.'@getBusinessesEmployeesPerformance', $route->getActionName());
    }
}
