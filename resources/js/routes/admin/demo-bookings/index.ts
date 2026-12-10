import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../wayfinder'
import google from './google'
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
* @see \App\Http\Controllers\Admin\DemoBookingController::calendarRetry
* @see app/Http/Controllers/Admin/DemoBookingController.php:135
* @route '/admin/demo-bookings/{demoRequest}/calendar-retry'
*/
export const calendarRetry = (args: { demoRequest: number | { id: number } } | [demoRequest: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: calendarRetry.url(args, options),
    method: 'post',
})

calendarRetry.definition = {
    methods: ["post"],
    url: '/admin/demo-bookings/{demoRequest}/calendar-retry',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Admin\DemoBookingController::calendarRetry
* @see app/Http/Controllers/Admin/DemoBookingController.php:135
* @route '/admin/demo-bookings/{demoRequest}/calendar-retry'
*/
calendarRetry.url = (args: { demoRequest: number | { id: number } } | [demoRequest: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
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

    return calendarRetry.definition.url
            .replace('{demoRequest}', parsedArgs.demoRequest.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\DemoBookingController::calendarRetry
* @see app/Http/Controllers/Admin/DemoBookingController.php:135
* @route '/admin/demo-bookings/{demoRequest}/calendar-retry'
*/
calendarRetry.post = (args: { demoRequest: number | { id: number } } | [demoRequest: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: calendarRetry.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\DemoBookingController::calendarRetry
* @see app/Http/Controllers/Admin/DemoBookingController.php:135
* @route '/admin/demo-bookings/{demoRequest}/calendar-retry'
*/
const calendarRetryForm = (args: { demoRequest: number | { id: number } } | [demoRequest: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: calendarRetry.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\DemoBookingController::calendarRetry
* @see app/Http/Controllers/Admin/DemoBookingController.php:135
* @route '/admin/demo-bookings/{demoRequest}/calendar-retry'
*/
calendarRetryForm.post = (args: { demoRequest: number | { id: number } } | [demoRequest: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: calendarRetry.url(args, options),
    method: 'post',
})

calendarRetry.form = calendarRetryForm

const demoBookings = {
    index: Object.assign(index, index),
    confirm: Object.assign(confirm, confirm),
    complete: Object.assign(complete, complete),
    calendarRetry: Object.assign(calendarRetry, calendarRetry),
    google: Object.assign(google, google),
}

export default demoBookings