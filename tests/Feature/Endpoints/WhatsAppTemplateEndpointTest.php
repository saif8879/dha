<?php

namespace Tests\Feature\Endpoints;

use App\Http\Controllers\Api\V1\WhatsAppTemplateController;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class WhatsAppTemplateEndpointTest extends TestCase
{
    public function test_get_businesses_whatsapp_templates_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.104');

        $this->assertNotNull($route);
        $this->assertContains('GET', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/whatsapp/templates', $route->uri());
        $this->assertSame(WhatsAppTemplateController::class.'@getBusinessesWhatsappTemplates', $route->getActionName());
    }

    public function test_create_businesses_whatsapp_templates_sync_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.105');

        $this->assertNotNull($route);
        $this->assertContains('POST', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/whatsapp/templates/sync', $route->uri());
        $this->assertSame(WhatsAppTemplateController::class.'@createBusinessesWhatsappTemplatesSync', $route->getActionName());
    }
}
