import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../wayfinder'
/**
* @see \App\Http\Controllers\ShopifyLeadController::show
* @see app/Http/Controllers/ShopifyLeadController.php:18
* @route '/integrations/shopify'
*/
export const show = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(options),
    method: 'get',
})

show.definition = {
    methods: ["get","head"],
    url: '/integrations/shopify',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\ShopifyLeadController::show
* @see app/Http/Controllers/ShopifyLeadController.php:18
* @route '/integrations/shopify'
*/
show.url = (options?: RouteQueryOptions) => {
    return show.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\ShopifyLeadController::show
* @see app/Http/Controllers/ShopifyLeadController.php:18
* @route '/integrations/shopify'
*/
show.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\ShopifyLeadController::show
* @see app/Http/Controllers/ShopifyLeadController.php:18
* @route '/integrations/shopify'
*/
show.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: show.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\ShopifyLeadController::show
* @see app/Http/Controllers/ShopifyLeadController.php:18
* @route '/integrations/shopify'
*/
const showForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\ShopifyLeadController::show
* @see app/Http/Controllers/ShopifyLeadController.php:18
* @route '/integrations/shopify'
*/
showForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\ShopifyLeadController::show
* @see app/Http/Controllers/ShopifyLeadController.php:18
* @route '/integrations/shopify'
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
* @see \App\Http\Controllers\ShopifyLeadController::redirect
* @see app/Http/Controllers/ShopifyLeadController.php:63
* @route '/integrations/shopify/redirect'
*/
export const redirect = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: redirect.url(options),
    method: 'get',
})

redirect.definition = {
    methods: ["get","head"],
    url: '/integrations/shopify/redirect',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\ShopifyLeadController::redirect
* @see app/Http/Controllers/ShopifyLeadController.php:63
* @route '/integrations/shopify/redirect'
*/
redirect.url = (options?: RouteQueryOptions) => {
    return redirect.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\ShopifyLeadController::redirect
* @see app/Http/Controllers/ShopifyLeadController.php:63
* @route '/integrations/shopify/redirect'
*/
redirect.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: redirect.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\ShopifyLeadController::redirect
* @see app/Http/Controllers/ShopifyLeadController.php:63
* @route '/integrations/shopify/redirect'
*/
redirect.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: redirect.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\ShopifyLeadController::redirect
* @see app/Http/Controllers/ShopifyLeadController.php:63
* @route '/integrations/shopify/redirect'
*/
const redirectForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: redirect.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\ShopifyLeadController::redirect
* @see app/Http/Controllers/ShopifyLeadController.php:63
* @route '/integrations/shopify/redirect'
*/
redirectForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: redirect.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\ShopifyLeadController::redirect
* @see app/Http/Controllers/ShopifyLeadController.php:63
* @route '/integrations/shopify/redirect'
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
* @see \App\Http\Controllers\ShopifyLeadController::callback
* @see app/Http/Controllers/ShopifyLeadController.php:83
* @route '/integrations/shopify/callback'
*/
export const callback = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: callback.url(options),
    method: 'get',
})

callback.definition = {
    methods: ["get","head"],
    url: '/integrations/shopify/callback',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\ShopifyLeadController::callback
* @see app/Http/Controllers/ShopifyLeadController.php:83
* @route '/integrations/shopify/callback'
*/
callback.url = (options?: RouteQueryOptions) => {
    return callback.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\ShopifyLeadController::callback
* @see app/Http/Controllers/ShopifyLeadController.php:83
* @route '/integrations/shopify/callback'
*/
callback.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: callback.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\ShopifyLeadController::callback
* @see app/Http/Controllers/ShopifyLeadController.php:83
* @route '/integrations/shopify/callback'
*/
callback.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: callback.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\ShopifyLeadController::callback
* @see app/Http/Controllers/ShopifyLeadController.php:83
* @route '/integrations/shopify/callback'
*/
const callbackForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: callback.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\ShopifyLeadController::callback
* @see app/Http/Controllers/ShopifyLeadController.php:83
* @route '/integrations/shopify/callback'
*/
callbackForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: callback.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\ShopifyLeadController::callback
* @see app/Http/Controllers/ShopifyLeadController.php:83
* @route '/integrations/shopify/callback'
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
* @see \App\Http\Controllers\ShopifyLeadController::destroy
* @see app/Http/Controllers/ShopifyLeadController.php:120
* @route '/integrations/shopify/{connection}'
*/
export const destroy = (args: { connection: string | { public_id: string } } | [connection: string | { public_id: string } ] | string | { public_id: string }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy.url(args, options),
    method: 'delete',
})

destroy.definition = {
    methods: ["delete"],
    url: '/integrations/shopify/{connection}',
} satisfies RouteDefinition<["delete"]>

/**
* @see \App\Http\Controllers\ShopifyLeadController::destroy
* @see app/Http/Controllers/ShopifyLeadController.php:120
* @route '/integrations/shopify/{connection}'
*/
destroy.url = (args: { connection: string | { public_id: string } } | [connection: string | { public_id: string } ] | string | { public_id: string }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { connection: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'public_id' in args) {
        args = { connection: args.public_id }
    }

    if (Array.isArray(args)) {
        args = {
            connection: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        connection: typeof args.connection === 'object'
        ? args.connection.public_id
        : args.connection,
    }

    return destroy.definition.url
            .replace('{connection}', parsedArgs.connection.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\ShopifyLeadController::destroy
* @see app/Http/Controllers/ShopifyLeadController.php:120
* @route '/integrations/shopify/{connection}'
*/
destroy.delete = (args: { connection: string | { public_id: string } } | [connection: string | { public_id: string } ] | string | { public_id: string }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy.url(args, options),
    method: 'delete',
})

/**
* @see \App\Http\Controllers\ShopifyLeadController::destroy
* @see app/Http/Controllers/ShopifyLeadController.php:120
* @route '/integrations/shopify/{connection}'
*/
const destroyForm = (args: { connection: string | { public_id: string } } | [connection: string | { public_id: string } ] | string | { public_id: string }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroy.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\ShopifyLeadController::destroy
* @see app/Http/Controllers/ShopifyLeadController.php:120
* @route '/integrations/shopify/{connection}'
*/
destroyForm.delete = (args: { connection: string | { public_id: string } } | [connection: string | { public_id: string } ] | string | { public_id: string }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroy.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

destroy.form = destroyForm

const shopify = {
    show: Object.assign(show, show),
    redirect: Object.assign(redirect, redirect),
    callback: Object.assign(callback, callback),
    destroy: Object.assign(destroy, destroy),
}

export default shopify