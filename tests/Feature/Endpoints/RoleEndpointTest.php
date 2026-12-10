<?php

namespace Tests\Feature\Endpoints;

use App\Http\Controllers\Api\V1\RoleController;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class RoleEndpointTest extends TestCase
{
    public function test_get_businesses_roles_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.050');

        $this->assertNotNull($route);
        $this->assertContains('GET', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/roles', $route->uri());
        $this->assertSame(RoleController::class.'@getBusinessesRoles', $route->getActionName());
    }

    public function test_create_businesses_roles_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.051');

        $this->assertNotNull($route);
        $this->assertContains('POST', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/roles', $route->uri());
        $this->assertSame(RoleController::class.'@createBusinessesRoles', $route->getActionName());
    }

    public function test_get_businesses_roles2_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.052');

        $this->assertNotNull($route);
        $this->assertContains('GET', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/roles/{role}', $route->uri());
        $this->assertSame(RoleController::class.'@getBusinessesRoles2', $route->getActionName());
    }

    public function test_update_businesses_roles_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.053');

        $this->assertNotNull($route);
        $this->assertContains('PUT', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/roles/{role}', $route->uri());
        $this->assertSame(RoleController::class.'@updateBusinessesRoles', $route->getActionName());
    }

    public function test_delete_businesses_roles_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.054');

        $this->assertNotNull($route);
        $this->assertContains('DELETE', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/roles/{role}', $route->uri());
        $this->assertSame(RoleController::class.'@deleteBusinessesRoles', $route->getActionName());
    }

    public function test_get_permissions_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.055');

        $this->assertNotNull($route);
        $this->assertContains('GET', $route->methods());
        $this->assertSame('api/v1/permissions', $route->uri());
        $this->assertSame(RoleController::class.'@getPermissions', $route->getActionName());
    }
}
