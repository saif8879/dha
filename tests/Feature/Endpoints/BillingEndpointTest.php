<?php

namespace Tests\Feature\Endpoints;

use App\Http\Controllers\Api\V1\BillingController;
use App\Http\Controllers\Api\V1\InstamojoCreditController;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class BillingEndpointTest extends TestCase
{
    public function test_get_plans_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.175');

        $this->assertNotNull($route);
        $this->assertContains('GET', $route->methods());
        $this->assertSame('api/v1/plans', $route->uri());
        $this->assertSame(BillingController::class.'@getPlans', $route->getActionName());
    }

    public function test_get_businesses_plan_usage_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.176');

        $this->assertNotNull($route);
        $this->assertContains('GET', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/plan-usage', $route->uri());
        $this->assertSame(BillingController::class.'@getBusinessesPlanUsage', $route->getActionName());
    }

    public function test_create_businesses_subscription_preview_change_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.177');

        $this->assertNotNull($route);
        $this->assertContains('POST', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/subscription/preview-change', $route->uri());
        $this->assertSame(BillingController::class.'@createBusinessesSubscriptionPreviewChange', $route->getActionName());
    }

    public function test_create_businesses_subscription_change_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.178');

        $this->assertNotNull($route);
        $this->assertContains('POST', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/subscription/change', $route->uri());
        $this->assertSame(BillingController::class.'@createBusinessesSubscriptionChange', $route->getActionName());
    }

    public function test_get_businesses_credits_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.179');

        $this->assertNotNull($route);
        $this->assertContains('GET', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/credits', $route->uri());
        $this->assertSame(BillingController::class.'@getBusinessesCredits', $route->getActionName());
    }

    public function test_get_businesses_credit_transactions_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.180');

        $this->assertNotNull($route);
        $this->assertContains('GET', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/credit-transactions', $route->uri());
        $this->assertSame(BillingController::class.'@getBusinessesCreditTransactions', $route->getActionName());
    }

    public function test_get_credit_packs_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.181');

        $this->assertNotNull($route);
        $this->assertContains('GET', $route->methods());
        $this->assertSame('api/v1/credit-packs', $route->uri());
        $this->assertSame(BillingController::class.'@getCreditPacks', $route->getActionName());
    }

    public function test_create_businesses_credit_orders_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.182');

        $this->assertNotNull($route);
        $this->assertContains('POST', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/credit-orders', $route->uri());
        $this->assertSame(InstamojoCreditController::class.'@create', $route->getActionName());
    }

    public function test_create_businesses_orders_payment_session_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.183');

        $this->assertNotNull($route);
        $this->assertContains('POST', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/orders/{order}/payment-session', $route->uri());
        $this->assertSame(BillingController::class.'@createBusinessesOrdersPaymentSession', $route->getActionName());
    }

    public function test_get_businesses_orders_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.184');

        $this->assertNotNull($route);
        $this->assertContains('GET', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/orders/{order}', $route->uri());
        $this->assertSame(BillingController::class.'@getBusinessesOrders', $route->getActionName());
    }

    public function test_create_webhooks_payments_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.185');

        $this->assertNotNull($route);
        $this->assertContains('POST', $route->methods());
        $this->assertSame('api/v1/webhooks/payments/{provider}', $route->uri());
        $this->assertSame(BillingController::class.'@createWebhooksPayments', $route->getActionName());
    }

    public function test_get_businesses_subscription_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.186');

        $this->assertNotNull($route);
        $this->assertContains('GET', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/subscription', $route->uri());
        $this->assertSame(BillingController::class.'@getBusinessesSubscription', $route->getActionName());
    }

    public function test_create_businesses_subscription_cancel_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.187');

        $this->assertNotNull($route);
        $this->assertContains('POST', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/subscription/cancel', $route->uri());
        $this->assertSame(BillingController::class.'@createBusinessesSubscriptionCancel', $route->getActionName());
    }

    public function test_create_businesses_subscription_resume_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.188');

        $this->assertNotNull($route);
        $this->assertContains('POST', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/subscription/resume', $route->uri());
        $this->assertSame(BillingController::class.'@createBusinessesSubscriptionResume', $route->getActionName());
    }

    public function test_get_businesses_invoices_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.189');

        $this->assertNotNull($route);
        $this->assertContains('GET', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/invoices', $route->uri());
        $this->assertSame(BillingController::class.'@getBusinessesInvoices', $route->getActionName());
    }

    public function test_get_businesses_invoices2_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.190');

        $this->assertNotNull($route);
        $this->assertContains('GET', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/invoices/{invoice}', $route->uri());
        $this->assertSame(BillingController::class.'@getBusinessesInvoices2', $route->getActionName());
    }

    public function test_get_businesses_invoices_download_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.191');

        $this->assertNotNull($route);
        $this->assertContains('GET', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/invoices/{invoice}/download', $route->uri());
        $this->assertSame(BillingController::class.'@getBusinessesInvoicesDownload', $route->getActionName());
    }
}
