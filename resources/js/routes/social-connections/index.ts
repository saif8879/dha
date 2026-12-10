import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../wayfinder'
/**
* @see \App\Http\Controllers\SocialConnectionController::redirect
* @see app/Http/Controllers/SocialConnectionController.php:17
* @route '/marketing/social-connections/{platform}/redirect'
*/
export const redirect = (args: { platform: string | number } | [platform: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: redirect.url(args, options),
    method: 'get',
})

redirect.definition = {
    methods: ["get","head"],
    url: '/marketing/social-connections/{platform}/redirect',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\SocialConnectionController::redirect
* @see app/Http/Controllers/SocialConnectionController.php:17
* @route '/marketing/social-connections/{platform}/redirect'
*/
redirect.url = (args: { platform: string | number } | [platform: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return redirect.definition.url
            .replace('{platform}', parsedArgs.platform.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\SocialConnectionController::redirect
* @see app/Http/Controllers/SocialConnectionController.php:17
* @route '/marketing/social-connections/{platform}/redirect'
*/
redirect.get = (args: { platform: string | number } | [platform: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: redirect.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\SocialConnectionController::redirect
* @see app/Http/Controllers/SocialConnectionController.php:17
* @route '/marketing/social-connections/{platform}/redirect'
*/
redirect.head = (args: { platform: string | number } | [platform: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: redirect.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\SocialConnectionController::redirect
* @see app/Http/Controllers/SocialConnectionController.php:17
* @route '/marketing/social-connections/{platform}/redirect'
*/
const redirectForm = (args: { platform: string | number } | [platform: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: redirect.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\SocialConnectionController::redirect
* @see app/Http/Controllers/SocialConnectionController.php:17
* @route '/marketing/social-connections/{platform}/redirect'
*/
redirectForm.get = (args: { platform: string | number } | [platform: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: redirect.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\SocialConnectionController::redirect
* @see app/Http/Controllers/SocialConnectionController.php:17
* @route '/marketing/social-connections/{platform}/redirect'
*/
redirectForm.head = (args: { platform: string | number } | [platform: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: redirect.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

redirect.form = redirectForm

/**
* @see \App\Http\Controllers\SocialConnectionController::callback
* @see app/Http/Controllers/SocialConnectionController.php:42
* @route '/marketing/social-connections/{platform}/callback'
*/
export const callback = (args: { platform: string | number } | [platform: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: callback.url(args, options),
    method: 'get',
})

callback.definition = {
    methods: ["get","head"],
    url: '/marketing/social-connections/{platform}/callback',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\SocialConnectionController::callback
* @see app/Http/Controllers/SocialConnectionController.php:42
* @route '/marketing/social-connections/{platform}/callback'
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
* @see \App\Http\Controllers\SocialConnectionController::callback
* @see app/Http/Controllers/SocialConnectionController.php:42
* @route '/marketing/social-connections/{platform}/callback'
*/
callback.get = (args: { platform: string | number } | [platform: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: callback.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\SocialConnectionController::callback
* @see app/Http/Controllers/SocialConnectionController.php:42
* @route '/marketing/social-connections/{platform}/callback'
*/
callback.head = (args: { platform: string | number } | [platform: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: callback.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\SocialConnectionController::callback
* @see app/Http/Controllers/SocialConnectionController.php:42
* @route '/marketing/social-connections/{platform}/callback'
*/
const callbackForm = (args: { platform: string | number } | [platform: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: callback.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\SocialConnectionController::callback
* @see app/Http/Controllers/SocialConnectionController.php:42
* @route '/marketing/social-connections/{platform}/callback'
*/
callbackForm.get = (args: { platform: string | number } | [platform: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: callback.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\SocialConnectionController::callback
* @see app/Http/Controllers/SocialConnectionController.php:42
* @route '/marketing/social-connections/{platform}/callback'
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
* @see \App\Http\Controllers\SocialConnectionController::destroy
* @see app/Http/Controllers/SocialConnectionController.php:96
* @route '/marketing/social-connections/{platform}'
*/
export const destroy = (args: { platform: string | number } | [platform: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy.url(args, options),
    method: 'delete',
})

destroy.definition = {
    methods: ["delete"],
    url: '/marketing/social-connections/{platform}',
} satisfies RouteDefinition<["delete"]>

/**
* @see \App\Http\Controllers\SocialConnectionController::destroy
* @see app/Http/Controllers/SocialConnectionController.php:96
* @route '/marketing/social-connections/{platform}'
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
* @see \App\Http\Controllers\SocialConnectionController::destroy
* @see app/Http/Controllers/SocialConnectionController.php:96
* @route '/marketing/social-connections/{platform}'
*/
destroy.delete = (args: { platform: string | number } | [platform: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy.url(args, options),
    method: 'delete',
})

/**
* @see \App\Http\Controllers\SocialConnectionController::destroy
* @see app/Http/Controllers/SocialConnectionController.php:96
* @route '/marketing/social-connections/{platform}'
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
* @see \App\Http\Controllers\SocialConnectionController::destroy
* @see app/Http/Controllers/SocialConnectionController.php:96
* @route '/marketing/social-connections/{platform}'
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

const socialConnections = {
    redirect: Object.assign(redirect, redirect),
    callback: Object.assign(callback, callback),
    destroy: Object.assign(destroy, destroy),
}

export default socialConnections