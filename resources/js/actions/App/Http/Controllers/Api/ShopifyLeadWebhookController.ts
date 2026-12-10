import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Api\ShopifyLeadWebhookController::__invoke
* @see app/Http/Controllers/Api/ShopifyLeadWebhookController.php:14
* @route '/api/webhooks/shopify'
*/
const ShopifyLeadWebhookController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ShopifyLeadWebhookController.url(options),
    method: 'post',
})

ShopifyLeadWebhookController.definition = {
    methods: ["post"],
    url: '/api/webhooks/shopify',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\ShopifyLeadWebhookController::__invoke
* @see app/Http/Controllers/Api/ShopifyLeadWebhookController.php:14
* @route '/api/webhooks/shopify'
*/
ShopifyLeadWebhookController.url = (options?: RouteQueryOptions) => {
    return ShopifyLeadWebhookController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\ShopifyLeadWebhookController::__invoke
* @see app/Http/Controllers/Api/ShopifyLeadWebhookController.php:14
* @route '/api/webhooks/shopify'
*/
ShopifyLeadWebhookController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ShopifyLeadWebhookController.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\ShopifyLeadWebhookController::__invoke
* @see app/Http/Controllers/Api/ShopifyLeadWebhookController.php:14
* @route '/api/webhooks/shopify'
*/
const ShopifyLeadWebhookControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: ShopifyLeadWebhookController.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\ShopifyLeadWebhookController::__invoke
* @see app/Http/Controllers/Api/ShopifyLeadWebhookController.php:14
* @route '/api/webhooks/shopify'
*/
ShopifyLeadWebhookControllerForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: ShopifyLeadWebhookController.url(options),
    method: 'post',
})

ShopifyLeadWebhookController.form = ShopifyLeadWebhookControllerForm

export default ShopifyLeadWebhookController