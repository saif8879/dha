import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\PaymentReportController::index
* @see app/Http/Controllers/PaymentReportController.php:30
* @route '/admin/reports/payments'
*/
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/admin/reports/payments',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\PaymentReportController::index
* @see app/Http/Controllers/PaymentReportController.php:30
* @route '/admin/reports/payments'
*/
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\PaymentReportController::index
* @see app/Http/Controllers/PaymentReportController.php:30
* @route '/admin/reports/payments'
*/
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\PaymentReportController::index
* @see app/Http/Controllers/PaymentReportController.php:30
* @route '/admin/reports/payments'
*/
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\PaymentReportController::index
* @see app/Http/Controllers/PaymentReportController.php:30
* @route '/admin/reports/payments'
*/
const indexForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\PaymentReportController::index
* @see app/Http/Controllers/PaymentReportController.php:30
* @route '/admin/reports/payments'
*/
indexForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\PaymentReportController::index
* @see app/Http/Controllers/PaymentReportController.php:30
* @route '/admin/reports/payments'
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
* @see \App\Http\Controllers\PaymentReportController::exportMethod
* @see app/Http/Controllers/PaymentReportController.php:73
* @route '/admin/reports/payments/export'
*/
export const exportMethod = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: exportMethod.url(options),
    method: 'get',
})

exportMethod.definition = {
    methods: ["get","head"],
    url: '/admin/reports/payments/export',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\PaymentReportController::exportMethod
* @see app/Http/Controllers/PaymentReportController.php:73
* @route '/admin/reports/payments/export'
*/
exportMethod.url = (options?: RouteQueryOptions) => {
    return exportMethod.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\PaymentReportController::exportMethod
* @see app/Http/Controllers/PaymentReportController.php:73
* @route '/admin/reports/payments/export'
*/
exportMethod.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: exportMethod.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\PaymentReportController::exportMethod
* @see app/Http/Controllers/PaymentReportController.php:73
* @route '/admin/reports/payments/export'
*/
exportMethod.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: exportMethod.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\PaymentReportController::exportMethod
* @see app/Http/Controllers/PaymentReportController.php:73
* @route '/admin/reports/payments/export'
*/
const exportMethodForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: exportMethod.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\PaymentReportController::exportMethod
* @see app/Http/Controllers/PaymentReportController.php:73
* @route '/admin/reports/payments/export'
*/
exportMethodForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: exportMethod.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\PaymentReportController::exportMethod
* @see app/Http/Controllers/PaymentReportController.php:73
* @route '/admin/reports/payments/export'
*/
exportMethodForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: exportMethod.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

exportMethod.form = exportMethodForm

const payments = {
    index: Object.assign(index, index),
    export: Object.assign(exportMethod, exportMethod),
}

export default payments