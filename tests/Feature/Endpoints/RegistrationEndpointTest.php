<?php

namespace Tests\Feature\Endpoints;

use App\Http\Controllers\Api\V1\RegistrationController;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class RegistrationEndpointTest extends TestCase
{
    public function test_create_auth_register_start_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.002');

        $this->assertNotNull($route);
        $this->assertContains('POST', $route->methods());
        $this->assertSame('api/v1/auth/register/start', $route->uri());
        $this->assertSame(RegistrationController::class.'@createAuthRegisterStart', $route->getActionName());
    }

    public function test_create_auth_register_resend_otp_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.003');

        $this->assertNotNull($route);
        $this->assertContains('POST', $route->methods());
        $this->assertSame('api/v1/auth/register/resend-otp', $route->uri());
        $this->assertSame(RegistrationController::class.'@createAuthRegisterResendOtp', $route->getActionName());
    }

    public function test_create_auth_register_verify_email_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.004');

        $this->assertNotNull($route);
        $this->assertContains('POST', $route->methods());
        $this->assertSame('api/v1/auth/register/verify-email', $route->uri());
        $this->assertSame(RegistrationController::class.'@createAuthRegisterVerifyEmail', $route->getActionName());
    }

    public function test_create_auth_register_verify_mobile_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.005');

        $this->assertNotNull($route);
        $this->assertContains('POST', $route->methods());
        $this->assertSame('api/v1/auth/register/verify-mobile', $route->uri());
        $this->assertSame(RegistrationController::class.'@createAuthRegisterVerifyMobile', $route->getActionName());
    }

    public function test_update_auth_register_organization_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.006');

        $this->assertNotNull($route);
        $this->assertContains('PUT', $route->methods());
        $this->assertSame('api/v1/auth/register/organization', $route->uri());
        $this->assertSame(RegistrationController::class.'@updateAuthRegisterOrganization', $route->getActionName());
    }

    public function test_update_auth_register_customer_sources_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.007');

        $this->assertNotNull($route);
        $this->assertContains('PUT', $route->methods());
        $this->assertSame('api/v1/auth/register/customer-sources', $route->uri());
        $this->assertSame(RegistrationController::class.'@updateAuthRegisterCustomerSources', $route->getActionName());
    }

    public function test_update_auth_register_tools_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.008');

        $this->assertNotNull($route);
        $this->assertContains('PUT', $route->methods());
        $this->assertSame('api/v1/auth/register/tools', $route->uri());
        $this->assertSame(RegistrationController::class.'@updateAuthRegisterTools', $route->getActionName());
    }

    public function test_update_auth_register_discovery_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.009');

        $this->assertNotNull($route);
        $this->assertContains('PUT', $route->methods());
        $this->assertSame('api/v1/auth/register/discovery', $route->uri());
        $this->assertSame(RegistrationController::class.'@updateAuthRegisterDiscovery', $route->getActionName());
    }

    public function test_update_auth_register_role_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.010');

        $this->assertNotNull($route);
        $this->assertContains('PUT', $route->methods());
        $this->assertSame('api/v1/auth/register/role', $route->uri());
        $this->assertSame(RegistrationController::class.'@updateAuthRegisterRole', $route->getActionName());
    }

    public function test_create_auth_register_complete_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.011');

        $this->assertNotNull($route);
        $this->assertContains('POST', $route->methods());
        $this->assertSame('api/v1/auth/register/complete', $route->uri());
        $this->assertSame(RegistrationController::class.'@createAuthRegisterComplete', $route->getActionName());
    }
}
