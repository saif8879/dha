import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Api\CustomerOrderController::store
* @see app/Http/Controllers/Api/CustomerOrderController.php:15
* @route '/api/mobile/customer-orders'
*/
const store6b411a39e80db8938dfa54579a918db7 = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store6b411a39e80db8938dfa54579a918db7.url(options),
    method: 'post',
})

store6b411a39e80db8938dfa54579a918db7.definition = {
    methods: ["post"],
    url: '/api/mobile/customer-orders',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\CustomerOrderController::store
* @see app/Http/Controllers/Api/CustomerOrderController.php:15
* @route '/api/mobile/customer-orders'
*/
store6b411a39e80db8938dfa54579a918db7.url = (options?: RouteQueryOptions) => {
    return store6b411a39e80db8938dfa54579a918db7.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\CustomerOrderController::store
* @see app/Http/Controllers/Api/CustomerOrderController.php:15
* @route '/api/mobile/customer-orders'
*/
store6b411a39e80db8938dfa54579a918db7.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store6b411a39e80db8938dfa54579a918db7.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\CustomerOrderController::store
* @see app/Http/Controllers/Api/CustomerOrderController.php:15
* @route '/api/mobile/customer-orders'
*/
const store6b411a39e80db8938dfa54579a918db7Form = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store6b411a39e80db8938dfa54579a918db7.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\CustomerOrderController::store
* @see app/Http/Controllers/Api/CustomerOrderController.php:15
* @route '/api/mobile/customer-orders'
*/
store6b411a39e80db8938dfa54579a918db7Form.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store6b411a39e80db8938dfa54579a918db7.url(options),
    method: 'post',
})

store6b411a39e80db8938dfa54579a918db7.form = store6b411a39e80db8938dfa54579a918db7Form
/**
* @see \App\Http\Controllers\Api\CustomerOrderController::store
* @see app/Http/Controllers/Api/CustomerOrderController.php:15
* @route '/api/customer-orders'
*/
const store9773260e956e35d3b0100a9312f459c2 = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store9773260e956e35d3b0100a9312f459c2.url(options),
    method: 'post',
})

store9773260e956e35d3b0100a9312f459c2.definition = {
    methods: ["post"],
    url: '/api/customer-orders',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\CustomerOrderController::store
* @see app/Http/Controllers/Api/CustomerOrderController.php:15
* @route '/api/customer-orders'
*/
store9773260e956e35d3b0100a9312f459c2.url = (options?: RouteQueryOptions) => {
    return store9773260e956e35d3b0100a9312f459c2.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\CustomerOrderController::store
* @see app/Http/Controllers/Api/CustomerOrderController.php:15
* @route '/api/customer-orders'
*/
store9773260e956e35d3b0100a9312f459c2.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store9773260e956e35d3b0100a9312f459c2.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\CustomerOrderController::store
* @see app/Http/Controllers/Api/CustomerOrderController.php:15
* @route '/api/customer-orders'
*/
const store9773260e956e35d3b0100a9312f459c2Form = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store9773260e956e35d3b0100a9312f459c2.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\CustomerOrderController::store
* @see app/Http/Controllers/Api/CustomerOrderController.php:15
* @route '/api/customer-orders'
*/
store9773260e956e35d3b0100a9312f459c2Form.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store9773260e956e35d3b0100a9312f459c2.url(options),
    method: 'post',
})

store9773260e956e35d3b0100a9312f459c2.form = store9773260e956e35d3b0100a9312f459c2Form

/**
* Multiple routes resolve to \App\Http\Controllers\Api\CustomerOrderController::store, so this export is a
* dictionary keyed by URI rather than a callable. Call a specific route with `store['<uri>'](...)`,
* or import the route by name from your generated `routes/` directory.
*/
export const store = {
    '/api/mobile/customer-orders': store6b411a39e80db8938dfa54579a918db7,
    '/api/customer-orders': store9773260e956e35d3b0100a9312f459c2,
}

/**
* @see \App\Http\Controllers\Api\CustomerOrderController::update
* @see app/Http/Controllers/Api/CustomerOrderController.php:24
* @route '/api/mobile/customer-orders/{customerOrder}'
*/
const updated75d484fd15fbe47e4821eacdc30d355 = (args: { customerOrder: number | { id: number } } | [customerOrder: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: updated75d484fd15fbe47e4821eacdc30d355.url(args, options),
    method: 'put',
})

updated75d484fd15fbe47e4821eacdc30d355.definition = {
    methods: ["put"],
    url: '/api/mobile/customer-orders/{customerOrder}',
} satisfies RouteDefinition<["put"]>

/**
* @see \App\Http\Controllers\Api\CustomerOrderController::update
* @see app/Http/Controllers/Api/CustomerOrderController.php:24
* @route '/api/mobile/customer-orders/{customerOrder}'
*/
updated75d484fd15fbe47e4821eacdc30d355.url = (args: { customerOrder: number | { id: number } } | [customerOrder: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { customerOrder: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { customerOrder: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            customerOrder: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        customerOrder: typeof args.customerOrder === 'object'
        ? args.customerOrder.id
        : args.customerOrder,
    }

    return updated75d484fd15fbe47e4821eacdc30d355.definition.url
            .replace('{customerOrder}', parsedArgs.customerOrder.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\CustomerOrderController::update
* @see app/Http/Controllers/Api/CustomerOrderController.php:24
* @route '/api/mobile/customer-orders/{customerOrder}'
*/
updated75d484fd15fbe47e4821eacdc30d355.put = (args: { customerOrder: number | { id: number } } | [customerOrder: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: updated75d484fd15fbe47e4821eacdc30d355.url(args, options),
    method: 'put',
})

/**
* @see \App\Http\Controllers\Api\CustomerOrderController::update
* @see app/Http/Controllers/Api/CustomerOrderController.php:24
* @route '/api/mobile/customer-orders/{customerOrder}'
*/
const updated75d484fd15fbe47e4821eacdc30d355Form = (args: { customerOrder: number | { id: number } } | [customerOrder: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: updated75d484fd15fbe47e4821eacdc30d355.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\CustomerOrderController::update
* @see app/Http/Controllers/Api/CustomerOrderController.php:24
* @route '/api/mobile/customer-orders/{customerOrder}'
*/
updated75d484fd15fbe47e4821eacdc30d355Form.put = (args: { customerOrder: number | { id: number } } | [customerOrder: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: updated75d484fd15fbe47e4821eacdc30d355.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

updated75d484fd15fbe47e4821eacdc30d355.form = updated75d484fd15fbe47e4821eacdc30d355Form
/**
* @see \App\Http\Controllers\Api\CustomerOrderController::update
* @see app/Http/Controllers/Api/CustomerOrderController.php:24
* @route '/api/customer-orders/{customerOrder}'
*/
const update32aec74662e406d5eddb49a7d8d7bf60 = (args: { customerOrder: number | { id: number } } | [customerOrder: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: update32aec74662e406d5eddb49a7d8d7bf60.url(args, options),
    method: 'put',
})

update32aec74662e406d5eddb49a7d8d7bf60.definition = {
    methods: ["put"],
    url: '/api/customer-orders/{customerOrder}',
} satisfies RouteDefinition<["put"]>

/**
* @see \App\Http\Controllers\Api\CustomerOrderController::update
* @see app/Http/Controllers/Api/CustomerOrderController.php:24
* @route '/api/customer-orders/{customerOrder}'
*/
update32aec74662e406d5eddb49a7d8d7bf60.url = (args: { customerOrder: number | { id: number } } | [customerOrder: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { customerOrder: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { customerOrder: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            customerOrder: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        customerOrder: typeof args.customerOrder === 'object'
        ? args.customerOrder.id
        : args.customerOrder,
    }

    return update32aec74662e406d5eddb49a7d8d7bf60.definition.url
            .replace('{customerOrder}', parsedArgs.customerOrder.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\CustomerOrderController::update
* @see app/Http/Controllers/Api/CustomerOrderController.php:24
* @route '/api/customer-orders/{customerOrder}'
*/
update32aec74662e406d5eddb49a7d8d7bf60.put = (args: { customerOrder: number | { id: number } } | [customerOrder: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: update32aec74662e406d5eddb49a7d8d7bf60.url(args, options),
    method: 'put',
})

/**
* @see \App\Http\Controllers\Api\CustomerOrderController::update
* @see app/Http/Controllers/Api/CustomerOrderController.php:24
* @route '/api/customer-orders/{customerOrder}'
*/
const update32aec74662e406d5eddb49a7d8d7bf60Form = (args: { customerOrder: number | { id: number } } | [customerOrder: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: update32aec74662e406d5eddb49a7d8d7bf60.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\CustomerOrderController::update
* @see app/Http/Controllers/Api/CustomerOrderController.php:24
* @route '/api/customer-orders/{customerOrder}'
*/
update32aec74662e406d5eddb49a7d8d7bf60Form.put = (args: { customerOrder: number | { id: number } } | [customerOrder: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: update32aec74662e406d5eddb49a7d8d7bf60.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

update32aec74662e406d5eddb49a7d8d7bf60.form = update32aec74662e406d5eddb49a7d8d7bf60Form

/**
* Multiple routes resolve to \App\Http\Controllers\Api\CustomerOrderController::update, so this export is a
* dictionary keyed by URI rather than a callable. Call a specific route with `update['<uri>'](...)`,
* or import the route by name from your generated `routes/` directory.
*/
export const update = {
    '/api/mobile/customer-orders/{customerOrder}': updated75d484fd15fbe47e4821eacdc30d355,
    '/api/customer-orders/{customerOrder}': update32aec74662e406d5eddb49a7d8d7bf60,
}

/**
* @see \App\Http\Controllers\Api\CustomerOrderController::destroy
* @see app/Http/Controllers/Api/CustomerOrderController.php:42
* @route '/api/mobile/customer-orders/{customerOrder}'
*/
const destroyd75d484fd15fbe47e4821eacdc30d355 = (args: { customerOrder: number | { id: number } } | [customerOrder: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroyd75d484fd15fbe47e4821eacdc30d355.url(args, options),
    method: 'delete',
})

destroyd75d484fd15fbe47e4821eacdc30d355.definition = {
    methods: ["delete"],
    url: '/api/mobile/customer-orders/{customerOrder}',
} satisfies RouteDefinition<["delete"]>

/**
* @see \App\Http\Controllers\Api\CustomerOrderController::destroy
* @see app/Http/Controllers/Api/CustomerOrderController.php:42
* @route '/api/mobile/customer-orders/{customerOrder}'
*/
destroyd75d484fd15fbe47e4821eacdc30d355.url = (args: { customerOrder: number | { id: number } } | [customerOrder: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { customerOrder: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { customerOrder: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            customerOrder: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        customerOrder: typeof args.customerOrder === 'object'
        ? args.customerOrder.id
        : args.customerOrder,
    }

    return destroyd75d484fd15fbe47e4821eacdc30d355.definition.url
            .replace('{customerOrder}', parsedArgs.customerOrder.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\CustomerOrderController::destroy
* @see app/Http/Controllers/Api/CustomerOrderController.php:42
* @route '/api/mobile/customer-orders/{customerOrder}'
*/
destroyd75d484fd15fbe47e4821eacdc30d355.delete = (args: { customerOrder: number | { id: number } } | [customerOrder: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroyd75d484fd15fbe47e4821eacdc30d355.url(args, options),
    method: 'delete',
})

/**
* @see \App\Http\Controllers\Api\CustomerOrderController::destroy
* @see app/Http/Controllers/Api/CustomerOrderController.php:42
* @route '/api/mobile/customer-orders/{customerOrder}'
*/
const destroyd75d484fd15fbe47e4821eacdc30d355Form = (args: { customerOrder: number | { id: number } } | [customerOrder: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroyd75d484fd15fbe47e4821eacdc30d355.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\CustomerOrderController::destroy
* @see app/Http/Controllers/Api/CustomerOrderController.php:42
* @route '/api/mobile/customer-orders/{customerOrder}'
*/
destroyd75d484fd15fbe47e4821eacdc30d355Form.delete = (args: { customerOrder: number | { id: number } } | [customerOrder: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroyd75d484fd15fbe47e4821eacdc30d355.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

destroyd75d484fd15fbe47e4821eacdc30d355.form = destroyd75d484fd15fbe47e4821eacdc30d355Form
/**
* @see \App\Http\Controllers\Api\CustomerOrderController::destroy
* @see app/Http/Controllers/Api/CustomerOrderController.php:42
* @route '/api/customer-orders/{customerOrder}'
*/
const destroy32aec74662e406d5eddb49a7d8d7bf60 = (args: { customerOrder: number | { id: number } } | [customerOrder: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy32aec74662e406d5eddb49a7d8d7bf60.url(args, options),
    method: 'delete',
})

destroy32aec74662e406d5eddb49a7d8d7bf60.definition = {
    methods: ["delete"],
    url: '/api/customer-orders/{customerOrder}',
} satisfies RouteDefinition<["delete"]>

/**
* @see \App\Http\Controllers\Api\CustomerOrderController::destroy
* @see app/Http/Controllers/Api/CustomerOrderController.php:42
* @route '/api/customer-orders/{customerOrder}'
*/
destroy32aec74662e406d5eddb49a7d8d7bf60.url = (args: { customerOrder: number | { id: number } } | [customerOrder: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { customerOrder: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { customerOrder: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            customerOrder: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        customerOrder: typeof args.customerOrder === 'object'
        ? args.customerOrder.id
        : args.customerOrder,
    }

    return destroy32aec74662e406d5eddb49a7d8d7bf60.definition.url
            .replace('{customerOrder}', parsedArgs.customerOrder.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\CustomerOrderController::destroy
* @see app/Http/Controllers/Api/CustomerOrderController.php:42
* @route '/api/customer-orders/{customerOrder}'
*/
destroy32aec74662e406d5eddb49a7d8d7bf60.delete = (args: { customerOrder: number | { id: number } } | [customerOrder: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy32aec74662e406d5eddb49a7d8d7bf60.url(args, options),
    method: 'delete',
})

/**
* @see \App\Http\Controllers\Api\CustomerOrderController::destroy
* @see app/Http/Controllers/Api/CustomerOrderController.php:42
* @route '/api/customer-orders/{customerOrder}'
*/
const destroy32aec74662e406d5eddb49a7d8d7bf60Form = (args: { customerOrder: number | { id: number } } | [customerOrder: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroy32aec74662e406d5eddb49a7d8d7bf60.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\CustomerOrderController::destroy
* @see app/Http/Controllers/Api/CustomerOrderController.php:42
* @route '/api/customer-orders/{customerOrder}'
*/
destroy32aec74662e406d5eddb49a7d8d7bf60Form.delete = (args: { customerOrder: number | { id: number } } | [customerOrder: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroy32aec74662e406d5eddb49a7d8d7bf60.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

destroy32aec74662e406d5eddb49a7d8d7bf60.form = destroy32aec74662e406d5eddb49a7d8d7bf60Form

/**
* Multiple routes resolve to \App\Http\Controllers\Api\CustomerOrderController::destroy, so this export is a
* dictionary keyed by URI rather than a callable. Call a specific route with `destroy['<uri>'](...)`,
* or import the route by name from your generated `routes/` directory.
*/
export const destroy = {
    '/api/mobile/customer-orders/{customerOrder}': destroyd75d484fd15fbe47e4821eacdc30d355,
    '/api/customer-orders/{customerOrder}': destroy32aec74662e406d5eddb49a7d8d7bf60,
}

const CustomerOrderController = { store, update, destroy }

export default CustomerOrderController