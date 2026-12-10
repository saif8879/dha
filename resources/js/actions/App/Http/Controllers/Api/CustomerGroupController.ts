import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Api\CustomerGroupController::index
* @see app/Http/Controllers/Api/CustomerGroupController.php:14
* @route '/api/mobile/customer-groups'
*/
const index3da62dfbf72365abccd99c8be2fa25bc = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index3da62dfbf72365abccd99c8be2fa25bc.url(options),
    method: 'get',
})

index3da62dfbf72365abccd99c8be2fa25bc.definition = {
    methods: ["get","head"],
    url: '/api/mobile/customer-groups',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Api\CustomerGroupController::index
* @see app/Http/Controllers/Api/CustomerGroupController.php:14
* @route '/api/mobile/customer-groups'
*/
index3da62dfbf72365abccd99c8be2fa25bc.url = (options?: RouteQueryOptions) => {
    return index3da62dfbf72365abccd99c8be2fa25bc.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\CustomerGroupController::index
* @see app/Http/Controllers/Api/CustomerGroupController.php:14
* @route '/api/mobile/customer-groups'
*/
index3da62dfbf72365abccd99c8be2fa25bc.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index3da62dfbf72365abccd99c8be2fa25bc.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\CustomerGroupController::index
* @see app/Http/Controllers/Api/CustomerGroupController.php:14
* @route '/api/mobile/customer-groups'
*/
index3da62dfbf72365abccd99c8be2fa25bc.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index3da62dfbf72365abccd99c8be2fa25bc.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Api\CustomerGroupController::index
* @see app/Http/Controllers/Api/CustomerGroupController.php:14
* @route '/api/mobile/customer-groups'
*/
const index3da62dfbf72365abccd99c8be2fa25bcForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index3da62dfbf72365abccd99c8be2fa25bc.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\CustomerGroupController::index
* @see app/Http/Controllers/Api/CustomerGroupController.php:14
* @route '/api/mobile/customer-groups'
*/
index3da62dfbf72365abccd99c8be2fa25bcForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index3da62dfbf72365abccd99c8be2fa25bc.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\CustomerGroupController::index
* @see app/Http/Controllers/Api/CustomerGroupController.php:14
* @route '/api/mobile/customer-groups'
*/
index3da62dfbf72365abccd99c8be2fa25bcForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index3da62dfbf72365abccd99c8be2fa25bc.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

index3da62dfbf72365abccd99c8be2fa25bc.form = index3da62dfbf72365abccd99c8be2fa25bcForm
/**
* @see \App\Http\Controllers\Api\CustomerGroupController::index
* @see app/Http/Controllers/Api/CustomerGroupController.php:14
* @route '/api/customer-groups'
*/
const index091200bd267696df58c61bf006150527 = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index091200bd267696df58c61bf006150527.url(options),
    method: 'get',
})

index091200bd267696df58c61bf006150527.definition = {
    methods: ["get","head"],
    url: '/api/customer-groups',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Api\CustomerGroupController::index
* @see app/Http/Controllers/Api/CustomerGroupController.php:14
* @route '/api/customer-groups'
*/
index091200bd267696df58c61bf006150527.url = (options?: RouteQueryOptions) => {
    return index091200bd267696df58c61bf006150527.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\CustomerGroupController::index
* @see app/Http/Controllers/Api/CustomerGroupController.php:14
* @route '/api/customer-groups'
*/
index091200bd267696df58c61bf006150527.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index091200bd267696df58c61bf006150527.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\CustomerGroupController::index
* @see app/Http/Controllers/Api/CustomerGroupController.php:14
* @route '/api/customer-groups'
*/
index091200bd267696df58c61bf006150527.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index091200bd267696df58c61bf006150527.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Api\CustomerGroupController::index
* @see app/Http/Controllers/Api/CustomerGroupController.php:14
* @route '/api/customer-groups'
*/
const index091200bd267696df58c61bf006150527Form = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index091200bd267696df58c61bf006150527.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\CustomerGroupController::index
* @see app/Http/Controllers/Api/CustomerGroupController.php:14
* @route '/api/customer-groups'
*/
index091200bd267696df58c61bf006150527Form.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index091200bd267696df58c61bf006150527.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\CustomerGroupController::index
* @see app/Http/Controllers/Api/CustomerGroupController.php:14
* @route '/api/customer-groups'
*/
index091200bd267696df58c61bf006150527Form.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index091200bd267696df58c61bf006150527.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

index091200bd267696df58c61bf006150527.form = index091200bd267696df58c61bf006150527Form

/**
* Multiple routes resolve to \App\Http\Controllers\Api\CustomerGroupController::index, so this export is a
* dictionary keyed by URI rather than a callable. Call a specific route with `index['<uri>'](...)`,
* or import the route by name from your generated `routes/` directory.
*/
export const index = {
    '/api/mobile/customer-groups': index3da62dfbf72365abccd99c8be2fa25bc,
    '/api/customer-groups': index091200bd267696df58c61bf006150527,
}

/**
* @see \App\Http\Controllers\Api\CustomerGroupController::store
* @see app/Http/Controllers/Api/CustomerGroupController.php:21
* @route '/api/mobile/customer-groups'
*/
const store3da62dfbf72365abccd99c8be2fa25bc = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store3da62dfbf72365abccd99c8be2fa25bc.url(options),
    method: 'post',
})

store3da62dfbf72365abccd99c8be2fa25bc.definition = {
    methods: ["post"],
    url: '/api/mobile/customer-groups',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\CustomerGroupController::store
* @see app/Http/Controllers/Api/CustomerGroupController.php:21
* @route '/api/mobile/customer-groups'
*/
store3da62dfbf72365abccd99c8be2fa25bc.url = (options?: RouteQueryOptions) => {
    return store3da62dfbf72365abccd99c8be2fa25bc.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\CustomerGroupController::store
* @see app/Http/Controllers/Api/CustomerGroupController.php:21
* @route '/api/mobile/customer-groups'
*/
store3da62dfbf72365abccd99c8be2fa25bc.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store3da62dfbf72365abccd99c8be2fa25bc.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\CustomerGroupController::store
* @see app/Http/Controllers/Api/CustomerGroupController.php:21
* @route '/api/mobile/customer-groups'
*/
const store3da62dfbf72365abccd99c8be2fa25bcForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store3da62dfbf72365abccd99c8be2fa25bc.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\CustomerGroupController::store
* @see app/Http/Controllers/Api/CustomerGroupController.php:21
* @route '/api/mobile/customer-groups'
*/
store3da62dfbf72365abccd99c8be2fa25bcForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store3da62dfbf72365abccd99c8be2fa25bc.url(options),
    method: 'post',
})

store3da62dfbf72365abccd99c8be2fa25bc.form = store3da62dfbf72365abccd99c8be2fa25bcForm
/**
* @see \App\Http\Controllers\Api\CustomerGroupController::store
* @see app/Http/Controllers/Api/CustomerGroupController.php:21
* @route '/api/customer-groups'
*/
const store091200bd267696df58c61bf006150527 = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store091200bd267696df58c61bf006150527.url(options),
    method: 'post',
})

store091200bd267696df58c61bf006150527.definition = {
    methods: ["post"],
    url: '/api/customer-groups',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\CustomerGroupController::store
* @see app/Http/Controllers/Api/CustomerGroupController.php:21
* @route '/api/customer-groups'
*/
store091200bd267696df58c61bf006150527.url = (options?: RouteQueryOptions) => {
    return store091200bd267696df58c61bf006150527.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\CustomerGroupController::store
* @see app/Http/Controllers/Api/CustomerGroupController.php:21
* @route '/api/customer-groups'
*/
store091200bd267696df58c61bf006150527.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store091200bd267696df58c61bf006150527.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\CustomerGroupController::store
* @see app/Http/Controllers/Api/CustomerGroupController.php:21
* @route '/api/customer-groups'
*/
const store091200bd267696df58c61bf006150527Form = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store091200bd267696df58c61bf006150527.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\CustomerGroupController::store
* @see app/Http/Controllers/Api/CustomerGroupController.php:21
* @route '/api/customer-groups'
*/
store091200bd267696df58c61bf006150527Form.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store091200bd267696df58c61bf006150527.url(options),
    method: 'post',
})

store091200bd267696df58c61bf006150527.form = store091200bd267696df58c61bf006150527Form

/**
* Multiple routes resolve to \App\Http\Controllers\Api\CustomerGroupController::store, so this export is a
* dictionary keyed by URI rather than a callable. Call a specific route with `store['<uri>'](...)`,
* or import the route by name from your generated `routes/` directory.
*/
export const store = {
    '/api/mobile/customer-groups': store3da62dfbf72365abccd99c8be2fa25bc,
    '/api/customer-groups': store091200bd267696df58c61bf006150527,
}

/**
* @see \App\Http\Controllers\Api\CustomerGroupController::update
* @see app/Http/Controllers/Api/CustomerGroupController.php:34
* @route '/api/mobile/customer-groups/{customerGroup}'
*/
const updateb62d16476c7f022cb987ce6652b5f1c4 = (args: { customerGroup: number | { id: number } } | [customerGroup: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: updateb62d16476c7f022cb987ce6652b5f1c4.url(args, options),
    method: 'put',
})

updateb62d16476c7f022cb987ce6652b5f1c4.definition = {
    methods: ["put"],
    url: '/api/mobile/customer-groups/{customerGroup}',
} satisfies RouteDefinition<["put"]>

/**
* @see \App\Http\Controllers\Api\CustomerGroupController::update
* @see app/Http/Controllers/Api/CustomerGroupController.php:34
* @route '/api/mobile/customer-groups/{customerGroup}'
*/
updateb62d16476c7f022cb987ce6652b5f1c4.url = (args: { customerGroup: number | { id: number } } | [customerGroup: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { customerGroup: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { customerGroup: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            customerGroup: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        customerGroup: typeof args.customerGroup === 'object'
        ? args.customerGroup.id
        : args.customerGroup,
    }

    return updateb62d16476c7f022cb987ce6652b5f1c4.definition.url
            .replace('{customerGroup}', parsedArgs.customerGroup.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\CustomerGroupController::update
* @see app/Http/Controllers/Api/CustomerGroupController.php:34
* @route '/api/mobile/customer-groups/{customerGroup}'
*/
updateb62d16476c7f022cb987ce6652b5f1c4.put = (args: { customerGroup: number | { id: number } } | [customerGroup: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: updateb62d16476c7f022cb987ce6652b5f1c4.url(args, options),
    method: 'put',
})

/**
* @see \App\Http\Controllers\Api\CustomerGroupController::update
* @see app/Http/Controllers/Api/CustomerGroupController.php:34
* @route '/api/mobile/customer-groups/{customerGroup}'
*/
const updateb62d16476c7f022cb987ce6652b5f1c4Form = (args: { customerGroup: number | { id: number } } | [customerGroup: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: updateb62d16476c7f022cb987ce6652b5f1c4.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\CustomerGroupController::update
* @see app/Http/Controllers/Api/CustomerGroupController.php:34
* @route '/api/mobile/customer-groups/{customerGroup}'
*/
updateb62d16476c7f022cb987ce6652b5f1c4Form.put = (args: { customerGroup: number | { id: number } } | [customerGroup: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: updateb62d16476c7f022cb987ce6652b5f1c4.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

updateb62d16476c7f022cb987ce6652b5f1c4.form = updateb62d16476c7f022cb987ce6652b5f1c4Form
/**
* @see \App\Http\Controllers\Api\CustomerGroupController::update
* @see app/Http/Controllers/Api/CustomerGroupController.php:34
* @route '/api/customer-groups/{customerGroup}'
*/
const updatefb5442bc5de55ef20cc32da3c04b4a66 = (args: { customerGroup: number | { id: number } } | [customerGroup: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: updatefb5442bc5de55ef20cc32da3c04b4a66.url(args, options),
    method: 'put',
})

updatefb5442bc5de55ef20cc32da3c04b4a66.definition = {
    methods: ["put"],
    url: '/api/customer-groups/{customerGroup}',
} satisfies RouteDefinition<["put"]>

/**
* @see \App\Http\Controllers\Api\CustomerGroupController::update
* @see app/Http/Controllers/Api/CustomerGroupController.php:34
* @route '/api/customer-groups/{customerGroup}'
*/
updatefb5442bc5de55ef20cc32da3c04b4a66.url = (args: { customerGroup: number | { id: number } } | [customerGroup: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { customerGroup: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { customerGroup: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            customerGroup: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        customerGroup: typeof args.customerGroup === 'object'
        ? args.customerGroup.id
        : args.customerGroup,
    }

    return updatefb5442bc5de55ef20cc32da3c04b4a66.definition.url
            .replace('{customerGroup}', parsedArgs.customerGroup.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\CustomerGroupController::update
* @see app/Http/Controllers/Api/CustomerGroupController.php:34
* @route '/api/customer-groups/{customerGroup}'
*/
updatefb5442bc5de55ef20cc32da3c04b4a66.put = (args: { customerGroup: number | { id: number } } | [customerGroup: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: updatefb5442bc5de55ef20cc32da3c04b4a66.url(args, options),
    method: 'put',
})

/**
* @see \App\Http\Controllers\Api\CustomerGroupController::update
* @see app/Http/Controllers/Api/CustomerGroupController.php:34
* @route '/api/customer-groups/{customerGroup}'
*/
const updatefb5442bc5de55ef20cc32da3c04b4a66Form = (args: { customerGroup: number | { id: number } } | [customerGroup: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: updatefb5442bc5de55ef20cc32da3c04b4a66.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\CustomerGroupController::update
* @see app/Http/Controllers/Api/CustomerGroupController.php:34
* @route '/api/customer-groups/{customerGroup}'
*/
updatefb5442bc5de55ef20cc32da3c04b4a66Form.put = (args: { customerGroup: number | { id: number } } | [customerGroup: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: updatefb5442bc5de55ef20cc32da3c04b4a66.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

updatefb5442bc5de55ef20cc32da3c04b4a66.form = updatefb5442bc5de55ef20cc32da3c04b4a66Form

/**
* Multiple routes resolve to \App\Http\Controllers\Api\CustomerGroupController::update, so this export is a
* dictionary keyed by URI rather than a callable. Call a specific route with `update['<uri>'](...)`,
* or import the route by name from your generated `routes/` directory.
*/
export const update = {
    '/api/mobile/customer-groups/{customerGroup}': updateb62d16476c7f022cb987ce6652b5f1c4,
    '/api/customer-groups/{customerGroup}': updatefb5442bc5de55ef20cc32da3c04b4a66,
}

/**
* @see \App\Http\Controllers\Api\CustomerGroupController::archive
* @see app/Http/Controllers/Api/CustomerGroupController.php:46
* @route '/api/mobile/customer-groups/{customerGroup}/archive'
*/
const archive160f3862ba067514fe7de839b9085e6f = (args: { customerGroup: number | { id: number } } | [customerGroup: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: archive160f3862ba067514fe7de839b9085e6f.url(args, options),
    method: 'post',
})

archive160f3862ba067514fe7de839b9085e6f.definition = {
    methods: ["post"],
    url: '/api/mobile/customer-groups/{customerGroup}/archive',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\CustomerGroupController::archive
* @see app/Http/Controllers/Api/CustomerGroupController.php:46
* @route '/api/mobile/customer-groups/{customerGroup}/archive'
*/
archive160f3862ba067514fe7de839b9085e6f.url = (args: { customerGroup: number | { id: number } } | [customerGroup: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { customerGroup: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { customerGroup: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            customerGroup: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        customerGroup: typeof args.customerGroup === 'object'
        ? args.customerGroup.id
        : args.customerGroup,
    }

    return archive160f3862ba067514fe7de839b9085e6f.definition.url
            .replace('{customerGroup}', parsedArgs.customerGroup.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\CustomerGroupController::archive
* @see app/Http/Controllers/Api/CustomerGroupController.php:46
* @route '/api/mobile/customer-groups/{customerGroup}/archive'
*/
archive160f3862ba067514fe7de839b9085e6f.post = (args: { customerGroup: number | { id: number } } | [customerGroup: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: archive160f3862ba067514fe7de839b9085e6f.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\CustomerGroupController::archive
* @see app/Http/Controllers/Api/CustomerGroupController.php:46
* @route '/api/mobile/customer-groups/{customerGroup}/archive'
*/
const archive160f3862ba067514fe7de839b9085e6fForm = (args: { customerGroup: number | { id: number } } | [customerGroup: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: archive160f3862ba067514fe7de839b9085e6f.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\CustomerGroupController::archive
* @see app/Http/Controllers/Api/CustomerGroupController.php:46
* @route '/api/mobile/customer-groups/{customerGroup}/archive'
*/
archive160f3862ba067514fe7de839b9085e6fForm.post = (args: { customerGroup: number | { id: number } } | [customerGroup: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: archive160f3862ba067514fe7de839b9085e6f.url(args, options),
    method: 'post',
})

archive160f3862ba067514fe7de839b9085e6f.form = archive160f3862ba067514fe7de839b9085e6fForm
/**
* @see \App\Http\Controllers\Api\CustomerGroupController::archive
* @see app/Http/Controllers/Api/CustomerGroupController.php:46
* @route '/api/customer-groups/{customerGroup}/archive'
*/
const archive33270fd13ad978929d5ebd47a0c92fa7 = (args: { customerGroup: number | { id: number } } | [customerGroup: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: archive33270fd13ad978929d5ebd47a0c92fa7.url(args, options),
    method: 'post',
})

archive33270fd13ad978929d5ebd47a0c92fa7.definition = {
    methods: ["post"],
    url: '/api/customer-groups/{customerGroup}/archive',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\CustomerGroupController::archive
* @see app/Http/Controllers/Api/CustomerGroupController.php:46
* @route '/api/customer-groups/{customerGroup}/archive'
*/
archive33270fd13ad978929d5ebd47a0c92fa7.url = (args: { customerGroup: number | { id: number } } | [customerGroup: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { customerGroup: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { customerGroup: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            customerGroup: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        customerGroup: typeof args.customerGroup === 'object'
        ? args.customerGroup.id
        : args.customerGroup,
    }

    return archive33270fd13ad978929d5ebd47a0c92fa7.definition.url
            .replace('{customerGroup}', parsedArgs.customerGroup.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\CustomerGroupController::archive
* @see app/Http/Controllers/Api/CustomerGroupController.php:46
* @route '/api/customer-groups/{customerGroup}/archive'
*/
archive33270fd13ad978929d5ebd47a0c92fa7.post = (args: { customerGroup: number | { id: number } } | [customerGroup: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: archive33270fd13ad978929d5ebd47a0c92fa7.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\CustomerGroupController::archive
* @see app/Http/Controllers/Api/CustomerGroupController.php:46
* @route '/api/customer-groups/{customerGroup}/archive'
*/
const archive33270fd13ad978929d5ebd47a0c92fa7Form = (args: { customerGroup: number | { id: number } } | [customerGroup: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: archive33270fd13ad978929d5ebd47a0c92fa7.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\CustomerGroupController::archive
* @see app/Http/Controllers/Api/CustomerGroupController.php:46
* @route '/api/customer-groups/{customerGroup}/archive'
*/
archive33270fd13ad978929d5ebd47a0c92fa7Form.post = (args: { customerGroup: number | { id: number } } | [customerGroup: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: archive33270fd13ad978929d5ebd47a0c92fa7.url(args, options),
    method: 'post',
})

archive33270fd13ad978929d5ebd47a0c92fa7.form = archive33270fd13ad978929d5ebd47a0c92fa7Form

/**
* Multiple routes resolve to \App\Http\Controllers\Api\CustomerGroupController::archive, so this export is a
* dictionary keyed by URI rather than a callable. Call a specific route with `archive['<uri>'](...)`,
* or import the route by name from your generated `routes/` directory.
*/
export const archive = {
    '/api/mobile/customer-groups/{customerGroup}/archive': archive160f3862ba067514fe7de839b9085e6f,
    '/api/customer-groups/{customerGroup}/archive': archive33270fd13ad978929d5ebd47a0c92fa7,
}

/**
* @see \App\Http\Controllers\Api\CustomerGroupController::restore
* @see app/Http/Controllers/Api/CustomerGroupController.php:54
* @route '/api/mobile/customer-groups/{customerGroup}/restore'
*/
const restorea5df060c52dd9fcda72141c20647f679 = (args: { customerGroup: number | { id: number } } | [customerGroup: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: restorea5df060c52dd9fcda72141c20647f679.url(args, options),
    method: 'post',
})

restorea5df060c52dd9fcda72141c20647f679.definition = {
    methods: ["post"],
    url: '/api/mobile/customer-groups/{customerGroup}/restore',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\CustomerGroupController::restore
* @see app/Http/Controllers/Api/CustomerGroupController.php:54
* @route '/api/mobile/customer-groups/{customerGroup}/restore'
*/
restorea5df060c52dd9fcda72141c20647f679.url = (args: { customerGroup: number | { id: number } } | [customerGroup: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { customerGroup: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { customerGroup: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            customerGroup: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        customerGroup: typeof args.customerGroup === 'object'
        ? args.customerGroup.id
        : args.customerGroup,
    }

    return restorea5df060c52dd9fcda72141c20647f679.definition.url
            .replace('{customerGroup}', parsedArgs.customerGroup.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\CustomerGroupController::restore
* @see app/Http/Controllers/Api/CustomerGroupController.php:54
* @route '/api/mobile/customer-groups/{customerGroup}/restore'
*/
restorea5df060c52dd9fcda72141c20647f679.post = (args: { customerGroup: number | { id: number } } | [customerGroup: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: restorea5df060c52dd9fcda72141c20647f679.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\CustomerGroupController::restore
* @see app/Http/Controllers/Api/CustomerGroupController.php:54
* @route '/api/mobile/customer-groups/{customerGroup}/restore'
*/
const restorea5df060c52dd9fcda72141c20647f679Form = (args: { customerGroup: number | { id: number } } | [customerGroup: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: restorea5df060c52dd9fcda72141c20647f679.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\CustomerGroupController::restore
* @see app/Http/Controllers/Api/CustomerGroupController.php:54
* @route '/api/mobile/customer-groups/{customerGroup}/restore'
*/
restorea5df060c52dd9fcda72141c20647f679Form.post = (args: { customerGroup: number | { id: number } } | [customerGroup: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: restorea5df060c52dd9fcda72141c20647f679.url(args, options),
    method: 'post',
})

restorea5df060c52dd9fcda72141c20647f679.form = restorea5df060c52dd9fcda72141c20647f679Form
/**
* @see \App\Http\Controllers\Api\CustomerGroupController::restore
* @see app/Http/Controllers/Api/CustomerGroupController.php:54
* @route '/api/customer-groups/{customerGroup}/restore'
*/
const restore07f1f8a0a4d34baf52d8e6e8a11665af = (args: { customerGroup: number | { id: number } } | [customerGroup: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: restore07f1f8a0a4d34baf52d8e6e8a11665af.url(args, options),
    method: 'post',
})

restore07f1f8a0a4d34baf52d8e6e8a11665af.definition = {
    methods: ["post"],
    url: '/api/customer-groups/{customerGroup}/restore',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\CustomerGroupController::restore
* @see app/Http/Controllers/Api/CustomerGroupController.php:54
* @route '/api/customer-groups/{customerGroup}/restore'
*/
restore07f1f8a0a4d34baf52d8e6e8a11665af.url = (args: { customerGroup: number | { id: number } } | [customerGroup: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { customerGroup: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { customerGroup: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            customerGroup: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        customerGroup: typeof args.customerGroup === 'object'
        ? args.customerGroup.id
        : args.customerGroup,
    }

    return restore07f1f8a0a4d34baf52d8e6e8a11665af.definition.url
            .replace('{customerGroup}', parsedArgs.customerGroup.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\CustomerGroupController::restore
* @see app/Http/Controllers/Api/CustomerGroupController.php:54
* @route '/api/customer-groups/{customerGroup}/restore'
*/
restore07f1f8a0a4d34baf52d8e6e8a11665af.post = (args: { customerGroup: number | { id: number } } | [customerGroup: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: restore07f1f8a0a4d34baf52d8e6e8a11665af.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\CustomerGroupController::restore
* @see app/Http/Controllers/Api/CustomerGroupController.php:54
* @route '/api/customer-groups/{customerGroup}/restore'
*/
const restore07f1f8a0a4d34baf52d8e6e8a11665afForm = (args: { customerGroup: number | { id: number } } | [customerGroup: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: restore07f1f8a0a4d34baf52d8e6e8a11665af.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\CustomerGroupController::restore
* @see app/Http/Controllers/Api/CustomerGroupController.php:54
* @route '/api/customer-groups/{customerGroup}/restore'
*/
restore07f1f8a0a4d34baf52d8e6e8a11665afForm.post = (args: { customerGroup: number | { id: number } } | [customerGroup: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: restore07f1f8a0a4d34baf52d8e6e8a11665af.url(args, options),
    method: 'post',
})

restore07f1f8a0a4d34baf52d8e6e8a11665af.form = restore07f1f8a0a4d34baf52d8e6e8a11665afForm

/**
* Multiple routes resolve to \App\Http\Controllers\Api\CustomerGroupController::restore, so this export is a
* dictionary keyed by URI rather than a callable. Call a specific route with `restore['<uri>'](...)`,
* or import the route by name from your generated `routes/` directory.
*/
export const restore = {
    '/api/mobile/customer-groups/{customerGroup}/restore': restorea5df060c52dd9fcda72141c20647f679,
    '/api/customer-groups/{customerGroup}/restore': restore07f1f8a0a4d34baf52d8e6e8a11665af,
}

const CustomerGroupController = { index, store, update, archive, restore }

export default CustomerGroupController