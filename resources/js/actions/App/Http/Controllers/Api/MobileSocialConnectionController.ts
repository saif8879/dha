import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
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

/**
* @see \App\Http\Controllers\Api\MobileSocialConnectionController::start
* @see app/Http/Controllers/Api/MobileSocialConnectionController.php:22
* @route '/api/mobile/social-connections/{platform}'
*/
export const start = (args: { platform: string | number } | [platform: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: start.url(args, options),
    method: 'post',
})

start.definition = {
    methods: ["post"],
    url: '/api/mobile/social-connections/{platform}',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\MobileSocialConnectionController::start
* @see app/Http/Controllers/Api/MobileSocialConnectionController.php:22
* @route '/api/mobile/social-connections/{platform}'
*/
start.url = (args: { platform: string | number } | [platform: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return start.definition.url
            .replace('{platform}', parsedArgs.platform.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\MobileSocialConnectionController::start
* @see app/Http/Controllers/Api/MobileSocialConnectionController.php:22
* @route '/api/mobile/social-connections/{platform}'
*/
start.post = (args: { platform: string | number } | [platform: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: start.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\MobileSocialConnectionController::start
* @see app/Http/Controllers/Api/MobileSocialConnectionController.php:22
* @route '/api/mobile/social-connections/{platform}'
*/
const startForm = (args: { platform: string | number } | [platform: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: start.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\MobileSocialConnectionController::start
* @see app/Http/Controllers/Api/MobileSocialConnectionController.php:22
* @route '/api/mobile/social-connections/{platform}'
*/
startForm.post = (args: { platform: string | number } | [platform: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: start.url(args, options),
    method: 'post',
})

start.form = startForm

/**
* @see \App\Http\Controllers\Api\MobileSocialConnectionController::destroy
* @see app/Http/Controllers/Api/MobileSocialConnectionController.php:98
* @route '/api/mobile/social-connections/{platform}'
*/
export const destroy = (args: { platform: string | number } | [platform: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy.url(args, options),
    method: 'delete',
})

destroy.definition = {
    methods: ["delete"],
    url: '/api/mobile/social-connections/{platform}',
} satisfies RouteDefinition<["delete"]>

/**
* @see \App\Http\Controllers\Api\MobileSocialConnectionController::destroy
* @see app/Http/Controllers/Api/MobileSocialConnectionController.php:98
* @route '/api/mobile/social-connections/{platform}'
*/
destroy.url = (args: { platform: string | number } | [platform: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return destroy.definition.url
            .replace('{platform}', parsedArgs.platform.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\MobileSocialConnectionController::destroy
* @see app/Http/Controllers/Api/MobileSocialConnectionController.php:98
* @route '/api/mobile/social-connections/{platform}'
*/
destroy.delete = (args: { platform: string | number } | [platform: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy.url(args, options),
    method: 'delete',
})

/**
* @see \App\Http\Controllers\Api\MobileSocialConnectionController::destroy
* @see app/Http/Controllers/Api/MobileSocialConnectionController.php:98
* @route '/api/mobile/social-connections/{platform}'
*/
const destroyForm = (args: { platform: string | number } | [platform: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroy.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\MobileSocialConnectionController::destroy
* @see app/Http/Controllers/Api/MobileSocialConnectionController.php:98
* @route '/api/mobile/social-connections/{platform}'
*/
destroyForm.delete = (args: { platform: string | number } | [platform: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroy.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

destroy.form = destroyForm

const MobileSocialConnectionController = { callback, start, destroy }

export default MobileSocialConnectionController