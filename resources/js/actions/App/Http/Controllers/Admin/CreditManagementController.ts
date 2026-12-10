import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Admin\CreditManagementController::index
* @see app/Http/Controllers/Admin/CreditManagementController.php:20
* @route '/admin/credits'
*/
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/admin/credits',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Admin\CreditManagementController::index
* @see app/Http/Controllers/Admin/CreditManagementController.php:20
* @route '/admin/credits'
*/
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\CreditManagementController::index
* @see app/Http/Controllers/Admin/CreditManagementController.php:20
* @route '/admin/credits'
*/
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\CreditManagementController::index
* @see app/Http/Controllers/Admin/CreditManagementController.php:20
* @route '/admin/credits'
*/
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Admin\CreditManagementController::index
* @see app/Http/Controllers/Admin/CreditManagementController.php:20
* @route '/admin/credits'
*/
const indexForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\CreditManagementController::index
* @see app/Http/Controllers/Admin/CreditManagementController.php:20
* @route '/admin/credits'
*/
indexForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\CreditManagementController::index
* @see app/Http/Controllers/Admin/CreditManagementController.php:20
* @route '/admin/credits'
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
* @see \App\Http\Controllers\Admin\CreditManagementController::updateRules
* @see app/Http/Controllers/Admin/CreditManagementController.php:55
* @route '/admin/credits/rules'
*/
export const updateRules = (options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: updateRules.url(options),
    method: 'put',
})

updateRules.definition = {
    methods: ["put"],
    url: '/admin/credits/rules',
} satisfies RouteDefinition<["put"]>

/**
* @see \App\Http\Controllers\Admin\CreditManagementController::updateRules
* @see app/Http/Controllers/Admin/CreditManagementController.php:55
* @route '/admin/credits/rules'
*/
updateRules.url = (options?: RouteQueryOptions) => {
    return updateRules.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\CreditManagementController::updateRules
* @see app/Http/Controllers/Admin/CreditManagementController.php:55
* @route '/admin/credits/rules'
*/
updateRules.put = (options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: updateRules.url(options),
    method: 'put',
})

/**
* @see \App\Http\Controllers\Admin\CreditManagementController::updateRules
* @see app/Http/Controllers/Admin/CreditManagementController.php:55
* @route '/admin/credits/rules'
*/
const updateRulesForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: updateRules.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\CreditManagementController::updateRules
* @see app/Http/Controllers/Admin/CreditManagementController.php:55
* @route '/admin/credits/rules'
*/
updateRulesForm.put = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: updateRules.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

updateRules.form = updateRulesForm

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
* @see \App\Http\Controllers\Admin\CreditManagementController::updatePolicy
* @see app/Http/Controllers/Admin/CreditManagementController.php:104
* @route '/admin/credits/users/{user}/policy'
*/
export const updatePolicy = (args: { user: number | { id: number } } | [user: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: updatePolicy.url(args, options),
    method: 'put',
})

updatePolicy.definition = {
    methods: ["put"],
    url: '/admin/credits/users/{user}/policy',
} satisfies RouteDefinition<["put"]>

/**
* @see \App\Http\Controllers\Admin\CreditManagementController::updatePolicy
* @see app/Http/Controllers/Admin/CreditManagementController.php:104
* @route '/admin/credits/users/{user}/policy'
*/
updatePolicy.url = (args: { user: number | { id: number } } | [user: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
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

    return updatePolicy.definition.url
            .replace('{user}', parsedArgs.user.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\CreditManagementController::updatePolicy
* @see app/Http/Controllers/Admin/CreditManagementController.php:104
* @route '/admin/credits/users/{user}/policy'
*/
updatePolicy.put = (args: { user: number | { id: number } } | [user: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: updatePolicy.url(args, options),
    method: 'put',
})

/**
* @see \App\Http\Controllers\Admin\CreditManagementController::updatePolicy
* @see app/Http/Controllers/Admin/CreditManagementController.php:104
* @route '/admin/credits/users/{user}/policy'
*/
const updatePolicyForm = (args: { user: number | { id: number } } | [user: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: updatePolicy.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\CreditManagementController::updatePolicy
* @see app/Http/Controllers/Admin/CreditManagementController.php:104
* @route '/admin/credits/users/{user}/policy'
*/
updatePolicyForm.put = (args: { user: number | { id: number } } | [user: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: updatePolicy.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

updatePolicy.form = updatePolicyForm

const CreditManagementController = { index, updateRules, adjust, updatePolicy }

export default CreditManagementController