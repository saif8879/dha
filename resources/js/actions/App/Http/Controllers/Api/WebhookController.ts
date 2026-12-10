import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Api\WebhookController::store
* @see app/Http/Controllers/Api/WebhookController.php:21
* @route '/api/webhooks/whatsapp'
*/
export const store = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

store.definition = {
    methods: ["post"],
    url: '/api/webhooks/whatsapp',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\WebhookController::store
* @see app/Http/Controllers/Api/WebhookController.php:21
* @route '/api/webhooks/whatsapp'
*/
store.url = (options?: RouteQueryOptions) => {
    return store.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\WebhookController::store
* @see app/Http/Controllers/Api/WebhookController.php:21
* @route '/api/webhooks/whatsapp'
*/
store.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\WebhookController::store
* @see app/Http/Controllers/Api/WebhookController.php:21
* @route '/api/webhooks/whatsapp'
*/
const storeForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\WebhookController::store
* @see app/Http/Controllers/Api/WebhookController.php:21
* @route '/api/webhooks/whatsapp'
*/
storeForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

store.form = storeForm

/**
* @see \App\Http\Controllers\Api\WebhookController::storeOutbound
* @see app/Http/Controllers/Api/WebhookController.php:85
* @route '/api/webhooks/whatsapp/outbound'
*/
export const storeOutbound = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: storeOutbound.url(options),
    method: 'post',
})

storeOutbound.definition = {
    methods: ["post"],
    url: '/api/webhooks/whatsapp/outbound',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\WebhookController::storeOutbound
* @see app/Http/Controllers/Api/WebhookController.php:85
* @route '/api/webhooks/whatsapp/outbound'
*/
storeOutbound.url = (options?: RouteQueryOptions) => {
    return storeOutbound.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\WebhookController::storeOutbound
* @see app/Http/Controllers/Api/WebhookController.php:85
* @route '/api/webhooks/whatsapp/outbound'
*/
storeOutbound.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: storeOutbound.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\WebhookController::storeOutbound
* @see app/Http/Controllers/Api/WebhookController.php:85
* @route '/api/webhooks/whatsapp/outbound'
*/
const storeOutboundForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: storeOutbound.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\WebhookController::storeOutbound
* @see app/Http/Controllers/Api/WebhookController.php:85
* @route '/api/webhooks/whatsapp/outbound'
*/
storeOutboundForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: storeOutbound.url(options),
    method: 'post',
})

storeOutbound.form = storeOutboundForm

const WebhookController = { store, storeOutbound }

export default WebhookController