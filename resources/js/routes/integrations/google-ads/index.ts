import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../wayfinder'
import customers from './customers'
import account from './account'
/**
* @see \App\Http\Controllers\GoogleAdsController::show
* @see app/Http/Controllers/GoogleAdsController.php:21
* @route '/integrations/google-ads'
*/
export const show = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(options),
    method: 'get',
})

show.definition = {
    methods: ["get","head"],
    url: '/integrations/google-ads',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\GoogleAdsController::show
* @see app/Http/Controllers/GoogleAdsController.php:21
* @route '/integrations/google-ads'
*/
show.url = (options?: RouteQueryOptions) => {
    return show.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\GoogleAdsController::show
* @see app/Http/Controllers/GoogleAdsController.php:21
* @route '/integrations/google-ads'
*/
show.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\GoogleAdsController::show
* @see app/Http/Controllers/GoogleAdsController.php:21
* @route '/integrations/google-ads'
*/
show.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: show.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\GoogleAdsController::show
* @see app/Http/Controllers/GoogleAdsController.php:21
* @route '/integrations/google-ads'
*/
const showForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\GoogleAdsController::show
* @see app/Http/Controllers/GoogleAdsController.php:21
* @route '/integrations/google-ads'
*/
showForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\GoogleAdsController::show
* @see app/Http/Controllers/GoogleAdsController.php:21
* @route '/integrations/google-ads'
*/
showForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

show.form = showForm

/**
* @see \App\Http\Controllers\GoogleAdsController::redirect
* @see app/Http/Controllers/GoogleAdsController.php:78
* @route '/integrations/google-ads/redirect'
*/
export const redirect = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: redirect.url(options),
    method: 'get',
})

redirect.definition = {
    methods: ["get","head"],
    url: '/integrations/google-ads/redirect',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\GoogleAdsController::redirect
* @see app/Http/Controllers/GoogleAdsController.php:78
* @route '/integrations/google-ads/redirect'
*/
redirect.url = (options?: RouteQueryOptions) => {
    return redirect.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\GoogleAdsController::redirect
* @see app/Http/Controllers/GoogleAdsController.php:78
* @route '/integrations/google-ads/redirect'
*/
redirect.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: redirect.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\GoogleAdsController::redirect
* @see app/Http/Controllers/GoogleAdsController.php:78
* @route '/integrations/google-ads/redirect'
*/
redirect.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: redirect.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\GoogleAdsController::redirect
* @see app/Http/Controllers/GoogleAdsController.php:78
* @route '/integrations/google-ads/redirect'
*/
const redirectForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: redirect.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\GoogleAdsController::redirect
* @see app/Http/Controllers/GoogleAdsController.php:78
* @route '/integrations/google-ads/redirect'
*/
redirectForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: redirect.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\GoogleAdsController::redirect
* @see app/Http/Controllers/GoogleAdsController.php:78
* @route '/integrations/google-ads/redirect'
*/
redirectForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: redirect.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

redirect.form = redirectForm

/**
* @see \App\Http\Controllers\GoogleAdsController::callback
* @see app/Http/Controllers/GoogleAdsController.php:91
* @route '/integrations/google-ads/callback'
*/
export const callback = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: callback.url(options),
    method: 'get',
})

callback.definition = {
    methods: ["get","head"],
    url: '/integrations/google-ads/callback',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\GoogleAdsController::callback
* @see app/Http/Controllers/GoogleAdsController.php:91
* @route '/integrations/google-ads/callback'
*/
callback.url = (options?: RouteQueryOptions) => {
    return callback.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\GoogleAdsController::callback
* @see app/Http/Controllers/GoogleAdsController.php:91
* @route '/integrations/google-ads/callback'
*/
callback.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: callback.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\GoogleAdsController::callback
* @see app/Http/Controllers/GoogleAdsController.php:91
* @route '/integrations/google-ads/callback'
*/
callback.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: callback.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\GoogleAdsController::callback
* @see app/Http/Controllers/GoogleAdsController.php:91
* @route '/integrations/google-ads/callback'
*/
const callbackForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: callback.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\GoogleAdsController::callback
* @see app/Http/Controllers/GoogleAdsController.php:91
* @route '/integrations/google-ads/callback'
*/
callbackForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: callback.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\GoogleAdsController::callback
* @see app/Http/Controllers/GoogleAdsController.php:91
* @route '/integrations/google-ads/callback'
*/
callbackForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: callback.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

callback.form = callbackForm

/**
* @see \App\Http\Controllers\GoogleAdsController::sync
* @see app/Http/Controllers/GoogleAdsController.php:133
* @route '/integrations/google-ads/sync'
*/
export const sync = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: sync.url(options),
    method: 'post',
})

sync.definition = {
    methods: ["post"],
    url: '/integrations/google-ads/sync',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\GoogleAdsController::sync
* @see app/Http/Controllers/GoogleAdsController.php:133
* @route '/integrations/google-ads/sync'
*/
sync.url = (options?: RouteQueryOptions) => {
    return sync.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\GoogleAdsController::sync
* @see app/Http/Controllers/GoogleAdsController.php:133
* @route '/integrations/google-ads/sync'
*/
sync.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: sync.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\GoogleAdsController::sync
* @see app/Http/Controllers/GoogleAdsController.php:133
* @route '/integrations/google-ads/sync'
*/
const syncForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: sync.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\GoogleAdsController::sync
* @see app/Http/Controllers/GoogleAdsController.php:133
* @route '/integrations/google-ads/sync'
*/
syncForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: sync.url(options),
    method: 'post',
})

sync.form = syncForm

const googleAds = {
    show: Object.assign(show, show),
    redirect: Object.assign(redirect, redirect),
    callback: Object.assign(callback, callback),
    sync: Object.assign(sync, sync),
    customers: Object.assign(customers, customers),
    account: Object.assign(account, account),
}

export default googleAds