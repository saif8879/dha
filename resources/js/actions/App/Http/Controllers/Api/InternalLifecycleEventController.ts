import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Api\InternalLifecycleEventController::__invoke
* @see app/Http/Controllers/Api/InternalLifecycleEventController.php:12
* @route '/api/internal/lifecycle-events'
*/
const InternalLifecycleEventController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: InternalLifecycleEventController.url(options),
    method: 'post',
})

InternalLifecycleEventController.definition = {
    methods: ["post"],
    url: '/api/internal/lifecycle-events',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\InternalLifecycleEventController::__invoke
* @see app/Http/Controllers/Api/InternalLifecycleEventController.php:12
* @route '/api/internal/lifecycle-events'
*/
InternalLifecycleEventController.url = (options?: RouteQueryOptions) => {
    return InternalLifecycleEventController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\InternalLifecycleEventController::__invoke
* @see app/Http/Controllers/Api/InternalLifecycleEventController.php:12
* @route '/api/internal/lifecycle-events'
*/
InternalLifecycleEventController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: InternalLifecycleEventController.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\InternalLifecycleEventController::__invoke
* @see app/Http/Controllers/Api/InternalLifecycleEventController.php:12
* @route '/api/internal/lifecycle-events'
*/
const InternalLifecycleEventControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: InternalLifecycleEventController.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\InternalLifecycleEventController::__invoke
* @see app/Http/Controllers/Api/InternalLifecycleEventController.php:12
* @route '/api/internal/lifecycle-events'
*/
InternalLifecycleEventControllerForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: InternalLifecycleEventController.url(options),
    method: 'post',
})

InternalLifecycleEventController.form = InternalLifecycleEventControllerForm

export default InternalLifecycleEventController