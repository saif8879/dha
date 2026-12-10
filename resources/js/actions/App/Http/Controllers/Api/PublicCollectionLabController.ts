import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Api\PublicCollectionLabController::__invoke
* @see app/Http/Controllers/Api/PublicCollectionLabController.php:11
* @route '/api/mobile/public/collection-lab'
*/
const PublicCollectionLabController = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: PublicCollectionLabController.url(options),
    method: 'get',
})

PublicCollectionLabController.definition = {
    methods: ["get","head"],
    url: '/api/mobile/public/collection-lab',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Api\PublicCollectionLabController::__invoke
* @see app/Http/Controllers/Api/PublicCollectionLabController.php:11
* @route '/api/mobile/public/collection-lab'
*/
PublicCollectionLabController.url = (options?: RouteQueryOptions) => {
    return PublicCollectionLabController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\PublicCollectionLabController::__invoke
* @see app/Http/Controllers/Api/PublicCollectionLabController.php:11
* @route '/api/mobile/public/collection-lab'
*/
PublicCollectionLabController.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: PublicCollectionLabController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\PublicCollectionLabController::__invoke
* @see app/Http/Controllers/Api/PublicCollectionLabController.php:11
* @route '/api/mobile/public/collection-lab'
*/
PublicCollectionLabController.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: PublicCollectionLabController.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Api\PublicCollectionLabController::__invoke
* @see app/Http/Controllers/Api/PublicCollectionLabController.php:11
* @route '/api/mobile/public/collection-lab'
*/
const PublicCollectionLabControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: PublicCollectionLabController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\PublicCollectionLabController::__invoke
* @see app/Http/Controllers/Api/PublicCollectionLabController.php:11
* @route '/api/mobile/public/collection-lab'
*/
PublicCollectionLabControllerForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: PublicCollectionLabController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\PublicCollectionLabController::__invoke
* @see app/Http/Controllers/Api/PublicCollectionLabController.php:11
* @route '/api/mobile/public/collection-lab'
*/
PublicCollectionLabControllerForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: PublicCollectionLabController.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

PublicCollectionLabController.form = PublicCollectionLabControllerForm

export default PublicCollectionLabController