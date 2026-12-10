import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../wayfinder'
/**
* @see \App\Http\Controllers\PaymentGatewayPageController::__invoke
* @see app/Http/Controllers/PaymentGatewayPageController.php:12
* @route '/settings/payment-gateway'
*/
export const edit = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: edit.url(options),
    method: 'get',
})

edit.definition = {
    methods: ["get","head"],
    url: '/settings/payment-gateway',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\PaymentGatewayPageController::__invoke
* @see app/Http/Controllers/PaymentGatewayPageController.php:12
* @route '/settings/payment-gateway'
*/
edit.url = (options?: RouteQueryOptions) => {
    return edit.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\PaymentGatewayPageController::__invoke
* @see app/Http/Controllers/PaymentGatewayPageController.php:12
* @route '/settings/payment-gateway'
*/
edit.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: edit.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\PaymentGatewayPageController::__invoke
* @see app/Http/Controllers/PaymentGatewayPageController.php:12
* @route '/settings/payment-gateway'
*/
edit.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: edit.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\PaymentGatewayPageController::__invoke
* @see app/Http/Controllers/PaymentGatewayPageController.php:12
* @route '/settings/payment-gateway'
*/
const editForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: edit.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\PaymentGatewayPageController::__invoke
* @see app/Http/Controllers/PaymentGatewayPageController.php:12
* @route '/settings/payment-gateway'
*/
editForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: edit.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\PaymentGatewayPageController::__invoke
* @see app/Http/Controllers/PaymentGatewayPageController.php:12
* @route '/settings/payment-gateway'
*/
editForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: edit.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

edit.form = editForm

const paymentGateway = {
    edit: Object.assign(edit, edit),
}

export default paymentGateway