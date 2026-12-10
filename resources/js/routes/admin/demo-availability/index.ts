import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../wayfinder'
import slots from './slots'
import blockedDates from './blocked-dates'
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

const demoAvailability = {
    index: Object.assign(index, index),
    slots: Object.assign(slots, slots),
    blockedDates: Object.assign(blockedDates, blockedDates),
}

export default demoAvailability