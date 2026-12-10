import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\AppLandingController::__invoke
* @see app/Http/Controllers/AppLandingController.php:15
* @route '/app'
*/
const AppLandingController = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: AppLandingController.url(options),
    method: 'get',
})

AppLandingController.definition = {
    methods: ["get","head"],
    url: '/app',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\AppLandingController::__invoke
* @see app/Http/Controllers/AppLandingController.php:15
* @route '/app'
*/
AppLandingController.url = (options?: RouteQueryOptions) => {
    return AppLandingController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\AppLandingController::__invoke
* @see app/Http/Controllers/AppLandingController.php:15
* @route '/app'
*/
AppLandingController.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: AppLandingController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\AppLandingController::__invoke
* @see app/Http/Controllers/AppLandingController.php:15
* @route '/app'
*/
AppLandingController.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: AppLandingController.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\AppLandingController::__invoke
* @see app/Http/Controllers/AppLandingController.php:15
* @route '/app'
*/
const AppLandingControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: AppLandingController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\AppLandingController::__invoke
* @see app/Http/Controllers/AppLandingController.php:15
* @route '/app'
*/
AppLandingControllerForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: AppLandingController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\AppLandingController::__invoke
* @see app/Http/Controllers/AppLandingController.php:15
* @route '/app'
*/
AppLandingControllerForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: AppLandingController.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

AppLandingController.form = AppLandingControllerForm

export default AppLandingController