<?php

namespace App\Services\LinkedIn;

use App\Models\LinkedInConnection;
use App\Models\LinkedInDestination;
use App\Models\LinkedInMedia;
use App\Models\LinkedInPost;
use App\Models\LinkedInSchedule;

/** The only shapes the web panel and the app receive. Tokens, file paths and internal ids are never included. */
final class LinkedInPresenter
{
    public static function connection(LinkedInConnection $c, ?int $viewerId = null): array
    {
        $days = $c->expires_at ? (int) floor(now()->diffInDays($c->expires_at, false)) : null;

        return [
            'id' => $c->public_id, 'name' => $c->name, 'picture_url' => $c->picture_url, 'status' => $c->status,
            'connected_by_me' => $viewerId !== null && (int) $c->user_id === $viewerId,
            'connected_by' => $c->user?->name, 'scopes' => array_values($c->scopes ?? []),
            'can_post_profile' => $c->hasScope('w_member_social'), 'can_post_pages' => $c->hasScope('w_organization_social'),
            'analytics_access' => $c->hasScope('r_member_postAnalytics') || $c->hasScope('rw_organization_admin'),
            'expires_at' => $c->expires_at?->toIso8601String(), 'expires_in_days' => $days,
            'token_state' => match (true) { $c->status !== 'connected' => $c->status, $days !== null && $days < 0 => 'expired', $days !== null && $days <= 7 => 'expiring', default => 'valid' },
            'auto_refresh' => $c->refresh_token !== null && $c->refresh_token !== '',
            'last_checked_at' => $c->last_checked_at?->toIso8601String(), 'last_error' => $c->last_error,
            'destinations' => $c->relationLoaded('destinations') ? $c->destinations->map(fn ($d) => self::destination($d))->values()->all() : [],
            'connected_at' => $c->created_at?->toIso8601String(),
        ];
    }

    public static function destination(LinkedInDestination $d): array
    {
        return ['id' => $d->public_id, 'type' => $d->type, 'name' => $d->name, 'logo_url' => $d->logo_url, 'role' => $d->role, 'is_active' => $d->is_active,
            'urn' => $d->urn, 'connection_status' => $d->relationLoaded('connection') ? $d->connection?->status : null];
    }

    public static function post(LinkedInPost $p, bool $detail = false): array
    {
        $tz = $p->timezone ?: 'Asia/Kolkata';
        $data = [
            'id' => $p->public_id, 'title' => $p->title, 'commentary' => $p->commentary, 'post_type' => $p->post_type, 'status' => $p->status, 'source' => $p->source,
            'language' => $p->language, 'article_url' => $p->article_url, 'article_title' => $p->article_title, 'article_description' => $p->article_description,
            'utm_tracking' => $p->utm_tracking, 'timezone' => $tz,
            'destination' => $p->destination ? self::destination($p->destination) : null,
            'schedule_id' => $p->schedule?->public_id, 'schedule_name' => $p->schedule?->name,
            'scheduled_at' => $p->scheduled_at?->toIso8601String(), 'scheduled_local' => $p->scheduled_at?->copy()->setTimezone($tz)->format('Y-m-d H:i'),
            'approved' => (bool) $p->approved_at, 'approved_at' => $p->approved_at?->toIso8601String(), 'approved_by' => $p->approver?->name,
            'published_at' => $p->published_at?->toIso8601String(), 'linkedin_post_url' => $p->linkedin_post_url, 'linkedin_post_urn' => $p->linkedin_post_urn,
            'attempts' => $p->attempts, 'error_code' => $p->error_code, 'last_error' => $p->last_error,
            'created_by' => $p->author?->name, 'created_at' => $p->created_at?->toIso8601String(), 'updated_at' => $p->updated_at?->toIso8601String(),
            'media' => $p->relationLoaded('media') ? $p->media->map(fn ($m) => self::media($m))->values()->all() : [],
            'actions' => self::actions($p),
            'suggested_day' => $p->metadata['plan_day'] ?? null,
        ];
        if ($detail) {
            $data['attempt_log'] = $p->attemptsLog()->limit(20)->get()->map(fn ($a) => ['attempt' => $a->attempt, 'outcome' => $a->outcome, 'http_status' => $a->http_status,
                'error_code' => $a->error_code, 'message' => $a->message, 'started_at' => $a->started_at?->toIso8601String(), 'finished_at' => $a->finished_at?->toIso8601String()])->all();
            $data['preview'] = self::preview($p);
        }

        return $data;
    }

    public static function media(LinkedInMedia $m): array
    {
        return ['id' => $m->public_id, 'kind' => $m->kind, 'name' => $m->original_name, 'mime' => $m->mime, 'size_bytes' => (int) $m->size_bytes,
            'alt_text' => $m->alt_text, 'upload_status' => $m->upload_status, 'error' => $m->error, 'from_library' => ! $m->owned_file];
    }

    public static function schedule(LinkedInSchedule $s): array
    {
        return ['id' => $s->public_id, 'name' => $s->name, 'frequency' => $s->frequency, 'interval_days' => $s->interval_days, 'weekdays' => $s->weekdays,
            'day_of_month' => $s->day_of_month, 'time_of_day' => $s->time_of_day, 'timezone' => $s->timezone, 'status' => $s->status,
            'destination' => $s->destination ? self::destination($s->destination) : null,
            'next_run_at' => $s->next_run_at?->toIso8601String(), 'next_run_local' => $s->next_run_at?->copy()->setTimezone($s->timezone)->format('Y-m-d H:i'),
            'last_run_at' => $s->last_run_at?->toIso8601String(),
            'queued_posts' => \App\Models\LinkedInPost::where('schedule_id', $s->id)->where('status', 'in_queue')->count()];
    }

    /** What LinkedIn will show: text with the "...see more" cut that LinkedIn applies to long posts. */
    public static function preview(LinkedInPost $p): array
    {
        $text = (string) $p->commentary;

        return ['author' => $p->destination?->name, 'author_image' => $p->destination?->logo_url, 'type' => $p->destination?->type,
            'text' => $text, 'visible_text' => mb_strlen($text) > 210 ? rtrim(mb_substr($text, 0, 210)).'…' : $text, 'see_more' => mb_strlen($text) > 210,
            'characters' => mb_strlen($text), 'max_characters' => (int) config('linkedin.commentary_max'),
            'hashtags' => preg_match_all('/(?<=^|[\s(])#([\p{L}\p{M}\p{N}_]+)/u', $text, $m) ? array_values(array_unique($m[1])) : []];
    }

    /** Which buttons make sense for this post right now. The server checks again on every action. */
    public static function actions(LinkedInPost $p): array
    {
        $s = $p->status;

        return [
            'edit' => in_array($s, LinkedInPost::EDITABLE, true), 'delete' => in_array($s, ['draft', 'cancelled', 'failed'], true),
            'approve' => in_array($s, ['draft', 'failed', 'cancelled'], true), 'publish' => in_array($s, ['draft', 'cancelled'], true),
            'schedule' => in_array($s, ['draft', 'scheduled', 'cancelled', 'failed', 'in_queue'], true), 'cancel' => in_array($s, ['scheduled', 'in_queue', 'queued'], true) && ! $p->post_request_sent_at,
            'unschedule' => in_array($s, ['scheduled', 'in_queue', 'cancelled', 'failed'], true), 'retry' => $s === 'failed' && ! $p->linkedin_post_urn,
            'verify' => $s === 'verification_required', 'duplicate' => true, 'view' => (bool) $p->linkedin_post_url,
        ];
    }
}
