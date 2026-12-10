import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\InterviewPageController::__invoke
* @see app/Http/Controllers/InterviewPageController.php:14
* @route '/ai-training'
*/
const InterviewPageController = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: InterviewPageController.url(options),
    method: 'get',
})

InterviewPageController.definition = {
    methods: ["get","head"],
    url: '/ai-training',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\InterviewPageController::__invoke
* @see app/Http/Controllers/InterviewPageController.php:14
* @route '/ai-training'
*/
InterviewPageController.url = (options?: RouteQueryOptions) => {
    return InterviewPageController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\InterviewPageController::__invoke
* @see app/Http/Controllers/InterviewPageController.php:14
* @route '/ai-training'
*/
InterviewPageController.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: InterviewPageController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\InterviewPageController::__invoke
* @see app/Http/Controllers/InterviewPageController.php:14
* @route '/ai-training'
*/
InterviewPageController.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: InterviewPageController.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\InterviewPageController::__invoke
* @see app/Http/Controllers/InterviewPageController.php:14
* @route '/ai-training'
*/
const InterviewPageControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: InterviewPageController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\InterviewPageController::__invoke
* @see app/Http/Controllers/InterviewPageController.php:14
* @route '/ai-training'
*/
InterviewPageControllerForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: InterviewPageController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\InterviewPageController::__invoke
* @see app/Http/Controllers/InterviewPageController.php:14
* @route '/ai-training'
*/
InterviewPageControllerForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: InterviewPageController.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

InterviewPageController.form = InterviewPageControllerForm

export default InterviewPageController