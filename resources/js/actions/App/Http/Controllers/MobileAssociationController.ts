import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\MobileAssociationController::android
* @see app/Http/Controllers/MobileAssociationController.php:9
* @route '/.well-known/assetlinks.json'
*/
export const android = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: android.url(options),
    method: 'get',
})

android.definition = {
    methods: ["get","head"],
    url: '/.well-known/assetlinks.json',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\MobileAssociationController::android
* @see app/Http/Controllers/MobileAssociationController.php:9
* @route '/.well-known/assetlinks.json'
*/
android.url = (options?: RouteQueryOptions) => {
    return android.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\MobileAssociationController::android
* @see app/Http/Controllers/MobileAssociationController.php:9
* @route '/.well-known/assetlinks.json'
*/
android.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: android.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\MobileAssociationController::android
* @see app/Http/Controllers/MobileAssociationController.php:9
* @route '/.well-known/assetlinks.json'
*/
android.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: android.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\MobileAssociationController::android
* @see app/Http/Controllers/MobileAssociationController.php:9
* @route '/.well-known/assetlinks.json'
*/
const androidForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: android.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\MobileAssociationController::android
* @see app/Http/Controllers/MobileAssociationController.php:9
* @route '/.well-known/assetlinks.json'
*/
androidForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: android.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\MobileAssociationController::android
* @see app/Http/Controllers/MobileAssociationController.php:9
* @route '/.well-known/assetlinks.json'
*/
androidForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: android.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

android.form = androidForm

/**
* @see \App\Http\Controllers\MobileAssociationController::apple
* @see app/Http/Controllers/MobileAssociationController.php:23
* @route '/.well-known/apple-app-site-association'
*/
const appleff0b0f5f0d882b1ac8b6c9a801ea84f2 = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: appleff0b0f5f0d882b1ac8b6c9a801ea84f2.url(options),
    method: 'get',
})

appleff0b0f5f0d882b1ac8b6c9a801ea84f2.definition = {
    methods: ["get","head"],
    url: '/.well-known/apple-app-site-association',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\MobileAssociationController::apple
* @see app/Http/Controllers/MobileAssociationController.php:23
* @route '/.well-known/apple-app-site-association'
*/
appleff0b0f5f0d882b1ac8b6c9a801ea84f2.url = (options?: RouteQueryOptions) => {
    return appleff0b0f5f0d882b1ac8b6c9a801ea84f2.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\MobileAssociationController::apple
* @see app/Http/Controllers/MobileAssociationController.php:23
* @route '/.well-known/apple-app-site-association'
*/
appleff0b0f5f0d882b1ac8b6c9a801ea84f2.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: appleff0b0f5f0d882b1ac8b6c9a801ea84f2.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\MobileAssociationController::apple
* @see app/Http/Controllers/MobileAssociationController.php:23
* @route '/.well-known/apple-app-site-association'
*/
appleff0b0f5f0d882b1ac8b6c9a801ea84f2.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: appleff0b0f5f0d882b1ac8b6c9a801ea84f2.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\MobileAssociationController::apple
* @see app/Http/Controllers/MobileAssociationController.php:23
* @route '/.well-known/apple-app-site-association'
*/
const appleff0b0f5f0d882b1ac8b6c9a801ea84f2Form = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: appleff0b0f5f0d882b1ac8b6c9a801ea84f2.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\MobileAssociationController::apple
* @see app/Http/Controllers/MobileAssociationController.php:23
* @route '/.well-known/apple-app-site-association'
*/
appleff0b0f5f0d882b1ac8b6c9a801ea84f2Form.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: appleff0b0f5f0d882b1ac8b6c9a801ea84f2.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\MobileAssociationController::apple
* @see app/Http/Controllers/MobileAssociationController.php:23
* @route '/.well-known/apple-app-site-association'
*/
appleff0b0f5f0d882b1ac8b6c9a801ea84f2Form.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: appleff0b0f5f0d882b1ac8b6c9a801ea84f2.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

appleff0b0f5f0d882b1ac8b6c9a801ea84f2.form = appleff0b0f5f0d882b1ac8b6c9a801ea84f2Form
/**
* @see \App\Http\Controllers\MobileAssociationController::apple
* @see app/Http/Controllers/MobileAssociationController.php:23
* @route '/apple-app-site-association'
*/
const apple47f310306e8a6c35146b922a6e787a64 = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: apple47f310306e8a6c35146b922a6e787a64.url(options),
    method: 'get',
})

apple47f310306e8a6c35146b922a6e787a64.definition = {
    methods: ["get","head"],
    url: '/apple-app-site-association',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\MobileAssociationController::apple
* @see app/Http/Controllers/MobileAssociationController.php:23
* @route '/apple-app-site-association'
*/
apple47f310306e8a6c35146b922a6e787a64.url = (options?: RouteQueryOptions) => {
    return apple47f310306e8a6c35146b922a6e787a64.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\MobileAssociationController::apple
* @see app/Http/Controllers/MobileAssociationController.php:23
* @route '/apple-app-site-association'
*/
apple47f310306e8a6c35146b922a6e787a64.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: apple47f310306e8a6c35146b922a6e787a64.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\MobileAssociationController::apple
* @see app/Http/Controllers/MobileAssociationController.php:23
* @route '/apple-app-site-association'
*/
apple47f310306e8a6c35146b922a6e787a64.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: apple47f310306e8a6c35146b922a6e787a64.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\MobileAssociationController::apple
* @see app/Http/Controllers/MobileAssociationController.php:23
* @route '/apple-app-site-association'
*/
const apple47f310306e8a6c35146b922a6e787a64Form = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: apple47f310306e8a6c35146b922a6e787a64.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\MobileAssociationController::apple
* @see app/Http/Controllers/MobileAssociationController.php:23
* @route '/apple-app-site-association'
*/
apple47f310306e8a6c35146b922a6e787a64Form.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: apple47f310306e8a6c35146b922a6e787a64.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\MobileAssociationController::apple
* @see app/Http/Controllers/MobileAssociationController.php:23
* @route '/apple-app-site-association'
*/
apple47f310306e8a6c35146b922a6e787a64Form.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: apple47f310306e8a6c35146b922a6e787a64.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

apple47f310306e8a6c35146b922a6e787a64.form = apple47f310306e8a6c35146b922a6e787a64Form

/**
* Multiple routes resolve to \App\Http\Controllers\MobileAssociationController::apple, so this export is a
* dictionary keyed by URI rather than a callable. Call a specific route with `apple['<uri>'](...)`,
* or import the route by name from your generated `routes/` directory.
*/
export const apple = {
    '/.well-known/apple-app-site-association': appleff0b0f5f0d882b1ac8b6c9a801ea84f2,
    '/apple-app-site-association': apple47f310306e8a6c35146b922a6e787a64,
}

const MobileAssociationController = { android, apple }

export default MobileAssociationController