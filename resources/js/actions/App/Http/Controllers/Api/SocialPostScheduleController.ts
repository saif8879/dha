import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Api\SocialPostScheduleController::index
* @see app/Http/Controllers/Api/SocialPostScheduleController.php:27
* @route '/api/mobile/social-post-schedules'
*/
const indexb32460a50e91b3a9b891b8e438d134f2 = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: indexb32460a50e91b3a9b891b8e438d134f2.url(options),
    method: 'get',
})

indexb32460a50e91b3a9b891b8e438d134f2.definition = {
    methods: ["get","head"],
    url: '/api/mobile/social-post-schedules',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Api\SocialPostScheduleController::index
* @see app/Http/Controllers/Api/SocialPostScheduleController.php:27
* @route '/api/mobile/social-post-schedules'
*/
indexb32460a50e91b3a9b891b8e438d134f2.url = (options?: RouteQueryOptions) => {
    return indexb32460a50e91b3a9b891b8e438d134f2.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\SocialPostScheduleController::index
* @see app/Http/Controllers/Api/SocialPostScheduleController.php:27
* @route '/api/mobile/social-post-schedules'
*/
indexb32460a50e91b3a9b891b8e438d134f2.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: indexb32460a50e91b3a9b891b8e438d134f2.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\SocialPostScheduleController::index
* @see app/Http/Controllers/Api/SocialPostScheduleController.php:27
* @route '/api/mobile/social-post-schedules'
*/
indexb32460a50e91b3a9b891b8e438d134f2.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: indexb32460a50e91b3a9b891b8e438d134f2.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Api\SocialPostScheduleController::index
* @see app/Http/Controllers/Api/SocialPostScheduleController.php:27
* @route '/api/mobile/social-post-schedules'
*/
const indexb32460a50e91b3a9b891b8e438d134f2Form = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: indexb32460a50e91b3a9b891b8e438d134f2.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\SocialPostScheduleController::index
* @see app/Http/Controllers/Api/SocialPostScheduleController.php:27
* @route '/api/mobile/social-post-schedules'
*/
indexb32460a50e91b3a9b891b8e438d134f2Form.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: indexb32460a50e91b3a9b891b8e438d134f2.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\SocialPostScheduleController::index
* @see app/Http/Controllers/Api/SocialPostScheduleController.php:27
* @route '/api/mobile/social-post-schedules'
*/
indexb32460a50e91b3a9b891b8e438d134f2Form.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: indexb32460a50e91b3a9b891b8e438d134f2.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

indexb32460a50e91b3a9b891b8e438d134f2.form = indexb32460a50e91b3a9b891b8e438d134f2Form
/**
* @see \App\Http\Controllers\Api\SocialPostScheduleController::index
* @see app/Http/Controllers/Api/SocialPostScheduleController.php:27
* @route '/api/social-post-schedules'
*/
const index83b0c5f9a6bc06c7af7b83b399e3f2f9 = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index83b0c5f9a6bc06c7af7b83b399e3f2f9.url(options),
    method: 'get',
})

index83b0c5f9a6bc06c7af7b83b399e3f2f9.definition = {
    methods: ["get","head"],
    url: '/api/social-post-schedules',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Api\SocialPostScheduleController::index
* @see app/Http/Controllers/Api/SocialPostScheduleController.php:27
* @route '/api/social-post-schedules'
*/
index83b0c5f9a6bc06c7af7b83b399e3f2f9.url = (options?: RouteQueryOptions) => {
    return index83b0c5f9a6bc06c7af7b83b399e3f2f9.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\SocialPostScheduleController::index
* @see app/Http/Controllers/Api/SocialPostScheduleController.php:27
* @route '/api/social-post-schedules'
*/
index83b0c5f9a6bc06c7af7b83b399e3f2f9.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index83b0c5f9a6bc06c7af7b83b399e3f2f9.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\SocialPostScheduleController::index
* @see app/Http/Controllers/Api/SocialPostScheduleController.php:27
* @route '/api/social-post-schedules'
*/
index83b0c5f9a6bc06c7af7b83b399e3f2f9.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index83b0c5f9a6bc06c7af7b83b399e3f2f9.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Api\SocialPostScheduleController::index
* @see app/Http/Controllers/Api/SocialPostScheduleController.php:27
* @route '/api/social-post-schedules'
*/
const index83b0c5f9a6bc06c7af7b83b399e3f2f9Form = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index83b0c5f9a6bc06c7af7b83b399e3f2f9.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\SocialPostScheduleController::index
* @see app/Http/Controllers/Api/SocialPostScheduleController.php:27
* @route '/api/social-post-schedules'
*/
index83b0c5f9a6bc06c7af7b83b399e3f2f9Form.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index83b0c5f9a6bc06c7af7b83b399e3f2f9.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\SocialPostScheduleController::index
* @see app/Http/Controllers/Api/SocialPostScheduleController.php:27
* @route '/api/social-post-schedules'
*/
index83b0c5f9a6bc06c7af7b83b399e3f2f9Form.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index83b0c5f9a6bc06c7af7b83b399e3f2f9.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

index83b0c5f9a6bc06c7af7b83b399e3f2f9.form = index83b0c5f9a6bc06c7af7b83b399e3f2f9Form

/**
* Multiple routes resolve to \App\Http\Controllers\Api\SocialPostScheduleController::index, so this export is a
* dictionary keyed by URI rather than a callable. Call a specific route with `index['<uri>'](...)`,
* or import the route by name from your generated `routes/` directory.
*/
export const index = {
    '/api/mobile/social-post-schedules': indexb32460a50e91b3a9b891b8e438d134f2,
    '/api/social-post-schedules': index83b0c5f9a6bc06c7af7b83b399e3f2f9,
}

/**
* @see \App\Http\Controllers\Api\SocialPostScheduleController::store
* @see app/Http/Controllers/Api/SocialPostScheduleController.php:41
* @route '/api/mobile/social-post-schedules'
*/
const storeb32460a50e91b3a9b891b8e438d134f2 = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: storeb32460a50e91b3a9b891b8e438d134f2.url(options),
    method: 'post',
})

storeb32460a50e91b3a9b891b8e438d134f2.definition = {
    methods: ["post"],
    url: '/api/mobile/social-post-schedules',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\SocialPostScheduleController::store
* @see app/Http/Controllers/Api/SocialPostScheduleController.php:41
* @route '/api/mobile/social-post-schedules'
*/
storeb32460a50e91b3a9b891b8e438d134f2.url = (options?: RouteQueryOptions) => {
    return storeb32460a50e91b3a9b891b8e438d134f2.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\SocialPostScheduleController::store
* @see app/Http/Controllers/Api/SocialPostScheduleController.php:41
* @route '/api/mobile/social-post-schedules'
*/
storeb32460a50e91b3a9b891b8e438d134f2.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: storeb32460a50e91b3a9b891b8e438d134f2.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\SocialPostScheduleController::store
* @see app/Http/Controllers/Api/SocialPostScheduleController.php:41
* @route '/api/mobile/social-post-schedules'
*/
const storeb32460a50e91b3a9b891b8e438d134f2Form = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: storeb32460a50e91b3a9b891b8e438d134f2.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\SocialPostScheduleController::store
* @see app/Http/Controllers/Api/SocialPostScheduleController.php:41
* @route '/api/mobile/social-post-schedules'
*/
storeb32460a50e91b3a9b891b8e438d134f2Form.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: storeb32460a50e91b3a9b891b8e438d134f2.url(options),
    method: 'post',
})

storeb32460a50e91b3a9b891b8e438d134f2.form = storeb32460a50e91b3a9b891b8e438d134f2Form
/**
* @see \App\Http\Controllers\Api\SocialPostScheduleController::store
* @see app/Http/Controllers/Api/SocialPostScheduleController.php:41
* @route '/api/social-post-schedules'
*/
const store83b0c5f9a6bc06c7af7b83b399e3f2f9 = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store83b0c5f9a6bc06c7af7b83b399e3f2f9.url(options),
    method: 'post',
})

store83b0c5f9a6bc06c7af7b83b399e3f2f9.definition = {
    methods: ["post"],
    url: '/api/social-post-schedules',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\SocialPostScheduleController::store
* @see app/Http/Controllers/Api/SocialPostScheduleController.php:41
* @route '/api/social-post-schedules'
*/
store83b0c5f9a6bc06c7af7b83b399e3f2f9.url = (options?: RouteQueryOptions) => {
    return store83b0c5f9a6bc06c7af7b83b399e3f2f9.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\SocialPostScheduleController::store
* @see app/Http/Controllers/Api/SocialPostScheduleController.php:41
* @route '/api/social-post-schedules'
*/
store83b0c5f9a6bc06c7af7b83b399e3f2f9.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store83b0c5f9a6bc06c7af7b83b399e3f2f9.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\SocialPostScheduleController::store
* @see app/Http/Controllers/Api/SocialPostScheduleController.php:41
* @route '/api/social-post-schedules'
*/
const store83b0c5f9a6bc06c7af7b83b399e3f2f9Form = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store83b0c5f9a6bc06c7af7b83b399e3f2f9.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\SocialPostScheduleController::store
* @see app/Http/Controllers/Api/SocialPostScheduleController.php:41
* @route '/api/social-post-schedules'
*/
store83b0c5f9a6bc06c7af7b83b399e3f2f9Form.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store83b0c5f9a6bc06c7af7b83b399e3f2f9.url(options),
    method: 'post',
})

store83b0c5f9a6bc06c7af7b83b399e3f2f9.form = store83b0c5f9a6bc06c7af7b83b399e3f2f9Form

/**
* Multiple routes resolve to \App\Http\Controllers\Api\SocialPostScheduleController::store, so this export is a
* dictionary keyed by URI rather than a callable. Call a specific route with `store['<uri>'](...)`,
* or import the route by name from your generated `routes/` directory.
*/
export const store = {
    '/api/mobile/social-post-schedules': storeb32460a50e91b3a9b891b8e438d134f2,
    '/api/social-post-schedules': store83b0c5f9a6bc06c7af7b83b399e3f2f9,
}

/**
* @see \App\Http\Controllers\Api\SocialPostScheduleController::show
* @see app/Http/Controllers/Api/SocialPostScheduleController.php:34
* @route '/api/mobile/social-post-schedules/{socialPostSchedule}'
*/
const show63c93a94de940c6a987179ad49bc08a1 = (args: { socialPostSchedule: number | { id: number } } | [socialPostSchedule: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show63c93a94de940c6a987179ad49bc08a1.url(args, options),
    method: 'get',
})

show63c93a94de940c6a987179ad49bc08a1.definition = {
    methods: ["get","head"],
    url: '/api/mobile/social-post-schedules/{socialPostSchedule}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Api\SocialPostScheduleController::show
* @see app/Http/Controllers/Api/SocialPostScheduleController.php:34
* @route '/api/mobile/social-post-schedules/{socialPostSchedule}'
*/
show63c93a94de940c6a987179ad49bc08a1.url = (args: { socialPostSchedule: number | { id: number } } | [socialPostSchedule: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { socialPostSchedule: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { socialPostSchedule: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            socialPostSchedule: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        socialPostSchedule: typeof args.socialPostSchedule === 'object'
        ? args.socialPostSchedule.id
        : args.socialPostSchedule,
    }

    return show63c93a94de940c6a987179ad49bc08a1.definition.url
            .replace('{socialPostSchedule}', parsedArgs.socialPostSchedule.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\SocialPostScheduleController::show
* @see app/Http/Controllers/Api/SocialPostScheduleController.php:34
* @route '/api/mobile/social-post-schedules/{socialPostSchedule}'
*/
show63c93a94de940c6a987179ad49bc08a1.get = (args: { socialPostSchedule: number | { id: number } } | [socialPostSchedule: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show63c93a94de940c6a987179ad49bc08a1.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\SocialPostScheduleController::show
* @see app/Http/Controllers/Api/SocialPostScheduleController.php:34
* @route '/api/mobile/social-post-schedules/{socialPostSchedule}'
*/
show63c93a94de940c6a987179ad49bc08a1.head = (args: { socialPostSchedule: number | { id: number } } | [socialPostSchedule: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: show63c93a94de940c6a987179ad49bc08a1.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Api\SocialPostScheduleController::show
* @see app/Http/Controllers/Api/SocialPostScheduleController.php:34
* @route '/api/mobile/social-post-schedules/{socialPostSchedule}'
*/
const show63c93a94de940c6a987179ad49bc08a1Form = (args: { socialPostSchedule: number | { id: number } } | [socialPostSchedule: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show63c93a94de940c6a987179ad49bc08a1.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\SocialPostScheduleController::show
* @see app/Http/Controllers/Api/SocialPostScheduleController.php:34
* @route '/api/mobile/social-post-schedules/{socialPostSchedule}'
*/
show63c93a94de940c6a987179ad49bc08a1Form.get = (args: { socialPostSchedule: number | { id: number } } | [socialPostSchedule: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show63c93a94de940c6a987179ad49bc08a1.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\SocialPostScheduleController::show
* @see app/Http/Controllers/Api/SocialPostScheduleController.php:34
* @route '/api/mobile/social-post-schedules/{socialPostSchedule}'
*/
show63c93a94de940c6a987179ad49bc08a1Form.head = (args: { socialPostSchedule: number | { id: number } } | [socialPostSchedule: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show63c93a94de940c6a987179ad49bc08a1.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

show63c93a94de940c6a987179ad49bc08a1.form = show63c93a94de940c6a987179ad49bc08a1Form
/**
* @see \App\Http\Controllers\Api\SocialPostScheduleController::show
* @see app/Http/Controllers/Api/SocialPostScheduleController.php:34
* @route '/api/social-post-schedules/{socialPostSchedule}'
*/
const show53ab06544135aec7e6dd7adce211c68e = (args: { socialPostSchedule: number | { id: number } } | [socialPostSchedule: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show53ab06544135aec7e6dd7adce211c68e.url(args, options),
    method: 'get',
})

show53ab06544135aec7e6dd7adce211c68e.definition = {
    methods: ["get","head"],
    url: '/api/social-post-schedules/{socialPostSchedule}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Api\SocialPostScheduleController::show
* @see app/Http/Controllers/Api/SocialPostScheduleController.php:34
* @route '/api/social-post-schedules/{socialPostSchedule}'
*/
show53ab06544135aec7e6dd7adce211c68e.url = (args: { socialPostSchedule: number | { id: number } } | [socialPostSchedule: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { socialPostSchedule: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { socialPostSchedule: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            socialPostSchedule: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        socialPostSchedule: typeof args.socialPostSchedule === 'object'
        ? args.socialPostSchedule.id
        : args.socialPostSchedule,
    }

    return show53ab06544135aec7e6dd7adce211c68e.definition.url
            .replace('{socialPostSchedule}', parsedArgs.socialPostSchedule.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\SocialPostScheduleController::show
* @see app/Http/Controllers/Api/SocialPostScheduleController.php:34
* @route '/api/social-post-schedules/{socialPostSchedule}'
*/
show53ab06544135aec7e6dd7adce211c68e.get = (args: { socialPostSchedule: number | { id: number } } | [socialPostSchedule: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show53ab06544135aec7e6dd7adce211c68e.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\SocialPostScheduleController::show
* @see app/Http/Controllers/Api/SocialPostScheduleController.php:34
* @route '/api/social-post-schedules/{socialPostSchedule}'
*/
show53ab06544135aec7e6dd7adce211c68e.head = (args: { socialPostSchedule: number | { id: number } } | [socialPostSchedule: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: show53ab06544135aec7e6dd7adce211c68e.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Api\SocialPostScheduleController::show
* @see app/Http/Controllers/Api/SocialPostScheduleController.php:34
* @route '/api/social-post-schedules/{socialPostSchedule}'
*/
const show53ab06544135aec7e6dd7adce211c68eForm = (args: { socialPostSchedule: number | { id: number } } | [socialPostSchedule: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show53ab06544135aec7e6dd7adce211c68e.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\SocialPostScheduleController::show
* @see app/Http/Controllers/Api/SocialPostScheduleController.php:34
* @route '/api/social-post-schedules/{socialPostSchedule}'
*/
show53ab06544135aec7e6dd7adce211c68eForm.get = (args: { socialPostSchedule: number | { id: number } } | [socialPostSchedule: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show53ab06544135aec7e6dd7adce211c68e.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\SocialPostScheduleController::show
* @see app/Http/Controllers/Api/SocialPostScheduleController.php:34
* @route '/api/social-post-schedules/{socialPostSchedule}'
*/
show53ab06544135aec7e6dd7adce211c68eForm.head = (args: { socialPostSchedule: number | { id: number } } | [socialPostSchedule: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show53ab06544135aec7e6dd7adce211c68e.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

show53ab06544135aec7e6dd7adce211c68e.form = show53ab06544135aec7e6dd7adce211c68eForm

/**
* Multiple routes resolve to \App\Http\Controllers\Api\SocialPostScheduleController::show, so this export is a
* dictionary keyed by URI rather than a callable. Call a specific route with `show['<uri>'](...)`,
* or import the route by name from your generated `routes/` directory.
*/
export const show = {
    '/api/mobile/social-post-schedules/{socialPostSchedule}': show63c93a94de940c6a987179ad49bc08a1,
    '/api/social-post-schedules/{socialPostSchedule}': show53ab06544135aec7e6dd7adce211c68e,
}

/**
* @see \App\Http\Controllers\Api\SocialPostScheduleController::update
* @see app/Http/Controllers/Api/SocialPostScheduleController.php:66
* @route '/api/mobile/social-post-schedules/{socialPostSchedule}'
*/
const update63c93a94de940c6a987179ad49bc08a1 = (args: { socialPostSchedule: number | { id: number } } | [socialPostSchedule: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: update63c93a94de940c6a987179ad49bc08a1.url(args, options),
    method: 'patch',
})

update63c93a94de940c6a987179ad49bc08a1.definition = {
    methods: ["patch"],
    url: '/api/mobile/social-post-schedules/{socialPostSchedule}',
} satisfies RouteDefinition<["patch"]>

/**
* @see \App\Http\Controllers\Api\SocialPostScheduleController::update
* @see app/Http/Controllers/Api/SocialPostScheduleController.php:66
* @route '/api/mobile/social-post-schedules/{socialPostSchedule}'
*/
update63c93a94de940c6a987179ad49bc08a1.url = (args: { socialPostSchedule: number | { id: number } } | [socialPostSchedule: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { socialPostSchedule: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { socialPostSchedule: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            socialPostSchedule: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        socialPostSchedule: typeof args.socialPostSchedule === 'object'
        ? args.socialPostSchedule.id
        : args.socialPostSchedule,
    }

    return update63c93a94de940c6a987179ad49bc08a1.definition.url
            .replace('{socialPostSchedule}', parsedArgs.socialPostSchedule.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\SocialPostScheduleController::update
* @see app/Http/Controllers/Api/SocialPostScheduleController.php:66
* @route '/api/mobile/social-post-schedules/{socialPostSchedule}'
*/
update63c93a94de940c6a987179ad49bc08a1.patch = (args: { socialPostSchedule: number | { id: number } } | [socialPostSchedule: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: update63c93a94de940c6a987179ad49bc08a1.url(args, options),
    method: 'patch',
})

/**
* @see \App\Http\Controllers\Api\SocialPostScheduleController::update
* @see app/Http/Controllers/Api/SocialPostScheduleController.php:66
* @route '/api/mobile/social-post-schedules/{socialPostSchedule}'
*/
const update63c93a94de940c6a987179ad49bc08a1Form = (args: { socialPostSchedule: number | { id: number } } | [socialPostSchedule: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: update63c93a94de940c6a987179ad49bc08a1.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PATCH',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\SocialPostScheduleController::update
* @see app/Http/Controllers/Api/SocialPostScheduleController.php:66
* @route '/api/mobile/social-post-schedules/{socialPostSchedule}'
*/
update63c93a94de940c6a987179ad49bc08a1Form.patch = (args: { socialPostSchedule: number | { id: number } } | [socialPostSchedule: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: update63c93a94de940c6a987179ad49bc08a1.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PATCH',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

update63c93a94de940c6a987179ad49bc08a1.form = update63c93a94de940c6a987179ad49bc08a1Form
/**
* @see \App\Http\Controllers\Api\SocialPostScheduleController::update
* @see app/Http/Controllers/Api/SocialPostScheduleController.php:66
* @route '/api/social-post-schedules/{socialPostSchedule}'
*/
const update53ab06544135aec7e6dd7adce211c68e = (args: { socialPostSchedule: number | { id: number } } | [socialPostSchedule: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: update53ab06544135aec7e6dd7adce211c68e.url(args, options),
    method: 'patch',
})

update53ab06544135aec7e6dd7adce211c68e.definition = {
    methods: ["patch"],
    url: '/api/social-post-schedules/{socialPostSchedule}',
} satisfies RouteDefinition<["patch"]>

/**
* @see \App\Http\Controllers\Api\SocialPostScheduleController::update
* @see app/Http/Controllers/Api/SocialPostScheduleController.php:66
* @route '/api/social-post-schedules/{socialPostSchedule}'
*/
update53ab06544135aec7e6dd7adce211c68e.url = (args: { socialPostSchedule: number | { id: number } } | [socialPostSchedule: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { socialPostSchedule: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { socialPostSchedule: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            socialPostSchedule: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        socialPostSchedule: typeof args.socialPostSchedule === 'object'
        ? args.socialPostSchedule.id
        : args.socialPostSchedule,
    }

    return update53ab06544135aec7e6dd7adce211c68e.definition.url
            .replace('{socialPostSchedule}', parsedArgs.socialPostSchedule.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\SocialPostScheduleController::update
* @see app/Http/Controllers/Api/SocialPostScheduleController.php:66
* @route '/api/social-post-schedules/{socialPostSchedule}'
*/
update53ab06544135aec7e6dd7adce211c68e.patch = (args: { socialPostSchedule: number | { id: number } } | [socialPostSchedule: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: update53ab06544135aec7e6dd7adce211c68e.url(args, options),
    method: 'patch',
})

/**
* @see \App\Http\Controllers\Api\SocialPostScheduleController::update
* @see app/Http/Controllers/Api/SocialPostScheduleController.php:66
* @route '/api/social-post-schedules/{socialPostSchedule}'
*/
const update53ab06544135aec7e6dd7adce211c68eForm = (args: { socialPostSchedule: number | { id: number } } | [socialPostSchedule: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: update53ab06544135aec7e6dd7adce211c68e.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PATCH',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\SocialPostScheduleController::update
* @see app/Http/Controllers/Api/SocialPostScheduleController.php:66
* @route '/api/social-post-schedules/{socialPostSchedule}'
*/
update53ab06544135aec7e6dd7adce211c68eForm.patch = (args: { socialPostSchedule: number | { id: number } } | [socialPostSchedule: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: update53ab06544135aec7e6dd7adce211c68e.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PATCH',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

update53ab06544135aec7e6dd7adce211c68e.form = update53ab06544135aec7e6dd7adce211c68eForm

/**
* Multiple routes resolve to \App\Http\Controllers\Api\SocialPostScheduleController::update, so this export is a
* dictionary keyed by URI rather than a callable. Call a specific route with `update['<uri>'](...)`,
* or import the route by name from your generated `routes/` directory.
*/
export const update = {
    '/api/mobile/social-post-schedules/{socialPostSchedule}': update63c93a94de940c6a987179ad49bc08a1,
    '/api/social-post-schedules/{socialPostSchedule}': update53ab06544135aec7e6dd7adce211c68e,
}

/**
* @see \App\Http\Controllers\Api\SocialPostScheduleController::destroy
* @see app/Http/Controllers/Api/SocialPostScheduleController.php:111
* @route '/api/mobile/social-post-schedules/{socialPostSchedule}'
*/
const destroy63c93a94de940c6a987179ad49bc08a1 = (args: { socialPostSchedule: number | { id: number } } | [socialPostSchedule: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy63c93a94de940c6a987179ad49bc08a1.url(args, options),
    method: 'delete',
})

destroy63c93a94de940c6a987179ad49bc08a1.definition = {
    methods: ["delete"],
    url: '/api/mobile/social-post-schedules/{socialPostSchedule}',
} satisfies RouteDefinition<["delete"]>

/**
* @see \App\Http\Controllers\Api\SocialPostScheduleController::destroy
* @see app/Http/Controllers/Api/SocialPostScheduleController.php:111
* @route '/api/mobile/social-post-schedules/{socialPostSchedule}'
*/
destroy63c93a94de940c6a987179ad49bc08a1.url = (args: { socialPostSchedule: number | { id: number } } | [socialPostSchedule: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { socialPostSchedule: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { socialPostSchedule: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            socialPostSchedule: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        socialPostSchedule: typeof args.socialPostSchedule === 'object'
        ? args.socialPostSchedule.id
        : args.socialPostSchedule,
    }

    return destroy63c93a94de940c6a987179ad49bc08a1.definition.url
            .replace('{socialPostSchedule}', parsedArgs.socialPostSchedule.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\SocialPostScheduleController::destroy
* @see app/Http/Controllers/Api/SocialPostScheduleController.php:111
* @route '/api/mobile/social-post-schedules/{socialPostSchedule}'
*/
destroy63c93a94de940c6a987179ad49bc08a1.delete = (args: { socialPostSchedule: number | { id: number } } | [socialPostSchedule: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy63c93a94de940c6a987179ad49bc08a1.url(args, options),
    method: 'delete',
})

/**
* @see \App\Http\Controllers\Api\SocialPostScheduleController::destroy
* @see app/Http/Controllers/Api/SocialPostScheduleController.php:111
* @route '/api/mobile/social-post-schedules/{socialPostSchedule}'
*/
const destroy63c93a94de940c6a987179ad49bc08a1Form = (args: { socialPostSchedule: number | { id: number } } | [socialPostSchedule: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroy63c93a94de940c6a987179ad49bc08a1.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\SocialPostScheduleController::destroy
* @see app/Http/Controllers/Api/SocialPostScheduleController.php:111
* @route '/api/mobile/social-post-schedules/{socialPostSchedule}'
*/
destroy63c93a94de940c6a987179ad49bc08a1Form.delete = (args: { socialPostSchedule: number | { id: number } } | [socialPostSchedule: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroy63c93a94de940c6a987179ad49bc08a1.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

destroy63c93a94de940c6a987179ad49bc08a1.form = destroy63c93a94de940c6a987179ad49bc08a1Form
/**
* @see \App\Http\Controllers\Api\SocialPostScheduleController::destroy
* @see app/Http/Controllers/Api/SocialPostScheduleController.php:111
* @route '/api/social-post-schedules/{socialPostSchedule}'
*/
const destroy53ab06544135aec7e6dd7adce211c68e = (args: { socialPostSchedule: number | { id: number } } | [socialPostSchedule: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy53ab06544135aec7e6dd7adce211c68e.url(args, options),
    method: 'delete',
})

destroy53ab06544135aec7e6dd7adce211c68e.definition = {
    methods: ["delete"],
    url: '/api/social-post-schedules/{socialPostSchedule}',
} satisfies RouteDefinition<["delete"]>

/**
* @see \App\Http\Controllers\Api\SocialPostScheduleController::destroy
* @see app/Http/Controllers/Api/SocialPostScheduleController.php:111
* @route '/api/social-post-schedules/{socialPostSchedule}'
*/
destroy53ab06544135aec7e6dd7adce211c68e.url = (args: { socialPostSchedule: number | { id: number } } | [socialPostSchedule: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { socialPostSchedule: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { socialPostSchedule: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            socialPostSchedule: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        socialPostSchedule: typeof args.socialPostSchedule === 'object'
        ? args.socialPostSchedule.id
        : args.socialPostSchedule,
    }

    return destroy53ab06544135aec7e6dd7adce211c68e.definition.url
            .replace('{socialPostSchedule}', parsedArgs.socialPostSchedule.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\SocialPostScheduleController::destroy
* @see app/Http/Controllers/Api/SocialPostScheduleController.php:111
* @route '/api/social-post-schedules/{socialPostSchedule}'
*/
destroy53ab06544135aec7e6dd7adce211c68e.delete = (args: { socialPostSchedule: number | { id: number } } | [socialPostSchedule: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy53ab06544135aec7e6dd7adce211c68e.url(args, options),
    method: 'delete',
})

/**
* @see \App\Http\Controllers\Api\SocialPostScheduleController::destroy
* @see app/Http/Controllers/Api/SocialPostScheduleController.php:111
* @route '/api/social-post-schedules/{socialPostSchedule}'
*/
const destroy53ab06544135aec7e6dd7adce211c68eForm = (args: { socialPostSchedule: number | { id: number } } | [socialPostSchedule: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroy53ab06544135aec7e6dd7adce211c68e.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\SocialPostScheduleController::destroy
* @see app/Http/Controllers/Api/SocialPostScheduleController.php:111
* @route '/api/social-post-schedules/{socialPostSchedule}'
*/
destroy53ab06544135aec7e6dd7adce211c68eForm.delete = (args: { socialPostSchedule: number | { id: number } } | [socialPostSchedule: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroy53ab06544135aec7e6dd7adce211c68e.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

destroy53ab06544135aec7e6dd7adce211c68e.form = destroy53ab06544135aec7e6dd7adce211c68eForm

/**
* Multiple routes resolve to \App\Http\Controllers\Api\SocialPostScheduleController::destroy, so this export is a
* dictionary keyed by URI rather than a callable. Call a specific route with `destroy['<uri>'](...)`,
* or import the route by name from your generated `routes/` directory.
*/
export const destroy = {
    '/api/mobile/social-post-schedules/{socialPostSchedule}': destroy63c93a94de940c6a987179ad49bc08a1,
    '/api/social-post-schedules/{socialPostSchedule}': destroy53ab06544135aec7e6dd7adce211c68e,
}

const SocialPostScheduleController = { index, store, show, update, destroy }

export default SocialPostScheduleController