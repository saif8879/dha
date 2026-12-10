import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../wayfinder'
/**
* @see \App\Http\Controllers\AppLandingController::__invoke
* @see app/Http/Controllers/AppLandingController.php:15
* @route '/app'
*/
export const home = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: home.url(options),
    method: 'get',
})

home.definition = {
    methods: ["get","head"],
    url: '/app',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\AppLandingController::__invoke
* @see app/Http/Controllers/AppLandingController.php:15
* @route '/app'
*/
home.url = (options?: RouteQueryOptions) => {
    return home.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\AppLandingController::__invoke
* @see app/Http/Controllers/AppLandingController.php:15
* @route '/app'
*/
home.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: home.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\AppLandingController::__invoke
* @see app/Http/Controllers/AppLandingController.php:15
* @route '/app'
*/
home.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: home.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\AppLandingController::__invoke
* @see app/Http/Controllers/AppLandingController.php:15
* @route '/app'
*/
const homeForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: home.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\AppLandingController::__invoke
* @see app/Http/Controllers/AppLandingController.php:15
* @route '/app'
*/
homeForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: home.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\AppLandingController::__invoke
* @see app/Http/Controllers/AppLandingController.php:15
* @route '/app'
*/
homeForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: home.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

home.form = homeForm

const app = {
    home: Object.assign(home, home),
}

export default app