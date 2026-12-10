import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../wayfinder'
import mobile from './mobile'
import payments from './payments'
import invoicesD0c47e from './invoices'
/**
* @see \App\Http\Controllers\BillingController::plans
* @see app/Http/Controllers/BillingController.php:20
* @route '/billing/plans'
*/
export const plans = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: plans.url(options),
    method: 'get',
})

plans.definition = {
    methods: ["get","head"],
    url: '/billing/plans',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\BillingController::plans
* @see app/Http/Controllers/BillingController.php:20
* @route '/billing/plans'
*/
plans.url = (options?: RouteQueryOptions) => {
    return plans.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\BillingController::plans
* @see app/Http/Controllers/BillingController.php:20
* @route '/billing/plans'
*/
plans.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: plans.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\BillingController::plans
* @see app/Http/Controllers/BillingController.php:20
* @route '/billing/plans'
*/
plans.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: plans.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\BillingController::plans
* @see app/Http/Controllers/BillingController.php:20
* @route '/billing/plans'
*/
const plansForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: plans.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\BillingController::plans
* @see app/Http/Controllers/BillingController.php:20
* @route '/billing/plans'
*/
plansForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: plans.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\BillingController::plans
* @see app/Http/Controllers/BillingController.php:20
* @route '/billing/plans'
*/
plansForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: plans.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

plans.form = plansForm

/**
* @see \App\Http\Controllers\BillingController::quote
* @see app/Http/Controllers/BillingController.php:38
* @route '/billing/quote'
*/
export const quote = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: quote.url(options),
    method: 'post',
})

quote.definition = {
    methods: ["post"],
    url: '/billing/quote',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\BillingController::quote
* @see app/Http/Controllers/BillingController.php:38
* @route '/billing/quote'
*/
quote.url = (options?: RouteQueryOptions) => {
    return quote.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\BillingController::quote
* @see app/Http/Controllers/BillingController.php:38
* @route '/billing/quote'
*/
quote.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: quote.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\BillingController::quote
* @see app/Http/Controllers/BillingController.php:38
* @route '/billing/quote'
*/
const quoteForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: quote.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\BillingController::quote
* @see app/Http/Controllers/BillingController.php:38
* @route '/billing/quote'
*/
quoteForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: quote.url(options),
    method: 'post',
})

quote.form = quoteForm

/**
* @see \App\Http\Controllers\BillingController::checkout
* @see app/Http/Controllers/BillingController.php:48
* @route '/billing/checkout'
*/
export const checkout = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: checkout.url(options),
    method: 'post',
})

checkout.definition = {
    methods: ["post"],
    url: '/billing/checkout',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\BillingController::checkout
* @see app/Http/Controllers/BillingController.php:48
* @route '/billing/checkout'
*/
checkout.url = (options?: RouteQueryOptions) => {
    return checkout.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\BillingController::checkout
* @see app/Http/Controllers/BillingController.php:48
* @route '/billing/checkout'
*/
checkout.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: checkout.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\BillingController::checkout
* @see app/Http/Controllers/BillingController.php:48
* @route '/billing/checkout'
*/
const checkoutForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: checkout.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\BillingController::checkout
* @see app/Http/Controllers/BillingController.php:48
* @route '/billing/checkout'
*/
checkoutForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: checkout.url(options),
    method: 'post',
})

checkout.form = checkoutForm

/**
* @see \App\Http\Controllers\BillingController::invoices
* @see app/Http/Controllers/BillingController.php:78
* @route '/billing/invoices'
*/
export const invoices = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: invoices.url(options),
    method: 'get',
})

invoices.definition = {
    methods: ["get","head"],
    url: '/billing/invoices',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\BillingController::invoices
* @see app/Http/Controllers/BillingController.php:78
* @route '/billing/invoices'
*/
invoices.url = (options?: RouteQueryOptions) => {
    return invoices.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\BillingController::invoices
* @see app/Http/Controllers/BillingController.php:78
* @route '/billing/invoices'
*/
invoices.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: invoices.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\BillingController::invoices
* @see app/Http/Controllers/BillingController.php:78
* @route '/billing/invoices'
*/
invoices.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: invoices.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\BillingController::invoices
* @see app/Http/Controllers/BillingController.php:78
* @route '/billing/invoices'
*/
const invoicesForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: invoices.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\BillingController::invoices
* @see app/Http/Controllers/BillingController.php:78
* @route '/billing/invoices'
*/
invoicesForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: invoices.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\BillingController::invoices
* @see app/Http/Controllers/BillingController.php:78
* @route '/billing/invoices'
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
    mobile: Object.assign(mobile, mobile),
    plans: Object.assign(plans, plans),
    quote: Object.assign(quote, quote),
    checkout: Object.assign(checkout, checkout),
    payments: Object.assign(payments, payments),
    invoices: Object.assign(invoices, invoicesD0c47e),
}

export default billing