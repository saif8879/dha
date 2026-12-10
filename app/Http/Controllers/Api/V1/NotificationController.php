<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\Api\ApiEndpointService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\Response;

class NotificationController extends Controller
{
    public function __construct(
        private readonly ApiEndpointService $endpoints,
        private readonly AuthController $authentication,
    ) {}

    public function getNotifications(Request $request): Response
    {
        $query = DB::table('notifications')->where('notifiable_type', $request->user()::class)->where('notifiable_id', (string) $request->user()->id);
        if ($request->boolean('unread_only')) $query->whereNull('read_at');
        $unread = (clone $query)->whereNull('read_at')->count();
        $rows = $query->orderByDesc('created_at')->paginate(max(1, min(100, $request->integer('limit', 20))));
        $items = collect($rows->items())->map(fn ($row) => ['id' => $row->id, 'type' => $row->type, 'data' => json_decode($row->data, true) ?: [], 'read_at' => $row->read_at, 'is_read' => $row->read_at !== null, 'created_at' => $row->created_at])->values();
        return ApiResponse::success($items, 'Notifications loaded', 200, ['unread_count' => $unread, 'pagination' => ['current_page' => $rows->currentPage(), 'last_page' => $rows->lastPage(), 'total' => $rows->total()]]);
    }

    public function createNotificationsRead(Request $request): Response
    {
        $owned = DB::table('notifications')->where('id', $request->route('notification'))->where('notifiable_type', $request->user()::class)->where('notifiable_id', (string) $request->user()->id);
        abort_unless((clone $owned)->exists(), 404);
        $owned->update(['read_at' => now(), 'updated_at' => now()]);
        return ApiResponse::success(['id' => $request->route('notification'), 'is_read' => true], 'Notification marked read');
    }

    public function createNotificationsReadAll(Request $request): Response
    {
        $count = DB::table('notifications')->where('notifiable_type', $request->user()::class)->where('notifiable_id', (string) $request->user()->id)->whereNull('read_at')->update(['read_at' => now(), 'updated_at' => now()]);
        return ApiResponse::success(['updated_count' => $count, 'unread_count' => 0], 'All notifications marked read');
    }

    public function getNotificationPreferences(Request $request): Response
    {
        return ApiResponse::success(DB::table('notification_preferences')->where('user_id', $request->user()->id)->whereNull('business_id')->get()->map(fn ($row) => collect((array) $row)->except(['id', 'user_id', 'business_id'])->all())->values(), 'Notification preferences loaded');
    }

    public function updateNotificationPreferences(Request $request): Response
    {
        $data = $request->validate(['preferences' => 'required|array', 'preferences.*.notification_type' => 'required|string|max:100', 'preferences.*.in_app_enabled' => 'sometimes|boolean', 'preferences.*.push_enabled' => 'sometimes|boolean', 'preferences.*.email_enabled' => 'sometimes|boolean', 'preferences.*.whatsapp_enabled' => 'sometimes|boolean', 'preferences.*.quiet_hours_start' => 'nullable|date_format:H:i', 'preferences.*.quiet_hours_end' => 'nullable|date_format:H:i']);
        foreach ($data['preferences'] as $preference) DB::table('notification_preferences')->updateOrInsert(['user_id' => $request->user()->id, 'business_id' => null, 'notification_type' => $preference['notification_type']], array_merge(['in_app_enabled' => true, 'push_enabled' => true, 'email_enabled' => false, 'whatsapp_enabled' => false], $preference, ['updated_at' => now(), 'created_at' => now()]));
        return $this->getNotificationPreferences($request);
    }

    public function upsertPushToken(Request $request): Response
    {
        $data = $request->validate(['device_uuid' => 'required|string|max:190', 'platform' => 'required|in:android,ios,web', 'push_token' => 'required|string|max:4096', 'app_version' => 'nullable|string|max:30']);
        // SECURITY (second pass): one phone = one account for push messages. When another account signs in on
        // the same phone, the earlier account's notifications must stop going to it.
        DB::table('user_devices')->where('fcm_token', $data['push_token'])->where('user_id', '!=', $request->user()->id)->update(['fcm_token' => '', 'updated_at' => now()]);
        DB::table('user_devices')->updateOrInsert(['user_id' => $request->user()->id, 'device_uuid' => $data['device_uuid']], ['fcm_token' => $data['push_token'], 'platform' => $data['platform'], 'app_version' => $data['app_version'] ?? null, 'notification_enabled' => true, 'last_seen_at' => now(), 'updated_at' => now(), 'created_at' => now()]);
        return ApiResponse::success(['device_uuid' => $data['device_uuid'], 'registered' => true], 'Push token registered');
    }

    public function deletePushToken(Request $request): Response
    {
        $data = $request->validate(['device_uuid' => 'required|string|max:190']);
        DB::table('user_devices')->where('user_id', $request->user()->id)->where('device_uuid', $data['device_uuid'])->update(['fcm_token' => '', 'notification_enabled' => false, 'updated_at' => now()]);
        return ApiResponse::success(['device_uuid' => $data['device_uuid'], 'registered' => false], 'Push token removed');
    }

    public function updateMeProfile(Request $request): Response
    {
        return $this->authentication->execute($request, 197);
    }

    public function updateMeAppearance(Request $request): Response
    {
        return $this->authentication->execute($request, 198);
    }

    public function getSupportContent(Request $request): Response
    {
        return ApiResponse::success([
            'categories' => [
                ['code' => 'getting_started', 'title' => 'Getting started'],
                ['code' => 'whatsapp', 'title' => 'WhatsApp automation'],
                ['code' => 'billing', 'title' => 'Plans and billing'],
                ['code' => 'security', 'title' => 'Account and security'],
            ],
            'articles' => [
                ['slug' => 'connect-whatsapp', 'category' => 'whatsapp', 'title' => 'Connect WhatsApp', 'body' => 'Connect an approved provider account, verify webhook health, then sync templates.'],
                ['slug' => 'train-ai', 'category' => 'getting_started', 'title' => 'Train your AI', 'body' => 'Add business answers and approved knowledge sources before publishing.'],
                ['slug' => 'manage-credits', 'category' => 'billing', 'title' => 'Manage AI credits', 'body' => 'Track usage from plan usage and credit transaction screens.'],
                ['slug' => 'secure-account', 'category' => 'security', 'title' => 'Secure your account', 'body' => 'Enable two-factor authentication and review active sessions regularly.'],
            ],
        ], 'Support content loaded');
    }

    public function getProductTrainingsSlots(Request $request): Response
    {
        $data = $request->validate([
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'timezone' => ['nullable', 'timezone'],
        ]);

        $slots = app(\App\Services\TrainingDemoBookingService::class)->slots($data['date_from'] ?? null, $data['date_to'] ?? null);
        return ApiResponse::success($slots, 'Training slots loaded');
    }
}
