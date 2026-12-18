{{-- A status pill: the word always says the state, the colour only supports it. Pass 'status' and optionally 'statusLabel'. --}}
@php
    $madsStatusKey = strtolower(trim((string) ($status ?? '')));
    [$madsStatusClass, $madsStatusText] = match ($madsStatusKey) {
        'draft' => ['', 'Draft'],
        'ready' => ['is-info', 'Ready'],
        'paused' => ['is-warn', 'Paused in Meta'],
        'active' => ['is-ok', 'Active'],
        'connected' => ['is-ok', 'Connected'],
        'completed' => ['is-ok', 'Sent'],
        'queued' => ['is-info', 'Waiting to send'],
        'processing' => ['is-info', 'Sending'],
        'retrying' => ['is-warn', 'Retrying'],
        'failed' => ['is-bad', 'Failed'],
        'rejected', 'disapproved' => ['is-bad', 'Rejected'],
        'disconnected' => ['', 'Disconnected'],
        '' => ['', 'Unknown'],
        default => ['', \Illuminate\Support\Str::headline($madsStatusKey)],
    };
@endphp
<span @class(['mkt-status', $madsStatusClass => $madsStatusClass !== ''])>{{ $statusLabel ?? $madsStatusText }}</span>
