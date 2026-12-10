import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\CatalogPageController::__invoke
* @see app/Http/Controllers/CatalogPageController.php:11
* @route '/catalog'
*/
const CatalogPageController = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: CatalogPageController.url(options),
    method: 'get',
})

CatalogPageController.definition = {
    methods: ["get","head"],
    url: '/catalog',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\CatalogPageController::__invoke
* @see app/Http/Controllers/CatalogPageController.php:11
* @route '/catalog'
*/
CatalogPageController.url = (options?: RouteQueryOptions) => {
    return CatalogPageController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\CatalogPageController::__invoke
* @see app/Http/Controllers/CatalogPageController.php:11
* @route '/catalog'
*/
CatalogPageController.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: CatalogPageController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\CatalogPageController::__invoke
* @see app/Http/Controllers/CatalogPageController.php:11
* @route '/catalog'
*/
CatalogPageController.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: CatalogPageController.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\CatalogPageController::__invoke
* @see app/Http/Controllers/CatalogPageController.php:11
* @route '/catalog'
*/
const CatalogPageControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: CatalogPageController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\CatalogPageController::__invoke
* @see app/Http/Controllers/CatalogPageController.php:11
* @route '/catalog'
*/
CatalogPageControllerForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: CatalogPageController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\CatalogPageController::__invoke
* @see app/Http/Controllers/CatalogPageController.php:11
* @route '/catalog'
*/
CatalogPageControllerForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: CatalogPageController.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

CatalogPageController.form = CatalogPageControllerForm

export default CatalogPageController