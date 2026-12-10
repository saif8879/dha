<?php

namespace Tests\Feature\Endpoints;

use App\Http\Controllers\Api\V1\BootstrapController;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class BootstrapEndpointTest extends TestCase
{
    public function test_get_bootstrap_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.001');

        $this->assertNotNull($route);
        $this->assertContains('GET', $route->methods());
        $this->assertSame('api/v1/bootstrap', $route->uri());
        $this->assertSame(BootstrapController::class.'@getBootstrap', $route->getActionName());
    }
}
