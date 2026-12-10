import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Admin\DemoBookingController::index
* @see app/Http/Controllers/Admin/DemoBookingController.php:23
* @route '/admin/demo-bookings'
*/
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/admin/demo-bookings',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Admin\DemoBookingController::index
* @see app/Http/Controllers/Admin/DemoBookingController.php:23
* @route '/admin/demo-bookings'
*/
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\DemoBookingController::index
* @see app/Http/Controllers/Admin/DemoBookingController.php:23
* @route '/admin/demo-bookings'
*/
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\DemoBookingController::index
* @see app/Http/Controllers/Admin/DemoBookingController.php:23
* @route '/admin/demo-bookings'
*/
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Admin\DemoBookingController::index
* @see app/Http/Controllers/Admin/DemoBookingController.php:23
* @route '/admin/demo-bookings'
*/
const indexForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\DemoBookingController::index
* @see app/Http/Controllers/Admin/DemoBookingController.php:23
* @route '/admin/demo-bookings'
*/
indexForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\DemoBookingController::index
* @see app/Http/Controllers/Admin/DemoBookingController.php:23
* @route '/admin/demo-bookings'
*/
indexForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

index.form = indexForm

/**
* @see \App\Http\Controllers\Admin\DemoBookingController::confirm
* @see app/Http/Controllers/Admin/DemoBookingController.php:81
* @route '/admin/demo-bookings/{demoRequest}/confirm'
*/
export const confirm = (args: { demoRequest: number | { id: number } } | [demoRequest: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: confirm.url(args, options),
    method: 'post',
})

confirm.definition = {
    methods: ["post"],
    url: '/admin/demo-bookings/{demoRequest}/confirm',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Admin\DemoBookingController::confirm
* @see app/Http/Controllers/Admin/DemoBookingController.php:81
* @route '/admin/demo-bookings/{demoRequest}/confirm'
*/
confirm.url = (args: { demoRequest: number | { id: number } } | [demoRequest: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { demoRequest: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { demoRequest: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            demoRequest: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        demoRequest: typeof args.demoRequest === 'object'
        ? args.demoRequest.id
        : args.demoRequest,
    }

    return confirm.definition.url
            .replace('{demoRequest}', parsedArgs.demoRequest.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\DemoBookingController::confirm
* @see app/Http/Controllers/Admin/DemoBookingController.php:81
* @route '/admin/demo-bookings/{demoRequest}/confirm'
*/
confirm.post = (args: { demoRequest: number | { id: number } } | [demoRequest: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: confirm.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\DemoBookingController::confirm
* @see app/Http/Controllers/Admin/DemoBookingController.php:81
* @route '/admin/demo-bookings/{demoRequest}/confirm'
*/
const confirmForm = (args: { demoRequest: number | { id: number } } | [demoRequest: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: confirm.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\DemoBookingController::confirm
* @see app/Http/Controllers/Admin/DemoBookingController.php:81
* @route '/admin/demo-bookings/{demoRequest}/confirm'
*/
confirmForm.post = (args: { demoRequest: number | { id: number } } | [demoRequest: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: confirm.url(args, options),
    method: 'post',
})

confirm.form = confirmForm

/**
* @see \App\Http\Controllers\Admin\DemoBookingController::complete
* @see app/Http/Controllers/Admin/DemoBookingController.php:117
* @route '/admin/demo-bookings/{demoRequest}/complete'
*/
export const complete = (args: { demoRequest: number | { id: number } } | [demoRequest: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: complete.url(args, options),
    method: 'post',
})

complete.definition = {
    methods: ["post"],
    url: '/admin/demo-bookings/{demoRequest}/complete',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Admin\DemoBookingController::complete
* @see app/Http/Controllers/Admin/DemoBookingController.php:117
* @route '/admin/demo-bookings/{demoRequest}/complete'
*/
complete.url = (args: { demoRequest: number | { id: number } } | [demoRequest: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { demoRequest: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { demoRequest: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            demoRequest: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        demoRequest: typeof args.demoRequest === 'object'
        ? args.demoRequest.id
        : args.demoRequest,
    }

    return complete.definition.url
            .replace('{demoRequest}', parsedArgs.demoRequest.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\DemoBookingController::complete
* @see app/Http/Controllers/Admin/DemoBookingController.php:117
* @route '/admin/demo-bookings/{demoRequest}/complete'
*/
complete.post = (args: { demoRequest: number | { id: number } } | [demoRequest: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: complete.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\DemoBookingController::complete
* @see app/Http/Controllers/Admin/DemoBookingController.php:117
* @route '/admin/demo-bookings/{demoRequest}/complete'
*/
const completeForm = (args: { demoRequest: number | { id: number } } | [demoRequest: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: complete.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\DemoBookingController::complete
* @see app/Http/Controllers/Admin/DemoBookingController.php:117
* @route '/admin/demo-bookings/{demoRequest}/complete'
*/
completeForm.post = (args: { demoRequest: number | { id: number } } | [demoRequest: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: complete.url(args, options),
    method: 'post',
})

complete.form = completeForm

/**
* @see \App\Http\Controllers\Admin\DemoBookingController::retry
* @see app/Http/Controllers/Admin/DemoBookingController.php:135
* @route '/admin/demo-bookings/{demoRequest}/calendar-retry'
*/
export const retry = (args: { demoRequest: number | { id: number } } | [demoRequest: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: retry.url(args, options),
    method: 'post',
})

retry.definition = {
    methods: ["post"],
    url: '/admin/demo-bookings/{demoRequest}/calendar-retry',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Admin\DemoBookingController::retry
* @see app/Http/Controllers/Admin/DemoBookingController.php:135
* @route '/admin/demo-bookings/{demoRequest}/calendar-retry'
*/
retry.url = (args: { demoRequest: number | { id: number } } | [demoRequest: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { demoRequest: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { demoRequest: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            demoRequest: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        demoRequest: typeof args.demoRequest === 'object'
        ? args.demoRequest.id
        : args.demoRequest,
    }

    return retry.definition.url
            .replace('{demoRequest}', parsedArgs.demoRequest.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\DemoBookingController::retry
* @see app/Http/Controllers/Admin/DemoBookingController.php:135
* @route '/admin/demo-bookings/{demoRequest}/calendar-retry'
*/
retry.post = (args: { demoRequest: number | { id: number } } | [demoRequest: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: retry.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\DemoBookingController::retry
* @see app/Http/Controllers/Admin/DemoBookingController.php:135
* @route '/admin/demo-bookings/{demoRequest}/calendar-retry'
*/
const retryForm = (args: { demoRequest: number | { id: number } } | [demoRequest: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: retry.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\DemoBookingController::retry
* @see app/Http/Controllers/Admin/DemoBookingController.php:135
* @route '/admin/demo-bookings/{demoRequest}/calendar-retry'
*/
retryForm.post = (args: { demoRequest: number | { id: number } } | [demoRequest: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: retry.url(args, options),
    method: 'post',
})

retry.form = retryForm

/**
* @see \App\Http\Controllers\Admin\DemoBookingController::googleRedirect
* @see app/Http/Controllers/Admin/DemoBookingController.php:159
* @route '/admin/demo-bookings/google/connect'
*/
export const googleRedirect = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: googleRedirect.url(options),
    method: 'get',
})

googleRedirect.definition = {
    methods: ["get","head"],
    url: '/admin/demo-bookings/google/connect',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Admin\DemoBookingController::googleRedirect
* @see app/Http/Controllers/Admin/DemoBookingController.php:159
* @route '/admin/demo-bookings/google/connect'
*/
googleRedirect.url = (options?: RouteQueryOptions) => {
    return googleRedirect.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\DemoBookingController::googleRedirect
* @see app/Http/Controllers/Admin/DemoBookingController.php:159
* @route '/admin/demo-bookings/google/connect'
*/
googleRedirect.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: googleRedirect.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\DemoBookingController::googleRedirect
* @see app/Http/Controllers/Admin/DemoBookingController.php:159
* @route '/admin/demo-bookings/google/connect'
*/
googleRedirect.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: googleRedirect.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Admin\DemoBookingController::googleRedirect
* @see app/Http/Controllers/Admin/DemoBookingController.php:159
* @route '/admin/demo-bookings/google/connect'
*/
const googleRedirectForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: googleRedirect.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\DemoBookingController::googleRedirect
* @see app/Http/Controllers/Admin/DemoBookingController.php:159
* @route '/admin/demo-bookings/google/connect'
*/
googleRedirectForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: googleRedirect.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\DemoBookingController::googleRedirect
* @see app/Http/Controllers/Admin/DemoBookingController.php:159
* @route '/admin/demo-bookings/google/connect'
*/
googleRedirectForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: googleRedirect.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

googleRedirect.form = googleRedirectForm

/**
* @see \App\Http\Controllers\Admin\DemoBookingController::googleCallback
* @see app/Http/Controllers/Admin/DemoBookingController.php:171
* @route '/admin/demo-bookings/google/callback'
*/
export const googleCallback = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: googleCallback.url(options),
    method: 'get',
})

googleCallback.definition = {
    methods: ["get","head"],
    url: '/admin/demo-bookings/google/callback',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Admin\DemoBookingController::googleCallback
* @see app/Http/Controllers/Admin/DemoBookingController.php:171
* @route '/admin/demo-bookings/google/callback'
*/
googleCallback.url = (options?: RouteQueryOptions) => {
    return googleCallback.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\DemoBookingController::googleCallback
* @see app/Http/Controllers/Admin/DemoBookingController.php:171
* @route '/admin/demo-bookings/google/callback'
*/
googleCallback.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: googleCallback.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\DemoBookingController::googleCallback
* @see app/Http/Controllers/Admin/DemoBookingController.php:171
* @route '/admin/demo-bookings/google/callback'
*/
googleCallback.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: googleCallback.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Admin\DemoBookingController::googleCallback
* @see app/Http/Controllers/Admin/DemoBookingController.php:171
* @route '/admin/demo-bookings/google/callback'
*/
const googleCallbackForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: googleCallback.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\DemoBookingController::googleCallback
* @see app/Http/Controllers/Admin/DemoBookingController.php:171
* @route '/admin/demo-bookings/google/callback'
*/
googleCallbackForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: googleCallback.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\DemoBookingController::googleCallback
* @see app/Http/Controllers/Admin/DemoBookingController.php:171
* @route '/admin/demo-bookings/google/callback'
*/
googleCallbackForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: googleCallback.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

googleCallback.form = googleCallbackForm

/**
* @see \App\Http\Controllers\Admin\DemoBookingController::googleDisconnect
* @see app/Http/Controllers/Admin/DemoBookingController.php:208
* @route '/admin/demo-bookings/google'
*/
export const googleDisconnect = (options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: googleDisconnect.url(options),
    method: 'delete',
})

googleDisconnect.definition = {
    methods: ["delete"],
    url: '/admin/demo-bookings/google',
} satisfies RouteDefinition<["delete"]>

/**
* @see \App\Http\Controllers\Admin\DemoBookingController::googleDisconnect
* @see app/Http/Controllers/Admin/DemoBookingController.php:208
* @route '/admin/demo-bookings/google'
*/
googleDisconnect.url = (options?: RouteQueryOptions) => {
    return googleDisconnect.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\DemoBookingController::googleDisconnect
* @see app/Http/Controllers/Admin/DemoBookingController.php:208
* @route '/admin/demo-bookings/google'
*/
googleDisconnect.delete = (options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: googleDisconnect.url(options),
    method: 'delete',
})

/**
* @see \App\Http\Controllers\Admin\DemoBookingController::googleDisconnect
* @see app/Http/Controllers/Admin/DemoBookingController.php:208
* @route '/admin/demo-bookings/google'
*/
const googleDisconnectForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: googleDisconnect.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\DemoBookingController::googleDisconnect
* @see app/Http/Controllers/Admin/DemoBookingController.php:208
* @route '/admin/demo-bookings/google'
*/
googleDisconnectForm.delete = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: googleDisconnect.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

googleDisconnect.form = googleDisconnectForm

const DemoBookingController = { index, confirm, complete, retry, googleRedirect, googleCallback, googleDisconnect }

export default DemoBookingController