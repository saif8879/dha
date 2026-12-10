import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../wayfinder'
/**
* @see \App\Http\Controllers\AccountDeletionRequestController::create
* @see app/Http/Controllers/AccountDeletionRequestController.php:16
* @route '/account-deletion-request'
*/
export const create = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: create.url(options),
    method: 'get',
})

create.definition = {
    methods: ["get","head"],
    url: '/account-deletion-request',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\AccountDeletionRequestController::create
* @see app/Http/Controllers/AccountDeletionRequestController.php:16
* @route '/account-deletion-request'
*/
create.url = (options?: RouteQueryOptions) => {
    return create.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\AccountDeletionRequestController::create
* @see app/Http/Controllers/AccountDeletionRequestController.php:16
* @route '/account-deletion-request'
*/
create.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: create.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\AccountDeletionRequestController::create
* @see app/Http/Controllers/AccountDeletionRequestController.php:16
* @route '/account-deletion-request'
*/
create.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: create.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\AccountDeletionRequestController::create
* @see app/Http/Controllers/AccountDeletionRequestController.php:16
* @route '/account-deletion-request'
*/
const createForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: create.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\AccountDeletionRequestController::create
* @see app/Http/Controllers/AccountDeletionRequestController.php:16
* @route '/account-deletion-request'
*/
createForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: create.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\AccountDeletionRequestController::create
* @see app/Http/Controllers/AccountDeletionRequestController.php:16
* @route '/account-deletion-request'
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
* @see \App\Http\Controllers\AccountDeletionRequestController::store
* @see app/Http/Controllers/AccountDeletionRequestController.php:21
* @route '/account-deletion-request'
*/
export const store = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

store.definition = {
    methods: ["post"],
    url: '/account-deletion-request',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\AccountDeletionRequestController::store
* @see app/Http/Controllers/AccountDeletionRequestController.php:21
* @route '/account-deletion-request'
*/
store.url = (options?: RouteQueryOptions) => {
    return store.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\AccountDeletionRequestController::store
* @see app/Http/Controllers/AccountDeletionRequestController.php:21
* @route '/account-deletion-request'
*/
store.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\AccountDeletionRequestController::store
* @see app/Http/Controllers/AccountDeletionRequestController.php:21
* @route '/account-deletion-request'
*/
const storeForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\AccountDeletionRequestController::store
* @see app/Http/Controllers/AccountDeletionRequestController.php:21
* @route '/account-deletion-request'
*/
storeForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

store.form = storeForm

const accountDeletionRequest = {
    create: Object.assign(create, create),
    store: Object.assign(store, store),
}

export default accountDeletionRequest