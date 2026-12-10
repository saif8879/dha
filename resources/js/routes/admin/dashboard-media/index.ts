import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../wayfinder'
/**
* @see \App\Http\Controllers\Admin\DashboardMediaController::index
* @see app/Http/Controllers/Admin/DashboardMediaController.php:19
* @route '/admin/dashboard-media'
*/
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/admin/dashboard-media',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Admin\DashboardMediaController::index
* @see app/Http/Controllers/Admin/DashboardMediaController.php:19
* @route '/admin/dashboard-media'
*/
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\DashboardMediaController::index
* @see app/Http/Controllers/Admin/DashboardMediaController.php:19
* @route '/admin/dashboard-media'
*/
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\DashboardMediaController::index
* @see app/Http/Controllers/Admin/DashboardMediaController.php:19
* @route '/admin/dashboard-media'
*/
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Admin\DashboardMediaController::index
* @see app/Http/Controllers/Admin/DashboardMediaController.php:19
* @route '/admin/dashboard-media'
*/
const indexForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\DashboardMediaController::index
* @see app/Http/Controllers/Admin/DashboardMediaController.php:19
* @route '/admin/dashboard-media'
*/
indexForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\DashboardMediaController::index
* @see app/Http/Controllers/Admin/DashboardMediaController.php:19
* @route '/admin/dashboard-media'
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
* @see \App\Http\Controllers\Admin\DashboardMediaController::create
* @see app/Http/Controllers/Admin/DashboardMediaController.php:34
* @route '/admin/dashboard-media/create'
*/
export const create = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: create.url(options),
    method: 'get',
})

create.definition = {
    methods: ["get","head"],
    url: '/admin/dashboard-media/create',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Admin\DashboardMediaController::create
* @see app/Http/Controllers/Admin/DashboardMediaController.php:34
* @route '/admin/dashboard-media/create'
*/
create.url = (options?: RouteQueryOptions) => {
    return create.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\DashboardMediaController::create
* @see app/Http/Controllers/Admin/DashboardMediaController.php:34
* @route '/admin/dashboard-media/create'
*/
create.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: create.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\DashboardMediaController::create
* @see app/Http/Controllers/Admin/DashboardMediaController.php:34
* @route '/admin/dashboard-media/create'
*/
create.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: create.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Admin\DashboardMediaController::create
* @see app/Http/Controllers/Admin/DashboardMediaController.php:34
* @route '/admin/dashboard-media/create'
*/
const createForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: create.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\DashboardMediaController::create
* @see app/Http/Controllers/Admin/DashboardMediaController.php:34
* @route '/admin/dashboard-media/create'
*/
createForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: create.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\DashboardMediaController::create
* @see app/Http/Controllers/Admin/DashboardMediaController.php:34
* @route '/admin/dashboard-media/create'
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
* @see \App\Http\Controllers\Admin\DashboardMediaController::store
* @see app/Http/Controllers/Admin/DashboardMediaController.php:49
* @route '/admin/dashboard-media'
*/
export const store = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

store.definition = {
    methods: ["post"],
    url: '/admin/dashboard-media',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Admin\DashboardMediaController::store
* @see app/Http/Controllers/Admin/DashboardMediaController.php:49
* @route '/admin/dashboard-media'
*/
store.url = (options?: RouteQueryOptions) => {
    return store.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\DashboardMediaController::store
* @see app/Http/Controllers/Admin/DashboardMediaController.php:49
* @route '/admin/dashboard-media'
*/
store.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\DashboardMediaController::store
* @see app/Http/Controllers/Admin/DashboardMediaController.php:49
* @route '/admin/dashboard-media'
*/
const storeForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\DashboardMediaController::store
* @see app/Http/Controllers/Admin/DashboardMediaController.php:49
* @route '/admin/dashboard-media'
*/
storeForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

store.form = storeForm

/**
* @see \App\Http\Controllers\Admin\DashboardMediaController::update
* @see app/Http/Controllers/Admin/DashboardMediaController.php:61
* @route '/admin/dashboard-media/{dashboardMedia}'
*/
export const update = (args: { dashboardMedia: number | { id: number } } | [dashboardMedia: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: update.url(args, options),
    method: 'post',
})

update.definition = {
    methods: ["post"],
    url: '/admin/dashboard-media/{dashboardMedia}',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Admin\DashboardMediaController::update
* @see app/Http/Controllers/Admin/DashboardMediaController.php:61
* @route '/admin/dashboard-media/{dashboardMedia}'
*/
update.url = (args: { dashboardMedia: number | { id: number } } | [dashboardMedia: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { dashboardMedia: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { dashboardMedia: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            dashboardMedia: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        dashboardMedia: typeof args.dashboardMedia === 'object'
        ? args.dashboardMedia.id
        : args.dashboardMedia,
    }

    return update.definition.url
            .replace('{dashboardMedia}', parsedArgs.dashboardMedia.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\DashboardMediaController::update
* @see app/Http/Controllers/Admin/DashboardMediaController.php:61
* @route '/admin/dashboard-media/{dashboardMedia}'
*/
update.post = (args: { dashboardMedia: number | { id: number } } | [dashboardMedia: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: update.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\DashboardMediaController::update
* @see app/Http/Controllers/Admin/DashboardMediaController.php:61
* @route '/admin/dashboard-media/{dashboardMedia}'
*/
const updateForm = (args: { dashboardMedia: number | { id: number } } | [dashboardMedia: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: update.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\DashboardMediaController::update
* @see app/Http/Controllers/Admin/DashboardMediaController.php:61
* @route '/admin/dashboard-media/{dashboardMedia}'
*/
updateForm.post = (args: { dashboardMedia: number | { id: number } } | [dashboardMedia: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: update.url(args, options),
    method: 'post',
})

update.form = updateForm

/**
* @see \App\Http\Controllers\Admin\DashboardMediaController::destroy
* @see app/Http/Controllers/Admin/DashboardMediaController.php:102
* @route '/admin/dashboard-media/{dashboardMedia}'
*/
export const destroy = (args: { dashboardMedia: number | { id: number } } | [dashboardMedia: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy.url(args, options),
    method: 'delete',
})

destroy.definition = {
    methods: ["delete"],
    url: '/admin/dashboard-media/{dashboardMedia}',
} satisfies RouteDefinition<["delete"]>

/**
* @see \App\Http\Controllers\Admin\DashboardMediaController::destroy
* @see app/Http/Controllers/Admin/DashboardMediaController.php:102
* @route '/admin/dashboard-media/{dashboardMedia}'
*/
destroy.url = (args: { dashboardMedia: number | { id: number } } | [dashboardMedia: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { dashboardMedia: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { dashboardMedia: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            dashboardMedia: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        dashboardMedia: typeof args.dashboardMedia === 'object'
        ? args.dashboardMedia.id
        : args.dashboardMedia,
    }

    return destroy.definition.url
            .replace('{dashboardMedia}', parsedArgs.dashboardMedia.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\DashboardMediaController::destroy
* @see app/Http/Controllers/Admin/DashboardMediaController.php:102
* @route '/admin/dashboard-media/{dashboardMedia}'
*/
destroy.delete = (args: { dashboardMedia: number | { id: number } } | [dashboardMedia: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy.url(args, options),
    method: 'delete',
})

/**
* @see \App\Http\Controllers\Admin\DashboardMediaController::destroy
* @see app/Http/Controllers/Admin/DashboardMediaController.php:102
* @route '/admin/dashboard-media/{dashboardMedia}'
*/
const destroyForm = (args: { dashboardMedia: number | { id: number } } | [dashboardMedia: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroy.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\DashboardMediaController::destroy
* @see app/Http/Controllers/Admin/DashboardMediaController.php:102
* @route '/admin/dashboard-media/{dashboardMedia}'
*/
destroyForm.delete = (args: { dashboardMedia: number | { id: number } } | [dashboardMedia: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroy.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

destroy.form = destroyForm

const dashboardMedia = {
    index: Object.assign(index, index),
    create: Object.assign(create, create),
    store: Object.assign(store, store),
    update: Object.assign(update, update),
    destroy: Object.assign(destroy, destroy),
}

export default dashboardMedia