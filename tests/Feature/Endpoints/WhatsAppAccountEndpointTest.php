<?php

namespace Tests\Feature\Endpoints;

use App\Http\Controllers\Api\V1\WhatsAppAccountController;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class WhatsAppAccountEndpointTest extends TestCase
{
    public function test_get_businesses_whatsapp_accounts_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.088');

        $this->assertNotNull($route);
        $this->assertContains('GET', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/whatsapp/accounts', $route->uri());
        $this->assertSame(WhatsAppAccountController::class.'@getBusinessesWhatsappAccounts', $route->getActionName());
    }

    public function test_create_whatsapp_embedded_signup_session_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.089');

        $this->assertNotNull($route);
        $this->assertContains('POST', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/whatsapp/embedded-signup/session', $route->uri());
        $this->assertSame(WhatsAppAccountController::class.'@createWhatsappEmbeddedSignupSession', $route->getActionName());
    }

    public function test_create_whatsapp_embedded_signup_complete_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.090');

        $this->assertNotNull($route);
        $this->assertContains('POST', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/whatsapp/embedded-signup/complete', $route->uri());
        $this->assertSame(WhatsAppAccountController::class.'@createWhatsappEmbeddedSignupComplete', $route->getActionName());
    }

    public function test_get_businesses_whatsapp_accounts2_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.091');

        $this->assertNotNull($route);
        $this->assertContains('GET', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/whatsapp/accounts/{account}', $route->uri());
        $this->assertSame(WhatsAppAccountController::class.'@getBusinessesWhatsappAccounts2', $route->getActionName());
    }

    public function test_create_businesses_whatsapp_accounts_disconnect_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.092');

        $this->assertNotNull($route);
        $this->assertContains('POST', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/whatsapp/accounts/{account}/disconnect', $route->uri());
        $this->assertSame(WhatsAppAccountController::class.'@createBusinessesWhatsappAccountsDisconnect', $route->getActionName());
    }

    public function test_create_webhooks_whatsapp_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.093');

        $this->assertNotNull($route);
        $this->assertContains('POST', $route->methods());
        $this->assertSame('api/v1/webhooks/whatsapp/{provider}', $route->uri());
        $this->assertSame(WhatsAppAccountController::class.'@createWebhooksWhatsapp', $route->getActionName());
    }

    public function test_get_webhooks_whatsapp_verify_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.094');

        $this->assertNotNull($route);
        $this->assertContains('GET', $route->methods());
        $this->assertSame('api/v1/webhooks/whatsapp/{provider}/verify', $route->uri());
        $this->assertSame(WhatsAppAccountController::class.'@getWebhooksWhatsappVerify', $route->getActionName());
    }
}
