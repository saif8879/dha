<?php

namespace Tests\Feature\Endpoints;

use App\Http\Controllers\Api\V1\AuthenticationController;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AuthenticationEndpointTest extends TestCase
{
    public function test_create_auth_login_request_otp_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.012');

        $this->assertNotNull($route);
        $this->assertContains('POST', $route->methods());
        $this->assertSame('api/v1/auth/login/request-otp', $route->uri());
        $this->assertSame(AuthenticationController::class.'@createAuthLoginRequestOtp', $route->getActionName());
    }

    public function test_create_auth_login_verify_otp_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.013');

        $this->assertNotNull($route);
        $this->assertContains('POST', $route->methods());
        $this->assertSame('api/v1/auth/login/verify-otp', $route->uri());
        $this->assertSame(AuthenticationController::class.'@createAuthLoginVerifyOtp', $route->getActionName());
    }

    public function test_create_auth_token_refresh_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.014');

        $this->assertNotNull($route);
        $this->assertContains('POST', $route->methods());
        $this->assertSame('api/v1/auth/token/refresh', $route->uri());
        $this->assertSame(AuthenticationController::class.'@createAuthTokenRefresh', $route->getActionName());
    }

    public function test_create_auth_logout_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.015');

        $this->assertNotNull($route);
        $this->assertContains('POST', $route->methods());
        $this->assertSame('api/v1/auth/logout', $route->uri());
        $this->assertSame(AuthenticationController::class.'@createAuthLogout', $route->getActionName());
    }

    public function test_create_auth_logout_all_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.016');

        $this->assertNotNull($route);
        $this->assertContains('POST', $route->methods());
        $this->assertSame('api/v1/auth/logout-all', $route->uri());
        $this->assertSame(AuthenticationController::class.'@createAuthLogoutAll', $route->getActionName());
    }

    public function test_get_auth_access_help_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.017');

        $this->assertNotNull($route);
        $this->assertContains('GET', $route->methods());
        $this->assertSame('api/v1/auth/access-help', $route->uri());
        $this->assertSame(AuthenticationController::class.'@getAuthAccessHelp', $route->getActionName());
    }

    public function test_create_auth_access_help_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.018');

        $this->assertNotNull($route);
        $this->assertContains('POST', $route->methods());
        $this->assertSame('api/v1/auth/access-help', $route->uri());
        $this->assertSame(AuthenticationController::class.'@createAuthAccessHelp', $route->getActionName());
    }
}
