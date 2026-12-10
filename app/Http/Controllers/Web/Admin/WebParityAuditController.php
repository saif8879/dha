<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Services\WebParity\WebParityAuditService;
use Illuminate\Http\Request;

class WebParityAuditController extends Controller
{
    public function index(Request $request, WebParityAuditService $audit)
    {
        $snapshot = $audit->snapshot();
        $status = $request->string('status')->toString();
        $module = $request->string('module')->toString();
        $matrix = collect($snapshot['matrix'])->when($status, fn ($rows) => $rows->where('status', $status))->when($module, fn ($rows) => $rows->where('module', $module))->values();

        return view('admin-panel.web-parity.index', compact('snapshot', 'matrix', 'status', 'module'));
    }

    public function export(WebParityAuditService $audit)
    {
        $json = json_encode($audit->snapshot(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);

        return response($json, 200, ['Content-Type' => 'application/json', 'Content-Disposition' => 'attachment; filename="dhanode-web-parity-'.now()->format('Ymd-His').'.json"']);
    }
}
