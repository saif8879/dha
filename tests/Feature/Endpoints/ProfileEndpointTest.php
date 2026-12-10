<?php

namespace Tests\Feature\Endpoints;

use App\Http\Controllers\Api\V1\ProfileController;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ProfileEndpointTest extends TestCase
{
    public function test_get_me_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.019');

        $this->assertNotNull($route);
        $this->assertContains('GET', $route->methods());
        $this->assertSame('api/v1/me', $route->uri());
        $this->assertSame(ProfileController::class.'@getMe', $route->getActionName());
    }
}
