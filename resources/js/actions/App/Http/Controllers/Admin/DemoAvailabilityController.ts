import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Admin\DemoAvailabilityController::index
* @see app/Http/Controllers/Admin/DemoAvailabilityController.php:17
* @route '/admin/demo-availability'
*/
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/admin/demo-availability',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Admin\DemoAvailabilityController::index
* @see app/Http/Controllers/Admin/DemoAvailabilityController.php:17
* @route '/admin/demo-availability'
*/
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\DemoAvailabilityController::index
* @see app/Http/Controllers/Admin/DemoAvailabilityController.php:17
* @route '/admin/demo-availability'
*/
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\DemoAvailabilityController::index
* @see app/Http/Controllers/Admin/DemoAvailabilityController.php:17
* @route '/admin/demo-availability'
*/
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Admin\DemoAvailabilityController::index
* @see app/Http/Controllers/Admin/DemoAvailabilityController.php:17
* @route '/admin/demo-availability'
*/
const indexForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\DemoAvailabilityController::index
* @see app/Http/Controllers/Admin/DemoAvailabilityController.php:17
* @route '/admin/demo-availability'
*/
indexForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\DemoAvailabilityController::index
* @see app/Http/Controllers/Admin/DemoAvailabilityController.php:17
* @route '/admin/demo-availability'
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
* @see \App\Http\Controllers\Admin\DemoAvailabilityController::storeSlot
* @see app/Http/Controllers/Admin/DemoAvailabilityController.php:55
* @route '/admin/demo-availability/slots'
*/
export const storeSlot = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: storeSlot.url(options),
    method: 'post',
})

storeSlot.definition = {
    methods: ["post"],
    url: '/admin/demo-availability/slots',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Admin\DemoAvailabilityController::storeSlot
* @see app/Http/Controllers/Admin/DemoAvailabilityController.php:55
* @route '/admin/demo-availability/slots'
*/
storeSlot.url = (options?: RouteQueryOptions) => {
    return storeSlot.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\DemoAvailabilityController::storeSlot
* @see app/Http/Controllers/Admin/DemoAvailabilityController.php:55
* @route '/admin/demo-availability/slots'
*/
storeSlot.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: storeSlot.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\DemoAvailabilityController::storeSlot
* @see app/Http/Controllers/Admin/DemoAvailabilityController.php:55
* @route '/admin/demo-availability/slots'
*/
const storeSlotForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: storeSlot.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\DemoAvailabilityController::storeSlot
* @see app/Http/Controllers/Admin/DemoAvailabilityController.php:55
* @route '/admin/demo-availability/slots'
*/
storeSlotForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: storeSlot.url(options),
    method: 'post',
})

storeSlot.form = storeSlotForm

/**
* @see \App\Http\Controllers\Admin\DemoAvailabilityController::destroySlot
* @see app/Http/Controllers/Admin/DemoAvailabilityController.php:74
* @route '/admin/demo-availability/slots/{slot}'
*/
export const destroySlot = (args: { slot: number | { id: number } } | [slot: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroySlot.url(args, options),
    method: 'delete',
})

destroySlot.definition = {
    methods: ["delete"],
    url: '/admin/demo-availability/slots/{slot}',
} satisfies RouteDefinition<["delete"]>

/**
* @see \App\Http\Controllers\Admin\DemoAvailabilityController::destroySlot
* @see app/Http/Controllers/Admin/DemoAvailabilityController.php:74
* @route '/admin/demo-availability/slots/{slot}'
*/
destroySlot.url = (args: { slot: number | { id: number } } | [slot: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { slot: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { slot: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            slot: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        slot: typeof args.slot === 'object'
        ? args.slot.id
        : args.slot,
    }

    return destroySlot.definition.url
            .replace('{slot}', parsedArgs.slot.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\DemoAvailabilityController::destroySlot
* @see app/Http/Controllers/Admin/DemoAvailabilityController.php:74
* @route '/admin/demo-availability/slots/{slot}'
*/
destroySlot.delete = (args: { slot: number | { id: number } } | [slot: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroySlot.url(args, options),
    method: 'delete',
})

/**
* @see \App\Http\Controllers\Admin\DemoAvailabilityController::destroySlot
* @see app/Http/Controllers/Admin/DemoAvailabilityController.php:74
* @route '/admin/demo-availability/slots/{slot}'
*/
const destroySlotForm = (args: { slot: number | { id: number } } | [slot: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroySlot.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\DemoAvailabilityController::destroySlot
* @see app/Http/Controllers/Admin/DemoAvailabilityController.php:74
* @route '/admin/demo-availability/slots/{slot}'
*/
destroySlotForm.delete = (args: { slot: number | { id: number } } | [slot: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroySlot.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

destroySlot.form = destroySlotForm

/**
* @see \App\Http\Controllers\Admin\DemoAvailabilityController::storeBlockedDate
* @see app/Http/Controllers/Admin/DemoAvailabilityController.php:81
* @route '/admin/demo-availability/blocked-dates'
*/
export const storeBlockedDate = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: storeBlockedDate.url(options),
    method: 'post',
})

storeBlockedDate.definition = {
    methods: ["post"],
    url: '/admin/demo-availability/blocked-dates',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Admin\DemoAvailabilityController::storeBlockedDate
* @see app/Http/Controllers/Admin/DemoAvailabilityController.php:81
* @route '/admin/demo-availability/blocked-dates'
*/
storeBlockedDate.url = (options?: RouteQueryOptions) => {
    return storeBlockedDate.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\DemoAvailabilityController::storeBlockedDate
* @see app/Http/Controllers/Admin/DemoAvailabilityController.php:81
* @route '/admin/demo-availability/blocked-dates'
*/
storeBlockedDate.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: storeBlockedDate.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\DemoAvailabilityController::storeBlockedDate
* @see app/Http/Controllers/Admin/DemoAvailabilityController.php:81
* @route '/admin/demo-availability/blocked-dates'
*/
const storeBlockedDateForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: storeBlockedDate.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\DemoAvailabilityController::storeBlockedDate
* @see app/Http/Controllers/Admin/DemoAvailabilityController.php:81
* @route '/admin/demo-availability/blocked-dates'
*/
storeBlockedDateForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: storeBlockedDate.url(options),
    method: 'post',
})

storeBlockedDate.form = storeBlockedDateForm

/**
* @see \App\Http\Controllers\Admin\DemoAvailabilityController::destroyBlockedDate
* @see app/Http/Controllers/Admin/DemoAvailabilityController.php:93
* @route '/admin/demo-availability/blocked-dates/{blockedDate}'
*/
export const destroyBlockedDate = (args: { blockedDate: number | { id: number } } | [blockedDate: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroyBlockedDate.url(args, options),
    method: 'delete',
})

destroyBlockedDate.definition = {
    methods: ["delete"],
    url: '/admin/demo-availability/blocked-dates/{blockedDate}',
} satisfies RouteDefinition<["delete"]>

/**
* @see \App\Http\Controllers\Admin\DemoAvailabilityController::destroyBlockedDate
* @see app/Http/Controllers/Admin/DemoAvailabilityController.php:93
* @route '/admin/demo-availability/blocked-dates/{blockedDate}'
*/
destroyBlockedDate.url = (args: { blockedDate: number | { id: number } } | [blockedDate: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { blockedDate: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { blockedDate: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            blockedDate: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        blockedDate: typeof args.blockedDate === 'object'
        ? args.blockedDate.id
        : args.blockedDate,
    }

    return destroyBlockedDate.definition.url
            .replace('{blockedDate}', parsedArgs.blockedDate.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\DemoAvailabilityController::destroyBlockedDate
* @see app/Http/Controllers/Admin/DemoAvailabilityController.php:93
* @route '/admin/demo-availability/blocked-dates/{blockedDate}'
*/
destroyBlockedDate.delete = (args: { blockedDate: number | { id: number } } | [blockedDate: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroyBlockedDate.url(args, options),
    method: 'delete',
})

/**
* @see \App\Http\Controllers\Admin\DemoAvailabilityController::destroyBlockedDate
* @see app/Http/Controllers/Admin/DemoAvailabilityController.php:93
* @route '/admin/demo-availability/blocked-dates/{blockedDate}'
*/
const destroyBlockedDateForm = (args: { blockedDate: number | { id: number } } | [blockedDate: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroyBlockedDate.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\DemoAvailabilityController::destroyBlockedDate
* @see app/Http/Controllers/Admin/DemoAvailabilityController.php:93
* @route '/admin/demo-availability/blocked-dates/{blockedDate}'
*/
destroyBlockedDateForm.delete = (args: { blockedDate: number | { id: number } } | [blockedDate: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroyBlockedDate.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

destroyBlockedDate.form = destroyBlockedDateForm

const DemoAvailabilityController = { index, storeSlot, destroySlot, storeBlockedDate, destroyBlockedDate }

export default DemoAvailabilityController