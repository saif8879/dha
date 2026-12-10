<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Services\Platform\PlatformAuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MobileNavigationController extends Controller
{
    public function __construct(private readonly PlatformAuditLogger $audit) {}

    public function index()
    {
        return view('admin-panel.mobile-navigation', [
            'items' => DB::table('mobile_navigation_items')->orderBy('surface')->orderBy('sort_order')->get(),
            'permissions' => DB::table('permissions')->orderBy('code')->pluck('code'),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request, true);
        $id = DB::table('mobile_navigation_items')->insertGetId($data + [
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $after = (array) DB::table('mobile_navigation_items')->find($id);
        $this->audit->record($request, 'platform.mobile_navigation.created', 'MobileNavigationItem', $id, [], $after, (string) $request->input('reason'));

        return back()->with('success', 'Mobile navigation option added.');
    }

    public function update(Request $request, int $item)
    {
        $before = (array) DB::table('mobile_navigation_items')->find($item);
        abort_unless($before, 404);
        $data = $this->validated($request, false, $item);
        DB::table('mobile_navigation_items')->where('id', $item)->update($data + ['updated_at' => now()]);
        $after = (array) DB::table('mobile_navigation_items')->find($item);
        $this->audit->record($request, 'platform.mobile_navigation.updated', 'MobileNavigationItem', $item, $before, $after, (string) $request->input('reason'));

        return back()->with('success', 'Mobile navigation option updated.');
    }

    private function validated(Request $request, bool $creating, ?int $item = null): array
    {
        $data = $request->validate([
            'code' => ['required', 'regex:/^[a-z0-9_]+$/', 'max:60', 'unique:mobile_navigation_items,code'.($item ? ','.$item : '')],
            'surface' => ['required', 'in:bottom,more'],
            'section' => ['nullable', 'string', 'max:80'],
            'title' => ['required', 'string', 'max:100'],
            'employee_title' => ['nullable', 'string', 'max:100'],
            'subtitle' => ['nullable', 'string', 'max:190'],
            'employee_subtitle' => ['nullable', 'string', 'max:190'],
            'route' => ['required', 'string', 'max:190', 'regex:/^(\/|action:)[A-Za-z0-9_\-\/?=.&:]+$/'],
            'icon' => ['required', 'regex:/^[a-z0-9_]+$/', 'max:60'],
            'permission_codes' => ['nullable', 'string', 'max:1000'],
            'match_all_permissions' => ['nullable', 'boolean'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:10000'],
            'is_active' => ['nullable', 'boolean'],
            'reason' => ['required', 'string', 'min:10', 'max:500'],
        ]);
        $permissionCodes = collect(explode(',', (string) ($data['permission_codes'] ?? '')))
            ->map(fn (string $code): string => trim($code))->filter()->unique()->values();
        $known = DB::table('permissions')->whereIn('code', $permissionCodes)->pluck('code');
        if ($known->count() !== $permissionCodes->count()) {
            throw ValidationException::withMessages(['permission_codes' => 'One or more permission codes are invalid.']);
        }

        unset($data['reason']);
        $data['permission_codes'] = $permissionCodes->isEmpty() ? null : json_encode($permissionCodes->all());
        $data['match_all_permissions'] = $request->boolean('match_all_permissions');
        $data['is_active'] = $request->boolean('is_active', $creating);

        return $data;
    }
}
