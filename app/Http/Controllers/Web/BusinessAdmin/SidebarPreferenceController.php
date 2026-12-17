<?php

namespace App\Http\Controllers\Web\BusinessAdmin;

use App\Http\Controllers\Controller;
use App\Services\Workspace\BusinessSidebar;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** Saves how the signed-in person arranged the business menu, so it looks the same after they sign in again. */
class SidebarPreferenceController extends Controller
{
    public function update(Request $request): JsonResponse
    {
        $keys = BusinessSidebar::keys();
        $data = $request->validate([
            'order' => ['present', 'array', 'max:'.count($keys)],
            'order.*' => ['string', 'distinct', Rule::in($keys)],
            'hidden' => ['present', 'array', 'max:'.count($keys)],
            'hidden.*' => ['string', 'distinct', Rule::in($keys), Rule::notIn([BusinessSidebar::PINNED])],
        ], [
            'order.*.in' => 'This menu page does not exist.',
            'hidden.*.in' => 'This menu page does not exist.',
            'hidden.*.not_in' => BusinessSidebar::label(BusinessSidebar::PINNED).' always stays in the menu.',
        ]);

        $layout = BusinessSidebar::normalize($data);
        // The standard menu is stored as empty, so it follows future changes to the standard order.
        $stored = BusinessSidebar::isStandard($layout) ? null : json_encode($layout);
        DB::table('user_ui_preferences')->upsert(
            [['user_id' => $request->user()->id, 'sidebar_layout' => $stored, 'created_at' => now(), 'updated_at' => now()]],
            ['user_id'],
            ['sidebar_layout', 'updated_at'],
        );

        return response()->json($layout);
    }
}
