<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Services\Moderation\ContentTakedowns;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Super Admin: block and restore customer files under the Copyright and Content Takedown Policy. */
class ContentTakedownController extends Controller
{
    public function index(): View
    {
        $rows = DB::table('content_takedowns')->leftJoin('businesses', 'businesses.id', '=', 'content_takedowns.business_id')
            ->select('content_takedowns.*', 'businesses.name as business_name')->orderByRaw('CASE WHEN content_takedowns.restored_at IS NULL THEN 0 ELSE 1 END')
            ->orderByDesc('content_takedowns.id')->paginate(25);

        return view('admin-panel.content-takedowns', ['takedowns' => $rows, 'reasons' => ContentTakedowns::REASONS, 'days' => ContentTakedowns::BLOCK_DAYS]);
    }

    public function store(Request $request, ContentTakedowns $takedowns): RedirectResponse
    {
        $data = $request->validate([
            'link' => ['required', 'string', 'max:1000'], 'reason' => ['required', Rule::in(array_keys(ContentTakedowns::REASONS))],
            'notice_reference' => ['required', 'string', 'max:120'], 'complainant' => ['nullable', 'string', 'max:190'],
            'notice_received_at' => ['nullable', 'date', 'before_or_equal:now'], 'note' => ['nullable', 'string', 'max:2000'],
        ]);
        $row = $takedowns->block($data, (int) $request->user()->id);

        return redirect()->route('platform-admin.content-takedowns.index')->with('success', 'Blocked '.basename($row->path).'. Its address now shows a notice'
            .($row->business_id ? ', and the business has been told.' : '. No business was found for this file, so tell the user yourself.'));
    }

    public function restore(Request $request, string $takedown, ContentTakedowns $takedowns): RedirectResponse
    {
        $row = DB::table('content_takedowns')->where('public_id', $takedown)->first();
        abort_unless($row, 404);
        $takedowns->restore($row, (int) $request->user()->id);

        return redirect()->route('platform-admin.content-takedowns.index')->with('success', 'Restored '.basename($row->path).'.');
    }
}
