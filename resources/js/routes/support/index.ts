import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../wayfinder'
/**
* @see \App\Http\Controllers\BusinessOsPageController::index
* @see app/Http/Controllers/BusinessOsPageController.php:22
* @route '/support'
*/
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/support',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\BusinessOsPageController::index
* @see app/Http/Controllers/BusinessOsPageController.php:22
* @route '/support'
*/
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\BusinessOsPageController::index
* @see app/Http/Controllers/BusinessOsPageController.php:22
* @route '/support'
*/
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\BusinessOsPageController::index
* @see app/Http/Controllers/BusinessOsPageController.php:22
* @route '/support'
*/
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\BusinessOsPageController::index
* @see app/Http/Controllers/BusinessOsPageController.php:22
* @route '/support'
*/
const indexForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\BusinessOsPageController::index
* @see app/Http/Controllers/BusinessOsPageController.php:22
* @route '/support'
*/
indexForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\BusinessOsPageController::index
* @see app/Http/Controllers/BusinessOsPageController.php:22
* @route '/support'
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

const support = {
    index: Object.assign(index, index),
}

export default support