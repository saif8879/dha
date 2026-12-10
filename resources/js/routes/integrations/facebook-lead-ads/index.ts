import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../wayfinder'
import account from './account'
import pages from './pages'
import forms from './forms'
/**
* @see \App\Http\Controllers\MetaLeadAdsController::show
* @see app/Http/Controllers/MetaLeadAdsController.php:22
* @route '/integrations/facebook-lead-ads'
*/
export const show = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(options),
    method: 'get',
})

show.definition = {
    methods: ["get","head"],
    url: '/integrations/facebook-lead-ads',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\MetaLeadAdsController::show
* @see app/Http/Controllers/MetaLeadAdsController.php:22
* @route '/integrations/facebook-lead-ads'
*/
show.url = (options?: RouteQueryOptions) => {
    return show.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\MetaLeadAdsController::show
* @see app/Http/Controllers/MetaLeadAdsController.php:22
* @route '/integrations/facebook-lead-ads'
*/
show.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\MetaLeadAdsController::show
* @see app/Http/Controllers/MetaLeadAdsController.php:22
* @route '/integrations/facebook-lead-ads'
*/
show.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: show.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\MetaLeadAdsController::show
* @see app/Http/Controllers/MetaLeadAdsController.php:22
* @route '/integrations/facebook-lead-ads'
*/
const showForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\MetaLeadAdsController::show
* @see app/Http/Controllers/MetaLeadAdsController.php:22
* @route '/integrations/facebook-lead-ads'
*/
showForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\MetaLeadAdsController::show
* @see app/Http/Controllers/MetaLeadAdsController.php:22
* @route '/integrations/facebook-lead-ads'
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
* @see \App\Http\Controllers\MetaLeadAdsController::redirect
* @see app/Http/Controllers/MetaLeadAdsController.php:104
* @route '/integrations/facebook-lead-ads/redirect'
*/
export const redirect = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: redirect.url(options),
    method: 'get',
})

redirect.definition = {
    methods: ["get","head"],
    url: '/integrations/facebook-lead-ads/redirect',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\MetaLeadAdsController::redirect
* @see app/Http/Controllers/MetaLeadAdsController.php:104
* @route '/integrations/facebook-lead-ads/redirect'
*/
redirect.url = (options?: RouteQueryOptions) => {
    return redirect.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\MetaLeadAdsController::redirect
* @see app/Http/Controllers/MetaLeadAdsController.php:104
* @route '/integrations/facebook-lead-ads/redirect'
*/
redirect.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: redirect.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\MetaLeadAdsController::redirect
* @see app/Http/Controllers/MetaLeadAdsController.php:104
* @route '/integrations/facebook-lead-ads/redirect'
*/
redirect.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: redirect.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\MetaLeadAdsController::redirect
* @see app/Http/Controllers/MetaLeadAdsController.php:104
* @route '/integrations/facebook-lead-ads/redirect'
*/
const redirectForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: redirect.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\MetaLeadAdsController::redirect
* @see app/Http/Controllers/MetaLeadAdsController.php:104
* @route '/integrations/facebook-lead-ads/redirect'
*/
redirectForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: redirect.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\MetaLeadAdsController::redirect
* @see app/Http/Controllers/MetaLeadAdsController.php:104
* @route '/integrations/facebook-lead-ads/redirect'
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
* @see \App\Http\Controllers\MetaLeadAdsController::callback
* @see app/Http/Controllers/MetaLeadAdsController.php:119
* @route '/integrations/facebook-lead-ads/callback'
*/
export const callback = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: callback.url(options),
    method: 'get',
})

callback.definition = {
    methods: ["get","head"],
    url: '/integrations/facebook-lead-ads/callback',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\MetaLeadAdsController::callback
* @see app/Http/Controllers/MetaLeadAdsController.php:119
* @route '/integrations/facebook-lead-ads/callback'
*/
callback.url = (options?: RouteQueryOptions) => {
    return callback.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\MetaLeadAdsController::callback
* @see app/Http/Controllers/MetaLeadAdsController.php:119
* @route '/integrations/facebook-lead-ads/callback'
*/
callback.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: callback.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\MetaLeadAdsController::callback
* @see app/Http/Controllers/MetaLeadAdsController.php:119
* @route '/integrations/facebook-lead-ads/callback'
*/
callback.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: callback.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\MetaLeadAdsController::callback
* @see app/Http/Controllers/MetaLeadAdsController.php:119
* @route '/integrations/facebook-lead-ads/callback'
*/
const callbackForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: callback.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\MetaLeadAdsController::callback
* @see app/Http/Controllers/MetaLeadAdsController.php:119
* @route '/integrations/facebook-lead-ads/callback'
*/
callbackForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: callback.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\MetaLeadAdsController::callback
* @see app/Http/Controllers/MetaLeadAdsController.php:119
* @route '/integrations/facebook-lead-ads/callback'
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
* @see \App\Http\Controllers\MetaLeadAdsController::sync
* @see app/Http/Controllers/MetaLeadAdsController.php:174
* @route '/integrations/facebook-lead-ads/sync'
*/
export const sync = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: sync.url(options),
    method: 'post',
})

sync.definition = {
    methods: ["post"],
    url: '/integrations/facebook-lead-ads/sync',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\MetaLeadAdsController::sync
* @see app/Http/Controllers/MetaLeadAdsController.php:174
* @route '/integrations/facebook-lead-ads/sync'
*/
sync.url = (options?: RouteQueryOptions) => {
    return sync.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\MetaLeadAdsController::sync
* @see app/Http/Controllers/MetaLeadAdsController.php:174
* @route '/integrations/facebook-lead-ads/sync'
*/
sync.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: sync.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\MetaLeadAdsController::sync
* @see app/Http/Controllers/MetaLeadAdsController.php:174
* @route '/integrations/facebook-lead-ads/sync'
*/
const syncForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: sync.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\MetaLeadAdsController::sync
* @see app/Http/Controllers/MetaLeadAdsController.php:174
* @route '/integrations/facebook-lead-ads/sync'
*/
syncForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: sync.url(options),
    method: 'post',
})

sync.form = syncForm

const facebookLeadAds = {
    show: Object.assign(show, show),
    redirect: Object.assign(redirect, redirect),
    callback: Object.assign(callback, callback),
    sync: Object.assign(sync, sync),
    account: Object.assign(account, account),
    pages: Object.assign(pages, pages),
    forms: Object.assign(forms, forms),
}

export default facebookLeadAds