<?php

namespace Tests\Feature\Endpoints;

use App\Http\Controllers\Api\V1\AiSettingController;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AiSettingEndpointTest extends TestCase
{
    public function test_get_ai_models_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.110');

        $this->assertNotNull($route);
        $this->assertContains('GET', $route->methods());
        $this->assertSame('api/v1/ai/models', $route->uri());
        $this->assertSame(AiSettingController::class.'@getAiModels', $route->getActionName());
    }

    public function test_get_businesses_ai_settings_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.111');

        $this->assertNotNull($route);
        $this->assertContains('GET', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/ai/settings', $route->uri());
        $this->assertSame(AiSettingController::class.'@getBusinessesAiSettings', $route->getActionName());
    }

    public function test_update_businesses_ai_settings_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.112');

        $this->assertNotNull($route);
        $this->assertContains('PUT', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/ai/settings', $route->uri());
        $this->assertSame(AiSettingController::class.'@updateBusinessesAiSettings', $route->getActionName());
    }
}
