import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Api\MobileNotificationController::index
* @see app/Http/Controllers/Api/MobileNotificationController.php:13
* @route '/api/mobile/notifications'
*/
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/api/mobile/notifications',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Api\MobileNotificationController::index
* @see app/Http/Controllers/Api/MobileNotificationController.php:13
* @route '/api/mobile/notifications'
*/
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\MobileNotificationController::index
* @see app/Http/Controllers/Api/MobileNotificationController.php:13
* @route '/api/mobile/notifications'
*/
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\MobileNotificationController::index
* @see app/Http/Controllers/Api/MobileNotificationController.php:13
* @route '/api/mobile/notifications'
*/
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Api\MobileNotificationController::index
* @see app/Http/Controllers/Api/MobileNotificationController.php:13
* @route '/api/mobile/notifications'
*/
const indexForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\MobileNotificationController::index
* @see app/Http/Controllers/Api/MobileNotificationController.php:13
* @route '/api/mobile/notifications'
*/
indexForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\MobileNotificationController::index
* @see app/Http/Controllers/Api/MobileNotificationController.php:13
* @route '/api/mobile/notifications'
*/
indexForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

index.form = indexForm

/**
* @see \App\Http\Controllers\Api\MobileNotificationController::opened
* @see app/Http/Controllers/Api/MobileNotificationController.php:55
* @route '/api/mobile/notifications/{delivery}/opened'
*/
export const opened = (args: { delivery: string | { public_id: string } } | [delivery: string | { public_id: string } ] | string | { public_id: string }, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: opened.url(args, options),
    method: 'put',
})

opened.definition = {
    methods: ["put"],
    url: '/api/mobile/notifications/{delivery}/opened',
} satisfies RouteDefinition<["put"]>

/**
* @see \App\Http\Controllers\Api\MobileNotificationController::opened
* @see app/Http/Controllers/Api/MobileNotificationController.php:55
* @route '/api/mobile/notifications/{delivery}/opened'
*/
opened.url = (args: { delivery: string | { public_id: string } } | [delivery: string | { public_id: string } ] | string | { public_id: string }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { delivery: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'public_id' in args) {
        args = { delivery: args.public_id }
    }

    if (Array.isArray(args)) {
        args = {
            delivery: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        delivery: typeof args.delivery === 'object'
        ? args.delivery.public_id
        : args.delivery,
    }

    return opened.definition.url
            .replace('{delivery}', parsedArgs.delivery.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\MobileNotificationController::opened
* @see app/Http/Controllers/Api/MobileNotificationController.php:55
* @route '/api/mobile/notifications/{delivery}/opened'
*/
opened.put = (args: { delivery: string | { public_id: string } } | [delivery: string | { public_id: string } ] | string | { public_id: string }, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: opened.url(args, options),
    method: 'put',
})

/**
* @see \App\Http\Controllers\Api\MobileNotificationController::opened
* @see app/Http/Controllers/Api/MobileNotificationController.php:55
* @route '/api/mobile/notifications/{delivery}/opened'
*/
const openedForm = (args: { delivery: string | { public_id: string } } | [delivery: string | { public_id: string } ] | string | { public_id: string }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: opened.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\MobileNotificationController::opened
* @see app/Http/Controllers/Api/MobileNotificationController.php:55
* @route '/api/mobile/notifications/{delivery}/opened'
*/
openedForm.put = (args: { delivery: string | { public_id: string } } | [delivery: string | { public_id: string } ] | string | { public_id: string }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: opened.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

opened.form = openedForm

/**
* @see \App\Http\Controllers\Api\MobileNotificationController::read
* @see app/Http/Controllers/Api/MobileNotificationController.php:63
* @route '/api/mobile/notifications/{delivery}/read'
*/
export const read = (args: { delivery: string | { public_id: string } } | [delivery: string | { public_id: string } ] | string | { public_id: string }, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: read.url(args, options),
    method: 'put',
})

read.definition = {
    methods: ["put"],
    url: '/api/mobile/notifications/{delivery}/read',
} satisfies RouteDefinition<["put"]>

/**
* @see \App\Http\Controllers\Api\MobileNotificationController::read
* @see app/Http/Controllers/Api/MobileNotificationController.php:63
* @route '/api/mobile/notifications/{delivery}/read'
*/
read.url = (args: { delivery: string | { public_id: string } } | [delivery: string | { public_id: string } ] | string | { public_id: string }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { delivery: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'public_id' in args) {
        args = { delivery: args.public_id }
    }

    if (Array.isArray(args)) {
        args = {
            delivery: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        delivery: typeof args.delivery === 'object'
        ? args.delivery.public_id
        : args.delivery,
    }

    return read.definition.url
            .replace('{delivery}', parsedArgs.delivery.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\MobileNotificationController::read
* @see app/Http/Controllers/Api/MobileNotificationController.php:63
* @route '/api/mobile/notifications/{delivery}/read'
*/
read.put = (args: { delivery: string | { public_id: string } } | [delivery: string | { public_id: string } ] | string | { public_id: string }, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: read.url(args, options),
    method: 'put',
})

/**
* @see \App\Http\Controllers\Api\MobileNotificationController::read
* @see app/Http/Controllers/Api/MobileNotificationController.php:63
* @route '/api/mobile/notifications/{delivery}/read'
*/
const readForm = (args: { delivery: string | { public_id: string } } | [delivery: string | { public_id: string } ] | string | { public_id: string }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: read.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\MobileNotificationController::read
* @see app/Http/Controllers/Api/MobileNotificationController.php:63
* @route '/api/mobile/notifications/{delivery}/read'
*/
readForm.put = (args: { delivery: string | { public_id: string } } | [delivery: string | { public_id: string } ] | string | { public_id: string }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: read.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

read.form = readForm

const MobileNotificationController = { index, opened, read }

export default MobileNotificationController