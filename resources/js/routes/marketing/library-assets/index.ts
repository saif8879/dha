import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../wayfinder'
/**
* @see \App\Http\Controllers\MarketplaceLibraryMediaController::preview
* @see app/Http/Controllers/MarketplaceLibraryMediaController.php:29
* @route '/media/marketplace/items/{item}/preview'
*/
export const preview = (args: { item: number | { id: number } } | [item: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: preview.url(args, options),
    method: 'get',
})

preview.definition = {
    methods: ["get","head"],
    url: '/media/marketplace/items/{item}/preview',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\MarketplaceLibraryMediaController::preview
* @see app/Http/Controllers/MarketplaceLibraryMediaController.php:29
* @route '/media/marketplace/items/{item}/preview'
*/
preview.url = (args: { item: number | { id: number } } | [item: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { item: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { item: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            item: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        item: typeof args.item === 'object'
        ? args.item.id
        : args.item,
    }

    return preview.definition.url
            .replace('{item}', parsedArgs.item.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\MarketplaceLibraryMediaController::preview
* @see app/Http/Controllers/MarketplaceLibraryMediaController.php:29
* @route '/media/marketplace/items/{item}/preview'
*/
preview.get = (args: { item: number | { id: number } } | [item: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: preview.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\MarketplaceLibraryMediaController::preview
* @see app/Http/Controllers/MarketplaceLibraryMediaController.php:29
* @route '/media/marketplace/items/{item}/preview'
*/
preview.head = (args: { item: number | { id: number } } | [item: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: preview.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\MarketplaceLibraryMediaController::preview
* @see app/Http/Controllers/MarketplaceLibraryMediaController.php:29
* @route '/media/marketplace/items/{item}/preview'
*/
const previewForm = (args: { item: number | { id: number } } | [item: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: preview.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\MarketplaceLibraryMediaController::preview
* @see app/Http/Controllers/MarketplaceLibraryMediaController.php:29
* @route '/media/marketplace/items/{item}/preview'
*/
previewForm.get = (args: { item: number | { id: number } } | [item: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: preview.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\MarketplaceLibraryMediaController::preview
* @see app/Http/Controllers/MarketplaceLibraryMediaController.php:29
* @route '/media/marketplace/items/{item}/preview'
*/
previewForm.head = (args: { item: number | { id: number } } | [item: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: preview.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

preview.form = previewForm

/**
* @see \App\Http\Controllers\MarketplaceLibraryMediaController::signedMedia
* @see app/Http/Controllers/MarketplaceLibraryMediaController.php:22
* @route '/media/marketplace/purchases/{purchase}/signed'
*/
export const signedMedia = (args: { purchase: number | { id: number } } | [purchase: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: signedMedia.url(args, options),
    method: 'get',
})

signedMedia.definition = {
    methods: ["get","head"],
    url: '/media/marketplace/purchases/{purchase}/signed',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\MarketplaceLibraryMediaController::signedMedia
* @see app/Http/Controllers/MarketplaceLibraryMediaController.php:22
* @route '/media/marketplace/purchases/{purchase}/signed'
*/
signedMedia.url = (args: { purchase: number | { id: number } } | [purchase: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { purchase: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { purchase: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            purchase: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        purchase: typeof args.purchase === 'object'
        ? args.purchase.id
        : args.purchase,
    }

    return signedMedia.definition.url
            .replace('{purchase}', parsedArgs.purchase.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\MarketplaceLibraryMediaController::signedMedia
* @see app/Http/Controllers/MarketplaceLibraryMediaController.php:22
* @route '/media/marketplace/purchases/{purchase}/signed'
*/
signedMedia.get = (args: { purchase: number | { id: number } } | [purchase: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: signedMedia.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\MarketplaceLibraryMediaController::signedMedia
* @see app/Http/Controllers/MarketplaceLibraryMediaController.php:22
* @route '/media/marketplace/purchases/{purchase}/signed'
*/
signedMedia.head = (args: { purchase: number | { id: number } } | [purchase: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: signedMedia.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\MarketplaceLibraryMediaController::signedMedia
* @see app/Http/Controllers/MarketplaceLibraryMediaController.php:22
* @route '/media/marketplace/purchases/{purchase}/signed'
*/
const signedMediaForm = (args: { purchase: number | { id: number } } | [purchase: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: signedMedia.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\MarketplaceLibraryMediaController::signedMedia
* @see app/Http/Controllers/MarketplaceLibraryMediaController.php:22
* @route '/media/marketplace/purchases/{purchase}/signed'
*/
signedMediaForm.get = (args: { purchase: number | { id: number } } | [purchase: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: signedMedia.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\MarketplaceLibraryMediaController::signedMedia
* @see app/Http/Controllers/MarketplaceLibraryMediaController.php:22
* @route '/media/marketplace/purchases/{purchase}/signed'
*/
signedMediaForm.head = (args: { purchase: number | { id: number } } | [purchase: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: signedMedia.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

signedMedia.form = signedMediaForm

/**
* @see \App\Http\Controllers\BannerMarketplaceController::purchase
* @see app/Http/Controllers/BannerMarketplaceController.php:37
* @route '/marketing/library-assets/{banner}/purchase'
*/
export const purchase = (args: { banner: number | { id: number } } | [banner: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: purchase.url(args, options),
    method: 'post',
})

purchase.definition = {
    methods: ["post"],
    url: '/marketing/library-assets/{banner}/purchase',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\BannerMarketplaceController::purchase
* @see app/Http/Controllers/BannerMarketplaceController.php:37
* @route '/marketing/library-assets/{banner}/purchase'
*/
purchase.url = (args: { banner: number | { id: number } } | [banner: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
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

    return purchase.definition.url
            .replace('{banner}', parsedArgs.banner.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\BannerMarketplaceController::purchase
* @see app/Http/Controllers/BannerMarketplaceController.php:37
* @route '/marketing/library-assets/{banner}/purchase'
*/
purchase.post = (args: { banner: number | { id: number } } | [banner: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: purchase.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\BannerMarketplaceController::purchase
* @see app/Http/Controllers/BannerMarketplaceController.php:37
* @route '/marketing/library-assets/{banner}/purchase'
*/
const purchaseForm = (args: { banner: number | { id: number } } | [banner: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: purchase.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\BannerMarketplaceController::purchase
* @see app/Http/Controllers/BannerMarketplaceController.php:37
* @route '/marketing/library-assets/{banner}/purchase'
*/
purchaseForm.post = (args: { banner: number | { id: number } } | [banner: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: purchase.url(args, options),
    method: 'post',
})

purchase.form = purchaseForm

/**
* @see \App\Http\Controllers\MarketplaceLibraryMediaController::media
* @see app/Http/Controllers/MarketplaceLibraryMediaController.php:14
* @route '/marketing/library-assets/{purchase}/media'
*/
export const media = (args: { purchase: number | { id: number } } | [purchase: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: media.url(args, options),
    method: 'get',
})

media.definition = {
    methods: ["get","head"],
    url: '/marketing/library-assets/{purchase}/media',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\MarketplaceLibraryMediaController::media
* @see app/Http/Controllers/MarketplaceLibraryMediaController.php:14
* @route '/marketing/library-assets/{purchase}/media'
*/
media.url = (args: { purchase: number | { id: number } } | [purchase: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { purchase: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { purchase: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            purchase: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        purchase: typeof args.purchase === 'object'
        ? args.purchase.id
        : args.purchase,
    }

    return media.definition.url
            .replace('{purchase}', parsedArgs.purchase.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\MarketplaceLibraryMediaController::media
* @see app/Http/Controllers/MarketplaceLibraryMediaController.php:14
* @route '/marketing/library-assets/{purchase}/media'
*/
media.get = (args: { purchase: number | { id: number } } | [purchase: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: media.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\MarketplaceLibraryMediaController::media
* @see app/Http/Controllers/MarketplaceLibraryMediaController.php:14
* @route '/marketing/library-assets/{purchase}/media'
*/
media.head = (args: { purchase: number | { id: number } } | [purchase: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: media.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\MarketplaceLibraryMediaController::media
* @see app/Http/Controllers/MarketplaceLibraryMediaController.php:14
* @route '/marketing/library-assets/{purchase}/media'
*/
const mediaForm = (args: { purchase: number | { id: number } } | [purchase: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: media.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\MarketplaceLibraryMediaController::media
* @see app/Http/Controllers/MarketplaceLibraryMediaController.php:14
* @route '/marketing/library-assets/{purchase}/media'
*/
mediaForm.get = (args: { purchase: number | { id: number } } | [purchase: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: media.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\MarketplaceLibraryMediaController::media
* @see app/Http/Controllers/MarketplaceLibraryMediaController.php:14
* @route '/marketing/library-assets/{purchase}/media'
*/
mediaForm.head = (args: { purchase: number | { id: number } } | [purchase: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: media.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

media.form = mediaForm

const libraryAssets = {
    preview: Object.assign(preview, preview),
    signedMedia: Object.assign(signedMedia, signedMedia),
    purchase: Object.assign(purchase, purchase),
    media: Object.assign(media, media),
}

export default libraryAssets