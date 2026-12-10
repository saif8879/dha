import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\Admin\CreditManagementController::adjust
* @see app/Http/Controllers/Admin/CreditManagementController.php:87
* @route '/admin/credits/users/{user}/adjust'
*/
export const adjust = (args: { user: number | { id: number } } | [user: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: adjust.url(args, options),
    method: 'post',
})

adjust.definition = {
    methods: ["post"],
    url: '/admin/credits/users/{user}/adjust',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Admin\CreditManagementController::adjust
* @see app/Http/Controllers/Admin/CreditManagementController.php:87
* @route '/admin/credits/users/{user}/adjust'
*/
adjust.url = (args: { user: number | { id: number } } | [user: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { user: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { user: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            user: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        user: typeof args.user === 'object'
        ? args.user.id
        : args.user,
    }

    return adjust.definition.url
            .replace('{user}', parsedArgs.user.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\CreditManagementController::adjust
* @see app/Http/Controllers/Admin/CreditManagementController.php:87
* @route '/admin/credits/users/{user}/adjust'
*/
adjust.post = (args: { user: number | { id: number } } | [user: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: adjust.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\CreditManagementController::adjust
* @see app/Http/Controllers/Admin/CreditManagementController.php:87
* @route '/admin/credits/users/{user}/adjust'
*/
const adjustForm = (args: { user: number | { id: number } } | [user: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: adjust.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\CreditManagementController::adjust
* @see app/Http/Controllers/Admin/CreditManagementController.php:87
* @route '/admin/credits/users/{user}/adjust'
*/
adjustForm.post = (args: { user: number | { id: number } } | [user: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: adjust.url(args, options),
    method: 'post',
})

adjust.form = adjustForm

/**
* @see \App\Http\Controllers\Admin\CreditManagementController::policy
* @see app/Http/Controllers/Admin/CreditManagementController.php:104
* @route '/admin/credits/users/{user}/policy'
*/
export const policy = (args: { user: number | { id: number } } | [user: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: policy.url(args, options),
    method: 'put',
})

policy.definition = {
    methods: ["put"],
    url: '/admin/credits/users/{user}/policy',
} satisfies RouteDefinition<["put"]>

/**
* @see \App\Http\Controllers\Admin\CreditManagementController::policy
* @see app/Http/Controllers/Admin/CreditManagementController.php:104
* @route '/admin/credits/users/{user}/policy'
*/
policy.url = (args: { user: number | { id: number } } | [user: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { user: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { user: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            user: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        user: typeof args.user === 'object'
        ? args.user.id
        : args.user,
    }

    return policy.definition.url
            .replace('{user}', parsedArgs.user.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\CreditManagementController::policy
* @see app/Http/Controllers/Admin/CreditManagementController.php:104
* @route '/admin/credits/users/{user}/policy'
*/
policy.put = (args: { user: number | { id: number } } | [user: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: policy.url(args, options),
    method: 'put',
})

/**
* @see \App\Http\Controllers\Admin\CreditManagementController::policy
* @see app/Http/Controllers/Admin/CreditManagementController.php:104
* @route '/admin/credits/users/{user}/policy'
*/
const policyForm = (args: { user: number | { id: number } } | [user: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: policy.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\CreditManagementController::policy
* @see app/Http/Controllers/Admin/CreditManagementController.php:104
* @route '/admin/credits/users/{user}/policy'
*/
policyForm.put = (args: { user: number | { id: number } } | [user: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: policy.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

policy.form = policyForm

const users = {
    adjust: Object.assign(adjust, adjust),
    policy: Object.assign(policy, policy),
}

export default users