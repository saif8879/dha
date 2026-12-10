<?php

namespace Tests\Feature\Endpoints;

use App\Http\Controllers\Api\V1\ContentController;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ContentEndpointTest extends TestCase
{
    public function test_get_businesses_content_projects_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.148');

        $this->assertNotNull($route);
        $this->assertContains('GET', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/content-projects', $route->uri());
        $this->assertSame(ContentController::class.'@getBusinessesContentProjects', $route->getActionName());
    }

    public function test_create_businesses_content_projects_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.149');

        $this->assertNotNull($route);
        $this->assertContains('POST', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/content-projects', $route->uri());
        $this->assertSame(ContentController::class.'@createBusinessesContentProjects', $route->getActionName());
    }

    public function test_create_businesses_content_prompts_generate_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.150');

        $this->assertNotNull($route);
        $this->assertContains('POST', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/content/prompts/generate', $route->uri());
        $this->assertSame(ContentController::class.'@createBusinessesContentPromptsGenerate', $route->getActionName());
    }

    public function test_get_businesses_content_prompts_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.151');

        $this->assertNotNull($route);
        $this->assertContains('GET', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/content-prompts', $route->uri());
        $this->assertSame(ContentController::class.'@getBusinessesContentPrompts', $route->getActionName());
    }

    public function test_create_businesses_images_generate_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.152');

        $this->assertNotNull($route);
        $this->assertContains('POST', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/images/generate', $route->uri());
        $this->assertSame(ContentController::class.'@createBusinessesImagesGenerate', $route->getActionName());
    }

    public function test_get_businesses_generations_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.153');

        $this->assertNotNull($route);
        $this->assertContains('GET', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/generations/{generation}', $route->uri());
        $this->assertSame(ContentController::class.'@getBusinessesGenerations', $route->getActionName());
    }

    public function test_create_businesses_images_variations_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.154');

        $this->assertNotNull($route);
        $this->assertContains('POST', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/images/{asset}/variations', $route->uri());
        $this->assertSame(ContentController::class.'@createBusinessesImagesVariations', $route->getActionName());
    }

    public function test_create_businesses_videos_generate_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.155');

        $this->assertNotNull($route);
        $this->assertContains('POST', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/videos/generate', $route->uri());
        $this->assertSame(ContentController::class.'@createBusinessesVideosGenerate', $route->getActionName());
    }

    public function test_get_businesses_generated_assets_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.156');

        $this->assertNotNull($route);
        $this->assertContains('GET', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/generated-assets/{asset}', $route->uri());
        $this->assertSame(ContentController::class.'@getBusinessesGeneratedAssets', $route->getActionName());
    }

    public function test_delete_businesses_generated_assets_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.157');

        $this->assertNotNull($route);
        $this->assertContains('DELETE', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/generated-assets/{asset}', $route->uri());
        $this->assertSame(ContentController::class.'@deleteBusinessesGeneratedAssets', $route->getActionName());
    }

    public function test_get_businesses_brand_kits_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.158');

        $this->assertNotNull($route);
        $this->assertContains('GET', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/brand-kits', $route->uri());
        $this->assertSame(ContentController::class.'@getBusinessesBrandKits', $route->getActionName());
    }

    public function test_create_businesses_brand_kits_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.159');

        $this->assertNotNull($route);
        $this->assertContains('POST', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/brand-kits', $route->uri());
        $this->assertSame(ContentController::class.'@createBusinessesBrandKits', $route->getActionName());
    }

    public function test_get_businesses_social_accounts_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.160');

        $this->assertNotNull($route);
        $this->assertContains('GET', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/social-accounts', $route->uri());
        $this->assertSame(ContentController::class.'@getBusinessesSocialAccounts', $route->getActionName());
    }
}
