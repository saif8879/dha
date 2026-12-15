{{-- A change against the earlier period. The script keeps it current using data-trend. --}}
@props(['path', 'data', 'comparison'])
@php
    $change = $data['change'];
    $direction = $change === null ? ($data['value'] > 0 ? 'new' : 'flat') : ($change > 0 ? 'up' : ($change < 0 ? 'down' : 'flat'));
    $size = $change === null ? 0 : abs($change);
    $number = rtrim(rtrim(number_format($size, $size < 10 ? 1 : 0, '.', ''), '0'), '.');
    $number = $size < 10 ? ($number === '' ? '0' : $number) : number_format($size, 0);
    $text = match ($direction) { 'up' => '+'.$number.'%', 'down' => '-'.$number.'%', 'new' => 'New', default => '0%' };
@endphp
<span {{ $attributes->class(['dash-trend', 'is-'.$direction]) }} data-trend="{{ $path }}" data-comparison="{{ $comparison }}" title="{{ $direction === 'new' ? 'Nothing to compare '.$comparison : $text.' '.$comparison }}">
    <x-lucide :name="$direction === 'down' ? 'arrow-down' : ($direction === 'flat' ? 'minus' : 'arrow-up')" size="16" />
    <span data-trend-text>{{ $text }}</span>
</span>
