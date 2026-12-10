<?php

namespace Tests\Feature\Endpoints;

use App\Http\Controllers\Api\V1\FollowUpController;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class FollowUpEndpointTest extends TestCase
{
    public function test_get_businesses_leads_followups_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.078');

        $this->assertNotNull($route);
        $this->assertContains('GET', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/leads/{lead}/followups', $route->uri());
        $this->assertSame(FollowUpController::class.'@getBusinessesLeadsFollowups', $route->getActionName());
    }

    public function test_create_businesses_leads_followups_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.079');

        $this->assertNotNull($route);
        $this->assertContains('POST', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/leads/{lead}/followups', $route->uri());
        $this->assertSame(FollowUpController::class.'@createBusinessesLeadsFollowups', $route->getActionName());
    }

    public function test_update_businesses_leads_followups_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.080');

        $this->assertNotNull($route);
        $this->assertContains('PUT', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/leads/{lead}/followups/{followup}', $route->uri());
        $this->assertSame(FollowUpController::class.'@updateBusinessesLeadsFollowups', $route->getActionName());
    }
}
