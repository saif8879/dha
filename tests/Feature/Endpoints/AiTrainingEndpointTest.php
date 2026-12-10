<?php

namespace Tests\Feature\Endpoints;

use App\Http\Controllers\Api\V1\AiTrainingController;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AiTrainingEndpointTest extends TestCase
{
    public function test_create_businesses_training_sessions_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.113');

        $this->assertNotNull($route);
        $this->assertContains('POST', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/training-sessions', $route->uri());
        $this->assertSame(AiTrainingController::class.'@createBusinessesTrainingSessions', $route->getActionName());
    }

    public function test_get_businesses_training_sessions_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.114');

        $this->assertNotNull($route);
        $this->assertContains('GET', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/training-sessions', $route->uri());
        $this->assertSame(AiTrainingController::class.'@getBusinessesTrainingSessions', $route->getActionName());
    }

    public function test_get_businesses_training_sessions2_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.115');

        $this->assertNotNull($route);
        $this->assertContains('GET', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/training-sessions/{session}', $route->uri());
        $this->assertSame(AiTrainingController::class.'@getBusinessesTrainingSessions2', $route->getActionName());
    }

    public function test_get_businesses_training_sessions_questions_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.116');

        $this->assertNotNull($route);
        $this->assertContains('GET', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/training-sessions/{session}/questions', $route->uri());
        $this->assertSame(AiTrainingController::class.'@getBusinessesTrainingSessionsQuestions', $route->getActionName());
    }

    public function test_update_businesses_training_sessions_answers_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.117');

        $this->assertNotNull($route);
        $this->assertContains('PUT', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/training-sessions/{session}/answers/{question}', $route->uri());
        $this->assertSame(AiTrainingController::class.'@updateBusinessesTrainingSessionsAnswers', $route->getActionName());
    }

    public function test_create_training_sessions_generate_questions_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.118');

        $this->assertNotNull($route);
        $this->assertContains('POST', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/training-sessions/{session}/generate-questions', $route->uri());
        $this->assertSame(AiTrainingController::class.'@createTrainingSessionsGenerateQuestions', $route->getActionName());
    }

    public function test_get_businesses_knowledge_sources_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.119');

        $this->assertNotNull($route);
        $this->assertContains('GET', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/knowledge-sources', $route->uri());
        $this->assertSame(AiTrainingController::class.'@getBusinessesKnowledgeSources', $route->getActionName());
    }

    public function test_create_businesses_knowledge_sources_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.120');

        $this->assertNotNull($route);
        $this->assertContains('POST', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/knowledge-sources', $route->uri());
        $this->assertSame(AiTrainingController::class.'@createBusinessesKnowledgeSources', $route->getActionName());
    }

    public function test_create_businesses_knowledge_sources_upload_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.121');

        $this->assertNotNull($route);
        $this->assertContains('POST', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/knowledge-sources/upload', $route->uri());
        $this->assertSame(AiTrainingController::class.'@createBusinessesKnowledgeSourcesUpload', $route->getActionName());
    }

    public function test_get_businesses_knowledge_sources2_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.122');

        $this->assertNotNull($route);
        $this->assertContains('GET', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/knowledge-sources/{source}', $route->uri());
        $this->assertSame(AiTrainingController::class.'@getBusinessesKnowledgeSources2', $route->getActionName());
    }

    public function test_create_businesses_knowledge_sources_approve_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.123');

        $this->assertNotNull($route);
        $this->assertContains('POST', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/knowledge-sources/{source}/approve', $route->uri());
        $this->assertSame(AiTrainingController::class.'@createBusinessesKnowledgeSourcesApprove', $route->getActionName());
    }

    public function test_delete_businesses_knowledge_sources_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.124');

        $this->assertNotNull($route);
        $this->assertContains('DELETE', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/knowledge-sources/{source}', $route->uri());
        $this->assertSame(AiTrainingController::class.'@deleteBusinessesKnowledgeSources', $route->getActionName());
    }

    public function test_get_businesses_training_progress_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.125');

        $this->assertNotNull($route);
        $this->assertContains('GET', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/training-progress', $route->uri());
        $this->assertSame(AiTrainingController::class.'@getBusinessesTrainingProgress', $route->getActionName());
    }

    public function test_create_businesses_training_sessions_test_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.126');

        $this->assertNotNull($route);
        $this->assertContains('POST', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/training-sessions/{session}/test', $route->uri());
        $this->assertSame(AiTrainingController::class.'@createBusinessesTrainingSessionsTest', $route->getActionName());
    }

    public function test_create_businesses_training_sessions_publish_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.127');

        $this->assertNotNull($route);
        $this->assertContains('POST', $route->methods());
        $this->assertSame('api/v1/businesses/{business}/training-sessions/{session}/publish', $route->uri());
        $this->assertSame(AiTrainingController::class.'@createBusinessesTrainingSessionsPublish', $route->getActionName());
    }
}
