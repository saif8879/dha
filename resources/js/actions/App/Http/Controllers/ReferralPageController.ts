import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\ReferralPageController::index
* @see app/Http/Controllers/ReferralPageController.php:14
* @route '/refer-and-earn'
*/
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/refer-and-earn',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\ReferralPageController::index
* @see app/Http/Controllers/ReferralPageController.php:14
* @route '/refer-and-earn'
*/
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\ReferralPageController::index
* @see app/Http/Controllers/ReferralPageController.php:14
* @route '/refer-and-earn'
*/
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\ReferralPageController::index
* @see app/Http/Controllers/ReferralPageController.php:14
* @route '/refer-and-earn'
*/
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\ReferralPageController::index
* @see app/Http/Controllers/ReferralPageController.php:14
* @route '/refer-and-earn'
*/
const indexForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\ReferralPageController::index
* @see app/Http/Controllers/ReferralPageController.php:14
* @route '/refer-and-earn'
*/
indexForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\ReferralPageController::index
* @see app/Http/Controllers/ReferralPageController.php:14
* @route '/refer-and-earn'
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

const ReferralPageController = { index }

export default ReferralPageController