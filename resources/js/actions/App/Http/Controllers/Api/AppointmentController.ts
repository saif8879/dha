import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Api\AppointmentController::store
* @see app/Http/Controllers/Api/AppointmentController.php:15
* @route '/api/mobile/conversations/{conversation}/appointments'
*/
const store92c04912a29e3dd6f18c15dd7f06beee = (args: { conversation: number | { id: number } } | [conversation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store92c04912a29e3dd6f18c15dd7f06beee.url(args, options),
    method: 'post',
})

store92c04912a29e3dd6f18c15dd7f06beee.definition = {
    methods: ["post"],
    url: '/api/mobile/conversations/{conversation}/appointments',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\AppointmentController::store
* @see app/Http/Controllers/Api/AppointmentController.php:15
* @route '/api/mobile/conversations/{conversation}/appointments'
*/
store92c04912a29e3dd6f18c15dd7f06beee.url = (args: { conversation: number | { id: number } } | [conversation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { conversation: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { conversation: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            conversation: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        conversation: typeof args.conversation === 'object'
        ? args.conversation.id
        : args.conversation,
    }

    return store92c04912a29e3dd6f18c15dd7f06beee.definition.url
            .replace('{conversation}', parsedArgs.conversation.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\AppointmentController::store
* @see app/Http/Controllers/Api/AppointmentController.php:15
* @route '/api/mobile/conversations/{conversation}/appointments'
*/
store92c04912a29e3dd6f18c15dd7f06beee.post = (args: { conversation: number | { id: number } } | [conversation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store92c04912a29e3dd6f18c15dd7f06beee.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\AppointmentController::store
* @see app/Http/Controllers/Api/AppointmentController.php:15
* @route '/api/mobile/conversations/{conversation}/appointments'
*/
const store92c04912a29e3dd6f18c15dd7f06beeeForm = (args: { conversation: number | { id: number } } | [conversation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store92c04912a29e3dd6f18c15dd7f06beee.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\AppointmentController::store
* @see app/Http/Controllers/Api/AppointmentController.php:15
* @route '/api/mobile/conversations/{conversation}/appointments'
*/
store92c04912a29e3dd6f18c15dd7f06beeeForm.post = (args: { conversation: number | { id: number } } | [conversation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store92c04912a29e3dd6f18c15dd7f06beee.url(args, options),
    method: 'post',
})

store92c04912a29e3dd6f18c15dd7f06beee.form = store92c04912a29e3dd6f18c15dd7f06beeeForm
/**
* @see \App\Http\Controllers\Api\AppointmentController::store
* @see app/Http/Controllers/Api/AppointmentController.php:15
* @route '/api/conversations/{conversation}/appointments'
*/
const store5f73bb2f0c3ffb2d7fd9dfa25f25cb92 = (args: { conversation: number | { id: number } } | [conversation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store5f73bb2f0c3ffb2d7fd9dfa25f25cb92.url(args, options),
    method: 'post',
})

store5f73bb2f0c3ffb2d7fd9dfa25f25cb92.definition = {
    methods: ["post"],
    url: '/api/conversations/{conversation}/appointments',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\AppointmentController::store
* @see app/Http/Controllers/Api/AppointmentController.php:15
* @route '/api/conversations/{conversation}/appointments'
*/
store5f73bb2f0c3ffb2d7fd9dfa25f25cb92.url = (args: { conversation: number | { id: number } } | [conversation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { conversation: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { conversation: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            conversation: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        conversation: typeof args.conversation === 'object'
        ? args.conversation.id
        : args.conversation,
    }

    return store5f73bb2f0c3ffb2d7fd9dfa25f25cb92.definition.url
            .replace('{conversation}', parsedArgs.conversation.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\AppointmentController::store
* @see app/Http/Controllers/Api/AppointmentController.php:15
* @route '/api/conversations/{conversation}/appointments'
*/
store5f73bb2f0c3ffb2d7fd9dfa25f25cb92.post = (args: { conversation: number | { id: number } } | [conversation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store5f73bb2f0c3ffb2d7fd9dfa25f25cb92.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\AppointmentController::store
* @see app/Http/Controllers/Api/AppointmentController.php:15
* @route '/api/conversations/{conversation}/appointments'
*/
const store5f73bb2f0c3ffb2d7fd9dfa25f25cb92Form = (args: { conversation: number | { id: number } } | [conversation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store5f73bb2f0c3ffb2d7fd9dfa25f25cb92.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\AppointmentController::store
* @see app/Http/Controllers/Api/AppointmentController.php:15
* @route '/api/conversations/{conversation}/appointments'
*/
store5f73bb2f0c3ffb2d7fd9dfa25f25cb92Form.post = (args: { conversation: number | { id: number } } | [conversation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store5f73bb2f0c3ffb2d7fd9dfa25f25cb92.url(args, options),
    method: 'post',
})

store5f73bb2f0c3ffb2d7fd9dfa25f25cb92.form = store5f73bb2f0c3ffb2d7fd9dfa25f25cb92Form

/**
* Multiple routes resolve to \App\Http\Controllers\Api\AppointmentController::store, so this export is a
* dictionary keyed by URI rather than a callable. Call a specific route with `store['<uri>'](...)`,
* or import the route by name from your generated `routes/` directory.
*/
export const store = {
    '/api/mobile/conversations/{conversation}/appointments': store92c04912a29e3dd6f18c15dd7f06beee,
    '/api/conversations/{conversation}/appointments': store5f73bb2f0c3ffb2d7fd9dfa25f25cb92,
}

/**
* @see \App\Http\Controllers\Api\AppointmentController::update
* @see app/Http/Controllers/Api/AppointmentController.php:40
* @route '/api/mobile/appointments/{appointment}'
*/
const update4e8bb100cec3ffb9fcb0eb4b95f0ab39 = (args: { appointment: number | { id: number } } | [appointment: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: update4e8bb100cec3ffb9fcb0eb4b95f0ab39.url(args, options),
    method: 'put',
})

update4e8bb100cec3ffb9fcb0eb4b95f0ab39.definition = {
    methods: ["put"],
    url: '/api/mobile/appointments/{appointment}',
} satisfies RouteDefinition<["put"]>

/**
* @see \App\Http\Controllers\Api\AppointmentController::update
* @see app/Http/Controllers/Api/AppointmentController.php:40
* @route '/api/mobile/appointments/{appointment}'
*/
update4e8bb100cec3ffb9fcb0eb4b95f0ab39.url = (args: { appointment: number | { id: number } } | [appointment: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { appointment: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { appointment: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            appointment: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        appointment: typeof args.appointment === 'object'
        ? args.appointment.id
        : args.appointment,
    }

    return update4e8bb100cec3ffb9fcb0eb4b95f0ab39.definition.url
            .replace('{appointment}', parsedArgs.appointment.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\AppointmentController::update
* @see app/Http/Controllers/Api/AppointmentController.php:40
* @route '/api/mobile/appointments/{appointment}'
*/
update4e8bb100cec3ffb9fcb0eb4b95f0ab39.put = (args: { appointment: number | { id: number } } | [appointment: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: update4e8bb100cec3ffb9fcb0eb4b95f0ab39.url(args, options),
    method: 'put',
})

/**
* @see \App\Http\Controllers\Api\AppointmentController::update
* @see app/Http/Controllers/Api/AppointmentController.php:40
* @route '/api/mobile/appointments/{appointment}'
*/
const update4e8bb100cec3ffb9fcb0eb4b95f0ab39Form = (args: { appointment: number | { id: number } } | [appointment: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: update4e8bb100cec3ffb9fcb0eb4b95f0ab39.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\AppointmentController::update
* @see app/Http/Controllers/Api/AppointmentController.php:40
* @route '/api/mobile/appointments/{appointment}'
*/
update4e8bb100cec3ffb9fcb0eb4b95f0ab39Form.put = (args: { appointment: number | { id: number } } | [appointment: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: update4e8bb100cec3ffb9fcb0eb4b95f0ab39.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

update4e8bb100cec3ffb9fcb0eb4b95f0ab39.form = update4e8bb100cec3ffb9fcb0eb4b95f0ab39Form
/**
* @see \App\Http\Controllers\Api\AppointmentController::update
* @see app/Http/Controllers/Api/AppointmentController.php:40
* @route '/api/appointments/{appointment}'
*/
const update4c7d6b2f0bc04e6b0754839a51a24daf = (args: { appointment: number | { id: number } } | [appointment: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: update4c7d6b2f0bc04e6b0754839a51a24daf.url(args, options),
    method: 'put',
})

update4c7d6b2f0bc04e6b0754839a51a24daf.definition = {
    methods: ["put"],
    url: '/api/appointments/{appointment}',
} satisfies RouteDefinition<["put"]>

/**
* @see \App\Http\Controllers\Api\AppointmentController::update
* @see app/Http/Controllers/Api/AppointmentController.php:40
* @route '/api/appointments/{appointment}'
*/
update4c7d6b2f0bc04e6b0754839a51a24daf.url = (args: { appointment: number | { id: number } } | [appointment: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { appointment: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { appointment: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            appointment: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        appointment: typeof args.appointment === 'object'
        ? args.appointment.id
        : args.appointment,
    }

    return update4c7d6b2f0bc04e6b0754839a51a24daf.definition.url
            .replace('{appointment}', parsedArgs.appointment.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\AppointmentController::update
* @see app/Http/Controllers/Api/AppointmentController.php:40
* @route '/api/appointments/{appointment}'
*/
update4c7d6b2f0bc04e6b0754839a51a24daf.put = (args: { appointment: number | { id: number } } | [appointment: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: update4c7d6b2f0bc04e6b0754839a51a24daf.url(args, options),
    method: 'put',
})

/**
* @see \App\Http\Controllers\Api\AppointmentController::update
* @see app/Http/Controllers/Api/AppointmentController.php:40
* @route '/api/appointments/{appointment}'
*/
const update4c7d6b2f0bc04e6b0754839a51a24dafForm = (args: { appointment: number | { id: number } } | [appointment: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: update4c7d6b2f0bc04e6b0754839a51a24daf.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\AppointmentController::update
* @see app/Http/Controllers/Api/AppointmentController.php:40
* @route '/api/appointments/{appointment}'
*/
update4c7d6b2f0bc04e6b0754839a51a24dafForm.put = (args: { appointment: number | { id: number } } | [appointment: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: update4c7d6b2f0bc04e6b0754839a51a24daf.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

update4c7d6b2f0bc04e6b0754839a51a24daf.form = update4c7d6b2f0bc04e6b0754839a51a24dafForm

/**
* Multiple routes resolve to \App\Http\Controllers\Api\AppointmentController::update, so this export is a
* dictionary keyed by URI rather than a callable. Call a specific route with `update['<uri>'](...)`,
* or import the route by name from your generated `routes/` directory.
*/
export const update = {
    '/api/mobile/appointments/{appointment}': update4e8bb100cec3ffb9fcb0eb4b95f0ab39,
    '/api/appointments/{appointment}': update4c7d6b2f0bc04e6b0754839a51a24daf,
}

/**
* @see \App\Http\Controllers\Api\AppointmentController::indexIntegrationAccounts
* @see app/Http/Controllers/Api/AppointmentController.php:69
* @route '/api/mobile/integration-accounts'
*/
const indexIntegrationAccountsfe91264e168dbd0671504b046392f749 = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: indexIntegrationAccountsfe91264e168dbd0671504b046392f749.url(options),
    method: 'get',
})

indexIntegrationAccountsfe91264e168dbd0671504b046392f749.definition = {
    methods: ["get","head"],
    url: '/api/mobile/integration-accounts',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Api\AppointmentController::indexIntegrationAccounts
* @see app/Http/Controllers/Api/AppointmentController.php:69
* @route '/api/mobile/integration-accounts'
*/
indexIntegrationAccountsfe91264e168dbd0671504b046392f749.url = (options?: RouteQueryOptions) => {
    return indexIntegrationAccountsfe91264e168dbd0671504b046392f749.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\AppointmentController::indexIntegrationAccounts
* @see app/Http/Controllers/Api/AppointmentController.php:69
* @route '/api/mobile/integration-accounts'
*/
indexIntegrationAccountsfe91264e168dbd0671504b046392f749.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: indexIntegrationAccountsfe91264e168dbd0671504b046392f749.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\AppointmentController::indexIntegrationAccounts
* @see app/Http/Controllers/Api/AppointmentController.php:69
* @route '/api/mobile/integration-accounts'
*/
indexIntegrationAccountsfe91264e168dbd0671504b046392f749.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: indexIntegrationAccountsfe91264e168dbd0671504b046392f749.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Api\AppointmentController::indexIntegrationAccounts
* @see app/Http/Controllers/Api/AppointmentController.php:69
* @route '/api/mobile/integration-accounts'
*/
const indexIntegrationAccountsfe91264e168dbd0671504b046392f749Form = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: indexIntegrationAccountsfe91264e168dbd0671504b046392f749.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\AppointmentController::indexIntegrationAccounts
* @see app/Http/Controllers/Api/AppointmentController.php:69
* @route '/api/mobile/integration-accounts'
*/
indexIntegrationAccountsfe91264e168dbd0671504b046392f749Form.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: indexIntegrationAccountsfe91264e168dbd0671504b046392f749.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\AppointmentController::indexIntegrationAccounts
* @see app/Http/Controllers/Api/AppointmentController.php:69
* @route '/api/mobile/integration-accounts'
*/
indexIntegrationAccountsfe91264e168dbd0671504b046392f749Form.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: indexIntegrationAccountsfe91264e168dbd0671504b046392f749.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

indexIntegrationAccountsfe91264e168dbd0671504b046392f749.form = indexIntegrationAccountsfe91264e168dbd0671504b046392f749Form
/**
* @see \App\Http\Controllers\Api\AppointmentController::indexIntegrationAccounts
* @see app/Http/Controllers/Api/AppointmentController.php:69
* @route '/api/integration-accounts'
*/
const indexIntegrationAccounts1eb364c011eeb6fad325be584edcf20d = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: indexIntegrationAccounts1eb364c011eeb6fad325be584edcf20d.url(options),
    method: 'get',
})

indexIntegrationAccounts1eb364c011eeb6fad325be584edcf20d.definition = {
    methods: ["get","head"],
    url: '/api/integration-accounts',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Api\AppointmentController::indexIntegrationAccounts
* @see app/Http/Controllers/Api/AppointmentController.php:69
* @route '/api/integration-accounts'
*/
indexIntegrationAccounts1eb364c011eeb6fad325be584edcf20d.url = (options?: RouteQueryOptions) => {
    return indexIntegrationAccounts1eb364c011eeb6fad325be584edcf20d.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\AppointmentController::indexIntegrationAccounts
* @see app/Http/Controllers/Api/AppointmentController.php:69
* @route '/api/integration-accounts'
*/
indexIntegrationAccounts1eb364c011eeb6fad325be584edcf20d.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: indexIntegrationAccounts1eb364c011eeb6fad325be584edcf20d.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\AppointmentController::indexIntegrationAccounts
* @see app/Http/Controllers/Api/AppointmentController.php:69
* @route '/api/integration-accounts'
*/
indexIntegrationAccounts1eb364c011eeb6fad325be584edcf20d.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: indexIntegrationAccounts1eb364c011eeb6fad325be584edcf20d.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Api\AppointmentController::indexIntegrationAccounts
* @see app/Http/Controllers/Api/AppointmentController.php:69
* @route '/api/integration-accounts'
*/
const indexIntegrationAccounts1eb364c011eeb6fad325be584edcf20dForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: indexIntegrationAccounts1eb364c011eeb6fad325be584edcf20d.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\AppointmentController::indexIntegrationAccounts
* @see app/Http/Controllers/Api/AppointmentController.php:69
* @route '/api/integration-accounts'
*/
indexIntegrationAccounts1eb364c011eeb6fad325be584edcf20dForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: indexIntegrationAccounts1eb364c011eeb6fad325be584edcf20d.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\AppointmentController::indexIntegrationAccounts
* @see app/Http/Controllers/Api/AppointmentController.php:69
* @route '/api/integration-accounts'
*/
indexIntegrationAccounts1eb364c011eeb6fad325be584edcf20dForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: indexIntegrationAccounts1eb364c011eeb6fad325be584edcf20d.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

indexIntegrationAccounts1eb364c011eeb6fad325be584edcf20d.form = indexIntegrationAccounts1eb364c011eeb6fad325be584edcf20dForm

/**
* Multiple routes resolve to \App\Http\Controllers\Api\AppointmentController::indexIntegrationAccounts, so this export is a
* dictionary keyed by URI rather than a callable. Call a specific route with `indexIntegrationAccounts['<uri>'](...)`,
* or import the route by name from your generated `routes/` directory.
*/
export const indexIntegrationAccounts = {
    '/api/mobile/integration-accounts': indexIntegrationAccountsfe91264e168dbd0671504b046392f749,
    '/api/integration-accounts': indexIntegrationAccounts1eb364c011eeb6fad325be584edcf20d,
}

/**
* @see \App\Http\Controllers\Api\AppointmentController::storeIntegrationAccount
* @see app/Http/Controllers/Api/AppointmentController.php:57
* @route '/api/mobile/integration-accounts'
*/
const storeIntegrationAccountfe91264e168dbd0671504b046392f749 = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: storeIntegrationAccountfe91264e168dbd0671504b046392f749.url(options),
    method: 'post',
})

storeIntegrationAccountfe91264e168dbd0671504b046392f749.definition = {
    methods: ["post"],
    url: '/api/mobile/integration-accounts',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\AppointmentController::storeIntegrationAccount
* @see app/Http/Controllers/Api/AppointmentController.php:57
* @route '/api/mobile/integration-accounts'
*/
storeIntegrationAccountfe91264e168dbd0671504b046392f749.url = (options?: RouteQueryOptions) => {
    return storeIntegrationAccountfe91264e168dbd0671504b046392f749.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\AppointmentController::storeIntegrationAccount
* @see app/Http/Controllers/Api/AppointmentController.php:57
* @route '/api/mobile/integration-accounts'
*/
storeIntegrationAccountfe91264e168dbd0671504b046392f749.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: storeIntegrationAccountfe91264e168dbd0671504b046392f749.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\AppointmentController::storeIntegrationAccount
* @see app/Http/Controllers/Api/AppointmentController.php:57
* @route '/api/mobile/integration-accounts'
*/
const storeIntegrationAccountfe91264e168dbd0671504b046392f749Form = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: storeIntegrationAccountfe91264e168dbd0671504b046392f749.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\AppointmentController::storeIntegrationAccount
* @see app/Http/Controllers/Api/AppointmentController.php:57
* @route '/api/mobile/integration-accounts'
*/
storeIntegrationAccountfe91264e168dbd0671504b046392f749Form.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: storeIntegrationAccountfe91264e168dbd0671504b046392f749.url(options),
    method: 'post',
})

storeIntegrationAccountfe91264e168dbd0671504b046392f749.form = storeIntegrationAccountfe91264e168dbd0671504b046392f749Form
/**
* @see \App\Http\Controllers\Api\AppointmentController::storeIntegrationAccount
* @see app/Http/Controllers/Api/AppointmentController.php:57
* @route '/api/integration-accounts'
*/
const storeIntegrationAccount1eb364c011eeb6fad325be584edcf20d = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: storeIntegrationAccount1eb364c011eeb6fad325be584edcf20d.url(options),
    method: 'post',
})

storeIntegrationAccount1eb364c011eeb6fad325be584edcf20d.definition = {
    methods: ["post"],
    url: '/api/integration-accounts',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\AppointmentController::storeIntegrationAccount
* @see app/Http/Controllers/Api/AppointmentController.php:57
* @route '/api/integration-accounts'
*/
storeIntegrationAccount1eb364c011eeb6fad325be584edcf20d.url = (options?: RouteQueryOptions) => {
    return storeIntegrationAccount1eb364c011eeb6fad325be584edcf20d.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\AppointmentController::storeIntegrationAccount
* @see app/Http/Controllers/Api/AppointmentController.php:57
* @route '/api/integration-accounts'
*/
storeIntegrationAccount1eb364c011eeb6fad325be584edcf20d.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: storeIntegrationAccount1eb364c011eeb6fad325be584edcf20d.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\AppointmentController::storeIntegrationAccount
* @see app/Http/Controllers/Api/AppointmentController.php:57
* @route '/api/integration-accounts'
*/
const storeIntegrationAccount1eb364c011eeb6fad325be584edcf20dForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: storeIntegrationAccount1eb364c011eeb6fad325be584edcf20d.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\AppointmentController::storeIntegrationAccount
* @see app/Http/Controllers/Api/AppointmentController.php:57
* @route '/api/integration-accounts'
*/
storeIntegrationAccount1eb364c011eeb6fad325be584edcf20dForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: storeIntegrationAccount1eb364c011eeb6fad325be584edcf20d.url(options),
    method: 'post',
})

storeIntegrationAccount1eb364c011eeb6fad325be584edcf20d.form = storeIntegrationAccount1eb364c011eeb6fad325be584edcf20dForm

/**
* Multiple routes resolve to \App\Http\Controllers\Api\AppointmentController::storeIntegrationAccount, so this export is a
* dictionary keyed by URI rather than a callable. Call a specific route with `storeIntegrationAccount['<uri>'](...)`,
* or import the route by name from your generated `routes/` directory.
*/
export const storeIntegrationAccount = {
    '/api/mobile/integration-accounts': storeIntegrationAccountfe91264e168dbd0671504b046392f749,
    '/api/integration-accounts': storeIntegrationAccount1eb364c011eeb6fad325be584edcf20d,
}

const AppointmentController = { store, update, indexIntegrationAccounts, storeIntegrationAccount }

export default AppointmentController