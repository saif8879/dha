import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Admin\MediaLibraryController::__invoke
* @see app/Http/Controllers/Admin/MediaLibraryController.php:15
* @route '/admin/media-library'
*/
const MediaLibraryController = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: MediaLibraryController.url(options),
    method: 'get',
})

MediaLibraryController.definition = {
    methods: ["get","head"],
    url: '/admin/media-library',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Admin\MediaLibraryController::__invoke
* @see app/Http/Controllers/Admin/MediaLibraryController.php:15
* @route '/admin/media-library'
*/
MediaLibraryController.url = (options?: RouteQueryOptions) => {
    return MediaLibraryController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\MediaLibraryController::__invoke
* @see app/Http/Controllers/Admin/MediaLibraryController.php:15
* @route '/admin/media-library'
*/
MediaLibraryController.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: MediaLibraryController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\MediaLibraryController::__invoke
* @see app/Http/Controllers/Admin/MediaLibraryController.php:15
* @route '/admin/media-library'
*/
MediaLibraryController.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: MediaLibraryController.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Admin\MediaLibraryController::__invoke
* @see app/Http/Controllers/Admin/MediaLibraryController.php:15
* @route '/admin/media-library'
*/
const MediaLibraryControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: MediaLibraryController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\MediaLibraryController::__invoke
* @see app/Http/Controllers/Admin/MediaLibraryController.php:15
* @route '/admin/media-library'
*/
MediaLibraryControllerForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: MediaLibraryController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\MediaLibraryController::__invoke
* @see app/Http/Controllers/Admin/MediaLibraryController.php:15
* @route '/admin/media-library'
*/
MediaLibraryControllerForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: MediaLibraryController.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

MediaLibraryController.form = MediaLibraryControllerForm

export default MediaLibraryController