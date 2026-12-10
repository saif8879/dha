import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Api\RazorpayWebhookController::store
* @see app/Http/Controllers/Api/RazorpayWebhookController.php:27
* @route '/api/webhooks/payments/razorpay'
*/
export const store = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

store.definition = {
    methods: ["post"],
    url: '/api/webhooks/payments/razorpay',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\RazorpayWebhookController::store
* @see app/Http/Controllers/Api/RazorpayWebhookController.php:27
* @route '/api/webhooks/payments/razorpay'
*/
store.url = (options?: RouteQueryOptions) => {
    return store.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\RazorpayWebhookController::store
* @see app/Http/Controllers/Api/RazorpayWebhookController.php:27
* @route '/api/webhooks/payments/razorpay'
*/
store.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\RazorpayWebhookController::store
* @see app/Http/Controllers/Api/RazorpayWebhookController.php:27
* @route '/api/webhooks/payments/razorpay'
*/
const storeForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\RazorpayWebhookController::store
* @see app/Http/Controllers/Api/RazorpayWebhookController.php:27
* @route '/api/webhooks/payments/razorpay'
*/
storeForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

store.form = storeForm

const RazorpayWebhookController = { store }

export default RazorpayWebhookController