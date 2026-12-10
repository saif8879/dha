<?php

namespace App\Services\Commerce;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class BrandAmbassadorMarketplaceService
{
    public const CACHE_KEY = 'brand-ambassadors:catalog:v1';

    public function forBusiness(int $businessId): array
    {
        $catalog = $this->catalog();
        $subscriptions = DB::table('brand_ambassador_subscriptions')
            ->where('business_id', $businessId)->where('status', 'active')
            ->where('current_period_end', '>', now())->get()->keyBy('brand_ambassador_id');

        $items = $catalog->map(function (array $item) use ($subscriptions): array {
            $subscription = $subscriptions->get($item['database_id']);
            $owned = $subscription !== null;
            unset($item['database_id']);
            $available = ! $owned && ($item['is_exclusive']
                ? $item['status'] === 'available' && $item['purchased_by_business_id'] === null
                : $item['status'] === 'available');

            return array_merge($item, [
                'owned' => $owned,
                'available' => $available,
                'subscription_ends_at' => $subscription?->current_period_end,
            ]);
        })->filter(fn (array $item): bool => $item['owned'] || $item['available'])->values();

        return [
            'available' => $items->where('available', true)->values()->all(),
            'owned' => $items->where('owned', true)->values()->all(),
            'all' => $items->all(),
        ];
    }

    public function detail(int $businessId, string $publicId): array
    {
        $item = collect($this->forBusiness($businessId)['all'])->firstWhere('id', $publicId);
        abort_unless($item, 404, 'Brand ambassador is unavailable for this business.');

        return $item;
    }

    public function forget(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    private function catalog(): Collection
    {
        $cached = Cache::get(self::CACHE_KEY);
        if (is_array($cached)) {
            return collect($cached);
        }
        if ($cached instanceof Collection) {
            return $cached;
        }
        Cache::forget(self::CACHE_KEY);
        $catalog = DB::table('brand_ambassadors')
            ->whereIn('status', ['available', 'sold'])
            ->orderBy('name')
            ->get(['id', 'public_id', 'name', 'tagline', 'industry', 'description', 'image_url', 'video_url', 'video_mime_type', 'video_size_bytes', 'monthly_credits', 'is_exclusive', 'status', 'purchased_by_business_id'])
            ->map(fn ($row): array => [
                'database_id' => (int) $row->id,
                'id' => $row->public_id,
                'name' => $row->name,
                'tagline' => $row->tagline,
                'industry' => $row->industry,
                'description' => $row->description,
                'image_url' => $row->image_url,
                'video_url' => $row->video_url,
                'video_mime_type' => $row->video_mime_type,
                'video_size_bytes' => (int) $row->video_size_bytes,
                'monthly_credits' => (int) $row->monthly_credits,
                'is_exclusive' => (bool) $row->is_exclusive,
                'status' => $row->status,
                'purchased_by_business_id' => $row->purchased_by_business_id ? (int) $row->purchased_by_business_id : null,
            ])->values();
        Cache::put(self::CACHE_KEY, $catalog->all(), now()->addMinutes(10));

        return $catalog;
    }
}
