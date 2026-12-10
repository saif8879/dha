<?php

namespace Tests\Feature\Endpoints;

use App\Http\Controllers\Api\V1\CustomerController;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class CustomerEndpointTest extends TestCase
{
    public function test_get_businesses_customers_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.128');

        $this->assertNotNull($route);
        $this->assertContains('GET', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/customers', $route->uri());
        $this->assertSame(CustomerController::class.'@getBusinessesCustomers', $route->getActionName());
    }

    public function test_create_businesses_customers_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.129');

        $this->assertNotNull($route);
        $this->assertContains('POST', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/customers', $route->uri());
        $this->assertSame(CustomerController::class.'@createBusinessesCustomers', $route->getActionName());
    }

    public function test_get_businesses_customers2_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.130');

        $this->assertNotNull($route);
        $this->assertContains('GET', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/customers/{customer}', $route->uri());
        $this->assertSame(CustomerController::class.'@getBusinessesCustomers2', $route->getActionName());
    }

    public function test_update_businesses_customers_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.131');

        $this->assertNotNull($route);
        $this->assertContains('PUT', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/customers/{customer}', $route->uri());
        $this->assertSame(CustomerController::class.'@updateBusinessesCustomers', $route->getActionName());
    }

    public function test_update_businesses_customers_preferences_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.132');

        $this->assertNotNull($route);
        $this->assertContains('PUT', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/customers/{customer}/preferences', $route->uri());
        $this->assertSame(CustomerController::class.'@updateBusinessesCustomersPreferences', $route->getActionName());
    }

    public function test_create_businesses_customers_consents_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.133');

        $this->assertNotNull($route);
        $this->assertContains('POST', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/customers/{customer}/consents', $route->uri());
        $this->assertSame(CustomerController::class.'@createBusinessesCustomersConsents', $route->getActionName());
    }

    public function test_create_businesses_feedback_requests_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.134');

        $this->assertNotNull($route);
        $this->assertContains('POST', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/feedback-requests', $route->uri());
        $this->assertSame(CustomerController::class.'@createBusinessesFeedbackRequests', $route->getActionName());
    }

    public function test_get_feedback_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.135');

        $this->assertNotNull($route);
        $this->assertContains('GET', $route->methods());
        $this->assertSame('api/v1/feedback/{token}', $route->uri());
        $this->assertSame(CustomerController::class.'@getFeedback', $route->getActionName());
    }

    public function test_create_feedback_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.136');

        $this->assertNotNull($route);
        $this->assertContains('POST', $route->methods());
        $this->assertSame('api/v1/feedback/{token}', $route->uri());
        $this->assertSame(CustomerController::class.'@createFeedback', $route->getActionName());
    }

    public function test_get_businesses_feedback_analysis_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.137');

        $this->assertNotNull($route);
        $this->assertContains('GET', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/feedback/{response}/analysis', $route->uri());
        $this->assertSame(CustomerController::class.'@getBusinessesFeedbackAnalysis', $route->getActionName());
    }

    public function test_get_businesses_customer_segments_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.138');

        $this->assertNotNull($route);
        $this->assertContains('GET', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/customer-segments', $route->uri());
        $this->assertSame(CustomerController::class.'@getBusinessesCustomerSegments', $route->getActionName());
    }

    public function test_get_businesses_reengagement_eligible_customers_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.139');

        $this->assertNotNull($route);
        $this->assertContains('GET', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/reengagement/eligible-customers', $route->uri());
        $this->assertSame(CustomerController::class.'@getBusinessesReengagementEligibleCustomers', $route->getActionName());
    }
}
