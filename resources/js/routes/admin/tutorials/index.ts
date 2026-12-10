import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../wayfinder'
/**
* @see \App\Http\Controllers\Admin\TutorialController::index
* @see app/Http/Controllers/Admin/TutorialController.php:16
* @route '/admin/tutorials'
*/
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/admin/tutorials',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Admin\TutorialController::index
* @see app/Http/Controllers/Admin/TutorialController.php:16
* @route '/admin/tutorials'
*/
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\TutorialController::index
* @see app/Http/Controllers/Admin/TutorialController.php:16
* @route '/admin/tutorials'
*/
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\TutorialController::index
* @see app/Http/Controllers/Admin/TutorialController.php:16
* @route '/admin/tutorials'
*/
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Admin\TutorialController::index
* @see app/Http/Controllers/Admin/TutorialController.php:16
* @route '/admin/tutorials'
*/
const indexForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\TutorialController::index
* @see app/Http/Controllers/Admin/TutorialController.php:16
* @route '/admin/tutorials'
*/
indexForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\TutorialController::index
* @see app/Http/Controllers/Admin/TutorialController.php:16
* @route '/admin/tutorials'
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
* @see \App\Http\Controllers\Admin\TutorialController::store
* @see app/Http/Controllers/Admin/TutorialController.php:26
* @route '/admin/tutorials'
*/
export const store = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

store.definition = {
    methods: ["post"],
    url: '/admin/tutorials',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Admin\TutorialController::store
* @see app/Http/Controllers/Admin/TutorialController.php:26
* @route '/admin/tutorials'
*/
store.url = (options?: RouteQueryOptions) => {
    return store.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\TutorialController::store
* @see app/Http/Controllers/Admin/TutorialController.php:26
* @route '/admin/tutorials'
*/
store.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\TutorialController::store
* @see app/Http/Controllers/Admin/TutorialController.php:26
* @route '/admin/tutorials'
*/
const storeForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\TutorialController::store
* @see app/Http/Controllers/Admin/TutorialController.php:26
* @route '/admin/tutorials'
*/
storeForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

store.form = storeForm

/**
* @see \App\Http\Controllers\Admin\TutorialController::update
* @see app/Http/Controllers/Admin/TutorialController.php:38
* @route '/admin/tutorials/{tutorial}'
*/
export const update = (args: { tutorial: number | { id: number } } | [tutorial: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: update.url(args, options),
    method: 'put',
})

update.definition = {
    methods: ["put"],
    url: '/admin/tutorials/{tutorial}',
} satisfies RouteDefinition<["put"]>

/**
* @see \App\Http\Controllers\Admin\TutorialController::update
* @see app/Http/Controllers/Admin/TutorialController.php:38
* @route '/admin/tutorials/{tutorial}'
*/
update.url = (args: { tutorial: number | { id: number } } | [tutorial: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { tutorial: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { tutorial: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            tutorial: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        tutorial: typeof args.tutorial === 'object'
        ? args.tutorial.id
        : args.tutorial,
    }

    return update.definition.url
            .replace('{tutorial}', parsedArgs.tutorial.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\TutorialController::update
* @see app/Http/Controllers/Admin/TutorialController.php:38
* @route '/admin/tutorials/{tutorial}'
*/
update.put = (args: { tutorial: number | { id: number } } | [tutorial: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: update.url(args, options),
    method: 'put',
})

/**
* @see \App\Http\Controllers\Admin\TutorialController::update
* @see app/Http/Controllers/Admin/TutorialController.php:38
* @route '/admin/tutorials/{tutorial}'
*/
const updateForm = (args: { tutorial: number | { id: number } } | [tutorial: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: update.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\TutorialController::update
* @see app/Http/Controllers/Admin/TutorialController.php:38
* @route '/admin/tutorials/{tutorial}'
*/
updateForm.put = (args: { tutorial: number | { id: number } } | [tutorial: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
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
* @see \App\Http\Controllers\Admin\TutorialController::destroy
* @see app/Http/Controllers/Admin/TutorialController.php:50
* @route '/admin/tutorials/{tutorial}'
*/
export const destroy = (args: { tutorial: number | { id: number } } | [tutorial: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy.url(args, options),
    method: 'delete',
})

destroy.definition = {
    methods: ["delete"],
    url: '/admin/tutorials/{tutorial}',
} satisfies RouteDefinition<["delete"]>

/**
* @see \App\Http\Controllers\Admin\TutorialController::destroy
* @see app/Http/Controllers/Admin/TutorialController.php:50
* @route '/admin/tutorials/{tutorial}'
*/
destroy.url = (args: { tutorial: number | { id: number } } | [tutorial: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { tutorial: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { tutorial: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            tutorial: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        tutorial: typeof args.tutorial === 'object'
        ? args.tutorial.id
        : args.tutorial,
    }

    return destroy.definition.url
            .replace('{tutorial}', parsedArgs.tutorial.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\TutorialController::destroy
* @see app/Http/Controllers/Admin/TutorialController.php:50
* @route '/admin/tutorials/{tutorial}'
*/
destroy.delete = (args: { tutorial: number | { id: number } } | [tutorial: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy.url(args, options),
    method: 'delete',
})

/**
* @see \App\Http\Controllers\Admin\TutorialController::destroy
* @see app/Http/Controllers/Admin/TutorialController.php:50
* @route '/admin/tutorials/{tutorial}'
*/
const destroyForm = (args: { tutorial: number | { id: number } } | [tutorial: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroy.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\TutorialController::destroy
* @see app/Http/Controllers/Admin/TutorialController.php:50
* @route '/admin/tutorials/{tutorial}'
*/
destroyForm.delete = (args: { tutorial: number | { id: number } } | [tutorial: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroy.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

destroy.form = destroyForm

const tutorials = {
    index: Object.assign(index, index),
    store: Object.assign(store, store),
    update: Object.assign(update, update),
    destroy: Object.assign(destroy, destroy),
}

export default tutorials