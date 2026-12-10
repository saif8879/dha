<?php

namespace Tests\Feature\Endpoints;

use App\Http\Controllers\Api\V1\SupportController;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class SupportEndpointTest extends TestCase
{
    public function test_create_businesses_product_trainings_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.201');

        $this->assertNotNull($route);
        $this->assertContains('POST', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/product-trainings', $route->uri());
        $this->assertSame(SupportController::class.'@createBusinessesProductTrainings', $route->getActionName());
    }

    public function test_get_businesses_product_trainings_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.202');

        $this->assertNotNull($route);
        $this->assertContains('GET', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/product-trainings/{booking}', $route->uri());
        $this->assertSame(SupportController::class.'@getBusinessesProductTrainings', $route->getActionName());
    }

    public function test_get_businesses_product_trainings2_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.203');

        $this->assertNotNull($route);
        $this->assertContains('GET', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/product-trainings', $route->uri());
        $this->assertSame(SupportController::class.'@getBusinessesProductTrainings2', $route->getActionName());
    }

    public function test_create_support_tickets_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.204');

        $this->assertNotNull($route);
        $this->assertContains('POST', $route->methods());
        $this->assertSame('api/v1/support-tickets', $route->uri());
        $this->assertSame(SupportController::class.'@createSupportTickets', $route->getActionName());
    }

    public function test_get_support_tickets_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.205');

        $this->assertNotNull($route);
        $this->assertContains('GET', $route->methods());
        $this->assertSame('api/v1/support-tickets', $route->uri());
        $this->assertSame(SupportController::class.'@getSupportTickets', $route->getActionName());
    }

    public function test_get_support_tickets2_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.206');

        $this->assertNotNull($route);
        $this->assertContains('GET', $route->methods());
        $this->assertSame('api/v1/support-tickets/{ticket}', $route->uri());
        $this->assertSame(SupportController::class.'@getSupportTickets2', $route->getActionName());
    }

    public function test_create_support_tickets_messages_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.207');

        $this->assertNotNull($route);
        $this->assertContains('POST', $route->methods());
        $this->assertSame('api/v1/support-tickets/{ticket}/messages', $route->uri());
        $this->assertSame(SupportController::class.'@createSupportTicketsMessages', $route->getActionName());
    }

    public function test_get_me_security_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.208');

        $this->assertNotNull($route);
        $this->assertContains('GET', $route->methods());
        $this->assertSame('api/v1/me/security', $route->uri());
        $this->assertSame(SupportController::class.'@getMeSecurity', $route->getActionName());
    }

    public function test_update_me_password_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.209');

        $this->assertNotNull($route);
        $this->assertContains('PUT', $route->methods());
        $this->assertSame('api/v1/me/password', $route->uri());
        $this->assertSame(SupportController::class.'@updateMePassword', $route->getActionName());
    }
}
