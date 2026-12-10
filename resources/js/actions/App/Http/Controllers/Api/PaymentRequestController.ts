import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Api\PaymentRequestController::store
* @see app/Http/Controllers/Api/PaymentRequestController.php:15
* @route '/api/mobile/conversations/{conversation}/payment-requests'
*/
const storeaeb719a063b3f1522ca83925eaa39315 = (args: { conversation: number | { id: number } } | [conversation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: storeaeb719a063b3f1522ca83925eaa39315.url(args, options),
    method: 'post',
})

storeaeb719a063b3f1522ca83925eaa39315.definition = {
    methods: ["post"],
    url: '/api/mobile/conversations/{conversation}/payment-requests',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\PaymentRequestController::store
* @see app/Http/Controllers/Api/PaymentRequestController.php:15
* @route '/api/mobile/conversations/{conversation}/payment-requests'
*/
storeaeb719a063b3f1522ca83925eaa39315.url = (args: { conversation: number | { id: number } } | [conversation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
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

    return storeaeb719a063b3f1522ca83925eaa39315.definition.url
            .replace('{conversation}', parsedArgs.conversation.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\PaymentRequestController::store
* @see app/Http/Controllers/Api/PaymentRequestController.php:15
* @route '/api/mobile/conversations/{conversation}/payment-requests'
*/
storeaeb719a063b3f1522ca83925eaa39315.post = (args: { conversation: number | { id: number } } | [conversation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: storeaeb719a063b3f1522ca83925eaa39315.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\PaymentRequestController::store
* @see app/Http/Controllers/Api/PaymentRequestController.php:15
* @route '/api/mobile/conversations/{conversation}/payment-requests'
*/
const storeaeb719a063b3f1522ca83925eaa39315Form = (args: { conversation: number | { id: number } } | [conversation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: storeaeb719a063b3f1522ca83925eaa39315.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\PaymentRequestController::store
* @see app/Http/Controllers/Api/PaymentRequestController.php:15
* @route '/api/mobile/conversations/{conversation}/payment-requests'
*/
storeaeb719a063b3f1522ca83925eaa39315Form.post = (args: { conversation: number | { id: number } } | [conversation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: storeaeb719a063b3f1522ca83925eaa39315.url(args, options),
    method: 'post',
})

storeaeb719a063b3f1522ca83925eaa39315.form = storeaeb719a063b3f1522ca83925eaa39315Form
/**
* @see \App\Http\Controllers\Api\PaymentRequestController::store
* @see app/Http/Controllers/Api/PaymentRequestController.php:15
* @route '/api/conversations/{conversation}/payment-requests'
*/
const store1424389d765c6b98aabffcb226e93e94 = (args: { conversation: number | { id: number } } | [conversation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store1424389d765c6b98aabffcb226e93e94.url(args, options),
    method: 'post',
})

store1424389d765c6b98aabffcb226e93e94.definition = {
    methods: ["post"],
    url: '/api/conversations/{conversation}/payment-requests',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\PaymentRequestController::store
* @see app/Http/Controllers/Api/PaymentRequestController.php:15
* @route '/api/conversations/{conversation}/payment-requests'
*/
store1424389d765c6b98aabffcb226e93e94.url = (args: { conversation: number | { id: number } } | [conversation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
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

    return store1424389d765c6b98aabffcb226e93e94.definition.url
            .replace('{conversation}', parsedArgs.conversation.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\PaymentRequestController::store
* @see app/Http/Controllers/Api/PaymentRequestController.php:15
* @route '/api/conversations/{conversation}/payment-requests'
*/
store1424389d765c6b98aabffcb226e93e94.post = (args: { conversation: number | { id: number } } | [conversation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store1424389d765c6b98aabffcb226e93e94.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\PaymentRequestController::store
* @see app/Http/Controllers/Api/PaymentRequestController.php:15
* @route '/api/conversations/{conversation}/payment-requests'
*/
const store1424389d765c6b98aabffcb226e93e94Form = (args: { conversation: number | { id: number } } | [conversation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store1424389d765c6b98aabffcb226e93e94.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\PaymentRequestController::store
* @see app/Http/Controllers/Api/PaymentRequestController.php:15
* @route '/api/conversations/{conversation}/payment-requests'
*/
store1424389d765c6b98aabffcb226e93e94Form.post = (args: { conversation: number | { id: number } } | [conversation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store1424389d765c6b98aabffcb226e93e94.url(args, options),
    method: 'post',
})

store1424389d765c6b98aabffcb226e93e94.form = store1424389d765c6b98aabffcb226e93e94Form

/**
* Multiple routes resolve to \App\Http\Controllers\Api\PaymentRequestController::store, so this export is a
* dictionary keyed by URI rather than a callable. Call a specific route with `store['<uri>'](...)`,
* or import the route by name from your generated `routes/` directory.
*/
export const store = {
    '/api/mobile/conversations/{conversation}/payment-requests': storeaeb719a063b3f1522ca83925eaa39315,
    '/api/conversations/{conversation}/payment-requests': store1424389d765c6b98aabffcb226e93e94,
}

/**
* @see \App\Http\Controllers\Api\PaymentRequestController::send
* @see app/Http/Controllers/Api/PaymentRequestController.php:30
* @route '/api/mobile/payment-requests/{paymentRequest}/send'
*/
const send8baf2c9af53ac16f3c5abc8becbca264 = (args: { paymentRequest: number | { id: number } } | [paymentRequest: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: send8baf2c9af53ac16f3c5abc8becbca264.url(args, options),
    method: 'post',
})

send8baf2c9af53ac16f3c5abc8becbca264.definition = {
    methods: ["post"],
    url: '/api/mobile/payment-requests/{paymentRequest}/send',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\PaymentRequestController::send
* @see app/Http/Controllers/Api/PaymentRequestController.php:30
* @route '/api/mobile/payment-requests/{paymentRequest}/send'
*/
send8baf2c9af53ac16f3c5abc8becbca264.url = (args: { paymentRequest: number | { id: number } } | [paymentRequest: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { paymentRequest: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { paymentRequest: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            paymentRequest: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        paymentRequest: typeof args.paymentRequest === 'object'
        ? args.paymentRequest.id
        : args.paymentRequest,
    }

    return send8baf2c9af53ac16f3c5abc8becbca264.definition.url
            .replace('{paymentRequest}', parsedArgs.paymentRequest.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\PaymentRequestController::send
* @see app/Http/Controllers/Api/PaymentRequestController.php:30
* @route '/api/mobile/payment-requests/{paymentRequest}/send'
*/
send8baf2c9af53ac16f3c5abc8becbca264.post = (args: { paymentRequest: number | { id: number } } | [paymentRequest: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: send8baf2c9af53ac16f3c5abc8becbca264.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\PaymentRequestController::send
* @see app/Http/Controllers/Api/PaymentRequestController.php:30
* @route '/api/mobile/payment-requests/{paymentRequest}/send'
*/
const send8baf2c9af53ac16f3c5abc8becbca264Form = (args: { paymentRequest: number | { id: number } } | [paymentRequest: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: send8baf2c9af53ac16f3c5abc8becbca264.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\PaymentRequestController::send
* @see app/Http/Controllers/Api/PaymentRequestController.php:30
* @route '/api/mobile/payment-requests/{paymentRequest}/send'
*/
send8baf2c9af53ac16f3c5abc8becbca264Form.post = (args: { paymentRequest: number | { id: number } } | [paymentRequest: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: send8baf2c9af53ac16f3c5abc8becbca264.url(args, options),
    method: 'post',
})

send8baf2c9af53ac16f3c5abc8becbca264.form = send8baf2c9af53ac16f3c5abc8becbca264Form
/**
* @see \App\Http\Controllers\Api\PaymentRequestController::send
* @see app/Http/Controllers/Api/PaymentRequestController.php:30
* @route '/api/payment-requests/{paymentRequest}/send'
*/
const send70dbff92cf6d4c79cb12bcf1c549df84 = (args: { paymentRequest: number | { id: number } } | [paymentRequest: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: send70dbff92cf6d4c79cb12bcf1c549df84.url(args, options),
    method: 'post',
})

send70dbff92cf6d4c79cb12bcf1c549df84.definition = {
    methods: ["post"],
    url: '/api/payment-requests/{paymentRequest}/send',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\PaymentRequestController::send
* @see app/Http/Controllers/Api/PaymentRequestController.php:30
* @route '/api/payment-requests/{paymentRequest}/send'
*/
send70dbff92cf6d4c79cb12bcf1c549df84.url = (args: { paymentRequest: number | { id: number } } | [paymentRequest: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { paymentRequest: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { paymentRequest: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            paymentRequest: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        paymentRequest: typeof args.paymentRequest === 'object'
        ? args.paymentRequest.id
        : args.paymentRequest,
    }

    return send70dbff92cf6d4c79cb12bcf1c549df84.definition.url
            .replace('{paymentRequest}', parsedArgs.paymentRequest.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\PaymentRequestController::send
* @see app/Http/Controllers/Api/PaymentRequestController.php:30
* @route '/api/payment-requests/{paymentRequest}/send'
*/
send70dbff92cf6d4c79cb12bcf1c549df84.post = (args: { paymentRequest: number | { id: number } } | [paymentRequest: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: send70dbff92cf6d4c79cb12bcf1c549df84.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\PaymentRequestController::send
* @see app/Http/Controllers/Api/PaymentRequestController.php:30
* @route '/api/payment-requests/{paymentRequest}/send'
*/
const send70dbff92cf6d4c79cb12bcf1c549df84Form = (args: { paymentRequest: number | { id: number } } | [paymentRequest: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: send70dbff92cf6d4c79cb12bcf1c549df84.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\PaymentRequestController::send
* @see app/Http/Controllers/Api/PaymentRequestController.php:30
* @route '/api/payment-requests/{paymentRequest}/send'
*/
send70dbff92cf6d4c79cb12bcf1c549df84Form.post = (args: { paymentRequest: number | { id: number } } | [paymentRequest: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: send70dbff92cf6d4c79cb12bcf1c549df84.url(args, options),
    method: 'post',
})

send70dbff92cf6d4c79cb12bcf1c549df84.form = send70dbff92cf6d4c79cb12bcf1c549df84Form

/**
* Multiple routes resolve to \App\Http\Controllers\Api\PaymentRequestController::send, so this export is a
* dictionary keyed by URI rather than a callable. Call a specific route with `send['<uri>'](...)`,
* or import the route by name from your generated `routes/` directory.
*/
export const send = {
    '/api/mobile/payment-requests/{paymentRequest}/send': send8baf2c9af53ac16f3c5abc8becbca264,
    '/api/payment-requests/{paymentRequest}/send': send70dbff92cf6d4c79cb12bcf1c549df84,
}

/**
* @see \App\Http\Controllers\Api\PaymentRequestController::update
* @see app/Http/Controllers/Api/PaymentRequestController.php:37
* @route '/api/mobile/payment-requests/{paymentRequest}'
*/
const update546e3d64ddbf66a58243a8feb67f9034 = (args: { paymentRequest: number | { id: number } } | [paymentRequest: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: update546e3d64ddbf66a58243a8feb67f9034.url(args, options),
    method: 'put',
})

update546e3d64ddbf66a58243a8feb67f9034.definition = {
    methods: ["put"],
    url: '/api/mobile/payment-requests/{paymentRequest}',
} satisfies RouteDefinition<["put"]>

/**
* @see \App\Http\Controllers\Api\PaymentRequestController::update
* @see app/Http/Controllers/Api/PaymentRequestController.php:37
* @route '/api/mobile/payment-requests/{paymentRequest}'
*/
update546e3d64ddbf66a58243a8feb67f9034.url = (args: { paymentRequest: number | { id: number } } | [paymentRequest: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { paymentRequest: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { paymentRequest: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            paymentRequest: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        paymentRequest: typeof args.paymentRequest === 'object'
        ? args.paymentRequest.id
        : args.paymentRequest,
    }

    return update546e3d64ddbf66a58243a8feb67f9034.definition.url
            .replace('{paymentRequest}', parsedArgs.paymentRequest.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\PaymentRequestController::update
* @see app/Http/Controllers/Api/PaymentRequestController.php:37
* @route '/api/mobile/payment-requests/{paymentRequest}'
*/
update546e3d64ddbf66a58243a8feb67f9034.put = (args: { paymentRequest: number | { id: number } } | [paymentRequest: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: update546e3d64ddbf66a58243a8feb67f9034.url(args, options),
    method: 'put',
})

/**
* @see \App\Http\Controllers\Api\PaymentRequestController::update
* @see app/Http/Controllers/Api/PaymentRequestController.php:37
* @route '/api/mobile/payment-requests/{paymentRequest}'
*/
const update546e3d64ddbf66a58243a8feb67f9034Form = (args: { paymentRequest: number | { id: number } } | [paymentRequest: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: update546e3d64ddbf66a58243a8feb67f9034.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\PaymentRequestController::update
* @see app/Http/Controllers/Api/PaymentRequestController.php:37
* @route '/api/mobile/payment-requests/{paymentRequest}'
*/
update546e3d64ddbf66a58243a8feb67f9034Form.put = (args: { paymentRequest: number | { id: number } } | [paymentRequest: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: update546e3d64ddbf66a58243a8feb67f9034.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

update546e3d64ddbf66a58243a8feb67f9034.form = update546e3d64ddbf66a58243a8feb67f9034Form
/**
* @see \App\Http\Controllers\Api\PaymentRequestController::update
* @see app/Http/Controllers/Api/PaymentRequestController.php:37
* @route '/api/payment-requests/{paymentRequest}'
*/
const update801263ee8d383d84d7ffb3ef561ecf96 = (args: { paymentRequest: number | { id: number } } | [paymentRequest: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: update801263ee8d383d84d7ffb3ef561ecf96.url(args, options),
    method: 'put',
})

update801263ee8d383d84d7ffb3ef561ecf96.definition = {
    methods: ["put"],
    url: '/api/payment-requests/{paymentRequest}',
} satisfies RouteDefinition<["put"]>

/**
* @see \App\Http\Controllers\Api\PaymentRequestController::update
* @see app/Http/Controllers/Api/PaymentRequestController.php:37
* @route '/api/payment-requests/{paymentRequest}'
*/
update801263ee8d383d84d7ffb3ef561ecf96.url = (args: { paymentRequest: number | { id: number } } | [paymentRequest: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { paymentRequest: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { paymentRequest: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            paymentRequest: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        paymentRequest: typeof args.paymentRequest === 'object'
        ? args.paymentRequest.id
        : args.paymentRequest,
    }

    return update801263ee8d383d84d7ffb3ef561ecf96.definition.url
            .replace('{paymentRequest}', parsedArgs.paymentRequest.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\PaymentRequestController::update
* @see app/Http/Controllers/Api/PaymentRequestController.php:37
* @route '/api/payment-requests/{paymentRequest}'
*/
update801263ee8d383d84d7ffb3ef561ecf96.put = (args: { paymentRequest: number | { id: number } } | [paymentRequest: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: update801263ee8d383d84d7ffb3ef561ecf96.url(args, options),
    method: 'put',
})

/**
* @see \App\Http\Controllers\Api\PaymentRequestController::update
* @see app/Http/Controllers/Api/PaymentRequestController.php:37
* @route '/api/payment-requests/{paymentRequest}'
*/
const update801263ee8d383d84d7ffb3ef561ecf96Form = (args: { paymentRequest: number | { id: number } } | [paymentRequest: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: update801263ee8d383d84d7ffb3ef561ecf96.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\PaymentRequestController::update
* @see app/Http/Controllers/Api/PaymentRequestController.php:37
* @route '/api/payment-requests/{paymentRequest}'
*/
update801263ee8d383d84d7ffb3ef561ecf96Form.put = (args: { paymentRequest: number | { id: number } } | [paymentRequest: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: update801263ee8d383d84d7ffb3ef561ecf96.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

update801263ee8d383d84d7ffb3ef561ecf96.form = update801263ee8d383d84d7ffb3ef561ecf96Form

/**
* Multiple routes resolve to \App\Http\Controllers\Api\PaymentRequestController::update, so this export is a
* dictionary keyed by URI rather than a callable. Call a specific route with `update['<uri>'](...)`,
* or import the route by name from your generated `routes/` directory.
*/
export const update = {
    '/api/mobile/payment-requests/{paymentRequest}': update546e3d64ddbf66a58243a8feb67f9034,
    '/api/payment-requests/{paymentRequest}': update801263ee8d383d84d7ffb3ef561ecf96,
}

const PaymentRequestController = { store, send, update }

export default PaymentRequestController