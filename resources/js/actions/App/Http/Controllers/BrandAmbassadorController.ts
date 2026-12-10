import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\BrandAmbassadorController::purchase
* @see app/Http/Controllers/BrandAmbassadorController.php:36
* @route '/api/mobile/marketing/ambassadors/{ambassador}/purchase'
*/
const purchase686f96fcf02a8e2e8595b8f59ee746a9 = (args: { ambassador: number | { id: number } } | [ambassador: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: purchase686f96fcf02a8e2e8595b8f59ee746a9.url(args, options),
    method: 'post',
})

purchase686f96fcf02a8e2e8595b8f59ee746a9.definition = {
    methods: ["post"],
    url: '/api/mobile/marketing/ambassadors/{ambassador}/purchase',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\BrandAmbassadorController::purchase
* @see app/Http/Controllers/BrandAmbassadorController.php:36
* @route '/api/mobile/marketing/ambassadors/{ambassador}/purchase'
*/
purchase686f96fcf02a8e2e8595b8f59ee746a9.url = (args: { ambassador: number | { id: number } } | [ambassador: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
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

    return purchase686f96fcf02a8e2e8595b8f59ee746a9.definition.url
            .replace('{ambassador}', parsedArgs.ambassador.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\BrandAmbassadorController::purchase
* @see app/Http/Controllers/BrandAmbassadorController.php:36
* @route '/api/mobile/marketing/ambassadors/{ambassador}/purchase'
*/
purchase686f96fcf02a8e2e8595b8f59ee746a9.post = (args: { ambassador: number | { id: number } } | [ambassador: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: purchase686f96fcf02a8e2e8595b8f59ee746a9.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\BrandAmbassadorController::purchase
* @see app/Http/Controllers/BrandAmbassadorController.php:36
* @route '/api/mobile/marketing/ambassadors/{ambassador}/purchase'
*/
const purchase686f96fcf02a8e2e8595b8f59ee746a9Form = (args: { ambassador: number | { id: number } } | [ambassador: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: purchase686f96fcf02a8e2e8595b8f59ee746a9.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\BrandAmbassadorController::purchase
* @see app/Http/Controllers/BrandAmbassadorController.php:36
* @route '/api/mobile/marketing/ambassadors/{ambassador}/purchase'
*/
purchase686f96fcf02a8e2e8595b8f59ee746a9Form.post = (args: { ambassador: number | { id: number } } | [ambassador: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: purchase686f96fcf02a8e2e8595b8f59ee746a9.url(args, options),
    method: 'post',
})

purchase686f96fcf02a8e2e8595b8f59ee746a9.form = purchase686f96fcf02a8e2e8595b8f59ee746a9Form
/**
* @see \App\Http\Controllers\BrandAmbassadorController::purchase
* @see app/Http/Controllers/BrandAmbassadorController.php:36
* @route '/marketing/ambassadors/{ambassador}/purchase'
*/
const purchase99f49a9762bd61bdff6894b2a31ecdd2 = (args: { ambassador: number | { id: number } } | [ambassador: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: purchase99f49a9762bd61bdff6894b2a31ecdd2.url(args, options),
    method: 'post',
})

purchase99f49a9762bd61bdff6894b2a31ecdd2.definition = {
    methods: ["post"],
    url: '/marketing/ambassadors/{ambassador}/purchase',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\BrandAmbassadorController::purchase
* @see app/Http/Controllers/BrandAmbassadorController.php:36
* @route '/marketing/ambassadors/{ambassador}/purchase'
*/
purchase99f49a9762bd61bdff6894b2a31ecdd2.url = (args: { ambassador: number | { id: number } } | [ambassador: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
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

    return purchase99f49a9762bd61bdff6894b2a31ecdd2.definition.url
            .replace('{ambassador}', parsedArgs.ambassador.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\BrandAmbassadorController::purchase
* @see app/Http/Controllers/BrandAmbassadorController.php:36
* @route '/marketing/ambassadors/{ambassador}/purchase'
*/
purchase99f49a9762bd61bdff6894b2a31ecdd2.post = (args: { ambassador: number | { id: number } } | [ambassador: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: purchase99f49a9762bd61bdff6894b2a31ecdd2.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\BrandAmbassadorController::purchase
* @see app/Http/Controllers/BrandAmbassadorController.php:36
* @route '/marketing/ambassadors/{ambassador}/purchase'
*/
const purchase99f49a9762bd61bdff6894b2a31ecdd2Form = (args: { ambassador: number | { id: number } } | [ambassador: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: purchase99f49a9762bd61bdff6894b2a31ecdd2.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\BrandAmbassadorController::purchase
* @see app/Http/Controllers/BrandAmbassadorController.php:36
* @route '/marketing/ambassadors/{ambassador}/purchase'
*/
purchase99f49a9762bd61bdff6894b2a31ecdd2Form.post = (args: { ambassador: number | { id: number } } | [ambassador: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: purchase99f49a9762bd61bdff6894b2a31ecdd2.url(args, options),
    method: 'post',
})

purchase99f49a9762bd61bdff6894b2a31ecdd2.form = purchase99f49a9762bd61bdff6894b2a31ecdd2Form

/**
* Multiple routes resolve to \App\Http\Controllers\BrandAmbassadorController::purchase, so this export is a
* dictionary keyed by URI rather than a callable. Call a specific route with `purchase['<uri>'](...)`,
* or import the route by name from your generated `routes/` directory.
*/
export const purchase = {
    '/api/mobile/marketing/ambassadors/{ambassador}/purchase': purchase686f96fcf02a8e2e8595b8f59ee746a9,
    '/marketing/ambassadors/{ambassador}/purchase': purchase99f49a9762bd61bdff6894b2a31ecdd2,
}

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

const BrandAmbassadorController = { purchase, index }

export default BrandAmbassadorController