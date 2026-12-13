<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class BrandKitController extends Controller
{
    /**
     * Display a listing of brand kits across all tenant businesses.
     */
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $businessId = $request->query('business_id');
        $isDefault = $request->query('is_default');

        // Platform-wide aggregation statistics
        $stats = [
            'total_kits' => DB::table('brand_kits')->count(),
            'default_kits' => DB::table('brand_kits')->where('is_default', '1')->count(),
            'total_businesses' => DB::table('brand_kits')->distinct('business_id')->count('business_id'),
            'custom_typography' => DB::table('brand_kits')->whereNotNull('font_heading')->where('font_heading', '!=', '')->count(),
        ];

        $query = DB::table('brand_kits')
            ->leftJoin('businesses', 'businesses.id', '=', 'brand_kits.business_id')
            ->select([
                'brand_kits.*',
                'businesses.name as business_name',
                'businesses.public_id as business_public_id',
            ]);

        if ($q !== '') {
            $query->where(function ($w) use ($q) {
                $w->where('brand_kits.name', 'like', "%{$q}%")
                  ->orWhere('businesses.name', 'like', "%{$q}%")
                  ->orWhere('brand_kits.tone_of_voice', 'like', "%{$q}%")
                  ->orWhere('brand_kits.font_heading', 'like', "%{$q}%")
                  ->orWhere('brand_kits.font_body', 'like', "%{$q}%");
            });
        }

        if (!empty($businessId) && $businessId !== 'all') {
            $query->where('brand_kits.business_id', (int) $businessId);
        }

        if ($isDefault === '1') {
            $query->where('brand_kits.is_default', '1');
        } elseif ($isDefault === '0') {
            $query->where(function ($w) {
                $w->where('brand_kits.is_default', '0')
                  ->orWhereNull('brand_kits.is_default');
            });
        }

        $brandKits = $query->orderByDesc('brand_kits.created_at')
            ->orderByDesc('brand_kits.id')
            ->paginate(20)
            ->withQueryString();

        $businesses = DB::table('businesses')
            ->select('id', 'name', 'public_id')
            ->orderBy('name')
            ->get();

        return view('admin-panel.brand-kits.index', compact(
            'brandKits', 'stats', 'businesses', 'q', 'businessId', 'isDefault'
        ));
    }

    /**
     * Show the form for creating a new brand kit.
     */
    public function create(): View
    {
        $businesses = DB::table('businesses')
            ->select('id', 'name', 'public_id')
            ->orderBy('name')
            ->get();

        return view('admin-panel.brand-kits.form', compact('businesses'));
    }

    /**
     * Store a newly created brand kit in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'business_id' => 'required|integer|exists:businesses,id',
            'name' => 'required|string|max:255',
            'logo_path' => 'nullable|string|max:500',
            'logo_file' => 'nullable|image|max:4096',
            'primary_color' => ['nullable', 'string', 'regex:/^#([a-f0-9]{3}|[a-f0-9]{6})$/i'],
            'secondary_color' => ['nullable', 'string', 'regex:/^#([a-f0-9]{3}|[a-f0-9]{6})$/i'],
            'accent_color' => ['nullable', 'string', 'regex:/^#([a-f0-9]{3}|[a-f0-9]{6})$/i'],
            'font_heading' => 'nullable|string|max:255',
            'font_body' => 'nullable|string|max:255',
            'tone_of_voice' => 'nullable|string|max:5000',
            'brand_rules' => 'nullable|string',
            'is_default' => 'nullable|boolean',
        ]);

        $logoPath = $validated['logo_path'] ?? null;
        if ($request->hasFile('logo_file')) {
            $logoPath = $this->storeLogo($request, (int) $validated['business_id']);
        }

        $isDefault = $request->boolean('is_default') ? '1' : '0';
        if ($isDefault === '1') {
            DB::table('brand_kits')
                ->where('business_id', $validated['business_id'])
                ->update(['is_default' => '0']);
        }

        $brandRulesJson = $this->formatBrandRules($request->input('brand_rules'));

        $id = DB::table('brand_kits')->insertGetId([
            'business_id' => $validated['business_id'],
            'name' => $validated['name'],
            'logo_path' => $logoPath,
            'primary_color' => $validated['primary_color'] ?? null,
            'secondary_color' => $validated['secondary_color'] ?? null,
            'accent_color' => $validated['accent_color'] ?? null,
            'font_heading' => $validated['font_heading'] ?? null,
            'font_body' => $validated['font_body'] ?? null,
            'tone_of_voice' => $validated['tone_of_voice'] ?? null,
            'brand_rules' => $brandRulesJson,
            'is_default' => $isDefault,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect()->route('platform-admin.brand-kits.index')
            ->with('success', "Brand kit '{$validated['name']}' created successfully.");
    }

    /**
     * Display the specified brand kit details (or return JSON for AJAX).
     */
    public function show(Request $request, string|int $id)
    {
        $kit = DB::table('brand_kits')
            ->leftJoin('businesses', 'businesses.id', '=', 'brand_kits.business_id')
            ->where('brand_kits.id', $id)
            ->select([
                'brand_kits.*',
                'businesses.name as business_name',
                'businesses.public_id as business_public_id',
            ])
            ->first();

        abort_unless($kit, 404, 'Brand Kit not found.');

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json($kit);
        }

        return redirect()->route('platform-admin.brand-kits.index', ['view' => $kit->id]);
    }

    /**
     * Show the form for editing the specified brand kit.
     */
    public function edit(string|int $id): View
    {
        $kit = DB::table('brand_kits')->where('id', $id)->first();
        abort_unless($kit, 404, 'Brand Kit not found.');

        $businesses = DB::table('businesses')
            ->select('id', 'name', 'public_id')
            ->orderBy('name')
            ->get();

        return view('admin-panel.brand-kits.form', compact('kit', 'businesses'));
    }

    /**
     * Update the specified brand kit in storage.
     */
    public function update(Request $request, string|int $id): RedirectResponse
    {
        $kit = DB::table('brand_kits')->where('id', $id)->first();
        abort_unless($kit, 404, 'Brand Kit not found.');

        $validated = $request->validate([
            'business_id' => 'required|integer|exists:businesses,id',
            'name' => 'required|string|max:255',
            'logo_path' => 'nullable|string|max:500',
            'logo_file' => 'nullable|image|max:4096',
            'primary_color' => ['nullable', 'string', 'regex:/^#([a-f0-9]{3}|[a-f0-9]{6})$/i'],
            'secondary_color' => ['nullable', 'string', 'regex:/^#([a-f0-9]{3}|[a-f0-9]{6})$/i'],
            'accent_color' => ['nullable', 'string', 'regex:/^#([a-f0-9]{3}|[a-f0-9]{6})$/i'],
            'font_heading' => 'nullable|string|max:255',
            'font_body' => 'nullable|string|max:255',
            'tone_of_voice' => 'nullable|string|max:5000',
            'brand_rules' => 'nullable|string',
            'is_default' => 'nullable|boolean',
        ]);

        $logoPath = $validated['logo_path'] ?? $kit->logo_path;
        if ($request->hasFile('logo_file')) {
            $logoPath = $this->storeLogo($request, (int) $validated['business_id']);
        }

        $isDefault = $request->boolean('is_default') ? '1' : '0';
        if ($isDefault === '1') {
            DB::table('brand_kits')
                ->where('business_id', $validated['business_id'])
                ->where('id', '!=', $id)
                ->update(['is_default' => '0']);
        }

        $brandRulesJson = $this->formatBrandRules($request->input('brand_rules'));

        DB::table('brand_kits')->where('id', $id)->update([
            'business_id' => $validated['business_id'],
            'name' => $validated['name'],
            'logo_path' => $logoPath,
            'primary_color' => $validated['primary_color'] ?? null,
            'secondary_color' => $validated['secondary_color'] ?? null,
            'accent_color' => $validated['accent_color'] ?? null,
            'font_heading' => $validated['font_heading'] ?? null,
            'font_body' => $validated['font_body'] ?? null,
            'tone_of_voice' => $validated['tone_of_voice'] ?? null,
            'brand_rules' => $brandRulesJson,
            'is_default' => $isDefault,
            'updated_at' => now(),
        ]);

        return redirect()->route('platform-admin.brand-kits.index')
            ->with('success', "Brand kit '{$validated['name']}' updated successfully.");
    }

    /**
     * Remove the specified brand kit from storage.
     */
    public function destroy(string|int $id): RedirectResponse
    {
        $kit = DB::table('brand_kits')->where('id', $id)->first();
        abort_unless($kit, 404, 'Brand Kit not found.');

        DB::table('brand_kits')->where('id', $id)->delete();

        return redirect()->route('platform-admin.brand-kits.index')
            ->with('success', "Brand kit '{$kit->name}' deleted successfully.");
    }

    private function storeLogo(Request $request, int $businessId): string
    {
        $publicId = DB::table('businesses')->where('id', $businessId)->value('public_id');
        $path = $request->file('logo_file')->store("businesses/{$publicId}/brand-kits/logos", 'public');
        abort_unless($path, 500, 'Could not save the brand logo.');

        // The image generator resolves /storage paths on the public disk.
        return '/storage/'.$path;
    }

    /**
     * Helper to safely format or decode JSON brand rules.
     */
    private function formatBrandRules(?string $rules): ?string
    {
        if (empty($rules)) {
            return null;
        }

        $trimmed = trim($rules);
        json_decode($trimmed);
        if (json_last_error() === JSON_ERROR_NONE) {
            return $trimmed;
        }

        $lines = preg_split('/[\r\n;]+/', $trimmed);
        $rulesArray = array_values(array_filter(array_map('trim', $lines)));

        return json_encode($rulesArray);
    }
}
