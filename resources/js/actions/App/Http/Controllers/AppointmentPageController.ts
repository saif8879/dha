import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\AppointmentPageController::__invoke
* @see app/Http/Controllers/AppointmentPageController.php:11
* @route '/appointments'
*/
const AppointmentPageController = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: AppointmentPageController.url(options),
    method: 'get',
})

AppointmentPageController.definition = {
    methods: ["get","head"],
    url: '/appointments',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\AppointmentPageController::__invoke
* @see app/Http/Controllers/AppointmentPageController.php:11
* @route '/appointments'
*/
AppointmentPageController.url = (options?: RouteQueryOptions) => {
    return AppointmentPageController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\AppointmentPageController::__invoke
* @see app/Http/Controllers/AppointmentPageController.php:11
* @route '/appointments'
*/
AppointmentPageController.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: AppointmentPageController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\AppointmentPageController::__invoke
* @see app/Http/Controllers/AppointmentPageController.php:11
* @route '/appointments'
*/
AppointmentPageController.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: AppointmentPageController.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\AppointmentPageController::__invoke
* @see app/Http/Controllers/AppointmentPageController.php:11
* @route '/appointments'
*/
const AppointmentPageControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: AppointmentPageController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\AppointmentPageController::__invoke
* @see app/Http/Controllers/AppointmentPageController.php:11
* @route '/appointments'
*/
AppointmentPageControllerForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: AppointmentPageController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\AppointmentPageController::__invoke
* @see app/Http/Controllers/AppointmentPageController.php:11
* @route '/appointments'
*/
AppointmentPageControllerForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: AppointmentPageController.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

AppointmentPageController.form = AppointmentPageControllerForm

export default AppointmentPageController