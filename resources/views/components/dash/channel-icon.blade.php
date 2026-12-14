@props(['channel'])
@if ($channel === 'instagram')
    <svg class="dash-channel" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="url(#dashInstagram)" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! \App\Support\LucideIcons::shape('instagram') !!}</svg>
@else
    <i class="bi bi-{{ $channel }} dash-channel is-{{ $channel }}" aria-hidden="true"></i>
@endif
