import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../wayfinder'
/**
* @see \App\Http\Controllers\Admin\AccountDeletionRequestController::index
* @see app/Http/Controllers/Admin/AccountDeletionRequestController.php:15
* @route '/admin/account-deletion-requests'
*/
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/admin/account-deletion-requests',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Admin\AccountDeletionRequestController::index
* @see app/Http/Controllers/Admin/AccountDeletionRequestController.php:15
* @route '/admin/account-deletion-requests'
*/
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\AccountDeletionRequestController::index
* @see app/Http/Controllers/Admin/AccountDeletionRequestController.php:15
* @route '/admin/account-deletion-requests'
*/
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\AccountDeletionRequestController::index
* @see app/Http/Controllers/Admin/AccountDeletionRequestController.php:15
* @route '/admin/account-deletion-requests'
*/
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Admin\AccountDeletionRequestController::index
* @see app/Http/Controllers/Admin/AccountDeletionRequestController.php:15
* @route '/admin/account-deletion-requests'
*/
const indexForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\AccountDeletionRequestController::index
* @see app/Http/Controllers/Admin/AccountDeletionRequestController.php:15
* @route '/admin/account-deletion-requests'
*/
indexForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\AccountDeletionRequestController::index
* @see app/Http/Controllers/Admin/AccountDeletionRequestController.php:15
* @route '/admin/account-deletion-requests'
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
* @see \App\Http\Controllers\Admin\AccountDeletionRequestController::update
* @see app/Http/Controllers/Admin/AccountDeletionRequestController.php:46
* @route '/admin/account-deletion-requests/{deletionRequest}'
*/
export const update = (args: { deletionRequest: number | { id: number } } | [deletionRequest: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: update.url(args, options),
    method: 'patch',
})

update.definition = {
    methods: ["patch"],
    url: '/admin/account-deletion-requests/{deletionRequest}',
} satisfies RouteDefinition<["patch"]>

/**
* @see \App\Http\Controllers\Admin\AccountDeletionRequestController::update
* @see app/Http/Controllers/Admin/AccountDeletionRequestController.php:46
* @route '/admin/account-deletion-requests/{deletionRequest}'
*/
update.url = (args: { deletionRequest: number | { id: number } } | [deletionRequest: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { deletionRequest: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { deletionRequest: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            deletionRequest: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        deletionRequest: typeof args.deletionRequest === 'object'
        ? args.deletionRequest.id
        : args.deletionRequest,
    }

    return update.definition.url
            .replace('{deletionRequest}', parsedArgs.deletionRequest.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\AccountDeletionRequestController::update
* @see app/Http/Controllers/Admin/AccountDeletionRequestController.php:46
* @route '/admin/account-deletion-requests/{deletionRequest}'
*/
update.patch = (args: { deletionRequest: number | { id: number } } | [deletionRequest: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: update.url(args, options),
    method: 'patch',
})

/**
* @see \App\Http\Controllers\Admin\AccountDeletionRequestController::update
* @see app/Http/Controllers/Admin/AccountDeletionRequestController.php:46
* @route '/admin/account-deletion-requests/{deletionRequest}'
*/
const updateForm = (args: { deletionRequest: number | { id: number } } | [deletionRequest: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: update.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PATCH',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\AccountDeletionRequestController::update
* @see app/Http/Controllers/Admin/AccountDeletionRequestController.php:46
* @route '/admin/account-deletion-requests/{deletionRequest}'
*/
updateForm.patch = (args: { deletionRequest: number | { id: number } } | [deletionRequest: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: update.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PATCH',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

update.form = updateForm

const accountDeletionRequests = {
    index: Object.assign(index, index),
    update: Object.assign(update, update),
}

export default accountDeletionRequests