<?php

namespace Tests\Feature\Endpoints;

use App\Http\Controllers\Api\V1\EmployeeController;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class EmployeeEndpointTest extends TestCase
{
    public function test_get_businesses_employees_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.044');

        $this->assertNotNull($route);
        $this->assertContains('GET', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/employees', $route->uri());
        $this->assertSame(EmployeeController::class.'@getBusinessesEmployees', $route->getActionName());
    }

    public function test_create_businesses_employees_invite_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.045');

        $this->assertNotNull($route);
        $this->assertContains('POST', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/employees/invite', $route->uri());
        $this->assertSame(EmployeeController::class.'@createBusinessesEmployeesInvite', $route->getActionName());
    }

    public function test_create_employee_invitations_accept_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.046');

        $this->assertNotNull($route);
        $this->assertContains('POST', $route->methods());
        $this->assertSame('api/v1/employee-invitations/{token}/accept', $route->uri());
        $this->assertSame(EmployeeController::class.'@createEmployeeInvitationsAccept', $route->getActionName());
    }

    public function test_get_businesses_employees2_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.047');

        $this->assertNotNull($route);
        $this->assertContains('GET', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/employees/{user}', $route->uri());
        $this->assertSame(EmployeeController::class.'@getBusinessesEmployees2', $route->getActionName());
    }

    public function test_update_businesses_employees_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.048');

        $this->assertNotNull($route);
        $this->assertContains('PUT', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/employees/{user}', $route->uri());
        $this->assertSame(EmployeeController::class.'@updateBusinessesEmployees', $route->getActionName());
    }

    public function test_delete_businesses_employees_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.049');

        $this->assertNotNull($route);
        $this->assertContains('DELETE', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/employees/{user}', $route->uri());
        $this->assertSame(EmployeeController::class.'@deleteBusinessesEmployees', $route->getActionName());
    }
}
