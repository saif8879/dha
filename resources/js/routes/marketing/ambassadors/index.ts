import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../wayfinder'
/**
* @see \App\Http\Controllers\BrandAmbassadorController::index
* @see app/Http/Controllers/BrandAmbassadorController.php:18
* @route '/marketing/ambassadors'
*/
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/marketing/ambassadors',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\BrandAmbassadorController::index
* @see app/Http/Controllers/BrandAmbassadorController.php:18
* @route '/marketing/ambassadors'
*/
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\BrandAmbassadorController::index
* @see app/Http/Controllers/BrandAmbassadorController.php:18
* @route '/marketing/ambassadors'
*/
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\BrandAmbassadorController::index
* @see app/Http/Controllers/BrandAmbassadorController.php:18
* @route '/marketing/ambassadors'
*/
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\BrandAmbassadorController::index
* @see app/Http/Controllers/BrandAmbassadorController.php:18
* @route '/marketing/ambassadors'
*/
const indexForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\BrandAmbassadorController::index
* @see app/Http/Controllers/BrandAmbassadorController.php:18
* @route '/marketing/ambassadors'
*/
indexForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\BrandAmbassadorController::index
* @see app/Http/Controllers/BrandAmbassadorController.php:18
* @route '/marketing/ambassadors'
*/
indexForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

index.form = indexForm

/**
* @see \App\Http\Controllers\BrandAmbassadorController::purchase
* @see app/Http/Controllers/BrandAmbassadorController.php:36
* @route '/marketing/ambassadors/{ambassador}/purchase'
*/
export const purchase = (args: { ambassador: number | { id: number } } | [ambassador: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: purchase.url(args, options),
    method: 'post',
})

purchase.definition = {
    methods: ["post"],
    url: '/marketing/ambassadors/{ambassador}/purchase',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\BrandAmbassadorController::purchase
* @see app/Http/Controllers/BrandAmbassadorController.php:36
* @route '/marketing/ambassadors/{ambassador}/purchase'
*/
purchase.url = (args: { ambassador: number | { id: number } } | [ambassador: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { ambassador: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { ambassador: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            ambassador: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        ambassador: typeof args.ambassador === 'object'
        ? args.ambassador.id
        : args.ambassador,
    }

    return purchase.definition.url
            .replace('{ambassador}', parsedArgs.ambassador.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\BrandAmbassadorController::purchase
* @see app/Http/Controllers/BrandAmbassadorController.php:36
* @route '/marketing/ambassadors/{ambassador}/purchase'
*/
purchase.post = (args: { ambassador: number | { id: number } } | [ambassador: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: purchase.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\BrandAmbassadorController::purchase
* @see app/Http/Controllers/BrandAmbassadorController.php:36
* @route '/marketing/ambassadors/{ambassador}/purchase'
*/
const purchaseForm = (args: { ambassador: number | { id: number } } | [ambassador: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: purchase.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\BrandAmbassadorController::purchase
* @see app/Http/Controllers/BrandAmbassadorController.php:36
* @route '/marketing/ambassadors/{ambassador}/purchase'
*/
purchaseForm.post = (args: { ambassador: number | { id: number } } | [ambassador: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: purchase.url(args, options),
    method: 'post',
})

purchase.form = purchaseForm

const ambassadors = {
    index: Object.assign(index, index),
    purchase: Object.assign(purchase, purchase),
}

export default ambassadors