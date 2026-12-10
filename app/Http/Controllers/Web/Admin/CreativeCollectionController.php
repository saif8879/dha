<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CreativeCollectionController extends Controller
{
    /**
     * Display a listing of creative collections (Images & Videos).
     */
    public function index(Request $request): View
    {
        $mediaType = $request->query('type', 'all');
        $aspectRatio = $request->query('aspect_ratio', 'all');
        $status = $request->query('status', 'all');
        $q = trim((string) $request->query('q', ''));

        $query = DB::table('creative_collections')
            ->leftJoin('users', 'users.id', '=', 'creative_collections.uploaded_by')
            ->select([
                'creative_collections.*',
                'users.name as uploader_name',
                'users.email as uploader_email',
            ]);

        if ($mediaType !== 'all' && in_array($mediaType, ['image', 'video'], true)) {
            $query->where('creative_collections.media_type', $mediaType);
        }

        if ($aspectRatio !== 'all' && !empty($aspectRatio)) {
            $query->where('creative_collections.aspect_ratio', $aspectRatio);
        }

        if ($status !== 'all' && !empty($status)) {
            $query->where('creative_collections.status', $status);
        }

        if ($q !== '') {
            $query->where(function ($w) use ($q) {
                $w->where('creative_collections.title', 'like', "%{$q}%")
                  ->orWhere('creative_collections.description', 'like', "%{$q}%")
                  ->orWhere('creative_collections.original_prompt', 'like', "%{$q}%")
                  ->orWhere('creative_collections.adaptive_prompt_template', 'like', "%{$q}%");
            });
        }

        $items = $query->orderBy('creative_collections.sort_order', 'asc')
            ->orderByDesc('creative_collections.id')
            ->paginate(18)
            ->withQueryString();

        // Calculate KPI Statistics
        $stats = [
            'total_items' => DB::table('creative_collections')->count(),
            'total_images' => DB::table('creative_collections')->where('media_type', 'image')->count(),
            'total_videos' => DB::table('creative_collections')->where('media_type', 'video')->count(),
            'total_active' => DB::table('creative_collections')->where('status', 'active')->count(),
        ];

        return view('admin-panel.creative-collections.index', compact(
            'items',
            'stats',
            'mediaType',
            'aspectRatio',
            'status',
            'q'
        ));
    }

    /**
     * Show the form for creating a new creative collection item.
     */
    public function create(): View
    {
        return view('admin-panel.creative-collections.form', [
            'item' => null,
        ]);
    }

    /**
     * Store a newly created creative collection item in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'media_type' => ['required', 'in:image,video'],
            'title' => ['required', 'string', 'max:190'],
            'description' => ['nullable', 'string', 'max:2000'],
            'media_file' => ['nullable', 'file', 'max:102400'], // 100MB
            'media_url' => ['nullable', 'url', 'max:2048'],
            'thumbnail_file' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp,gif', 'max:10240'],
            'thumbnail_url' => ['nullable', 'url', 'max:2048'],
            'original_prompt' => ['required', 'string', 'max:12000'],
            'adaptive_prompt_template' => ['nullable', 'string', 'max:12000'],
            'aspect_ratio' => ['nullable', 'string', 'max:20'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'status' => ['required', 'string', 'in:active,inactive,archived'],
        ]);

        $mediaType = $validated['media_type'];
        $mediaPath = null;
        $thumbnailPath = null;
        $metadata = [];

        // Handle Media File or URL
        if ($request->hasFile('media_file')) {
            $file = $request->file('media_file');
            $mime = (string) $file->getMimeType();

            // Validate mime matches media_type
            if ($mediaType === 'image' && !str_starts_with($mime, 'image/')) {
                return back()->withInput()->withErrors(['media_file' => 'The uploaded file is not a valid image.']);
            }
            if ($mediaType === 'video' && !str_starts_with($mime, 'video/')) {
                return back()->withInput()->withErrors(['media_file' => 'The uploaded file is not a valid video.']);
            }

            $mediaPath = $file->store('creative-collections/' . $mediaType . 's', 'public');
            $metadata['mime_type'] = $mime;
            $metadata['size_bytes'] = $file->getSize();
            $metadata['original_filename'] = $file->getClientOriginalName();
        } elseif (!empty($validated['media_url'])) {
            $mediaPath = trim((string) $validated['media_url']);
            $metadata['source'] = 'external_url';
        }

        if (empty($mediaPath)) {
            return back()->withInput()->withErrors(['media_file' => 'Please upload a media file or provide a valid media URL.']);
        }

        // Handle Thumbnail
        if ($request->hasFile('thumbnail_file')) {
            $thumbnailPath = $request->file('thumbnail_file')->store('creative-collections/thumbnails', 'public');
        } elseif (!empty($validated['thumbnail_url'])) {
            $thumbnailPath = trim((string) $validated['thumbnail_url']);
        }

        // Adaptive prompt template fallback
        $adaptivePrompt = !empty($validated['adaptive_prompt_template'])
            ? trim((string) $validated['adaptive_prompt_template'])
            : trim((string) $validated['original_prompt']);

        $publicId = (string) Str::ulid();
        $uploaderId = auth()->id() ?? DB::table('users')->where('platform_role', 'super_admin')->value('id') ?? 1;

        DB::table('creative_collections')->insert([
            'public_id' => $publicId,
            'media_type' => $mediaType,
            'title' => $validated['title'],
            'description' => $validated['description'] ?: null,
            'media_path' => $mediaPath,
            'thumbnail_path' => $thumbnailPath,
            'original_prompt' => $validated['original_prompt'],
            'adaptive_prompt_template' => $adaptivePrompt,
            'aspect_ratio' => $validated['aspect_ratio'] ?: null,
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
            'status' => $validated['status'],
            'uploaded_by' => $uploaderId,
            'metadata' => !empty($metadata) ? json_encode($metadata) : null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect()
            ->route('platform-admin.creative-collections.index')
            ->with('success', 'Creative "' . $validated['title'] . '" (' . ucfirst($mediaType) . ') added successfully.');
    }

    /**
     * Show the form for editing the specified creative collection item.
     */
    public function edit(string $id): View
    {
        $item = DB::table('creative_collections')
            ->where(is_numeric($id) ? 'id' : 'public_id', $id)
            ->first();

        abort_unless($item, 404);

        return view('admin-panel.creative-collections.form', [
            'item' => $item,
        ]);
    }

    /**
     * Update the specified creative collection item in storage.
     */
    public function update(Request $request, string $id): RedirectResponse
    {
        $item = DB::table('creative_collections')
            ->where(is_numeric($id) ? 'id' : 'public_id', $id)
            ->first();

        abort_unless($item, 404);

        $validated = $request->validate([
            'media_type' => ['required', 'in:image,video'],
            'title' => ['required', 'string', 'max:190'],
            'description' => ['nullable', 'string', 'max:2000'],
            'media_file' => ['nullable', 'file', 'max:102400'],
            'media_url' => ['nullable', 'url', 'max:2048'],
            'thumbnail_file' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp,gif', 'max:10240'],
            'thumbnail_url' => ['nullable', 'url', 'max:2048'],
            'original_prompt' => ['required', 'string', 'max:12000'],
            'adaptive_prompt_template' => ['nullable', 'string', 'max:12000'],
            'aspect_ratio' => ['nullable', 'string', 'max:20'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'status' => ['required', 'string', 'in:active,inactive,archived'],
        ]);

        $mediaType = $validated['media_type'];
        $mediaPath = $item->media_path;
        $thumbnailPath = $item->thumbnail_path;
        $metadata = json_decode((string) $item->metadata, true) ?: [];

        // Handle replacement Media File or URL
        if ($request->hasFile('media_file')) {
            $file = $request->file('media_file');
            $mime = (string) $file->getMimeType();

            if ($mediaType === 'image' && !str_starts_with($mime, 'image/')) {
                return back()->withInput()->withErrors(['media_file' => 'The uploaded file is not a valid image.']);
            }
            if ($mediaType === 'video' && !str_starts_with($mime, 'video/')) {
                return back()->withInput()->withErrors(['media_file' => 'The uploaded file is not a valid video.']);
            }

            // Remove old file if it was a local file in creative-collections
            if ($item->media_path && !str_starts_with($item->media_path, 'http') && Storage::disk('public')->exists($item->media_path)) {
                Storage::disk('public')->delete($item->media_path);
            }

            $mediaPath = $file->store('creative-collections/' . $mediaType . 's', 'public');
            $metadata['mime_type'] = $mime;
            $metadata['size_bytes'] = $file->getSize();
            $metadata['original_filename'] = $file->getClientOriginalName();
        } elseif (!empty($validated['media_url'])) {
            $mediaPath = trim((string) $validated['media_url']);
            $metadata['source'] = 'external_url';
        }

        // Handle replacement Thumbnail
        if ($request->hasFile('thumbnail_file')) {
            if ($item->thumbnail_path && !str_starts_with($item->thumbnail_path, 'http') && Storage::disk('public')->exists($item->thumbnail_path)) {
                Storage::disk('public')->delete($item->thumbnail_path);
            }
            $thumbnailPath = $request->file('thumbnail_file')->store('creative-collections/thumbnails', 'public');
        } elseif (array_key_exists('thumbnail_url', $validated) && !empty($validated['thumbnail_url'])) {
            $thumbnailPath = trim((string) $validated['thumbnail_url']);
        }

        $adaptivePrompt = !empty($validated['adaptive_prompt_template'])
            ? trim((string) $validated['adaptive_prompt_template'])
            : trim((string) $validated['original_prompt']);

        DB::table('creative_collections')
            ->where('id', $item->id)
            ->update([
                'media_type' => $mediaType,
                'title' => $validated['title'],
                'description' => $validated['description'] ?: null,
                'media_path' => $mediaPath,
                'thumbnail_path' => $thumbnailPath,
                'original_prompt' => $validated['original_prompt'],
                'adaptive_prompt_template' => $adaptivePrompt,
                'aspect_ratio' => $validated['aspect_ratio'] ?: null,
                'sort_order' => (int) ($validated['sort_order'] ?? 0),
                'status' => $validated['status'],
                'metadata' => !empty($metadata) ? json_encode($metadata) : null,
                'updated_at' => now(),
            ]);

        return redirect()
            ->route('platform-admin.creative-collections.index')
            ->with('success', 'Creative "' . $validated['title'] . '" updated successfully.');
    }

    /**
     * Remove the specified creative collection item from storage.
     */
    public function destroy(string $id): RedirectResponse
    {
        $item = DB::table('creative_collections')
            ->where(is_numeric($id) ? 'id' : 'public_id', $id)
            ->first();

        abort_unless($item, 404);

        // Delete local media file if present
        if ($item->media_path && !str_starts_with($item->media_path, 'http') && Storage::disk('public')->exists($item->media_path)) {
            Storage::disk('public')->delete($item->media_path);
        }

        // Delete local thumbnail if present
        if ($item->thumbnail_path && !str_starts_with($item->thumbnail_path, 'http') && Storage::disk('public')->exists($item->thumbnail_path)) {
            Storage::disk('public')->delete($item->thumbnail_path);
        }

        DB::table('creative_collections')->where('id', $item->id)->delete();

        return redirect()
            ->route('platform-admin.creative-collections.index')
            ->with('success', 'Creative "' . $item->title . '" has been deleted.');
    }

    /**
     * Download the creative media asset (image or video) with zero-timeout streaming.
     * High-performance handling for large/long video files avoiding memory exhaustion or gateway timeouts.
     */
    public function download(string $id)
    {
        @set_time_limit(0);
        @ini_set('memory_limit', '512M');
        @ignore_user_abort(true);

        $item = DB::table('creative_collections')
            ->where(is_numeric($id) ? 'id' : 'public_id', $id)
            ->first();

        abort_unless($item, 404, 'Creative media asset not found.');

        // Format clean download filename
        $titleSlug = Str::slug($item->title) ?: ('creative-' . $item->id);
        $mediaPath = (string) $item->media_path;

        $pathWithoutQuery = strtok($mediaPath, '?');
        $detectedExt = strtolower((string) pathinfo($pathWithoutQuery, PATHINFO_EXTENSION));
        $validExts = ['mp4', 'webm', 'mov', 'mkv', 'avi', 'jpg', 'jpeg', 'png', 'webp', 'gif', 'svg'];
        $defaultExt = $item->media_type === 'video' ? 'mp4' : 'jpg';
        $extension = in_array($detectedExt, $validExts, true) ? $detectedExt : $defaultExt;
        $filename = $titleSlug . '.' . $extension;

        // 1. Local Storage file on the 'public' disk
        if (!str_starts_with($mediaPath, 'http://') && !str_starts_with($mediaPath, 'https://')) {
            $cleanPath = ltrim($mediaPath, '/');
            if (Storage::disk('public')->exists($cleanPath)) {
                $fullPath = Storage::disk('public')->path($cleanPath);
                $mimeType = Storage::disk('public')->mimeType($cleanPath) ?: ($item->media_type === 'video' ? 'video/mp4' : 'image/jpeg');

                return response()->download($fullPath, $filename, [
                    'Content-Type' => $mimeType,
                    'Accept-Ranges' => 'bytes',
                    'Cache-Control' => 'no-cache, must-revalidate',
                ]);
            }
        }

        // 2. Remote / External URL
        if (str_starts_with($mediaPath, 'http://') || str_starts_with($mediaPath, 'https://')) {
            // Check remote availability with quick cURL probe
            $probe = curl_init($mediaPath);
            curl_setopt_array($probe, [
                CURLOPT_NOBODY => true,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_TIMEOUT => 5,
                CURLOPT_SSL_VERIFYPEER => false,
                CURLOPT_SSL_VERIFYHOST => false,
                CURLOPT_USERAGENT => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/122.0.0.0 Safari/537.36',
            ]);
            curl_exec($probe);
            $httpCode = (int) curl_getinfo($probe, CURLINFO_HTTP_CODE);
            $remoteSize = (int) curl_getinfo($probe, CURLINFO_CONTENT_LENGTH_DOWNLOAD);
            $remoteMime = curl_getinfo($probe, CURLINFO_CONTENT_TYPE);
            curl_close($probe);

            // If remote server returns 403 or 404 on probe, redirect away directly as fallback
            if ($httpCode === 403 || $httpCode === 404) {
                return redirect()->away($mediaPath);
            }

            $headers = [
                'Content-Disposition' => 'attachment; filename="' . addslashes($filename) . '"',
                'Accept-Ranges' => 'bytes',
                'Cache-Control' => 'no-cache, must-revalidate',
                'Pragma' => 'public',
            ];
            if ($remoteSize > 0) {
                $headers['Content-Length'] = (string) $remoteSize;
            }
            if (!empty($remoteMime) && !str_contains($remoteMime, 'text/html')) {
                $headers['Content-Type'] = $remoteMime;
            } else {
                $headers['Content-Type'] = $item->media_type === 'video' ? 'video/mp4' : 'image/jpeg';
            }

            return response()->streamDownload(function () use ($mediaPath) {
                @set_time_limit(0);
                while (ob_get_level() > 0) {
                    @ob_end_clean();
                }

                $ch = curl_init($mediaPath);
                curl_setopt_array($ch, [
                    CURLOPT_FOLLOWLOCATION => true,
                    CURLOPT_SSL_VERIFYPEER => false,
                    CURLOPT_SSL_VERIFYHOST => false,
                    CURLOPT_TIMEOUT => 0, // No timeout for streaming large video files
                    CURLOPT_BUFFERSIZE => 1048576, // 1MB buffer for fast streaming
                    CURLOPT_USERAGENT => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/122.0.0.0 Safari/537.36',
                    CURLOPT_WRITEFUNCTION => function ($ch, $chunk) {
                        echo $chunk;
                        if (ob_get_level() > 0) {
                            @ob_flush();
                        }
                        flush();
                        return strlen($chunk);
                    },
                ]);
                curl_exec($ch);
                curl_close($ch);
            }, $filename, $headers);
        }

        return back()->with('error', 'Media file not accessible for download.');
    }

    /**
     * Helper to resolve public media asset URL.
     */
    public static function resolveUrl(?string $path): string
    {
        if (empty($path)) {
            return '';
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        return asset('storage/' . ltrim($path, '/'));
    }
}
