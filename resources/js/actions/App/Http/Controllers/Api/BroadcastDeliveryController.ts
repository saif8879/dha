import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Api\BroadcastDeliveryController::store
* @see app/Http/Controllers/Api/BroadcastDeliveryController.php:12
* @route '/api/webhooks/whatsapp/delivery'
*/
export const store = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

store.definition = {
    methods: ["post"],
    url: '/api/webhooks/whatsapp/delivery',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\BroadcastDeliveryController::store
* @see app/Http/Controllers/Api/BroadcastDeliveryController.php:12
* @route '/api/webhooks/whatsapp/delivery'
*/
store.url = (options?: RouteQueryOptions) => {
    return store.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\BroadcastDeliveryController::store
* @see app/Http/Controllers/Api/BroadcastDeliveryController.php:12
* @route '/api/webhooks/whatsapp/delivery'
*/
store.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\BroadcastDeliveryController::store
* @see app/Http/Controllers/Api/BroadcastDeliveryController.php:12
* @route '/api/webhooks/whatsapp/delivery'
*/
const storeForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\BroadcastDeliveryController::store
* @see app/Http/Controllers/Api/BroadcastDeliveryController.php:12
* @route '/api/webhooks/whatsapp/delivery'
*/
storeForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

store.form = storeForm

const BroadcastDeliveryController = { store }

export default BroadcastDeliveryController