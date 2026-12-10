import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Settings\HiddenNavigationController::__invoke
* @see app/Http/Controllers/Settings/HiddenNavigationController.php:14
* @route '/settings/unhide-page'
*/
const HiddenNavigationController = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: HiddenNavigationController.url(options),
    method: 'get',
})

HiddenNavigationController.definition = {
    methods: ["get","head"],
    url: '/settings/unhide-page',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Settings\HiddenNavigationController::__invoke
* @see app/Http/Controllers/Settings/HiddenNavigationController.php:14
* @route '/settings/unhide-page'
*/
HiddenNavigationController.url = (options?: RouteQueryOptions) => {
    return HiddenNavigationController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Settings\HiddenNavigationController::__invoke
* @see app/Http/Controllers/Settings/HiddenNavigationController.php:14
* @route '/settings/unhide-page'
*/
HiddenNavigationController.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: HiddenNavigationController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Settings\HiddenNavigationController::__invoke
* @see app/Http/Controllers/Settings/HiddenNavigationController.php:14
* @route '/settings/unhide-page'
*/
HiddenNavigationController.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: HiddenNavigationController.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Settings\HiddenNavigationController::__invoke
* @see app/Http/Controllers/Settings/HiddenNavigationController.php:14
* @route '/settings/unhide-page'
*/
const HiddenNavigationControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: HiddenNavigationController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Settings\HiddenNavigationController::__invoke
* @see app/Http/Controllers/Settings/HiddenNavigationController.php:14
* @route '/settings/unhide-page'
*/
HiddenNavigationControllerForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: HiddenNavigationController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Settings\HiddenNavigationController::__invoke
* @see app/Http/Controllers/Settings/HiddenNavigationController.php:14
* @route '/settings/unhide-page'
*/
HiddenNavigationControllerForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: HiddenNavigationController.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

HiddenNavigationController.form = HiddenNavigationControllerForm

export default HiddenNavigationController