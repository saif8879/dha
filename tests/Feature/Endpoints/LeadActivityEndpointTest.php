<?php

namespace Tests\Feature\Endpoints;

use App\Http\Controllers\Api\V1\LeadActivityController;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class LeadActivityEndpointTest extends TestCase
{
    public function test_get_businesses_leads_activities_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.071');

        $this->assertNotNull($route);
        $this->assertContains('GET', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/leads/{lead}/activities', $route->uri());
        $this->assertSame(LeadActivityController::class.'@getBusinessesLeadsActivities', $route->getActionName());
    }

    public function test_create_businesses_leads_remarks_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.072');

        $this->assertNotNull($route);
        $this->assertContains('POST', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/leads/{lead}/remarks', $route->uri());
        $this->assertSame(LeadActivityController::class.'@createBusinessesLeadsRemarks', $route->getActionName());
    }

    public function test_update_businesses_leads_remarks_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.073');

        $this->assertNotNull($route);
        $this->assertContains('PUT', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/leads/{lead}/remarks/{remark}', $route->uri());
        $this->assertSame(LeadActivityController::class.'@updateBusinessesLeadsRemarks', $route->getActionName());
    }
}
