<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Services\Commerce\BrandAmbassadorMarketplaceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class BrandAmbassadorController extends Controller
{
    public function index(Request $request): View
    {
        $tab = $request->query('tab', 'ambassadors');
        if (!in_array($tab, ['ambassadors', 'subscriptions'])) {
            $tab = 'ambassadors';
        }

        $q = trim((string) $request->query('q', ''));
        $status = $request->query('status');
        $exclusivity = $request->query('exclusivity');

        // Platform-wide aggregation statistics
        $stats = [
            'total_ambassadors' => DB::table('brand_ambassadors')->count(),
            'available_ambassadors' => DB::table('brand_ambassadors')->where('status', 'available')->count(),
            'exclusive_ambassadors' => DB::table('brand_ambassadors')->where('is_exclusive', 1)->count(),
            'total_subscriptions' => DB::table('brand_ambassador_subscriptions')->count(),
            'active_subscriptions' => DB::table('brand_ambassador_subscriptions')->where('status', 'active')->count(),
            'total_monthly_credits' => DB::table('brand_ambassador_subscriptions')->where('status', 'active')->sum('monthly_credits') ?: 0,
        ];

        $ambassadors = null;
        $subscriptions = null;

        if ($tab === 'ambassadors') {
            $query = DB::table('brand_ambassadors')
                ->leftJoin('businesses', 'businesses.id', '=', 'brand_ambassadors.purchased_by_business_id')
                ->select([
                    'brand_ambassadors.*',
                    'businesses.name as buyer_business_name',
                    'businesses.public_id as buyer_business_public_id',
                    DB::raw('(SELECT COUNT(*) FROM brand_ambassador_subscriptions WHERE brand_ambassador_subscriptions.brand_ambassador_id = brand_ambassadors.id AND brand_ambassador_subscriptions.status = "active") as active_subscribers_count'),
                ]);

            if ($q !== '') {
                $query->where(function ($w) use ($q) {
                    $w->where('brand_ambassadors.name', 'like', "%{$q}%")
                        ->orWhere('brand_ambassadors.tagline', 'like', "%{$q}%")
                        ->orWhere('brand_ambassadors.industry', 'like', "%{$q}%")
                        ->orWhere('brand_ambassadors.public_id', 'like', "%{$q}%");
                });
            }

            if (! empty($status) && $status !== 'all') {
                $query->where('brand_ambassadors.status', $status);
            }

            if ($exclusivity === 'exclusive') {
                $query->where('brand_ambassadors.is_exclusive', 1);
            } elseif ($exclusivity === 'standard') {
                $query->where('brand_ambassadors.is_exclusive', 0);
            }

            $ambassadors = $query->orderBy('brand_ambassadors.name', 'asc')
                ->paginate(24)
                ->withQueryString();

        } elseif ($tab === 'subscriptions') {
            $query = DB::table('brand_ambassador_subscriptions')
                ->leftJoin('businesses', 'businesses.id', '=', 'brand_ambassador_subscriptions.business_id')
                ->leftJoin('brand_ambassadors', 'brand_ambassadors.id', '=', 'brand_ambassador_subscriptions.brand_ambassador_id')
                ->select([
                    'brand_ambassador_subscriptions.*',
                    'businesses.name as business_name',
                    'businesses.public_id as business_public_id',
                    'brand_ambassadors.name as ambassador_name',
                    'brand_ambassadors.public_id as ambassador_public_id',
                    'brand_ambassadors.image_url as ambassador_image_url',
                    'brand_ambassadors.is_exclusive as ambassador_is_exclusive',
                ]);

            if ($q !== '') {
                $query->where(function ($w) use ($q) {
                    $w->where('businesses.name', 'like', "%{$q}%")
                        ->orWhere('brand_ambassadors.name', 'like', "%{$q}%")
                        ->orWhere('brand_ambassador_subscriptions.public_id', 'like', "%{$q}%");
                });
            }

            if (! empty($status) && $status !== 'all') {
                $query->where('brand_ambassador_subscriptions.status', $status);
            }

            $subscriptions = $query->orderByDesc('brand_ambassador_subscriptions.created_at')
                ->paginate(30)
                ->withQueryString();

        }

        return view('admin-panel.brand-ambassadors.index', compact(
            'tab', 'stats', 'ambassadors', 'subscriptions', 'q', 'status', 'exclusivity'
        ));
    }

    public function show(string $id): View
    {
        $ambassador = DB::table('brand_ambassadors')
            ->leftJoin('businesses', 'businesses.id', '=', 'brand_ambassadors.purchased_by_business_id')
            ->where(is_numeric($id) ? 'brand_ambassadors.id' : 'brand_ambassadors.public_id', $id)
            ->select([
                'brand_ambassadors.*',
                'businesses.name as buyer_business_name',
                'businesses.public_id as buyer_business_public_id',
            ])
            ->first();

        abort_unless($ambassador, 404);

        // Fetch subscriptions for this ambassador
        $subscriptions = DB::table('brand_ambassador_subscriptions')
            ->leftJoin('businesses', 'businesses.id', '=', 'brand_ambassador_subscriptions.business_id')
            ->where('brand_ambassador_subscriptions.brand_ambassador_id', $ambassador->id)
            ->select([
                'brand_ambassador_subscriptions.*',
                'businesses.name as business_name',
                'businesses.public_id as business_public_id',
                'businesses.email as business_email',
            ])
            ->orderByDesc('brand_ambassador_subscriptions.created_at')
            ->get();

        return view('admin-panel.brand-ambassadors.show', compact(
            'ambassador', 'subscriptions'
        ));
    }

    public function create(): View
    {
        $businesses = DB::table('businesses')
            ->whereNull('deleted_at')
            ->orderBy('name')
            ->get(['id', 'public_id', 'name']);

        return view('admin-panel.brand-ambassadors.form', [
            'ambassador' => null,
            'businesses' => $businesses,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'tagline' => ['nullable', 'string', 'max:180'],
            'industry' => ['nullable', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:2000'],
            'appearance_prompt' => ['required', 'string', 'max:4000'],
            'image_url' => ['nullable', 'url', 'max:2048'],
            'image_file' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp,gif', 'max:10240'],
            'video_url' => ['nullable', 'url', 'max:2048'],
            'video_file' => ['nullable', 'mimes:mp4,mov,webm,m4v', 'max:51200'],
            'video_mime_type' => ['nullable', 'string', 'max:100'],
            'video_size_bytes' => ['nullable', 'integer', 'min:0'],
            'monthly_credits' => ['required', 'integer', 'min:1'],
            'status' => ['required', 'string', 'in:available,sold,archived'],
            'is_exclusive' => ['nullable', 'boolean'],
            'purchased_by_business_id' => ['nullable', 'exists:businesses,id'],
        ]);

        // Handle Image
        $imageUrl = trim((string) ($validated['image_url'] ?? ''));
        if ($request->hasFile('image_file')) {
            $path = $request->file('image_file')->store('marketplace/brand-ambassadors/photos', 'public');
            $imageUrl = \Illuminate\Support\Facades\Storage::disk('public')->url($path);
        }
        if (empty($imageUrl)) {
            return back()->withInput()->withErrors(['image_url' => 'Either an Image URL or an Avatar Image file must be provided.']);
        }

        // Handle Video
        $videoUrl = trim((string) ($validated['video_url'] ?? '')) ?: null;
        $videoMime = $validated['video_mime_type'] ?? null;
        $videoSize = (int) ($validated['video_size_bytes'] ?? 0);

        if ($request->hasFile('video_file')) {
            $vFile = $request->file('video_file');
            $path = $vFile->store('marketplace/brand-ambassadors/videos', 'public');
            $videoUrl = \Illuminate\Support\Facades\Storage::disk('public')->url($path);
            $videoMime = $vFile->getClientMimeType() ?: 'video/mp4';
            $videoSize = $vFile->getSize();
        }

        $isExclusive = ! empty($validated['is_exclusive']);
        $purchasedByBusinessId = $isExclusive ? ($validated['purchased_by_business_id'] ?? null) : null;
        $purchasedAt = $purchasedByBusinessId ? now() : null;

        $publicId = (string) Str::ulid();

        DB::table('brand_ambassadors')->insert([
            'public_id' => $publicId,
            'name' => $validated['name'],
            'tagline' => $validated['tagline'] ?: null,
            'industry' => $validated['industry'] ?: null,
            'description' => $validated['description'] ?: null,
            'appearance_prompt' => $validated['appearance_prompt'],
            'image_url' => $imageUrl,
            'video_url' => $videoUrl,
            'video_mime_type' => $videoMime,
            'video_size_bytes' => $videoSize,
            'monthly_credits' => (int) $validated['monthly_credits'],
            'status' => $validated['status'],
            'is_exclusive' => $isExclusive ? 1 : 0,
            'purchased_by_business_id' => $purchasedByBusinessId,
            'purchased_at' => $purchasedAt,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        if (class_exists(BrandAmbassadorMarketplaceService::class)) {
            app(BrandAmbassadorMarketplaceService::class)->forget();
        }

        return redirect()
            ->route('platform-admin.brand-ambassadors.show', $publicId)
            ->with('success', 'Brand ambassador "'.$validated['name'].'" has been published successfully.');
    }

    public function edit(string $id): View
    {
        $ambassador = DB::table('brand_ambassadors')
            ->where(is_numeric($id) ? 'id' : 'public_id', $id)
            ->first();

        abort_unless($ambassador, 404);

        $businesses = DB::table('businesses')
            ->whereNull('deleted_at')
            ->orderBy('name')
            ->get(['id', 'public_id', 'name']);

        return view('admin-panel.brand-ambassadors.form', [
            'ambassador' => $ambassador,
            'businesses' => $businesses,
        ]);
    }

    public function update(Request $request, string $id): RedirectResponse
    {
        $ambassador = DB::table('brand_ambassadors')
            ->where(is_numeric($id) ? 'id' : 'public_id', $id)
            ->first();

        abort_unless($ambassador, 404);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'tagline' => ['nullable', 'string', 'max:180'],
            'industry' => ['nullable', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:2000'],
            'appearance_prompt' => ['required', 'string', 'max:4000'],
            'image_url' => ['nullable', 'url', 'max:2048'],
            'image_file' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp,gif', 'max:10240'],
            'video_url' => ['nullable', 'url', 'max:2048'],
            'video_file' => ['nullable', 'mimes:mp4,mov,webm,m4v', 'max:51200'],
            'video_mime_type' => ['nullable', 'string', 'max:100'],
            'video_size_bytes' => ['nullable', 'integer', 'min:0'],
            'monthly_credits' => ['required', 'integer', 'min:1'],
            'status' => ['required', 'string', 'in:available,sold,archived'],
            'is_exclusive' => ['nullable', 'boolean'],
            'purchased_by_business_id' => ['nullable', 'exists:businesses,id'],
        ]);

        // Handle Image
        $imageUrl = $ambassador->image_url;
        if ($request->hasFile('image_file')) {
            $path = $request->file('image_file')->store('marketplace/brand-ambassadors/photos', 'public');
            $imageUrl = \Illuminate\Support\Facades\Storage::disk('public')->url($path);
        } elseif (! empty($validated['image_url'])) {
            $imageUrl = trim((string) $validated['image_url']);
        }

        // Handle Video
        $videoUrl = $ambassador->video_url;
        $videoMime = $ambassador->video_mime_type;
        $videoSize = $ambassador->video_size_bytes;

        if ($request->hasFile('video_file')) {
            $vFile = $request->file('video_file');
            $path = $vFile->store('marketplace/brand-ambassadors/videos', 'public');
            $videoUrl = \Illuminate\Support\Facades\Storage::disk('public')->url($path);
            $videoMime = $vFile->getClientMimeType() ?: 'video/mp4';
            $videoSize = $vFile->getSize();
        } elseif (array_key_exists('video_url', $validated)) {
            $videoUrl = trim((string) ($validated['video_url'] ?? '')) ?: null;
            if (! empty($validated['video_mime_type'])) {
                $videoMime = $validated['video_mime_type'];
            }
            if (isset($validated['video_size_bytes'])) {
                $videoSize = (int) $validated['video_size_bytes'];
            }
        }

        $isExclusive = ! empty($validated['is_exclusive']);
        $purchasedByBusinessId = $isExclusive ? ($validated['purchased_by_business_id'] ?? null) : null;
        $purchasedAt = $purchasedByBusinessId ? ($ambassador->purchased_at ?: now()) : null;

        DB::table('brand_ambassadors')
            ->where('id', $ambassador->id)
            ->update([
                'name' => $validated['name'],
                'tagline' => $validated['tagline'] ?: null,
                'industry' => $validated['industry'] ?: null,
                'description' => $validated['description'] ?: null,
                'appearance_prompt' => $validated['appearance_prompt'],
                'image_url' => $imageUrl,
                'video_url' => $videoUrl,
                'video_mime_type' => $videoMime,
                'video_size_bytes' => $videoSize,
                'monthly_credits' => (int) $validated['monthly_credits'],
                'status' => $validated['status'],
                'is_exclusive' => $isExclusive ? 1 : 0,
                'purchased_by_business_id' => $purchasedByBusinessId,
                'purchased_at' => $purchasedAt,
                'updated_at' => now(),
            ]);

        if (class_exists(BrandAmbassadorMarketplaceService::class)) {
            app(BrandAmbassadorMarketplaceService::class)->forget();
        }

        return redirect()
            ->route('platform-admin.brand-ambassadors.show', $ambassador->public_id)
            ->with('success', 'Brand ambassador "'.$validated['name'].'" has been updated successfully.');
    }

    public function destroy(string $id): RedirectResponse
    {
        $ambassador = DB::table('brand_ambassadors')
            ->where(is_numeric($id) ? 'id' : 'public_id', $id)
            ->first();

        abort_unless($ambassador, 404);

        // Check active subscriptions
        $activeSubsCount = DB::table('brand_ambassador_subscriptions')
            ->where('brand_ambassador_id', $ambassador->id)
            ->where('status', 'active')
            ->count();

        if ($activeSubsCount > 0) {
            return back()->with('error', 'Cannot delete "'.$ambassador->name.'" because '.$activeSubsCount.' business(es) currently have active subscriptions. Please cancel subscriptions or mark the ambassador as "Archived" instead.');
        }

        // Clean up non-active subscription records if any to avoid foreign key restriction
        $totalSubs = DB::table('brand_ambassador_subscriptions')
            ->where('brand_ambassador_id', $ambassador->id)
            ->count();

        if ($totalSubs > 0) {
            DB::table('brand_ambassador_subscriptions')
                ->where('brand_ambassador_id', $ambassador->id)
                ->delete();
        }

        DB::table('brand_ambassadors')->where('id', $ambassador->id)->delete();

        if (class_exists(BrandAmbassadorMarketplaceService::class)) {
            app(BrandAmbassadorMarketplaceService::class)->forget();
        }

        return redirect()
            ->route('platform-admin.brand-ambassadors.index')
            ->with('success', 'Brand ambassador "'.$ambassador->name.'" has been deleted successfully.');
    }
}
