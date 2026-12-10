import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../wayfinder'
/**
* @see \App\Http\Controllers\InfluencerPortalController::store
* @see app/Http/Controllers/InfluencerPortalController.php:89
* @route '/influencer/payment-settings'
*/
export const store = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

store.definition = {
    methods: ["post"],
    url: '/influencer/payment-settings',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\InfluencerPortalController::store
* @see app/Http/Controllers/InfluencerPortalController.php:89
* @route '/influencer/payment-settings'
*/
store.url = (options?: RouteQueryOptions) => {
    return store.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\InfluencerPortalController::store
* @see app/Http/Controllers/InfluencerPortalController.php:89
* @route '/influencer/payment-settings'
*/
store.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\InfluencerPortalController::store
* @see app/Http/Controllers/InfluencerPortalController.php:89
* @route '/influencer/payment-settings'
*/
const storeForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\InfluencerPortalController::store
* @see app/Http/Controllers/InfluencerPortalController.php:89
* @route '/influencer/payment-settings'
*/
storeForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

store.form = storeForm

/**
* @see \App\Http\Controllers\InfluencerPortalController::primary
* @see app/Http/Controllers/InfluencerPortalController.php:130
* @route '/influencer/payment-settings/{method}/primary'
*/
export const primary = (args: { method: number | { id: number } } | [method: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: primary.url(args, options),
    method: 'patch',
})

primary.definition = {
    methods: ["patch"],
    url: '/influencer/payment-settings/{method}/primary',
} satisfies RouteDefinition<["patch"]>

/**
* @see \App\Http\Controllers\InfluencerPortalController::primary
* @see app/Http/Controllers/InfluencerPortalController.php:130
* @route '/influencer/payment-settings/{method}/primary'
*/
primary.url = (args: { method: number | { id: number } } | [method: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { method: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { method: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            method: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        method: typeof args.method === 'object'
        ? args.method.id
        : args.method,
    }

    return primary.definition.url
            .replace('{method}', parsedArgs.method.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\InfluencerPortalController::primary
* @see app/Http/Controllers/InfluencerPortalController.php:130
* @route '/influencer/payment-settings/{method}/primary'
*/
primary.patch = (args: { method: number | { id: number } } | [method: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: primary.url(args, options),
    method: 'patch',
})

/**
* @see \App\Http\Controllers\InfluencerPortalController::primary
* @see app/Http/Controllers/InfluencerPortalController.php:130
* @route '/influencer/payment-settings/{method}/primary'
*/
const primaryForm = (args: { method: number | { id: number } } | [method: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: primary.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PATCH',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\InfluencerPortalController::primary
* @see app/Http/Controllers/InfluencerPortalController.php:130
* @route '/influencer/payment-settings/{method}/primary'
*/
primaryForm.patch = (args: { method: number | { id: number } } | [method: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: primary.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PATCH',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

primary.form = primaryForm

/**
* @see \App\Http\Controllers\InfluencerPortalController::destroy
* @see app/Http/Controllers/InfluencerPortalController.php:142
* @route '/influencer/payment-settings/{method}'
*/
export const destroy = (args: { method: number | { id: number } } | [method: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy.url(args, options),
    method: 'delete',
})

destroy.definition = {
    methods: ["delete"],
    url: '/influencer/payment-settings/{method}',
} satisfies RouteDefinition<["delete"]>

/**
* @see \App\Http\Controllers\InfluencerPortalController::destroy
* @see app/Http/Controllers/InfluencerPortalController.php:142
* @route '/influencer/payment-settings/{method}'
*/
destroy.url = (args: { method: number | { id: number } } | [method: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { method: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { method: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            method: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        method: typeof args.method === 'object'
        ? args.method.id
        : args.method,
    }

    return destroy.definition.url
            .replace('{method}', parsedArgs.method.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\InfluencerPortalController::destroy
* @see app/Http/Controllers/InfluencerPortalController.php:142
* @route '/influencer/payment-settings/{method}'
*/
destroy.delete = (args: { method: number | { id: number } } | [method: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy.url(args, options),
    method: 'delete',
})

/**
* @see \App\Http\Controllers\InfluencerPortalController::destroy
* @see app/Http/Controllers/InfluencerPortalController.php:142
* @route '/influencer/payment-settings/{method}'
*/
const destroyForm = (args: { method: number | { id: number } } | [method: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroy.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\InfluencerPortalController::destroy
* @see app/Http/Controllers/InfluencerPortalController.php:142
* @route '/influencer/payment-settings/{method}'
*/
destroyForm.delete = (args: { method: number | { id: number } } | [method: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroy.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

destroy.form = destroyForm

const paymentSettings = {
    store: Object.assign(store, store),
    primary: Object.assign(primary, primary),
    destroy: Object.assign(destroy, destroy),
}

export default paymentSettings