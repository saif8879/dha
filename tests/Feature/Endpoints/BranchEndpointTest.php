<?php

namespace Tests\Feature\Endpoints;

use App\Http\Controllers\Api\V1\BranchController;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class BranchEndpointTest extends TestCase
{
    public function test_get_businesses_branches_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.036');

        $this->assertNotNull($route);
        $this->assertContains('GET', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/branches', $route->uri());
        $this->assertSame(BranchController::class.'@getBusinessesBranches', $route->getActionName());
    }

    public function test_create_businesses_branches_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.037');

        $this->assertNotNull($route);
        $this->assertContains('POST', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/branches', $route->uri());
        $this->assertSame(BranchController::class.'@createBusinessesBranches', $route->getActionName());
    }

    public function test_get_businesses_branches2_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.038');

        $this->assertNotNull($route);
        $this->assertContains('GET', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/branches/{branch}', $route->uri());
        $this->assertSame(BranchController::class.'@getBusinessesBranches2', $route->getActionName());
    }

    public function test_update_businesses_branches_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.039');

        $this->assertNotNull($route);
        $this->assertContains('PUT', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/branches/{branch}', $route->uri());
        $this->assertSame(BranchController::class.'@updateBusinessesBranches', $route->getActionName());
    }

    public function test_delete_businesses_branches_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.040');

        $this->assertNotNull($route);
        $this->assertContains('DELETE', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/branches/{branch}', $route->uri());
        $this->assertSame(BranchController::class.'@deleteBusinessesBranches', $route->getActionName());
    }

    public function test_update_businesses_branches_working_hours_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.041');

        $this->assertNotNull($route);
        $this->assertContains('PUT', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/branches/{branch}/working-hours', $route->uri());
        $this->assertSame(BranchController::class.'@updateBusinessesBranchesWorkingHours', $route->getActionName());
    }
}
