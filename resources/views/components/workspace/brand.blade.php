@props(['href' => '/', 'role' => null, 'label' => 'Dhanode home'])
{{-- One logo block for every panel sidebar: the symbol and the name, then the tagline or the panel's role.
     Sizes and the dark-mode version live in dhanode-workspace.css (.dn-brand). --}}
<a href="{{ $href }}" {{ $attributes->merge(['class' => 'dn-brand']) }} aria-label="{{ $label }}">
    <img class="dn-brand-mark" src="{{ asset('assets/images/logo-mark.png') }}?v=2" alt="" width="34" height="34">
    <img class="dn-brand-wordmark" src="{{ asset('assets/images/logo-wordmark.png') }}?v=2" alt="" width="121" height="23">
    @if ($role)
        <small class="dn-brand-role">{{ $role }}</small>
    @else
        <small class="dn-brand-tagline">Click. Connect. Continue.</small>
    @endif
</a>
