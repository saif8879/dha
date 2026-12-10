import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Api\CustomerController::index
* @see app/Http/Controllers/Api/CustomerController.php:12
* @route '/api/mobile/customers'
*/
const index7858cdcb877d1289a985fe49dc354b31 = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index7858cdcb877d1289a985fe49dc354b31.url(options),
    method: 'get',
})

index7858cdcb877d1289a985fe49dc354b31.definition = {
    methods: ["get","head"],
    url: '/api/mobile/customers',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Api\CustomerController::index
* @see app/Http/Controllers/Api/CustomerController.php:12
* @route '/api/mobile/customers'
*/
index7858cdcb877d1289a985fe49dc354b31.url = (options?: RouteQueryOptions) => {
    return index7858cdcb877d1289a985fe49dc354b31.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\CustomerController::index
* @see app/Http/Controllers/Api/CustomerController.php:12
* @route '/api/mobile/customers'
*/
index7858cdcb877d1289a985fe49dc354b31.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index7858cdcb877d1289a985fe49dc354b31.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\CustomerController::index
* @see app/Http/Controllers/Api/CustomerController.php:12
* @route '/api/mobile/customers'
*/
index7858cdcb877d1289a985fe49dc354b31.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index7858cdcb877d1289a985fe49dc354b31.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Api\CustomerController::index
* @see app/Http/Controllers/Api/CustomerController.php:12
* @route '/api/mobile/customers'
*/
const index7858cdcb877d1289a985fe49dc354b31Form = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index7858cdcb877d1289a985fe49dc354b31.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\CustomerController::index
* @see app/Http/Controllers/Api/CustomerController.php:12
* @route '/api/mobile/customers'
*/
index7858cdcb877d1289a985fe49dc354b31Form.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index7858cdcb877d1289a985fe49dc354b31.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\CustomerController::index
* @see app/Http/Controllers/Api/CustomerController.php:12
* @route '/api/mobile/customers'
*/
index7858cdcb877d1289a985fe49dc354b31Form.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index7858cdcb877d1289a985fe49dc354b31.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

index7858cdcb877d1289a985fe49dc354b31.form = index7858cdcb877d1289a985fe49dc354b31Form
/**
* @see \App\Http\Controllers\Api\CustomerController::index
* @see app/Http/Controllers/Api/CustomerController.php:12
* @route '/api/customers'
*/
const index81651d543b93e917304afa9c63ad2d60 = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index81651d543b93e917304afa9c63ad2d60.url(options),
    method: 'get',
})

index81651d543b93e917304afa9c63ad2d60.definition = {
    methods: ["get","head"],
    url: '/api/customers',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Api\CustomerController::index
* @see app/Http/Controllers/Api/CustomerController.php:12
* @route '/api/customers'
*/
index81651d543b93e917304afa9c63ad2d60.url = (options?: RouteQueryOptions) => {
    return index81651d543b93e917304afa9c63ad2d60.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\CustomerController::index
* @see app/Http/Controllers/Api/CustomerController.php:12
* @route '/api/customers'
*/
index81651d543b93e917304afa9c63ad2d60.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index81651d543b93e917304afa9c63ad2d60.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\CustomerController::index
* @see app/Http/Controllers/Api/CustomerController.php:12
* @route '/api/customers'
*/
index81651d543b93e917304afa9c63ad2d60.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index81651d543b93e917304afa9c63ad2d60.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Api\CustomerController::index
* @see app/Http/Controllers/Api/CustomerController.php:12
* @route '/api/customers'
*/
const index81651d543b93e917304afa9c63ad2d60Form = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index81651d543b93e917304afa9c63ad2d60.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\CustomerController::index
* @see app/Http/Controllers/Api/CustomerController.php:12
* @route '/api/customers'
*/
index81651d543b93e917304afa9c63ad2d60Form.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index81651d543b93e917304afa9c63ad2d60.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\CustomerController::index
* @see app/Http/Controllers/Api/CustomerController.php:12
* @route '/api/customers'
*/
index81651d543b93e917304afa9c63ad2d60Form.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index81651d543b93e917304afa9c63ad2d60.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

index81651d543b93e917304afa9c63ad2d60.form = index81651d543b93e917304afa9c63ad2d60Form

/**
* Multiple routes resolve to \App\Http\Controllers\Api\CustomerController::index, so this export is a
* dictionary keyed by URI rather than a callable. Call a specific route with `index['<uri>'](...)`,
* or import the route by name from your generated `routes/` directory.
*/
export const index = {
    '/api/mobile/customers': index7858cdcb877d1289a985fe49dc354b31,
    '/api/customers': index81651d543b93e917304afa9c63ad2d60,
}

/**
* @see \App\Http\Controllers\Api\CustomerController::update
* @see app/Http/Controllers/Api/CustomerController.php:40
* @route '/api/mobile/customers/{customer}'
*/
const update3521ad62a944026819ac733560cade0b = (args: { customer: number | { id: number } } | [customer: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: update3521ad62a944026819ac733560cade0b.url(args, options),
    method: 'put',
})

update3521ad62a944026819ac733560cade0b.definition = {
    methods: ["put"],
    url: '/api/mobile/customers/{customer}',
} satisfies RouteDefinition<["put"]>

/**
* @see \App\Http\Controllers\Api\CustomerController::update
* @see app/Http/Controllers/Api/CustomerController.php:40
* @route '/api/mobile/customers/{customer}'
*/
update3521ad62a944026819ac733560cade0b.url = (args: { customer: number | { id: number } } | [customer: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { customer: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { customer: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            customer: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        customer: typeof args.customer === 'object'
        ? args.customer.id
        : args.customer,
    }

    return update3521ad62a944026819ac733560cade0b.definition.url
            .replace('{customer}', parsedArgs.customer.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\CustomerController::update
* @see app/Http/Controllers/Api/CustomerController.php:40
* @route '/api/mobile/customers/{customer}'
*/
update3521ad62a944026819ac733560cade0b.put = (args: { customer: number | { id: number } } | [customer: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: update3521ad62a944026819ac733560cade0b.url(args, options),
    method: 'put',
})

/**
* @see \App\Http\Controllers\Api\CustomerController::update
* @see app/Http/Controllers/Api/CustomerController.php:40
* @route '/api/mobile/customers/{customer}'
*/
const update3521ad62a944026819ac733560cade0bForm = (args: { customer: number | { id: number } } | [customer: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: update3521ad62a944026819ac733560cade0b.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\CustomerController::update
* @see app/Http/Controllers/Api/CustomerController.php:40
* @route '/api/mobile/customers/{customer}'
*/
update3521ad62a944026819ac733560cade0bForm.put = (args: { customer: number | { id: number } } | [customer: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: update3521ad62a944026819ac733560cade0b.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

update3521ad62a944026819ac733560cade0b.form = update3521ad62a944026819ac733560cade0bForm
/**
* @see \App\Http\Controllers\Api\CustomerController::update
* @see app/Http/Controllers/Api/CustomerController.php:40
* @route '/api/customers/{customer}'
*/
const update7bc02b0eb554654e3272d3b0fa4313af = (args: { customer: number | { id: number } } | [customer: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: update7bc02b0eb554654e3272d3b0fa4313af.url(args, options),
    method: 'put',
})

update7bc02b0eb554654e3272d3b0fa4313af.definition = {
    methods: ["put"],
    url: '/api/customers/{customer}',
} satisfies RouteDefinition<["put"]>

/**
* @see \App\Http\Controllers\Api\CustomerController::update
* @see app/Http/Controllers/Api/CustomerController.php:40
* @route '/api/customers/{customer}'
*/
update7bc02b0eb554654e3272d3b0fa4313af.url = (args: { customer: number | { id: number } } | [customer: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { customer: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { customer: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            customer: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        customer: typeof args.customer === 'object'
        ? args.customer.id
        : args.customer,
    }

    return update7bc02b0eb554654e3272d3b0fa4313af.definition.url
            .replace('{customer}', parsedArgs.customer.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\CustomerController::update
* @see app/Http/Controllers/Api/CustomerController.php:40
* @route '/api/customers/{customer}'
*/
update7bc02b0eb554654e3272d3b0fa4313af.put = (args: { customer: number | { id: number } } | [customer: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: update7bc02b0eb554654e3272d3b0fa4313af.url(args, options),
    method: 'put',
})

/**
* @see \App\Http\Controllers\Api\CustomerController::update
* @see app/Http/Controllers/Api/CustomerController.php:40
* @route '/api/customers/{customer}'
*/
const update7bc02b0eb554654e3272d3b0fa4313afForm = (args: { customer: number | { id: number } } | [customer: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: update7bc02b0eb554654e3272d3b0fa4313af.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\CustomerController::update
* @see app/Http/Controllers/Api/CustomerController.php:40
* @route '/api/customers/{customer}'
*/
update7bc02b0eb554654e3272d3b0fa4313afForm.put = (args: { customer: number | { id: number } } | [customer: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: update7bc02b0eb554654e3272d3b0fa4313af.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

update7bc02b0eb554654e3272d3b0fa4313af.form = update7bc02b0eb554654e3272d3b0fa4313afForm

/**
* Multiple routes resolve to \App\Http\Controllers\Api\CustomerController::update, so this export is a
* dictionary keyed by URI rather than a callable. Call a specific route with `update['<uri>'](...)`,
* or import the route by name from your generated `routes/` directory.
*/
export const update = {
    '/api/mobile/customers/{customer}': update3521ad62a944026819ac733560cade0b,
    '/api/customers/{customer}': update7bc02b0eb554654e3272d3b0fa4313af,
}

/**
* @see \App\Http\Controllers\Api\CustomerController::messages
* @see app/Http/Controllers/Api/CustomerController.php:28
* @route '/api/mobile/customers/{customer}/messages'
*/
const messages81deb803fac9bb500900ade212547776 = (args: { customer: number | { id: number } } | [customer: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: messages81deb803fac9bb500900ade212547776.url(args, options),
    method: 'get',
})

messages81deb803fac9bb500900ade212547776.definition = {
    methods: ["get","head"],
    url: '/api/mobile/customers/{customer}/messages',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Api\CustomerController::messages
* @see app/Http/Controllers/Api/CustomerController.php:28
* @route '/api/mobile/customers/{customer}/messages'
*/
messages81deb803fac9bb500900ade212547776.url = (args: { customer: number | { id: number } } | [customer: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { customer: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { customer: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            customer: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        customer: typeof args.customer === 'object'
        ? args.customer.id
        : args.customer,
    }

    return messages81deb803fac9bb500900ade212547776.definition.url
            .replace('{customer}', parsedArgs.customer.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\CustomerController::messages
* @see app/Http/Controllers/Api/CustomerController.php:28
* @route '/api/mobile/customers/{customer}/messages'
*/
messages81deb803fac9bb500900ade212547776.get = (args: { customer: number | { id: number } } | [customer: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: messages81deb803fac9bb500900ade212547776.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\CustomerController::messages
* @see app/Http/Controllers/Api/CustomerController.php:28
* @route '/api/mobile/customers/{customer}/messages'
*/
messages81deb803fac9bb500900ade212547776.head = (args: { customer: number | { id: number } } | [customer: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: messages81deb803fac9bb500900ade212547776.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Api\CustomerController::messages
* @see app/Http/Controllers/Api/CustomerController.php:28
* @route '/api/mobile/customers/{customer}/messages'
*/
const messages81deb803fac9bb500900ade212547776Form = (args: { customer: number | { id: number } } | [customer: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: messages81deb803fac9bb500900ade212547776.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\CustomerController::messages
* @see app/Http/Controllers/Api/CustomerController.php:28
* @route '/api/mobile/customers/{customer}/messages'
*/
messages81deb803fac9bb500900ade212547776Form.get = (args: { customer: number | { id: number } } | [customer: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: messages81deb803fac9bb500900ade212547776.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\CustomerController::messages
* @see app/Http/Controllers/Api/CustomerController.php:28
* @route '/api/mobile/customers/{customer}/messages'
*/
messages81deb803fac9bb500900ade212547776Form.head = (args: { customer: number | { id: number } } | [customer: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: messages81deb803fac9bb500900ade212547776.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

messages81deb803fac9bb500900ade212547776.form = messages81deb803fac9bb500900ade212547776Form
/**
* @see \App\Http\Controllers\Api\CustomerController::messages
* @see app/Http/Controllers/Api/CustomerController.php:28
* @route '/api/customers/{customer}/messages'
*/
const messagesac70eaf7864feeb9b048cc8dd2ab45be = (args: { customer: number | { id: number } } | [customer: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: messagesac70eaf7864feeb9b048cc8dd2ab45be.url(args, options),
    method: 'get',
})

messagesac70eaf7864feeb9b048cc8dd2ab45be.definition = {
    methods: ["get","head"],
    url: '/api/customers/{customer}/messages',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Api\CustomerController::messages
* @see app/Http/Controllers/Api/CustomerController.php:28
* @route '/api/customers/{customer}/messages'
*/
messagesac70eaf7864feeb9b048cc8dd2ab45be.url = (args: { customer: number | { id: number } } | [customer: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { customer: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { customer: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            customer: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        customer: typeof args.customer === 'object'
        ? args.customer.id
        : args.customer,
    }

    return messagesac70eaf7864feeb9b048cc8dd2ab45be.definition.url
            .replace('{customer}', parsedArgs.customer.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\CustomerController::messages
* @see app/Http/Controllers/Api/CustomerController.php:28
* @route '/api/customers/{customer}/messages'
*/
messagesac70eaf7864feeb9b048cc8dd2ab45be.get = (args: { customer: number | { id: number } } | [customer: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: messagesac70eaf7864feeb9b048cc8dd2ab45be.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\CustomerController::messages
* @see app/Http/Controllers/Api/CustomerController.php:28
* @route '/api/customers/{customer}/messages'
*/
messagesac70eaf7864feeb9b048cc8dd2ab45be.head = (args: { customer: number | { id: number } } | [customer: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: messagesac70eaf7864feeb9b048cc8dd2ab45be.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Api\CustomerController::messages
* @see app/Http/Controllers/Api/CustomerController.php:28
* @route '/api/customers/{customer}/messages'
*/
const messagesac70eaf7864feeb9b048cc8dd2ab45beForm = (args: { customer: number | { id: number } } | [customer: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: messagesac70eaf7864feeb9b048cc8dd2ab45be.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\CustomerController::messages
* @see app/Http/Controllers/Api/CustomerController.php:28
* @route '/api/customers/{customer}/messages'
*/
messagesac70eaf7864feeb9b048cc8dd2ab45beForm.get = (args: { customer: number | { id: number } } | [customer: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: messagesac70eaf7864feeb9b048cc8dd2ab45be.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\CustomerController::messages
* @see app/Http/Controllers/Api/CustomerController.php:28
* @route '/api/customers/{customer}/messages'
*/
messagesac70eaf7864feeb9b048cc8dd2ab45beForm.head = (args: { customer: number | { id: number } } | [customer: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: messagesac70eaf7864feeb9b048cc8dd2ab45be.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

messagesac70eaf7864feeb9b048cc8dd2ab45be.form = messagesac70eaf7864feeb9b048cc8dd2ab45beForm

/**
* Multiple routes resolve to \App\Http\Controllers\Api\CustomerController::messages, so this export is a
* dictionary keyed by URI rather than a callable. Call a specific route with `messages['<uri>'](...)`,
* or import the route by name from your generated `routes/` directory.
*/
export const messages = {
    '/api/mobile/customers/{customer}/messages': messages81deb803fac9bb500900ade212547776,
    '/api/customers/{customer}/messages': messagesac70eaf7864feeb9b048cc8dd2ab45be,
}

const CustomerController = { index, update, messages }

export default CustomerController