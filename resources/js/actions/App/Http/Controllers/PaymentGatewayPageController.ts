import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\PaymentGatewayPageController::__invoke
* @see app/Http/Controllers/PaymentGatewayPageController.php:12
* @route '/settings/payment-gateway'
*/
const PaymentGatewayPageController = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: PaymentGatewayPageController.url(options),
    method: 'get',
})

PaymentGatewayPageController.definition = {
    methods: ["get","head"],
    url: '/settings/payment-gateway',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\PaymentGatewayPageController::__invoke
* @see app/Http/Controllers/PaymentGatewayPageController.php:12
* @route '/settings/payment-gateway'
*/
PaymentGatewayPageController.url = (options?: RouteQueryOptions) => {
    return PaymentGatewayPageController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\PaymentGatewayPageController::__invoke
* @see app/Http/Controllers/PaymentGatewayPageController.php:12
* @route '/settings/payment-gateway'
*/
PaymentGatewayPageController.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: PaymentGatewayPageController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\PaymentGatewayPageController::__invoke
* @see app/Http/Controllers/PaymentGatewayPageController.php:12
* @route '/settings/payment-gateway'
*/
PaymentGatewayPageController.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: PaymentGatewayPageController.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\PaymentGatewayPageController::__invoke
* @see app/Http/Controllers/PaymentGatewayPageController.php:12
* @route '/settings/payment-gateway'
*/
const PaymentGatewayPageControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: PaymentGatewayPageController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\PaymentGatewayPageController::__invoke
* @see app/Http/Controllers/PaymentGatewayPageController.php:12
* @route '/settings/payment-gateway'
*/
PaymentGatewayPageControllerForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: PaymentGatewayPageController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\PaymentGatewayPageController::__invoke
* @see app/Http/Controllers/PaymentGatewayPageController.php:12
* @route '/settings/payment-gateway'
*/
PaymentGatewayPageControllerForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: PaymentGatewayPageController.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

PaymentGatewayPageController.form = PaymentGatewayPageControllerForm

export default PaymentGatewayPageController