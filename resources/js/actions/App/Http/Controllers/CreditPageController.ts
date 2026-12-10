import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\CreditPageController::__invoke
* @see app/Http/Controllers/CreditPageController.php:14
* @route '/credits'
*/
const CreditPageController = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: CreditPageController.url(options),
    method: 'get',
})

CreditPageController.definition = {
    methods: ["get","head"],
    url: '/credits',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\CreditPageController::__invoke
* @see app/Http/Controllers/CreditPageController.php:14
* @route '/credits'
*/
CreditPageController.url = (options?: RouteQueryOptions) => {
    return CreditPageController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\CreditPageController::__invoke
* @see app/Http/Controllers/CreditPageController.php:14
* @route '/credits'
*/
CreditPageController.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: CreditPageController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\CreditPageController::__invoke
* @see app/Http/Controllers/CreditPageController.php:14
* @route '/credits'
*/
CreditPageController.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: CreditPageController.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\CreditPageController::__invoke
* @see app/Http/Controllers/CreditPageController.php:14
* @route '/credits'
*/
const CreditPageControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: CreditPageController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\CreditPageController::__invoke
* @see app/Http/Controllers/CreditPageController.php:14
* @route '/credits'
*/
CreditPageControllerForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: CreditPageController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\CreditPageController::__invoke
* @see app/Http/Controllers/CreditPageController.php:14
* @route '/credits'
*/
CreditPageControllerForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: CreditPageController.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

CreditPageController.form = CreditPageControllerForm

export default CreditPageController