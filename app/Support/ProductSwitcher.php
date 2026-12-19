<?php

namespace App\Support;

/**
 * The products in the Dhanode logo's product switcher (config/product_switcher.php), ready to show on a page:
 * only safe links, full logo addresses, and which product is the current one.
 * The React website pages get them from PublicWebsiteController; the policy pages from website/_product-switcher.blade.php.
 */
final class ProductSwitcher
{
    /** @return array<string, array{name: string, description: string, logo: string, url: string|null, current: bool}> */
    public static function products(): array
    {
        $products = config('product_switcher.products', []);
        $current = config('product_switcher.current');
        foreach ($products as $key => $product) {
            $products[$key]['url'] = self::safeUrl($product['url'] ?? null);
            $products[$key]['logo'] = asset($product['logo']);
            $products[$key]['current'] = $key === $current;
        }

        return $products;
    }

    /** A full http(s) address, which opens in a new tab. */
    public static function isExternal(?string $url): bool
    {
        return $url !== null && preg_match('#^https?://#i', $url) === 1;
    }

    /** A path on this site ("/", not "//host" or "/\host", which browsers read as another site) or a full http(s) address; anything else is null. */
    private static function safeUrl(mixed $url): ?string
    {
        if (! is_string($url)) {
            return null;
        }
        if (preg_match('#^/(?![/\\\\])#', $url) === 1) {
            return $url;
        }

        return filter_var($url, FILTER_VALIDATE_URL)
            && in_array(strtolower((string) parse_url($url, PHP_URL_SCHEME)), ['http', 'https'], true) ? $url : null;
    }
}
