<?php

namespace App\Services\Dashboard;

use App\Support\IndiaTime;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/** The date range chosen on the dashboard. Days start and end in Indian time, whatever zone the server saves in. */
class DashboardPeriod
{
    public const OPTIONS = ['last_7_days' => 'Last 7 days', 'last_30_days' => 'Last 30 days', 'this_month' => 'This month', 'custom' => 'Custom'];

    private const MAX_DAYS = 366;

    private function __construct(public readonly string $key, public readonly string $label, public readonly Carbon $from, public readonly Carbon $until) {}

    public static function rules(): array
    {
        return [
            'period' => ['nullable', 'in:'.implode(',', array_keys(self::OPTIONS))],
            'from' => ['nullable', 'required_if:period,custom', 'date_format:Y-m-d'],
            'to' => ['nullable', 'required_if:period,custom', 'date_format:Y-m-d', 'after_or_equal:from', 'before_or_equal:'.now(IndiaTime::ZONE)->toDateString()],
        ];
    }

    public static function messages(): array
    {
        return [
            'from.required_if' => 'Choose a start date.', 'to.required_if' => 'Choose an end date.',
            'to.after_or_equal' => 'The end date must be on or after the start date.', 'to.before_or_equal' => 'The end date cannot be in the future.',
        ];
    }

    /** Reads a validated request. */
    public static function fromRequest(Request $request): self
    {
        return self::make((string) $request->input('period', 'last_7_days'), $request->input('from'), $request->input('to'));
    }

    public static function make(string $key = 'last_7_days', ?string $from = null, ?string $to = null): self
    {
        $today = now(IndiaTime::ZONE)->startOfDay();
        $until = $today->copy()->addDay();
        $start = match ($key) {
            'last_30_days' => $today->copy()->subDays(29),
            'this_month' => $today->copy()->startOfMonth(),
            'custom' => Carbon::createFromFormat('Y-m-d', (string) $from, IndiaTime::ZONE)->startOfDay(),
            default => $today->copy()->subDays(6),
        };
        $label = self::OPTIONS[$key] ?? self::OPTIONS['last_7_days'];
        if ($key === 'custom') {
            $until = Carbon::createFromFormat('Y-m-d', (string) $to, IndiaTime::ZONE)->startOfDay()->addDay();
            $start = $start->max($until->copy()->subDays(self::MAX_DAYS));
            $last = $until->copy()->subDay();
            $label = $start->equalTo($last) ? $start->format('d M Y') : $start->format($start->year === $last->year ? 'd M' : 'd M Y').' – '.$last->format('d M Y');
        }

        return new self(isset(self::OPTIONS[$key]) ? $key : 'last_7_days', $label, $start, $until);
    }

    public function days(): int
    {
        return (int) round($this->from->diffInDays($this->until));
    }

    public function previousFrom(): Carbon
    {
        return $this->from->copy()->subDays($this->days());
    }

    public function comparison(): string
    {
        return $this->days() === 1 ? 'vs previous day' : 'vs prev '.$this->days().' days';
    }

    /** Saved times have no zone of their own: they follow the server zone, so limits must too. */
    public static function stored(Carbon $moment): string
    {
        return $moment->copy()->timezone(date_default_timezone_get())->format('Y-m-d H:i:s');
    }

    /** Chart steps: days, then weeks, then months, so a long range never draws hundreds of bars. */
    public function buckets(): array
    {
        $days = $this->days();
        $unit = $days <= 31 ? 'day' : ($days <= 184 ? 'week' : 'month');
        $buckets = [];
        for ($start = $this->from->copy(); $start->lt($this->until); $start = $end) {
            $end = match ($unit) {
                'day' => $start->copy()->addDay(),
                'week' => $start->copy()->addWeek(),
                default => $start->copy()->startOfMonth()->addMonth(),
            };
            $end = $end->min($this->until);
            $last = $end->copy()->subDay();
            $buckets[] = [
                'label' => $unit === 'month' ? $start->format('M') : ($days <= 7 ? $start->format('D') : $start->format('d M')),
                'title' => $start->isSameDay($last) ? $start->format('D, d M Y') : $start->format('d M').' – '.$last->format('d M Y'),
                'from' => self::stored($start),
                'until' => self::stored($end),
            ];
        }

        return $buckets;
    }

    public function toArray(): array
    {
        return ['key' => $this->key, 'label' => $this->label, 'from' => $this->from->toDateString(), 'to' => $this->until->copy()->subDay()->toDateString(),
            'days' => $this->days(), 'comparison' => $this->comparison()];
    }
}
