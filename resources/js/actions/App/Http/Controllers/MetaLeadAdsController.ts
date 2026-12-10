import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\MetaLeadAdsController::show
* @see app/Http/Controllers/MetaLeadAdsController.php:22
* @route '/integrations/facebook-lead-ads'
*/
export const show = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(options),
    method: 'get',
})

show.definition = {
    methods: ["get","head"],
    url: '/integrations/facebook-lead-ads',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\MetaLeadAdsController::show
* @see app/Http/Controllers/MetaLeadAdsController.php:22
* @route '/integrations/facebook-lead-ads'
*/
show.url = (options?: RouteQueryOptions) => {
    return show.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\MetaLeadAdsController::show
* @see app/Http/Controllers/MetaLeadAdsController.php:22
* @route '/integrations/facebook-lead-ads'
*/
show.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\MetaLeadAdsController::show
* @see app/Http/Controllers/MetaLeadAdsController.php:22
* @route '/integrations/facebook-lead-ads'
*/
show.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: show.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\MetaLeadAdsController::show
* @see app/Http/Controllers/MetaLeadAdsController.php:22
* @route '/integrations/facebook-lead-ads'
*/
const showForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\MetaLeadAdsController::show
* @see app/Http/Controllers/MetaLeadAdsController.php:22
* @route '/integrations/facebook-lead-ads'
*/
showForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\MetaLeadAdsController::show
* @see app/Http/Controllers/MetaLeadAdsController.php:22
* @route '/integrations/facebook-lead-ads'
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
* @see \App\Http\Controllers\MetaLeadAdsController::redirect
* @see app/Http/Controllers/MetaLeadAdsController.php:104
* @route '/integrations/facebook-lead-ads/redirect'
*/
export const redirect = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: redirect.url(options),
    method: 'get',
})

redirect.definition = {
    methods: ["get","head"],
    url: '/integrations/facebook-lead-ads/redirect',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\MetaLeadAdsController::redirect
* @see app/Http/Controllers/MetaLeadAdsController.php:104
* @route '/integrations/facebook-lead-ads/redirect'
*/
redirect.url = (options?: RouteQueryOptions) => {
    return redirect.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\MetaLeadAdsController::redirect
* @see app/Http/Controllers/MetaLeadAdsController.php:104
* @route '/integrations/facebook-lead-ads/redirect'
*/
redirect.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: redirect.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\MetaLeadAdsController::redirect
* @see app/Http/Controllers/MetaLeadAdsController.php:104
* @route '/integrations/facebook-lead-ads/redirect'
*/
redirect.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: redirect.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\MetaLeadAdsController::redirect
* @see app/Http/Controllers/MetaLeadAdsController.php:104
* @route '/integrations/facebook-lead-ads/redirect'
*/
const redirectForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: redirect.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\MetaLeadAdsController::redirect
* @see app/Http/Controllers/MetaLeadAdsController.php:104
* @route '/integrations/facebook-lead-ads/redirect'
*/
redirectForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: redirect.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\MetaLeadAdsController::redirect
* @see app/Http/Controllers/MetaLeadAdsController.php:104
* @route '/integrations/facebook-lead-ads/redirect'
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
* @see \App\Http\Controllers\MetaLeadAdsController::callback
* @see app/Http/Controllers/MetaLeadAdsController.php:119
* @route '/integrations/facebook-lead-ads/callback'
*/
export const callback = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: callback.url(options),
    method: 'get',
})

callback.definition = {
    methods: ["get","head"],
    url: '/integrations/facebook-lead-ads/callback',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\MetaLeadAdsController::callback
* @see app/Http/Controllers/MetaLeadAdsController.php:119
* @route '/integrations/facebook-lead-ads/callback'
*/
callback.url = (options?: RouteQueryOptions) => {
    return callback.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\MetaLeadAdsController::callback
* @see app/Http/Controllers/MetaLeadAdsController.php:119
* @route '/integrations/facebook-lead-ads/callback'
*/
callback.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: callback.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\MetaLeadAdsController::callback
* @see app/Http/Controllers/MetaLeadAdsController.php:119
* @route '/integrations/facebook-lead-ads/callback'
*/
callback.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: callback.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\MetaLeadAdsController::callback
* @see app/Http/Controllers/MetaLeadAdsController.php:119
* @route '/integrations/facebook-lead-ads/callback'
*/
const callbackForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: callback.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\MetaLeadAdsController::callback
* @see app/Http/Controllers/MetaLeadAdsController.php:119
* @route '/integrations/facebook-lead-ads/callback'
*/
callbackForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: callback.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\MetaLeadAdsController::callback
* @see app/Http/Controllers/MetaLeadAdsController.php:119
* @route '/integrations/facebook-lead-ads/callback'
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
* @see \App\Http\Controllers\MetaLeadAdsController::sync
* @see app/Http/Controllers/MetaLeadAdsController.php:174
* @route '/integrations/facebook-lead-ads/sync'
*/
export const sync = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: sync.url(options),
    method: 'post',
})

sync.definition = {
    methods: ["post"],
    url: '/integrations/facebook-lead-ads/sync',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\MetaLeadAdsController::sync
* @see app/Http/Controllers/MetaLeadAdsController.php:174
* @route '/integrations/facebook-lead-ads/sync'
*/
sync.url = (options?: RouteQueryOptions) => {
    return sync.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\MetaLeadAdsController::sync
* @see app/Http/Controllers/MetaLeadAdsController.php:174
* @route '/integrations/facebook-lead-ads/sync'
*/
sync.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: sync.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\MetaLeadAdsController::sync
* @see app/Http/Controllers/MetaLeadAdsController.php:174
* @route '/integrations/facebook-lead-ads/sync'
*/
const syncForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: sync.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\MetaLeadAdsController::sync
* @see app/Http/Controllers/MetaLeadAdsController.php:174
* @route '/integrations/facebook-lead-ads/sync'
*/
syncForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: sync.url(options),
    method: 'post',
})

sync.form = syncForm

/**
* @see \App\Http\Controllers\MetaLeadAdsController::destroyAccount
* @see app/Http/Controllers/MetaLeadAdsController.php:281
* @route '/integrations/facebook-lead-ads/account'
*/
export const destroyAccount = (options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroyAccount.url(options),
    method: 'delete',
})

destroyAccount.definition = {
    methods: ["delete"],
    url: '/integrations/facebook-lead-ads/account',
} satisfies RouteDefinition<["delete"]>

/**
* @see \App\Http\Controllers\MetaLeadAdsController::destroyAccount
* @see app/Http/Controllers/MetaLeadAdsController.php:281
* @route '/integrations/facebook-lead-ads/account'
*/
destroyAccount.url = (options?: RouteQueryOptions) => {
    return destroyAccount.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\MetaLeadAdsController::destroyAccount
* @see app/Http/Controllers/MetaLeadAdsController.php:281
* @route '/integrations/facebook-lead-ads/account'
*/
destroyAccount.delete = (options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroyAccount.url(options),
    method: 'delete',
})

/**
* @see \App\Http\Controllers\MetaLeadAdsController::destroyAccount
* @see app/Http/Controllers/MetaLeadAdsController.php:281
* @route '/integrations/facebook-lead-ads/account'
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
* @see \App\Http\Controllers\MetaLeadAdsController::destroyAccount
* @see app/Http/Controllers/MetaLeadAdsController.php:281
* @route '/integrations/facebook-lead-ads/account'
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

/**
* @see \App\Http\Controllers\MetaLeadAdsController::updatePage
* @see app/Http/Controllers/MetaLeadAdsController.php:207
* @route '/integrations/facebook-lead-ads/pages/{connection}'
*/
export const updatePage = (args: { connection: number | { id: number } } | [connection: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: updatePage.url(args, options),
    method: 'put',
})

updatePage.definition = {
    methods: ["put"],
    url: '/integrations/facebook-lead-ads/pages/{connection}',
} satisfies RouteDefinition<["put"]>

/**
* @see \App\Http\Controllers\MetaLeadAdsController::updatePage
* @see app/Http/Controllers/MetaLeadAdsController.php:207
* @route '/integrations/facebook-lead-ads/pages/{connection}'
*/
updatePage.url = (args: { connection: number | { id: number } } | [connection: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { connection: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { connection: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            connection: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        connection: typeof args.connection === 'object'
        ? args.connection.id
        : args.connection,
    }

    return updatePage.definition.url
            .replace('{connection}', parsedArgs.connection.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\MetaLeadAdsController::updatePage
* @see app/Http/Controllers/MetaLeadAdsController.php:207
* @route '/integrations/facebook-lead-ads/pages/{connection}'
*/
updatePage.put = (args: { connection: number | { id: number } } | [connection: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: updatePage.url(args, options),
    method: 'put',
})

/**
* @see \App\Http\Controllers\MetaLeadAdsController::updatePage
* @see app/Http/Controllers/MetaLeadAdsController.php:207
* @route '/integrations/facebook-lead-ads/pages/{connection}'
*/
const updatePageForm = (args: { connection: number | { id: number } } | [connection: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: updatePage.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\MetaLeadAdsController::updatePage
* @see app/Http/Controllers/MetaLeadAdsController.php:207
* @route '/integrations/facebook-lead-ads/pages/{connection}'
*/
updatePageForm.put = (args: { connection: number | { id: number } } | [connection: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: updatePage.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

updatePage.form = updatePageForm

/**
* @see \App\Http\Controllers\MetaLeadAdsController::refresh
* @see app/Http/Controllers/MetaLeadAdsController.php:245
* @route '/integrations/facebook-lead-ads/pages/{connection}/refresh'
*/
export const refresh = (args: { connection: number | { id: number } } | [connection: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: refresh.url(args, options),
    method: 'post',
})

refresh.definition = {
    methods: ["post"],
    url: '/integrations/facebook-lead-ads/pages/{connection}/refresh',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\MetaLeadAdsController::refresh
* @see app/Http/Controllers/MetaLeadAdsController.php:245
* @route '/integrations/facebook-lead-ads/pages/{connection}/refresh'
*/
refresh.url = (args: { connection: number | { id: number } } | [connection: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { connection: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { connection: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            connection: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        connection: typeof args.connection === 'object'
        ? args.connection.id
        : args.connection,
    }

    return refresh.definition.url
            .replace('{connection}', parsedArgs.connection.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\MetaLeadAdsController::refresh
* @see app/Http/Controllers/MetaLeadAdsController.php:245
* @route '/integrations/facebook-lead-ads/pages/{connection}/refresh'
*/
refresh.post = (args: { connection: number | { id: number } } | [connection: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: refresh.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\MetaLeadAdsController::refresh
* @see app/Http/Controllers/MetaLeadAdsController.php:245
* @route '/integrations/facebook-lead-ads/pages/{connection}/refresh'
*/
const refreshForm = (args: { connection: number | { id: number } } | [connection: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: refresh.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\MetaLeadAdsController::refresh
* @see app/Http/Controllers/MetaLeadAdsController.php:245
* @route '/integrations/facebook-lead-ads/pages/{connection}/refresh'
*/
refreshForm.post = (args: { connection: number | { id: number } } | [connection: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: refresh.url(args, options),
    method: 'post',
})

refresh.form = refreshForm

/**
* @see \App\Http\Controllers\MetaLeadAdsController::destroy
* @see app/Http/Controllers/MetaLeadAdsController.php:263
* @route '/integrations/facebook-lead-ads/pages/{connection}'
*/
export const destroy = (args: { connection: number | { id: number } } | [connection: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy.url(args, options),
    method: 'delete',
})

destroy.definition = {
    methods: ["delete"],
    url: '/integrations/facebook-lead-ads/pages/{connection}',
} satisfies RouteDefinition<["delete"]>

/**
* @see \App\Http\Controllers\MetaLeadAdsController::destroy
* @see app/Http/Controllers/MetaLeadAdsController.php:263
* @route '/integrations/facebook-lead-ads/pages/{connection}'
*/
destroy.url = (args: { connection: number | { id: number } } | [connection: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { connection: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { connection: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            connection: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        connection: typeof args.connection === 'object'
        ? args.connection.id
        : args.connection,
    }

    return destroy.definition.url
            .replace('{connection}', parsedArgs.connection.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\MetaLeadAdsController::destroy
* @see app/Http/Controllers/MetaLeadAdsController.php:263
* @route '/integrations/facebook-lead-ads/pages/{connection}'
*/
destroy.delete = (args: { connection: number | { id: number } } | [connection: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy.url(args, options),
    method: 'delete',
})

/**
* @see \App\Http\Controllers\MetaLeadAdsController::destroy
* @see app/Http/Controllers/MetaLeadAdsController.php:263
* @route '/integrations/facebook-lead-ads/pages/{connection}'
*/
const destroyForm = (args: { connection: number | { id: number } } | [connection: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroy.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\MetaLeadAdsController::destroy
* @see app/Http/Controllers/MetaLeadAdsController.php:263
* @route '/integrations/facebook-lead-ads/pages/{connection}'
*/
destroyForm.delete = (args: { connection: number | { id: number } } | [connection: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroy.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

destroy.form = destroyForm

/**
* @see \App\Http\Controllers\MetaLeadAdsController::updateForm
* @see app/Http/Controllers/MetaLeadAdsController.php:226
* @route '/integrations/facebook-lead-ads/forms/{form}'
*/
export const updateForm = (args: { form: number | { id: number } } | [form: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: updateForm.url(args, options),
    method: 'put',
})

updateForm.definition = {
    methods: ["put"],
    url: '/integrations/facebook-lead-ads/forms/{form}',
} satisfies RouteDefinition<["put"]>

/**
* @see \App\Http\Controllers\MetaLeadAdsController::updateForm
* @see app/Http/Controllers/MetaLeadAdsController.php:226
* @route '/integrations/facebook-lead-ads/forms/{form}'
*/
updateForm.url = (args: { form: number | { id: number } } | [form: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { form: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { form: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            form: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        form: typeof args.form === 'object'
        ? args.form.id
        : args.form,
    }

    return updateForm.definition.url
            .replace('{form}', parsedArgs.form.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\MetaLeadAdsController::updateForm
* @see app/Http/Controllers/MetaLeadAdsController.php:226
* @route '/integrations/facebook-lead-ads/forms/{form}'
*/
updateForm.put = (args: { form: number | { id: number } } | [form: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: updateForm.url(args, options),
    method: 'put',
})

/**
* @see \App\Http\Controllers\MetaLeadAdsController::updateForm
* @see app/Http/Controllers/MetaLeadAdsController.php:226
* @route '/integrations/facebook-lead-ads/forms/{form}'
*/
const updateFormForm = (args: { form: number | { id: number } } | [form: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: updateForm.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\MetaLeadAdsController::updateForm
* @see app/Http/Controllers/MetaLeadAdsController.php:226
* @route '/integrations/facebook-lead-ads/forms/{form}'
*/
updateFormForm.put = (args: { form: number | { id: number } } | [form: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: updateForm.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

updateForm.form = updateFormForm

const MetaLeadAdsController = { show, redirect, callback, sync, destroyAccount, updatePage, refresh, destroy, updateForm }

export default MetaLeadAdsController