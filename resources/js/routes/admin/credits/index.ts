import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../wayfinder'
import rules from './rules'
import users from './users'
/**
* @see \App\Http\Controllers\Admin\CreditManagementController::index
* @see app/Http/Controllers/Admin/CreditManagementController.php:20
* @route '/admin/credits'
*/
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/admin/credits',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Admin\CreditManagementController::index
* @see app/Http/Controllers/Admin/CreditManagementController.php:20
* @route '/admin/credits'
*/
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\CreditManagementController::index
* @see app/Http/Controllers/Admin/CreditManagementController.php:20
* @route '/admin/credits'
*/
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\CreditManagementController::index
* @see app/Http/Controllers/Admin/CreditManagementController.php:20
* @route '/admin/credits'
*/
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Admin\CreditManagementController::index
* @see app/Http/Controllers/Admin/CreditManagementController.php:20
* @route '/admin/credits'
*/
const indexForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\CreditManagementController::index
* @see app/Http/Controllers/Admin/CreditManagementController.php:20
* @route '/admin/credits'
*/
indexForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\CreditManagementController::index
* @see app/Http/Controllers/Admin/CreditManagementController.php:20
* @route '/admin/credits'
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

const credits = {
    index: Object.assign(index, index),
    rules: Object.assign(rules, rules),
    users: Object.assign(users, users),
}

export default credits