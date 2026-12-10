import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Api\CustomerLeadController::store
* @see app/Http/Controllers/Api/CustomerLeadController.php:17
* @route '/api/mobile/customer-leads'
*/
const storedd10ac1c867cd1b4d66f13411f41b685 = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: storedd10ac1c867cd1b4d66f13411f41b685.url(options),
    method: 'post',
})

storedd10ac1c867cd1b4d66f13411f41b685.definition = {
    methods: ["post"],
    url: '/api/mobile/customer-leads',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\CustomerLeadController::store
* @see app/Http/Controllers/Api/CustomerLeadController.php:17
* @route '/api/mobile/customer-leads'
*/
storedd10ac1c867cd1b4d66f13411f41b685.url = (options?: RouteQueryOptions) => {
    return storedd10ac1c867cd1b4d66f13411f41b685.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\CustomerLeadController::store
* @see app/Http/Controllers/Api/CustomerLeadController.php:17
* @route '/api/mobile/customer-leads'
*/
storedd10ac1c867cd1b4d66f13411f41b685.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: storedd10ac1c867cd1b4d66f13411f41b685.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\CustomerLeadController::store
* @see app/Http/Controllers/Api/CustomerLeadController.php:17
* @route '/api/mobile/customer-leads'
*/
const storedd10ac1c867cd1b4d66f13411f41b685Form = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: storedd10ac1c867cd1b4d66f13411f41b685.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\CustomerLeadController::store
* @see app/Http/Controllers/Api/CustomerLeadController.php:17
* @route '/api/mobile/customer-leads'
*/
storedd10ac1c867cd1b4d66f13411f41b685Form.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: storedd10ac1c867cd1b4d66f13411f41b685.url(options),
    method: 'post',
})

storedd10ac1c867cd1b4d66f13411f41b685.form = storedd10ac1c867cd1b4d66f13411f41b685Form
/**
* @see \App\Http\Controllers\Api\CustomerLeadController::store
* @see app/Http/Controllers/Api/CustomerLeadController.php:17
* @route '/api/customer-leads'
*/
const store9275a437f56f5d8d6f4fe6d1e13f9d4a = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store9275a437f56f5d8d6f4fe6d1e13f9d4a.url(options),
    method: 'post',
})

store9275a437f56f5d8d6f4fe6d1e13f9d4a.definition = {
    methods: ["post"],
    url: '/api/customer-leads',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\CustomerLeadController::store
* @see app/Http/Controllers/Api/CustomerLeadController.php:17
* @route '/api/customer-leads'
*/
store9275a437f56f5d8d6f4fe6d1e13f9d4a.url = (options?: RouteQueryOptions) => {
    return store9275a437f56f5d8d6f4fe6d1e13f9d4a.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\CustomerLeadController::store
* @see app/Http/Controllers/Api/CustomerLeadController.php:17
* @route '/api/customer-leads'
*/
store9275a437f56f5d8d6f4fe6d1e13f9d4a.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store9275a437f56f5d8d6f4fe6d1e13f9d4a.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\CustomerLeadController::store
* @see app/Http/Controllers/Api/CustomerLeadController.php:17
* @route '/api/customer-leads'
*/
const store9275a437f56f5d8d6f4fe6d1e13f9d4aForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store9275a437f56f5d8d6f4fe6d1e13f9d4a.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\CustomerLeadController::store
* @see app/Http/Controllers/Api/CustomerLeadController.php:17
* @route '/api/customer-leads'
*/
store9275a437f56f5d8d6f4fe6d1e13f9d4aForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store9275a437f56f5d8d6f4fe6d1e13f9d4a.url(options),
    method: 'post',
})

store9275a437f56f5d8d6f4fe6d1e13f9d4a.form = store9275a437f56f5d8d6f4fe6d1e13f9d4aForm

/**
* Multiple routes resolve to \App\Http\Controllers\Api\CustomerLeadController::store, so this export is a
* dictionary keyed by URI rather than a callable. Call a specific route with `store['<uri>'](...)`,
* or import the route by name from your generated `routes/` directory.
*/
export const store = {
    '/api/mobile/customer-leads': storedd10ac1c867cd1b4d66f13411f41b685,
    '/api/customer-leads': store9275a437f56f5d8d6f4fe6d1e13f9d4a,
}

/**
* @see \App\Http\Controllers\Api\CustomerLeadController::branchControl
* @see app/Http/Controllers/Api/CustomerLeadController.php:49
* @route '/api/mobile/customer-leads/branch-control'
*/
const branchControl13551d0ba83fc0d193e31da3af127848 = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: branchControl13551d0ba83fc0d193e31da3af127848.url(options),
    method: 'post',
})

branchControl13551d0ba83fc0d193e31da3af127848.definition = {
    methods: ["post"],
    url: '/api/mobile/customer-leads/branch-control',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\CustomerLeadController::branchControl
* @see app/Http/Controllers/Api/CustomerLeadController.php:49
* @route '/api/mobile/customer-leads/branch-control'
*/
branchControl13551d0ba83fc0d193e31da3af127848.url = (options?: RouteQueryOptions) => {
    return branchControl13551d0ba83fc0d193e31da3af127848.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\CustomerLeadController::branchControl
* @see app/Http/Controllers/Api/CustomerLeadController.php:49
* @route '/api/mobile/customer-leads/branch-control'
*/
branchControl13551d0ba83fc0d193e31da3af127848.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: branchControl13551d0ba83fc0d193e31da3af127848.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\CustomerLeadController::branchControl
* @see app/Http/Controllers/Api/CustomerLeadController.php:49
* @route '/api/mobile/customer-leads/branch-control'
*/
const branchControl13551d0ba83fc0d193e31da3af127848Form = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: branchControl13551d0ba83fc0d193e31da3af127848.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\CustomerLeadController::branchControl
* @see app/Http/Controllers/Api/CustomerLeadController.php:49
* @route '/api/mobile/customer-leads/branch-control'
*/
branchControl13551d0ba83fc0d193e31da3af127848Form.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: branchControl13551d0ba83fc0d193e31da3af127848.url(options),
    method: 'post',
})

branchControl13551d0ba83fc0d193e31da3af127848.form = branchControl13551d0ba83fc0d193e31da3af127848Form
/**
* @see \App\Http\Controllers\Api\CustomerLeadController::branchControl
* @see app/Http/Controllers/Api/CustomerLeadController.php:49
* @route '/api/customer-leads/branch-control'
*/
const branchControl57a777557ffe018677b58022d95f0881 = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: branchControl57a777557ffe018677b58022d95f0881.url(options),
    method: 'post',
})

branchControl57a777557ffe018677b58022d95f0881.definition = {
    methods: ["post"],
    url: '/api/customer-leads/branch-control',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\CustomerLeadController::branchControl
* @see app/Http/Controllers/Api/CustomerLeadController.php:49
* @route '/api/customer-leads/branch-control'
*/
branchControl57a777557ffe018677b58022d95f0881.url = (options?: RouteQueryOptions) => {
    return branchControl57a777557ffe018677b58022d95f0881.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\CustomerLeadController::branchControl
* @see app/Http/Controllers/Api/CustomerLeadController.php:49
* @route '/api/customer-leads/branch-control'
*/
branchControl57a777557ffe018677b58022d95f0881.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: branchControl57a777557ffe018677b58022d95f0881.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\CustomerLeadController::branchControl
* @see app/Http/Controllers/Api/CustomerLeadController.php:49
* @route '/api/customer-leads/branch-control'
*/
const branchControl57a777557ffe018677b58022d95f0881Form = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: branchControl57a777557ffe018677b58022d95f0881.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\CustomerLeadController::branchControl
* @see app/Http/Controllers/Api/CustomerLeadController.php:49
* @route '/api/customer-leads/branch-control'
*/
branchControl57a777557ffe018677b58022d95f0881Form.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: branchControl57a777557ffe018677b58022d95f0881.url(options),
    method: 'post',
})

branchControl57a777557ffe018677b58022d95f0881.form = branchControl57a777557ffe018677b58022d95f0881Form

/**
* Multiple routes resolve to \App\Http\Controllers\Api\CustomerLeadController::branchControl, so this export is a
* dictionary keyed by URI rather than a callable. Call a specific route with `branchControl['<uri>'](...)`,
* or import the route by name from your generated `routes/` directory.
*/
export const branchControl = {
    '/api/mobile/customer-leads/branch-control': branchControl13551d0ba83fc0d193e31da3af127848,
    '/api/customer-leads/branch-control': branchControl57a777557ffe018677b58022d95f0881,
}

/**
* @see \App\Http\Controllers\Api\CustomerLeadController::update
* @see app/Http/Controllers/Api/CustomerLeadController.php:29
* @route '/api/mobile/customer-leads/{customerLead}'
*/
const update3cd0a67c8555d08c2e6443aa8339c0d4 = (args: { customerLead: number | { id: number } } | [customerLead: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: update3cd0a67c8555d08c2e6443aa8339c0d4.url(args, options),
    method: 'put',
})

update3cd0a67c8555d08c2e6443aa8339c0d4.definition = {
    methods: ["put"],
    url: '/api/mobile/customer-leads/{customerLead}',
} satisfies RouteDefinition<["put"]>

/**
* @see \App\Http\Controllers\Api\CustomerLeadController::update
* @see app/Http/Controllers/Api/CustomerLeadController.php:29
* @route '/api/mobile/customer-leads/{customerLead}'
*/
update3cd0a67c8555d08c2e6443aa8339c0d4.url = (args: { customerLead: number | { id: number } } | [customerLead: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { customerLead: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { customerLead: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            customerLead: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        customerLead: typeof args.customerLead === 'object'
        ? args.customerLead.id
        : args.customerLead,
    }

    return update3cd0a67c8555d08c2e6443aa8339c0d4.definition.url
            .replace('{customerLead}', parsedArgs.customerLead.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\CustomerLeadController::update
* @see app/Http/Controllers/Api/CustomerLeadController.php:29
* @route '/api/mobile/customer-leads/{customerLead}'
*/
update3cd0a67c8555d08c2e6443aa8339c0d4.put = (args: { customerLead: number | { id: number } } | [customerLead: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: update3cd0a67c8555d08c2e6443aa8339c0d4.url(args, options),
    method: 'put',
})

/**
* @see \App\Http\Controllers\Api\CustomerLeadController::update
* @see app/Http/Controllers/Api/CustomerLeadController.php:29
* @route '/api/mobile/customer-leads/{customerLead}'
*/
const update3cd0a67c8555d08c2e6443aa8339c0d4Form = (args: { customerLead: number | { id: number } } | [customerLead: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: update3cd0a67c8555d08c2e6443aa8339c0d4.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\CustomerLeadController::update
* @see app/Http/Controllers/Api/CustomerLeadController.php:29
* @route '/api/mobile/customer-leads/{customerLead}'
*/
update3cd0a67c8555d08c2e6443aa8339c0d4Form.put = (args: { customerLead: number | { id: number } } | [customerLead: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: update3cd0a67c8555d08c2e6443aa8339c0d4.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

update3cd0a67c8555d08c2e6443aa8339c0d4.form = update3cd0a67c8555d08c2e6443aa8339c0d4Form
/**
* @see \App\Http\Controllers\Api\CustomerLeadController::update
* @see app/Http/Controllers/Api/CustomerLeadController.php:29
* @route '/api/customer-leads/{customerLead}'
*/
const update64fd515858ce788e41174af4dab18266 = (args: { customerLead: number | { id: number } } | [customerLead: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: update64fd515858ce788e41174af4dab18266.url(args, options),
    method: 'put',
})

update64fd515858ce788e41174af4dab18266.definition = {
    methods: ["put"],
    url: '/api/customer-leads/{customerLead}',
} satisfies RouteDefinition<["put"]>

/**
* @see \App\Http\Controllers\Api\CustomerLeadController::update
* @see app/Http/Controllers/Api/CustomerLeadController.php:29
* @route '/api/customer-leads/{customerLead}'
*/
update64fd515858ce788e41174af4dab18266.url = (args: { customerLead: number | { id: number } } | [customerLead: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { customerLead: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { customerLead: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            customerLead: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        customerLead: typeof args.customerLead === 'object'
        ? args.customerLead.id
        : args.customerLead,
    }

    return update64fd515858ce788e41174af4dab18266.definition.url
            .replace('{customerLead}', parsedArgs.customerLead.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\CustomerLeadController::update
* @see app/Http/Controllers/Api/CustomerLeadController.php:29
* @route '/api/customer-leads/{customerLead}'
*/
update64fd515858ce788e41174af4dab18266.put = (args: { customerLead: number | { id: number } } | [customerLead: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: update64fd515858ce788e41174af4dab18266.url(args, options),
    method: 'put',
})

/**
* @see \App\Http\Controllers\Api\CustomerLeadController::update
* @see app/Http/Controllers/Api/CustomerLeadController.php:29
* @route '/api/customer-leads/{customerLead}'
*/
const update64fd515858ce788e41174af4dab18266Form = (args: { customerLead: number | { id: number } } | [customerLead: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: update64fd515858ce788e41174af4dab18266.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\CustomerLeadController::update
* @see app/Http/Controllers/Api/CustomerLeadController.php:29
* @route '/api/customer-leads/{customerLead}'
*/
update64fd515858ce788e41174af4dab18266Form.put = (args: { customerLead: number | { id: number } } | [customerLead: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: update64fd515858ce788e41174af4dab18266.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

update64fd515858ce788e41174af4dab18266.form = update64fd515858ce788e41174af4dab18266Form

/**
* Multiple routes resolve to \App\Http\Controllers\Api\CustomerLeadController::update, so this export is a
* dictionary keyed by URI rather than a callable. Call a specific route with `update['<uri>'](...)`,
* or import the route by name from your generated `routes/` directory.
*/
export const update = {
    '/api/mobile/customer-leads/{customerLead}': update3cd0a67c8555d08c2e6443aa8339c0d4,
    '/api/customer-leads/{customerLead}': update64fd515858ce788e41174af4dab18266,
}

/**
* @see \App\Http\Controllers\Api\CustomerLeadController::destroy
* @see app/Http/Controllers/Api/CustomerLeadController.php:41
* @route '/api/mobile/customer-leads/{customerLead}'
*/
const destroy3cd0a67c8555d08c2e6443aa8339c0d4 = (args: { customerLead: number | { id: number } } | [customerLead: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy3cd0a67c8555d08c2e6443aa8339c0d4.url(args, options),
    method: 'delete',
})

destroy3cd0a67c8555d08c2e6443aa8339c0d4.definition = {
    methods: ["delete"],
    url: '/api/mobile/customer-leads/{customerLead}',
} satisfies RouteDefinition<["delete"]>

/**
* @see \App\Http\Controllers\Api\CustomerLeadController::destroy
* @see app/Http/Controllers/Api/CustomerLeadController.php:41
* @route '/api/mobile/customer-leads/{customerLead}'
*/
destroy3cd0a67c8555d08c2e6443aa8339c0d4.url = (args: { customerLead: number | { id: number } } | [customerLead: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { customerLead: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { customerLead: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            customerLead: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        customerLead: typeof args.customerLead === 'object'
        ? args.customerLead.id
        : args.customerLead,
    }

    return destroy3cd0a67c8555d08c2e6443aa8339c0d4.definition.url
            .replace('{customerLead}', parsedArgs.customerLead.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\CustomerLeadController::destroy
* @see app/Http/Controllers/Api/CustomerLeadController.php:41
* @route '/api/mobile/customer-leads/{customerLead}'
*/
destroy3cd0a67c8555d08c2e6443aa8339c0d4.delete = (args: { customerLead: number | { id: number } } | [customerLead: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy3cd0a67c8555d08c2e6443aa8339c0d4.url(args, options),
    method: 'delete',
})

/**
* @see \App\Http\Controllers\Api\CustomerLeadController::destroy
* @see app/Http/Controllers/Api/CustomerLeadController.php:41
* @route '/api/mobile/customer-leads/{customerLead}'
*/
const destroy3cd0a67c8555d08c2e6443aa8339c0d4Form = (args: { customerLead: number | { id: number } } | [customerLead: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroy3cd0a67c8555d08c2e6443aa8339c0d4.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\CustomerLeadController::destroy
* @see app/Http/Controllers/Api/CustomerLeadController.php:41
* @route '/api/mobile/customer-leads/{customerLead}'
*/
destroy3cd0a67c8555d08c2e6443aa8339c0d4Form.delete = (args: { customerLead: number | { id: number } } | [customerLead: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroy3cd0a67c8555d08c2e6443aa8339c0d4.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

destroy3cd0a67c8555d08c2e6443aa8339c0d4.form = destroy3cd0a67c8555d08c2e6443aa8339c0d4Form
/**
* @see \App\Http\Controllers\Api\CustomerLeadController::destroy
* @see app/Http/Controllers/Api/CustomerLeadController.php:41
* @route '/api/customer-leads/{customerLead}'
*/
const destroy64fd515858ce788e41174af4dab18266 = (args: { customerLead: number | { id: number } } | [customerLead: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy64fd515858ce788e41174af4dab18266.url(args, options),
    method: 'delete',
})

destroy64fd515858ce788e41174af4dab18266.definition = {
    methods: ["delete"],
    url: '/api/customer-leads/{customerLead}',
} satisfies RouteDefinition<["delete"]>

/**
* @see \App\Http\Controllers\Api\CustomerLeadController::destroy
* @see app/Http/Controllers/Api/CustomerLeadController.php:41
* @route '/api/customer-leads/{customerLead}'
*/
destroy64fd515858ce788e41174af4dab18266.url = (args: { customerLead: number | { id: number } } | [customerLead: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { customerLead: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { customerLead: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            customerLead: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        customerLead: typeof args.customerLead === 'object'
        ? args.customerLead.id
        : args.customerLead,
    }

    return destroy64fd515858ce788e41174af4dab18266.definition.url
            .replace('{customerLead}', parsedArgs.customerLead.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\CustomerLeadController::destroy
* @see app/Http/Controllers/Api/CustomerLeadController.php:41
* @route '/api/customer-leads/{customerLead}'
*/
destroy64fd515858ce788e41174af4dab18266.delete = (args: { customerLead: number | { id: number } } | [customerLead: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy64fd515858ce788e41174af4dab18266.url(args, options),
    method: 'delete',
})

/**
* @see \App\Http\Controllers\Api\CustomerLeadController::destroy
* @see app/Http/Controllers/Api/CustomerLeadController.php:41
* @route '/api/customer-leads/{customerLead}'
*/
const destroy64fd515858ce788e41174af4dab18266Form = (args: { customerLead: number | { id: number } } | [customerLead: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroy64fd515858ce788e41174af4dab18266.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\CustomerLeadController::destroy
* @see app/Http/Controllers/Api/CustomerLeadController.php:41
* @route '/api/customer-leads/{customerLead}'
*/
destroy64fd515858ce788e41174af4dab18266Form.delete = (args: { customerLead: number | { id: number } } | [customerLead: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroy64fd515858ce788e41174af4dab18266.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

destroy64fd515858ce788e41174af4dab18266.form = destroy64fd515858ce788e41174af4dab18266Form

/**
* Multiple routes resolve to \App\Http\Controllers\Api\CustomerLeadController::destroy, so this export is a
* dictionary keyed by URI rather than a callable. Call a specific route with `destroy['<uri>'](...)`,
* or import the route by name from your generated `routes/` directory.
*/
export const destroy = {
    '/api/mobile/customer-leads/{customerLead}': destroy3cd0a67c8555d08c2e6443aa8339c0d4,
    '/api/customer-leads/{customerLead}': destroy64fd515858ce788e41174af4dab18266,
}

const CustomerLeadController = { store, branchControl, update, destroy }

export default CustomerLeadController