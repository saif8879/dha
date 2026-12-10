<?php

namespace Tests\Feature\Endpoints;

use App\Http\Controllers\Api\V1\AccountController;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AccountEndpointTest extends TestCase
{
    public function test_create_me2_fa_setup_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.210');

        $this->assertNotNull($route);
        $this->assertContains('POST', $route->methods());
        $this->assertSame('api/v1/me/2fa/setup', $route->uri());
        $this->assertSame(AccountController::class.'@createMe2FaSetup', $route->getActionName());
    }

    public function test_create_me2_fa_verify_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.211');

        $this->assertNotNull($route);
        $this->assertContains('POST', $route->methods());
        $this->assertSame('api/v1/me/2fa/verify', $route->uri());
        $this->assertSame(AccountController::class.'@createMe2FaVerify', $route->getActionName());
    }

    public function test_delete_me2_fa_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.212');

        $this->assertNotNull($route);
        $this->assertContains('DELETE', $route->methods());
        $this->assertSame('api/v1/me/2fa', $route->uri());
        $this->assertSame(AccountController::class.'@deleteMe2Fa', $route->getActionName());
    }

    public function test_get_me_sessions_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.213');

        $this->assertNotNull($route);
        $this->assertContains('GET', $route->methods());
        $this->assertSame('api/v1/me/sessions', $route->uri());
        $this->assertSame(AccountController::class.'@getMeSessions', $route->getActionName());
    }

    public function test_delete_me_sessions_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.214');

        $this->assertNotNull($route);
        $this->assertContains('DELETE', $route->methods());
        $this->assertSame('api/v1/me/sessions/{session}', $route->uri());
        $this->assertSame(AccountController::class.'@deleteMeSessions', $route->getActionName());
    }

    public function test_get_me_privacy_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.215');

        $this->assertNotNull($route);
        $this->assertContains('GET', $route->methods());
        $this->assertSame('api/v1/me/privacy', $route->uri());
        $this->assertSame(AccountController::class.'@getMePrivacy', $route->getActionName());
    }

    public function test_get_businesses_connected_apps_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.216');

        $this->assertNotNull($route);
        $this->assertContains('GET', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/connected-apps', $route->uri());
        $this->assertSame(AccountController::class.'@getBusinessesConnectedApps', $route->getActionName());
    }

    public function test_create_data_exports_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.217');

        $this->assertNotNull($route);
        $this->assertContains('POST', $route->methods());
        $this->assertSame('api/v1/data-exports', $route->uri());
        $this->assertSame(AccountController::class.'@createDataExports', $route->getActionName());
    }

    public function test_get_data_exports_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.218');

        $this->assertNotNull($route);
        $this->assertContains('GET', $route->methods());
        $this->assertSame('api/v1/data-exports/{export}', $route->uri());
        $this->assertSame(AccountController::class.'@getDataExports', $route->getActionName());
    }

    public function test_create_account_deletion_requests_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.219');

        $this->assertNotNull($route);
        $this->assertContains('POST', $route->methods());
        $this->assertSame('api/v1/account-deletion-requests', $route->uri());
        $this->assertSame(AccountController::class.'@createAccountDeletionRequests', $route->getActionName());
    }

    public function test_delete_account_deletion_requests_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.220');

        $this->assertNotNull($route);
        $this->assertContains('DELETE', $route->methods());
        $this->assertSame('api/v1/account-deletion-requests/{request}', $route->uri());
        $this->assertSame(AccountController::class.'@deleteAccountDeletionRequests', $route->getActionName());
    }
}
