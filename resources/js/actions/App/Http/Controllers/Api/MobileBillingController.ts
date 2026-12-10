import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Api\MobileBillingController::invoice
* @see app/Http/Controllers/Api/MobileBillingController.php:12
* @route '/api/mobile/billing/invoices/{invoice}'
*/
export const invoice = (args: { invoice: number | { id: number } } | [invoice: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: invoice.url(args, options),
    method: 'get',
})

invoice.definition = {
    methods: ["get","head"],
    url: '/api/mobile/billing/invoices/{invoice}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Api\MobileBillingController::invoice
* @see app/Http/Controllers/Api/MobileBillingController.php:12
* @route '/api/mobile/billing/invoices/{invoice}'
*/
invoice.url = (args: { invoice: number | { id: number } } | [invoice: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { invoice: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { invoice: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            invoice: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        invoice: typeof args.invoice === 'object'
        ? args.invoice.id
        : args.invoice,
    }

    return invoice.definition.url
            .replace('{invoice}', parsedArgs.invoice.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\MobileBillingController::invoice
* @see app/Http/Controllers/Api/MobileBillingController.php:12
* @route '/api/mobile/billing/invoices/{invoice}'
*/
invoice.get = (args: { invoice: number | { id: number } } | [invoice: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: invoice.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\MobileBillingController::invoice
* @see app/Http/Controllers/Api/MobileBillingController.php:12
* @route '/api/mobile/billing/invoices/{invoice}'
*/
invoice.head = (args: { invoice: number | { id: number } } | [invoice: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: invoice.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Api\MobileBillingController::invoice
* @see app/Http/Controllers/Api/MobileBillingController.php:12
* @route '/api/mobile/billing/invoices/{invoice}'
*/
const invoiceForm = (args: { invoice: number | { id: number } } | [invoice: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: invoice.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\MobileBillingController::invoice
* @see app/Http/Controllers/Api/MobileBillingController.php:12
* @route '/api/mobile/billing/invoices/{invoice}'
*/
invoiceForm.get = (args: { invoice: number | { id: number } } | [invoice: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: invoice.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\MobileBillingController::invoice
* @see app/Http/Controllers/Api/MobileBillingController.php:12
* @route '/api/mobile/billing/invoices/{invoice}'
*/
invoiceForm.head = (args: { invoice: number | { id: number } } | [invoice: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: invoice.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

invoice.form = invoiceForm

const MobileBillingController = { invoice }

export default MobileBillingController