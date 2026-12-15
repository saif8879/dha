<?php

namespace App\Services\LinkedIn;

use App\Jobs\PublishLinkedInPost;
use App\Models\GeneratedAsset;
use App\Models\LinkedInDestination;
use App\Models\LinkedInMedia;
use App\Models\LinkedInPost;
use App\Models\LinkedInSchedule;
use App\Models\LinkedInSetting;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Every change to a LinkedIn post goes through here, so the web panel and the app follow the same rules. */
class LinkedInPostService
{
    public const TYPES = ['text', 'image', 'multi_image', 'video', 'document', 'article'];

    public function __construct(private readonly LinkedInEntitlements $entitlements) {}

    public function create(int $businessId, int $userId, array $data, string $source = 'manual'): LinkedInPost
    {
        $settings = LinkedInSetting::forBusiness($businessId);

        return LinkedInPost::create([
            'public_id' => (string) Str::ulid(), 'business_id' => $businessId, 'created_by' => $userId, 'status' => 'draft', 'source' => $source,
            'destination_id' => $this->destinationId($businessId, $data['destination_id'] ?? null),
            'title' => $data['title'] ?? null, 'commentary' => (string) ($data['commentary'] ?? ''), 'post_type' => $data['post_type'] ?? 'text',
            'article_url' => $data['article_url'] ?? null, 'article_title' => $data['article_title'] ?? null, 'article_description' => $data['article_description'] ?? null,
            'utm_tracking' => (bool) ($data['utm_tracking'] ?? $settings->utm_tracking), 'language' => $data['language'] ?? null,
            'timezone' => $data['timezone'] ?? $settings->timezone, 'idempotency_key' => $data['idempotency_key'] ?? null,
            'metadata' => $data['metadata'] ?? null,
        ]);
    }

    /** Editing a scheduled post keeps it scheduled only because the editor re-approves it by saving. */
    public function update(LinkedInPost $post, int $userId, array $data): LinkedInPost
    {
        $this->assertEditable($post);
        $fields = collect($data)->only(['title', 'commentary', 'post_type', 'article_url', 'article_title', 'article_description', 'utm_tracking', 'language', 'timezone'])->all();
        if (isset($fields['post_type'])) {
            $media = $post->media()->get();
            $fields['post_type'] = self::typeFor($fields['post_type'], $media->where('kind', 'image')->count());
            if ($media->isNotEmpty() && ($problem = self::mediaProblem($fields['post_type'], $media->pluck('kind')->all()))) {
                throw ValidationException::withMessages(['post_type' => $problem.' Remove the attached files first, or keep the current post type.']);
            }
        }
        if (array_key_exists('destination_id', $data)) {
            $fields['destination_id'] = $this->destinationId($post->business_id, $data['destination_id']);
        }
        DB::transaction(function () use ($post, $fields, $userId) {
            $post->update($fields);
            if (in_array($post->status, ['scheduled', 'in_queue'], true)) {
                $this->validateReady($post);
                $post->update(['approved_by' => $userId, 'approved_at' => now(), 'approved_hash' => $post->contentHash()]);
                LinkedInAudit::record($post->business_id, $userId, 'post.reapproved', 'linkedin_post', $post->public_id, ['reason' => 'edited']);
            } elseif ($post->approved_at) {
                $post->update(['approved_by' => null, 'approved_at' => null, 'approved_hash' => null]);
            }
        });

        return $post->fresh();
    }

    public function attachUpload(LinkedInPost $post, int $userId, UploadedFile $file, ?string $alt): LinkedInMedia
    {
        $this->assertEditable($post);
        $extension = strtolower($file->getClientOriginalExtension() ?: $file->extension());
        $kind = collect(['image', 'video', 'document'])->first(fn ($k) => in_array($extension, config("linkedin.media.$k.mimes"), true))
            ?? throw ValidationException::withMessages(['file' => 'Use JPG, PNG, GIF, MP4, PDF, DOC, DOCX, PPT or PPTX.']);
        $sizeKb = (int) ceil($file->getSize() / 1024);
        if ($sizeKb > config("linkedin.media.$kind.max_kb") || ($kind === 'video' && $sizeKb < config('linkedin.media.video.min_kb'))) {
            throw ValidationException::withMessages(['file' => $kind === 'video' ? 'Videos must be between 75 KB and 500 MB.' : ucfirst($kind).'s can be at most '.(config("linkedin.media.$kind.max_kb") / 1024).' MB.']);
        }
        // The content is checked, not the name: the detected type must match the extension family.
        $mime = (string) $file->getMimeType();
        $expected = ['image' => fn ($m) => in_array($m, ['image/jpeg', 'image/png', 'image/gif'], true), 'video' => fn ($m) => in_array($m, ['video/mp4', 'application/mp4'], true),
            'document' => fn ($m) => in_array($m, ['application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                'application/vnd.ms-powerpoint', 'application/vnd.openxmlformats-officedocument.presentationml.presentation', 'application/zip', 'application/octet-stream', 'application/x-ole-storage', 'application/CDFV2'], true)];
        if (! $expected[$kind]($mime)) {
            throw ValidationException::withMessages(['file' => 'The file content does not match its type.']);
        }
        $this->assertMediaFits($post, $kind);
        $path = $file->storeAs('linkedin/'.$post->public_id, Str::ulid().'.'.$extension, 'local');

        return $this->addMedia($post, $userId, $kind, 'local', $path, true, Str::limit($file->getClientOriginalName(), 250, ''), $mime, (int) $file->getSize(), $alt);
    }

    /** Media from the AI Library (generated images and videos of this business). */
    public function attachAsset(LinkedInPost $post, int $userId, string $assetPublicId, ?string $alt): LinkedInMedia
    {
        $this->assertEditable($post);
        $asset = GeneratedAsset::where('business_id', $post->business_id)->where('public_id', $assetPublicId)->where('status', 'ready')
            ->whereIn('asset_type', ['image', 'video'])->first() ?? throw ValidationException::withMessages(['asset_id' => 'This AI Library item is not available.']);
        $kind = $asset->asset_type;
        if (! $asset->file_path || ! Storage::disk('public')->exists($asset->file_path)) {
            throw ValidationException::withMessages(['asset_id' => 'The file of this AI Library item is not stored on this server.']);
        }
        $extension = strtolower(pathinfo($asset->file_path, PATHINFO_EXTENSION));
        if (! in_array($extension, config("linkedin.media.$kind.mimes"), true)) {
            throw ValidationException::withMessages(['asset_id' => 'LinkedIn does not accept this file type ('.$extension.').']);
        }
        $this->assertMediaFits($post, $kind);
        $size = (int) Storage::disk('public')->size($asset->file_path);

        return $this->addMedia($post, $userId, $kind, 'public', $asset->file_path, false, basename($asset->file_path), Storage::disk('public')->mimeType($asset->file_path) ?: null, $size, $alt);
    }

    public function removeMedia(LinkedInPost $post, LinkedInMedia $media): void
    {
        $this->assertEditable($post);
        abort_unless($media->post_id === $post->id, 404);
        if ($media->owned_file) {
            Storage::disk($media->disk)->delete($media->path);
        }
        $media->delete();
        // The post keeps its type, so a removed photo, video or document can simply be replaced.
        $this->revokeApprovalIfDraft($post);
    }

    /** Approval = a person confirms this exact content and destination. AI-written posts always need it. */
    public function approve(LinkedInPost $post, int $userId): LinkedInPost
    {
        $this->assertEditable($post);
        $this->validateReady($post);
        $this->assertMayPostAs($post, $userId);
        $post->update(['approved_by' => $userId, 'approved_at' => now(), 'approved_hash' => $post->contentHash()]);
        LinkedInAudit::record($post->business_id, $userId, 'post.approved', 'linkedin_post', $post->public_id, ['destination' => $post->destination?->public_id, 'source' => $post->source]);

        return $post->fresh();
    }

    public function schedule(LinkedInPost $post, int $userId, string $when, ?string $timezone = null): LinkedInPost
    {
        $timezone = $this->timezone($timezone ?: $post->timezone);
        $at = LinkedInTime::db(Carbon::parse($when, $timezone));
        if ($at->lt(now()->addMinutes(5)) || $at->gt(now()->addDays((int) config('linkedin.schedule_max_days')))) {
            throw ValidationException::withMessages(['scheduled_at' => 'Choose a time between 5 minutes and '.config('linkedin.schedule_max_days').' days from now.']);
        }
        $adding = in_array($post->status, ['scheduled', 'in_queue'], true) ? 0 : 1;
        $this->entitlements->assertCanSchedule($post->business_id, $adding);
        $this->approve($post, $userId);
        $post->update(['status' => 'scheduled', 'scheduled_at' => $at, 'timezone' => $timezone, 'schedule_id' => null, 'error_code' => null, 'last_error' => null]);
        LinkedInAudit::record($post->business_id, $userId, 'post.scheduled', 'linkedin_post', $post->public_id, ['scheduled_at' => $at->toIso8601String()]);

        return $post->fresh();
    }

    public function enqueue(LinkedInPost $post, int $userId, LinkedInSchedule $schedule): LinkedInPost
    {
        abort_unless($schedule->business_id === $post->business_id && $schedule->status !== 'cancelled', 404);
        $adding = in_array($post->status, ['scheduled', 'in_queue'], true) ? 0 : 1;
        $this->entitlements->assertCanSchedule($post->business_id, $adding);
        if (! $post->destination_id) {
            $post->update(['destination_id' => $schedule->destination_id]);
        }
        if ($post->destination_id !== $schedule->destination_id) {
            throw ValidationException::withMessages(['schedule_id' => 'This post goes to a different LinkedIn account than the schedule.']);
        }
        $this->approve($post, $userId);
        $post->update(['status' => 'in_queue', 'schedule_id' => $schedule->id, 'scheduled_at' => null, 'error_code' => null, 'last_error' => null]);
        LinkedInAudit::record($post->business_id, $userId, 'post.queued', 'linkedin_post', $post->public_id, ['schedule' => $schedule->public_id]);

        return $post->fresh();
    }

    /**
     * Approves the post and publishes it during this request when it fits (see PublishLinkedInPost::runNow),
     * so the answer is LinkedIn's real result. Video and large files continue on the "linkedin" queue.
     */
    public function publishNow(LinkedInPost $post, int $userId): LinkedInPost
    {
        $this->entitlements->assertPublishing($post->business_id);
        $this->approve($post, $userId);
        // One conditional update: of two clicks at the same moment only one moves the post on.
        $taken = LinkedInPost::whereKey($post->id)->whereIn('status', LinkedInPost::EDITABLE)->whereNull('linkedin_post_urn')
            ->update(['status' => 'queued', 'scheduled_at' => now(), 'schedule_id' => null, 'error_code' => null, 'last_error' => null, 'post_request_sent_at' => null, 'updated_at' => now()]);
        if (! $taken) {
            throw ValidationException::withMessages(['status' => 'This post is already being published.']);
        }
        PublishLinkedInPost::runNow($post->id);

        return $post->fresh();
    }

    public function cancel(LinkedInPost $post, int $userId): LinkedInPost
    {
        $changed = LinkedInPost::whereKey($post->id)->whereIn('status', ['scheduled', 'in_queue', 'queued'])->whereNull('post_request_sent_at')
            ->update(['status' => 'cancelled', 'scheduled_at' => null, 'schedule_id' => null, 'updated_at' => now()]);
        if (! $changed) {
            throw ValidationException::withMessages(['status' => 'Only scheduled or waiting posts can be cancelled. This post is '.str_replace('_', ' ', $post->status).'.']);
        }
        LinkedInAudit::record($post->business_id, $userId, 'post.cancelled', 'linkedin_post', $post->public_id);

        return $post->fresh();
    }

    /** Back to draft, e.g. to change it without keeping the schedule. */
    public function unschedule(LinkedInPost $post): LinkedInPost
    {
        LinkedInPost::whereKey($post->id)->whereIn('status', ['scheduled', 'in_queue', 'cancelled', 'failed'])->whereNull('post_request_sent_at')
            ->update(['status' => 'draft', 'scheduled_at' => null, 'schedule_id' => null, 'approved_by' => null, 'approved_at' => null, 'approved_hash' => null, 'updated_at' => now()]);

        return $post->fresh();
    }

    public function retry(LinkedInPost $post, int $userId): LinkedInPost
    {
        if ($post->status !== 'failed' || $post->linkedin_post_urn) {
            throw ValidationException::withMessages(['status' => 'Only failed posts can be retried.']);
        }
        if (($post->metadata['media_failure'] ?? false)) {
            $post->media()->update(['upload_status' => 'pending', 'linkedin_urn' => null]);
        }

        return $this->publishNow($post, $userId);
    }

    /**
     * Manual check after an uncertain result: the person looked on LinkedIn.
     * "published" records it without publishing again; "not_published" makes the post retryable.
     */
    public function resolveVerification(LinkedInPost $post, int $userId, string $outcome, ?string $url): LinkedInPost
    {
        if ($post->status !== 'verification_required') {
            throw ValidationException::withMessages(['status' => 'This post does not need a check.']);
        }
        if ($outcome === 'published') {
            $urn = $url && preg_match('#^https://www\.linkedin\.com/feed/update/(urn:li:(?:share|ugcPost|activity):\d+)/?#', $url, $m) ? $m[1] : null;
            $post->update(['status' => 'published', 'published_at' => $post->post_request_sent_at ?? now(), 'linkedin_post_urn' => $urn,
                'linkedin_post_url' => $urn ? LinkedInPublisher::postUrl($urn) : null, 'error_code' => null, 'last_error' => null,
                'metadata' => array_merge($post->metadata ?? [], ['confirmed_manually_by' => $userId])]);
        } else {
            $post->update(['status' => 'failed', 'post_request_sent_at' => null, 'error_code' => 'LINKEDIN_NOT_FOUND_ON_CHECK', 'last_error' => 'Checked on LinkedIn: not published. You can retry.']);
        }
        LinkedInAudit::record($post->business_id, $userId, 'post.verified', 'linkedin_post', $post->public_id, ['outcome' => $outcome]);

        return $post->fresh();
    }

    public function duplicate(LinkedInPost $post, int $userId): LinkedInPost
    {
        $copy = $this->create($post->business_id, $userId, [
            'destination_id' => $post->destination?->public_id, 'title' => $post->title ? Str::limit('Copy of '.$post->title, 140, '') : null,
            'commentary' => $post->commentary, 'post_type' => $post->post_type, 'article_url' => $post->article_url, 'article_title' => $post->article_title,
            'article_description' => $post->article_description, 'utm_tracking' => $post->utm_tracking, 'language' => $post->language, 'timezone' => $post->timezone,
        ], $post->source === 'ai' ? 'ai' : 'manual');
        foreach ($post->media as $media) {
            $path = $media->path;
            if ($media->owned_file) {
                $path = 'linkedin/'.$copy->public_id.'/'.Str::ulid().'.'.pathinfo($media->path, PATHINFO_EXTENSION);
                Storage::disk($media->disk)->copy($media->path, $path);
            }
            $this->addMedia($copy, $userId, $media->kind, $media->disk, $path, $media->owned_file, $media->original_name, $media->mime, $media->size_bytes, $media->alt_text);
        }

        return $copy->fresh();
    }

    public function delete(LinkedInPost $post): void
    {
        if (! in_array($post->status, ['draft', 'cancelled', 'failed'], true)) {
            throw ValidationException::withMessages(['status' => 'Only drafts, cancelled and failed posts can be deleted. Cancel a scheduled post first.']);
        }
        foreach ($post->media as $media) {
            if ($media->owned_file) {
                Storage::disk($media->disk)->delete($media->path);
            }
        }
        $post->delete();
    }

    /** What LinkedIn needs for this post type, checked before approval so scheduled posts do not fail later. */
    public function validateReady(LinkedInPost $post): void
    {
        $errors = [];
        $text = trim($post->commentary);
        $media = $post->media()->get();
        $images = $media->where('kind', 'image')->count();
        if ($text === '' && ! in_array($post->post_type, ['image', 'multi_image', 'video', 'document'], true)) {
            $errors['commentary'] = 'Write the post text.';
        }
        if (mb_strlen($post->commentary) > (int) config('linkedin.commentary_max')) {
            $errors['commentary'] = 'LinkedIn posts can have at most '.config('linkedin.commentary_max').' characters.';
        }
        $destination = $post->destination;
        if (! $destination || ! $destination->is_active || $destination->connection?->status !== 'connected') {
            $errors['destination_id'] = 'Choose a connected LinkedIn account or page.';
        } elseif ($destination->type === 'organization' && ! $this->entitlements->for($post->business_id)['company_pages']) {
            $errors['destination_id'] = 'Company page publishing is not enabled for this business.';
        }
        [$ok, $field, $message] = match ($post->post_type) {
            'image' => [$images === 1 && $media->count() === 1, 'media', 'An image post needs exactly one image.'],
            'multi_image' => [$images >= 2 && $images <= (int) config('linkedin.media.max_images') && $media->count() === $images, 'media', 'A multi-image post needs 2 to 20 images and nothing else.'],
            'video' => [$media->where('kind', 'video')->count() === 1 && $media->count() === 1, 'media', 'A video post needs exactly one MP4 video.'],
            'document' => [$media->where('kind', 'document')->count() === 1 && $media->count() === 1, 'media', 'A document post needs exactly one PDF, Word or PowerPoint file.'],
            'article' => [$this->validArticle($post), 'article_url', 'Enter a public https link and a title for the article.'],
            default => [$media->isEmpty(), 'media', 'Remove the attachments or choose a post type that uses them.'],
        };
        if (! $ok) {
            $errors[$field] = $message;
        }
        if ($post->post_type === 'article' && $media->where('kind', '!=', 'image')->isNotEmpty()) {
            $errors['media'] = 'An article can only have one thumbnail image.';
        }
        if ($media->where('upload_status', 'failed')->isNotEmpty() && $post->status !== 'failed') {
            $errors['media'] = 'Replace the attachment that LinkedIn could not process.';
        }
        if ($errors) {
            throw ValidationException::withMessages($errors);
        }
    }

    public function timezone(?string $timezone): string
    {
        return $timezone && in_array($timezone, timezone_identifiers_list(), true) ? $timezone : 'Asia/Kolkata';
    }

    private function validArticle(LinkedInPost $post): bool
    {
        $url = (string) $post->article_url;
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));

        return filled($post->article_title) && strlen($url) <= 2000 && parse_url($url, PHP_URL_SCHEME) === 'https' && $host !== '' && ! filter_var($host, FILTER_VALIDATE_IP)
            && ! in_array($host, ['localhost'], true) && ! str_ends_with($host, '.local') && ! str_ends_with($host, '.internal') && parse_url($url, PHP_URL_USER) === null;
    }

    /** A personal LinkedIn profile speaks for one person: only that person may approve posts to it. Company pages are shared. */
    public function assertMayPostAs(LinkedInPost $post, int $userId): void
    {
        $destination = $post->destination;
        if ($destination?->type === 'person' && (int) $destination->connection?->user_id !== $userId) {
            throw ValidationException::withMessages(['destination_id' => 'Only '.($destination->connection?->user?->name ?? 'the person who connected it').' can approve posts for their own LinkedIn profile.']);
        }
    }

    /** "image" with several photos is a multi-image post (the app sends "image" for both). */
    public static function typeFor(string $type, int $images): string
    {
        return $type === 'image' && $images > 1 ? 'multi_image' : $type;
    }

    /**
     * Why these files do not fit this post type, or null when they do.
     *
     * @param  array<int, string>  $kinds  the kinds of all files, including the one being added
     */
    public static function mediaProblem(string $type, array $kinds): ?string
    {
        $count = array_count_values($kinds);
        $images = $count['image'] ?? 0;
        $max = (int) config('linkedin.media.max_images');

        return match ($type) {
            'text' => null, // the type follows the first file added
            'article' => array_diff($kinds, ['image']) || $images > 1 ? 'A link post can have one thumbnail image and nothing else.' : null,
            'image', 'multi_image' => array_diff($kinds, ['image']) ? 'A photo post can only contain images.' : ($images > $max ? 'A LinkedIn post can have at most '.$max.' images.' : null),
            'video' => array_diff($kinds, ['video']) ? 'A video post can only contain one MP4 video.' : (($count['video'] ?? 0) > 1 ? 'A video post has one video. Remove the current video to replace it.' : null),
            'document' => array_diff($kinds, ['document']) ? 'A document post can only contain one PDF, Word or PowerPoint file.' : (($count['document'] ?? 0) > 1 ? 'A document post has one document. Remove the current one to replace it.' : null),
            default => null,
        };
    }

    private function assertMediaFits(LinkedInPost $post, string $kind): void
    {
        $kinds = $post->media()->pluck('kind')->push($kind)->all();
        // A text post takes the type of the file added to it.
        $type = $post->post_type === 'text' ? ($kind === 'image' ? 'image' : $kind) : $post->post_type;
        if ($problem = self::mediaProblem($type, $kinds)) {
            throw ValidationException::withMessages(['file' => $problem]);
        }
    }

    private function addMedia(LinkedInPost $post, int $userId, string $kind, string $disk, string $path, bool $owned, ?string $name, ?string $mime, int $size, ?string $alt): LinkedInMedia
    {
        $media = LinkedInMedia::create(['public_id' => (string) Str::ulid(), 'business_id' => $post->business_id, 'post_id' => $post->id, 'uploaded_by' => $userId,
            'kind' => $kind, 'disk' => $disk, 'path' => $path, 'owned_file' => $owned, 'original_name' => $name, 'mime' => $mime, 'size_bytes' => $size,
            'alt_text' => $alt ? Str::limit($alt, 290, '') : null, 'sort_order' => (int) $post->media()->max('sort_order') + 1]);
        $images = $post->media()->where('kind', 'image')->count();
        // The chosen type wins; a text post takes the type of its file; a second photo makes it a multi-image post.
        $type = match (true) {
            $post->post_type === 'article' => 'article',
            $kind === 'video' => 'video', $kind === 'document' => 'document',
            $post->post_type === 'multi_image' || $images > 1 => 'multi_image',
            default => 'image',
        };
        $post->update(['post_type' => $type]);
        $this->revokeApprovalIfDraft($post);

        return $media;
    }

    private function revokeApprovalIfDraft(LinkedInPost $post): void
    {
        if ($post->status === 'draft' && $post->approved_at) {
            $post->update(['approved_by' => null, 'approved_at' => null, 'approved_hash' => null]);
        }
    }

    private function assertEditable(LinkedInPost $post): void
    {
        if (! in_array($post->status, LinkedInPost::EDITABLE, true)) {
            throw ValidationException::withMessages(['status' => 'This post is '.str_replace('_', ' ', $post->status).' and can no longer be changed. Duplicate it to make a new one.']);
        }
    }

    private function destinationId(int $businessId, ?string $publicId): ?int
    {
        if (! $publicId) {
            return null;
        }

        return LinkedInDestination::where('business_id', $businessId)->where('public_id', $publicId)->value('id')
            ?? throw ValidationException::withMessages(['destination_id' => 'This LinkedIn account or page does not belong to the business.']);
    }
}
