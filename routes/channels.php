<?php

use App\Models\BusinessUser;
use App\Models\WhatsappConversation;
use App\Services\Auth\RbacService;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\DB;

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});

Broadcast::channel('whatsapp.conversation.{publicId}', function ($user, string $publicId) {
    $chat = WhatsappConversation::where('public_id', $publicId)->first(['business_id', 'branch_id']);
    if (! $chat) {
        return false;
    }
    // Web sessions are scoped to the open workspace. Mobile clients use bearer tokens.
    if (request()->hasSession()) {
        $business = request()->session()->get('active_business_id');
        $branch = request()->session()->get('active_branch_id');
        if (($business && (int) $business !== $chat->business_id)
            || ($branch && $chat->branch_id && (int) $branch !== $chat->branch_id)) {
            return false;
        }
    }
    if ($user->platform_role === 'super_admin') {
        return true;
    }
    $membership = BusinessUser::where('business_id', $chat->business_id)
        ->where('user_id', $user->id)->where('employment_status', 'active')
        ->whereHas('business', fn ($query) => $query->whereNull('deleted_at')->where('status', '!=', 'suspended'))
        ->first();
    if (! $membership) {
        return false;
    }
    $rbac = app(RbacService::class);
    if ($rbac->isBusinessAdmin($user->id, $chat->business_id)) {
        return true;
    }
    if ($chat->branch_id && ! DB::table('branch_user')->where('business_user_id', $membership->id)
        ->where('branch_id', $chat->branch_id)->exists()) {
        return false;
    }

    return $rbac->allows($rbac->effectivePermissions(
        $user->id, $chat->business_id, $membership->role_id, $chat->branch_id
    ), 'whatsapp.view');
});

// Instagram inbox updates for one business (new message, comment or status). Members with social.inbox only.
Broadcast::channel('social.business.{publicId}', function ($user, string $publicId) {
    $businessId = DB::table('businesses')->where('public_id', $publicId)->whereNull('deleted_at')->value('id');
    if (! $businessId) {
        return false;
    }
    if (request()->hasSession() && ($active = request()->session()->get('active_business_id')) && (int) $active !== (int) $businessId) {
        return false;
    }
    if ($user->platform_role === 'super_admin') {
        return true;
    }
    $membership = BusinessUser::where('business_id', $businessId)->where('user_id', $user->id)->where('employment_status', 'active')->first();
    if (! $membership) {
        return false;
    }
    $rbac = app(RbacService::class);

    return $rbac->isBusinessAdmin($user->id, (int) $businessId)
        || $rbac->allows($rbac->effectivePermissions($user->id, (int) $businessId, $membership->role_id), 'social.inbox');
});

// AI Calling updates for one business (a send moved on, a call report arrived). Members with voice.view only.
Broadcast::channel('voice.business.{publicId}', function ($user, string $publicId) {
    $businessId = DB::table('businesses')->where('public_id', $publicId)->whereNull('deleted_at')->value('id');
    if (! $businessId) {
        return false;
    }
    if (request()->hasSession() && ($active = request()->session()->get('active_business_id')) && (int) $active !== (int) $businessId) {
        return false;
    }
    if ($user->platform_role === 'super_admin') {
        return true;
    }
    $membership = BusinessUser::where('business_id', $businessId)->where('user_id', $user->id)->where('employment_status', 'active')->first();
    if (! $membership) {
        return false;
    }
    $rbac = app(RbacService::class);

    return $rbac->isBusinessAdmin($user->id, (int) $businessId)
        || $rbac->allows($rbac->effectivePermissions($user->id, (int) $businessId, $membership->role_id), 'voice.view');
});
