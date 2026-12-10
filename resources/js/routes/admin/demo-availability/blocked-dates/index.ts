import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\Admin\DemoAvailabilityController::store
* @see app/Http/Controllers/Admin/DemoAvailabilityController.php:81
* @route '/admin/demo-availability/blocked-dates'
*/
export const store = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

store.definition = {
    methods: ["post"],
    url: '/admin/demo-availability/blocked-dates',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Admin\DemoAvailabilityController::store
* @see app/Http/Controllers/Admin/DemoAvailabilityController.php:81
* @route '/admin/demo-availability/blocked-dates'
*/
store.url = (options?: RouteQueryOptions) => {
    return store.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\DemoAvailabilityController::store
* @see app/Http/Controllers/Admin/DemoAvailabilityController.php:81
* @route '/admin/demo-availability/blocked-dates'
*/
store.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\DemoAvailabilityController::store
* @see app/Http/Controllers/Admin/DemoAvailabilityController.php:81
* @route '/admin/demo-availability/blocked-dates'
*/
const storeForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\DemoAvailabilityController::store
* @see app/Http/Controllers/Admin/DemoAvailabilityController.php:81
* @route '/admin/demo-availability/blocked-dates'
*/
storeForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

store.form = storeForm

/**
* @see \App\Http\Controllers\Admin\DemoAvailabilityController::destroy
* @see app/Http/Controllers/Admin/DemoAvailabilityController.php:93
* @route '/admin/demo-availability/blocked-dates/{blockedDate}'
*/
export const destroy = (args: { blockedDate: number | { id: number } } | [blockedDate: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy.url(args, options),
    method: 'delete',
})

destroy.definition = {
    methods: ["delete"],
    url: '/admin/demo-availability/blocked-dates/{blockedDate}',
} satisfies RouteDefinition<["delete"]>

/**
* @see \App\Http\Controllers\Admin\DemoAvailabilityController::destroy
* @see app/Http/Controllers/Admin/DemoAvailabilityController.php:93
* @route '/admin/demo-availability/blocked-dates/{blockedDate}'
*/
destroy.url = (args: { blockedDate: number | { id: number } } | [blockedDate: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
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

    return destroy.definition.url
            .replace('{blockedDate}', parsedArgs.blockedDate.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\DemoAvailabilityController::destroy
* @see app/Http/Controllers/Admin/DemoAvailabilityController.php:93
* @route '/admin/demo-availability/blocked-dates/{blockedDate}'
*/
destroy.delete = (args: { blockedDate: number | { id: number } } | [blockedDate: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy.url(args, options),
    method: 'delete',
})

/**
* @see \App\Http\Controllers\Admin\DemoAvailabilityController::destroy
* @see app/Http/Controllers/Admin/DemoAvailabilityController.php:93
* @route '/admin/demo-availability/blocked-dates/{blockedDate}'
*/
const destroyForm = (args: { blockedDate: number | { id: number } } | [blockedDate: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroy.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\DemoAvailabilityController::destroy
* @see app/Http/Controllers/Admin/DemoAvailabilityController.php:93
* @route '/admin/demo-availability/blocked-dates/{blockedDate}'
*/
destroyForm.delete = (args: { blockedDate: number | { id: number } } | [blockedDate: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroy.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

destroy.form = destroyForm

const blockedDates = {
    store: Object.assign(store, store),
    destroy: Object.assign(destroy, destroy),
}

export default blockedDates