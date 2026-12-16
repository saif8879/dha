@extends('layouts.admin')
@section('content')
<x-page-header title="Google imports" subtitle="Bring leads into the current business and branch. Existing contacts are matched by email or phone."/>
@if($errors->any())<div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>@endif
<div class="d-flex gap-2 flex-wrap mb-4">
    <a href="{{ route('admin.integrations-system.connect-integration') }}" class="btn btn-outline-primary">Connect another account</a>
    <a href="{{ route('admin.integrations-system.integration-connections') }}" class="btn btn-outline-secondary">Connected apps</a>
</div>
@forelse($accounts as $account)
    @php
        $sheet = $account->provider === 'google_sheets';
        $preview = session('google_inspect');
        $mapping = $sheet && ($preview['account'] ?? null) === $account->public_id && request('map') === $account->public_id;
    @endphp
    <section class="card card-custom p-4 mb-4">
        <div class="d-flex justify-content-between flex-wrap gap-3 mb-3">
            <div>
                <h2 class="fs-5 fw-bold mb-1">{{ $sheet ? 'Google Sheets' : 'Google Ads' }}</h2>
                <span class="text-break text-muted">{{ $account->connection_name }}</span>
            </div>
            <details><summary class="text-danger">Disconnect</summary>
                <form method="post" action="{{ route('google.sync.disconnect', $account->public_id) }}">
                    @csrf @method('DELETE')
                    <p class="small my-2">Remove saved access and stop all imports from this account. Existing leads stay in the CRM.</p>
                    <button class="btn btn-outline-danger btn-sm">Disconnect account</button>
                </form>
            </details>
        </div>
        @if(!$sheet && !config('google.ads_enabled'))
            <p class="mb-0">Google Ads is paused. Your saved connection and import settings are retained.</p>
        @else
        @foreach($sources->get($account->id, []) as $source)
            @php($report = $source->report)
            <div class="border rounded-3 p-3 mb-3">
                <div class="d-flex gap-2 align-items-center flex-wrap">
                    <h3 class="h6 mb-0 text-break">{{ $sheet ? $source->options['tab'].' · '.\Illuminate\Support\Str::limit($source->options['sheet'], 18) : 'Customer '.$source->options['customer'] }}</h3>
                    <span class="badge {{ $source->enabled ? 'bg-success' : 'bg-secondary' }}">{{ $source->enabled ? 'Every 15 min' : 'Manual' }}</span>
                    <small>Last successful sync {{ $source->synced_at?->diffForHumans() ?? 'never' }}</small>
                </div>
                @if($source->error)<div class="alert alert-warning mt-2">{{ $source->error }}</div>@endif
                @if($report)
                    <p class="my-2 small">Last run · {{ $report['created'] }} new leads · {{ $report['duplicate'] }} duplicates · {{ $report['invalid'] }} invalid · {{ $report['scheduled'] }} WhatsApp follow-ups scheduled</p>
                @endif
                <form class="d-flex flex-wrap gap-2 mt-2" method="post" action="{{ route('google.sync.action', $source->public_id) }}">
                    @csrf
                    <button class="btn btn-primary btn-sm" name="action" value="sync">Sync now</button>
                    <button class="btn btn-outline-primary btn-sm" name="action" value="{{ $source->enabled ? 'pause' : 'resume' }}">{{ $source->enabled ? 'Pause schedule' : 'Enable schedule' }}</button>
                    @if(!empty($source->options['message']))<button class="btn btn-outline-warning btn-sm" name="action" value="stop_messages">Stop welcome messages</button>@endif
                    <details><summary class="small text-danger p-1">Remove source</summary>
                        <button class="btn btn-danger btn-sm" name="action" value="remove">Remove and keep leads</button>
                    </details>
                </form>
                @if(!$sheet && $report)
                    <h4 class="fs-6 mt-4">Campaigns · 30 days</h4>
                    @isset($report['period'])
                        <p class="small text-muted">{{ $report['period']['from'] }} to {{ $report['period']['to'] }} ({{ $report['period']['timezone'] }})</p>
                    @endisset
                    <div class="table-responsive">
                        <table class="table align-middle small">
                            <thead><tr><th>Campaign</th><th>Impressions</th><th>Clicks</th><th>Spend</th><th>Lead forms</th><th>Cost per form</th><th>Google conversions</th><th>Status</th></tr></thead>
                            <tbody>
                            @forelse($report['campaigns'] as $campaignId => $c)
                                <tr>
                                    <td>{{ $c['name'] }}</td><td>{{ number_format($c['impressions']) }}</td><td>{{ number_format($c['clicks']) }}</td>
                                    <td>{{ $c['currency'] }} {{ number_format($c['spend'], 2) }}</td><td>{{ $c['forms'] }}</td>
                                    <td>{{ $c['forms'] ? $c['currency'].' '.number_format($c['spend'] / $c['forms'], 2) : '—' }}</td>
                                    <td>{{ number_format($c['conversions'], 2) }}</td>
                                    <td>{{ ucfirst(strtolower($c['status'])) }}
                                        @if(in_array($c['status'], ['ENABLED','PAUSED'], true))
                                            @php($resume = $c['status'] === 'PAUSED')
                                            <details><summary class="text-primary">{{ $resume ? 'Resume' : 'Pause' }}</summary>
                                                <form method="post" action="{{ route('google.sync.campaign', $source->public_id) }}">
                                                    @csrf
                                                    <input type="hidden" name="campaign" value="{{ $campaignId }}">
                                                    <input type="hidden" name="status" value="{{ $resume ? 'ENABLED' : 'PAUSED' }}">
                                                    <label><input type="checkbox" name="confirm" value="1" required> {{ $resume ? 'Resume live ads and spending' : 'Pause live ads' }}</label>
                                                    <button class="btn btn-sm btn-outline-danger">Confirm</button>
                                                </form>
                                            </details>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="8">No campaigns reported for this period.</td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        @endforeach
        <details @if($mapping || !$sources->has($account->id)) open @endif>
            <summary class="fw-semibold">Add or update {{ $sheet ? 'a sheet' : 'an Ads customer' }}</summary>
            @if($sheet)
                <form class="row g-3 mt-1" method="post" action="{{ route('google.sync.inspect', $account->public_id) }}">
                    @csrf
                    <label class="col-lg-6">Spreadsheet URL or ID<input class="form-control" name="sheet" value="{{ $mapping ? $preview['sheet'] : '' }}" required></label>
                    <label class="col-lg-4">Tab name<input class="form-control" name="tab" value="{{ $mapping ? $preview['tab'] : 'Sheet1' }}" required></label>
                    <div class="col-lg-2 align-self-end"><button class="btn btn-outline-primary">Read headings</button></div>
                    <small class="text-muted">Use a tab with headings in row 1, columns A to AZ. Access is read-only.</small>
                </form>
            @endif
            @if(!$sheet || $mapping)
                <form class="row g-3 mt-1" method="post" action="{{ route('google.sync.save', $account->public_id) }}">
                    @csrf
                    @if($sheet)
                        <h3 class="h6">Map columns in {{ $preview['tab'] }}</h3>
                        <input type="hidden" name="preview" value="{{ $preview['nonce'] }}">
                        @foreach($columns as $key => $title)
                            <label class="col-md-4">{{ $title }}
                                <select name="map[{{ $key }}]" class="form-select">
                                    <option value="">Skip</option>
                                    @foreach($preview['headings'] as $index => $heading)
                                        @if($heading !== '')<option value="{{ $index }}" @selected((string)old('map.'.$key) === (string)$index)>{{ $index+1 }} · {{ $heading }}</option>@endif
                                    @endforeach
                                </select>
                            </label>
                        @endforeach
                        <div class="small text-muted">Map at least one contact field. Map consent only to a column recording explicit WhatsApp permission.</div>
                    @else
                        <label class="col-md-6">Ads customer ID<input class="form-control" name="customer" required placeholder="123-456-7890"></label>
                        <label class="col-md-6">Manager ID (optional)<input class="form-control" name="manager" placeholder="For access through a manager account"></label>
                    @endif
                    <label class="col-md-4">Phone country prefix<input class="form-control" name="country" value="+91" required></label>
                    <label class="col-md-8 align-self-end"><input type="checkbox" name="enabled" value="1"> Sync every 15 minutes</label>
                    @if($senders->isNotEmpty())
                        <details class="col-12">
                            <summary>Optional WhatsApp follow-up</summary>
                            <p class="small mt-2">Only new leads after the first import with confirmed opt-in qualify. The message is scheduled five minutes after import. Opt-outs are respected.</p>
                            <label>Sender<select class="form-select" name="whatsapp"><option value="">Select number</option>
                            @foreach($senders as $sender)<option value="{{ $sender->public_id }}">{{ $sender->display_phone_number }}</option>@endforeach
                            </select></label>
                            <label class="d-block my-2">Welcome message<textarea class="form-control" name="message" maxlength="1000"></textarea></label>
                            <label><input type="checkbox" name="allow_welcome" value="1"> Enable automatic WhatsApp delivery to opted-in customers</label>
                        </details>
                    @else
                        <small>Connect an Evolution WhatsApp number for this branch to enable optional follow-ups.</small>
                    @endif
                    <div><button class="btn btn-primary">Save and import now</button></div>
                </form>
            @endif
        </details>
        @endif
    </section>
@empty
    <div class="card p-4">Connect your Google Sheets{{ config('google.ads_enabled') ? ' or Ads' : '' }} account in this business and branch to start importing.</div>
@endforelse
@endsection
