import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../wayfinder'
/**
* @see \App\Http\Controllers\CatalogPageController::__invoke
* @see app/Http/Controllers/CatalogPageController.php:11
* @route '/catalog'
*/
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/catalog',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\CatalogPageController::__invoke
* @see app/Http/Controllers/CatalogPageController.php:11
* @route '/catalog'
*/
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\CatalogPageController::__invoke
* @see app/Http/Controllers/CatalogPageController.php:11
* @route '/catalog'
*/
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\CatalogPageController::__invoke
* @see app/Http/Controllers/CatalogPageController.php:11
* @route '/catalog'
*/
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\CatalogPageController::__invoke
* @see app/Http/Controllers/CatalogPageController.php:11
* @route '/catalog'
*/
const indexForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\CatalogPageController::__invoke
* @see app/Http/Controllers/CatalogPageController.php:11
* @route '/catalog'
*/
indexForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\CatalogPageController::__invoke
* @see app/Http/Controllers/CatalogPageController.php:11
* @route '/catalog'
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
* @see \App\Http\Controllers\CatalogCategoryPageController::__invoke
* @see app/Http/Controllers/CatalogCategoryPageController.php:11
* @route '/catalog/categories'
*/
export const categories = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: categories.url(options),
    method: 'get',
})

categories.definition = {
    methods: ["get","head"],
    url: '/catalog/categories',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\CatalogCategoryPageController::__invoke
* @see app/Http/Controllers/CatalogCategoryPageController.php:11
* @route '/catalog/categories'
*/
categories.url = (options?: RouteQueryOptions) => {
    return categories.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\CatalogCategoryPageController::__invoke
* @see app/Http/Controllers/CatalogCategoryPageController.php:11
* @route '/catalog/categories'
*/
categories.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: categories.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\CatalogCategoryPageController::__invoke
* @see app/Http/Controllers/CatalogCategoryPageController.php:11
* @route '/catalog/categories'
*/
categories.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: categories.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\CatalogCategoryPageController::__invoke
* @see app/Http/Controllers/CatalogCategoryPageController.php:11
* @route '/catalog/categories'
*/
const categoriesForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: categories.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\CatalogCategoryPageController::__invoke
* @see app/Http/Controllers/CatalogCategoryPageController.php:11
* @route '/catalog/categories'
*/
categoriesForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: categories.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\CatalogCategoryPageController::__invoke
* @see app/Http/Controllers/CatalogCategoryPageController.php:11
* @route '/catalog/categories'
*/
categoriesForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: categories.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

categories.form = categoriesForm

const catalog = {
    index: Object.assign(index, index),
    categories: Object.assign(categories, categories),
}

export default catalog