import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../wayfinder'
/**
* @see \App\Http\Controllers\Admin\AppNotificationController::index
* @see app/Http/Controllers/Admin/AppNotificationController.php:22
* @route '/admin/app-notifications'
*/
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/admin/app-notifications',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Admin\AppNotificationController::index
* @see app/Http/Controllers/Admin/AppNotificationController.php:22
* @route '/admin/app-notifications'
*/
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\AppNotificationController::index
* @see app/Http/Controllers/Admin/AppNotificationController.php:22
* @route '/admin/app-notifications'
*/
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\AppNotificationController::index
* @see app/Http/Controllers/Admin/AppNotificationController.php:22
* @route '/admin/app-notifications'
*/
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Admin\AppNotificationController::index
* @see app/Http/Controllers/Admin/AppNotificationController.php:22
* @route '/admin/app-notifications'
*/
const indexForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\AppNotificationController::index
* @see app/Http/Controllers/Admin/AppNotificationController.php:22
* @route '/admin/app-notifications'
*/
indexForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\AppNotificationController::index
* @see app/Http/Controllers/Admin/AppNotificationController.php:22
* @route '/admin/app-notifications'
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
* @see \App\Http\Controllers\Admin\AppNotificationController::store
* @see app/Http/Controllers/Admin/AppNotificationController.php:32
* @route '/admin/app-notifications'
*/
export const store = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

store.definition = {
    methods: ["post"],
    url: '/admin/app-notifications',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Admin\AppNotificationController::store
* @see app/Http/Controllers/Admin/AppNotificationController.php:32
* @route '/admin/app-notifications'
*/
store.url = (options?: RouteQueryOptions) => {
    return store.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\AppNotificationController::store
* @see app/Http/Controllers/Admin/AppNotificationController.php:32
* @route '/admin/app-notifications'
*/
store.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\AppNotificationController::store
* @see app/Http/Controllers/Admin/AppNotificationController.php:32
* @route '/admin/app-notifications'
*/
const storeForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\AppNotificationController::store
* @see app/Http/Controllers/Admin/AppNotificationController.php:32
* @route '/admin/app-notifications'
*/
storeForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

store.form = storeForm

const appNotifications = {
    index: Object.assign(index, index),
    store: Object.assign(store, store),
}

export default appNotifications