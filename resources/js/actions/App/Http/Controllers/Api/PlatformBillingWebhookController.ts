import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Api\PlatformBillingWebhookController::store
* @see app/Http/Controllers/Api/PlatformBillingWebhookController.php:14
* @route '/api/webhooks/platform-billing/{provider}'
*/
export const store = (args: { provider: string | number } | [provider: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(args, options),
    method: 'post',
})

store.definition = {
    methods: ["post"],
    url: '/api/webhooks/platform-billing/{provider}',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\PlatformBillingWebhookController::store
* @see app/Http/Controllers/Api/PlatformBillingWebhookController.php:14
* @route '/api/webhooks/platform-billing/{provider}'
*/
store.url = (args: { provider: string | number } | [provider: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { provider: args }
    }

    if (Array.isArray(args)) {
        args = {
            provider: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        provider: args.provider,
    }

    return store.definition.url
            .replace('{provider}', parsedArgs.provider.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\PlatformBillingWebhookController::store
* @see app/Http/Controllers/Api/PlatformBillingWebhookController.php:14
* @route '/api/webhooks/platform-billing/{provider}'
*/
store.post = (args: { provider: string | number } | [provider: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\PlatformBillingWebhookController::store
* @see app/Http/Controllers/Api/PlatformBillingWebhookController.php:14
* @route '/api/webhooks/platform-billing/{provider}'
*/
const storeForm = (args: { provider: string | number } | [provider: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\PlatformBillingWebhookController::store
* @see app/Http/Controllers/Api/PlatformBillingWebhookController.php:14
* @route '/api/webhooks/platform-billing/{provider}'
*/
storeForm.post = (args: { provider: string | number } | [provider: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(args, options),
    method: 'post',
})

store.form = storeForm

const PlatformBillingWebhookController = { store }

export default PlatformBillingWebhookController