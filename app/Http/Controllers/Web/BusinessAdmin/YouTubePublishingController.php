<?php

namespace App\Http\Controllers\Web\BusinessAdmin;

use App\Http\Controllers\Controller;
use App\Models\YouTubeConnection;
use App\Models\YouTubePost;
use App\Services\Auth\WebTenantAccessService;
use App\Services\YouTube\YouTubePublishing;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class YouTubePublishingController extends Controller
{
    public function __construct(
        private readonly YouTubePublishing $publishing,
        private readonly WebTenantAccessService $access,
    ) {}

    public function index(Request $request): View
    {
        $context = $this->access->context($request->user());
        $userId = $request->user()->id;
        $identity = ['business_id' => $context->business_id, 'user_id' => $userId];
        $connection = YouTubeConnection::where($identity)->where('status', 'connected')
            ->first(['channel_id', 'channel_title']);
        $posts = YouTubePost::where($identity)->latest('id')->limit(30)->get([
            'public_id', 'title', 'status', 'privacy_status', 'publish_at', 'youtube_video_id', 'error_message', 'created_at',
        ]);
        $videos = $this->publishing->videos($context->business_id, $userId, $context->permissions, $context->branch_id)
            ->whereNotNull('file_path')->latest('id')->limit(100)
            ->get(['public_id', 'file_path', 'duration_seconds', 'created_at']);
        $selected = $request->old('asset_id', $request->query('asset'));
        $selected = is_string($selected) ? $selected : null;
        $videos = $videos->map(fn ($asset) => [
            'id' => $asset->public_id,
            'url' => Storage::disk('public')->url($asset->file_path),
            'label' => collect([
                $asset->created_at?->timezone('Asia/Kolkata')->format('d M Y, H:i').' IST',
                $asset->duration_seconds ? $asset->duration_seconds.'s' : null,
                '#'.substr($asset->public_id, -6),
            ])->filter()->implode(' · '),
        ]);
        $notice = match ($request->query('result')) {
            'cancelled' => 'Google sign-in was cancelled. No new channel was connected.',
            'permissions' => 'Grant both YouTube permissions to connect your channel.',
            'channel' => 'Select one YouTube channel and allow offline access, then reconnect.',
            'failed' => 'Google could not connect your channel. Please try again.',
            default => null,
        };

        return view('admin.youtube', compact('connection', 'videos', 'posts', 'selected', 'notice') + [
            'configured' => $this->publishing->configured(),
            'requestKey' => (string) Str::uuid(),
        ]);
    }

    public function connect(Request $request): RedirectResponse
    {
        $data = $request->validate(['asset' => 'nullable|ulid']);
        $data['session'] = hash('sha256', $request->session()->token());

        return redirect()->away($this->publishing->authorizationUrl(
            (int) session('active_business_id'), $request->user()->id, $data,
        ));
    }

    public function disconnect(Request $request): RedirectResponse
    {
        $this->publishing->disconnect((int) session('active_business_id'), $request->user()->id);

        return to_route('admin.youtube.index')->with('success', 'YouTube disconnected. Existing uploads stay on YouTube.');
    }

    public function store(Request $request): RedirectResponse
    {
        $context = $this->access->context($request->user());
        $data = $request->validate(array_replace($this->publishing->rules(), [
            'channel_id' => 'required|string|max:255',
            'confirmed' => 'accepted',
            'publish_at' => 'exclude_unless:privacy_status,scheduled|required|date_format:Y-m-d\TH:i|after:'.now('Asia/Kolkata')->addMinutes(10)->format('Y-m-d\TH:i'),
            'privacy_status' => 'required|in:private,unlisted,public,scheduled',
        ]));
        if (! empty($data['publish_at'])) {
            $data['publish_at'] = Carbon::parse($data['publish_at'], 'Asia/Kolkata')->toIso8601String();
            $data['privacy_status'] = 'public';
        }
        $post = $this->publishing->queue(
            $context->business_id, $request->user()->id, $context->permissions, $context->branch_id, $data,
        );

        return to_route('admin.youtube.index')->with('success', $post->wasRecentlyCreated
            ? 'Upload queued. Check the status below for confirmation from YouTube.'
            : 'This upload was already submitted.');
    }

    public function retry(Request $request, string $post): RedirectResponse
    {
        $context = $this->access->context($request->user());
        $upload = YouTubePost::where('business_id', $context->business_id)->where('user_id', $request->user()->id)
            ->where('public_id', $post)->firstOrFail();

        return to_route('admin.youtube.index')->with('success', $this->publishing->retry($upload)
            ? 'Upload queued again. Check the status below for confirmation from YouTube.'
            : 'Only a failed upload can be retried.');
    }
}
