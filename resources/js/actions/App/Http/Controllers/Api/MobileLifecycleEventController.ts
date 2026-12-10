import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Api\MobileLifecycleEventController::store
* @see app/Http/Controllers/Api/MobileLifecycleEventController.php:14
* @route '/api/mobile/lifecycle-events'
*/
export const store = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

store.definition = {
    methods: ["post"],
    url: '/api/mobile/lifecycle-events',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\MobileLifecycleEventController::store
* @see app/Http/Controllers/Api/MobileLifecycleEventController.php:14
* @route '/api/mobile/lifecycle-events'
*/
store.url = (options?: RouteQueryOptions) => {
    return store.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\MobileLifecycleEventController::store
* @see app/Http/Controllers/Api/MobileLifecycleEventController.php:14
* @route '/api/mobile/lifecycle-events'
*/
store.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\MobileLifecycleEventController::store
* @see app/Http/Controllers/Api/MobileLifecycleEventController.php:14
* @route '/api/mobile/lifecycle-events'
*/
const storeForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\MobileLifecycleEventController::store
* @see app/Http/Controllers/Api/MobileLifecycleEventController.php:14
* @route '/api/mobile/lifecycle-events'
*/
storeForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

store.form = storeForm

const MobileLifecycleEventController = { store }

export default MobileLifecycleEventController