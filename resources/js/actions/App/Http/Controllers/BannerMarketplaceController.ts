import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\BannerMarketplaceController::purchase
* @see app/Http/Controllers/BannerMarketplaceController.php:37
* @route '/marketing/banners/{banner}/purchase'
*/
const purchaseeec26e5d246486bc96275ec4a8eebaa9 = (args: { banner: number | { id: number } } | [banner: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: purchaseeec26e5d246486bc96275ec4a8eebaa9.url(args, options),
    method: 'post',
})

purchaseeec26e5d246486bc96275ec4a8eebaa9.definition = {
    methods: ["post"],
    url: '/marketing/banners/{banner}/purchase',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\BannerMarketplaceController::purchase
* @see app/Http/Controllers/BannerMarketplaceController.php:37
* @route '/marketing/banners/{banner}/purchase'
*/
purchaseeec26e5d246486bc96275ec4a8eebaa9.url = (args: { banner: number | { id: number } } | [banner: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { banner: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { banner: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            banner: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        banner: typeof args.banner === 'object'
        ? args.banner.id
        : args.banner,
    }

    return purchaseeec26e5d246486bc96275ec4a8eebaa9.definition.url
            .replace('{banner}', parsedArgs.banner.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\BannerMarketplaceController::purchase
* @see app/Http/Controllers/BannerMarketplaceController.php:37
* @route '/marketing/banners/{banner}/purchase'
*/
purchaseeec26e5d246486bc96275ec4a8eebaa9.post = (args: { banner: number | { id: number } } | [banner: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: purchaseeec26e5d246486bc96275ec4a8eebaa9.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\BannerMarketplaceController::purchase
* @see app/Http/Controllers/BannerMarketplaceController.php:37
* @route '/marketing/banners/{banner}/purchase'
*/
const purchaseeec26e5d246486bc96275ec4a8eebaa9Form = (args: { banner: number | { id: number } } | [banner: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: purchaseeec26e5d246486bc96275ec4a8eebaa9.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\BannerMarketplaceController::purchase
* @see app/Http/Controllers/BannerMarketplaceController.php:37
* @route '/marketing/banners/{banner}/purchase'
*/
purchaseeec26e5d246486bc96275ec4a8eebaa9Form.post = (args: { banner: number | { id: number } } | [banner: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: purchaseeec26e5d246486bc96275ec4a8eebaa9.url(args, options),
    method: 'post',
})

purchaseeec26e5d246486bc96275ec4a8eebaa9.form = purchaseeec26e5d246486bc96275ec4a8eebaa9Form
/**
* @see \App\Http\Controllers\BannerMarketplaceController::purchase
* @see app/Http/Controllers/BannerMarketplaceController.php:37
* @route '/marketing/library-assets/{banner}/purchase'
*/
const purchase097b5f13dd41c3788ad9ca58051d9705 = (args: { banner: number | { id: number } } | [banner: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: purchase097b5f13dd41c3788ad9ca58051d9705.url(args, options),
    method: 'post',
})

purchase097b5f13dd41c3788ad9ca58051d9705.definition = {
    methods: ["post"],
    url: '/marketing/library-assets/{banner}/purchase',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\BannerMarketplaceController::purchase
* @see app/Http/Controllers/BannerMarketplaceController.php:37
* @route '/marketing/library-assets/{banner}/purchase'
*/
purchase097b5f13dd41c3788ad9ca58051d9705.url = (args: { banner: number | { id: number } } | [banner: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { banner: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { banner: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            banner: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        banner: typeof args.banner === 'object'
        ? args.banner.id
        : args.banner,
    }

    return purchase097b5f13dd41c3788ad9ca58051d9705.definition.url
            .replace('{banner}', parsedArgs.banner.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\BannerMarketplaceController::purchase
* @see app/Http/Controllers/BannerMarketplaceController.php:37
* @route '/marketing/library-assets/{banner}/purchase'
*/
purchase097b5f13dd41c3788ad9ca58051d9705.post = (args: { banner: number | { id: number } } | [banner: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: purchase097b5f13dd41c3788ad9ca58051d9705.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\BannerMarketplaceController::purchase
* @see app/Http/Controllers/BannerMarketplaceController.php:37
* @route '/marketing/library-assets/{banner}/purchase'
*/
const purchase097b5f13dd41c3788ad9ca58051d9705Form = (args: { banner: number | { id: number } } | [banner: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: purchase097b5f13dd41c3788ad9ca58051d9705.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\BannerMarketplaceController::purchase
* @see app/Http/Controllers/BannerMarketplaceController.php:37
* @route '/marketing/library-assets/{banner}/purchase'
*/
purchase097b5f13dd41c3788ad9ca58051d9705Form.post = (args: { banner: number | { id: number } } | [banner: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: purchase097b5f13dd41c3788ad9ca58051d9705.url(args, options),
    method: 'post',
})

purchase097b5f13dd41c3788ad9ca58051d9705.form = purchase097b5f13dd41c3788ad9ca58051d9705Form

/**
* Multiple routes resolve to \App\Http\Controllers\BannerMarketplaceController::purchase, so this export is a
* dictionary keyed by URI rather than a callable. Call a specific route with `purchase['<uri>'](...)`,
* or import the route by name from your generated `routes/` directory.
*/
export const purchase = {
    '/marketing/banners/{banner}/purchase': purchaseeec26e5d246486bc96275ec4a8eebaa9,
    '/marketing/library-assets/{banner}/purchase': purchase097b5f13dd41c3788ad9ca58051d9705,
}

const BannerMarketplaceController = { purchase }

export default BannerMarketplaceController