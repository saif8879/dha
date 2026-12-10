import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Api\ConversationTaskController::store
* @see app/Http/Controllers/Api/ConversationTaskController.php:15
* @route '/api/mobile/conversations/{conversation}/tasks'
*/
const store1bca5f7ef1961b22944aced125543ef1 = (args: { conversation: number | { id: number } } | [conversation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store1bca5f7ef1961b22944aced125543ef1.url(args, options),
    method: 'post',
})

store1bca5f7ef1961b22944aced125543ef1.definition = {
    methods: ["post"],
    url: '/api/mobile/conversations/{conversation}/tasks',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\ConversationTaskController::store
* @see app/Http/Controllers/Api/ConversationTaskController.php:15
* @route '/api/mobile/conversations/{conversation}/tasks'
*/
store1bca5f7ef1961b22944aced125543ef1.url = (args: { conversation: number | { id: number } } | [conversation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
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

    return store1bca5f7ef1961b22944aced125543ef1.definition.url
            .replace('{conversation}', parsedArgs.conversation.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\ConversationTaskController::store
* @see app/Http/Controllers/Api/ConversationTaskController.php:15
* @route '/api/mobile/conversations/{conversation}/tasks'
*/
store1bca5f7ef1961b22944aced125543ef1.post = (args: { conversation: number | { id: number } } | [conversation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store1bca5f7ef1961b22944aced125543ef1.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\ConversationTaskController::store
* @see app/Http/Controllers/Api/ConversationTaskController.php:15
* @route '/api/mobile/conversations/{conversation}/tasks'
*/
const store1bca5f7ef1961b22944aced125543ef1Form = (args: { conversation: number | { id: number } } | [conversation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store1bca5f7ef1961b22944aced125543ef1.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\ConversationTaskController::store
* @see app/Http/Controllers/Api/ConversationTaskController.php:15
* @route '/api/mobile/conversations/{conversation}/tasks'
*/
store1bca5f7ef1961b22944aced125543ef1Form.post = (args: { conversation: number | { id: number } } | [conversation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store1bca5f7ef1961b22944aced125543ef1.url(args, options),
    method: 'post',
})

store1bca5f7ef1961b22944aced125543ef1.form = store1bca5f7ef1961b22944aced125543ef1Form
/**
* @see \App\Http\Controllers\Api\ConversationTaskController::store
* @see app/Http/Controllers/Api/ConversationTaskController.php:15
* @route '/api/conversations/{conversation}/tasks'
*/
const storef7b57dbc6bc171d7282e76c6c1263c92 = (args: { conversation: number | { id: number } } | [conversation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: storef7b57dbc6bc171d7282e76c6c1263c92.url(args, options),
    method: 'post',
})

storef7b57dbc6bc171d7282e76c6c1263c92.definition = {
    methods: ["post"],
    url: '/api/conversations/{conversation}/tasks',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\ConversationTaskController::store
* @see app/Http/Controllers/Api/ConversationTaskController.php:15
* @route '/api/conversations/{conversation}/tasks'
*/
storef7b57dbc6bc171d7282e76c6c1263c92.url = (args: { conversation: number | { id: number } } | [conversation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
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

    return storef7b57dbc6bc171d7282e76c6c1263c92.definition.url
            .replace('{conversation}', parsedArgs.conversation.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\ConversationTaskController::store
* @see app/Http/Controllers/Api/ConversationTaskController.php:15
* @route '/api/conversations/{conversation}/tasks'
*/
storef7b57dbc6bc171d7282e76c6c1263c92.post = (args: { conversation: number | { id: number } } | [conversation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: storef7b57dbc6bc171d7282e76c6c1263c92.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\ConversationTaskController::store
* @see app/Http/Controllers/Api/ConversationTaskController.php:15
* @route '/api/conversations/{conversation}/tasks'
*/
const storef7b57dbc6bc171d7282e76c6c1263c92Form = (args: { conversation: number | { id: number } } | [conversation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: storef7b57dbc6bc171d7282e76c6c1263c92.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\ConversationTaskController::store
* @see app/Http/Controllers/Api/ConversationTaskController.php:15
* @route '/api/conversations/{conversation}/tasks'
*/
storef7b57dbc6bc171d7282e76c6c1263c92Form.post = (args: { conversation: number | { id: number } } | [conversation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: storef7b57dbc6bc171d7282e76c6c1263c92.url(args, options),
    method: 'post',
})

storef7b57dbc6bc171d7282e76c6c1263c92.form = storef7b57dbc6bc171d7282e76c6c1263c92Form

/**
* Multiple routes resolve to \App\Http\Controllers\Api\ConversationTaskController::store, so this export is a
* dictionary keyed by URI rather than a callable. Call a specific route with `store['<uri>'](...)`,
* or import the route by name from your generated `routes/` directory.
*/
export const store = {
    '/api/mobile/conversations/{conversation}/tasks': store1bca5f7ef1961b22944aced125543ef1,
    '/api/conversations/{conversation}/tasks': storef7b57dbc6bc171d7282e76c6c1263c92,
}

/**
* @see \App\Http\Controllers\Api\ConversationTaskController::update
* @see app/Http/Controllers/Api/ConversationTaskController.php:33
* @route '/api/mobile/conversation-tasks/{task}'
*/
const updatef145f8b1b8fe9fde81f3f3d2db58809d = (args: { task: number | { id: number } } | [task: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: updatef145f8b1b8fe9fde81f3f3d2db58809d.url(args, options),
    method: 'put',
})

updatef145f8b1b8fe9fde81f3f3d2db58809d.definition = {
    methods: ["put"],
    url: '/api/mobile/conversation-tasks/{task}',
} satisfies RouteDefinition<["put"]>

/**
* @see \App\Http\Controllers\Api\ConversationTaskController::update
* @see app/Http/Controllers/Api/ConversationTaskController.php:33
* @route '/api/mobile/conversation-tasks/{task}'
*/
updatef145f8b1b8fe9fde81f3f3d2db58809d.url = (args: { task: number | { id: number } } | [task: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { task: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { task: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            task: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        task: typeof args.task === 'object'
        ? args.task.id
        : args.task,
    }

    return updatef145f8b1b8fe9fde81f3f3d2db58809d.definition.url
            .replace('{task}', parsedArgs.task.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\ConversationTaskController::update
* @see app/Http/Controllers/Api/ConversationTaskController.php:33
* @route '/api/mobile/conversation-tasks/{task}'
*/
updatef145f8b1b8fe9fde81f3f3d2db58809d.put = (args: { task: number | { id: number } } | [task: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: updatef145f8b1b8fe9fde81f3f3d2db58809d.url(args, options),
    method: 'put',
})

/**
* @see \App\Http\Controllers\Api\ConversationTaskController::update
* @see app/Http/Controllers/Api/ConversationTaskController.php:33
* @route '/api/mobile/conversation-tasks/{task}'
*/
const updatef145f8b1b8fe9fde81f3f3d2db58809dForm = (args: { task: number | { id: number } } | [task: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: updatef145f8b1b8fe9fde81f3f3d2db58809d.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\ConversationTaskController::update
* @see app/Http/Controllers/Api/ConversationTaskController.php:33
* @route '/api/mobile/conversation-tasks/{task}'
*/
updatef145f8b1b8fe9fde81f3f3d2db58809dForm.put = (args: { task: number | { id: number } } | [task: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: updatef145f8b1b8fe9fde81f3f3d2db58809d.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

updatef145f8b1b8fe9fde81f3f3d2db58809d.form = updatef145f8b1b8fe9fde81f3f3d2db58809dForm
/**
* @see \App\Http\Controllers\Api\ConversationTaskController::update
* @see app/Http/Controllers/Api/ConversationTaskController.php:33
* @route '/api/conversation-tasks/{task}'
*/
const update3b41aab05dd574c98fcb47d200255106 = (args: { task: number | { id: number } } | [task: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: update3b41aab05dd574c98fcb47d200255106.url(args, options),
    method: 'put',
})

update3b41aab05dd574c98fcb47d200255106.definition = {
    methods: ["put"],
    url: '/api/conversation-tasks/{task}',
} satisfies RouteDefinition<["put"]>

/**
* @see \App\Http\Controllers\Api\ConversationTaskController::update
* @see app/Http/Controllers/Api/ConversationTaskController.php:33
* @route '/api/conversation-tasks/{task}'
*/
update3b41aab05dd574c98fcb47d200255106.url = (args: { task: number | { id: number } } | [task: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { task: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { task: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            task: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        task: typeof args.task === 'object'
        ? args.task.id
        : args.task,
    }

    return update3b41aab05dd574c98fcb47d200255106.definition.url
            .replace('{task}', parsedArgs.task.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\ConversationTaskController::update
* @see app/Http/Controllers/Api/ConversationTaskController.php:33
* @route '/api/conversation-tasks/{task}'
*/
update3b41aab05dd574c98fcb47d200255106.put = (args: { task: number | { id: number } } | [task: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: update3b41aab05dd574c98fcb47d200255106.url(args, options),
    method: 'put',
})

/**
* @see \App\Http\Controllers\Api\ConversationTaskController::update
* @see app/Http/Controllers/Api/ConversationTaskController.php:33
* @route '/api/conversation-tasks/{task}'
*/
const update3b41aab05dd574c98fcb47d200255106Form = (args: { task: number | { id: number } } | [task: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: update3b41aab05dd574c98fcb47d200255106.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\ConversationTaskController::update
* @see app/Http/Controllers/Api/ConversationTaskController.php:33
* @route '/api/conversation-tasks/{task}'
*/
update3b41aab05dd574c98fcb47d200255106Form.put = (args: { task: number | { id: number } } | [task: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: update3b41aab05dd574c98fcb47d200255106.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

update3b41aab05dd574c98fcb47d200255106.form = update3b41aab05dd574c98fcb47d200255106Form

/**
* Multiple routes resolve to \App\Http\Controllers\Api\ConversationTaskController::update, so this export is a
* dictionary keyed by URI rather than a callable. Call a specific route with `update['<uri>'](...)`,
* or import the route by name from your generated `routes/` directory.
*/
export const update = {
    '/api/mobile/conversation-tasks/{task}': updatef145f8b1b8fe9fde81f3f3d2db58809d,
    '/api/conversation-tasks/{task}': update3b41aab05dd574c98fcb47d200255106,
}

const ConversationTaskController = { store, update }

export default ConversationTaskController