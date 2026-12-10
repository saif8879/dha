import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../wayfinder'
/**
* @see \App\Http\Controllers\Admin\SubAdminController::index
* @see app/Http/Controllers/Admin/SubAdminController.php:21
* @route '/admin/sub-admins'
*/
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/admin/sub-admins',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Admin\SubAdminController::index
* @see app/Http/Controllers/Admin/SubAdminController.php:21
* @route '/admin/sub-admins'
*/
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\SubAdminController::index
* @see app/Http/Controllers/Admin/SubAdminController.php:21
* @route '/admin/sub-admins'
*/
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\SubAdminController::index
* @see app/Http/Controllers/Admin/SubAdminController.php:21
* @route '/admin/sub-admins'
*/
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Admin\SubAdminController::index
* @see app/Http/Controllers/Admin/SubAdminController.php:21
* @route '/admin/sub-admins'
*/
const indexForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\SubAdminController::index
* @see app/Http/Controllers/Admin/SubAdminController.php:21
* @route '/admin/sub-admins'
*/
indexForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\SubAdminController::index
* @see app/Http/Controllers/Admin/SubAdminController.php:21
* @route '/admin/sub-admins'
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
* @see \App\Http\Controllers\Admin\SubAdminController::store
* @see app/Http/Controllers/Admin/SubAdminController.php:47
* @route '/admin/sub-admins'
*/
export const store = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

store.definition = {
    methods: ["post"],
    url: '/admin/sub-admins',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Admin\SubAdminController::store
* @see app/Http/Controllers/Admin/SubAdminController.php:47
* @route '/admin/sub-admins'
*/
store.url = (options?: RouteQueryOptions) => {
    return store.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\SubAdminController::store
* @see app/Http/Controllers/Admin/SubAdminController.php:47
* @route '/admin/sub-admins'
*/
store.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\SubAdminController::store
* @see app/Http/Controllers/Admin/SubAdminController.php:47
* @route '/admin/sub-admins'
*/
const storeForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\SubAdminController::store
* @see app/Http/Controllers/Admin/SubAdminController.php:47
* @route '/admin/sub-admins'
*/
storeForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

store.form = storeForm

/**
* @see \App\Http\Controllers\Admin\SubAdminController::update
* @see app/Http/Controllers/Admin/SubAdminController.php:74
* @route '/admin/sub-admins/{subAdmin}'
*/
export const update = (args: { subAdmin: number | { id: number } } | [subAdmin: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: update.url(args, options),
    method: 'put',
})

update.definition = {
    methods: ["put"],
    url: '/admin/sub-admins/{subAdmin}',
} satisfies RouteDefinition<["put"]>

/**
* @see \App\Http\Controllers\Admin\SubAdminController::update
* @see app/Http/Controllers/Admin/SubAdminController.php:74
* @route '/admin/sub-admins/{subAdmin}'
*/
update.url = (args: { subAdmin: number | { id: number } } | [subAdmin: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { subAdmin: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { subAdmin: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            subAdmin: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        subAdmin: typeof args.subAdmin === 'object'
        ? args.subAdmin.id
        : args.subAdmin,
    }

    return update.definition.url
            .replace('{subAdmin}', parsedArgs.subAdmin.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\SubAdminController::update
* @see app/Http/Controllers/Admin/SubAdminController.php:74
* @route '/admin/sub-admins/{subAdmin}'
*/
update.put = (args: { subAdmin: number | { id: number } } | [subAdmin: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: update.url(args, options),
    method: 'put',
})

/**
* @see \App\Http\Controllers\Admin\SubAdminController::update
* @see app/Http/Controllers/Admin/SubAdminController.php:74
* @route '/admin/sub-admins/{subAdmin}'
*/
const updateForm = (args: { subAdmin: number | { id: number } } | [subAdmin: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: update.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\SubAdminController::update
* @see app/Http/Controllers/Admin/SubAdminController.php:74
* @route '/admin/sub-admins/{subAdmin}'
*/
updateForm.put = (args: { subAdmin: number | { id: number } } | [subAdmin: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: update.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

update.form = updateForm

/**
* @see \App\Http\Controllers\Admin\SubAdminController::block
* @see app/Http/Controllers/Admin/SubAdminController.php:110
* @route '/admin/sub-admins/{subAdmin}/block'
*/
export const block = (args: { subAdmin: number | { id: number } } | [subAdmin: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: block.url(args, options),
    method: 'post',
})

block.definition = {
    methods: ["post"],
    url: '/admin/sub-admins/{subAdmin}/block',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Admin\SubAdminController::block
* @see app/Http/Controllers/Admin/SubAdminController.php:110
* @route '/admin/sub-admins/{subAdmin}/block'
*/
block.url = (args: { subAdmin: number | { id: number } } | [subAdmin: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { subAdmin: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { subAdmin: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            subAdmin: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        subAdmin: typeof args.subAdmin === 'object'
        ? args.subAdmin.id
        : args.subAdmin,
    }

    return block.definition.url
            .replace('{subAdmin}', parsedArgs.subAdmin.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\SubAdminController::block
* @see app/Http/Controllers/Admin/SubAdminController.php:110
* @route '/admin/sub-admins/{subAdmin}/block'
*/
block.post = (args: { subAdmin: number | { id: number } } | [subAdmin: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: block.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\SubAdminController::block
* @see app/Http/Controllers/Admin/SubAdminController.php:110
* @route '/admin/sub-admins/{subAdmin}/block'
*/
const blockForm = (args: { subAdmin: number | { id: number } } | [subAdmin: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: block.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\SubAdminController::block
* @see app/Http/Controllers/Admin/SubAdminController.php:110
* @route '/admin/sub-admins/{subAdmin}/block'
*/
blockForm.post = (args: { subAdmin: number | { id: number } } | [subAdmin: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: block.url(args, options),
    method: 'post',
})

block.form = blockForm

/**
* @see \App\Http\Controllers\Admin\SubAdminController::destroy
* @see app/Http/Controllers/Admin/SubAdminController.php:120
* @route '/admin/sub-admins/{subAdmin}'
*/
export const destroy = (args: { subAdmin: number | { id: number } } | [subAdmin: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy.url(args, options),
    method: 'delete',
})

destroy.definition = {
    methods: ["delete"],
    url: '/admin/sub-admins/{subAdmin}',
} satisfies RouteDefinition<["delete"]>

/**
* @see \App\Http\Controllers\Admin\SubAdminController::destroy
* @see app/Http/Controllers/Admin/SubAdminController.php:120
* @route '/admin/sub-admins/{subAdmin}'
*/
destroy.url = (args: { subAdmin: number | { id: number } } | [subAdmin: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { subAdmin: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { subAdmin: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            subAdmin: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        subAdmin: typeof args.subAdmin === 'object'
        ? args.subAdmin.id
        : args.subAdmin,
    }

    return destroy.definition.url
            .replace('{subAdmin}', parsedArgs.subAdmin.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\SubAdminController::destroy
* @see app/Http/Controllers/Admin/SubAdminController.php:120
* @route '/admin/sub-admins/{subAdmin}'
*/
destroy.delete = (args: { subAdmin: number | { id: number } } | [subAdmin: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy.url(args, options),
    method: 'delete',
})

/**
* @see \App\Http\Controllers\Admin\SubAdminController::destroy
* @see app/Http/Controllers/Admin/SubAdminController.php:120
* @route '/admin/sub-admins/{subAdmin}'
*/
const destroyForm = (args: { subAdmin: number | { id: number } } | [subAdmin: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroy.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\SubAdminController::destroy
* @see app/Http/Controllers/Admin/SubAdminController.php:120
* @route '/admin/sub-admins/{subAdmin}'
*/
destroyForm.delete = (args: { subAdmin: number | { id: number } } | [subAdmin: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroy.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

destroy.form = destroyForm

const subAdmins = {
    index: Object.assign(index, index),
    store: Object.assign(store, store),
    update: Object.assign(update, update),
    block: Object.assign(block, block),
    destroy: Object.assign(destroy, destroy),
}

export default subAdmins