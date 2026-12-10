import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../wayfinder'
/**
* @see \App\Http\Controllers\PaymentPageController::show
* @see app/Http/Controllers/PaymentPageController.php:12
* @route '/payments/{paymentRequest}'
*/
export const show = (args: { paymentRequest: string | { public_token: string } } | [paymentRequest: string | { public_token: string } ] | string | { public_token: string }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

show.definition = {
    methods: ["get","head"],
    url: '/payments/{paymentRequest}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\PaymentPageController::show
* @see app/Http/Controllers/PaymentPageController.php:12
* @route '/payments/{paymentRequest}'
*/
show.url = (args: { paymentRequest: string | { public_token: string } } | [paymentRequest: string | { public_token: string } ] | string | { public_token: string }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { paymentRequest: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'public_token' in args) {
        args = { paymentRequest: args.public_token }
    }

    if (Array.isArray(args)) {
        args = {
            paymentRequest: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        paymentRequest: typeof args.paymentRequest === 'object'
        ? args.paymentRequest.public_token
        : args.paymentRequest,
    }

    return show.definition.url
            .replace('{paymentRequest}', parsedArgs.paymentRequest.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\PaymentPageController::show
* @see app/Http/Controllers/PaymentPageController.php:12
* @route '/payments/{paymentRequest}'
*/
show.get = (args: { paymentRequest: string | { public_token: string } } | [paymentRequest: string | { public_token: string } ] | string | { public_token: string }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\PaymentPageController::show
* @see app/Http/Controllers/PaymentPageController.php:12
* @route '/payments/{paymentRequest}'
*/
show.head = (args: { paymentRequest: string | { public_token: string } } | [paymentRequest: string | { public_token: string } ] | string | { public_token: string }, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: show.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\PaymentPageController::show
* @see app/Http/Controllers/PaymentPageController.php:12
* @route '/payments/{paymentRequest}'
*/
const showForm = (args: { paymentRequest: string | { public_token: string } } | [paymentRequest: string | { public_token: string } ] | string | { public_token: string }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\PaymentPageController::show
* @see app/Http/Controllers/PaymentPageController.php:12
* @route '/payments/{paymentRequest}'
*/
showForm.get = (args: { paymentRequest: string | { public_token: string } } | [paymentRequest: string | { public_token: string } ] | string | { public_token: string }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\PaymentPageController::show
* @see app/Http/Controllers/PaymentPageController.php:12
* @route '/payments/{paymentRequest}'
*/
showForm.head = (args: { paymentRequest: string | { public_token: string } } | [paymentRequest: string | { public_token: string } ] | string | { public_token: string }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

show.form = showForm

/**
* @see \App\Http\Controllers\PaymentPageController::manage
* @see app/Http/Controllers/PaymentPageController.php:21
* @route '/payments/manage/{paymentRequest}'
*/
export const manage = (args: { paymentRequest: string | { manage_token: string } } | [paymentRequest: string | { manage_token: string } ] | string | { manage_token: string }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: manage.url(args, options),
    method: 'get',
})

manage.definition = {
    methods: ["get","head"],
    url: '/payments/manage/{paymentRequest}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\PaymentPageController::manage
* @see app/Http/Controllers/PaymentPageController.php:21
* @route '/payments/manage/{paymentRequest}'
*/
manage.url = (args: { paymentRequest: string | { manage_token: string } } | [paymentRequest: string | { manage_token: string } ] | string | { manage_token: string }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { paymentRequest: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'manage_token' in args) {
        args = { paymentRequest: args.manage_token }
    }

    if (Array.isArray(args)) {
        args = {
            paymentRequest: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        paymentRequest: typeof args.paymentRequest === 'object'
        ? args.paymentRequest.manage_token
        : args.paymentRequest,
    }

    return manage.definition.url
            .replace('{paymentRequest}', parsedArgs.paymentRequest.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\PaymentPageController::manage
* @see app/Http/Controllers/PaymentPageController.php:21
* @route '/payments/manage/{paymentRequest}'
*/
manage.get = (args: { paymentRequest: string | { manage_token: string } } | [paymentRequest: string | { manage_token: string } ] | string | { manage_token: string }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: manage.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\PaymentPageController::manage
* @see app/Http/Controllers/PaymentPageController.php:21
* @route '/payments/manage/{paymentRequest}'
*/
manage.head = (args: { paymentRequest: string | { manage_token: string } } | [paymentRequest: string | { manage_token: string } ] | string | { manage_token: string }, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: manage.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\PaymentPageController::manage
* @see app/Http/Controllers/PaymentPageController.php:21
* @route '/payments/manage/{paymentRequest}'
*/
const manageForm = (args: { paymentRequest: string | { manage_token: string } } | [paymentRequest: string | { manage_token: string } ] | string | { manage_token: string }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: manage.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\PaymentPageController::manage
* @see app/Http/Controllers/PaymentPageController.php:21
* @route '/payments/manage/{paymentRequest}'
*/
manageForm.get = (args: { paymentRequest: string | { manage_token: string } } | [paymentRequest: string | { manage_token: string } ] | string | { manage_token: string }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: manage.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\PaymentPageController::manage
* @see app/Http/Controllers/PaymentPageController.php:21
* @route '/payments/manage/{paymentRequest}'
*/
manageForm.head = (args: { paymentRequest: string | { manage_token: string } } | [paymentRequest: string | { manage_token: string } ] | string | { manage_token: string }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: manage.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

manage.form = manageForm

const payments = {
    show: Object.assign(show, show),
    manage: Object.assign(manage, manage),
}

export default payments