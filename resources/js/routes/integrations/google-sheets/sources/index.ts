import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../wayfinder'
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
* @see \App\Http\Controllers\GoogleSheetsController::destroy
* @see app/Http/Controllers/GoogleSheetsController.php:264
* @route '/integrations/google-sheets/sources/{source}'
*/
export const destroy = (args: { source: number | { id: number } } | [source: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy.url(args, options),
    method: 'delete',
})

destroy.definition = {
    methods: ["delete"],
    url: '/integrations/google-sheets/sources/{source}',
} satisfies RouteDefinition<["delete"]>

/**
* @see \App\Http\Controllers\GoogleSheetsController::destroy
* @see app/Http/Controllers/GoogleSheetsController.php:264
* @route '/integrations/google-sheets/sources/{source}'
*/
destroy.url = (args: { source: number | { id: number } } | [source: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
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

    return destroy.definition.url
            .replace('{source}', parsedArgs.source.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\GoogleSheetsController::destroy
* @see app/Http/Controllers/GoogleSheetsController.php:264
* @route '/integrations/google-sheets/sources/{source}'
*/
destroy.delete = (args: { source: number | { id: number } } | [source: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy.url(args, options),
    method: 'delete',
})

/**
* @see \App\Http\Controllers\GoogleSheetsController::destroy
* @see app/Http/Controllers/GoogleSheetsController.php:264
* @route '/integrations/google-sheets/sources/{source}'
*/
const destroyForm = (args: { source: number | { id: number } } | [source: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroy.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\GoogleSheetsController::destroy
* @see app/Http/Controllers/GoogleSheetsController.php:264
* @route '/integrations/google-sheets/sources/{source}'
*/
destroyForm.delete = (args: { source: number | { id: number } } | [source: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroy.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

destroy.form = destroyForm

const sources = {
    store: Object.assign(store, store),
    update: Object.assign(update, update),
    import: Object.assign(importMethod, importMethod),
    destroy: Object.assign(destroy, destroy),
}

export default sources