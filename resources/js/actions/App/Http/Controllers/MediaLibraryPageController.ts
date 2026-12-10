import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\MediaLibraryPageController::__invoke
* @see app/Http/Controllers/MediaLibraryPageController.php:21
* @route '/marketing/library'
*/
const MediaLibraryPageController = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: MediaLibraryPageController.url(options),
    method: 'get',
})

MediaLibraryPageController.definition = {
    methods: ["get","head"],
    url: '/marketing/library',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\MediaLibraryPageController::__invoke
* @see app/Http/Controllers/MediaLibraryPageController.php:21
* @route '/marketing/library'
*/
MediaLibraryPageController.url = (options?: RouteQueryOptions) => {
    return MediaLibraryPageController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\MediaLibraryPageController::__invoke
* @see app/Http/Controllers/MediaLibraryPageController.php:21
* @route '/marketing/library'
*/
MediaLibraryPageController.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: MediaLibraryPageController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\MediaLibraryPageController::__invoke
* @see app/Http/Controllers/MediaLibraryPageController.php:21
* @route '/marketing/library'
*/
MediaLibraryPageController.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: MediaLibraryPageController.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\MediaLibraryPageController::__invoke
* @see app/Http/Controllers/MediaLibraryPageController.php:21
* @route '/marketing/library'
*/
const MediaLibraryPageControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: MediaLibraryPageController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\MediaLibraryPageController::__invoke
* @see app/Http/Controllers/MediaLibraryPageController.php:21
* @route '/marketing/library'
*/
MediaLibraryPageControllerForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: MediaLibraryPageController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\MediaLibraryPageController::__invoke
* @see app/Http/Controllers/MediaLibraryPageController.php:21
* @route '/marketing/library'
*/
MediaLibraryPageControllerForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: MediaLibraryPageController.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

MediaLibraryPageController.form = MediaLibraryPageControllerForm

export default MediaLibraryPageController