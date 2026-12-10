import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\ComingSoonModuleController::__invoke
* @see app/Http/Controllers/ComingSoonModuleController.php:12
* @route '/marketing/meta-ads'
*/
const ComingSoonModuleController17bf1c98204c610cd65ea1392a279834 = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ComingSoonModuleController17bf1c98204c610cd65ea1392a279834.url(options),
    method: 'get',
})

ComingSoonModuleController17bf1c98204c610cd65ea1392a279834.definition = {
    methods: ["get","head"],
    url: '/marketing/meta-ads',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\ComingSoonModuleController::__invoke
* @see app/Http/Controllers/ComingSoonModuleController.php:12
* @route '/marketing/meta-ads'
*/
ComingSoonModuleController17bf1c98204c610cd65ea1392a279834.url = (options?: RouteQueryOptions) => {
    return ComingSoonModuleController17bf1c98204c610cd65ea1392a279834.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\ComingSoonModuleController::__invoke
* @see app/Http/Controllers/ComingSoonModuleController.php:12
* @route '/marketing/meta-ads'
*/
ComingSoonModuleController17bf1c98204c610cd65ea1392a279834.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ComingSoonModuleController17bf1c98204c610cd65ea1392a279834.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\ComingSoonModuleController::__invoke
* @see app/Http/Controllers/ComingSoonModuleController.php:12
* @route '/marketing/meta-ads'
*/
ComingSoonModuleController17bf1c98204c610cd65ea1392a279834.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: ComingSoonModuleController17bf1c98204c610cd65ea1392a279834.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\ComingSoonModuleController::__invoke
* @see app/Http/Controllers/ComingSoonModuleController.php:12
* @route '/marketing/meta-ads'
*/
const ComingSoonModuleController17bf1c98204c610cd65ea1392a279834Form = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ComingSoonModuleController17bf1c98204c610cd65ea1392a279834.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\ComingSoonModuleController::__invoke
* @see app/Http/Controllers/ComingSoonModuleController.php:12
* @route '/marketing/meta-ads'
*/
ComingSoonModuleController17bf1c98204c610cd65ea1392a279834Form.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ComingSoonModuleController17bf1c98204c610cd65ea1392a279834.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\ComingSoonModuleController::__invoke
* @see app/Http/Controllers/ComingSoonModuleController.php:12
* @route '/marketing/meta-ads'
*/
ComingSoonModuleController17bf1c98204c610cd65ea1392a279834Form.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ComingSoonModuleController17bf1c98204c610cd65ea1392a279834.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

ComingSoonModuleController17bf1c98204c610cd65ea1392a279834.form = ComingSoonModuleController17bf1c98204c610cd65ea1392a279834Form
/**
* @see \App\Http\Controllers\ComingSoonModuleController::__invoke
* @see app/Http/Controllers/ComingSoonModuleController.php:12
* @route '/automation/linkedin'
*/
const ComingSoonModuleControllerdd6003ea7da47672cbc4164f63153273 = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ComingSoonModuleControllerdd6003ea7da47672cbc4164f63153273.url(options),
    method: 'get',
})

ComingSoonModuleControllerdd6003ea7da47672cbc4164f63153273.definition = {
    methods: ["get","head"],
    url: '/automation/linkedin',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\ComingSoonModuleController::__invoke
* @see app/Http/Controllers/ComingSoonModuleController.php:12
* @route '/automation/linkedin'
*/
ComingSoonModuleControllerdd6003ea7da47672cbc4164f63153273.url = (options?: RouteQueryOptions) => {
    return ComingSoonModuleControllerdd6003ea7da47672cbc4164f63153273.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\ComingSoonModuleController::__invoke
* @see app/Http/Controllers/ComingSoonModuleController.php:12
* @route '/automation/linkedin'
*/
ComingSoonModuleControllerdd6003ea7da47672cbc4164f63153273.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ComingSoonModuleControllerdd6003ea7da47672cbc4164f63153273.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\ComingSoonModuleController::__invoke
* @see app/Http/Controllers/ComingSoonModuleController.php:12
* @route '/automation/linkedin'
*/
ComingSoonModuleControllerdd6003ea7da47672cbc4164f63153273.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: ComingSoonModuleControllerdd6003ea7da47672cbc4164f63153273.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\ComingSoonModuleController::__invoke
* @see app/Http/Controllers/ComingSoonModuleController.php:12
* @route '/automation/linkedin'
*/
const ComingSoonModuleControllerdd6003ea7da47672cbc4164f63153273Form = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ComingSoonModuleControllerdd6003ea7da47672cbc4164f63153273.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\ComingSoonModuleController::__invoke
* @see app/Http/Controllers/ComingSoonModuleController.php:12
* @route '/automation/linkedin'
*/
ComingSoonModuleControllerdd6003ea7da47672cbc4164f63153273Form.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ComingSoonModuleControllerdd6003ea7da47672cbc4164f63153273.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\ComingSoonModuleController::__invoke
* @see app/Http/Controllers/ComingSoonModuleController.php:12
* @route '/automation/linkedin'
*/
ComingSoonModuleControllerdd6003ea7da47672cbc4164f63153273Form.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ComingSoonModuleControllerdd6003ea7da47672cbc4164f63153273.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

ComingSoonModuleControllerdd6003ea7da47672cbc4164f63153273.form = ComingSoonModuleControllerdd6003ea7da47672cbc4164f63153273Form
/**
* @see \App\Http\Controllers\ComingSoonModuleController::__invoke
* @see app/Http/Controllers/ComingSoonModuleController.php:12
* @route '/ai/voice-calling'
*/
const ComingSoonModuleController2f802d2cd29465ec4769c02e49ef6b4e = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ComingSoonModuleController2f802d2cd29465ec4769c02e49ef6b4e.url(options),
    method: 'get',
})

ComingSoonModuleController2f802d2cd29465ec4769c02e49ef6b4e.definition = {
    methods: ["get","head"],
    url: '/ai/voice-calling',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\ComingSoonModuleController::__invoke
* @see app/Http/Controllers/ComingSoonModuleController.php:12
* @route '/ai/voice-calling'
*/
ComingSoonModuleController2f802d2cd29465ec4769c02e49ef6b4e.url = (options?: RouteQueryOptions) => {
    return ComingSoonModuleController2f802d2cd29465ec4769c02e49ef6b4e.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\ComingSoonModuleController::__invoke
* @see app/Http/Controllers/ComingSoonModuleController.php:12
* @route '/ai/voice-calling'
*/
ComingSoonModuleController2f802d2cd29465ec4769c02e49ef6b4e.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ComingSoonModuleController2f802d2cd29465ec4769c02e49ef6b4e.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\ComingSoonModuleController::__invoke
* @see app/Http/Controllers/ComingSoonModuleController.php:12
* @route '/ai/voice-calling'
*/
ComingSoonModuleController2f802d2cd29465ec4769c02e49ef6b4e.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: ComingSoonModuleController2f802d2cd29465ec4769c02e49ef6b4e.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\ComingSoonModuleController::__invoke
* @see app/Http/Controllers/ComingSoonModuleController.php:12
* @route '/ai/voice-calling'
*/
const ComingSoonModuleController2f802d2cd29465ec4769c02e49ef6b4eForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ComingSoonModuleController2f802d2cd29465ec4769c02e49ef6b4e.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\ComingSoonModuleController::__invoke
* @see app/Http/Controllers/ComingSoonModuleController.php:12
* @route '/ai/voice-calling'
*/
ComingSoonModuleController2f802d2cd29465ec4769c02e49ef6b4eForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ComingSoonModuleController2f802d2cd29465ec4769c02e49ef6b4e.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\ComingSoonModuleController::__invoke
* @see app/Http/Controllers/ComingSoonModuleController.php:12
* @route '/ai/voice-calling'
*/
ComingSoonModuleController2f802d2cd29465ec4769c02e49ef6b4eForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ComingSoonModuleController2f802d2cd29465ec4769c02e49ef6b4e.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

ComingSoonModuleController2f802d2cd29465ec4769c02e49ef6b4e.form = ComingSoonModuleController2f802d2cd29465ec4769c02e49ef6b4eForm

/**
* Multiple routes resolve to \App\Http\Controllers\ComingSoonModuleController::ComingSoonModuleController, so this export is a
* dictionary keyed by URI rather than a callable. Call a specific route with `ComingSoonModuleController['<uri>'](...)`,
* or import the route by name from your generated `routes/` directory.
*/
const ComingSoonModuleController = {
    '/marketing/meta-ads': ComingSoonModuleController17bf1c98204c610cd65ea1392a279834,
    '/automation/linkedin': ComingSoonModuleControllerdd6003ea7da47672cbc4164f63153273,
    '/ai/voice-calling': ComingSoonModuleController2f802d2cd29465ec4769c02e49ef6b4e,
}

export default ComingSoonModuleController