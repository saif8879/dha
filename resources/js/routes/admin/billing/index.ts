import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../wayfinder'
import settings69f00b from './settings'
import invoicesD0c47e from './invoices'
/**
* @see \App\Http\Controllers\Admin\BillingController::settings
* @see app/Http/Controllers/Admin/BillingController.php:20
* @route '/admin/settings/billing'
*/
export const settings = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: settings.url(options),
    method: 'get',
})

settings.definition = {
    methods: ["get","head"],
    url: '/admin/settings/billing',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Admin\BillingController::settings
* @see app/Http/Controllers/Admin/BillingController.php:20
* @route '/admin/settings/billing'
*/
settings.url = (options?: RouteQueryOptions) => {
    return settings.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\BillingController::settings
* @see app/Http/Controllers/Admin/BillingController.php:20
* @route '/admin/settings/billing'
*/
settings.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: settings.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\BillingController::settings
* @see app/Http/Controllers/Admin/BillingController.php:20
* @route '/admin/settings/billing'
*/
settings.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: settings.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Admin\BillingController::settings
* @see app/Http/Controllers/Admin/BillingController.php:20
* @route '/admin/settings/billing'
*/
const settingsForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: settings.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\BillingController::settings
* @see app/Http/Controllers/Admin/BillingController.php:20
* @route '/admin/settings/billing'
*/
settingsForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: settings.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\BillingController::settings
* @see app/Http/Controllers/Admin/BillingController.php:20
* @route '/admin/settings/billing'
*/
settingsForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: settings.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

settings.form = settingsForm

/**
* @see \App\Http\Controllers\Admin\BillingController::invoices
* @see app/Http/Controllers/Admin/BillingController.php:77
* @route '/admin/billing/invoices'
*/
export const invoices = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: invoices.url(options),
    method: 'get',
})

invoices.definition = {
    methods: ["get","head"],
    url: '/admin/billing/invoices',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Admin\BillingController::invoices
* @see app/Http/Controllers/Admin/BillingController.php:77
* @route '/admin/billing/invoices'
*/
invoices.url = (options?: RouteQueryOptions) => {
    return invoices.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\BillingController::invoices
* @see app/Http/Controllers/Admin/BillingController.php:77
* @route '/admin/billing/invoices'
*/
invoices.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: invoices.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\BillingController::invoices
* @see app/Http/Controllers/Admin/BillingController.php:77
* @route '/admin/billing/invoices'
*/
invoices.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: invoices.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Admin\BillingController::invoices
* @see app/Http/Controllers/Admin/BillingController.php:77
* @route '/admin/billing/invoices'
*/
const invoicesForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: invoices.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\BillingController::invoices
* @see app/Http/Controllers/Admin/BillingController.php:77
* @route '/admin/billing/invoices'
*/
invoicesForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: invoices.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\BillingController::invoices
* @see app/Http/Controllers/Admin/BillingController.php:77
* @route '/admin/billing/invoices'
*/
invoicesForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: invoices.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

invoices.form = invoicesForm

const billing = {
    settings: Object.assign(settings, settings69f00b),
    invoices: Object.assign(invoices, invoicesD0c47e),
}

export default billing