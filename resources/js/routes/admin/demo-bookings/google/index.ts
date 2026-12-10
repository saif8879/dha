import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\Admin\DemoBookingController::redirect
* @see app/Http/Controllers/Admin/DemoBookingController.php:159
* @route '/admin/demo-bookings/google/connect'
*/
export const redirect = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: redirect.url(options),
    method: 'get',
})

redirect.definition = {
    methods: ["get","head"],
    url: '/admin/demo-bookings/google/connect',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Admin\DemoBookingController::redirect
* @see app/Http/Controllers/Admin/DemoBookingController.php:159
* @route '/admin/demo-bookings/google/connect'
*/
redirect.url = (options?: RouteQueryOptions) => {
    return redirect.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\DemoBookingController::redirect
* @see app/Http/Controllers/Admin/DemoBookingController.php:159
* @route '/admin/demo-bookings/google/connect'
*/
redirect.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: redirect.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\DemoBookingController::redirect
* @see app/Http/Controllers/Admin/DemoBookingController.php:159
* @route '/admin/demo-bookings/google/connect'
*/
redirect.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: redirect.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Admin\DemoBookingController::redirect
* @see app/Http/Controllers/Admin/DemoBookingController.php:159
* @route '/admin/demo-bookings/google/connect'
*/
const redirectForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: redirect.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\DemoBookingController::redirect
* @see app/Http/Controllers/Admin/DemoBookingController.php:159
* @route '/admin/demo-bookings/google/connect'
*/
redirectForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: redirect.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\DemoBookingController::redirect
* @see app/Http/Controllers/Admin/DemoBookingController.php:159
* @route '/admin/demo-bookings/google/connect'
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
* @see \App\Http\Controllers\Admin\DemoBookingController::callback
* @see app/Http/Controllers/Admin/DemoBookingController.php:171
* @route '/admin/demo-bookings/google/callback'
*/
export const callback = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: callback.url(options),
    method: 'get',
})

callback.definition = {
    methods: ["get","head"],
    url: '/admin/demo-bookings/google/callback',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Admin\DemoBookingController::callback
* @see app/Http/Controllers/Admin/DemoBookingController.php:171
* @route '/admin/demo-bookings/google/callback'
*/
callback.url = (options?: RouteQueryOptions) => {
    return callback.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\DemoBookingController::callback
* @see app/Http/Controllers/Admin/DemoBookingController.php:171
* @route '/admin/demo-bookings/google/callback'
*/
callback.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: callback.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\DemoBookingController::callback
* @see app/Http/Controllers/Admin/DemoBookingController.php:171
* @route '/admin/demo-bookings/google/callback'
*/
callback.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: callback.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Admin\DemoBookingController::callback
* @see app/Http/Controllers/Admin/DemoBookingController.php:171
* @route '/admin/demo-bookings/google/callback'
*/
const callbackForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: callback.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\DemoBookingController::callback
* @see app/Http/Controllers/Admin/DemoBookingController.php:171
* @route '/admin/demo-bookings/google/callback'
*/
callbackForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: callback.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\DemoBookingController::callback
* @see app/Http/Controllers/Admin/DemoBookingController.php:171
* @route '/admin/demo-bookings/google/callback'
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
* @see \App\Http\Controllers\Admin\DemoBookingController::disconnect
* @see app/Http/Controllers/Admin/DemoBookingController.php:208
* @route '/admin/demo-bookings/google'
*/
export const disconnect = (options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: disconnect.url(options),
    method: 'delete',
})

disconnect.definition = {
    methods: ["delete"],
    url: '/admin/demo-bookings/google',
} satisfies RouteDefinition<["delete"]>

/**
* @see \App\Http\Controllers\Admin\DemoBookingController::disconnect
* @see app/Http/Controllers/Admin/DemoBookingController.php:208
* @route '/admin/demo-bookings/google'
*/
disconnect.url = (options?: RouteQueryOptions) => {
    return disconnect.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\DemoBookingController::disconnect
* @see app/Http/Controllers/Admin/DemoBookingController.php:208
* @route '/admin/demo-bookings/google'
*/
disconnect.delete = (options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: disconnect.url(options),
    method: 'delete',
})

/**
* @see \App\Http\Controllers\Admin\DemoBookingController::disconnect
* @see app/Http/Controllers/Admin/DemoBookingController.php:208
* @route '/admin/demo-bookings/google'
*/
const disconnectForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: disconnect.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\DemoBookingController::disconnect
* @see app/Http/Controllers/Admin/DemoBookingController.php:208
* @route '/admin/demo-bookings/google'
*/
disconnectForm.delete = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: disconnect.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

disconnect.form = disconnectForm

const google = {
    redirect: Object.assign(redirect, redirect),
    callback: Object.assign(callback, callback),
    disconnect: Object.assign(disconnect, disconnect),
}

export default google