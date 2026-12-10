<?php

namespace Tests\Feature\Endpoints;

use App\Http\Controllers\Api\V1\AssignmentRuleController;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AssignmentRuleEndpointTest extends TestCase
{
    public function test_get_businesses_assignment_rules_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.060');

        $this->assertNotNull($route);
        $this->assertContains('GET', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/assignment-rules', $route->uri());
        $this->assertSame(AssignmentRuleController::class.'@getBusinessesAssignmentRules', $route->getActionName());
    }

    public function test_create_businesses_assignment_rules_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.061');

        $this->assertNotNull($route);
        $this->assertContains('POST', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/assignment-rules', $route->uri());
        $this->assertSame(AssignmentRuleController::class.'@createBusinessesAssignmentRules', $route->getActionName());
    }

    public function test_update_businesses_assignment_rules_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.062');

        $this->assertNotNull($route);
        $this->assertContains('PUT', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/assignment-rules/{rule}', $route->uri());
        $this->assertSame(AssignmentRuleController::class.'@updateBusinessesAssignmentRules', $route->getActionName());
    }

    public function test_create_businesses_assignment_rules_simulate_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.063');

        $this->assertNotNull($route);
        $this->assertContains('POST', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/assignment-rules/simulate', $route->uri());
        $this->assertSame(AssignmentRuleController::class.'@createBusinessesAssignmentRulesSimulate', $route->getActionName());
    }
}
