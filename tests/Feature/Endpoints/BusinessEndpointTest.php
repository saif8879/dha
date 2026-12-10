<?php

namespace Tests\Feature\Endpoints;

use App\Http\Controllers\Api\V1\BusinessController;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class BusinessEndpointTest extends TestCase
{
    public function test_get_businesses_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.020');

        $this->assertNotNull($route);
        $this->assertContains('GET', $route->methods());
        $this->assertSame('api/v1/businesses', $route->uri());
        $this->assertSame(BusinessController::class.'@getBusinesses', $route->getActionName());
    }

    public function test_create_businesses_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.021');

        $this->assertNotNull($route);
        $this->assertContains('POST', $route->methods());
        $this->assertSame('api/v1/businesses', $route->uri());
        $this->assertSame(BusinessController::class.'@createBusinesses', $route->getActionName());
    }

    public function test_get_businesses2_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.022');

        $this->assertNotNull($route);
        $this->assertContains('GET', $route->methods());
        $this->assertSame('api/v1/businesses/{business}', $route->uri());
        $this->assertSame(BusinessController::class.'@getBusinesses2', $route->getActionName());
    }

    public function test_update_businesses_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.023');

        $this->assertNotNull($route);
        $this->assertContains('PUT', $route->methods());
        $this->assertSame('api/v1/businesses/{business}', $route->uri());
        $this->assertSame(BusinessController::class.'@updateBusinesses', $route->getActionName());
    }

    public function test_delete_businesses_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.024');

        $this->assertNotNull($route);
        $this->assertContains('DELETE', $route->methods());
        $this->assertSame('api/v1/businesses/{business}', $route->uri());
        $this->assertSame(BusinessController::class.'@deleteBusinesses', $route->getActionName());
    }

    public function test_create_businesses_logo_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.025');

        $this->assertNotNull($route);
        $this->assertContains('POST', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/logo', $route->uri());
        $this->assertSame(BusinessController::class.'@createBusinessesLogo', $route->getActionName());
    }

    public function test_get_businesses_profile_completion_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.026');

        $this->assertNotNull($route);
        $this->assertContains('GET', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/profile-completion', $route->uri());
        $this->assertSame(BusinessController::class.'@getBusinessesProfileCompletion', $route->getActionName());
    }

    public function test_update_businesses_address_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.027');

        $this->assertNotNull($route);
        $this->assertContains('PUT', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/address', $route->uri());
        $this->assertSame(BusinessController::class.'@updateBusinessesAddress', $route->getActionName());
    }

    public function test_update_businesses_social_links_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.028');

        $this->assertNotNull($route);
        $this->assertContains('PUT', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/social-links', $route->uri());
        $this->assertSame(BusinessController::class.'@updateBusinessesSocialLinks', $route->getActionName());
    }

    public function test_update_businesses_working_hours_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.029');

        $this->assertNotNull($route);
        $this->assertContains('PUT', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/working-hours', $route->uri());
        $this->assertSame(BusinessController::class.'@updateBusinessesWorkingHours', $route->getActionName());
    }

    public function test_get_businesses_settings_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.030');

        $this->assertNotNull($route);
        $this->assertContains('GET', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/settings', $route->uri());
        $this->assertSame(BusinessController::class.'@getBusinessesSettings', $route->getActionName());
    }

    public function test_update_businesses_settings_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.031');

        $this->assertNotNull($route);
        $this->assertContains('PUT', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/settings', $route->uri());
        $this->assertSame(BusinessController::class.'@updateBusinessesSettings', $route->getActionName());
    }
}
