<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Storage;

class PublicMediaController extends Controller
{
    public function __invoke(string $path)
    {
        // Legacy /storage URLs remain valid. Private media never uses this route.
        $parts = explode('/', $path);
        abort_unless(in_array($parts[0], ['generated-assets', 'businesses', 'whatsapp', 'catalog-products', 'creative-collections', 'brand-ambassadors', 'marketplace', 'obd-audio'], true), 404);
        foreach ($parts as $part) {
            abort_if($part === '' || str_starts_with($part, '.') || str_contains($part, '\\') || str_contains($part, "\0"), 404);
        }
        abort_unless(config('filesystems.disks.public.driver') === 'media-s3', 404);
        $disk = Storage::disk('public');
        abort_unless($disk->exists($path), 404);
        return redirect()->away($disk->url($path))->header('Cache-Control', 'public, max-age=300');
    }
}
