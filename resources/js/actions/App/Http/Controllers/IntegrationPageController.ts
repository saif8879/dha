import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\IntegrationPageController::__invoke
* @see app/Http/Controllers/IntegrationPageController.php:25
* @route '/integrations'
*/
const IntegrationPageController = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: IntegrationPageController.url(options),
    method: 'get',
})

IntegrationPageController.definition = {
    methods: ["get","head"],
    url: '/integrations',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\IntegrationPageController::__invoke
* @see app/Http/Controllers/IntegrationPageController.php:25
* @route '/integrations'
*/
IntegrationPageController.url = (options?: RouteQueryOptions) => {
    return IntegrationPageController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\IntegrationPageController::__invoke
* @see app/Http/Controllers/IntegrationPageController.php:25
* @route '/integrations'
*/
IntegrationPageController.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: IntegrationPageController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\IntegrationPageController::__invoke
* @see app/Http/Controllers/IntegrationPageController.php:25
* @route '/integrations'
*/
IntegrationPageController.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: IntegrationPageController.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\IntegrationPageController::__invoke
* @see app/Http/Controllers/IntegrationPageController.php:25
* @route '/integrations'
*/
const IntegrationPageControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: IntegrationPageController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\IntegrationPageController::__invoke
* @see app/Http/Controllers/IntegrationPageController.php:25
* @route '/integrations'
*/
IntegrationPageControllerForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: IntegrationPageController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\IntegrationPageController::__invoke
* @see app/Http/Controllers/IntegrationPageController.php:25
* @route '/integrations'
*/
IntegrationPageControllerForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: IntegrationPageController.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

IntegrationPageController.form = IntegrationPageControllerForm

export default IntegrationPageController