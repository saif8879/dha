import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\SocialPostPageController::__invoke
* @see app/Http/Controllers/SocialPostPageController.php:21
* @route '/marketing/social-posts'
*/
const SocialPostPageController = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: SocialPostPageController.url(options),
    method: 'get',
})

SocialPostPageController.definition = {
    methods: ["get","head"],
    url: '/marketing/social-posts',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\SocialPostPageController::__invoke
* @see app/Http/Controllers/SocialPostPageController.php:21
* @route '/marketing/social-posts'
*/
SocialPostPageController.url = (options?: RouteQueryOptions) => {
    return SocialPostPageController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\SocialPostPageController::__invoke
* @see app/Http/Controllers/SocialPostPageController.php:21
* @route '/marketing/social-posts'
*/
SocialPostPageController.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: SocialPostPageController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\SocialPostPageController::__invoke
* @see app/Http/Controllers/SocialPostPageController.php:21
* @route '/marketing/social-posts'
*/
SocialPostPageController.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: SocialPostPageController.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\SocialPostPageController::__invoke
* @see app/Http/Controllers/SocialPostPageController.php:21
* @route '/marketing/social-posts'
*/
const SocialPostPageControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: SocialPostPageController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\SocialPostPageController::__invoke
* @see app/Http/Controllers/SocialPostPageController.php:21
* @route '/marketing/social-posts'
*/
SocialPostPageControllerForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: SocialPostPageController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\SocialPostPageController::__invoke
* @see app/Http/Controllers/SocialPostPageController.php:21
* @route '/marketing/social-posts'
*/
SocialPostPageControllerForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: SocialPostPageController.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

SocialPostPageController.form = SocialPostPageControllerForm

export default SocialPostPageController