import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../wayfinder'
import importMethod7367d2 from './import'
/**
* @see \App\Http\Controllers\SalesPageController::create
* @see app/Http/Controllers/SalesPageController.php:33
* @route '/sales/leads/new'
*/
export const create = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: create.url(options),
    method: 'get',
})

create.definition = {
    methods: ["get","head"],
    url: '/sales/leads/new',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\SalesPageController::create
* @see app/Http/Controllers/SalesPageController.php:33
* @route '/sales/leads/new'
*/
create.url = (options?: RouteQueryOptions) => {
    return create.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\SalesPageController::create
* @see app/Http/Controllers/SalesPageController.php:33
* @route '/sales/leads/new'
*/
create.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: create.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\SalesPageController::create
* @see app/Http/Controllers/SalesPageController.php:33
* @route '/sales/leads/new'
*/
create.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: create.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\SalesPageController::create
* @see app/Http/Controllers/SalesPageController.php:33
* @route '/sales/leads/new'
*/
const createForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: create.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\SalesPageController::create
* @see app/Http/Controllers/SalesPageController.php:33
* @route '/sales/leads/new'
*/
createForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: create.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\SalesPageController::create
* @see app/Http/Controllers/SalesPageController.php:33
* @route '/sales/leads/new'
*/
createForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: create.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

create.form = createForm

/**
* @see \App\Http\Controllers\LeadImportController::importMethod
* @see app/Http/Controllers/LeadImportController.php:21
* @route '/sales/leads/import'
*/
export const importMethod = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: importMethod.url(options),
    method: 'get',
})

importMethod.definition = {
    methods: ["get","head"],
    url: '/sales/leads/import',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\LeadImportController::importMethod
* @see app/Http/Controllers/LeadImportController.php:21
* @route '/sales/leads/import'
*/
importMethod.url = (options?: RouteQueryOptions) => {
    return importMethod.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\LeadImportController::importMethod
* @see app/Http/Controllers/LeadImportController.php:21
* @route '/sales/leads/import'
*/
importMethod.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: importMethod.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\LeadImportController::importMethod
* @see app/Http/Controllers/LeadImportController.php:21
* @route '/sales/leads/import'
*/
importMethod.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: importMethod.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\LeadImportController::importMethod
* @see app/Http/Controllers/LeadImportController.php:21
* @route '/sales/leads/import'
*/
const importMethodForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: importMethod.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\LeadImportController::importMethod
* @see app/Http/Controllers/LeadImportController.php:21
* @route '/sales/leads/import'
*/
importMethodForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: importMethod.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\LeadImportController::importMethod
* @see app/Http/Controllers/LeadImportController.php:21
* @route '/sales/leads/import'
*/
importMethodForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: importMethod.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

importMethod.form = importMethodForm

const leads = {
    create: Object.assign(create, create),
    import: Object.assign(importMethod, importMethod7367d2),
}

export default leads