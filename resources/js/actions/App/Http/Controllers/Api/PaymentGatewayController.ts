import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Api\PaymentGatewayController::show
* @see app/Http/Controllers/Api/PaymentGatewayController.php:15
* @route '/api/mobile/v1/payment-gateway'
*/
const show1330738cec484c851354807dcbbb56c8 = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show1330738cec484c851354807dcbbb56c8.url(options),
    method: 'get',
})

show1330738cec484c851354807dcbbb56c8.definition = {
    methods: ["get","head"],
    url: '/api/mobile/v1/payment-gateway',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Api\PaymentGatewayController::show
* @see app/Http/Controllers/Api/PaymentGatewayController.php:15
* @route '/api/mobile/v1/payment-gateway'
*/
show1330738cec484c851354807dcbbb56c8.url = (options?: RouteQueryOptions) => {
    return show1330738cec484c851354807dcbbb56c8.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\PaymentGatewayController::show
* @see app/Http/Controllers/Api/PaymentGatewayController.php:15
* @route '/api/mobile/v1/payment-gateway'
*/
show1330738cec484c851354807dcbbb56c8.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show1330738cec484c851354807dcbbb56c8.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\PaymentGatewayController::show
* @see app/Http/Controllers/Api/PaymentGatewayController.php:15
* @route '/api/mobile/v1/payment-gateway'
*/
show1330738cec484c851354807dcbbb56c8.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: show1330738cec484c851354807dcbbb56c8.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Api\PaymentGatewayController::show
* @see app/Http/Controllers/Api/PaymentGatewayController.php:15
* @route '/api/mobile/v1/payment-gateway'
*/
const show1330738cec484c851354807dcbbb56c8Form = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show1330738cec484c851354807dcbbb56c8.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\PaymentGatewayController::show
* @see app/Http/Controllers/Api/PaymentGatewayController.php:15
* @route '/api/mobile/v1/payment-gateway'
*/
show1330738cec484c851354807dcbbb56c8Form.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show1330738cec484c851354807dcbbb56c8.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\PaymentGatewayController::show
* @see app/Http/Controllers/Api/PaymentGatewayController.php:15
* @route '/api/mobile/v1/payment-gateway'
*/
show1330738cec484c851354807dcbbb56c8Form.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show1330738cec484c851354807dcbbb56c8.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

show1330738cec484c851354807dcbbb56c8.form = show1330738cec484c851354807dcbbb56c8Form
/**
* @see \App\Http\Controllers\Api\PaymentGatewayController::show
* @see app/Http/Controllers/Api/PaymentGatewayController.php:15
* @route '/api/v1/payment-gateway'
*/
const showe8f2aed31a5d7b953514f5bfeae18909 = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: showe8f2aed31a5d7b953514f5bfeae18909.url(options),
    method: 'get',
})

showe8f2aed31a5d7b953514f5bfeae18909.definition = {
    methods: ["get","head"],
    url: '/api/v1/payment-gateway',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Api\PaymentGatewayController::show
* @see app/Http/Controllers/Api/PaymentGatewayController.php:15
* @route '/api/v1/payment-gateway'
*/
showe8f2aed31a5d7b953514f5bfeae18909.url = (options?: RouteQueryOptions) => {
    return showe8f2aed31a5d7b953514f5bfeae18909.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\PaymentGatewayController::show
* @see app/Http/Controllers/Api/PaymentGatewayController.php:15
* @route '/api/v1/payment-gateway'
*/
showe8f2aed31a5d7b953514f5bfeae18909.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: showe8f2aed31a5d7b953514f5bfeae18909.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\PaymentGatewayController::show
* @see app/Http/Controllers/Api/PaymentGatewayController.php:15
* @route '/api/v1/payment-gateway'
*/
showe8f2aed31a5d7b953514f5bfeae18909.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: showe8f2aed31a5d7b953514f5bfeae18909.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Api\PaymentGatewayController::show
* @see app/Http/Controllers/Api/PaymentGatewayController.php:15
* @route '/api/v1/payment-gateway'
*/
const showe8f2aed31a5d7b953514f5bfeae18909Form = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: showe8f2aed31a5d7b953514f5bfeae18909.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\PaymentGatewayController::show
* @see app/Http/Controllers/Api/PaymentGatewayController.php:15
* @route '/api/v1/payment-gateway'
*/
showe8f2aed31a5d7b953514f5bfeae18909Form.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: showe8f2aed31a5d7b953514f5bfeae18909.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\PaymentGatewayController::show
* @see app/Http/Controllers/Api/PaymentGatewayController.php:15
* @route '/api/v1/payment-gateway'
*/
showe8f2aed31a5d7b953514f5bfeae18909Form.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: showe8f2aed31a5d7b953514f5bfeae18909.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

showe8f2aed31a5d7b953514f5bfeae18909.form = showe8f2aed31a5d7b953514f5bfeae18909Form

/**
* Multiple routes resolve to \App\Http\Controllers\Api\PaymentGatewayController::show, so this export is a
* dictionary keyed by URI rather than a callable. Call a specific route with `show['<uri>'](...)`,
* or import the route by name from your generated `routes/` directory.
*/
export const show = {
    '/api/mobile/v1/payment-gateway': show1330738cec484c851354807dcbbb56c8,
    '/api/v1/payment-gateway': showe8f2aed31a5d7b953514f5bfeae18909,
}

/**
* @see \App\Http\Controllers\Api\PaymentGatewayController::update
* @see app/Http/Controllers/Api/PaymentGatewayController.php:20
* @route '/api/mobile/v1/payment-gateway'
*/
const update1330738cec484c851354807dcbbb56c8 = (options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: update1330738cec484c851354807dcbbb56c8.url(options),
    method: 'put',
})

update1330738cec484c851354807dcbbb56c8.definition = {
    methods: ["put"],
    url: '/api/mobile/v1/payment-gateway',
} satisfies RouteDefinition<["put"]>

/**
* @see \App\Http\Controllers\Api\PaymentGatewayController::update
* @see app/Http/Controllers/Api/PaymentGatewayController.php:20
* @route '/api/mobile/v1/payment-gateway'
*/
update1330738cec484c851354807dcbbb56c8.url = (options?: RouteQueryOptions) => {
    return update1330738cec484c851354807dcbbb56c8.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\PaymentGatewayController::update
* @see app/Http/Controllers/Api/PaymentGatewayController.php:20
* @route '/api/mobile/v1/payment-gateway'
*/
update1330738cec484c851354807dcbbb56c8.put = (options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: update1330738cec484c851354807dcbbb56c8.url(options),
    method: 'put',
})

/**
* @see \App\Http\Controllers\Api\PaymentGatewayController::update
* @see app/Http/Controllers/Api/PaymentGatewayController.php:20
* @route '/api/mobile/v1/payment-gateway'
*/
const update1330738cec484c851354807dcbbb56c8Form = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: update1330738cec484c851354807dcbbb56c8.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\PaymentGatewayController::update
* @see app/Http/Controllers/Api/PaymentGatewayController.php:20
* @route '/api/mobile/v1/payment-gateway'
*/
update1330738cec484c851354807dcbbb56c8Form.put = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: update1330738cec484c851354807dcbbb56c8.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

update1330738cec484c851354807dcbbb56c8.form = update1330738cec484c851354807dcbbb56c8Form
/**
* @see \App\Http\Controllers\Api\PaymentGatewayController::update
* @see app/Http/Controllers/Api/PaymentGatewayController.php:20
* @route '/api/v1/payment-gateway'
*/
const updatee8f2aed31a5d7b953514f5bfeae18909 = (options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: updatee8f2aed31a5d7b953514f5bfeae18909.url(options),
    method: 'put',
})

updatee8f2aed31a5d7b953514f5bfeae18909.definition = {
    methods: ["put"],
    url: '/api/v1/payment-gateway',
} satisfies RouteDefinition<["put"]>

/**
* @see \App\Http\Controllers\Api\PaymentGatewayController::update
* @see app/Http/Controllers/Api/PaymentGatewayController.php:20
* @route '/api/v1/payment-gateway'
*/
updatee8f2aed31a5d7b953514f5bfeae18909.url = (options?: RouteQueryOptions) => {
    return updatee8f2aed31a5d7b953514f5bfeae18909.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\PaymentGatewayController::update
* @see app/Http/Controllers/Api/PaymentGatewayController.php:20
* @route '/api/v1/payment-gateway'
*/
updatee8f2aed31a5d7b953514f5bfeae18909.put = (options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: updatee8f2aed31a5d7b953514f5bfeae18909.url(options),
    method: 'put',
})

/**
* @see \App\Http\Controllers\Api\PaymentGatewayController::update
* @see app/Http/Controllers/Api/PaymentGatewayController.php:20
* @route '/api/v1/payment-gateway'
*/
const updatee8f2aed31a5d7b953514f5bfeae18909Form = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: updatee8f2aed31a5d7b953514f5bfeae18909.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\PaymentGatewayController::update
* @see app/Http/Controllers/Api/PaymentGatewayController.php:20
* @route '/api/v1/payment-gateway'
*/
updatee8f2aed31a5d7b953514f5bfeae18909Form.put = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: updatee8f2aed31a5d7b953514f5bfeae18909.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

updatee8f2aed31a5d7b953514f5bfeae18909.form = updatee8f2aed31a5d7b953514f5bfeae18909Form

/**
* Multiple routes resolve to \App\Http\Controllers\Api\PaymentGatewayController::update, so this export is a
* dictionary keyed by URI rather than a callable. Call a specific route with `update['<uri>'](...)`,
* or import the route by name from your generated `routes/` directory.
*/
export const update = {
    '/api/mobile/v1/payment-gateway': update1330738cec484c851354807dcbbb56c8,
    '/api/v1/payment-gateway': updatee8f2aed31a5d7b953514f5bfeae18909,
}

/**
* @see \App\Http\Controllers\Api\PaymentGatewayController::destroy
* @see app/Http/Controllers/Api/PaymentGatewayController.php:63
* @route '/api/mobile/v1/payment-gateway'
*/
const destroy1330738cec484c851354807dcbbb56c8 = (options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy1330738cec484c851354807dcbbb56c8.url(options),
    method: 'delete',
})

destroy1330738cec484c851354807dcbbb56c8.definition = {
    methods: ["delete"],
    url: '/api/mobile/v1/payment-gateway',
} satisfies RouteDefinition<["delete"]>

/**
* @see \App\Http\Controllers\Api\PaymentGatewayController::destroy
* @see app/Http/Controllers/Api/PaymentGatewayController.php:63
* @route '/api/mobile/v1/payment-gateway'
*/
destroy1330738cec484c851354807dcbbb56c8.url = (options?: RouteQueryOptions) => {
    return destroy1330738cec484c851354807dcbbb56c8.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\PaymentGatewayController::destroy
* @see app/Http/Controllers/Api/PaymentGatewayController.php:63
* @route '/api/mobile/v1/payment-gateway'
*/
destroy1330738cec484c851354807dcbbb56c8.delete = (options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy1330738cec484c851354807dcbbb56c8.url(options),
    method: 'delete',
})

/**
* @see \App\Http\Controllers\Api\PaymentGatewayController::destroy
* @see app/Http/Controllers/Api/PaymentGatewayController.php:63
* @route '/api/mobile/v1/payment-gateway'
*/
const destroy1330738cec484c851354807dcbbb56c8Form = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroy1330738cec484c851354807dcbbb56c8.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\PaymentGatewayController::destroy
* @see app/Http/Controllers/Api/PaymentGatewayController.php:63
* @route '/api/mobile/v1/payment-gateway'
*/
destroy1330738cec484c851354807dcbbb56c8Form.delete = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroy1330738cec484c851354807dcbbb56c8.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

destroy1330738cec484c851354807dcbbb56c8.form = destroy1330738cec484c851354807dcbbb56c8Form
/**
* @see \App\Http\Controllers\Api\PaymentGatewayController::destroy
* @see app/Http/Controllers/Api/PaymentGatewayController.php:63
* @route '/api/v1/payment-gateway'
*/
const destroye8f2aed31a5d7b953514f5bfeae18909 = (options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroye8f2aed31a5d7b953514f5bfeae18909.url(options),
    method: 'delete',
})

destroye8f2aed31a5d7b953514f5bfeae18909.definition = {
    methods: ["delete"],
    url: '/api/v1/payment-gateway',
} satisfies RouteDefinition<["delete"]>

/**
* @see \App\Http\Controllers\Api\PaymentGatewayController::destroy
* @see app/Http/Controllers/Api/PaymentGatewayController.php:63
* @route '/api/v1/payment-gateway'
*/
destroye8f2aed31a5d7b953514f5bfeae18909.url = (options?: RouteQueryOptions) => {
    return destroye8f2aed31a5d7b953514f5bfeae18909.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\PaymentGatewayController::destroy
* @see app/Http/Controllers/Api/PaymentGatewayController.php:63
* @route '/api/v1/payment-gateway'
*/
destroye8f2aed31a5d7b953514f5bfeae18909.delete = (options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroye8f2aed31a5d7b953514f5bfeae18909.url(options),
    method: 'delete',
})

/**
* @see \App\Http\Controllers\Api\PaymentGatewayController::destroy
* @see app/Http/Controllers/Api/PaymentGatewayController.php:63
* @route '/api/v1/payment-gateway'
*/
const destroye8f2aed31a5d7b953514f5bfeae18909Form = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroye8f2aed31a5d7b953514f5bfeae18909.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\PaymentGatewayController::destroy
* @see app/Http/Controllers/Api/PaymentGatewayController.php:63
* @route '/api/v1/payment-gateway'
*/
destroye8f2aed31a5d7b953514f5bfeae18909Form.delete = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroye8f2aed31a5d7b953514f5bfeae18909.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

destroye8f2aed31a5d7b953514f5bfeae18909.form = destroye8f2aed31a5d7b953514f5bfeae18909Form

/**
* Multiple routes resolve to \App\Http\Controllers\Api\PaymentGatewayController::destroy, so this export is a
* dictionary keyed by URI rather than a callable. Call a specific route with `destroy['<uri>'](...)`,
* or import the route by name from your generated `routes/` directory.
*/
export const destroy = {
    '/api/mobile/v1/payment-gateway': destroy1330738cec484c851354807dcbbb56c8,
    '/api/v1/payment-gateway': destroye8f2aed31a5d7b953514f5bfeae18909,
}

const PaymentGatewayController = { show, update, destroy }

export default PaymentGatewayController