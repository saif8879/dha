import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../wayfinder'
/**
* @see \App\Http\Controllers\BillingController::quote
* @see app/Http/Controllers/BillingController.php:38
* @route '/api/mobile/billing/quote'
*/
export const quote = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: quote.url(options),
    method: 'post',
})

quote.definition = {
    methods: ["post"],
    url: '/api/mobile/billing/quote',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\BillingController::quote
* @see app/Http/Controllers/BillingController.php:38
* @route '/api/mobile/billing/quote'
*/
quote.url = (options?: RouteQueryOptions) => {
    return quote.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\BillingController::quote
* @see app/Http/Controllers/BillingController.php:38
* @route '/api/mobile/billing/quote'
*/
quote.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: quote.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\BillingController::quote
* @see app/Http/Controllers/BillingController.php:38
* @route '/api/mobile/billing/quote'
*/
const quoteForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: quote.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\BillingController::quote
* @see app/Http/Controllers/BillingController.php:38
* @route '/api/mobile/billing/quote'
*/
quoteForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: quote.url(options),
    method: 'post',
})

quote.form = quoteForm

/**
* @see \App\Http\Controllers\BillingController::checkout
* @see app/Http/Controllers/BillingController.php:48
* @route '/api/mobile/billing/checkout'
*/
export const checkout = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: checkout.url(options),
    method: 'post',
})

checkout.definition = {
    methods: ["post"],
    url: '/api/mobile/billing/checkout',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\BillingController::checkout
* @see app/Http/Controllers/BillingController.php:48
* @route '/api/mobile/billing/checkout'
*/
checkout.url = (options?: RouteQueryOptions) => {
    return checkout.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\BillingController::checkout
* @see app/Http/Controllers/BillingController.php:48
* @route '/api/mobile/billing/checkout'
*/
checkout.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: checkout.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\BillingController::checkout
* @see app/Http/Controllers/BillingController.php:48
* @route '/api/mobile/billing/checkout'
*/
const checkoutForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: checkout.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\BillingController::checkout
* @see app/Http/Controllers/BillingController.php:48
* @route '/api/mobile/billing/checkout'
*/
checkoutForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: checkout.url(options),
    method: 'post',
})

checkout.form = checkoutForm

/**
* @see \App\Http\Controllers\BillingController::paymentStatus
* @see app/Http/Controllers/BillingController.php:64
* @route '/api/mobile/billing/payments/{payment}/status'
*/
export const paymentStatus = (args: { payment: string | { public_id: string } } | [payment: string | { public_id: string } ] | string | { public_id: string }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: paymentStatus.url(args, options),
    method: 'get',
})

paymentStatus.definition = {
    methods: ["get","head"],
    url: '/api/mobile/billing/payments/{payment}/status',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\BillingController::paymentStatus
* @see app/Http/Controllers/BillingController.php:64
* @route '/api/mobile/billing/payments/{payment}/status'
*/
paymentStatus.url = (args: { payment: string | { public_id: string } } | [payment: string | { public_id: string } ] | string | { public_id: string }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { payment: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'public_id' in args) {
        args = { payment: args.public_id }
    }

    if (Array.isArray(args)) {
        args = {
            payment: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        payment: typeof args.payment === 'object'
        ? args.payment.public_id
        : args.payment,
    }

    return paymentStatus.definition.url
            .replace('{payment}', parsedArgs.payment.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\BillingController::paymentStatus
* @see app/Http/Controllers/BillingController.php:64
* @route '/api/mobile/billing/payments/{payment}/status'
*/
paymentStatus.get = (args: { payment: string | { public_id: string } } | [payment: string | { public_id: string } ] | string | { public_id: string }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: paymentStatus.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\BillingController::paymentStatus
* @see app/Http/Controllers/BillingController.php:64
* @route '/api/mobile/billing/payments/{payment}/status'
*/
paymentStatus.head = (args: { payment: string | { public_id: string } } | [payment: string | { public_id: string } ] | string | { public_id: string }, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: paymentStatus.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\BillingController::paymentStatus
* @see app/Http/Controllers/BillingController.php:64
* @route '/api/mobile/billing/payments/{payment}/status'
*/
const paymentStatusForm = (args: { payment: string | { public_id: string } } | [payment: string | { public_id: string } ] | string | { public_id: string }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: paymentStatus.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\BillingController::paymentStatus
* @see app/Http/Controllers/BillingController.php:64
* @route '/api/mobile/billing/payments/{payment}/status'
*/
paymentStatusForm.get = (args: { payment: string | { public_id: string } } | [payment: string | { public_id: string } ] | string | { public_id: string }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: paymentStatus.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\BillingController::paymentStatus
* @see app/Http/Controllers/BillingController.php:64
* @route '/api/mobile/billing/payments/{payment}/status'
*/
paymentStatusForm.head = (args: { payment: string | { public_id: string } } | [payment: string | { public_id: string } ] | string | { public_id: string }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: paymentStatus.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

paymentStatus.form = paymentStatusForm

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

const mobile = {
    quote: Object.assign(quote, quote),
    checkout: Object.assign(checkout, checkout),
    paymentStatus: Object.assign(paymentStatus, paymentStatus),
    invoice: Object.assign(invoice, invoice),
}

export default mobile