import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../wayfinder'
import payments4e2b3d from './payments'
/**
* @see \App\Http\Controllers\PaymentReportController::payments
* @see app/Http/Controllers/PaymentReportController.php:15
* @route '/finance/payments'
*/
export const payments = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: payments.url(options),
    method: 'get',
})

payments.definition = {
    methods: ["get","head"],
    url: '/finance/payments',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\PaymentReportController::payments
* @see app/Http/Controllers/PaymentReportController.php:15
* @route '/finance/payments'
*/
payments.url = (options?: RouteQueryOptions) => {
    return payments.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\PaymentReportController::payments
* @see app/Http/Controllers/PaymentReportController.php:15
* @route '/finance/payments'
*/
payments.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: payments.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\PaymentReportController::payments
* @see app/Http/Controllers/PaymentReportController.php:15
* @route '/finance/payments'
*/
payments.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: payments.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\PaymentReportController::payments
* @see app/Http/Controllers/PaymentReportController.php:15
* @route '/finance/payments'
*/
const paymentsForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: payments.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\PaymentReportController::payments
* @see app/Http/Controllers/PaymentReportController.php:15
* @route '/finance/payments'
*/
paymentsForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: payments.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\PaymentReportController::payments
* @see app/Http/Controllers/PaymentReportController.php:15
* @route '/finance/payments'
*/
paymentsForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: payments.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

payments.form = paymentsForm

/**
* @see \App\Http\Controllers\BusinessOsPageController::documents
* @see app/Http/Controllers/BusinessOsPageController.php:22
* @route '/finance/documents'
*/
export const documents = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: documents.url(options),
    method: 'get',
})

documents.definition = {
    methods: ["get","head"],
    url: '/finance/documents',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\BusinessOsPageController::documents
* @see app/Http/Controllers/BusinessOsPageController.php:22
* @route '/finance/documents'
*/
documents.url = (options?: RouteQueryOptions) => {
    return documents.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\BusinessOsPageController::documents
* @see app/Http/Controllers/BusinessOsPageController.php:22
* @route '/finance/documents'
*/
documents.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: documents.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\BusinessOsPageController::documents
* @see app/Http/Controllers/BusinessOsPageController.php:22
* @route '/finance/documents'
*/
documents.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: documents.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\BusinessOsPageController::documents
* @see app/Http/Controllers/BusinessOsPageController.php:22
* @route '/finance/documents'
*/
const documentsForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: documents.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\BusinessOsPageController::documents
* @see app/Http/Controllers/BusinessOsPageController.php:22
* @route '/finance/documents'
*/
documentsForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: documents.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\BusinessOsPageController::documents
* @see app/Http/Controllers/BusinessOsPageController.php:22
* @route '/finance/documents'
*/
documentsForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: documents.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

documents.form = documentsForm

const finance = {
    payments: Object.assign(payments, payments4e2b3d),
    documents: Object.assign(documents, documents),
}

export default finance