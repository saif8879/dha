import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Api\MessageTemplateController::index
* @see app/Http/Controllers/Api/MessageTemplateController.php:19
* @route '/api/mobile/message-templates'
*/
const indexb22a8d8dfda442829a20571657c4b720 = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: indexb22a8d8dfda442829a20571657c4b720.url(options),
    method: 'get',
})

indexb22a8d8dfda442829a20571657c4b720.definition = {
    methods: ["get","head"],
    url: '/api/mobile/message-templates',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Api\MessageTemplateController::index
* @see app/Http/Controllers/Api/MessageTemplateController.php:19
* @route '/api/mobile/message-templates'
*/
indexb22a8d8dfda442829a20571657c4b720.url = (options?: RouteQueryOptions) => {
    return indexb22a8d8dfda442829a20571657c4b720.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\MessageTemplateController::index
* @see app/Http/Controllers/Api/MessageTemplateController.php:19
* @route '/api/mobile/message-templates'
*/
indexb22a8d8dfda442829a20571657c4b720.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: indexb22a8d8dfda442829a20571657c4b720.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\MessageTemplateController::index
* @see app/Http/Controllers/Api/MessageTemplateController.php:19
* @route '/api/mobile/message-templates'
*/
indexb22a8d8dfda442829a20571657c4b720.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: indexb22a8d8dfda442829a20571657c4b720.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Api\MessageTemplateController::index
* @see app/Http/Controllers/Api/MessageTemplateController.php:19
* @route '/api/mobile/message-templates'
*/
const indexb22a8d8dfda442829a20571657c4b720Form = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: indexb22a8d8dfda442829a20571657c4b720.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\MessageTemplateController::index
* @see app/Http/Controllers/Api/MessageTemplateController.php:19
* @route '/api/mobile/message-templates'
*/
indexb22a8d8dfda442829a20571657c4b720Form.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: indexb22a8d8dfda442829a20571657c4b720.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\MessageTemplateController::index
* @see app/Http/Controllers/Api/MessageTemplateController.php:19
* @route '/api/mobile/message-templates'
*/
indexb22a8d8dfda442829a20571657c4b720Form.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: indexb22a8d8dfda442829a20571657c4b720.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

indexb22a8d8dfda442829a20571657c4b720.form = indexb22a8d8dfda442829a20571657c4b720Form
/**
* @see \App\Http\Controllers\Api\MessageTemplateController::index
* @see app/Http/Controllers/Api/MessageTemplateController.php:19
* @route '/api/message-templates'
*/
const index134afbfc3120fedda45da3caabf12a5e = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index134afbfc3120fedda45da3caabf12a5e.url(options),
    method: 'get',
})

index134afbfc3120fedda45da3caabf12a5e.definition = {
    methods: ["get","head"],
    url: '/api/message-templates',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Api\MessageTemplateController::index
* @see app/Http/Controllers/Api/MessageTemplateController.php:19
* @route '/api/message-templates'
*/
index134afbfc3120fedda45da3caabf12a5e.url = (options?: RouteQueryOptions) => {
    return index134afbfc3120fedda45da3caabf12a5e.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\MessageTemplateController::index
* @see app/Http/Controllers/Api/MessageTemplateController.php:19
* @route '/api/message-templates'
*/
index134afbfc3120fedda45da3caabf12a5e.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index134afbfc3120fedda45da3caabf12a5e.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\MessageTemplateController::index
* @see app/Http/Controllers/Api/MessageTemplateController.php:19
* @route '/api/message-templates'
*/
index134afbfc3120fedda45da3caabf12a5e.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index134afbfc3120fedda45da3caabf12a5e.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Api\MessageTemplateController::index
* @see app/Http/Controllers/Api/MessageTemplateController.php:19
* @route '/api/message-templates'
*/
const index134afbfc3120fedda45da3caabf12a5eForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index134afbfc3120fedda45da3caabf12a5e.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\MessageTemplateController::index
* @see app/Http/Controllers/Api/MessageTemplateController.php:19
* @route '/api/message-templates'
*/
index134afbfc3120fedda45da3caabf12a5eForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index134afbfc3120fedda45da3caabf12a5e.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\MessageTemplateController::index
* @see app/Http/Controllers/Api/MessageTemplateController.php:19
* @route '/api/message-templates'
*/
index134afbfc3120fedda45da3caabf12a5eForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index134afbfc3120fedda45da3caabf12a5e.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

index134afbfc3120fedda45da3caabf12a5e.form = index134afbfc3120fedda45da3caabf12a5eForm

/**
* Multiple routes resolve to \App\Http\Controllers\Api\MessageTemplateController::index, so this export is a
* dictionary keyed by URI rather than a callable. Call a specific route with `index['<uri>'](...)`,
* or import the route by name from your generated `routes/` directory.
*/
export const index = {
    '/api/mobile/message-templates': indexb22a8d8dfda442829a20571657c4b720,
    '/api/message-templates': index134afbfc3120fedda45da3caabf12a5e,
}

/**
* @see \App\Http\Controllers\Api\MessageTemplateController::store
* @see app/Http/Controllers/Api/MessageTemplateController.php:26
* @route '/api/mobile/message-templates'
*/
const storeb22a8d8dfda442829a20571657c4b720 = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: storeb22a8d8dfda442829a20571657c4b720.url(options),
    method: 'post',
})

storeb22a8d8dfda442829a20571657c4b720.definition = {
    methods: ["post"],
    url: '/api/mobile/message-templates',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\MessageTemplateController::store
* @see app/Http/Controllers/Api/MessageTemplateController.php:26
* @route '/api/mobile/message-templates'
*/
storeb22a8d8dfda442829a20571657c4b720.url = (options?: RouteQueryOptions) => {
    return storeb22a8d8dfda442829a20571657c4b720.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\MessageTemplateController::store
* @see app/Http/Controllers/Api/MessageTemplateController.php:26
* @route '/api/mobile/message-templates'
*/
storeb22a8d8dfda442829a20571657c4b720.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: storeb22a8d8dfda442829a20571657c4b720.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\MessageTemplateController::store
* @see app/Http/Controllers/Api/MessageTemplateController.php:26
* @route '/api/mobile/message-templates'
*/
const storeb22a8d8dfda442829a20571657c4b720Form = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: storeb22a8d8dfda442829a20571657c4b720.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\MessageTemplateController::store
* @see app/Http/Controllers/Api/MessageTemplateController.php:26
* @route '/api/mobile/message-templates'
*/
storeb22a8d8dfda442829a20571657c4b720Form.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: storeb22a8d8dfda442829a20571657c4b720.url(options),
    method: 'post',
})

storeb22a8d8dfda442829a20571657c4b720.form = storeb22a8d8dfda442829a20571657c4b720Form
/**
* @see \App\Http\Controllers\Api\MessageTemplateController::store
* @see app/Http/Controllers/Api/MessageTemplateController.php:26
* @route '/api/message-templates'
*/
const store134afbfc3120fedda45da3caabf12a5e = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store134afbfc3120fedda45da3caabf12a5e.url(options),
    method: 'post',
})

store134afbfc3120fedda45da3caabf12a5e.definition = {
    methods: ["post"],
    url: '/api/message-templates',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\MessageTemplateController::store
* @see app/Http/Controllers/Api/MessageTemplateController.php:26
* @route '/api/message-templates'
*/
store134afbfc3120fedda45da3caabf12a5e.url = (options?: RouteQueryOptions) => {
    return store134afbfc3120fedda45da3caabf12a5e.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\MessageTemplateController::store
* @see app/Http/Controllers/Api/MessageTemplateController.php:26
* @route '/api/message-templates'
*/
store134afbfc3120fedda45da3caabf12a5e.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store134afbfc3120fedda45da3caabf12a5e.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\MessageTemplateController::store
* @see app/Http/Controllers/Api/MessageTemplateController.php:26
* @route '/api/message-templates'
*/
const store134afbfc3120fedda45da3caabf12a5eForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store134afbfc3120fedda45da3caabf12a5e.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\MessageTemplateController::store
* @see app/Http/Controllers/Api/MessageTemplateController.php:26
* @route '/api/message-templates'
*/
store134afbfc3120fedda45da3caabf12a5eForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store134afbfc3120fedda45da3caabf12a5e.url(options),
    method: 'post',
})

store134afbfc3120fedda45da3caabf12a5e.form = store134afbfc3120fedda45da3caabf12a5eForm

/**
* Multiple routes resolve to \App\Http\Controllers\Api\MessageTemplateController::store, so this export is a
* dictionary keyed by URI rather than a callable. Call a specific route with `store['<uri>'](...)`,
* or import the route by name from your generated `routes/` directory.
*/
export const store = {
    '/api/mobile/message-templates': storeb22a8d8dfda442829a20571657c4b720,
    '/api/message-templates': store134afbfc3120fedda45da3caabf12a5e,
}

/**
* @see \App\Http\Controllers\Api\MessageTemplateController::generateViaAi
* @see app/Http/Controllers/Api/MessageTemplateController.php:42
* @route '/api/mobile/message-templates/generate'
*/
const generateViaAi322f9545b6733667244e49a0f23b2c61 = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: generateViaAi322f9545b6733667244e49a0f23b2c61.url(options),
    method: 'post',
})

generateViaAi322f9545b6733667244e49a0f23b2c61.definition = {
    methods: ["post"],
    url: '/api/mobile/message-templates/generate',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\MessageTemplateController::generateViaAi
* @see app/Http/Controllers/Api/MessageTemplateController.php:42
* @route '/api/mobile/message-templates/generate'
*/
generateViaAi322f9545b6733667244e49a0f23b2c61.url = (options?: RouteQueryOptions) => {
    return generateViaAi322f9545b6733667244e49a0f23b2c61.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\MessageTemplateController::generateViaAi
* @see app/Http/Controllers/Api/MessageTemplateController.php:42
* @route '/api/mobile/message-templates/generate'
*/
generateViaAi322f9545b6733667244e49a0f23b2c61.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: generateViaAi322f9545b6733667244e49a0f23b2c61.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\MessageTemplateController::generateViaAi
* @see app/Http/Controllers/Api/MessageTemplateController.php:42
* @route '/api/mobile/message-templates/generate'
*/
const generateViaAi322f9545b6733667244e49a0f23b2c61Form = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: generateViaAi322f9545b6733667244e49a0f23b2c61.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\MessageTemplateController::generateViaAi
* @see app/Http/Controllers/Api/MessageTemplateController.php:42
* @route '/api/mobile/message-templates/generate'
*/
generateViaAi322f9545b6733667244e49a0f23b2c61Form.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: generateViaAi322f9545b6733667244e49a0f23b2c61.url(options),
    method: 'post',
})

generateViaAi322f9545b6733667244e49a0f23b2c61.form = generateViaAi322f9545b6733667244e49a0f23b2c61Form
/**
* @see \App\Http\Controllers\Api\MessageTemplateController::generateViaAi
* @see app/Http/Controllers/Api/MessageTemplateController.php:42
* @route '/api/message-templates/generate'
*/
const generateViaAia9845bed1b496cf15a9b4cbef79f222e = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: generateViaAia9845bed1b496cf15a9b4cbef79f222e.url(options),
    method: 'post',
})

generateViaAia9845bed1b496cf15a9b4cbef79f222e.definition = {
    methods: ["post"],
    url: '/api/message-templates/generate',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\MessageTemplateController::generateViaAi
* @see app/Http/Controllers/Api/MessageTemplateController.php:42
* @route '/api/message-templates/generate'
*/
generateViaAia9845bed1b496cf15a9b4cbef79f222e.url = (options?: RouteQueryOptions) => {
    return generateViaAia9845bed1b496cf15a9b4cbef79f222e.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\MessageTemplateController::generateViaAi
* @see app/Http/Controllers/Api/MessageTemplateController.php:42
* @route '/api/message-templates/generate'
*/
generateViaAia9845bed1b496cf15a9b4cbef79f222e.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: generateViaAia9845bed1b496cf15a9b4cbef79f222e.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\MessageTemplateController::generateViaAi
* @see app/Http/Controllers/Api/MessageTemplateController.php:42
* @route '/api/message-templates/generate'
*/
const generateViaAia9845bed1b496cf15a9b4cbef79f222eForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: generateViaAia9845bed1b496cf15a9b4cbef79f222e.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\MessageTemplateController::generateViaAi
* @see app/Http/Controllers/Api/MessageTemplateController.php:42
* @route '/api/message-templates/generate'
*/
generateViaAia9845bed1b496cf15a9b4cbef79f222eForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: generateViaAia9845bed1b496cf15a9b4cbef79f222e.url(options),
    method: 'post',
})

generateViaAia9845bed1b496cf15a9b4cbef79f222e.form = generateViaAia9845bed1b496cf15a9b4cbef79f222eForm

/**
* Multiple routes resolve to \App\Http\Controllers\Api\MessageTemplateController::generateViaAi, so this export is a
* dictionary keyed by URI rather than a callable. Call a specific route with `generateViaAi['<uri>'](...)`,
* or import the route by name from your generated `routes/` directory.
*/
export const generateViaAi = {
    '/api/mobile/message-templates/generate': generateViaAi322f9545b6733667244e49a0f23b2c61,
    '/api/message-templates/generate': generateViaAia9845bed1b496cf15a9b4cbef79f222e,
}

/**
* @see \App\Http\Controllers\Api\MessageTemplateController::send
* @see app/Http/Controllers/Api/MessageTemplateController.php:67
* @route '/api/mobile/conversations/{conversation}/message-templates/{messageTemplate}/send'
*/
const send3e2b6a31649184f82fa6ca3b43b2df42 = (args: { conversation: number | { id: number }, messageTemplate: number | { id: number } } | [conversation: number | { id: number }, messageTemplate: number | { id: number } ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: send3e2b6a31649184f82fa6ca3b43b2df42.url(args, options),
    method: 'post',
})

send3e2b6a31649184f82fa6ca3b43b2df42.definition = {
    methods: ["post"],
    url: '/api/mobile/conversations/{conversation}/message-templates/{messageTemplate}/send',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\MessageTemplateController::send
* @see app/Http/Controllers/Api/MessageTemplateController.php:67
* @route '/api/mobile/conversations/{conversation}/message-templates/{messageTemplate}/send'
*/
send3e2b6a31649184f82fa6ca3b43b2df42.url = (args: { conversation: number | { id: number }, messageTemplate: number | { id: number } } | [conversation: number | { id: number }, messageTemplate: number | { id: number } ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            conversation: args[0],
            messageTemplate: args[1],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        conversation: typeof args.conversation === 'object'
        ? args.conversation.id
        : args.conversation,
        messageTemplate: typeof args.messageTemplate === 'object'
        ? args.messageTemplate.id
        : args.messageTemplate,
    }

    return send3e2b6a31649184f82fa6ca3b43b2df42.definition.url
            .replace('{conversation}', parsedArgs.conversation.toString())
            .replace('{messageTemplate}', parsedArgs.messageTemplate.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\MessageTemplateController::send
* @see app/Http/Controllers/Api/MessageTemplateController.php:67
* @route '/api/mobile/conversations/{conversation}/message-templates/{messageTemplate}/send'
*/
send3e2b6a31649184f82fa6ca3b43b2df42.post = (args: { conversation: number | { id: number }, messageTemplate: number | { id: number } } | [conversation: number | { id: number }, messageTemplate: number | { id: number } ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: send3e2b6a31649184f82fa6ca3b43b2df42.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\MessageTemplateController::send
* @see app/Http/Controllers/Api/MessageTemplateController.php:67
* @route '/api/mobile/conversations/{conversation}/message-templates/{messageTemplate}/send'
*/
const send3e2b6a31649184f82fa6ca3b43b2df42Form = (args: { conversation: number | { id: number }, messageTemplate: number | { id: number } } | [conversation: number | { id: number }, messageTemplate: number | { id: number } ], options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: send3e2b6a31649184f82fa6ca3b43b2df42.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\MessageTemplateController::send
* @see app/Http/Controllers/Api/MessageTemplateController.php:67
* @route '/api/mobile/conversations/{conversation}/message-templates/{messageTemplate}/send'
*/
send3e2b6a31649184f82fa6ca3b43b2df42Form.post = (args: { conversation: number | { id: number }, messageTemplate: number | { id: number } } | [conversation: number | { id: number }, messageTemplate: number | { id: number } ], options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: send3e2b6a31649184f82fa6ca3b43b2df42.url(args, options),
    method: 'post',
})

send3e2b6a31649184f82fa6ca3b43b2df42.form = send3e2b6a31649184f82fa6ca3b43b2df42Form
/**
* @see \App\Http\Controllers\Api\MessageTemplateController::send
* @see app/Http/Controllers/Api/MessageTemplateController.php:67
* @route '/api/conversations/{conversation}/message-templates/{messageTemplate}/send'
*/
const send3cb01df73dac33455165dfdef5079304 = (args: { conversation: number | { id: number }, messageTemplate: number | { id: number } } | [conversation: number | { id: number }, messageTemplate: number | { id: number } ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: send3cb01df73dac33455165dfdef5079304.url(args, options),
    method: 'post',
})

send3cb01df73dac33455165dfdef5079304.definition = {
    methods: ["post"],
    url: '/api/conversations/{conversation}/message-templates/{messageTemplate}/send',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\MessageTemplateController::send
* @see app/Http/Controllers/Api/MessageTemplateController.php:67
* @route '/api/conversations/{conversation}/message-templates/{messageTemplate}/send'
*/
send3cb01df73dac33455165dfdef5079304.url = (args: { conversation: number | { id: number }, messageTemplate: number | { id: number } } | [conversation: number | { id: number }, messageTemplate: number | { id: number } ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            conversation: args[0],
            messageTemplate: args[1],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        conversation: typeof args.conversation === 'object'
        ? args.conversation.id
        : args.conversation,
        messageTemplate: typeof args.messageTemplate === 'object'
        ? args.messageTemplate.id
        : args.messageTemplate,
    }

    return send3cb01df73dac33455165dfdef5079304.definition.url
            .replace('{conversation}', parsedArgs.conversation.toString())
            .replace('{messageTemplate}', parsedArgs.messageTemplate.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\MessageTemplateController::send
* @see app/Http/Controllers/Api/MessageTemplateController.php:67
* @route '/api/conversations/{conversation}/message-templates/{messageTemplate}/send'
*/
send3cb01df73dac33455165dfdef5079304.post = (args: { conversation: number | { id: number }, messageTemplate: number | { id: number } } | [conversation: number | { id: number }, messageTemplate: number | { id: number } ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: send3cb01df73dac33455165dfdef5079304.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\MessageTemplateController::send
* @see app/Http/Controllers/Api/MessageTemplateController.php:67
* @route '/api/conversations/{conversation}/message-templates/{messageTemplate}/send'
*/
const send3cb01df73dac33455165dfdef5079304Form = (args: { conversation: number | { id: number }, messageTemplate: number | { id: number } } | [conversation: number | { id: number }, messageTemplate: number | { id: number } ], options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: send3cb01df73dac33455165dfdef5079304.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\MessageTemplateController::send
* @see app/Http/Controllers/Api/MessageTemplateController.php:67
* @route '/api/conversations/{conversation}/message-templates/{messageTemplate}/send'
*/
send3cb01df73dac33455165dfdef5079304Form.post = (args: { conversation: number | { id: number }, messageTemplate: number | { id: number } } | [conversation: number | { id: number }, messageTemplate: number | { id: number } ], options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: send3cb01df73dac33455165dfdef5079304.url(args, options),
    method: 'post',
})

send3cb01df73dac33455165dfdef5079304.form = send3cb01df73dac33455165dfdef5079304Form

/**
* Multiple routes resolve to \App\Http\Controllers\Api\MessageTemplateController::send, so this export is a
* dictionary keyed by URI rather than a callable. Call a specific route with `send['<uri>'](...)`,
* or import the route by name from your generated `routes/` directory.
*/
export const send = {
    '/api/mobile/conversations/{conversation}/message-templates/{messageTemplate}/send': send3e2b6a31649184f82fa6ca3b43b2df42,
    '/api/conversations/{conversation}/message-templates/{messageTemplate}/send': send3cb01df73dac33455165dfdef5079304,
}

const MessageTemplateController = { index, store, generateViaAi, send }

export default MessageTemplateController