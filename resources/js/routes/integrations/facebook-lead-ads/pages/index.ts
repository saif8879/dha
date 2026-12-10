import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\MetaLeadAdsController::update
* @see app/Http/Controllers/MetaLeadAdsController.php:207
* @route '/integrations/facebook-lead-ads/pages/{connection}'
*/
export const update = (args: { connection: number | { id: number } } | [connection: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: update.url(args, options),
    method: 'put',
})

update.definition = {
    methods: ["put"],
    url: '/integrations/facebook-lead-ads/pages/{connection}',
} satisfies RouteDefinition<["put"]>

/**
* @see \App\Http\Controllers\MetaLeadAdsController::update
* @see app/Http/Controllers/MetaLeadAdsController.php:207
* @route '/integrations/facebook-lead-ads/pages/{connection}'
*/
update.url = (args: { connection: number | { id: number } } | [connection: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { connection: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { connection: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            connection: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        connection: typeof args.connection === 'object'
        ? args.connection.id
        : args.connection,
    }

    return update.definition.url
            .replace('{connection}', parsedArgs.connection.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\MetaLeadAdsController::update
* @see app/Http/Controllers/MetaLeadAdsController.php:207
* @route '/integrations/facebook-lead-ads/pages/{connection}'
*/
update.put = (args: { connection: number | { id: number } } | [connection: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: update.url(args, options),
    method: 'put',
})

/**
* @see \App\Http\Controllers\MetaLeadAdsController::update
* @see app/Http/Controllers/MetaLeadAdsController.php:207
* @route '/integrations/facebook-lead-ads/pages/{connection}'
*/
const updateForm = (args: { connection: number | { id: number } } | [connection: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: update.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\MetaLeadAdsController::update
* @see app/Http/Controllers/MetaLeadAdsController.php:207
* @route '/integrations/facebook-lead-ads/pages/{connection}'
*/
updateForm.put = (args: { connection: number | { id: number } } | [connection: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: update.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

update.form = updateForm

/**
* @see \App\Http\Controllers\MetaLeadAdsController::refresh
* @see app/Http/Controllers/MetaLeadAdsController.php:245
* @route '/integrations/facebook-lead-ads/pages/{connection}/refresh'
*/
export const refresh = (args: { connection: number | { id: number } } | [connection: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: refresh.url(args, options),
    method: 'post',
})

refresh.definition = {
    methods: ["post"],
    url: '/integrations/facebook-lead-ads/pages/{connection}/refresh',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\MetaLeadAdsController::refresh
* @see app/Http/Controllers/MetaLeadAdsController.php:245
* @route '/integrations/facebook-lead-ads/pages/{connection}/refresh'
*/
refresh.url = (args: { connection: number | { id: number } } | [connection: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { connection: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { connection: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            connection: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        connection: typeof args.connection === 'object'
        ? args.connection.id
        : args.connection,
    }

    return refresh.definition.url
            .replace('{connection}', parsedArgs.connection.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\MetaLeadAdsController::refresh
* @see app/Http/Controllers/MetaLeadAdsController.php:245
* @route '/integrations/facebook-lead-ads/pages/{connection}/refresh'
*/
refresh.post = (args: { connection: number | { id: number } } | [connection: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: refresh.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\MetaLeadAdsController::refresh
* @see app/Http/Controllers/MetaLeadAdsController.php:245
* @route '/integrations/facebook-lead-ads/pages/{connection}/refresh'
*/
const refreshForm = (args: { connection: number | { id: number } } | [connection: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: refresh.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\MetaLeadAdsController::refresh
* @see app/Http/Controllers/MetaLeadAdsController.php:245
* @route '/integrations/facebook-lead-ads/pages/{connection}/refresh'
*/
refreshForm.post = (args: { connection: number | { id: number } } | [connection: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: refresh.url(args, options),
    method: 'post',
})

refresh.form = refreshForm

/**
* @see \App\Http\Controllers\MetaLeadAdsController::destroy
* @see app/Http/Controllers/MetaLeadAdsController.php:263
* @route '/integrations/facebook-lead-ads/pages/{connection}'
*/
export const destroy = (args: { connection: number | { id: number } } | [connection: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy.url(args, options),
    method: 'delete',
})

destroy.definition = {
    methods: ["delete"],
    url: '/integrations/facebook-lead-ads/pages/{connection}',
} satisfies RouteDefinition<["delete"]>

/**
* @see \App\Http\Controllers\MetaLeadAdsController::destroy
* @see app/Http/Controllers/MetaLeadAdsController.php:263
* @route '/integrations/facebook-lead-ads/pages/{connection}'
*/
destroy.url = (args: { connection: number | { id: number } } | [connection: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { connection: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { connection: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            connection: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        connection: typeof args.connection === 'object'
        ? args.connection.id
        : args.connection,
    }

    return destroy.definition.url
            .replace('{connection}', parsedArgs.connection.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\MetaLeadAdsController::destroy
* @see app/Http/Controllers/MetaLeadAdsController.php:263
* @route '/integrations/facebook-lead-ads/pages/{connection}'
*/
destroy.delete = (args: { connection: number | { id: number } } | [connection: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy.url(args, options),
    method: 'delete',
})

/**
* @see \App\Http\Controllers\MetaLeadAdsController::destroy
* @see app/Http/Controllers/MetaLeadAdsController.php:263
* @route '/integrations/facebook-lead-ads/pages/{connection}'
*/
const destroyForm = (args: { connection: number | { id: number } } | [connection: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroy.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\MetaLeadAdsController::destroy
* @see app/Http/Controllers/MetaLeadAdsController.php:263
* @route '/integrations/facebook-lead-ads/pages/{connection}'
*/
destroyForm.delete = (args: { connection: number | { id: number } } | [connection: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroy.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

destroy.form = destroyForm

const pages = {
    update: Object.assign(update, update),
    refresh: Object.assign(refresh, refresh),
    destroy: Object.assign(destroy, destroy),
}

export default pages