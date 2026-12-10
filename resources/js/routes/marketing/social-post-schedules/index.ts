import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../wayfinder'
/**
* @see \App\Http\Controllers\SocialPostSchedulePageController::index
* @see app/Http/Controllers/SocialPostSchedulePageController.php:17
* @route '/marketing/social-posts/schedules'
*/
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/marketing/social-posts/schedules',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\SocialPostSchedulePageController::index
* @see app/Http/Controllers/SocialPostSchedulePageController.php:17
* @route '/marketing/social-posts/schedules'
*/
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\SocialPostSchedulePageController::index
* @see app/Http/Controllers/SocialPostSchedulePageController.php:17
* @route '/marketing/social-posts/schedules'
*/
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\SocialPostSchedulePageController::index
* @see app/Http/Controllers/SocialPostSchedulePageController.php:17
* @route '/marketing/social-posts/schedules'
*/
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\SocialPostSchedulePageController::index
* @see app/Http/Controllers/SocialPostSchedulePageController.php:17
* @route '/marketing/social-posts/schedules'
*/
const indexForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\SocialPostSchedulePageController::index
* @see app/Http/Controllers/SocialPostSchedulePageController.php:17
* @route '/marketing/social-posts/schedules'
*/
indexForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\SocialPostSchedulePageController::index
* @see app/Http/Controllers/SocialPostSchedulePageController.php:17
* @route '/marketing/social-posts/schedules'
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
* @see \App\Http\Controllers\SocialPostSchedulePageController::create
* @see app/Http/Controllers/SocialPostSchedulePageController.php:22
* @route '/marketing/social-posts/schedules/create'
*/
export const create = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: create.url(options),
    method: 'get',
})

create.definition = {
    methods: ["get","head"],
    url: '/marketing/social-posts/schedules/create',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\SocialPostSchedulePageController::create
* @see app/Http/Controllers/SocialPostSchedulePageController.php:22
* @route '/marketing/social-posts/schedules/create'
*/
create.url = (options?: RouteQueryOptions) => {
    return create.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\SocialPostSchedulePageController::create
* @see app/Http/Controllers/SocialPostSchedulePageController.php:22
* @route '/marketing/social-posts/schedules/create'
*/
create.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: create.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\SocialPostSchedulePageController::create
* @see app/Http/Controllers/SocialPostSchedulePageController.php:22
* @route '/marketing/social-posts/schedules/create'
*/
create.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: create.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\SocialPostSchedulePageController::create
* @see app/Http/Controllers/SocialPostSchedulePageController.php:22
* @route '/marketing/social-posts/schedules/create'
*/
const createForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: create.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\SocialPostSchedulePageController::create
* @see app/Http/Controllers/SocialPostSchedulePageController.php:22
* @route '/marketing/social-posts/schedules/create'
*/
createForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: create.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\SocialPostSchedulePageController::create
* @see app/Http/Controllers/SocialPostSchedulePageController.php:22
* @route '/marketing/social-posts/schedules/create'
*/
createForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: create.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

create.form = createForm

/**
* @see \App\Http\Controllers\SocialPostSchedulePageController::edit
* @see app/Http/Controllers/SocialPostSchedulePageController.php:27
* @route '/marketing/social-posts/schedules/{socialPostSchedule}/edit'
*/
export const edit = (args: { socialPostSchedule: number | { id: number } } | [socialPostSchedule: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: edit.url(args, options),
    method: 'get',
})

edit.definition = {
    methods: ["get","head"],
    url: '/marketing/social-posts/schedules/{socialPostSchedule}/edit',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\SocialPostSchedulePageController::edit
* @see app/Http/Controllers/SocialPostSchedulePageController.php:27
* @route '/marketing/social-posts/schedules/{socialPostSchedule}/edit'
*/
edit.url = (args: { socialPostSchedule: number | { id: number } } | [socialPostSchedule: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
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

    return edit.definition.url
            .replace('{socialPostSchedule}', parsedArgs.socialPostSchedule.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\SocialPostSchedulePageController::edit
* @see app/Http/Controllers/SocialPostSchedulePageController.php:27
* @route '/marketing/social-posts/schedules/{socialPostSchedule}/edit'
*/
edit.get = (args: { socialPostSchedule: number | { id: number } } | [socialPostSchedule: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: edit.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\SocialPostSchedulePageController::edit
* @see app/Http/Controllers/SocialPostSchedulePageController.php:27
* @route '/marketing/social-posts/schedules/{socialPostSchedule}/edit'
*/
edit.head = (args: { socialPostSchedule: number | { id: number } } | [socialPostSchedule: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: edit.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\SocialPostSchedulePageController::edit
* @see app/Http/Controllers/SocialPostSchedulePageController.php:27
* @route '/marketing/social-posts/schedules/{socialPostSchedule}/edit'
*/
const editForm = (args: { socialPostSchedule: number | { id: number } } | [socialPostSchedule: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: edit.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\SocialPostSchedulePageController::edit
* @see app/Http/Controllers/SocialPostSchedulePageController.php:27
* @route '/marketing/social-posts/schedules/{socialPostSchedule}/edit'
*/
editForm.get = (args: { socialPostSchedule: number | { id: number } } | [socialPostSchedule: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: edit.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\SocialPostSchedulePageController::edit
* @see app/Http/Controllers/SocialPostSchedulePageController.php:27
* @route '/marketing/social-posts/schedules/{socialPostSchedule}/edit'
*/
editForm.head = (args: { socialPostSchedule: number | { id: number } } | [socialPostSchedule: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: edit.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

edit.form = editForm

const socialPostSchedules = {
    index: Object.assign(index, index),
    create: Object.assign(create, create),
    edit: Object.assign(edit, edit),
}

export default socialPostSchedules