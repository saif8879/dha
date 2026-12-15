{{-- Date range list. "for" says which part of the page it changes. --}}
@props(['for', 'period', 'plain' => false, 'custom' => false])
<div class="dropdown dash-period" data-period-menu="{{ $for }}">
    <button type="button" class="{{ $plain ? 'dash-plain-select' : 'dn-select-button dash-period-button' }}" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false" aria-label="Date range: {{ $period['label'] }}">
        @unless ($plain)<x-lucide name="calendar" size="18" />@endunless
        <span data-period-label>{{ $period['label'] }}</span>
        <x-lucide name="chevron-down" size="18" />
    </button>
    <div class="dropdown-menu dropdown-menu-end">
        @foreach (\App\Services\Dashboard\DashboardPeriod::OPTIONS as $key => $label)
            @continue($key === 'custom' && ! $custom)
            <button type="button" class="dropdown-item dn-choice {{ $period['key'] === $key ? 'active' : '' }}" data-period="{{ $key }}">
                <span>{{ $label }}</span><x-lucide name="check" size="16" class="dash-tick" />
            </button>
        @endforeach
        @if ($custom)
            <form class="dash-custom-range" data-custom-range @if ($period['key'] !== 'custom') hidden @endif novalidate>
                <label>From <input type="date" name="from" class="form-control form-control-sm" value="{{ $period['from'] }}" max="{{ now('Asia/Kolkata')->toDateString() }}" required></label>
                <label>To <input type="date" name="to" class="form-control form-control-sm" value="{{ $period['to'] }}" max="{{ now('Asia/Kolkata')->toDateString() }}" required></label>
                <p class="dash-range-error" role="alert" hidden></p>
                <button type="submit" class="btn btn-primary btn-sm">Apply</button>
            </form>
        @endif
    </div>
</div>
