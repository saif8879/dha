@props([
    'permission',
    'fallback' => null
])

@if(auth()->user() && auth()->user()->hasPermissionTo($permission))
    {{ $slot }}
@elseif($fallback)
    {{ $fallback }}
@endif
