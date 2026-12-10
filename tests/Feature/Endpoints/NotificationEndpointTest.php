<?php

namespace Tests\Feature\Endpoints;

use App\Http\Controllers\Api\V1\NotificationController;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class NotificationEndpointTest extends TestCase
{
    public function test_get_notifications_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.192');

        $this->assertNotNull($route);
        $this->assertContains('GET', $route->methods());
        $this->assertSame('api/v1/notifications', $route->uri());
        $this->assertSame(NotificationController::class.'@getNotifications', $route->getActionName());
    }

    public function test_create_notifications_read_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.193');

        $this->assertNotNull($route);
        $this->assertContains('POST', $route->methods());
        $this->assertSame('api/v1/notifications/{notification}/read', $route->uri());
        $this->assertSame(NotificationController::class.'@createNotificationsRead', $route->getActionName());
    }

    public function test_create_notifications_read_all_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.194');

        $this->assertNotNull($route);
        $this->assertContains('POST', $route->methods());
        $this->assertSame('api/v1/notifications/read-all', $route->uri());
        $this->assertSame(NotificationController::class.'@createNotificationsReadAll', $route->getActionName());
    }

    public function test_get_notification_preferences_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.195');

        $this->assertNotNull($route);
        $this->assertContains('GET', $route->methods());
        $this->assertSame('api/v1/notification-preferences', $route->uri());
        $this->assertSame(NotificationController::class.'@getNotificationPreferences', $route->getActionName());
    }

    public function test_update_notification_preferences_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.196');

        $this->assertNotNull($route);
        $this->assertContains('PUT', $route->methods());
        $this->assertSame('api/v1/notification-preferences', $route->uri());
        $this->assertSame(NotificationController::class.'@updateNotificationPreferences', $route->getActionName());
    }

    public function test_update_me_profile_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.197');

        $this->assertNotNull($route);
        $this->assertContains('PUT', $route->methods());
        $this->assertSame('api/v1/me/profile', $route->uri());
        $this->assertSame(NotificationController::class.'@updateMeProfile', $route->getActionName());
    }

    public function test_update_me_appearance_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.198');

        $this->assertNotNull($route);
        $this->assertContains('PUT', $route->methods());
        $this->assertSame('api/v1/me/appearance', $route->uri());
        $this->assertSame(NotificationController::class.'@updateMeAppearance', $route->getActionName());
    }

    public function test_get_support_content_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.199');

        $this->assertNotNull($route);
        $this->assertContains('GET', $route->methods());
        $this->assertSame('api/v1/support/content', $route->uri());
        $this->assertSame(NotificationController::class.'@getSupportContent', $route->getActionName());
    }

    public function test_get_product_trainings_slots_route_matches_the_api_contract(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.200');

        $this->assertNotNull($route);
        $this->assertContains('GET', $route->methods());
        $this->assertSame('api/v1/product-trainings/slots', $route->uri());
        $this->assertSame(NotificationController::class.'@getProductTrainingsSlots', $route->getActionName());
    }
}
