import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../wayfinder'
import common from './common'
import packages from './packages'
/**
* @see \App\Http\Controllers\Admin\PagePermissionController::index
* @see app/Http/Controllers/Admin/PagePermissionController.php:18
* @route '/admin/permissions'
*/
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/admin/permissions',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Admin\PagePermissionController::index
* @see app/Http/Controllers/Admin/PagePermissionController.php:18
* @route '/admin/permissions'
*/
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\PagePermissionController::index
* @see app/Http/Controllers/Admin/PagePermissionController.php:18
* @route '/admin/permissions'
*/
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\PagePermissionController::index
* @see app/Http/Controllers/Admin/PagePermissionController.php:18
* @route '/admin/permissions'
*/
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Admin\PagePermissionController::index
* @see app/Http/Controllers/Admin/PagePermissionController.php:18
* @route '/admin/permissions'
*/
const indexForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\PagePermissionController::index
* @see app/Http/Controllers/Admin/PagePermissionController.php:18
* @route '/admin/permissions'
*/
indexForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\PagePermissionController::index
* @see app/Http/Controllers/Admin/PagePermissionController.php:18
* @route '/admin/permissions'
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

const permissions = {
    index: Object.assign(index, index),
    common: Object.assign(common, common),
    packages: Object.assign(packages, packages),
}

export default permissions