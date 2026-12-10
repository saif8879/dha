import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Api\RoutingRuleController::index
* @see app/Http/Controllers/Api/RoutingRuleController.php:13
* @route '/api/mobile/routing-rules'
*/
const indexbefd5db344e07973541479edfb723e78 = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: indexbefd5db344e07973541479edfb723e78.url(options),
    method: 'get',
})

indexbefd5db344e07973541479edfb723e78.definition = {
    methods: ["get","head"],
    url: '/api/mobile/routing-rules',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Api\RoutingRuleController::index
* @see app/Http/Controllers/Api/RoutingRuleController.php:13
* @route '/api/mobile/routing-rules'
*/
indexbefd5db344e07973541479edfb723e78.url = (options?: RouteQueryOptions) => {
    return indexbefd5db344e07973541479edfb723e78.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\RoutingRuleController::index
* @see app/Http/Controllers/Api/RoutingRuleController.php:13
* @route '/api/mobile/routing-rules'
*/
indexbefd5db344e07973541479edfb723e78.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: indexbefd5db344e07973541479edfb723e78.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\RoutingRuleController::index
* @see app/Http/Controllers/Api/RoutingRuleController.php:13
* @route '/api/mobile/routing-rules'
*/
indexbefd5db344e07973541479edfb723e78.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: indexbefd5db344e07973541479edfb723e78.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Api\RoutingRuleController::index
* @see app/Http/Controllers/Api/RoutingRuleController.php:13
* @route '/api/mobile/routing-rules'
*/
const indexbefd5db344e07973541479edfb723e78Form = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: indexbefd5db344e07973541479edfb723e78.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\RoutingRuleController::index
* @see app/Http/Controllers/Api/RoutingRuleController.php:13
* @route '/api/mobile/routing-rules'
*/
indexbefd5db344e07973541479edfb723e78Form.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: indexbefd5db344e07973541479edfb723e78.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\RoutingRuleController::index
* @see app/Http/Controllers/Api/RoutingRuleController.php:13
* @route '/api/mobile/routing-rules'
*/
indexbefd5db344e07973541479edfb723e78Form.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: indexbefd5db344e07973541479edfb723e78.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

indexbefd5db344e07973541479edfb723e78.form = indexbefd5db344e07973541479edfb723e78Form
/**
* @see \App\Http\Controllers\Api\RoutingRuleController::index
* @see app/Http/Controllers/Api/RoutingRuleController.php:13
* @route '/api/routing-rules'
*/
const index1b65e6028e066e56be631f60876615fc = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index1b65e6028e066e56be631f60876615fc.url(options),
    method: 'get',
})

index1b65e6028e066e56be631f60876615fc.definition = {
    methods: ["get","head"],
    url: '/api/routing-rules',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Api\RoutingRuleController::index
* @see app/Http/Controllers/Api/RoutingRuleController.php:13
* @route '/api/routing-rules'
*/
index1b65e6028e066e56be631f60876615fc.url = (options?: RouteQueryOptions) => {
    return index1b65e6028e066e56be631f60876615fc.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\RoutingRuleController::index
* @see app/Http/Controllers/Api/RoutingRuleController.php:13
* @route '/api/routing-rules'
*/
index1b65e6028e066e56be631f60876615fc.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index1b65e6028e066e56be631f60876615fc.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\RoutingRuleController::index
* @see app/Http/Controllers/Api/RoutingRuleController.php:13
* @route '/api/routing-rules'
*/
index1b65e6028e066e56be631f60876615fc.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index1b65e6028e066e56be631f60876615fc.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Api\RoutingRuleController::index
* @see app/Http/Controllers/Api/RoutingRuleController.php:13
* @route '/api/routing-rules'
*/
const index1b65e6028e066e56be631f60876615fcForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index1b65e6028e066e56be631f60876615fc.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\RoutingRuleController::index
* @see app/Http/Controllers/Api/RoutingRuleController.php:13
* @route '/api/routing-rules'
*/
index1b65e6028e066e56be631f60876615fcForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index1b65e6028e066e56be631f60876615fc.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\RoutingRuleController::index
* @see app/Http/Controllers/Api/RoutingRuleController.php:13
* @route '/api/routing-rules'
*/
index1b65e6028e066e56be631f60876615fcForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index1b65e6028e066e56be631f60876615fc.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

index1b65e6028e066e56be631f60876615fc.form = index1b65e6028e066e56be631f60876615fcForm

/**
* Multiple routes resolve to \App\Http\Controllers\Api\RoutingRuleController::index, so this export is a
* dictionary keyed by URI rather than a callable. Call a specific route with `index['<uri>'](...)`,
* or import the route by name from your generated `routes/` directory.
*/
export const index = {
    '/api/mobile/routing-rules': indexbefd5db344e07973541479edfb723e78,
    '/api/routing-rules': index1b65e6028e066e56be631f60876615fc,
}

/**
* @see \App\Http\Controllers\Api\RoutingRuleController::upsert
* @see app/Http/Controllers/Api/RoutingRuleController.php:20
* @route '/api/mobile/routing-rules'
*/
const upsertbefd5db344e07973541479edfb723e78 = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: upsertbefd5db344e07973541479edfb723e78.url(options),
    method: 'post',
})

upsertbefd5db344e07973541479edfb723e78.definition = {
    methods: ["post"],
    url: '/api/mobile/routing-rules',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\RoutingRuleController::upsert
* @see app/Http/Controllers/Api/RoutingRuleController.php:20
* @route '/api/mobile/routing-rules'
*/
upsertbefd5db344e07973541479edfb723e78.url = (options?: RouteQueryOptions) => {
    return upsertbefd5db344e07973541479edfb723e78.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\RoutingRuleController::upsert
* @see app/Http/Controllers/Api/RoutingRuleController.php:20
* @route '/api/mobile/routing-rules'
*/
upsertbefd5db344e07973541479edfb723e78.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: upsertbefd5db344e07973541479edfb723e78.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\RoutingRuleController::upsert
* @see app/Http/Controllers/Api/RoutingRuleController.php:20
* @route '/api/mobile/routing-rules'
*/
const upsertbefd5db344e07973541479edfb723e78Form = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: upsertbefd5db344e07973541479edfb723e78.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\RoutingRuleController::upsert
* @see app/Http/Controllers/Api/RoutingRuleController.php:20
* @route '/api/mobile/routing-rules'
*/
upsertbefd5db344e07973541479edfb723e78Form.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: upsertbefd5db344e07973541479edfb723e78.url(options),
    method: 'post',
})

upsertbefd5db344e07973541479edfb723e78.form = upsertbefd5db344e07973541479edfb723e78Form
/**
* @see \App\Http\Controllers\Api\RoutingRuleController::upsert
* @see app/Http/Controllers/Api/RoutingRuleController.php:20
* @route '/api/routing-rules'
*/
const upsert1b65e6028e066e56be631f60876615fc = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: upsert1b65e6028e066e56be631f60876615fc.url(options),
    method: 'post',
})

upsert1b65e6028e066e56be631f60876615fc.definition = {
    methods: ["post"],
    url: '/api/routing-rules',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\RoutingRuleController::upsert
* @see app/Http/Controllers/Api/RoutingRuleController.php:20
* @route '/api/routing-rules'
*/
upsert1b65e6028e066e56be631f60876615fc.url = (options?: RouteQueryOptions) => {
    return upsert1b65e6028e066e56be631f60876615fc.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\RoutingRuleController::upsert
* @see app/Http/Controllers/Api/RoutingRuleController.php:20
* @route '/api/routing-rules'
*/
upsert1b65e6028e066e56be631f60876615fc.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: upsert1b65e6028e066e56be631f60876615fc.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\RoutingRuleController::upsert
* @see app/Http/Controllers/Api/RoutingRuleController.php:20
* @route '/api/routing-rules'
*/
const upsert1b65e6028e066e56be631f60876615fcForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: upsert1b65e6028e066e56be631f60876615fc.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\RoutingRuleController::upsert
* @see app/Http/Controllers/Api/RoutingRuleController.php:20
* @route '/api/routing-rules'
*/
upsert1b65e6028e066e56be631f60876615fcForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: upsert1b65e6028e066e56be631f60876615fc.url(options),
    method: 'post',
})

upsert1b65e6028e066e56be631f60876615fc.form = upsert1b65e6028e066e56be631f60876615fcForm

/**
* Multiple routes resolve to \App\Http\Controllers\Api\RoutingRuleController::upsert, so this export is a
* dictionary keyed by URI rather than a callable. Call a specific route with `upsert['<uri>'](...)`,
* or import the route by name from your generated `routes/` directory.
*/
export const upsert = {
    '/api/mobile/routing-rules': upsertbefd5db344e07973541479edfb723e78,
    '/api/routing-rules': upsert1b65e6028e066e56be631f60876615fc,
}

const RoutingRuleController = { index, upsert }

export default RoutingRuleController