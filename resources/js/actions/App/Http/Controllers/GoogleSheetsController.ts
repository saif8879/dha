import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\GoogleSheetsController::show
* @see app/Http/Controllers/GoogleSheetsController.php:22
* @route '/integrations/google-sheets'
*/
export const show = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(options),
    method: 'get',
})

show.definition = {
    methods: ["get","head"],
    url: '/integrations/google-sheets',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\GoogleSheetsController::show
* @see app/Http/Controllers/GoogleSheetsController.php:22
* @route '/integrations/google-sheets'
*/
show.url = (options?: RouteQueryOptions) => {
    return show.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\GoogleSheetsController::show
* @see app/Http/Controllers/GoogleSheetsController.php:22
* @route '/integrations/google-sheets'
*/
show.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\GoogleSheetsController::show
* @see app/Http/Controllers/GoogleSheetsController.php:22
* @route '/integrations/google-sheets'
*/
show.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: show.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\GoogleSheetsController::show
* @see app/Http/Controllers/GoogleSheetsController.php:22
* @route '/integrations/google-sheets'
*/
const showForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\GoogleSheetsController::show
* @see app/Http/Controllers/GoogleSheetsController.php:22
* @route '/integrations/google-sheets'
*/
showForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\GoogleSheetsController::show
* @see app/Http/Controllers/GoogleSheetsController.php:22
* @route '/integrations/google-sheets'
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
* @see \App\Http\Controllers\GoogleSheetsController::redirect
* @see app/Http/Controllers/GoogleSheetsController.php:86
* @route '/integrations/google-sheets/redirect'
*/
export const redirect = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: redirect.url(options),
    method: 'get',
})

redirect.definition = {
    methods: ["get","head"],
    url: '/integrations/google-sheets/redirect',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\GoogleSheetsController::redirect
* @see app/Http/Controllers/GoogleSheetsController.php:86
* @route '/integrations/google-sheets/redirect'
*/
redirect.url = (options?: RouteQueryOptions) => {
    return redirect.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\GoogleSheetsController::redirect
* @see app/Http/Controllers/GoogleSheetsController.php:86
* @route '/integrations/google-sheets/redirect'
*/
redirect.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: redirect.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\GoogleSheetsController::redirect
* @see app/Http/Controllers/GoogleSheetsController.php:86
* @route '/integrations/google-sheets/redirect'
*/
redirect.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: redirect.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\GoogleSheetsController::redirect
* @see app/Http/Controllers/GoogleSheetsController.php:86
* @route '/integrations/google-sheets/redirect'
*/
const redirectForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: redirect.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\GoogleSheetsController::redirect
* @see app/Http/Controllers/GoogleSheetsController.php:86
* @route '/integrations/google-sheets/redirect'
*/
redirectForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: redirect.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\GoogleSheetsController::redirect
* @see app/Http/Controllers/GoogleSheetsController.php:86
* @route '/integrations/google-sheets/redirect'
*/
redirectForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: redirect.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

redirect.form = redirectForm

/**
* @see \App\Http\Controllers\GoogleSheetsController::callback
* @see app/Http/Controllers/GoogleSheetsController.php:100
* @route '/integrations/google-sheets/callback'
*/
export const callback = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: callback.url(options),
    method: 'get',
})

callback.definition = {
    methods: ["get","head"],
    url: '/integrations/google-sheets/callback',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\GoogleSheetsController::callback
* @see app/Http/Controllers/GoogleSheetsController.php:100
* @route '/integrations/google-sheets/callback'
*/
callback.url = (options?: RouteQueryOptions) => {
    return callback.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\GoogleSheetsController::callback
* @see app/Http/Controllers/GoogleSheetsController.php:100
* @route '/integrations/google-sheets/callback'
*/
callback.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: callback.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\GoogleSheetsController::callback
* @see app/Http/Controllers/GoogleSheetsController.php:100
* @route '/integrations/google-sheets/callback'
*/
callback.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: callback.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\GoogleSheetsController::callback
* @see app/Http/Controllers/GoogleSheetsController.php:100
* @route '/integrations/google-sheets/callback'
*/
const callbackForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: callback.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\GoogleSheetsController::callback
* @see app/Http/Controllers/GoogleSheetsController.php:100
* @route '/integrations/google-sheets/callback'
*/
callbackForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: callback.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\GoogleSheetsController::callback
* @see app/Http/Controllers/GoogleSheetsController.php:100
* @route '/integrations/google-sheets/callback'
*/
callbackForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: callback.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

callback.form = callbackForm

/**
* @see \App\Http\Controllers\GoogleSheetsController::inspect
* @see app/Http/Controllers/GoogleSheetsController.php:132
* @route '/integrations/google-sheets/inspect'
*/
export const inspect = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: inspect.url(options),
    method: 'post',
})

inspect.definition = {
    methods: ["post"],
    url: '/integrations/google-sheets/inspect',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\GoogleSheetsController::inspect
* @see app/Http/Controllers/GoogleSheetsController.php:132
* @route '/integrations/google-sheets/inspect'
*/
inspect.url = (options?: RouteQueryOptions) => {
    return inspect.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\GoogleSheetsController::inspect
* @see app/Http/Controllers/GoogleSheetsController.php:132
* @route '/integrations/google-sheets/inspect'
*/
inspect.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: inspect.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\GoogleSheetsController::inspect
* @see app/Http/Controllers/GoogleSheetsController.php:132
* @route '/integrations/google-sheets/inspect'
*/
const inspectForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: inspect.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\GoogleSheetsController::inspect
* @see app/Http/Controllers/GoogleSheetsController.php:132
* @route '/integrations/google-sheets/inspect'
*/
inspectForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: inspect.url(options),
    method: 'post',
})

inspect.form = inspectForm

/**
* @see \App\Http\Controllers\GoogleSheetsController::store
* @see app/Http/Controllers/GoogleSheetsController.php:158
* @route '/integrations/google-sheets/sources'
*/
export const store = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

store.definition = {
    methods: ["post"],
    url: '/integrations/google-sheets/sources',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\GoogleSheetsController::store
* @see app/Http/Controllers/GoogleSheetsController.php:158
* @route '/integrations/google-sheets/sources'
*/
store.url = (options?: RouteQueryOptions) => {
    return store.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\GoogleSheetsController::store
* @see app/Http/Controllers/GoogleSheetsController.php:158
* @route '/integrations/google-sheets/sources'
*/
store.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\GoogleSheetsController::store
* @see app/Http/Controllers/GoogleSheetsController.php:158
* @route '/integrations/google-sheets/sources'
*/
const storeForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\GoogleSheetsController::store
* @see app/Http/Controllers/GoogleSheetsController.php:158
* @route '/integrations/google-sheets/sources'
*/
storeForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

store.form = storeForm

/**
* @see \App\Http\Controllers\GoogleSheetsController::update
* @see app/Http/Controllers/GoogleSheetsController.php:231
* @route '/integrations/google-sheets/sources/{source}'
*/
export const update = (args: { source: number | { id: number } } | [source: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: update.url(args, options),
    method: 'put',
})

update.definition = {
    methods: ["put"],
    url: '/integrations/google-sheets/sources/{source}',
} satisfies RouteDefinition<["put"]>

/**
* @see \App\Http\Controllers\GoogleSheetsController::update
* @see app/Http/Controllers/GoogleSheetsController.php:231
* @route '/integrations/google-sheets/sources/{source}'
*/
update.url = (args: { source: number | { id: number } } | [source: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { source: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { source: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            source: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        source: typeof args.source === 'object'
        ? args.source.id
        : args.source,
    }

    return update.definition.url
            .replace('{source}', parsedArgs.source.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\GoogleSheetsController::update
* @see app/Http/Controllers/GoogleSheetsController.php:231
* @route '/integrations/google-sheets/sources/{source}'
*/
update.put = (args: { source: number | { id: number } } | [source: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: update.url(args, options),
    method: 'put',
})

/**
* @see \App\Http\Controllers\GoogleSheetsController::update
* @see app/Http/Controllers/GoogleSheetsController.php:231
* @route '/integrations/google-sheets/sources/{source}'
*/
const updateForm = (args: { source: number | { id: number } } | [source: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: update.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\GoogleSheetsController::update
* @see app/Http/Controllers/GoogleSheetsController.php:231
* @route '/integrations/google-sheets/sources/{source}'
*/
updateForm.put = (args: { source: number | { id: number } } | [source: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: update.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

update.form = updateForm

/**
* @see \App\Http\Controllers\GoogleSheetsController::importMethod
* @see app/Http/Controllers/GoogleSheetsController.php:252
* @route '/integrations/google-sheets/sources/{source}/import'
*/
export const importMethod = (args: { source: number | { id: number } } | [source: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: importMethod.url(args, options),
    method: 'post',
})

importMethod.definition = {
    methods: ["post"],
    url: '/integrations/google-sheets/sources/{source}/import',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\GoogleSheetsController::importMethod
* @see app/Http/Controllers/GoogleSheetsController.php:252
* @route '/integrations/google-sheets/sources/{source}/import'
*/
importMethod.url = (args: { source: number | { id: number } } | [source: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { source: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { source: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            source: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        source: typeof args.source === 'object'
        ? args.source.id
        : args.source,
    }

    return importMethod.definition.url
            .replace('{source}', parsedArgs.source.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\GoogleSheetsController::importMethod
* @see app/Http/Controllers/GoogleSheetsController.php:252
* @route '/integrations/google-sheets/sources/{source}/import'
*/
importMethod.post = (args: { source: number | { id: number } } | [source: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: importMethod.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\GoogleSheetsController::importMethod
* @see app/Http/Controllers/GoogleSheetsController.php:252
* @route '/integrations/google-sheets/sources/{source}/import'
*/
const importMethodForm = (args: { source: number | { id: number } } | [source: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: importMethod.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\GoogleSheetsController::importMethod
* @see app/Http/Controllers/GoogleSheetsController.php:252
* @route '/integrations/google-sheets/sources/{source}/import'
*/
importMethodForm.post = (args: { source: number | { id: number } } | [source: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: importMethod.url(args, options),
    method: 'post',
})

importMethod.form = importMethodForm

/**
* @see \App\Http\Controllers\GoogleSheetsController::destroySource
* @see app/Http/Controllers/GoogleSheetsController.php:264
* @route '/integrations/google-sheets/sources/{source}'
*/
export const destroySource = (args: { source: number | { id: number } } | [source: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroySource.url(args, options),
    method: 'delete',
})

destroySource.definition = {
    methods: ["delete"],
    url: '/integrations/google-sheets/sources/{source}',
} satisfies RouteDefinition<["delete"]>

/**
* @see \App\Http\Controllers\GoogleSheetsController::destroySource
* @see app/Http/Controllers/GoogleSheetsController.php:264
* @route '/integrations/google-sheets/sources/{source}'
*/
destroySource.url = (args: { source: number | { id: number } } | [source: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { source: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { source: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            source: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        source: typeof args.source === 'object'
        ? args.source.id
        : args.source,
    }

    return destroySource.definition.url
            .replace('{source}', parsedArgs.source.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\GoogleSheetsController::destroySource
* @see app/Http/Controllers/GoogleSheetsController.php:264
* @route '/integrations/google-sheets/sources/{source}'
*/
destroySource.delete = (args: { source: number | { id: number } } | [source: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroySource.url(args, options),
    method: 'delete',
})

/**
* @see \App\Http\Controllers\GoogleSheetsController::destroySource
* @see app/Http/Controllers/GoogleSheetsController.php:264
* @route '/integrations/google-sheets/sources/{source}'
*/
const destroySourceForm = (args: { source: number | { id: number } } | [source: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroySource.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\GoogleSheetsController::destroySource
* @see app/Http/Controllers/GoogleSheetsController.php:264
* @route '/integrations/google-sheets/sources/{source}'
*/
destroySourceForm.delete = (args: { source: number | { id: number } } | [source: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroySource.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

destroySource.form = destroySourceForm

/**
* @see \App\Http\Controllers\GoogleSheetsController::destroyAccount
* @see app/Http/Controllers/GoogleSheetsController.php:277
* @route '/integrations/google-sheets/account'
*/
export const destroyAccount = (options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroyAccount.url(options),
    method: 'delete',
})

destroyAccount.definition = {
    methods: ["delete"],
    url: '/integrations/google-sheets/account',
} satisfies RouteDefinition<["delete"]>

/**
* @see \App\Http\Controllers\GoogleSheetsController::destroyAccount
* @see app/Http/Controllers/GoogleSheetsController.php:277
* @route '/integrations/google-sheets/account'
*/
destroyAccount.url = (options?: RouteQueryOptions) => {
    return destroyAccount.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\GoogleSheetsController::destroyAccount
* @see app/Http/Controllers/GoogleSheetsController.php:277
* @route '/integrations/google-sheets/account'
*/
destroyAccount.delete = (options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroyAccount.url(options),
    method: 'delete',
})

/**
* @see \App\Http\Controllers\GoogleSheetsController::destroyAccount
* @see app/Http/Controllers/GoogleSheetsController.php:277
* @route '/integrations/google-sheets/account'
*/
const destroyAccountForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroyAccount.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\GoogleSheetsController::destroyAccount
* @see app/Http/Controllers/GoogleSheetsController.php:277
* @route '/integrations/google-sheets/account'
*/
destroyAccountForm.delete = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroyAccount.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

destroyAccount.form = destroyAccountForm

const GoogleSheetsController = { show, redirect, callback, inspect, store, update, importMethod, destroySource, destroyAccount, import: importMethod }

export default GoogleSheetsController