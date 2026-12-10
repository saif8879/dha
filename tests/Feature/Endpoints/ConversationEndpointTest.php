<?php

namespace Tests\Feature\Endpoints;

use App\Http\Controllers\Api\V1\ConversationController;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ConversationEndpointTest extends TestCase
{
    public function test_get_businesses_conversations_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.095');

        $this->assertNotNull($route);
        $this->assertContains('GET', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/conversations', $route->uri());
        $this->assertSame(ConversationController::class.'@getBusinessesConversations', $route->getActionName());
    }

    public function test_get_businesses_conversations2_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.096');

        $this->assertNotNull($route);
        $this->assertContains('GET', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/conversations/{conversation}', $route->uri());
        $this->assertSame(ConversationController::class.'@getBusinessesConversations2', $route->getActionName());
    }

    public function test_get_businesses_conversations_messages_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.097');

        $this->assertNotNull($route);
        $this->assertContains('GET', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/conversations/{conversation}/messages', $route->uri());
        $this->assertSame(ConversationController::class.'@getBusinessesConversationsMessages', $route->getActionName());
    }

    public function test_create_businesses_conversations_messages_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.098');

        $this->assertNotNull($route);
        $this->assertContains('POST', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/conversations/{conversation}/messages', $route->uri());
        $this->assertSame(ConversationController::class.'@createBusinessesConversationsMessages', $route->getActionName());
    }

    public function test_create_businesses_conversations_ai_suggestion_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.099');

        $this->assertNotNull($route);
        $this->assertContains('POST', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/conversations/{conversation}/ai-suggestion', $route->uri());
        $this->assertSame(ConversationController::class.'@createBusinessesConversationsAiSuggestion', $route->getActionName());
    }

    public function test_create_conversations_ai_suggestion_send_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.100');

        $this->assertNotNull($route);
        $this->assertContains('POST', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/conversations/{conversation}/ai-suggestion/{generation}/send', $route->uri());
        $this->assertSame(ConversationController::class.'@createConversationsAiSuggestionSend', $route->getActionName());
    }

    public function test_create_businesses_conversations_takeover_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.101');

        $this->assertNotNull($route);
        $this->assertContains('POST', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/conversations/{conversation}/takeover', $route->uri());
        $this->assertSame(ConversationController::class.'@createBusinessesConversationsTakeover', $route->getActionName());
    }

    public function test_create_conversations_release_to_ai_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.102');

        $this->assertNotNull($route);
        $this->assertContains('POST', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/conversations/{conversation}/release-to-ai', $route->uri());
        $this->assertSame(ConversationController::class.'@createConversationsReleaseToAi', $route->getActionName());
    }

    public function test_create_businesses_conversations_resolve_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.103');

        $this->assertNotNull($route);
        $this->assertContains('POST', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/conversations/{conversation}/resolve', $route->uri());
        $this->assertSame(ConversationController::class.'@createBusinessesConversationsResolve', $route->getActionName());
    }
}
