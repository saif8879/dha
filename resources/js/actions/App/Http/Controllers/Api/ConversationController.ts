import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Api\ConversationController::index
* @see app/Http/Controllers/Api/ConversationController.php:28
* @route '/api/mobile/conversations'
*/
const indexd3bd7da20527516205ebb42ed4393b7c = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: indexd3bd7da20527516205ebb42ed4393b7c.url(options),
    method: 'get',
})

indexd3bd7da20527516205ebb42ed4393b7c.definition = {
    methods: ["get","head"],
    url: '/api/mobile/conversations',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Api\ConversationController::index
* @see app/Http/Controllers/Api/ConversationController.php:28
* @route '/api/mobile/conversations'
*/
indexd3bd7da20527516205ebb42ed4393b7c.url = (options?: RouteQueryOptions) => {
    return indexd3bd7da20527516205ebb42ed4393b7c.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\ConversationController::index
* @see app/Http/Controllers/Api/ConversationController.php:28
* @route '/api/mobile/conversations'
*/
indexd3bd7da20527516205ebb42ed4393b7c.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: indexd3bd7da20527516205ebb42ed4393b7c.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\ConversationController::index
* @see app/Http/Controllers/Api/ConversationController.php:28
* @route '/api/mobile/conversations'
*/
indexd3bd7da20527516205ebb42ed4393b7c.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: indexd3bd7da20527516205ebb42ed4393b7c.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Api\ConversationController::index
* @see app/Http/Controllers/Api/ConversationController.php:28
* @route '/api/mobile/conversations'
*/
const indexd3bd7da20527516205ebb42ed4393b7cForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: indexd3bd7da20527516205ebb42ed4393b7c.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\ConversationController::index
* @see app/Http/Controllers/Api/ConversationController.php:28
* @route '/api/mobile/conversations'
*/
indexd3bd7da20527516205ebb42ed4393b7cForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: indexd3bd7da20527516205ebb42ed4393b7c.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\ConversationController::index
* @see app/Http/Controllers/Api/ConversationController.php:28
* @route '/api/mobile/conversations'
*/
indexd3bd7da20527516205ebb42ed4393b7cForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: indexd3bd7da20527516205ebb42ed4393b7c.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

indexd3bd7da20527516205ebb42ed4393b7c.form = indexd3bd7da20527516205ebb42ed4393b7cForm
/**
* @see \App\Http\Controllers\Api\ConversationController::index
* @see app/Http/Controllers/Api/ConversationController.php:28
* @route '/api/conversations'
*/
const index42bc0b860a54b0c9e01fb63adc3b1a64 = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index42bc0b860a54b0c9e01fb63adc3b1a64.url(options),
    method: 'get',
})

index42bc0b860a54b0c9e01fb63adc3b1a64.definition = {
    methods: ["get","head"],
    url: '/api/conversations',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Api\ConversationController::index
* @see app/Http/Controllers/Api/ConversationController.php:28
* @route '/api/conversations'
*/
index42bc0b860a54b0c9e01fb63adc3b1a64.url = (options?: RouteQueryOptions) => {
    return index42bc0b860a54b0c9e01fb63adc3b1a64.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\ConversationController::index
* @see app/Http/Controllers/Api/ConversationController.php:28
* @route '/api/conversations'
*/
index42bc0b860a54b0c9e01fb63adc3b1a64.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index42bc0b860a54b0c9e01fb63adc3b1a64.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\ConversationController::index
* @see app/Http/Controllers/Api/ConversationController.php:28
* @route '/api/conversations'
*/
index42bc0b860a54b0c9e01fb63adc3b1a64.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index42bc0b860a54b0c9e01fb63adc3b1a64.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Api\ConversationController::index
* @see app/Http/Controllers/Api/ConversationController.php:28
* @route '/api/conversations'
*/
const index42bc0b860a54b0c9e01fb63adc3b1a64Form = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index42bc0b860a54b0c9e01fb63adc3b1a64.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\ConversationController::index
* @see app/Http/Controllers/Api/ConversationController.php:28
* @route '/api/conversations'
*/
index42bc0b860a54b0c9e01fb63adc3b1a64Form.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index42bc0b860a54b0c9e01fb63adc3b1a64.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\ConversationController::index
* @see app/Http/Controllers/Api/ConversationController.php:28
* @route '/api/conversations'
*/
index42bc0b860a54b0c9e01fb63adc3b1a64Form.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index42bc0b860a54b0c9e01fb63adc3b1a64.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

index42bc0b860a54b0c9e01fb63adc3b1a64.form = index42bc0b860a54b0c9e01fb63adc3b1a64Form

/**
* Multiple routes resolve to \App\Http\Controllers\Api\ConversationController::index, so this export is a
* dictionary keyed by URI rather than a callable. Call a specific route with `index['<uri>'](...)`,
* or import the route by name from your generated `routes/` directory.
*/
export const index = {
    '/api/mobile/conversations': indexd3bd7da20527516205ebb42ed4393b7c,
    '/api/conversations': index42bc0b860a54b0c9e01fb63adc3b1a64,
}

/**
* @see \App\Http\Controllers\Api\ConversationController::show
* @see app/Http/Controllers/Api/ConversationController.php:37
* @route '/api/mobile/conversations/{conversation}'
*/
const show1dbf93952ca74675f9d59b2d027b08c5 = (args: { conversation: number | { id: number } } | [conversation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show1dbf93952ca74675f9d59b2d027b08c5.url(args, options),
    method: 'get',
})

show1dbf93952ca74675f9d59b2d027b08c5.definition = {
    methods: ["get","head"],
    url: '/api/mobile/conversations/{conversation}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Api\ConversationController::show
* @see app/Http/Controllers/Api/ConversationController.php:37
* @route '/api/mobile/conversations/{conversation}'
*/
show1dbf93952ca74675f9d59b2d027b08c5.url = (args: { conversation: number | { id: number } } | [conversation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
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

    return show1dbf93952ca74675f9d59b2d027b08c5.definition.url
            .replace('{conversation}', parsedArgs.conversation.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\ConversationController::show
* @see app/Http/Controllers/Api/ConversationController.php:37
* @route '/api/mobile/conversations/{conversation}'
*/
show1dbf93952ca74675f9d59b2d027b08c5.get = (args: { conversation: number | { id: number } } | [conversation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show1dbf93952ca74675f9d59b2d027b08c5.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\ConversationController::show
* @see app/Http/Controllers/Api/ConversationController.php:37
* @route '/api/mobile/conversations/{conversation}'
*/
show1dbf93952ca74675f9d59b2d027b08c5.head = (args: { conversation: number | { id: number } } | [conversation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: show1dbf93952ca74675f9d59b2d027b08c5.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Api\ConversationController::show
* @see app/Http/Controllers/Api/ConversationController.php:37
* @route '/api/mobile/conversations/{conversation}'
*/
const show1dbf93952ca74675f9d59b2d027b08c5Form = (args: { conversation: number | { id: number } } | [conversation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show1dbf93952ca74675f9d59b2d027b08c5.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\ConversationController::show
* @see app/Http/Controllers/Api/ConversationController.php:37
* @route '/api/mobile/conversations/{conversation}'
*/
show1dbf93952ca74675f9d59b2d027b08c5Form.get = (args: { conversation: number | { id: number } } | [conversation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show1dbf93952ca74675f9d59b2d027b08c5.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\ConversationController::show
* @see app/Http/Controllers/Api/ConversationController.php:37
* @route '/api/mobile/conversations/{conversation}'
*/
show1dbf93952ca74675f9d59b2d027b08c5Form.head = (args: { conversation: number | { id: number } } | [conversation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show1dbf93952ca74675f9d59b2d027b08c5.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

show1dbf93952ca74675f9d59b2d027b08c5.form = show1dbf93952ca74675f9d59b2d027b08c5Form
/**
* @see \App\Http\Controllers\Api\ConversationController::show
* @see app/Http/Controllers/Api/ConversationController.php:37
* @route '/api/conversations/{conversation}'
*/
const show7f8a476d993c769daa1cda9852507a95 = (args: { conversation: number | { id: number } } | [conversation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show7f8a476d993c769daa1cda9852507a95.url(args, options),
    method: 'get',
})

show7f8a476d993c769daa1cda9852507a95.definition = {
    methods: ["get","head"],
    url: '/api/conversations/{conversation}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Api\ConversationController::show
* @see app/Http/Controllers/Api/ConversationController.php:37
* @route '/api/conversations/{conversation}'
*/
show7f8a476d993c769daa1cda9852507a95.url = (args: { conversation: number | { id: number } } | [conversation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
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

    return show7f8a476d993c769daa1cda9852507a95.definition.url
            .replace('{conversation}', parsedArgs.conversation.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\ConversationController::show
* @see app/Http/Controllers/Api/ConversationController.php:37
* @route '/api/conversations/{conversation}'
*/
show7f8a476d993c769daa1cda9852507a95.get = (args: { conversation: number | { id: number } } | [conversation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show7f8a476d993c769daa1cda9852507a95.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\ConversationController::show
* @see app/Http/Controllers/Api/ConversationController.php:37
* @route '/api/conversations/{conversation}'
*/
show7f8a476d993c769daa1cda9852507a95.head = (args: { conversation: number | { id: number } } | [conversation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: show7f8a476d993c769daa1cda9852507a95.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Api\ConversationController::show
* @see app/Http/Controllers/Api/ConversationController.php:37
* @route '/api/conversations/{conversation}'
*/
const show7f8a476d993c769daa1cda9852507a95Form = (args: { conversation: number | { id: number } } | [conversation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show7f8a476d993c769daa1cda9852507a95.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\ConversationController::show
* @see app/Http/Controllers/Api/ConversationController.php:37
* @route '/api/conversations/{conversation}'
*/
show7f8a476d993c769daa1cda9852507a95Form.get = (args: { conversation: number | { id: number } } | [conversation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show7f8a476d993c769daa1cda9852507a95.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\ConversationController::show
* @see app/Http/Controllers/Api/ConversationController.php:37
* @route '/api/conversations/{conversation}'
*/
show7f8a476d993c769daa1cda9852507a95Form.head = (args: { conversation: number | { id: number } } | [conversation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show7f8a476d993c769daa1cda9852507a95.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

show7f8a476d993c769daa1cda9852507a95.form = show7f8a476d993c769daa1cda9852507a95Form

/**
* Multiple routes resolve to \App\Http\Controllers\Api\ConversationController::show, so this export is a
* dictionary keyed by URI rather than a callable. Call a specific route with `show['<uri>'](...)`,
* or import the route by name from your generated `routes/` directory.
*/
export const show = {
    '/api/mobile/conversations/{conversation}': show1dbf93952ca74675f9d59b2d027b08c5,
    '/api/conversations/{conversation}': show7f8a476d993c769daa1cda9852507a95,
}

/**
* @see \App\Http\Controllers\Api\ConversationController::media
* @see app/Http/Controllers/Api/ConversationController.php:226
* @route '/api/mobile/conversations/{conversation}/messages/{message}/media'
*/
const media543becaed6b4e5b9e44b628ba77e76c3 = (args: { conversation: number | { id: number }, message: number | { id: number } } | [conversation: number | { id: number }, message: number | { id: number } ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: media543becaed6b4e5b9e44b628ba77e76c3.url(args, options),
    method: 'get',
})

media543becaed6b4e5b9e44b628ba77e76c3.definition = {
    methods: ["get","head"],
    url: '/api/mobile/conversations/{conversation}/messages/{message}/media',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Api\ConversationController::media
* @see app/Http/Controllers/Api/ConversationController.php:226
* @route '/api/mobile/conversations/{conversation}/messages/{message}/media'
*/
media543becaed6b4e5b9e44b628ba77e76c3.url = (args: { conversation: number | { id: number }, message: number | { id: number } } | [conversation: number | { id: number }, message: number | { id: number } ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            conversation: args[0],
            message: args[1],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        conversation: typeof args.conversation === 'object'
        ? args.conversation.id
        : args.conversation,
        message: typeof args.message === 'object'
        ? args.message.id
        : args.message,
    }

    return media543becaed6b4e5b9e44b628ba77e76c3.definition.url
            .replace('{conversation}', parsedArgs.conversation.toString())
            .replace('{message}', parsedArgs.message.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\ConversationController::media
* @see app/Http/Controllers/Api/ConversationController.php:226
* @route '/api/mobile/conversations/{conversation}/messages/{message}/media'
*/
media543becaed6b4e5b9e44b628ba77e76c3.get = (args: { conversation: number | { id: number }, message: number | { id: number } } | [conversation: number | { id: number }, message: number | { id: number } ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: media543becaed6b4e5b9e44b628ba77e76c3.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\ConversationController::media
* @see app/Http/Controllers/Api/ConversationController.php:226
* @route '/api/mobile/conversations/{conversation}/messages/{message}/media'
*/
media543becaed6b4e5b9e44b628ba77e76c3.head = (args: { conversation: number | { id: number }, message: number | { id: number } } | [conversation: number | { id: number }, message: number | { id: number } ], options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: media543becaed6b4e5b9e44b628ba77e76c3.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Api\ConversationController::media
* @see app/Http/Controllers/Api/ConversationController.php:226
* @route '/api/mobile/conversations/{conversation}/messages/{message}/media'
*/
const media543becaed6b4e5b9e44b628ba77e76c3Form = (args: { conversation: number | { id: number }, message: number | { id: number } } | [conversation: number | { id: number }, message: number | { id: number } ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: media543becaed6b4e5b9e44b628ba77e76c3.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\ConversationController::media
* @see app/Http/Controllers/Api/ConversationController.php:226
* @route '/api/mobile/conversations/{conversation}/messages/{message}/media'
*/
media543becaed6b4e5b9e44b628ba77e76c3Form.get = (args: { conversation: number | { id: number }, message: number | { id: number } } | [conversation: number | { id: number }, message: number | { id: number } ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: media543becaed6b4e5b9e44b628ba77e76c3.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\ConversationController::media
* @see app/Http/Controllers/Api/ConversationController.php:226
* @route '/api/mobile/conversations/{conversation}/messages/{message}/media'
*/
media543becaed6b4e5b9e44b628ba77e76c3Form.head = (args: { conversation: number | { id: number }, message: number | { id: number } } | [conversation: number | { id: number }, message: number | { id: number } ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: media543becaed6b4e5b9e44b628ba77e76c3.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

media543becaed6b4e5b9e44b628ba77e76c3.form = media543becaed6b4e5b9e44b628ba77e76c3Form
/**
* @see \App\Http\Controllers\Api\ConversationController::media
* @see app/Http/Controllers/Api/ConversationController.php:226
* @route '/api/conversations/{conversation}/messages/{message}/media'
*/
const mediae2bd6efffcab0e2f9839c64e4415e6d5 = (args: { conversation: number | { id: number }, message: number | { id: number } } | [conversation: number | { id: number }, message: number | { id: number } ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: mediae2bd6efffcab0e2f9839c64e4415e6d5.url(args, options),
    method: 'get',
})

mediae2bd6efffcab0e2f9839c64e4415e6d5.definition = {
    methods: ["get","head"],
    url: '/api/conversations/{conversation}/messages/{message}/media',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Api\ConversationController::media
* @see app/Http/Controllers/Api/ConversationController.php:226
* @route '/api/conversations/{conversation}/messages/{message}/media'
*/
mediae2bd6efffcab0e2f9839c64e4415e6d5.url = (args: { conversation: number | { id: number }, message: number | { id: number } } | [conversation: number | { id: number }, message: number | { id: number } ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            conversation: args[0],
            message: args[1],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        conversation: typeof args.conversation === 'object'
        ? args.conversation.id
        : args.conversation,
        message: typeof args.message === 'object'
        ? args.message.id
        : args.message,
    }

    return mediae2bd6efffcab0e2f9839c64e4415e6d5.definition.url
            .replace('{conversation}', parsedArgs.conversation.toString())
            .replace('{message}', parsedArgs.message.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\ConversationController::media
* @see app/Http/Controllers/Api/ConversationController.php:226
* @route '/api/conversations/{conversation}/messages/{message}/media'
*/
mediae2bd6efffcab0e2f9839c64e4415e6d5.get = (args: { conversation: number | { id: number }, message: number | { id: number } } | [conversation: number | { id: number }, message: number | { id: number } ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: mediae2bd6efffcab0e2f9839c64e4415e6d5.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\ConversationController::media
* @see app/Http/Controllers/Api/ConversationController.php:226
* @route '/api/conversations/{conversation}/messages/{message}/media'
*/
mediae2bd6efffcab0e2f9839c64e4415e6d5.head = (args: { conversation: number | { id: number }, message: number | { id: number } } | [conversation: number | { id: number }, message: number | { id: number } ], options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: mediae2bd6efffcab0e2f9839c64e4415e6d5.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Api\ConversationController::media
* @see app/Http/Controllers/Api/ConversationController.php:226
* @route '/api/conversations/{conversation}/messages/{message}/media'
*/
const mediae2bd6efffcab0e2f9839c64e4415e6d5Form = (args: { conversation: number | { id: number }, message: number | { id: number } } | [conversation: number | { id: number }, message: number | { id: number } ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: mediae2bd6efffcab0e2f9839c64e4415e6d5.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\ConversationController::media
* @see app/Http/Controllers/Api/ConversationController.php:226
* @route '/api/conversations/{conversation}/messages/{message}/media'
*/
mediae2bd6efffcab0e2f9839c64e4415e6d5Form.get = (args: { conversation: number | { id: number }, message: number | { id: number } } | [conversation: number | { id: number }, message: number | { id: number } ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: mediae2bd6efffcab0e2f9839c64e4415e6d5.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\ConversationController::media
* @see app/Http/Controllers/Api/ConversationController.php:226
* @route '/api/conversations/{conversation}/messages/{message}/media'
*/
mediae2bd6efffcab0e2f9839c64e4415e6d5Form.head = (args: { conversation: number | { id: number }, message: number | { id: number } } | [conversation: number | { id: number }, message: number | { id: number } ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: mediae2bd6efffcab0e2f9839c64e4415e6d5.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

mediae2bd6efffcab0e2f9839c64e4415e6d5.form = mediae2bd6efffcab0e2f9839c64e4415e6d5Form

/**
* Multiple routes resolve to \App\Http\Controllers\Api\ConversationController::media, so this export is a
* dictionary keyed by URI rather than a callable. Call a specific route with `media['<uri>'](...)`,
* or import the route by name from your generated `routes/` directory.
*/
export const media = {
    '/api/mobile/conversations/{conversation}/messages/{message}/media': media543becaed6b4e5b9e44b628ba77e76c3,
    '/api/conversations/{conversation}/messages/{message}/media': mediae2bd6efffcab0e2f9839c64e4415e6d5,
}

/**
* @see \App\Http\Controllers\Api\ConversationController::update
* @see app/Http/Controllers/Api/ConversationController.php:62
* @route '/api/mobile/conversations/{conversation}'
*/
const update1dbf93952ca74675f9d59b2d027b08c5 = (args: { conversation: number | { id: number } } | [conversation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: update1dbf93952ca74675f9d59b2d027b08c5.url(args, options),
    method: 'put',
})

update1dbf93952ca74675f9d59b2d027b08c5.definition = {
    methods: ["put"],
    url: '/api/mobile/conversations/{conversation}',
} satisfies RouteDefinition<["put"]>

/**
* @see \App\Http\Controllers\Api\ConversationController::update
* @see app/Http/Controllers/Api/ConversationController.php:62
* @route '/api/mobile/conversations/{conversation}'
*/
update1dbf93952ca74675f9d59b2d027b08c5.url = (args: { conversation: number | { id: number } } | [conversation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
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

    return update1dbf93952ca74675f9d59b2d027b08c5.definition.url
            .replace('{conversation}', parsedArgs.conversation.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\ConversationController::update
* @see app/Http/Controllers/Api/ConversationController.php:62
* @route '/api/mobile/conversations/{conversation}'
*/
update1dbf93952ca74675f9d59b2d027b08c5.put = (args: { conversation: number | { id: number } } | [conversation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: update1dbf93952ca74675f9d59b2d027b08c5.url(args, options),
    method: 'put',
})

/**
* @see \App\Http\Controllers\Api\ConversationController::update
* @see app/Http/Controllers/Api/ConversationController.php:62
* @route '/api/mobile/conversations/{conversation}'
*/
const update1dbf93952ca74675f9d59b2d027b08c5Form = (args: { conversation: number | { id: number } } | [conversation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: update1dbf93952ca74675f9d59b2d027b08c5.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\ConversationController::update
* @see app/Http/Controllers/Api/ConversationController.php:62
* @route '/api/mobile/conversations/{conversation}'
*/
update1dbf93952ca74675f9d59b2d027b08c5Form.put = (args: { conversation: number | { id: number } } | [conversation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: update1dbf93952ca74675f9d59b2d027b08c5.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

update1dbf93952ca74675f9d59b2d027b08c5.form = update1dbf93952ca74675f9d59b2d027b08c5Form
/**
* @see \App\Http\Controllers\Api\ConversationController::update
* @see app/Http/Controllers/Api/ConversationController.php:62
* @route '/api/conversations/{conversation}'
*/
const update7f8a476d993c769daa1cda9852507a95 = (args: { conversation: number | { id: number } } | [conversation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: update7f8a476d993c769daa1cda9852507a95.url(args, options),
    method: 'put',
})

update7f8a476d993c769daa1cda9852507a95.definition = {
    methods: ["put"],
    url: '/api/conversations/{conversation}',
} satisfies RouteDefinition<["put"]>

/**
* @see \App\Http\Controllers\Api\ConversationController::update
* @see app/Http/Controllers/Api/ConversationController.php:62
* @route '/api/conversations/{conversation}'
*/
update7f8a476d993c769daa1cda9852507a95.url = (args: { conversation: number | { id: number } } | [conversation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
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

    return update7f8a476d993c769daa1cda9852507a95.definition.url
            .replace('{conversation}', parsedArgs.conversation.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\ConversationController::update
* @see app/Http/Controllers/Api/ConversationController.php:62
* @route '/api/conversations/{conversation}'
*/
update7f8a476d993c769daa1cda9852507a95.put = (args: { conversation: number | { id: number } } | [conversation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: update7f8a476d993c769daa1cda9852507a95.url(args, options),
    method: 'put',
})

/**
* @see \App\Http\Controllers\Api\ConversationController::update
* @see app/Http/Controllers/Api/ConversationController.php:62
* @route '/api/conversations/{conversation}'
*/
const update7f8a476d993c769daa1cda9852507a95Form = (args: { conversation: number | { id: number } } | [conversation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: update7f8a476d993c769daa1cda9852507a95.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\ConversationController::update
* @see app/Http/Controllers/Api/ConversationController.php:62
* @route '/api/conversations/{conversation}'
*/
update7f8a476d993c769daa1cda9852507a95Form.put = (args: { conversation: number | { id: number } } | [conversation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: update7f8a476d993c769daa1cda9852507a95.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

update7f8a476d993c769daa1cda9852507a95.form = update7f8a476d993c769daa1cda9852507a95Form

/**
* Multiple routes resolve to \App\Http\Controllers\Api\ConversationController::update, so this export is a
* dictionary keyed by URI rather than a callable. Call a specific route with `update['<uri>'](...)`,
* or import the route by name from your generated `routes/` directory.
*/
export const update = {
    '/api/mobile/conversations/{conversation}': update1dbf93952ca74675f9d59b2d027b08c5,
    '/api/conversations/{conversation}': update7f8a476d993c769daa1cda9852507a95,
}

/**
* @see \App\Http\Controllers\Api\ConversationController::reply
* @see app/Http/Controllers/Api/ConversationController.php:99
* @route '/api/mobile/conversations/{conversation}/reply'
*/
const replye0ac46c7e05d3898b67f2f0e3a5100ed = (args: { conversation: number | { id: number } } | [conversation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: replye0ac46c7e05d3898b67f2f0e3a5100ed.url(args, options),
    method: 'post',
})

replye0ac46c7e05d3898b67f2f0e3a5100ed.definition = {
    methods: ["post"],
    url: '/api/mobile/conversations/{conversation}/reply',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\ConversationController::reply
* @see app/Http/Controllers/Api/ConversationController.php:99
* @route '/api/mobile/conversations/{conversation}/reply'
*/
replye0ac46c7e05d3898b67f2f0e3a5100ed.url = (args: { conversation: number | { id: number } } | [conversation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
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

    return replye0ac46c7e05d3898b67f2f0e3a5100ed.definition.url
            .replace('{conversation}', parsedArgs.conversation.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\ConversationController::reply
* @see app/Http/Controllers/Api/ConversationController.php:99
* @route '/api/mobile/conversations/{conversation}/reply'
*/
replye0ac46c7e05d3898b67f2f0e3a5100ed.post = (args: { conversation: number | { id: number } } | [conversation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: replye0ac46c7e05d3898b67f2f0e3a5100ed.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\ConversationController::reply
* @see app/Http/Controllers/Api/ConversationController.php:99
* @route '/api/mobile/conversations/{conversation}/reply'
*/
const replye0ac46c7e05d3898b67f2f0e3a5100edForm = (args: { conversation: number | { id: number } } | [conversation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: replye0ac46c7e05d3898b67f2f0e3a5100ed.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\ConversationController::reply
* @see app/Http/Controllers/Api/ConversationController.php:99
* @route '/api/mobile/conversations/{conversation}/reply'
*/
replye0ac46c7e05d3898b67f2f0e3a5100edForm.post = (args: { conversation: number | { id: number } } | [conversation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: replye0ac46c7e05d3898b67f2f0e3a5100ed.url(args, options),
    method: 'post',
})

replye0ac46c7e05d3898b67f2f0e3a5100ed.form = replye0ac46c7e05d3898b67f2f0e3a5100edForm
/**
* @see \App\Http\Controllers\Api\ConversationController::reply
* @see app/Http/Controllers/Api/ConversationController.php:99
* @route '/api/conversations/{conversation}/reply'
*/
const reply79925a7017aecd5f1edc6b1497937578 = (args: { conversation: number | { id: number } } | [conversation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: reply79925a7017aecd5f1edc6b1497937578.url(args, options),
    method: 'post',
})

reply79925a7017aecd5f1edc6b1497937578.definition = {
    methods: ["post"],
    url: '/api/conversations/{conversation}/reply',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\ConversationController::reply
* @see app/Http/Controllers/Api/ConversationController.php:99
* @route '/api/conversations/{conversation}/reply'
*/
reply79925a7017aecd5f1edc6b1497937578.url = (args: { conversation: number | { id: number } } | [conversation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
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

    return reply79925a7017aecd5f1edc6b1497937578.definition.url
            .replace('{conversation}', parsedArgs.conversation.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\ConversationController::reply
* @see app/Http/Controllers/Api/ConversationController.php:99
* @route '/api/conversations/{conversation}/reply'
*/
reply79925a7017aecd5f1edc6b1497937578.post = (args: { conversation: number | { id: number } } | [conversation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: reply79925a7017aecd5f1edc6b1497937578.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\ConversationController::reply
* @see app/Http/Controllers/Api/ConversationController.php:99
* @route '/api/conversations/{conversation}/reply'
*/
const reply79925a7017aecd5f1edc6b1497937578Form = (args: { conversation: number | { id: number } } | [conversation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: reply79925a7017aecd5f1edc6b1497937578.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\ConversationController::reply
* @see app/Http/Controllers/Api/ConversationController.php:99
* @route '/api/conversations/{conversation}/reply'
*/
reply79925a7017aecd5f1edc6b1497937578Form.post = (args: { conversation: number | { id: number } } | [conversation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: reply79925a7017aecd5f1edc6b1497937578.url(args, options),
    method: 'post',
})

reply79925a7017aecd5f1edc6b1497937578.form = reply79925a7017aecd5f1edc6b1497937578Form

/**
* Multiple routes resolve to \App\Http\Controllers\Api\ConversationController::reply, so this export is a
* dictionary keyed by URI rather than a callable. Call a specific route with `reply['<uri>'](...)`,
* or import the route by name from your generated `routes/` directory.
*/
export const reply = {
    '/api/mobile/conversations/{conversation}/reply': replye0ac46c7e05d3898b67f2f0e3a5100ed,
    '/api/conversations/{conversation}/reply': reply79925a7017aecd5f1edc6b1497937578,
}

/**
* @see \App\Http\Controllers\Api\ConversationController::syncTags
* @see app/Http/Controllers/Api/ConversationController.php:153
* @route '/api/mobile/conversations/{conversation}/tags'
*/
const syncTags4c01d04d3c8f934894aa86e859c9f8ec = (args: { conversation: number | { id: number } } | [conversation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: syncTags4c01d04d3c8f934894aa86e859c9f8ec.url(args, options),
    method: 'put',
})

syncTags4c01d04d3c8f934894aa86e859c9f8ec.definition = {
    methods: ["put"],
    url: '/api/mobile/conversations/{conversation}/tags',
} satisfies RouteDefinition<["put"]>

/**
* @see \App\Http\Controllers\Api\ConversationController::syncTags
* @see app/Http/Controllers/Api/ConversationController.php:153
* @route '/api/mobile/conversations/{conversation}/tags'
*/
syncTags4c01d04d3c8f934894aa86e859c9f8ec.url = (args: { conversation: number | { id: number } } | [conversation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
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

    return syncTags4c01d04d3c8f934894aa86e859c9f8ec.definition.url
            .replace('{conversation}', parsedArgs.conversation.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\ConversationController::syncTags
* @see app/Http/Controllers/Api/ConversationController.php:153
* @route '/api/mobile/conversations/{conversation}/tags'
*/
syncTags4c01d04d3c8f934894aa86e859c9f8ec.put = (args: { conversation: number | { id: number } } | [conversation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: syncTags4c01d04d3c8f934894aa86e859c9f8ec.url(args, options),
    method: 'put',
})

/**
* @see \App\Http\Controllers\Api\ConversationController::syncTags
* @see app/Http/Controllers/Api/ConversationController.php:153
* @route '/api/mobile/conversations/{conversation}/tags'
*/
const syncTags4c01d04d3c8f934894aa86e859c9f8ecForm = (args: { conversation: number | { id: number } } | [conversation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: syncTags4c01d04d3c8f934894aa86e859c9f8ec.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\ConversationController::syncTags
* @see app/Http/Controllers/Api/ConversationController.php:153
* @route '/api/mobile/conversations/{conversation}/tags'
*/
syncTags4c01d04d3c8f934894aa86e859c9f8ecForm.put = (args: { conversation: number | { id: number } } | [conversation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: syncTags4c01d04d3c8f934894aa86e859c9f8ec.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

syncTags4c01d04d3c8f934894aa86e859c9f8ec.form = syncTags4c01d04d3c8f934894aa86e859c9f8ecForm
/**
* @see \App\Http\Controllers\Api\ConversationController::syncTags
* @see app/Http/Controllers/Api/ConversationController.php:153
* @route '/api/conversations/{conversation}/tags'
*/
const syncTagse88ed4214c8f55630668e069a7289836 = (args: { conversation: number | { id: number } } | [conversation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: syncTagse88ed4214c8f55630668e069a7289836.url(args, options),
    method: 'put',
})

syncTagse88ed4214c8f55630668e069a7289836.definition = {
    methods: ["put"],
    url: '/api/conversations/{conversation}/tags',
} satisfies RouteDefinition<["put"]>

/**
* @see \App\Http\Controllers\Api\ConversationController::syncTags
* @see app/Http/Controllers/Api/ConversationController.php:153
* @route '/api/conversations/{conversation}/tags'
*/
syncTagse88ed4214c8f55630668e069a7289836.url = (args: { conversation: number | { id: number } } | [conversation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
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

    return syncTagse88ed4214c8f55630668e069a7289836.definition.url
            .replace('{conversation}', parsedArgs.conversation.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\ConversationController::syncTags
* @see app/Http/Controllers/Api/ConversationController.php:153
* @route '/api/conversations/{conversation}/tags'
*/
syncTagse88ed4214c8f55630668e069a7289836.put = (args: { conversation: number | { id: number } } | [conversation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: syncTagse88ed4214c8f55630668e069a7289836.url(args, options),
    method: 'put',
})

/**
* @see \App\Http\Controllers\Api\ConversationController::syncTags
* @see app/Http/Controllers/Api/ConversationController.php:153
* @route '/api/conversations/{conversation}/tags'
*/
const syncTagse88ed4214c8f55630668e069a7289836Form = (args: { conversation: number | { id: number } } | [conversation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: syncTagse88ed4214c8f55630668e069a7289836.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\ConversationController::syncTags
* @see app/Http/Controllers/Api/ConversationController.php:153
* @route '/api/conversations/{conversation}/tags'
*/
syncTagse88ed4214c8f55630668e069a7289836Form.put = (args: { conversation: number | { id: number } } | [conversation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: syncTagse88ed4214c8f55630668e069a7289836.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

syncTagse88ed4214c8f55630668e069a7289836.form = syncTagse88ed4214c8f55630668e069a7289836Form

/**
* Multiple routes resolve to \App\Http\Controllers\Api\ConversationController::syncTags, so this export is a
* dictionary keyed by URI rather than a callable. Call a specific route with `syncTags['<uri>'](...)`,
* or import the route by name from your generated `routes/` directory.
*/
export const syncTags = {
    '/api/mobile/conversations/{conversation}/tags': syncTags4c01d04d3c8f934894aa86e859c9f8ec,
    '/api/conversations/{conversation}/tags': syncTagse88ed4214c8f55630668e069a7289836,
}

/**
* @see \App\Http\Controllers\Api\ConversationController::storeNote
* @see app/Http/Controllers/Api/ConversationController.php:175
* @route '/api/mobile/conversations/{conversation}/notes'
*/
const storeNote41f98b4fe1f37c3f30b9189e37e31a99 = (args: { conversation: number | { id: number } } | [conversation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: storeNote41f98b4fe1f37c3f30b9189e37e31a99.url(args, options),
    method: 'post',
})

storeNote41f98b4fe1f37c3f30b9189e37e31a99.definition = {
    methods: ["post"],
    url: '/api/mobile/conversations/{conversation}/notes',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\ConversationController::storeNote
* @see app/Http/Controllers/Api/ConversationController.php:175
* @route '/api/mobile/conversations/{conversation}/notes'
*/
storeNote41f98b4fe1f37c3f30b9189e37e31a99.url = (args: { conversation: number | { id: number } } | [conversation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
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

    return storeNote41f98b4fe1f37c3f30b9189e37e31a99.definition.url
            .replace('{conversation}', parsedArgs.conversation.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\ConversationController::storeNote
* @see app/Http/Controllers/Api/ConversationController.php:175
* @route '/api/mobile/conversations/{conversation}/notes'
*/
storeNote41f98b4fe1f37c3f30b9189e37e31a99.post = (args: { conversation: number | { id: number } } | [conversation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: storeNote41f98b4fe1f37c3f30b9189e37e31a99.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\ConversationController::storeNote
* @see app/Http/Controllers/Api/ConversationController.php:175
* @route '/api/mobile/conversations/{conversation}/notes'
*/
const storeNote41f98b4fe1f37c3f30b9189e37e31a99Form = (args: { conversation: number | { id: number } } | [conversation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: storeNote41f98b4fe1f37c3f30b9189e37e31a99.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\ConversationController::storeNote
* @see app/Http/Controllers/Api/ConversationController.php:175
* @route '/api/mobile/conversations/{conversation}/notes'
*/
storeNote41f98b4fe1f37c3f30b9189e37e31a99Form.post = (args: { conversation: number | { id: number } } | [conversation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: storeNote41f98b4fe1f37c3f30b9189e37e31a99.url(args, options),
    method: 'post',
})

storeNote41f98b4fe1f37c3f30b9189e37e31a99.form = storeNote41f98b4fe1f37c3f30b9189e37e31a99Form
/**
* @see \App\Http\Controllers\Api\ConversationController::storeNote
* @see app/Http/Controllers/Api/ConversationController.php:175
* @route '/api/conversations/{conversation}/notes'
*/
const storeNote1a58a2fd30f14c94f2e2133c865aff54 = (args: { conversation: number | { id: number } } | [conversation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: storeNote1a58a2fd30f14c94f2e2133c865aff54.url(args, options),
    method: 'post',
})

storeNote1a58a2fd30f14c94f2e2133c865aff54.definition = {
    methods: ["post"],
    url: '/api/conversations/{conversation}/notes',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\ConversationController::storeNote
* @see app/Http/Controllers/Api/ConversationController.php:175
* @route '/api/conversations/{conversation}/notes'
*/
storeNote1a58a2fd30f14c94f2e2133c865aff54.url = (args: { conversation: number | { id: number } } | [conversation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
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

    return storeNote1a58a2fd30f14c94f2e2133c865aff54.definition.url
            .replace('{conversation}', parsedArgs.conversation.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\ConversationController::storeNote
* @see app/Http/Controllers/Api/ConversationController.php:175
* @route '/api/conversations/{conversation}/notes'
*/
storeNote1a58a2fd30f14c94f2e2133c865aff54.post = (args: { conversation: number | { id: number } } | [conversation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: storeNote1a58a2fd30f14c94f2e2133c865aff54.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\ConversationController::storeNote
* @see app/Http/Controllers/Api/ConversationController.php:175
* @route '/api/conversations/{conversation}/notes'
*/
const storeNote1a58a2fd30f14c94f2e2133c865aff54Form = (args: { conversation: number | { id: number } } | [conversation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: storeNote1a58a2fd30f14c94f2e2133c865aff54.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\ConversationController::storeNote
* @see app/Http/Controllers/Api/ConversationController.php:175
* @route '/api/conversations/{conversation}/notes'
*/
storeNote1a58a2fd30f14c94f2e2133c865aff54Form.post = (args: { conversation: number | { id: number } } | [conversation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: storeNote1a58a2fd30f14c94f2e2133c865aff54.url(args, options),
    method: 'post',
})

storeNote1a58a2fd30f14c94f2e2133c865aff54.form = storeNote1a58a2fd30f14c94f2e2133c865aff54Form

/**
* Multiple routes resolve to \App\Http\Controllers\Api\ConversationController::storeNote, so this export is a
* dictionary keyed by URI rather than a callable. Call a specific route with `storeNote['<uri>'](...)`,
* or import the route by name from your generated `routes/` directory.
*/
export const storeNote = {
    '/api/mobile/conversations/{conversation}/notes': storeNote41f98b4fe1f37c3f30b9189e37e31a99,
    '/api/conversations/{conversation}/notes': storeNote1a58a2fd30f14c94f2e2133c865aff54,
}

/**
* @see \App\Http\Controllers\Api\ConversationController::updateProfile
* @see app/Http/Controllers/Api/ConversationController.php:194
* @route '/api/mobile/conversations/{conversation}/profile'
*/
const updateProfile7af9bf2b0cdcd9ad262bb7eb36be30cf = (args: { conversation: number | { id: number } } | [conversation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: updateProfile7af9bf2b0cdcd9ad262bb7eb36be30cf.url(args, options),
    method: 'put',
})

updateProfile7af9bf2b0cdcd9ad262bb7eb36be30cf.definition = {
    methods: ["put"],
    url: '/api/mobile/conversations/{conversation}/profile',
} satisfies RouteDefinition<["put"]>

/**
* @see \App\Http\Controllers\Api\ConversationController::updateProfile
* @see app/Http/Controllers/Api/ConversationController.php:194
* @route '/api/mobile/conversations/{conversation}/profile'
*/
updateProfile7af9bf2b0cdcd9ad262bb7eb36be30cf.url = (args: { conversation: number | { id: number } } | [conversation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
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

    return updateProfile7af9bf2b0cdcd9ad262bb7eb36be30cf.definition.url
            .replace('{conversation}', parsedArgs.conversation.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\ConversationController::updateProfile
* @see app/Http/Controllers/Api/ConversationController.php:194
* @route '/api/mobile/conversations/{conversation}/profile'
*/
updateProfile7af9bf2b0cdcd9ad262bb7eb36be30cf.put = (args: { conversation: number | { id: number } } | [conversation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: updateProfile7af9bf2b0cdcd9ad262bb7eb36be30cf.url(args, options),
    method: 'put',
})

/**
* @see \App\Http\Controllers\Api\ConversationController::updateProfile
* @see app/Http/Controllers/Api/ConversationController.php:194
* @route '/api/mobile/conversations/{conversation}/profile'
*/
const updateProfile7af9bf2b0cdcd9ad262bb7eb36be30cfForm = (args: { conversation: number | { id: number } } | [conversation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: updateProfile7af9bf2b0cdcd9ad262bb7eb36be30cf.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\ConversationController::updateProfile
* @see app/Http/Controllers/Api/ConversationController.php:194
* @route '/api/mobile/conversations/{conversation}/profile'
*/
updateProfile7af9bf2b0cdcd9ad262bb7eb36be30cfForm.put = (args: { conversation: number | { id: number } } | [conversation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: updateProfile7af9bf2b0cdcd9ad262bb7eb36be30cf.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

updateProfile7af9bf2b0cdcd9ad262bb7eb36be30cf.form = updateProfile7af9bf2b0cdcd9ad262bb7eb36be30cfForm
/**
* @see \App\Http\Controllers\Api\ConversationController::updateProfile
* @see app/Http/Controllers/Api/ConversationController.php:194
* @route '/api/conversations/{conversation}/profile'
*/
const updateProfilea56a7ac2bc5df1fdd869f7be29ee01e6 = (args: { conversation: number | { id: number } } | [conversation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: updateProfilea56a7ac2bc5df1fdd869f7be29ee01e6.url(args, options),
    method: 'put',
})

updateProfilea56a7ac2bc5df1fdd869f7be29ee01e6.definition = {
    methods: ["put"],
    url: '/api/conversations/{conversation}/profile',
} satisfies RouteDefinition<["put"]>

/**
* @see \App\Http\Controllers\Api\ConversationController::updateProfile
* @see app/Http/Controllers/Api/ConversationController.php:194
* @route '/api/conversations/{conversation}/profile'
*/
updateProfilea56a7ac2bc5df1fdd869f7be29ee01e6.url = (args: { conversation: number | { id: number } } | [conversation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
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

    return updateProfilea56a7ac2bc5df1fdd869f7be29ee01e6.definition.url
            .replace('{conversation}', parsedArgs.conversation.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\ConversationController::updateProfile
* @see app/Http/Controllers/Api/ConversationController.php:194
* @route '/api/conversations/{conversation}/profile'
*/
updateProfilea56a7ac2bc5df1fdd869f7be29ee01e6.put = (args: { conversation: number | { id: number } } | [conversation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: updateProfilea56a7ac2bc5df1fdd869f7be29ee01e6.url(args, options),
    method: 'put',
})

/**
* @see \App\Http\Controllers\Api\ConversationController::updateProfile
* @see app/Http/Controllers/Api/ConversationController.php:194
* @route '/api/conversations/{conversation}/profile'
*/
const updateProfilea56a7ac2bc5df1fdd869f7be29ee01e6Form = (args: { conversation: number | { id: number } } | [conversation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: updateProfilea56a7ac2bc5df1fdd869f7be29ee01e6.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\ConversationController::updateProfile
* @see app/Http/Controllers/Api/ConversationController.php:194
* @route '/api/conversations/{conversation}/profile'
*/
updateProfilea56a7ac2bc5df1fdd869f7be29ee01e6Form.put = (args: { conversation: number | { id: number } } | [conversation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: updateProfilea56a7ac2bc5df1fdd869f7be29ee01e6.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

updateProfilea56a7ac2bc5df1fdd869f7be29ee01e6.form = updateProfilea56a7ac2bc5df1fdd869f7be29ee01e6Form

/**
* Multiple routes resolve to \App\Http\Controllers\Api\ConversationController::updateProfile, so this export is a
* dictionary keyed by URI rather than a callable. Call a specific route with `updateProfile['<uri>'](...)`,
* or import the route by name from your generated `routes/` directory.
*/
export const updateProfile = {
    '/api/mobile/conversations/{conversation}/profile': updateProfile7af9bf2b0cdcd9ad262bb7eb36be30cf,
    '/api/conversations/{conversation}/profile': updateProfilea56a7ac2bc5df1fdd869f7be29ee01e6,
}

/**
* @see \App\Http\Controllers\Api\ConversationController::toggleBlock
* @see app/Http/Controllers/Api/ConversationController.php:213
* @route '/api/mobile/conversations/{conversation}/toggle-block'
*/
const toggleBlocka083188e9bf84807093416685aca2831 = (args: { conversation: number | { id: number } } | [conversation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: toggleBlocka083188e9bf84807093416685aca2831.url(args, options),
    method: 'post',
})

toggleBlocka083188e9bf84807093416685aca2831.definition = {
    methods: ["post"],
    url: '/api/mobile/conversations/{conversation}/toggle-block',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\ConversationController::toggleBlock
* @see app/Http/Controllers/Api/ConversationController.php:213
* @route '/api/mobile/conversations/{conversation}/toggle-block'
*/
toggleBlocka083188e9bf84807093416685aca2831.url = (args: { conversation: number | { id: number } } | [conversation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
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

    return toggleBlocka083188e9bf84807093416685aca2831.definition.url
            .replace('{conversation}', parsedArgs.conversation.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\ConversationController::toggleBlock
* @see app/Http/Controllers/Api/ConversationController.php:213
* @route '/api/mobile/conversations/{conversation}/toggle-block'
*/
toggleBlocka083188e9bf84807093416685aca2831.post = (args: { conversation: number | { id: number } } | [conversation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: toggleBlocka083188e9bf84807093416685aca2831.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\ConversationController::toggleBlock
* @see app/Http/Controllers/Api/ConversationController.php:213
* @route '/api/mobile/conversations/{conversation}/toggle-block'
*/
const toggleBlocka083188e9bf84807093416685aca2831Form = (args: { conversation: number | { id: number } } | [conversation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: toggleBlocka083188e9bf84807093416685aca2831.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\ConversationController::toggleBlock
* @see app/Http/Controllers/Api/ConversationController.php:213
* @route '/api/mobile/conversations/{conversation}/toggle-block'
*/
toggleBlocka083188e9bf84807093416685aca2831Form.post = (args: { conversation: number | { id: number } } | [conversation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: toggleBlocka083188e9bf84807093416685aca2831.url(args, options),
    method: 'post',
})

toggleBlocka083188e9bf84807093416685aca2831.form = toggleBlocka083188e9bf84807093416685aca2831Form
/**
* @see \App\Http\Controllers\Api\ConversationController::toggleBlock
* @see app/Http/Controllers/Api/ConversationController.php:213
* @route '/api/conversations/{conversation}/toggle-block'
*/
const toggleBlockad3cb81b55e95a70a2c3ee9f3bb0f144 = (args: { conversation: number | { id: number } } | [conversation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: toggleBlockad3cb81b55e95a70a2c3ee9f3bb0f144.url(args, options),
    method: 'post',
})

toggleBlockad3cb81b55e95a70a2c3ee9f3bb0f144.definition = {
    methods: ["post"],
    url: '/api/conversations/{conversation}/toggle-block',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\ConversationController::toggleBlock
* @see app/Http/Controllers/Api/ConversationController.php:213
* @route '/api/conversations/{conversation}/toggle-block'
*/
toggleBlockad3cb81b55e95a70a2c3ee9f3bb0f144.url = (args: { conversation: number | { id: number } } | [conversation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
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

    return toggleBlockad3cb81b55e95a70a2c3ee9f3bb0f144.definition.url
            .replace('{conversation}', parsedArgs.conversation.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\ConversationController::toggleBlock
* @see app/Http/Controllers/Api/ConversationController.php:213
* @route '/api/conversations/{conversation}/toggle-block'
*/
toggleBlockad3cb81b55e95a70a2c3ee9f3bb0f144.post = (args: { conversation: number | { id: number } } | [conversation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: toggleBlockad3cb81b55e95a70a2c3ee9f3bb0f144.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\ConversationController::toggleBlock
* @see app/Http/Controllers/Api/ConversationController.php:213
* @route '/api/conversations/{conversation}/toggle-block'
*/
const toggleBlockad3cb81b55e95a70a2c3ee9f3bb0f144Form = (args: { conversation: number | { id: number } } | [conversation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: toggleBlockad3cb81b55e95a70a2c3ee9f3bb0f144.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\ConversationController::toggleBlock
* @see app/Http/Controllers/Api/ConversationController.php:213
* @route '/api/conversations/{conversation}/toggle-block'
*/
toggleBlockad3cb81b55e95a70a2c3ee9f3bb0f144Form.post = (args: { conversation: number | { id: number } } | [conversation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: toggleBlockad3cb81b55e95a70a2c3ee9f3bb0f144.url(args, options),
    method: 'post',
})

toggleBlockad3cb81b55e95a70a2c3ee9f3bb0f144.form = toggleBlockad3cb81b55e95a70a2c3ee9f3bb0f144Form

/**
* Multiple routes resolve to \App\Http\Controllers\Api\ConversationController::toggleBlock, so this export is a
* dictionary keyed by URI rather than a callable. Call a specific route with `toggleBlock['<uri>'](...)`,
* or import the route by name from your generated `routes/` directory.
*/
export const toggleBlock = {
    '/api/mobile/conversations/{conversation}/toggle-block': toggleBlocka083188e9bf84807093416685aca2831,
    '/api/conversations/{conversation}/toggle-block': toggleBlockad3cb81b55e95a70a2c3ee9f3bb0f144,
}

const ConversationController = { index, show, media, update, reply, syncTags, storeNote, updateProfile, toggleBlock }

export default ConversationController