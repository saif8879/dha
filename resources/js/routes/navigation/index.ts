import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../wayfinder'
/**
* @see \App\Http\Controllers\Settings\HiddenNavigationController::__invoke
* @see app/Http/Controllers/Settings/HiddenNavigationController.php:14
* @route '/settings/unhide-page'
*/
export const unhide = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: unhide.url(options),
    method: 'get',
})

unhide.definition = {
    methods: ["get","head"],
    url: '/settings/unhide-page',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Settings\HiddenNavigationController::__invoke
* @see app/Http/Controllers/Settings/HiddenNavigationController.php:14
* @route '/settings/unhide-page'
*/
unhide.url = (options?: RouteQueryOptions) => {
    return unhide.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Settings\HiddenNavigationController::__invoke
* @see app/Http/Controllers/Settings/HiddenNavigationController.php:14
* @route '/settings/unhide-page'
*/
unhide.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: unhide.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Settings\HiddenNavigationController::__invoke
* @see app/Http/Controllers/Settings/HiddenNavigationController.php:14
* @route '/settings/unhide-page'
*/
unhide.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: unhide.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Settings\HiddenNavigationController::__invoke
* @see app/Http/Controllers/Settings/HiddenNavigationController.php:14
* @route '/settings/unhide-page'
*/
const unhideForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: unhide.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Settings\HiddenNavigationController::__invoke
* @see app/Http/Controllers/Settings/HiddenNavigationController.php:14
* @route '/settings/unhide-page'
*/
unhideForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: unhide.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Settings\HiddenNavigationController::__invoke
* @see app/Http/Controllers/Settings/HiddenNavigationController.php:14
* @route '/settings/unhide-page'
*/
unhideForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: unhide.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

unhide.form = unhideForm

const navigation = {
    unhide: Object.assign(unhide, unhide),
}

export default navigation