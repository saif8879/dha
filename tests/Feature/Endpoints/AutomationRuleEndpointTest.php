<?php

namespace Tests\Feature\Endpoints;

use App\Http\Controllers\Api\V1\AutomationRuleController;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AutomationRuleEndpointTest extends TestCase
{
    public function test_get_businesses_whatsapp_automation_rules_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.106');

        $this->assertNotNull($route);
        $this->assertContains('GET', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/whatsapp/automation-rules', $route->uri());
        $this->assertSame(AutomationRuleController::class.'@getBusinessesWhatsappAutomationRules', $route->getActionName());
    }

    public function test_create_businesses_whatsapp_automation_rules_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.107');

        $this->assertNotNull($route);
        $this->assertContains('POST', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/whatsapp/automation-rules', $route->uri());
        $this->assertSame(AutomationRuleController::class.'@createBusinessesWhatsappAutomationRules', $route->getActionName());
    }

    public function test_update_businesses_whatsapp_automation_rules_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.108');

        $this->assertNotNull($route);
        $this->assertContains('PUT', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/whatsapp/automation-rules/{rule}', $route->uri());
        $this->assertSame(AutomationRuleController::class.'@updateBusinessesWhatsappAutomationRules', $route->getActionName());
    }

    public function test_create_whatsapp_automation_rules_test_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.109');

        $this->assertNotNull($route);
        $this->assertContains('POST', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/whatsapp/automation-rules/{rule}/test', $route->uri());
        $this->assertSame(AutomationRuleController::class.'@createWhatsappAutomationRulesTest', $route->getActionName());
    }
}
