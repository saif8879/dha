<?php

namespace Tests\Feature\Endpoints;

use App\Http\Controllers\Api\V1\ContextController;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ContextEndpointTest extends TestCase
{
    public function test_create_context_switch_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.042');

        $this->assertNotNull($route);
        $this->assertContains('POST', $route->methods());
        $this->assertSame('api/v1/context/switch', $route->uri());
        $this->assertSame(ContextController::class.'@createContextSwitch', $route->getActionName());
    }

    public function test_get_context_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.043');

        $this->assertNotNull($route);
        $this->assertContains('GET', $route->methods());
        $this->assertSame('api/v1/context', $route->uri());
        $this->assertSame(ContextController::class.'@getContext', $route->getActionName());
    }
}
