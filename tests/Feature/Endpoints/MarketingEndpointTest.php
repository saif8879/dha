<?php

namespace Tests\Feature\Endpoints;

use App\Http\Controllers\Api\V1\MarketingController;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class MarketingEndpointTest extends TestCase
{
    public function test_create_businesses_social_accounts_connect_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.161');

        $this->assertNotNull($route);
        $this->assertContains('POST', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/social-accounts/{provider}/connect', $route->uri());
        $this->assertSame(MarketingController::class.'@createBusinessesSocialAccountsConnect', $route->getActionName());
    }

    public function test_create_businesses_social_accounts_callback_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.162');

        $this->assertNotNull($route);
        $this->assertContains('POST', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/social-accounts/{provider}/callback', $route->uri());
        $this->assertSame(MarketingController::class.'@createBusinessesSocialAccountsCallback', $route->getActionName());
    }

    public function test_create_businesses_social_accounts_disconnect_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.163');

        $this->assertNotNull($route);
        $this->assertContains('POST', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/social-accounts/{account}/disconnect', $route->uri());
        $this->assertSame(MarketingController::class.'@createBusinessesSocialAccountsDisconnect', $route->getActionName());
    }

    public function test_get_businesses_ad_accounts_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.164');

        $this->assertNotNull($route);
        $this->assertContains('GET', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/ad-accounts', $route->uri());
        $this->assertSame(MarketingController::class.'@getBusinessesAdAccounts', $route->getActionName());
    }

    public function test_create_businesses_ad_campaigns_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.165');

        $this->assertNotNull($route);
        $this->assertContains('POST', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/ad-campaigns', $route->uri());
        $this->assertSame(MarketingController::class.'@createBusinessesAdCampaigns', $route->getActionName());
    }

    public function test_create_ad_campaigns_ad_sets_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.166');

        $this->assertNotNull($route);
        $this->assertContains('POST', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/ad-campaigns/{campaign}/ad-sets', $route->uri());
        $this->assertSame(MarketingController::class.'@createAdCampaignsAdSets', $route->getActionName());
    }

    public function test_create_businesses_ad_campaigns_creatives_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.167');

        $this->assertNotNull($route);
        $this->assertContains('POST', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/ad-campaigns/{campaign}/creatives', $route->uri());
        $this->assertSame(MarketingController::class.'@createBusinessesAdCampaignsCreatives', $route->getActionName());
    }

    public function test_get_businesses_ad_campaigns_review_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.168');

        $this->assertNotNull($route);
        $this->assertContains('GET', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/ad-campaigns/{campaign}/review', $route->uri());
        $this->assertSame(MarketingController::class.'@getBusinessesAdCampaignsReview', $route->getActionName());
    }

    public function test_create_businesses_ad_campaigns_publish_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.169');

        $this->assertNotNull($route);
        $this->assertContains('POST', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/ad-campaigns/{campaign}/publish', $route->uri());
        $this->assertSame(MarketingController::class.'@createBusinessesAdCampaignsPublish', $route->getActionName());
    }

    public function test_get_businesses_ad_campaigns_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.170');

        $this->assertNotNull($route);
        $this->assertContains('GET', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/ad-campaigns', $route->uri());
        $this->assertSame(MarketingController::class.'@getBusinessesAdCampaigns', $route->getActionName());
    }

    public function test_get_businesses_ad_campaigns_performance_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.171');

        $this->assertNotNull($route);
        $this->assertContains('GET', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/ad-campaigns/{campaign}/performance', $route->uri());
        $this->assertSame(MarketingController::class.'@getBusinessesAdCampaignsPerformance', $route->getActionName());
    }

    public function test_get_businesses_meta_leads_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.172');

        $this->assertNotNull($route);
        $this->assertContains('GET', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/meta-leads', $route->uri());
        $this->assertSame(MarketingController::class.'@getBusinessesMetaLeads', $route->getActionName());
    }

    public function test_get_businesses_meta_leads2_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.173');

        $this->assertNotNull($route);
        $this->assertContains('GET', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/meta-leads/{lead}', $route->uri());
        $this->assertSame(MarketingController::class.'@getBusinessesMetaLeads2', $route->getActionName());
    }

    public function test_create_webhooks_meta_lead_ads_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.174');

        $this->assertNotNull($route);
        $this->assertContains('POST', $route->methods());
        $this->assertSame('api/v1/webhooks/meta/lead-ads', $route->uri());
        $this->assertSame(MarketingController::class.'@createWebhooksMetaLeadAds', $route->getActionName());
    }
}
