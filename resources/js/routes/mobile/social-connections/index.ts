import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../wayfinder'
/**
* @see \App\Http\Controllers\Api\MobileSocialConnectionController::callback
* @see app/Http/Controllers/Api/MobileSocialConnectionController.php:52
* @route '/api/mobile/social-connections/{platform}/callback'
*/
export const callback = (args: { platform: string | number } | [platform: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: callback.url(args, options),
    method: 'get',
})

callback.definition = {
    methods: ["get","head"],
    url: '/api/mobile/social-connections/{platform}/callback',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Api\MobileSocialConnectionController::callback
* @see app/Http/Controllers/Api/MobileSocialConnectionController.php:52
* @route '/api/mobile/social-connections/{platform}/callback'
*/
callback.url = (args: { platform: string | number } | [platform: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { platform: args }
    }

    if (Array.isArray(args)) {
        args = {
            platform: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        platform: args.platform,
    }

    return callback.definition.url
            .replace('{platform}', parsedArgs.platform.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\MobileSocialConnectionController::callback
* @see app/Http/Controllers/Api/MobileSocialConnectionController.php:52
* @route '/api/mobile/social-connections/{platform}/callback'
*/
callback.get = (args: { platform: string | number } | [platform: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: callback.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\MobileSocialConnectionController::callback
* @see app/Http/Controllers/Api/MobileSocialConnectionController.php:52
* @route '/api/mobile/social-connections/{platform}/callback'
*/
callback.head = (args: { platform: string | number } | [platform: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: callback.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Api\MobileSocialConnectionController::callback
* @see app/Http/Controllers/Api/MobileSocialConnectionController.php:52
* @route '/api/mobile/social-connections/{platform}/callback'
*/
const callbackForm = (args: { platform: string | number } | [platform: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: callback.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\MobileSocialConnectionController::callback
* @see app/Http/Controllers/Api/MobileSocialConnectionController.php:52
* @route '/api/mobile/social-connections/{platform}/callback'
*/
callbackForm.get = (args: { platform: string | number } | [platform: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: callback.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\MobileSocialConnectionController::callback
* @see app/Http/Controllers/Api/MobileSocialConnectionController.php:52
* @route '/api/mobile/social-connections/{platform}/callback'
*/
callbackForm.head = (args: { platform: string | number } | [platform: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: callback.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

callback.form = callbackForm

const socialConnections = {
    callback: Object.assign(callback, callback),
}

export default socialConnections