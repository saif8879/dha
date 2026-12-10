import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\Admin\DemoAvailabilityController::store
* @see app/Http/Controllers/Admin/DemoAvailabilityController.php:55
* @route '/admin/demo-availability/slots'
*/
export const store = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

store.definition = {
    methods: ["post"],
    url: '/admin/demo-availability/slots',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Admin\DemoAvailabilityController::store
* @see app/Http/Controllers/Admin/DemoAvailabilityController.php:55
* @route '/admin/demo-availability/slots'
*/
store.url = (options?: RouteQueryOptions) => {
    return store.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\DemoAvailabilityController::store
* @see app/Http/Controllers/Admin/DemoAvailabilityController.php:55
* @route '/admin/demo-availability/slots'
*/
store.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\DemoAvailabilityController::store
* @see app/Http/Controllers/Admin/DemoAvailabilityController.php:55
* @route '/admin/demo-availability/slots'
*/
const storeForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\DemoAvailabilityController::store
* @see app/Http/Controllers/Admin/DemoAvailabilityController.php:55
* @route '/admin/demo-availability/slots'
*/
storeForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

store.form = storeForm

/**
* @see \App\Http\Controllers\Admin\DemoAvailabilityController::destroy
* @see app/Http/Controllers/Admin/DemoAvailabilityController.php:74
* @route '/admin/demo-availability/slots/{slot}'
*/
export const destroy = (args: { slot: number | { id: number } } | [slot: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy.url(args, options),
    method: 'delete',
})

destroy.definition = {
    methods: ["delete"],
    url: '/admin/demo-availability/slots/{slot}',
} satisfies RouteDefinition<["delete"]>

/**
* @see \App\Http\Controllers\Admin\DemoAvailabilityController::destroy
* @see app/Http/Controllers/Admin/DemoAvailabilityController.php:74
* @route '/admin/demo-availability/slots/{slot}'
*/
destroy.url = (args: { slot: number | { id: number } } | [slot: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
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

    return destroy.definition.url
            .replace('{slot}', parsedArgs.slot.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\DemoAvailabilityController::destroy
* @see app/Http/Controllers/Admin/DemoAvailabilityController.php:74
* @route '/admin/demo-availability/slots/{slot}'
*/
destroy.delete = (args: { slot: number | { id: number } } | [slot: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy.url(args, options),
    method: 'delete',
})

/**
* @see \App\Http\Controllers\Admin\DemoAvailabilityController::destroy
* @see app/Http/Controllers/Admin/DemoAvailabilityController.php:74
* @route '/admin/demo-availability/slots/{slot}'
*/
const destroyForm = (args: { slot: number | { id: number } } | [slot: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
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
* @see app/Http/Controllers/Admin/DemoAvailabilityController.php:74
* @route '/admin/demo-availability/slots/{slot}'
*/
destroyForm.delete = (args: { slot: number | { id: number } } | [slot: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroy.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

destroy.form = destroyForm

const slots = {
    store: Object.assign(store, store),
    destroy: Object.assign(destroy, destroy),
}

export default slots