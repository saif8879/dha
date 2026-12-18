<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\SocialConnection;
use App\Models\SocialMedia;
use App\Models\SocialPost;
use App\Models\SocialPostDestination;
use App\Services\Social\SocialAiService;
use App\Services\Social\SocialAudit;
use App\Services\Social\SocialEntitlements;
use App\Services\Social\SocialMediaService;
use App\Services\Social\SocialPostService;
use App\Services\Social\SocialPresenter;
use App\Services\Social\SocialVideoUpload;
use App\Support\ApiResponse;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Content Studio for Instagram and Threads: drafts, media, approval, publishing, scheduling and the calendar. */
class SocialPostController extends Controller
{
    public function __construct(private readonly SocialPostService $posts, private readonly SocialMediaService $media) {}

    public function index(Request $r)
    {
        $bid = SocialController::authorizeSocial($r, 'social.view');
        $data = $r->validate(['status' => 'nullable|string|max:120', 'provider' => ['nullable', Rule::in(SocialConnection::PUBLISHING_PROVIDERS)], 'account' => 'nullable|string|max:40',
            'q' => 'nullable|string|max:100', 'from' => 'nullable|date', 'to' => 'nullable|date', 'per_page' => 'nullable|integer|min:5|max:100']);
        $query = SocialPost::with(['destinations.connection', 'media'])->where('business_id', $bid)
            ->when($data['status'] ?? null, fn ($q, $s) => $q->whereIn('status', explode(',', $s)))
            ->when($data['provider'] ?? null, fn ($q, $p) => $q->whereHas('destinations', fn ($d) => $d->where('provider', $p)))
            ->when($data['account'] ?? null, fn ($q, $a) => $q->whereHas('destinations.connection', fn ($c) => $c->where('public_id', $a)))
            ->when($data['q'] ?? null, fn ($q, $t) => $q->where(fn ($w) => $w->where('caption', 'like', '%'.addcslashes($t, '%_\\').'%')->orWhere('title', 'like', '%'.addcslashes($t, '%_\\').'%')))
            ->when($data['from'] ?? null, fn ($q, $f) => $q->where(fn ($w) => $w->where('scheduled_at', '>=', $f)->orWhere('published_at', '>=', $f)))
            ->when($data['to'] ?? null, fn ($q, $t) => $q->where(fn ($w) => $w->where('scheduled_at', '<=', $t)->orWhere('published_at', '<=', $t)))
            ->orderByRaw('COALESCE(published_at, scheduled_at, updated_at) DESC')->orderByDesc('id');
        $page = $query->paginate((int) ($data['per_page'] ?? 20));

        return ApiResponse::success(['items' => collect($page->items())->map(fn ($p) => SocialPresenter::post($p))->values(),
            'page' => $page->currentPage(), 'pages' => $page->lastPage(), 'total' => $page->total()]);
    }

    public function store(Request $r)
    {
        $bid = SocialController::authorizeSocial($r, 'social.create');
        $post = $this->posts->create($bid, $r->user()->id, $this->validated($r));
        SocialAudit::record($bid, $r->user()->id, 'social', 'post.created', 'social_post', $post->id);

        return ApiResponse::success(SocialPresenter::post($post), status: 201);
    }

    public function show(Request $r)
    {
        $bid = SocialController::authorizeSocial($r, 'social.view');

        return ApiResponse::success(SocialPresenter::post($this->find($bid, $r), true));
    }

    public function update(Request $r)
    {
        $bid = SocialController::authorizeSocial($r, 'social.update');
        $post = $this->find($bid, $r);
        if ($post->status === 'scheduled') {
            SocialController::authorizeSocial($r, 'social.create');
        }

        return ApiResponse::success(SocialPresenter::post($this->posts->update($post, $r->user()->id, $this->validated($r, true))));
    }

    public function destroy(Request $r)
    {
        $bid = SocialController::authorizeSocial($r, 'social.delete');
        $post = $this->find($bid, $r);
        $this->posts->delete($post);
        SocialAudit::record($bid, $r->user()->id, 'social', 'post.deleted', 'social_post', $post->id);

        return ApiResponse::success(['deleted' => true]);
    }

    public function addMedia(Request $r)
    {
        $bid = SocialController::authorizeSocial($r, 'social.update');
        $post = $this->find($bid, $r);
        $this->posts->assertEditable($post);
        $data = $r->validate(['file' => 'required|file|max:1048576|mimetypes:image/jpeg,image/png,video/mp4,video/quicktime', 'role' => 'nullable|in:item,cover']);
        $media = $this->attachMedia($post, $data['file'], $r->user()->id, $data['role'] ?? 'item');

        return ApiResponse::success(SocialPresenter::media($media, $post), status: 201);
    }

    public function addVideoChunk(Request $r, SocialVideoUpload $videos)
    {
        $bid = SocialController::authorizeSocial($r, 'social.update');
        $post = $this->find($bid, $r);
        $this->posts->assertEditable($post);
        $data = $r->validate([
            'chunk' => 'required|file|max:'.SocialVideoUpload::CHUNK_KB,
            'offset' => 'required|integer|min:0',
            'size' => 'required|integer|min:1|max:'.(SocialVideoUpload::MAX_KB * 1024),
            'name' => 'required|string|max:255',
        ]);
        $userId = $r->user()->id;
        $result = $videos->receive($post, $userId, (string) $r->route('upload'), $data,
            fn (UploadedFile $file, string $id) => $this->attachMedia($post, $file, $userId, 'item', $id));
        if (isset($result['media'])) {
            return ApiResponse::success(SocialPresenter::media($result['media'], $post), status: 201);
        }

        return ApiResponse::success(['received' => $result['received']]);
    }

    private function attachMedia(SocialPost $post, UploadedFile $file, int $userId, string $role, ?string $id = null): SocialMedia
    {
        return Cache::lock('social:attach-media:'.$post->id, 180)->block(5, function () use ($post, $file, $userId, $role, $id) {
            $post->refresh();
            $this->posts->assertEditable($post);
            if ($role === 'item' && $post->media()->where('role', 'item')->count() >= 20) {
                throw ValidationException::withMessages(['file' => 'A post can have at most 20 photos or videos.']);
            }

            if ($role === 'cover') {
                $post->media()->where('role', 'cover')->get()->each(fn ($m) => $this->media->delete($m));
            }
            $media = $this->media->store($post, $file, $userId, $role, $id);
            if ($post->status === 'scheduled') {
                $this->posts->update($post->fresh(), $userId, []);
            }

            return $media;
        });
    }

    public function removeMedia(Request $r)
    {
        $bid = SocialController::authorizeSocial($r, 'social.update');
        $post = $this->find($bid, $r);
        $this->posts->assertEditable($post);
        $this->media->delete(SocialMedia::where('post_id', $post->id)->where('public_id', (string) $r->route('media'))->firstOrFail());
        if ($post->status === 'scheduled') {
            $this->posts->update($post->fresh(), $r->user()->id, []);
        }

        return ApiResponse::success(['deleted' => true]);
    }

    /** Preview for signed-in members (Meta uses the separate signed link). */
    public function mediaFile(Request $r)
    {
        $bid = SocialController::authorizeSocial($r, 'social.view');
        $post = $this->find($bid, $r);
        $media = SocialMedia::where('post_id', $post->id)->where('public_id', (string) $r->route('media'))->firstOrFail();
        abort_unless(Storage::disk($media->disk)->exists($media->path), 404);

        return Storage::disk($media->disk)->response($media->path, null, ['Content-Type' => $media->mime, 'Cache-Control' => 'private, max-age=300', 'X-Content-Type-Options' => 'nosniff']);
    }

    public function publish(Request $r)
    {
        $bid = SocialController::authorizeSocial($r, 'social.create');

        return ApiResponse::success(SocialPresenter::post($this->posts->publishNow($this->find($bid, $r), $r->user()->id)));
    }

    public function schedule(Request $r)
    {
        $bid = SocialController::authorizeSocial($r, 'social.create');
        $data = $r->validate(['scheduled_at' => 'required|date_format:Y-m-d\TH:i', 'timezone' => 'nullable|timezone']);

        return ApiResponse::success(SocialPresenter::post($this->posts->schedule($this->find($bid, $r), $r->user()->id, $data['scheduled_at'], $data['timezone'] ?? null)));
    }

    public function bulkSchedule(Request $r)
    {
        $bid = SocialController::authorizeSocial($r, 'social.create');
        $data = $r->validate(['items' => 'required|array|min:1|max:50', 'items.*.post_id' => 'required|string|max:40', 'items.*.scheduled_at' => 'required|date_format:Y-m-d\TH:i',
            'timezone' => 'nullable|timezone']);
        $results = [];
        foreach ($data['items'] as $item) {
            try {
                $post = SocialPost::where('business_id', $bid)->where('public_id', $item['post_id'])->firstOrFail();
                $results[] = ['post_id' => $item['post_id'], 'ok' => true, 'post' => SocialPresenter::post($this->posts->schedule($post, $r->user()->id, $item['scheduled_at'], $data['timezone'] ?? null))];
            } catch (ValidationException $e) {
                $results[] = ['post_id' => $item['post_id'], 'ok' => false, 'error' => (string) collect($e->errors())->flatten()->first()];
            } catch (ModelNotFoundException) {
                $results[] = ['post_id' => $item['post_id'], 'ok' => false, 'error' => 'Post not found.'];
            }
        }

        return ApiResponse::success($results);
    }

    public function unschedule(Request $r)
    {
        $bid = SocialController::authorizeSocial($r, 'social.update');

        return ApiResponse::success(SocialPresenter::post($this->posts->unschedule($this->find($bid, $r), $r->user()->id)));
    }

    public function cancel(Request $r)
    {
        $bid = SocialController::authorizeSocial($r, 'social.delete');
        $destination = $r->validate(['destination_id' => 'nullable|string|max:40'])['destination_id'] ?? null;

        return ApiResponse::success(SocialPresenter::post($this->posts->cancel($this->find($bid, $r), $r->user()->id, $destination)));
    }

    public function retry(Request $r)
    {
        $bid = SocialController::authorizeSocial($r, 'social.create');
        $destination = $r->validate(['destination_id' => 'nullable|string|max:40'])['destination_id'] ?? null;

        return ApiResponse::success(SocialPresenter::post($this->posts->retry($this->find($bid, $r), $r->user()->id, $destination)));
    }

    public function duplicate(Request $r)
    {
        $bid = SocialController::authorizeSocial($r, 'social.create');

        return ApiResponse::success(SocialPresenter::post($this->posts->duplicate($this->find($bid, $r), $r->user()->id)), status: 201);
    }

    /** A person checked Instagram/Threads after an unknown result and says whether the post is there. */
    public function resolve(Request $r)
    {
        $bid = SocialController::authorizeSocial($r, 'social.create');
        $destination = SocialPostDestination::where('business_id', $bid)->where('public_id', (string) $r->route('destination'))->firstOrFail();
        $data = $r->validate(['published' => 'required|boolean', 'permalink' => 'nullable|url:https|max:500|required_if:published,true'],
            ['permalink.required_if' => 'Paste the link of the post, or tick that it is not there.', 'permalink.url' => 'Paste the full https link of the post.']);
        $host = parse_url((string) ($data['permalink'] ?? ''), PHP_URL_HOST);
        $hosts = match ($destination->provider) {
            'instagram' => ['www.instagram.com', 'instagram.com'],
            'threads' => ['www.threads.net', 'threads.net', 'www.threads.com', 'threads.com'],
            'facebook' => ['www.facebook.com', 'facebook.com', 'm.facebook.com', 'fb.watch'],
        };
        if (! empty($data['published']) && ! in_array($host, $hosts, true)) {
            throw ValidationException::withMessages(['permalink' => 'Paste the link of the post on '.ucfirst($destination->provider).'.']);
        }
        $this->posts->resolve($destination, $r->user()->id, (bool) $data['published'], $data['permalink'] ?? null);

        return ApiResponse::success(SocialPresenter::post($destination->post->fresh()));
    }

    public function calendar(Request $r)
    {
        $bid = SocialController::authorizeSocial($r, 'social.view');
        $data = $r->validate(['from' => 'required|date', 'to' => 'required|date|after:from', 'provider' => ['nullable', Rule::in(SocialConnection::PUBLISHING_PROVIDERS)]]);
        $from = Carbon::parse($data['from'])->startOfDay();
        $to = Carbon::parse($data['to'])->endOfDay();
        abort_if($from->diffInDays($to) > 62, 422, 'Choose at most two months.');
        $posts = SocialPost::with(['destinations.connection', 'media'])->where('business_id', $bid)->whereNotIn('status', ['cancelled'])
            ->when($data['provider'] ?? null, fn ($q, $p) => $q->whereHas('destinations', fn ($d) => $d->where('provider', $p)))
            ->where(fn ($q) => $q->whereBetween('scheduled_at', [$from, $to])->orWhereBetween('published_at', [$from, $to]))->orderByRaw('COALESCE(scheduled_at, published_at)')->limit(500)->get();

        return ApiResponse::success($posts->map(fn ($p) => SocialPresenter::post($p))->values());
    }

    public function captions(Request $r, SocialAiService $ai, SocialEntitlements $entitlements)
    {
        $bid = SocialController::authorizeSocial($r, 'social.create');
        $data = $r->validate(['mode' => 'required|in:caption,hashtags,rewrite,variations', 'platform' => ['required', Rule::in(SocialConnection::PUBLISHING_PROVIDERS)], 'format' => 'nullable|string|max:20',
            'topic' => 'nullable|string|max:1000', 'text' => 'nullable|string|max:3000', 'tone' => 'nullable|in:friendly,professional,educational,promotional,storytelling,festive,witty',
            'language' => 'nullable|in:English,Hindi,Hinglish', 'count' => 'nullable|integer|min:2|max:5']);
        abort_unless($entitlements->for($bid, $data['platform'])['ai_content'], 403, 'AI captions are not part of your plan.');

        return ApiResponse::success($ai->captions($bid, $r->user()->id, $data));
    }

    private function find(int $bid, Request $r): SocialPost
    {
        return SocialPost::with(['destinations.connection', 'media'])->where('business_id', $bid)->where('public_id', (string) $r->route('post'))->firstOrFail();
    }

    private function validated(Request $r, bool $partial = false): array
    {
        $sometimes = $partial ? 'sometimes|' : '';

        return $r->validate([
            'title' => 'nullable|string|max:150', 'caption' => $sometimes.'nullable|string|max:5000', 'timezone' => 'nullable|timezone',
            'destinations' => $sometimes.'array|max:20', 'destinations.*.connection_id' => 'required|string|max:40',
            'destinations.*.format' => 'required|in:image,carousel,reel,story,text,video', 'destinations.*.caption' => 'nullable|string|max:5000',
            'destinations.*.options' => 'nullable|array', 'destinations.*.options.share_to_feed' => 'nullable|boolean',
            'destinations.*.options.thumb_offset' => 'nullable|integer|min:0|max:900000',
            'destinations.*.options.reply_control' => 'nullable|in:everyone,accounts_you_follow,mentioned_only,parent_post_author_only,followers_only',
            'destinations.*.options.topic_tag' => 'nullable|string|max:50', 'destinations.*.options.link_attachment' => 'nullable|url:https|max:500',
            'destinations.*.options.alt_text' => 'nullable|string|max:1000',
            'thread_parts' => 'nullable|array|max:9', 'thread_parts.*' => 'nullable|string|max:500', 'alt_text' => 'nullable|string|max:1000',
            'link_attachment' => 'nullable|url:https|max:500', 'topic_tag' => 'nullable|string|max:50',
            'reply_control' => 'nullable|in:everyone,accounts_you_follow,mentioned_only,parent_post_author_only,followers_only',
            'share_to_feed' => 'nullable|boolean', 'thumb_offset' => 'nullable|integer|min:0|max:900000', 'ai_generation_id' => 'nullable|string|max:40',
        ]);
    }
}
