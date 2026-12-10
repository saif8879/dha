import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../wayfinder'
/**
* @see \App\Http\Controllers\WordPressLeadController::show
* @see app/Http/Controllers/WordPressLeadController.php:17
* @route '/integrations/wordpress'
*/
export const show = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(options),
    method: 'get',
})

show.definition = {
    methods: ["get","head"],
    url: '/integrations/wordpress',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\WordPressLeadController::show
* @see app/Http/Controllers/WordPressLeadController.php:17
* @route '/integrations/wordpress'
*/
show.url = (options?: RouteQueryOptions) => {
    return show.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\WordPressLeadController::show
* @see app/Http/Controllers/WordPressLeadController.php:17
* @route '/integrations/wordpress'
*/
show.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\WordPressLeadController::show
* @see app/Http/Controllers/WordPressLeadController.php:17
* @route '/integrations/wordpress'
*/
show.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: show.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\WordPressLeadController::show
* @see app/Http/Controllers/WordPressLeadController.php:17
* @route '/integrations/wordpress'
*/
const showForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\WordPressLeadController::show
* @see app/Http/Controllers/WordPressLeadController.php:17
* @route '/integrations/wordpress'
*/
showForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\WordPressLeadController::show
* @see app/Http/Controllers/WordPressLeadController.php:17
* @route '/integrations/wordpress'
*/
showForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

show.form = showForm

/**
* @see \App\Http\Controllers\WordPressLeadController::store
* @see app/Http/Controllers/WordPressLeadController.php:60
* @route '/integrations/wordpress'
*/
export const store = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

store.definition = {
    methods: ["post"],
    url: '/integrations/wordpress',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\WordPressLeadController::store
* @see app/Http/Controllers/WordPressLeadController.php:60
* @route '/integrations/wordpress'
*/
store.url = (options?: RouteQueryOptions) => {
    return store.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\WordPressLeadController::store
* @see app/Http/Controllers/WordPressLeadController.php:60
* @route '/integrations/wordpress'
*/
store.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\WordPressLeadController::store
* @see app/Http/Controllers/WordPressLeadController.php:60
* @route '/integrations/wordpress'
*/
const storeForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\WordPressLeadController::store
* @see app/Http/Controllers/WordPressLeadController.php:60
* @route '/integrations/wordpress'
*/
storeForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

store.form = storeForm

/**
* @see \App\Http\Controllers\WordPressLeadController::rotate
* @see app/Http/Controllers/WordPressLeadController.php:89
* @route '/integrations/wordpress/{connection}/rotate'
*/
export const rotate = (args: { connection: string | { public_id: string } } | [connection: string | { public_id: string } ] | string | { public_id: string }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: rotate.url(args, options),
    method: 'post',
})

rotate.definition = {
    methods: ["post"],
    url: '/integrations/wordpress/{connection}/rotate',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\WordPressLeadController::rotate
* @see app/Http/Controllers/WordPressLeadController.php:89
* @route '/integrations/wordpress/{connection}/rotate'
*/
rotate.url = (args: { connection: string | { public_id: string } } | [connection: string | { public_id: string } ] | string | { public_id: string }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { connection: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'public_id' in args) {
        args = { connection: args.public_id }
    }

    if (Array.isArray(args)) {
        args = {
            connection: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        connection: typeof args.connection === 'object'
        ? args.connection.public_id
        : args.connection,
    }

    return rotate.definition.url
            .replace('{connection}', parsedArgs.connection.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\WordPressLeadController::rotate
* @see app/Http/Controllers/WordPressLeadController.php:89
* @route '/integrations/wordpress/{connection}/rotate'
*/
rotate.post = (args: { connection: string | { public_id: string } } | [connection: string | { public_id: string } ] | string | { public_id: string }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: rotate.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\WordPressLeadController::rotate
* @see app/Http/Controllers/WordPressLeadController.php:89
* @route '/integrations/wordpress/{connection}/rotate'
*/
const rotateForm = (args: { connection: string | { public_id: string } } | [connection: string | { public_id: string } ] | string | { public_id: string }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: rotate.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\WordPressLeadController::rotate
* @see app/Http/Controllers/WordPressLeadController.php:89
* @route '/integrations/wordpress/{connection}/rotate'
*/
rotateForm.post = (args: { connection: string | { public_id: string } } | [connection: string | { public_id: string } ] | string | { public_id: string }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: rotate.url(args, options),
    method: 'post',
})

rotate.form = rotateForm

/**
* @see \App\Http\Controllers\WordPressLeadController::destroy
* @see app/Http/Controllers/WordPressLeadController.php:109
* @route '/integrations/wordpress/{connection}'
*/
export const destroy = (args: { connection: string | { public_id: string } } | [connection: string | { public_id: string } ] | string | { public_id: string }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy.url(args, options),
    method: 'delete',
})

destroy.definition = {
    methods: ["delete"],
    url: '/integrations/wordpress/{connection}',
} satisfies RouteDefinition<["delete"]>

/**
* @see \App\Http\Controllers\WordPressLeadController::destroy
* @see app/Http/Controllers/WordPressLeadController.php:109
* @route '/integrations/wordpress/{connection}'
*/
destroy.url = (args: { connection: string | { public_id: string } } | [connection: string | { public_id: string } ] | string | { public_id: string }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { connection: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'public_id' in args) {
        args = { connection: args.public_id }
    }

    if (Array.isArray(args)) {
        args = {
            connection: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        connection: typeof args.connection === 'object'
        ? args.connection.public_id
        : args.connection,
    }

    return destroy.definition.url
            .replace('{connection}', parsedArgs.connection.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\WordPressLeadController::destroy
* @see app/Http/Controllers/WordPressLeadController.php:109
* @route '/integrations/wordpress/{connection}'
*/
destroy.delete = (args: { connection: string | { public_id: string } } | [connection: string | { public_id: string } ] | string | { public_id: string }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy.url(args, options),
    method: 'delete',
})

/**
* @see \App\Http\Controllers\WordPressLeadController::destroy
* @see app/Http/Controllers/WordPressLeadController.php:109
* @route '/integrations/wordpress/{connection}'
*/
const destroyForm = (args: { connection: string | { public_id: string } } | [connection: string | { public_id: string } ] | string | { public_id: string }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroy.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\WordPressLeadController::destroy
* @see app/Http/Controllers/WordPressLeadController.php:109
* @route '/integrations/wordpress/{connection}'
*/
destroyForm.delete = (args: { connection: string | { public_id: string } } | [connection: string | { public_id: string } ] | string | { public_id: string }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroy.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

destroy.form = destroyForm

const wordpress = {
    show: Object.assign(show, show),
    store: Object.assign(store, store),
    rotate: Object.assign(rotate, rotate),
    destroy: Object.assign(destroy, destroy),
}

export default wordpress