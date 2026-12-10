import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../wayfinder'
/**
* @see \App\Http\Controllers\Admin\TenantDataController::index
* @see app/Http/Controllers/Admin/TenantDataController.php:27
* @route '/admin/whatsapp'
*/
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/admin/whatsapp',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Admin\TenantDataController::index
* @see app/Http/Controllers/Admin/TenantDataController.php:27
* @route '/admin/whatsapp'
*/
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\TenantDataController::index
* @see app/Http/Controllers/Admin/TenantDataController.php:27
* @route '/admin/whatsapp'
*/
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\TenantDataController::index
* @see app/Http/Controllers/Admin/TenantDataController.php:27
* @route '/admin/whatsapp'
*/
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Admin\TenantDataController::index
* @see app/Http/Controllers/Admin/TenantDataController.php:27
* @route '/admin/whatsapp'
*/
const indexForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\TenantDataController::index
* @see app/Http/Controllers/Admin/TenantDataController.php:27
* @route '/admin/whatsapp'
*/
indexForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\TenantDataController::index
* @see app/Http/Controllers/Admin/TenantDataController.php:27
* @route '/admin/whatsapp'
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

const whatsapp = {
    index: Object.assign(index, index),
}

export default whatsapp