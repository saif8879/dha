<?php

namespace Tests\Feature\Endpoints;

use App\Http\Controllers\Api\V1\CustomerEngagementController;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class CustomerEngagementEndpointTest extends TestCase
{
    public function test_get_businesses_reengagement_campaigns_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.140');

        $this->assertNotNull($route);
        $this->assertContains('GET', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/reengagement-campaigns', $route->uri());
        $this->assertSame(CustomerEngagementController::class.'@getBusinessesReengagementCampaigns', $route->getActionName());
    }

    public function test_create_businesses_reengagement_campaigns_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.141');

        $this->assertNotNull($route);
        $this->assertContains('POST', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/reengagement-campaigns', $route->uri());
        $this->assertSame(CustomerEngagementController::class.'@createBusinessesReengagementCampaigns', $route->getActionName());
    }

    public function test_create_reengagement_campaigns_generate_message_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.142');

        $this->assertNotNull($route);
        $this->assertContains('POST', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/reengagement-campaigns/{campaign}/generate-message', $route->uri());
        $this->assertSame(CustomerEngagementController::class.'@createReengagementCampaignsGenerateMessage', $route->getActionName());
    }

    public function test_create_businesses_reengagement_campaigns_publish_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.143');

        $this->assertNotNull($route);
        $this->assertContains('POST', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/reengagement-campaigns/{campaign}/publish', $route->uri());
        $this->assertSame(CustomerEngagementController::class.'@createBusinessesReengagementCampaignsPublish', $route->getActionName());
    }

    public function test_get_businesses_greeting_automations_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.144');

        $this->assertNotNull($route);
        $this->assertContains('GET', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/greeting-automations', $route->uri());
        $this->assertSame(CustomerEngagementController::class.'@getBusinessesGreetingAutomations', $route->getActionName());
    }

    public function test_create_businesses_greeting_automations_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.145');

        $this->assertNotNull($route);
        $this->assertContains('POST', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/greeting-automations', $route->uri());
        $this->assertSame(CustomerEngagementController::class.'@createBusinessesGreetingAutomations', $route->getActionName());
    }

    public function test_update_businesses_greeting_automations_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.146');

        $this->assertNotNull($route);
        $this->assertContains('PUT', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/greeting-automations/{automation}', $route->uri());
        $this->assertSame(CustomerEngagementController::class.'@updateBusinessesGreetingAutomations', $route->getActionName());
    }

    public function test_get_businesses_reengagement_analytics_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.147');

        $this->assertNotNull($route);
        $this->assertContains('GET', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/reengagement-analytics', $route->uri());
        $this->assertSame(CustomerEngagementController::class.'@getBusinessesReengagementAnalytics', $route->getActionName());
    }
}
