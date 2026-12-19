{{--
    The Dhanode logo's product switcher on the plain policy pages: the same look and products as
    resources/js/website/components/ProductSwitcher.jsx. It is a <details>, so a click or tap opens it without JavaScript;
    public/assets/website/product-switcher.js adds opening on mouse hover, Escape, a click outside and the arrow keys.
--}}
@php
    $products = \App\Support\ProductSwitcher::products();
@endphp
<div class="nav-identity">
    <details class="product-switcher" data-product-switcher>
        <summary class="product-switcher-trigger" aria-label="Dhanode: switch product">
            <span class="brand-symbol"><img src="/assets/images/logo-mark.png?v=2" alt="" width="32" height="32"></span>
            <img class="brand-wordmark" src="/assets/images/logo-wordmark.png?v=2" alt="" width="120" height="23">
            <svg class="i product-switcher-chevron" viewBox="0 0 24 24" width="14" height="14" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
        </summary>
        <div class="product-switcher-panel">
            <ul class="product-switcher-list" aria-label="Products">
                @foreach ($products as $id => $product)
                    @php($external = \App\Support\ProductSwitcher::isExternal($product['url']))
                    <li>
                        @if ($product['url'])
                            <a class="product-switcher-item" href="{{ $product['url'] }}" @if ($product['current']) aria-current="true" @elseif ($external) target="_blank" rel="noopener noreferrer" @endif>
                        @else
                            <span class="product-switcher-item" aria-disabled="true">
                        @endif
                            <span class="product-switcher-logo product-switcher-logo--{{ $id }}"><img src="{{ $product['logo'] }}" alt="" width="47" height="47"></span>
                            <span class="product-switcher-text">
                                <span class="product-switcher-name">{{ $product['name'] }}</span>
                                <span class="product-switcher-desc">{{ $product['description'] }}</span>
                            </span>
                            @if (! $product['url'])
                                <span class="product-switcher-status">Unavailable</span>
                            @elseif ($product['current'])
                                <svg class="i product-switcher-check" viewBox="0 0 24 24" width="16" height="16" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>
                                <span class="product-switcher-sr">(current product)</span>
                            @elseif ($external)
                                <span class="product-switcher-sr">(opens in a new tab)</span>
                            @endif
                        @if ($product['url'])
                            </a>
                        @else
                            </span>
                        @endif
                    </li>
                @endforeach
            </ul>
            <p class="product-switcher-footer"><span>Powered by</span><img src="/assets/images/logo-wordmark.png?v=2" alt="Dhanode" width="70" height="13"></p>
        </div>
    </details>
</div>
<script src="/assets/website/product-switcher.js?v={{ @filemtime(public_path('assets/website/product-switcher.js')) }}" defer></script>
