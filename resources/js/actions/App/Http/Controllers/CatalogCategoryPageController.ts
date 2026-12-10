import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\CatalogCategoryPageController::__invoke
* @see app/Http/Controllers/CatalogCategoryPageController.php:11
* @route '/catalog/categories'
*/
const CatalogCategoryPageController = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: CatalogCategoryPageController.url(options),
    method: 'get',
})

CatalogCategoryPageController.definition = {
    methods: ["get","head"],
    url: '/catalog/categories',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\CatalogCategoryPageController::__invoke
* @see app/Http/Controllers/CatalogCategoryPageController.php:11
* @route '/catalog/categories'
*/
CatalogCategoryPageController.url = (options?: RouteQueryOptions) => {
    return CatalogCategoryPageController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\CatalogCategoryPageController::__invoke
* @see app/Http/Controllers/CatalogCategoryPageController.php:11
* @route '/catalog/categories'
*/
CatalogCategoryPageController.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: CatalogCategoryPageController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\CatalogCategoryPageController::__invoke
* @see app/Http/Controllers/CatalogCategoryPageController.php:11
* @route '/catalog/categories'
*/
CatalogCategoryPageController.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: CatalogCategoryPageController.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\CatalogCategoryPageController::__invoke
* @see app/Http/Controllers/CatalogCategoryPageController.php:11
* @route '/catalog/categories'
*/
const CatalogCategoryPageControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: CatalogCategoryPageController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\CatalogCategoryPageController::__invoke
* @see app/Http/Controllers/CatalogCategoryPageController.php:11
* @route '/catalog/categories'
*/
CatalogCategoryPageControllerForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: CatalogCategoryPageController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\CatalogCategoryPageController::__invoke
* @see app/Http/Controllers/CatalogCategoryPageController.php:11
* @route '/catalog/categories'
*/
CatalogCategoryPageControllerForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: CatalogCategoryPageController.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

CatalogCategoryPageController.form = CatalogCategoryPageControllerForm

export default CatalogCategoryPageController