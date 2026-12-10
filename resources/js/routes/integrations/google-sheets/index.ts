import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../wayfinder'
import sources from './sources'
import account from './account'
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

const googleSheets = {
    show: Object.assign(show, show),
    redirect: Object.assign(redirect, redirect),
    callback: Object.assign(callback, callback),
    inspect: Object.assign(inspect, inspect),
    sources: Object.assign(sources, sources),
    account: Object.assign(account, account),
}

export default googleSheets