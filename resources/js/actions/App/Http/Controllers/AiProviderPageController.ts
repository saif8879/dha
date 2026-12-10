import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\AiProviderPageController::__invoke
* @see app/Http/Controllers/AiProviderPageController.php:12
* @route '/ai-provider'
*/
const AiProviderPageController = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: AiProviderPageController.url(options),
    method: 'get',
})

AiProviderPageController.definition = {
    methods: ["get","head"],
    url: '/ai-provider',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\AiProviderPageController::__invoke
* @see app/Http/Controllers/AiProviderPageController.php:12
* @route '/ai-provider'
*/
AiProviderPageController.url = (options?: RouteQueryOptions) => {
    return AiProviderPageController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\AiProviderPageController::__invoke
* @see app/Http/Controllers/AiProviderPageController.php:12
* @route '/ai-provider'
*/
AiProviderPageController.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: AiProviderPageController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\AiProviderPageController::__invoke
* @see app/Http/Controllers/AiProviderPageController.php:12
* @route '/ai-provider'
*/
AiProviderPageController.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: AiProviderPageController.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\AiProviderPageController::__invoke
* @see app/Http/Controllers/AiProviderPageController.php:12
* @route '/ai-provider'
*/
const AiProviderPageControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: AiProviderPageController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\AiProviderPageController::__invoke
* @see app/Http/Controllers/AiProviderPageController.php:12
* @route '/ai-provider'
*/
AiProviderPageControllerForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: AiProviderPageController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\AiProviderPageController::__invoke
* @see app/Http/Controllers/AiProviderPageController.php:12
* @route '/ai-provider'
*/
AiProviderPageControllerForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: AiProviderPageController.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

AiProviderPageController.form = AiProviderPageControllerForm

export default AiProviderPageController