import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\Api\MetaLeadAdsWebhookController::verify
* @see app/Http/Controllers/Api/MetaLeadAdsWebhookController.php:15
* @route '/api/webhooks/meta/lead-ads'
*/
export const verify = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: verify.url(options),
    method: 'get',
})

verify.definition = {
    methods: ["get","head"],
    url: '/api/webhooks/meta/lead-ads',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Api\MetaLeadAdsWebhookController::verify
* @see app/Http/Controllers/Api/MetaLeadAdsWebhookController.php:15
* @route '/api/webhooks/meta/lead-ads'
*/
verify.url = (options?: RouteQueryOptions) => {
    return verify.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\MetaLeadAdsWebhookController::verify
* @see app/Http/Controllers/Api/MetaLeadAdsWebhookController.php:15
* @route '/api/webhooks/meta/lead-ads'
*/
verify.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: verify.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\MetaLeadAdsWebhookController::verify
* @see app/Http/Controllers/Api/MetaLeadAdsWebhookController.php:15
* @route '/api/webhooks/meta/lead-ads'
*/
verify.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: verify.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Api\MetaLeadAdsWebhookController::verify
* @see app/Http/Controllers/Api/MetaLeadAdsWebhookController.php:15
* @route '/api/webhooks/meta/lead-ads'
*/
const verifyForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: verify.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\MetaLeadAdsWebhookController::verify
* @see app/Http/Controllers/Api/MetaLeadAdsWebhookController.php:15
* @route '/api/webhooks/meta/lead-ads'
*/
verifyForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: verify.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\MetaLeadAdsWebhookController::verify
* @see app/Http/Controllers/Api/MetaLeadAdsWebhookController.php:15
* @route '/api/webhooks/meta/lead-ads'
*/
verifyForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: verify.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

verify.form = verifyForm

/**
* @see \App\Http\Controllers\Api\MetaLeadAdsWebhookController::store
* @see app/Http/Controllers/Api/MetaLeadAdsWebhookController.php:31
* @route '/api/webhooks/meta/lead-ads'
*/
export const store = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

store.definition = {
    methods: ["post"],
    url: '/api/webhooks/meta/lead-ads',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\MetaLeadAdsWebhookController::store
* @see app/Http/Controllers/Api/MetaLeadAdsWebhookController.php:31
* @route '/api/webhooks/meta/lead-ads'
*/
store.url = (options?: RouteQueryOptions) => {
    return store.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\MetaLeadAdsWebhookController::store
* @see app/Http/Controllers/Api/MetaLeadAdsWebhookController.php:31
* @route '/api/webhooks/meta/lead-ads'
*/
store.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\MetaLeadAdsWebhookController::store
* @see app/Http/Controllers/Api/MetaLeadAdsWebhookController.php:31
* @route '/api/webhooks/meta/lead-ads'
*/
const storeForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\MetaLeadAdsWebhookController::store
* @see app/Http/Controllers/Api/MetaLeadAdsWebhookController.php:31
* @route '/api/webhooks/meta/lead-ads'
*/
storeForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

store.form = storeForm

const leadAds = {
    verify: Object.assign(verify, verify),
    store: Object.assign(store, store),
}

export default leadAds