<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Jobs\SyncLinkedInAnalytics;
use App\Models\LinkedInDestination;
use App\Models\LinkedInMedia;
use App\Models\LinkedInPost;
use App\Models\LinkedInSchedule;
use App\Models\LinkedInSetting;
use App\Services\LinkedIn\LinkedInAnalyticsService;
use App\Services\LinkedIn\LinkedInAudit;
use App\Services\LinkedIn\LinkedInContentGenerator;
use App\Services\LinkedIn\LinkedInEntitlements;
use App\Services\LinkedIn\LinkedInNotifier;
use App\Services\LinkedIn\LinkedInPostService;
use App\Services\LinkedIn\LinkedInPresenter;
use App\Services\LinkedIn\LinkedInScheduler;
use App\Services\LinkedIn\LinkedInTime;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Drafts, media, approval, publishing, schedules, the AI writer, calendar and analytics. Every query is limited to the tenant business. */
class LinkedInPostController extends Controller
{
    public function __construct(private readonly LinkedInPostService $posts) {}

    private function find(Request $r, int $bid): LinkedInPost
    {
        return LinkedInPost::with(['destination.connection.user', 'media', 'schedule', 'author', 'approver'])->where('business_id', $bid)->where('public_id', $r->route('post'))->firstOrFail();
    }

    private function rules(bool $creating): array
    {
        return [
            'title' => 'nullable|string|max:150', 'commentary' => ($creating ? 'nullable' : 'sometimes').'|string|max:'.config('linkedin.commentary_max'),
            'post_type' => ['sometimes', Rule::in(LinkedInPostService::TYPES)], 'destination_id' => 'nullable|string|size:26',
            'article_url' => 'nullable|url:https|max:2000', 'article_title' => 'nullable|string|max:200', 'article_description' => 'nullable|string|max:300',
            'utm_tracking' => 'nullable|boolean', 'language' => 'nullable|string|max:20', 'timezone' => 'nullable|timezone:all', 'idempotency_key' => 'nullable|string|max:100',
        ];
    }

    public function index(Request $r)
    {
        $bid = LinkedInController::authorizeLinkedIn($r, 'linkedin.view');
        $d = $r->validate(['status' => 'nullable|string|max:60', 'search' => 'nullable|string|max:100', 'destination_id' => 'nullable|string|size:26',
            'from' => 'nullable|date', 'to' => 'nullable|date', 'source' => 'nullable|in:manual,ai,recurring', 'per_page' => 'nullable|integer|min:5|max:100']);
        $tz = LinkedInSetting::forBusiness($bid)->timezone;
        $from = isset($d['from']) ? LinkedInTime::from($d['from'], $tz) : null;
        $to = isset($d['to']) ? LinkedInTime::to($d['to'], $tz) : null;
        $page = LinkedInPost::with(['destination', 'media', 'schedule', 'author', 'approver'])->where('business_id', $bid)
            ->when($d['status'] ?? null, fn ($q, $s) => $q->whereIn('status', explode(',', $s)))
            ->when($d['source'] ?? null, fn ($q, $s) => $q->where('source', $s))
            ->when($d['search'] ?? null, fn ($q, $s) => $q->where(fn ($w) => $w->where('commentary', 'like', '%'.addcslashes($s, '%_\\').'%')->orWhere('title', 'like', '%'.addcslashes($s, '%_\\').'%')))
            ->when($d['destination_id'] ?? null, fn ($q, $id) => $q->whereHas('destination', fn ($w) => $w->where('public_id', $id)))
            ->when($from, fn ($q, $f) => $q->where(fn ($w) => $w->where('scheduled_at', '>=', $f)->orWhere('published_at', '>=', $f)))
            ->when($to, fn ($q, $t) => $q->where(fn ($w) => $w->where('scheduled_at', '<=', $t)->orWhere('published_at', '<=', $t)))
            ->orderByRaw('COALESCE(scheduled_at, published_at, updated_at) DESC')->orderByDesc('id')->paginate($d['per_page'] ?? 20);

        return ApiResponse::success(['data' => collect($page->items())->map(fn ($p) => LinkedInPresenter::post($p))->values(),
            'current_page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'per_page' => $page->perPage(), 'total' => $page->total()]);
    }

    public function show(Request $r)
    {
        $bid = LinkedInController::authorizeLinkedIn($r, 'linkedin.view');

        return ApiResponse::success(LinkedInPresenter::post($this->find($r, $bid), true));
    }

    public function store(Request $r)
    {
        $bid = LinkedInController::authorizeLinkedIn($r, 'linkedin.create');
        $d = $r->validate($this->rules(true));
        if (! empty($d['idempotency_key']) && ($existing = LinkedInPost::where('business_id', $bid)->where('idempotency_key', $d['idempotency_key'])->first())) {
            return ApiResponse::success(LinkedInPresenter::post($existing->load(['destination', 'media'])), 'Existing draft');
        }
        $post = $this->posts->create($bid, $r->user()->id, $d);

        return ApiResponse::success(LinkedInPresenter::post($post->load(['destination', 'media']), true), 'Draft saved.', 201);
    }

    public function update(Request $r)
    {
        $bid = LinkedInController::authorizeLinkedIn($r, 'linkedin.update');
        $post = $this->posts->update($this->find($r, $bid), $r->user()->id, $r->validate($this->rules(false)));

        return ApiResponse::success(LinkedInPresenter::post($post->load(['destination', 'media']), true), in_array($post->status, ['scheduled', 'in_queue'], true) ? 'Saved. You approved the changed post for its schedule.' : 'Draft saved.');
    }

    public function destroy(Request $r)
    {
        $bid = LinkedInController::authorizeLinkedIn($r, 'linkedin.delete');
        $this->posts->delete($this->find($r, $bid));

        return ApiResponse::success(null, 'Post deleted.');
    }

    public function addMedia(Request $r)
    {
        $bid = LinkedInController::authorizeLinkedIn($r, 'linkedin.update');
        $post = $this->find($r, $bid);
        $r->validate(['file' => 'required_without:asset_id|file|max:'.config('linkedin.media.video.max_kb'), 'asset_id' => 'required_without:file|string|size:26', 'alt_text' => 'nullable|string|max:300']);
        $media = $r->hasFile('file')
            ? $this->posts->attachUpload($post, $r->user()->id, $r->file('file'), $r->input('alt_text'))
            : $this->posts->attachAsset($post, $r->user()->id, (string) $r->input('asset_id'), $r->input('alt_text'));

        return ApiResponse::success(['media' => LinkedInPresenter::media($media), 'post' => LinkedInPresenter::post($post->fresh(['destination', 'media']))], 'File attached.', 201);
    }

    public function removeMedia(Request $r)
    {
        $bid = LinkedInController::authorizeLinkedIn($r, 'linkedin.update');
        $post = $this->find($r, $bid);
        $this->posts->removeMedia($post, LinkedInMedia::where('post_id', $post->id)->where('public_id', $r->route('media'))->firstOrFail());

        return ApiResponse::success(LinkedInPresenter::post($post->fresh(['destination', 'media'])), 'File removed.');
    }

    /** The stored file of an attachment, for the preview in the composer. Never served from a public URL. */
    public function mediaFile(Request $r)
    {
        $bid = LinkedInController::authorizeLinkedIn($r, 'linkedin.view');
        $post = $this->find($r, $bid);
        $media = LinkedInMedia::where('post_id', $post->id)->where('public_id', $r->route('media'))->firstOrFail();
        try {
            $path = app(\App\Services\LinkedIn\LinkedInMediaUploader::class)->localFile($media);
        } catch (\Throwable) {
            abort(404);
        }
        $types = ['image' => ['image/jpeg', 'image/png', 'image/gif'], 'video' => ['video/mp4', 'application/mp4'], 'document' => ['application/pdf']];
        $mime = in_array($media->mime, $types[$media->kind] ?? [], true) ? $media->mime : 'application/octet-stream';
        $name = Str::ascii(preg_replace('/[^\w.\- ]+/u', '_', (string) ($media->original_name ?: 'file')) ?: 'file');

        return response()->file($path, [
            'Content-Type' => $mime,
            'Content-Disposition' => ($mime === 'application/octet-stream' ? 'attachment' : 'inline').'; filename="'.$name.'"',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=300',
        ]);
    }

    public function approve(Request $r)
    {
        $bid = LinkedInController::authorizeLinkedIn($r, 'linkedin.create');

        return ApiResponse::success(LinkedInPresenter::post($this->posts->approve($this->find($r, $bid), $r->user()->id)->load(['destination', 'media'])), 'Post approved.');
    }

    public function publish(Request $r)
    {
        $bid = LinkedInController::authorizeLinkedIn($r, 'linkedin.create');
        $r->validate(['confirm' => 'accepted']);
        return $this->publishResult($this->posts->publishNow($this->find($r, $bid), $r->user()->id));
    }

    public function schedule(Request $r)
    {
        $bid = LinkedInController::authorizeLinkedIn($r, 'linkedin.create');
        $d = $r->validate(['scheduled_at' => 'required|date', 'timezone' => 'nullable|timezone:all']);
        $post = $this->posts->schedule($this->find($r, $bid), $r->user()->id, $d['scheduled_at'], $d['timezone'] ?? null);

        return ApiResponse::success(LinkedInPresenter::post($post->load(['destination', 'media'])), 'Approved and scheduled for '.$post->scheduled_at->copy()->setTimezone($post->timezone)->format('d M Y, h:i A').' ('.$post->timezone.').');
    }

    public function queue(Request $r)
    {
        $bid = LinkedInController::authorizeLinkedIn($r, 'linkedin.create');
        $d = $r->validate(['schedule_id' => 'required|string|size:26']);
        $schedule = LinkedInSchedule::where('business_id', $bid)->where('public_id', $d['schedule_id'])->firstOrFail();
        $post = $this->posts->enqueue($this->find($r, $bid), $r->user()->id, $schedule);

        return ApiResponse::success(LinkedInPresenter::post($post->load(['destination', 'media', 'schedule'])), 'Approved and added to the "'.$schedule->name.'" queue.');
    }

    public function cancel(Request $r)
    {
        $bid = LinkedInController::authorizeLinkedIn($r, 'linkedin.delete');

        return ApiResponse::success(LinkedInPresenter::post($this->posts->cancel($this->find($r, $bid), $r->user()->id)->load(['destination', 'media'])), 'Scheduled post cancelled.');
    }

    public function unschedule(Request $r)
    {
        $bid = LinkedInController::authorizeLinkedIn($r, 'linkedin.update');

        return ApiResponse::success(LinkedInPresenter::post($this->posts->unschedule($this->find($r, $bid))->load(['destination', 'media'])), 'Moved back to drafts.');
    }

    public function duplicate(Request $r)
    {
        $bid = LinkedInController::authorizeLinkedIn($r, 'linkedin.create');

        return ApiResponse::success(LinkedInPresenter::post($this->posts->duplicate($this->find($r, $bid), $r->user()->id)->load(['destination', 'media'])), 'Copied to a new draft.', 201);
    }

    public function retry(Request $r)
    {
        $bid = LinkedInController::authorizeLinkedIn($r, 'linkedin.create');

        return $this->publishResult($this->posts->retry($this->find($r, $bid), $r->user()->id));
    }

    /** The real outcome of Publish Now or Retry: published only when LinkedIn returned the post id. */
    private function publishResult(LinkedInPost $post)
    {
        $data = LinkedInPresenter::post($post->load(['destination', 'media']), true);

        return match ($post->status) {
            'published' => ApiResponse::success($data, 'Published on LinkedIn.'),
            'failed' => ApiResponse::success($data, 'Not published. '.$post->last_error),
            'verification_required' => ApiResponse::success($data, (string) $post->last_error),
            default => ApiResponse::success($data, $post->last_error ?: 'Sending to LinkedIn in the background. The post shows as published only after LinkedIn confirms it.', 202),
        };
    }

    public function verify(Request $r)
    {
        $bid = LinkedInController::authorizeLinkedIn($r, 'linkedin.create');
        $d = $r->validate(['outcome' => 'required|in:published,not_published', 'url' => 'nullable|url:https|max:500']);
        $post = $this->posts->resolveVerification($this->find($r, $bid), $r->user()->id, $d['outcome'], $d['url'] ?? null);

        return ApiResponse::success(LinkedInPresenter::post($post->load(['destination', 'media'])), $d['outcome'] === 'published' ? 'Marked as published.' : 'Marked as not published. You can retry it.');
    }

    public function bulkApprove(Request $r)
    {
        $bid = LinkedInController::authorizeLinkedIn($r, 'linkedin.create');
        $d = $r->validate(['post_ids' => 'required|array|min:1|max:50', 'post_ids.*' => 'string|size:26']);

        return ApiResponse::success($this->bulk($bid, $d['post_ids'], fn (LinkedInPost $p) => $this->posts->approve($p, $r->user()->id)));
    }

    /** Bulk scheduling: each selected post gets its own approved time. One bad post does not stop the others. */
    public function bulkSchedule(Request $r)
    {
        $bid = LinkedInController::authorizeLinkedIn($r, 'linkedin.create');
        $d = $r->validate(['items' => 'required|array|min:1|max:50', 'items.*.post_id' => 'required|string|size:26', 'items.*.scheduled_at' => 'required|date',
            'items.*.destination_id' => 'nullable|string|size:26', 'timezone' => 'nullable|timezone:all']);
        $times = collect($d['items'])->keyBy('post_id');

        return ApiResponse::success($this->bulk($bid, $times->keys()->all(), function (LinkedInPost $p) use ($times, $r, $d) {
            if ($destination = $times[$p->public_id]['destination_id'] ?? null) {
                $p = $this->posts->update($p, $r->user()->id, ['destination_id' => $destination]);
            }

            return $this->posts->schedule($p, $r->user()->id, $times[$p->public_id]['scheduled_at'], $d['timezone'] ?? null);
        }));
    }

    private function bulk(int $bid, array $ids, callable $action): array
    {
        $results = [];
        foreach (LinkedInPost::with(['destination.connection', 'media'])->where('business_id', $bid)->whereIn('public_id', $ids)->get() as $post) {
            try {
                $results[] = ['id' => $post->public_id, 'ok' => true, 'post' => LinkedInPresenter::post($action($post)->load(['destination', 'media']))];
            } catch (ValidationException $e) {
                $results[] = ['id' => $post->public_id, 'ok' => false, 'error' => collect($e->errors())->flatten()->first()];
            }
        }
        $found = array_column($results, 'id');
        foreach (array_diff($ids, $found) as $missing) {
            $results[] = ['id' => $missing, 'ok' => false, 'error' => 'Post not found.'];
        }

        return ['results' => $results, 'succeeded' => count(array_filter($results, fn ($x) => $x['ok'])), 'failed' => count(array_filter($results, fn ($x) => ! $x['ok']))];
    }

    /** Calendar: posts on their scheduled or published day plus the next slots of recurring schedules. */
    public function calendar(Request $r)
    {
        $bid = LinkedInController::authorizeLinkedIn($r, 'linkedin.view');
        $d = $r->validate(['from' => 'required|date', 'to' => 'required|date|after_or_equal:from', 'timezone' => 'nullable|timezone:all']);
        $tz = $d['timezone'] ?? LinkedInSetting::forBusiness($bid)->timezone;
        $from = LinkedInTime::db(Carbon::parse($d['from'], $tz)->startOfDay());
        $to = LinkedInTime::db(Carbon::parse($d['to'], $tz)->endOfDay());
        abort_if($from->diffInDays($to) > 62, 422, 'Choose at most two months.');
        $posts = LinkedInPost::with(['destination', 'media'])->where('business_id', $bid)
            ->where(fn ($q) => $q->whereBetween('scheduled_at', [$from, $to])->orWhereBetween('published_at', [$from, $to]))->orderByRaw('COALESCE(published_at, scheduled_at)')->limit(500)->get();
        $slots = [];
        foreach (LinkedInSchedule::with('destination')->where('business_id', $bid)->where('status', 'active')->get() as $schedule) {
            $cursor = $from->copy()->subMinute();
            for ($i = 0; $i < 62; $i++) {
                $next = LinkedInScheduler::nextRun($schedule, $cursor);
                if ($next->gt($to)) {
                    break;
                }
                $slots[] = ['schedule_id' => $schedule->public_id, 'name' => $schedule->name, 'at' => $next->toIso8601String(), 'local' => $next->copy()->setTimezone($tz)->format('Y-m-d H:i'), 'destination' => $schedule->destination?->name];
                $cursor = $next;
            }
        }

        return ApiResponse::success(['timezone' => $tz, 'posts' => $posts->map(function ($p) use ($tz) {
            $at = $p->published_at ?? $p->scheduled_at;

            return LinkedInPresenter::post($p) + ['calendar_date' => $at?->copy()->setTimezone($tz)->toDateString(), 'calendar_time' => $at?->copy()->setTimezone($tz)->format('H:i')];
        })->values(), 'slots' => $slots]);
    }

    // ---- Recurring schedules ----------------------------------------------------------------

    public function schedules(Request $r)
    {
        $bid = LinkedInController::authorizeLinkedIn($r, 'linkedin.view');

        return ApiResponse::success(LinkedInSchedule::with('destination')->where('business_id', $bid)->where('status', '!=', 'cancelled')->orderBy('id')->get()->map(fn ($s) => LinkedInPresenter::schedule($s))->values());
    }

    public function storeSchedule(Request $r)
    {
        $bid = LinkedInController::authorizeLinkedIn($r, 'linkedin.manage');
        $data = $this->scheduleData($r, $bid);
        $schedule = LinkedInSchedule::create($data + ['public_id' => (string) Str::ulid(), 'business_id' => $bid, 'created_by' => $r->user()->id, 'status' => 'active']);
        $schedule->update(['next_run_at' => LinkedInScheduler::nextRun($schedule, now())]);
        LinkedInAudit::record($bid, $r->user()->id, 'schedule.created', 'linkedin_schedule', $schedule->public_id, ['frequency' => $schedule->frequency, 'time' => $schedule->time_of_day, 'timezone' => $schedule->timezone]);

        return ApiResponse::success(LinkedInPresenter::schedule($schedule->fresh('destination')), 'Schedule created. Add approved posts to its queue.', 201);
    }

    public function updateSchedule(Request $r)
    {
        $bid = LinkedInController::authorizeLinkedIn($r, 'linkedin.manage');
        $schedule = LinkedInSchedule::where('business_id', $bid)->where('public_id', $r->route('schedule'))->where('status', '!=', 'cancelled')->firstOrFail();
        $data = $this->scheduleData($r, $bid);
        if ($data['destination_id'] !== $schedule->destination_id && LinkedInPost::where('schedule_id', $schedule->id)->where('status', 'in_queue')->exists()) {
            throw ValidationException::withMessages(['destination_id' => 'Posts in this queue were approved for another account. Empty the queue first.']);
        }
        $schedule->fill($data);
        $schedule->next_run_at = LinkedInScheduler::nextRun($schedule, now());
        $schedule->save();

        return ApiResponse::success(LinkedInPresenter::schedule($schedule->fresh('destination')), 'Schedule updated.');
    }

    public function scheduleStatus(Request $r)
    {
        $bid = LinkedInController::authorizeLinkedIn($r, 'linkedin.manage');
        $schedule = LinkedInSchedule::where('business_id', $bid)->where('public_id', $r->route('schedule'))->where('status', '!=', 'cancelled')->firstOrFail();
        $action = $r->route('action');
        if ($action === 'resume' && ! $schedule->destination?->is_active) {
            throw ValidationException::withMessages(['status' => 'Reconnect the LinkedIn account of this schedule first.']);
        }
        $schedule->update(match ($action) {
            'pause' => ['status' => 'paused'],
            'resume' => ['status' => 'active', 'next_run_at' => LinkedInScheduler::nextRun($schedule, now())],
            default => ['status' => 'cancelled', 'next_run_at' => null],
        });
        if ($action === 'cancel') {
            LinkedInPost::where('schedule_id', $schedule->id)->where('status', 'in_queue')->update(['status' => 'draft', 'schedule_id' => null, 'approved_at' => null, 'approved_by' => null, 'approved_hash' => null, 'updated_at' => now()]);
        }
        LinkedInAudit::record($bid, $r->user()->id, 'schedule.'.$action, 'linkedin_schedule', $schedule->public_id);

        return ApiResponse::success(LinkedInPresenter::schedule($schedule->fresh('destination')), match ($action) { 'pause' => 'Schedule paused.', 'resume' => 'Schedule resumed.', default => 'Schedule cancelled. Its queued posts are back in drafts.' });
    }

    private function scheduleData(Request $r, int $bid): array
    {
        $d = $r->validate(['name' => 'required|string|max:150', 'destination_id' => 'required|string|size:26', 'frequency' => 'required|in:daily,weekly,monthly,custom',
            'interval_days' => 'required_if:frequency,custom|nullable|integer|min:2|max:30', 'weekdays' => 'required_if:frequency,weekly|nullable|array|max:7', 'weekdays.*' => 'integer|between:1,7',
            'day_of_month' => 'required_if:frequency,monthly|nullable|integer|between:1,31', 'time_of_day' => ['required', 'regex:/^([01]\d|2[0-3]):[0-5]\d$/'], 'timezone' => 'nullable|timezone:all']);
        $destination = LinkedInDestination::with('connection')->where('business_id', $bid)->where('public_id', $d['destination_id'])->where('is_active', true)->first()
            ?? throw ValidationException::withMessages(['destination_id' => 'Choose a connected LinkedIn account or page.']);
        if ($destination->type === 'person' && (int) $destination->connection->user_id !== (int) $r->user()->id) {
            throw ValidationException::withMessages(['destination_id' => 'Only the owner of a personal LinkedIn profile can create schedules for it.']);
        }

        return ['name' => $d['name'], 'destination_id' => $destination->id, 'frequency' => $d['frequency'], 'interval_days' => $d['frequency'] === 'custom' ? $d['interval_days'] : null,
            'weekdays' => $d['frequency'] === 'weekly' ? array_values(array_unique(array_map('intval', $d['weekdays']))) : null,
            'day_of_month' => $d['frequency'] === 'monthly' ? $d['day_of_month'] : null, 'time_of_day' => $d['time_of_day'],
            'timezone' => $d['timezone'] ?? LinkedInSetting::forBusiness($bid)->timezone];
    }

    // ---- AI writer ----------------------------------------------------------------------------

    public function generate(Request $r, LinkedInContentGenerator $generator, LinkedInEntitlements $entitlements)
    {
        $bid = LinkedInController::authorizeLinkedIn($r, 'linkedin.create');
        if (! $entitlements->for($bid)['ai']) {
            return ApiResponse::error('The LinkedIn AI writer is not part of your plan.', 'LINKEDIN_AI_DISABLED', 403);
        }
        $d = $r->validate([
            'mode' => 'required|in:post,variations,rewrite,improve,hashtags,plan', 'topic' => 'nullable|string|max:1000', 'text' => 'required_if:mode,rewrite,improve,hashtags|nullable|string|max:3000',
            'template' => ['nullable', Rule::in(array_keys(LinkedInContentGenerator::TEMPLATES))], 'tone' => ['nullable', Rule::in(LinkedInContentGenerator::TONES)],
            'language' => ['nullable', Rule::in(LinkedInContentGenerator::LANGUAGES)], 'length' => 'nullable|in:short,long', 'count' => 'nullable|integer|min:2|max:5',
            'days' => 'required_if:mode,plan|nullable|in:7,15,30', 'audience' => 'nullable|string|max:200', 'industry' => 'nullable|string|max:100',
            'save_as_drafts' => 'nullable|boolean', 'destination_id' => 'nullable|string|size:26',
        ]);
        $result = $generator->generate($bid, $r->user()->id, $d);
        $drafts = [];
        if (($d['save_as_drafts'] ?? false) || $d['mode'] === 'plan') {
            $start = now(LinkedInSetting::forBusiness($bid)->timezone)->addDay()->setTime(10, 0);
            foreach ($result['posts'] as $post) {
                $drafts[] = LinkedInPresenter::post($this->posts->create($bid, $r->user()->id, ['title' => $post['title'] ?: null, 'commentary' => $post['commentary'],
                    'language' => $d['language'] ?? 'English', 'destination_id' => $d['destination_id'] ?? null,
                    'metadata' => ['ai_generation' => $result['generation_id'], 'plan_day' => $d['mode'] === 'plan' ? $post['day'] : null,
                        'suggested_at' => $d['mode'] === 'plan' ? $start->copy()->addDays($post['day'] - 1)->toIso8601String() : null]], 'ai')->load(['destination', 'media']));
            }
            LinkedInNotifier::business($bid, 'linkedin_approval', 'LinkedIn posts need approval', count($drafts).' AI-written LinkedIn draft(s) wait for review and approval.');
        }

        return ApiResponse::success($result + ['drafts' => $drafts], $drafts ? count($drafts).' draft(s) created. Review, edit and approve them before scheduling.' : 'Generated. Review and edit before using it.');
    }

    // ---- Analytics ----------------------------------------------------------------------------

    public function analytics(Request $r, LinkedInAnalyticsService $analytics)
    {
        $bid = LinkedInController::authorizeLinkedIn($r, 'linkedin.view');
        [$from, $to, $tz] = $this->period($r, $bid);

        return ApiResponse::success($analytics->summary($bid, $from, $to, $tz));
    }

    public function export(Request $r, LinkedInAnalyticsService $analytics)
    {
        $bid = LinkedInController::authorizeLinkedIn($r, 'linkedin.view');
        [$from, $to, $tz] = $this->period($r, $bid);
        LinkedInAudit::record($bid, $r->user()->id, 'report.exported', 'linkedin_report', $from->toDateString().'_'.$to->toDateString());

        return response($analytics->csv($bid, $from, $to, $tz), 200, ['Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="linkedin-report-'.$from->copy()->setTimezone($tz)->toDateString().'-to-'.$to->copy()->setTimezone($tz)->toDateString().'.csv"']);
    }

    public function syncAnalytics(Request $r, LinkedInAnalyticsService $analytics)
    {
        $bid = LinkedInController::authorizeLinkedIn($r, 'linkedin.view');
        $availability = $analytics->availability($bid);
        if (! $availability['available']) {
            return ApiResponse::error($availability['reason'], 'LINKEDIN_ANALYTICS_UNAVAILABLE', 422);
        }
        SyncLinkedInAnalytics::dispatch($bid);

        return ApiResponse::success(null, 'LinkedIn numbers are being updated in the background.', 202);
    }

    private function period(Request $r, int $bid): array
    {
        $d = $r->validate(['period' => 'nullable|in:today,7d,30d,90d,custom', 'from' => 'required_if:period,custom|nullable|date', 'to' => 'required_if:period,custom|nullable|date|after_or_equal:from']);
        $tz = LinkedInSetting::forBusiness($bid)->timezone;
        [$from, $to] = LinkedInAnalyticsService::range($d['period'] ?? '30d', $d['from'] ?? null, $d['to'] ?? null, $tz);
        abort_if($from->diffInDays($to) > 366, 422, 'Choose at most one year.');

        return [$from, $to, $tz];
    }
}
