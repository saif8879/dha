{{-- Page numbers for every server-rendered page (styles: .dn-pager in dhanode-workspace.css).
     The icons carry their own size, so they stay small even where that stylesheet is missing. --}}
@php
    $arrow = fn (string $path) => '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="'.$path.'"/></svg>';
    $hasTotal = method_exists($paginator, 'total');
@endphp
@if ($paginator->hasPages())
    <nav class="dn-pager" aria-label="Page navigation">
        @if (($summary ?? true) && $hasTotal)
            <p class="dn-pager-info">Showing {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} of {{ number_format($paginator->total()) }}</p>
        @endif
        <ul class="dn-pager-list">
            <li>
                @if ($paginator->onFirstPage())
                    <span class="dn-pager-btn is-disabled" aria-disabled="true" aria-label="Previous page">{!! $arrow('M15 18l-6-6 6-6') !!}</span>
                @else
                    <a class="dn-pager-btn" href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Previous page">{!! $arrow('M15 18l-6-6 6-6') !!}</a>
                @endif
            </li>
            @foreach ($elements ?? [] as $element)
                @if (is_string($element))
                    <li class="dn-pager-gap" aria-hidden="true"><span>{{ $element }}</span></li>
                @elseif (is_array($element))
                    @foreach ($element as $page => $url)
                        <li class="dn-pager-page{{ $page == $paginator->currentPage() ? ' is-current' : '' }}">
                            @if ($page == $paginator->currentPage())
                                <span class="dn-pager-btn" aria-current="page">{{ $page }}</span>
                            @else
                                <a class="dn-pager-btn" href="{{ $url }}" aria-label="Page {{ $page }}">{{ $page }}</a>
                            @endif
                        </li>
                    @endforeach
                @endif
            @endforeach
            @if ($hasTotal)
                {{-- On phones the numbers give way to this short "page x of y". --}}
                <li class="dn-pager-of" aria-hidden="true"><span>{{ $paginator->currentPage() }} / {{ $paginator->lastPage() }}</span></li>
            @endif
            <li>
                @if ($paginator->hasMorePages())
                    <a class="dn-pager-btn" href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Next page">{!! $arrow('M9 18l6-6-6-6') !!}</a>
                @else
                    <span class="dn-pager-btn is-disabled" aria-disabled="true" aria-label="Next page">{!! $arrow('M9 18l6-6-6-6') !!}</span>
                @endif
            </li>
        </ul>
    </nav>
@endif
