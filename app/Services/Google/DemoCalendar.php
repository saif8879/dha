<?php

namespace App\Services\Google;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

final class DemoCalendar
{
    private const EVENTS = 'https://www.googleapis.com/calendar/v3/calendars/primary/events';

    public function __construct(private GoogleClient $google) {}

    public function host(): ?object
    {
        return DB::table('google_calendar_connections as c')->join('users as u', 'u.id', '=', 'c.user_id')
            ->whereNotNull('c.availability')->whereNull('u.deleted_at')->where('u.platform_role', 'super_admin')
            ->where('u.status', 'active')->when(config('launch.super_admin_require_2fa'), fn ($q) => $q->whereNotNull('u.two_factor_confirmed_at'))
            ->orderByDesc('c.updated_at')->first(['c.*']);
    }

    /** Expand recurring events and exclude busy or all-day events, without returning private event details. */
    public function slots(object $host, string $token): array
    {
        $rules = json_decode($host->availability, true);
        $now = CarbonImmutable::now($rules['timezone']);
        $limit = $now->startOfDay()->addDays(7);
        $query = [
            'timeMin' => $now->toRfc3339String(), 'timeMax' => $limit->toRfc3339String(),
            'timeZone' => $rules['timezone'], 'singleEvents' => 'true', 'maxResults' => 250,
            'fields' => 'nextPageToken,items(start,end,status,transparency)',
        ];
        $busy = [];
        do {
            $page = $this->google->request($token, self::EVENTS.'?'.http_build_query($query));
            foreach ($page['items'] ?? [] as $item) {
                if (($item['status'] ?? null) === 'cancelled' || ($item['transparency'] ?? null) === 'transparent') {
                    continue;
                }
                $busy[] = [
                    CarbonImmutable::parse($item['start']['dateTime'] ?? $item['start']['date'], $rules['timezone']),
                    CarbonImmutable::parse($item['end']['dateTime'] ?? $item['end']['date'], $rules['timezone']),
                ];
            }
            $query['pageToken'] = $page['nextPageToken'] ?? null;
        } while ($query['pageToken']);

        $slots = [];
        $recent = Cache::get("demo-booked-{$host->id}", []);
        for ($day = $now->startOfDay(); $day->lt($limit); $day = $day->addDay()) {
            if (! in_array($day->dayOfWeekIso, $rules['days'])) {
                continue;
            }
            $close = $day->setTimeFromTimeString($rules['end']);
            for ($slot = $day->setTimeFromTimeString($rules['start']); $slot->lt($close); $slot = $end) {
                $end = $slot->addMinutes($rules['minutes']);
                if ($end->gt($close) || $slot->lt($now->addHour()) || ($recent[$slot->timestamp] ?? 0) > $now->timestamp) {
                    continue;
                }
                foreach ($busy as [$from, $to]) {
                    if ($from->lt($end) && $to->gt($slot)) {
                        continue 2;
                    }
                }
                $slots[$slot->timestamp] = $slot;
            }
        }

        return $slots;
    }

    public function book(array $demo, string $email, int $timestamp): array
    {
        $lock = Cache::lock('google-demo-calendar', 120);
        if (! $lock->get()) {
            throw new GoogleFailure('Another booking is being confirmed. Please try again shortly.');
        }
        try {
            $host = $this->host();
            if (! $host || $host->id != $demo['host'] || $demo['until'] <= now()->timestamp) {
                throw new GoogleFailure('The booking window has closed. Our team will follow up by phone.');
            }
            $token = $this->google->token('calendar', $host->credentials_encrypted);
            $start = $this->slots($host, $token)[$timestamp] ?? null;
            if (! $start) {
                throw new GoogleFailure('This time is no longer available. Choose another slot.');
            }
            $rules = json_decode($host->availability, true);
            // The same verified request always uses the same event ID, including after a lost response.
            $event = $this->google->request($token, self::EVENTS.'?conferenceDataVersion=1&sendUpdates=all', [
                'id' => $demo['id'], 'summary' => 'Dhanode demo', 'visibility' => 'private',
                'start' => ['dateTime' => $start->toRfc3339String()],
                'end' => ['dateTime' => $start->addMinutes($rules['minutes'])->toRfc3339String()],
                'attendees' => [['email' => $email]], 'guestsCanInviteOthers' => false,
                'conferenceData' => ['createRequest' => ['requestId' => $demo['id'], 'conferenceSolutionKey' => ['type' => 'hangoutsMeet']]],
                'reminders' => ['useDefault' => false, 'overrides' => [['method' => 'popup', 'minutes' => 15]]],
            ]);
            if (empty($event['id']) || ($event['status'] ?? '') === 'cancelled') {
                throw new GoogleFailure('Google did not confirm the demo. Check your calendar before retrying.');
            }
            // Cover the short delay before the event appears in Calendar list responses.
            $key = "demo-booked-{$host->id}";
            $recent = array_filter(Cache::get($key, []), fn ($expiry) => $expiry > now()->timestamp);
            $recent[$timestamp] = now()->timestamp + 120;
            Cache::put($key, $recent, 120);
            $meet = $event['hangoutLink'] ?? '';

            return [
                'time' => $start->format('D, j M Y, g:i A T'),
                'meet' => preg_match('~^https://meet\.google\.com/[a-z0-9-]+$~D', $meet) ? $meet : null,
            ];
        } finally {
            $lock->release();
        }
    }
}
