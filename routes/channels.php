<?php

use Illuminate\Support\Facades\Broadcast;
use App\Models\BusinessUser;
use App\Models\WhatsappConversation;

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});

Broadcast::channel('whatsapp.conversation.{publicId}', function ($user, string $publicId) {
    $businessId = WhatsappConversation::where('public_id', $publicId)->value('business_id');
    if (! $businessId) return false;

    return $user->platform_role === 'super_admin' || BusinessUser::where('business_id', $businessId)
        ->where('user_id', $user->id)->where('employment_status', 'active')->exists();
});
