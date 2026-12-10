import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../wayfinder'
/**
* @see \App\Http\Controllers\Admin\OnboardingCallRequestController::index
* @see app/Http/Controllers/Admin/OnboardingCallRequestController.php:15
* @route '/admin/onboarding-calls'
*/
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/admin/onboarding-calls',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Admin\OnboardingCallRequestController::index
* @see app/Http/Controllers/Admin/OnboardingCallRequestController.php:15
* @route '/admin/onboarding-calls'
*/
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\OnboardingCallRequestController::index
* @see app/Http/Controllers/Admin/OnboardingCallRequestController.php:15
* @route '/admin/onboarding-calls'
*/
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\OnboardingCallRequestController::index
* @see app/Http/Controllers/Admin/OnboardingCallRequestController.php:15
* @route '/admin/onboarding-calls'
*/
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Admin\OnboardingCallRequestController::index
* @see app/Http/Controllers/Admin/OnboardingCallRequestController.php:15
* @route '/admin/onboarding-calls'
*/
const indexForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\OnboardingCallRequestController::index
* @see app/Http/Controllers/Admin/OnboardingCallRequestController.php:15
* @route '/admin/onboarding-calls'
*/
indexForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\OnboardingCallRequestController::index
* @see app/Http/Controllers/Admin/OnboardingCallRequestController.php:15
* @route '/admin/onboarding-calls'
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
* @see \App\Http\Controllers\Admin\OnboardingCallRequestController::update
* @see app/Http/Controllers/Admin/OnboardingCallRequestController.php:64
* @route '/admin/onboarding-calls/{callRequest}'
*/
export const update = (args: { callRequest: number | { id: number } } | [callRequest: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: update.url(args, options),
    method: 'patch',
})

update.definition = {
    methods: ["patch"],
    url: '/admin/onboarding-calls/{callRequest}',
} satisfies RouteDefinition<["patch"]>

/**
* @see \App\Http\Controllers\Admin\OnboardingCallRequestController::update
* @see app/Http/Controllers/Admin/OnboardingCallRequestController.php:64
* @route '/admin/onboarding-calls/{callRequest}'
*/
update.url = (args: { callRequest: number | { id: number } } | [callRequest: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { callRequest: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { callRequest: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            callRequest: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        callRequest: typeof args.callRequest === 'object'
        ? args.callRequest.id
        : args.callRequest,
    }

    return update.definition.url
            .replace('{callRequest}', parsedArgs.callRequest.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\OnboardingCallRequestController::update
* @see app/Http/Controllers/Admin/OnboardingCallRequestController.php:64
* @route '/admin/onboarding-calls/{callRequest}'
*/
update.patch = (args: { callRequest: number | { id: number } } | [callRequest: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: update.url(args, options),
    method: 'patch',
})

/**
* @see \App\Http\Controllers\Admin\OnboardingCallRequestController::update
* @see app/Http/Controllers/Admin/OnboardingCallRequestController.php:64
* @route '/admin/onboarding-calls/{callRequest}'
*/
const updateForm = (args: { callRequest: number | { id: number } } | [callRequest: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: update.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PATCH',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\OnboardingCallRequestController::update
* @see app/Http/Controllers/Admin/OnboardingCallRequestController.php:64
* @route '/admin/onboarding-calls/{callRequest}'
*/
updateForm.patch = (args: { callRequest: number | { id: number } } | [callRequest: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: update.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PATCH',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

update.form = updateForm

const onboardingCalls = {
    index: Object.assign(index, index),
    update: Object.assign(update, update),
}

export default onboardingCalls