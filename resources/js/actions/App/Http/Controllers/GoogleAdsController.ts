import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\GoogleAdsController::show
* @see app/Http/Controllers/GoogleAdsController.php:21
* @route '/integrations/google-ads'
*/
export const show = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(options),
    method: 'get',
})

show.definition = {
    methods: ["get","head"],
    url: '/integrations/google-ads',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\GoogleAdsController::show
* @see app/Http/Controllers/GoogleAdsController.php:21
* @route '/integrations/google-ads'
*/
show.url = (options?: RouteQueryOptions) => {
    return show.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\GoogleAdsController::show
* @see app/Http/Controllers/GoogleAdsController.php:21
* @route '/integrations/google-ads'
*/
show.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\GoogleAdsController::show
* @see app/Http/Controllers/GoogleAdsController.php:21
* @route '/integrations/google-ads'
*/
show.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: show.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\GoogleAdsController::show
* @see app/Http/Controllers/GoogleAdsController.php:21
* @route '/integrations/google-ads'
*/
const showForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\GoogleAdsController::show
* @see app/Http/Controllers/GoogleAdsController.php:21
* @route '/integrations/google-ads'
*/
showForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\GoogleAdsController::show
* @see app/Http/Controllers/GoogleAdsController.php:21
* @route '/integrations/google-ads'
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
* @see \App\Http\Controllers\GoogleAdsController::redirect
* @see app/Http/Controllers/GoogleAdsController.php:78
* @route '/integrations/google-ads/redirect'
*/
export const redirect = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: redirect.url(options),
    method: 'get',
})

redirect.definition = {
    methods: ["get","head"],
    url: '/integrations/google-ads/redirect',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\GoogleAdsController::redirect
* @see app/Http/Controllers/GoogleAdsController.php:78
* @route '/integrations/google-ads/redirect'
*/
redirect.url = (options?: RouteQueryOptions) => {
    return redirect.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\GoogleAdsController::redirect
* @see app/Http/Controllers/GoogleAdsController.php:78
* @route '/integrations/google-ads/redirect'
*/
redirect.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: redirect.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\GoogleAdsController::redirect
* @see app/Http/Controllers/GoogleAdsController.php:78
* @route '/integrations/google-ads/redirect'
*/
redirect.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: redirect.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\GoogleAdsController::redirect
* @see app/Http/Controllers/GoogleAdsController.php:78
* @route '/integrations/google-ads/redirect'
*/
const redirectForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: redirect.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\GoogleAdsController::redirect
* @see app/Http/Controllers/GoogleAdsController.php:78
* @route '/integrations/google-ads/redirect'
*/
redirectForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: redirect.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\GoogleAdsController::redirect
* @see app/Http/Controllers/GoogleAdsController.php:78
* @route '/integrations/google-ads/redirect'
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
* @see \App\Http\Controllers\GoogleAdsController::callback
* @see app/Http/Controllers/GoogleAdsController.php:91
* @route '/integrations/google-ads/callback'
*/
export const callback = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: callback.url(options),
    method: 'get',
})

callback.definition = {
    methods: ["get","head"],
    url: '/integrations/google-ads/callback',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\GoogleAdsController::callback
* @see app/Http/Controllers/GoogleAdsController.php:91
* @route '/integrations/google-ads/callback'
*/
callback.url = (options?: RouteQueryOptions) => {
    return callback.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\GoogleAdsController::callback
* @see app/Http/Controllers/GoogleAdsController.php:91
* @route '/integrations/google-ads/callback'
*/
callback.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: callback.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\GoogleAdsController::callback
* @see app/Http/Controllers/GoogleAdsController.php:91
* @route '/integrations/google-ads/callback'
*/
callback.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: callback.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\GoogleAdsController::callback
* @see app/Http/Controllers/GoogleAdsController.php:91
* @route '/integrations/google-ads/callback'
*/
const callbackForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: callback.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\GoogleAdsController::callback
* @see app/Http/Controllers/GoogleAdsController.php:91
* @route '/integrations/google-ads/callback'
*/
callbackForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: callback.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\GoogleAdsController::callback
* @see app/Http/Controllers/GoogleAdsController.php:91
* @route '/integrations/google-ads/callback'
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
* @see \App\Http\Controllers\GoogleAdsController::sync
* @see app/Http/Controllers/GoogleAdsController.php:133
* @route '/integrations/google-ads/sync'
*/
export const sync = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: sync.url(options),
    method: 'post',
})

sync.definition = {
    methods: ["post"],
    url: '/integrations/google-ads/sync',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\GoogleAdsController::sync
* @see app/Http/Controllers/GoogleAdsController.php:133
* @route '/integrations/google-ads/sync'
*/
sync.url = (options?: RouteQueryOptions) => {
    return sync.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\GoogleAdsController::sync
* @see app/Http/Controllers/GoogleAdsController.php:133
* @route '/integrations/google-ads/sync'
*/
sync.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: sync.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\GoogleAdsController::sync
* @see app/Http/Controllers/GoogleAdsController.php:133
* @route '/integrations/google-ads/sync'
*/
const syncForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: sync.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\GoogleAdsController::sync
* @see app/Http/Controllers/GoogleAdsController.php:133
* @route '/integrations/google-ads/sync'
*/
syncForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: sync.url(options),
    method: 'post',
})

sync.form = syncForm

/**
* @see \App\Http\Controllers\GoogleAdsController::updateCustomer
* @see app/Http/Controllers/GoogleAdsController.php:151
* @route '/integrations/google-ads/customers/{customer}'
*/
export const updateCustomer = (args: { customer: number | { id: number } } | [customer: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: updateCustomer.url(args, options),
    method: 'put',
})

updateCustomer.definition = {
    methods: ["put"],
    url: '/integrations/google-ads/customers/{customer}',
} satisfies RouteDefinition<["put"]>

/**
* @see \App\Http\Controllers\GoogleAdsController::updateCustomer
* @see app/Http/Controllers/GoogleAdsController.php:151
* @route '/integrations/google-ads/customers/{customer}'
*/
updateCustomer.url = (args: { customer: number | { id: number } } | [customer: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { customer: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { customer: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            customer: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        customer: typeof args.customer === 'object'
        ? args.customer.id
        : args.customer,
    }

    return updateCustomer.definition.url
            .replace('{customer}', parsedArgs.customer.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\GoogleAdsController::updateCustomer
* @see app/Http/Controllers/GoogleAdsController.php:151
* @route '/integrations/google-ads/customers/{customer}'
*/
updateCustomer.put = (args: { customer: number | { id: number } } | [customer: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: updateCustomer.url(args, options),
    method: 'put',
})

/**
* @see \App\Http\Controllers\GoogleAdsController::updateCustomer
* @see app/Http/Controllers/GoogleAdsController.php:151
* @route '/integrations/google-ads/customers/{customer}'
*/
const updateCustomerForm = (args: { customer: number | { id: number } } | [customer: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: updateCustomer.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\GoogleAdsController::updateCustomer
* @see app/Http/Controllers/GoogleAdsController.php:151
* @route '/integrations/google-ads/customers/{customer}'
*/
updateCustomerForm.put = (args: { customer: number | { id: number } } | [customer: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: updateCustomer.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

updateCustomer.form = updateCustomerForm

/**
* @see \App\Http\Controllers\GoogleAdsController::poll
* @see app/Http/Controllers/GoogleAdsController.php:176
* @route '/integrations/google-ads/customers/{customer}/poll'
*/
export const poll = (args: { customer: number | { id: number } } | [customer: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: poll.url(args, options),
    method: 'post',
})

poll.definition = {
    methods: ["post"],
    url: '/integrations/google-ads/customers/{customer}/poll',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\GoogleAdsController::poll
* @see app/Http/Controllers/GoogleAdsController.php:176
* @route '/integrations/google-ads/customers/{customer}/poll'
*/
poll.url = (args: { customer: number | { id: number } } | [customer: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { customer: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { customer: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            customer: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        customer: typeof args.customer === 'object'
        ? args.customer.id
        : args.customer,
    }

    return poll.definition.url
            .replace('{customer}', parsedArgs.customer.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\GoogleAdsController::poll
* @see app/Http/Controllers/GoogleAdsController.php:176
* @route '/integrations/google-ads/customers/{customer}/poll'
*/
poll.post = (args: { customer: number | { id: number } } | [customer: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: poll.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\GoogleAdsController::poll
* @see app/Http/Controllers/GoogleAdsController.php:176
* @route '/integrations/google-ads/customers/{customer}/poll'
*/
const pollForm = (args: { customer: number | { id: number } } | [customer: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: poll.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\GoogleAdsController::poll
* @see app/Http/Controllers/GoogleAdsController.php:176
* @route '/integrations/google-ads/customers/{customer}/poll'
*/
pollForm.post = (args: { customer: number | { id: number } } | [customer: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: poll.url(args, options),
    method: 'post',
})

poll.form = pollForm

/**
* @see \App\Http\Controllers\GoogleAdsController::destroy
* @see app/Http/Controllers/GoogleAdsController.php:191
* @route '/integrations/google-ads/account'
*/
export const destroy = (options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy.url(options),
    method: 'delete',
})

destroy.definition = {
    methods: ["delete"],
    url: '/integrations/google-ads/account',
} satisfies RouteDefinition<["delete"]>

/**
* @see \App\Http\Controllers\GoogleAdsController::destroy
* @see app/Http/Controllers/GoogleAdsController.php:191
* @route '/integrations/google-ads/account'
*/
destroy.url = (options?: RouteQueryOptions) => {
    return destroy.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\GoogleAdsController::destroy
* @see app/Http/Controllers/GoogleAdsController.php:191
* @route '/integrations/google-ads/account'
*/
destroy.delete = (options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy.url(options),
    method: 'delete',
})

/**
* @see \App\Http\Controllers\GoogleAdsController::destroy
* @see app/Http/Controllers/GoogleAdsController.php:191
* @route '/integrations/google-ads/account'
*/
const destroyForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroy.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\GoogleAdsController::destroy
* @see app/Http/Controllers/GoogleAdsController.php:191
* @route '/integrations/google-ads/account'
*/
destroyForm.delete = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroy.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

destroy.form = destroyForm

const GoogleAdsController = { show, redirect, callback, sync, updateCustomer, poll, destroy }

export default GoogleAdsController