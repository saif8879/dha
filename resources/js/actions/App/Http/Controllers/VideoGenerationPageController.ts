import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\VideoGenerationPageController::__invoke
* @see app/Http/Controllers/VideoGenerationPageController.php:16
* @route '/marketing/videos'
*/
const VideoGenerationPageController = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: VideoGenerationPageController.url(options),
    method: 'get',
})

VideoGenerationPageController.definition = {
    methods: ["get","head"],
    url: '/marketing/videos',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\VideoGenerationPageController::__invoke
* @see app/Http/Controllers/VideoGenerationPageController.php:16
* @route '/marketing/videos'
*/
VideoGenerationPageController.url = (options?: RouteQueryOptions) => {
    return VideoGenerationPageController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\VideoGenerationPageController::__invoke
* @see app/Http/Controllers/VideoGenerationPageController.php:16
* @route '/marketing/videos'
*/
VideoGenerationPageController.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: VideoGenerationPageController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\VideoGenerationPageController::__invoke
* @see app/Http/Controllers/VideoGenerationPageController.php:16
* @route '/marketing/videos'
*/
VideoGenerationPageController.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: VideoGenerationPageController.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\VideoGenerationPageController::__invoke
* @see app/Http/Controllers/VideoGenerationPageController.php:16
* @route '/marketing/videos'
*/
const VideoGenerationPageControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: VideoGenerationPageController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\VideoGenerationPageController::__invoke
* @see app/Http/Controllers/VideoGenerationPageController.php:16
* @route '/marketing/videos'
*/
VideoGenerationPageControllerForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: VideoGenerationPageController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\VideoGenerationPageController::__invoke
* @see app/Http/Controllers/VideoGenerationPageController.php:16
* @route '/marketing/videos'
*/
VideoGenerationPageControllerForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: VideoGenerationPageController.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

VideoGenerationPageController.form = VideoGenerationPageControllerForm

export default VideoGenerationPageController