@extends('layouts.admin')
@section('title', 'Marketing')
@section('content')
@php
    $can = $data['can'];
    $t = $data['totals'];
    $ads = $data['ads'];
    $num = fn ($n) => number_format((int) $n);
    $money = fn (?int $minor, ?string $currency) => $minor === null ? null : (strtoupper((string) $currency) === 'INR' ? '₹' : strtoupper((string) $currency).' ').number_format($minor / 100, 2);
    $colours = ['instagram' => 'var(--mkt-instagram)', 'threads' => 'var(--mkt-threads)', 'facebook' => 'var(--mkt-facebook)', 'linkedin' => 'var(--mkt-linkedin)', 'youtube' => 'var(--mkt-youtube)'];
    $names = ['instagram' => 'Instagram', 'threads' => 'Threads', 'facebook' => 'Facebook Pages', 'linkedin' => 'LinkedIn', 'youtube' => 'YouTube'];
    $isCustom = $period['key'] === 'custom';
    $create = array_filter([
        $can['social'] ? ['Social post', route('admin.social', ['tab' => 'compose']), 'mixed'] : null,
        $can['linkedin'] ? ['LinkedIn post', route('admin.linkedin'), 'linkedin'] : null,
        $can['youtube'] ? ['YouTube video', route('admin.youtube.index'), 'youtube'] : null,
        $can['meta'] ? ['Ad campaign (Facebook & Instagram)', route('admin.meta-ads.create-edit-campaign'), 'meta'] : null,
    ]);
@endphp
<div class="mkt-page">
<x-page-header title="Marketing" subtitle="Your social accounts, posts and ads in one place: what is coming up, how it went, and what needs attention.">
    <x-slot:actions>
        @if($create)
            <div class="dropdown">
                <button type="button" class="btn btn-primary dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false"><i class="bi bi-plus-lg" aria-hidden="true"></i> Create</button>
                <ul class="dropdown-menu dropdown-menu-end">
                    @foreach($create as [$label, $href, $pf])
                        <li><a class="dropdown-item d-flex align-items-center gap-2" href="{{ $href }}"><x-mkt.pf :provider="$pf" />{{ $label }}</a></li>
                    @endforeach
                </ul>
            </div>
        @endif
    </x-slot:actions>
</x-page-header>

{{-- Dates: plain links and a small form, so the page works without JavaScript and every view can be bookmarked. --}}
<div class="mkt-toolbar">
    <nav class="mkt-seg" aria-label="Dates">
        @foreach($ranges as $key => $label)
            @continue($key === 'custom')
            <a href="{{ route('admin.marketing', ['range' => $key]) }}" @if($period['key'] === $key) aria-current="true" @endif>{{ $label }}</a>
        @endforeach
        <a href="#mktCustom" data-bs-toggle="collapse" role="button" aria-expanded="{{ $isCustom ? 'true' : 'false' }}" aria-controls="mktCustom" @if($isCustom) aria-current="true" @endif>Custom</a>
    </nav>
    <span class="mkt-grow"></span>
    <span class="small mkt-muted">{{ $period['label'] }} · times in {{ $tz }}</span>
</div>
<form id="mktCustom" class="collapse {{ $isCustom ? 'show' : '' }} mb-3" method="get" action="{{ route('admin.marketing') }}">
    <input type="hidden" name="range" value="custom">
    <div class="d-flex flex-wrap align-items-end gap-2">
        <div><label class="form-label small mb-1" for="mktFrom">From</label><input type="date" class="form-control form-control-sm" id="mktFrom" name="from" value="{{ $period['from']->toDateString() }}" max="{{ now($tz)->toDateString() }}" required></div>
        <div><label class="form-label small mb-1" for="mktTo">To</label><input type="date" class="form-control form-control-sm" id="mktTo" name="to" value="{{ $period['to']->toDateString() }}" max="{{ now($tz)->toDateString() }}" required></div>
        <button class="btn btn-sm btn-outline-primary">Show</button>
        <span class="small mkt-muted">Up to {{ $maxDays }} days.</span>
    </div>
</form>

<div class="mkt-gap">
    {{-- Headline numbers for the chosen dates. Scheduled counts what is still to come, whatever the dates. --}}
    <section class="mkt-kpis" aria-label="Key numbers">
        <x-mkt.kpi label="Connected accounts" icon="person-check" :value="$num($t['accounts'])" href="#mktChannels"
                   :hint="$t['accounts_attention'] ? $t['accounts_attention'].' need attention' : ($t['accounts'] ? 'All working' : 'None connected yet')" :alert="$t['accounts_attention'] > 0" />
        @if($can['social'])
            <x-mkt.kpi label="Followers" icon="people" :value="$t['followers'] === null ? null : $num($t['followers'])" hint="Instagram and Threads, at the last check" />
        @endif
        <x-mkt.kpi label="Published" icon="send-check" :value="$num($t['published'])" :hint="$period['label']" />
        <x-mkt.kpi label="Scheduled" icon="calendar-event" :value="$num($t['scheduled'])" hint="Still to go out" :href="$can['social'] ? route('admin.social', ['tab' => 'calendar']) : null" />
        <x-mkt.kpi label="Failed" icon="exclamation-octagon" :value="$num($t['failed'])" :alert="$t['failed'] > 0" :hint="$t['failed'] ? 'Open a channel to retry' : 'Nothing failed'" />
        @if($ads)
            <x-mkt.kpi label="Leads from ads" icon="person-lines-fill" :value="$num($ads['lead_events'])" hint="Facebook and Instagram Lead Ads" :href="route('admin.meta-ads.ad-lead-events')" />
            <x-mkt.kpi label="Ad spend" icon="currency-exchange" :value="$money($ads['results']['spend_minor'] ?? null, $ads['results']['currency'] ?? null)" :hint="$ads['results'] ? $period['label'] : 'Ad results are not synced into Dhanode yet'" />
        @endif
    </section>

    <div class="row g-3">
        {{-- Publishing activity: one bar per day (per week for long ranges), split by channel. --}}
        <div class="col-xl-8">
            <section class="mkt-panel h-100" aria-labelledby="mktActivityTitle">
                <div class="mkt-panel-head"><div><h2 id="mktActivityTitle">Publishing activity</h2><p>Posts and videos published, {{ $data['chart'] && $data['chart']['step'] === 7 ? 'per week' : 'per day' }}</p></div>
                    @if($data['chart'])<ul class="mkt-legend" aria-label="Colours">@foreach($data['chart']['series'] as $s)<li><i style="--c: {{ $colours[$s] }}"></i>{{ $names[$s] }}</li>@endforeach</ul>@endif
                </div>
                <div class="mkt-panel-body">
                    @if(! $data['chart'] || $data['chart']['total'] === 0)
                        <div class="mkt-empty is-compact">
                            <span class="mkt-empty-icon"><i class="bi bi-bar-chart" aria-hidden="true"></i></span>
                            <p class="mkt-empty-title">Nothing published {{ $period['key'] === 'today' ? 'today' : 'in these dates' }}</p>
                            <p class="mkt-empty-text">Published posts appear here day by day, coloured by channel.</p>
                            @if($can['social'])<a class="btn btn-sm btn-primary" href="{{ route('admin.social', ['tab' => 'compose']) }}">Create a post</a>@endif
                        </div>
                    @else
                        @php($chart = $data['chart'])
                        <div class="mkt-bars" role="img" aria-label="{{ $chart['total'] }} published in {{ strtolower($period['label']) }}. The table below has the numbers.">
                            @foreach($chart['buckets'] as $day => $bucket)
                                @php($sum = array_sum($bucket['counts']))
                                <div class="mkt-bar" style="height: max(2px, {{ round($sum * 100 / $chart['max'], 2) }}%)" title="{{ $bucket['label'] }}: {{ $sum }}">
                                    @foreach($bucket['counts'] as $s => $n)@if($n)<span style="height: {{ round($n * 100 / $sum, 2) }}%; background: {{ $colours[$s] }}"></span>@endif @endforeach
                                </div>
                            @endforeach
                        </div>
                        @php($labels = array_column($chart['buckets'], 'label'))
                        <div class="mkt-axis" aria-hidden="true"><span>{{ $labels[0] }}</span>@if(count($labels) > 2)<span>{{ $labels[intdiv(count($labels), 2)] }}</span>@endif<span>{{ end($labels) }}</span></div>
                        <details class="mt-3 small">
                            <summary class="mkt-muted">Show as a table</summary>
                            <div class="table-responsive mt-2" style="max-height: 280px">
                                <table class="table mkt-table">
                                    <thead><tr><th scope="col">{{ $chart['step'] === 7 ? 'Week' : 'Day' }}</th>@foreach($chart['series'] as $s)<th scope="col" class="mkt-num">{{ $names[$s] }}</th>@endforeach<th scope="col" class="mkt-num">Total</th></tr></thead>
                                    <tbody>@foreach(array_reverse($chart['buckets']) as $bucket)<tr><td>{{ $bucket['label'] }}</td>@foreach($bucket['counts'] as $n)<td class="mkt-num">{{ $n }}</td>@endforeach<td class="mkt-num">{{ array_sum($bucket['counts']) }}</td></tr>@endforeach</tbody>
                                </table>
                            </div>
                        </details>
                    @endif
                </div>
            </section>
        </div>

        {{-- Needs attention: expiring access, failed posts, leads that were not saved. --}}
        <div class="col-xl-4">
            <section class="mkt-panel h-100" aria-labelledby="mktAttentionTitle">
                <div class="mkt-panel-head"><h2 id="mktAttentionTitle">Needs attention</h2>@if($data['attention'])<span class="mkt-status is-bad">{{ count($data['attention']) }}</span>@endif</div>
                @if(! $data['attention'])
                    <div class="mkt-empty is-compact">
                        <span class="mkt-empty-icon"><i class="bi bi-check2-circle" aria-hidden="true"></i></span>
                        <p class="mkt-empty-title">All clear</p>
                        <p class="mkt-empty-text">No account access is ending and nothing failed {{ $period['key'] === 'today' ? 'today' : 'in these dates' }}.</p>
                    </div>
                @else
                    <ul class="mkt-rows">
                        @foreach(array_slice($data['attention'], 0, 8) as $item)
                            <li class="mkt-row">
                                <x-mkt.pf :provider="$item['pf']" />
                                <span class="mkt-row-main small">{{ $item['text'] }}</span>
                                <a class="btn btn-sm btn-outline-{{ $item['tone'] === 'bad' ? 'danger' : 'secondary' }} flex-none" href="{{ $item['href'] }}">{{ $item['action'] }}</a>
                            </li>
                        @endforeach
                    </ul>
                    @if(count($data['attention']) > 8)<div class="mkt-panel-foot small mkt-muted">{{ count($data['attention']) - 8 }} more in the channels below.</div>@endif
                @endif
            </section>
        </div>
    </div>

    {{-- Channels: each card opens that channel's own workspace. --}}
    <section id="mktChannels" aria-labelledby="mktChannelsTitle">
        <h2 class="mkt-section-title" id="mktChannelsTitle">Channels</h2>
        <div class="mkt-channels">
            @foreach($data['channels'] as $c)
                <a class="mkt-channel {{ $c['state'] === 'on' ? '' : 'is-off' }}" href="{{ $c['href'] }}">
                    <div class="mkt-channel-head">
                        <x-mkt.pf :provider="$c['pf']" size="lg" />
                        <div class="min-w-0 flex-grow-1">
                            <p class="mkt-channel-name">{{ $c['name'] }}</p>
                            <p class="mkt-channel-sub text-truncate">{{ $c['sub'] }}</p>
                        </div>
                        @if($c['attention'])<span class="mkt-status is-warn">{{ $c['attention'] }} to fix</span>
                        @elseif($c['state'] === 'on')<span class="mkt-status is-ok">Connected</span>
                        @elseif($c['state'] === 'setup')<span class="mkt-status">Coming soon</span>
                        @else<span class="mkt-status is-info">Connect</span>@endif
                    </div>
                    <p class="mkt-channel-stats">@foreach($c['stats'] as $label => $value)<span>{{ $label }} <strong>{{ $num($value) }}</strong></span>@endforeach</p>
                </a>
            @endforeach
        </div>
        <p class="small mkt-muted mt-2 mb-0">Dhanode connects to the channels above. TikTok, X, LinkedIn Ads and YouTube Ads are not connected yet.</p>
    </section>

    <div class="row g-3">
        {{-- Coming up: the next scheduled posts and videos across channels. --}}
        <div class="col-xl-7">
            <section class="mkt-panel h-100" aria-labelledby="mktUpcomingTitle">
                <div class="mkt-panel-head"><h2 id="mktUpcomingTitle">Coming up</h2>@if($can['social'])<a class="small fw-bold" href="{{ route('admin.social', ['tab' => 'calendar']) }}">Open calendar</a>@endif</div>
                @if(! $data['upcoming'])
                    <div class="mkt-empty is-compact">
                        <span class="mkt-empty-icon"><i class="bi bi-calendar-plus" aria-hidden="true"></i></span>
                        <p class="mkt-empty-title">Nothing scheduled</p>
                        <p class="mkt-empty-text">Schedule posts ahead of time and they go out on their own.</p>
                        @if($can['social'])<a class="btn btn-sm btn-primary" href="{{ route('admin.social', ['tab' => 'compose']) }}">Schedule a post</a>@endif
                    </div>
                @else
                    <ul class="mkt-rows">
                        @foreach($data['upcoming'] as $u)
                            <li class="mkt-row">
                                <x-mkt.pf :provider="$u['pf']" />
                                <div class="mkt-row-main">
                                    <a class="mkt-row-title text-decoration-none" href="{{ $u['href'] }}">{{ $u['title'] }}</a>
                                    <p class="mkt-row-meta"><span>{{ $u['channel'] }}</span><span><i class="bi bi-clock" aria-hidden="true"></i> <time datetime="{{ $u['at']->toIso8601String() }}">{{ $u['at']->isToday() ? 'Today' : ($u['at']->isTomorrow() ? 'Tomorrow' : $u['at']->format('D j M')) }}, {{ $u['at']->format('g:i A') }}</time></span></p>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </div>

        {{-- Quick actions. --}}
        <div class="col-xl-5">
            <section class="mkt-panel h-100" aria-labelledby="mktQuickTitle">
                <div class="mkt-panel-head"><h2 id="mktQuickTitle">Quick actions</h2></div>
                <div class="mkt-panel-body">
                    <div class="mkt-quick">
                        @if($can['social'])
                            <a href="{{ route('admin.social', ['tab' => 'compose']) }}"><i class="bi bi-pencil-square" aria-hidden="true"></i><span>Create a post<small>Instagram and Threads</small></span></a>
                            <a href="{{ route('admin.social', ['tab' => 'calendar']) }}"><i class="bi bi-calendar3" aria-hidden="true"></i><span>Content calendar<small>Plan and move posts</small></span></a>
                            <a href="{{ route('admin.social', ['tab' => 'accounts']) }}"><i class="bi bi-person-badge" aria-hidden="true"></i><span>Social accounts<small>Connect or reconnect</small></span></a>
                        @endif
                        @if($can['linkedin'])<a href="{{ route('admin.linkedin') }}"><i class="bi bi-linkedin" aria-hidden="true"></i><span>LinkedIn<small>Posts and schedules</small></span></a>@endif
                        @if($can['youtube'])<a href="{{ route('admin.youtube.index') }}"><i class="bi bi-youtube" aria-hidden="true"></i><span>Upload to YouTube<small>Publish or schedule a video</small></span></a>@endif
                        @if($can['meta'])
                            <a href="{{ route('admin.meta-ads.create-edit-campaign') }}"><i class="bi bi-megaphone" aria-hidden="true"></i><span>New ad campaign<small>Facebook and Instagram</small></span></a>
                            <a href="{{ route('admin.meta-ads.ad-lead-events') }}"><i class="bi bi-person-lines-fill" aria-hidden="true"></i><span>Lead Ads leads<small>Leads from your ad forms</small></span></a>
                        @endif
                    </div>
                </div>
            </section>
        </div>
    </div>

    {{-- Advertising: campaign counts and, once Dhanode has them, synced results. Nothing here is estimated. --}}
    @if($ads)
        <section class="mkt-panel" aria-labelledby="mktAdsTitle">
            <div class="mkt-panel-head">
                <div><h2 id="mktAdsTitle">Advertising</h2><p>Facebook and Instagram ads made in Dhanode</p></div>
                <a class="btn btn-sm btn-outline-secondary" href="{{ route('admin.meta-ads.campaign-list') }}">All campaigns</a>
            </div>
            <div class="mkt-panel-body mkt-gap">
                @if(! $ads['connected'])
                    <div class="mkt-callout"><i class="bi bi-info-circle" aria-hidden="true"></i><span>Connect Facebook to create campaigns and receive Lead Ads leads. <a href="{{ route('admin.meta-ads.connect-facebook-instagram') }}">Connect Facebook</a></span></div>
                @endif
                <dl class="mkt-dl" style="max-width: 520px">
                    <dt>Campaigns</dt><dd>{{ $num($ads['campaigns']['total']) }} <span class="mkt-muted">({{ $ads['campaigns']['active'] }} active, {{ $ads['campaigns']['paused'] }} paused, {{ $ads['campaigns']['draft'] }} drafts)</span></dd>
                    <dt>Ad accounts</dt><dd>{{ $num($ads['ad_accounts']) }}</dd>
                    <dt>Lead Ads leads</dt><dd>{{ $num($ads['lead_events']) }} <span class="mkt-muted">{{ strtolower($period['label']) }}</span></dd>
                </dl>
                @if($ads['results'])
                    @php($r = $ads['results'])
                    <div class="table-responsive">
                        <table class="table mkt-table">
                            <thead><tr><th scope="col" class="mkt-num">Spend</th><th scope="col" class="mkt-num">Impressions</th><th scope="col" class="mkt-num">Reach</th><th scope="col" class="mkt-num">Clicks</th><th scope="col" class="mkt-num" title="Click-through rate: clicks ÷ impressions">CTR</th><th scope="col" class="mkt-num" title="Cost per click">CPC</th><th scope="col" class="mkt-num">Conversions</th><th scope="col" class="mkt-num" title="Cost per lead">CPL</th><th scope="col" class="mkt-num" title="Return on ad spend: revenue ÷ spend">ROAS</th></tr></thead>
                            <tbody><tr>
                                <td class="mkt-num">{{ $money($r['spend_minor'], $r['currency']) }}</td><td class="mkt-num">{{ $num($r['impressions']) }}</td><td class="mkt-num">{{ $num($r['reach']) }}</td><td class="mkt-num">{{ $num($r['clicks']) }}</td>
                                <td class="mkt-num">{{ $r['ctr'] === null ? '–' : $r['ctr'].'%' }}</td><td class="mkt-num">{{ $r['cpc_minor'] === null ? '–' : $money($r['cpc_minor'], $r['currency']) }}</td><td class="mkt-num">{{ $num($r['conversions']) }}</td>
                                <td class="mkt-num">{{ $r['cpl_minor'] === null ? '–' : $money($r['cpl_minor'], $r['currency']) }}</td><td class="mkt-num">{{ $r['roas'] === null ? '–' : $r['roas'].'×' }}</td>
                            </tr></tbody>
                        </table>
                    </div>
                @elseif($ads['several_currencies'])
                    <div class="mkt-callout"><i class="bi bi-info-circle" aria-hidden="true"></i><span>Your ad accounts use more than one currency, so their results cannot be added together here. Open each campaign to see its numbers.</span></div>
                @else
                    <div class="mkt-callout"><i class="bi bi-info-circle" aria-hidden="true"></i><span><strong>Ad results are not available in Dhanode yet.</strong> Spend, impressions, clicks, cost per lead and return on ad spend will show here once Dhanode brings them in from Meta. Until then, see them in Meta Ads Manager.</span></div>
                @endif
            </div>
        </section>
    @endif
</div>
</div>
@endsection
@push('page-styles')<link rel="stylesheet" href="{{ asset('admin/assets/css/dhanode-marketing.css') }}?v={{ filemtime(public_path('admin/assets/css/dhanode-marketing.css')) }}">@endpush
