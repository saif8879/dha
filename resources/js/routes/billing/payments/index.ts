import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../wayfinder'
/**
* @see \App\Http\Controllers\BillingController::status
* @see app/Http/Controllers/BillingController.php:64
* @route '/billing/payments/{payment}/status'
*/
export const status = (args: { payment: string | { public_id: string } } | [payment: string | { public_id: string } ] | string | { public_id: string }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: status.url(args, options),
    method: 'get',
})

status.definition = {
    methods: ["get","head"],
    url: '/billing/payments/{payment}/status',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\BillingController::status
* @see app/Http/Controllers/BillingController.php:64
* @route '/billing/payments/{payment}/status'
*/
status.url = (args: { payment: string | { public_id: string } } | [payment: string | { public_id: string } ] | string | { public_id: string }, options?: RouteQueryOptions) => {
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

    return status.definition.url
            .replace('{payment}', parsedArgs.payment.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\BillingController::status
* @see app/Http/Controllers/BillingController.php:64
* @route '/billing/payments/{payment}/status'
*/
status.get = (args: { payment: string | { public_id: string } } | [payment: string | { public_id: string } ] | string | { public_id: string }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: status.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\BillingController::status
* @see app/Http/Controllers/BillingController.php:64
* @route '/billing/payments/{payment}/status'
*/
status.head = (args: { payment: string | { public_id: string } } | [payment: string | { public_id: string } ] | string | { public_id: string }, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: status.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\BillingController::status
* @see app/Http/Controllers/BillingController.php:64
* @route '/billing/payments/{payment}/status'
*/
const statusForm = (args: { payment: string | { public_id: string } } | [payment: string | { public_id: string } ] | string | { public_id: string }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: status.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\BillingController::status
* @see app/Http/Controllers/BillingController.php:64
* @route '/billing/payments/{payment}/status'
*/
statusForm.get = (args: { payment: string | { public_id: string } } | [payment: string | { public_id: string } ] | string | { public_id: string }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: status.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\BillingController::status
* @see app/Http/Controllers/BillingController.php:64
* @route '/billing/payments/{payment}/status'
*/
statusForm.head = (args: { payment: string | { public_id: string } } | [payment: string | { public_id: string } ] | string | { public_id: string }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: status.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

status.form = statusForm

const payments = {
    status: Object.assign(status, status),
}

export default payments