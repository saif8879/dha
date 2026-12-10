import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../wayfinder'
/**
* @see \App\Http\Controllers\Admin\BlogController::index
* @see app/Http/Controllers/Admin/BlogController.php:18
* @route '/admin/blogs'
*/
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/admin/blogs',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Admin\BlogController::index
* @see app/Http/Controllers/Admin/BlogController.php:18
* @route '/admin/blogs'
*/
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\BlogController::index
* @see app/Http/Controllers/Admin/BlogController.php:18
* @route '/admin/blogs'
*/
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\BlogController::index
* @see app/Http/Controllers/Admin/BlogController.php:18
* @route '/admin/blogs'
*/
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Admin\BlogController::index
* @see app/Http/Controllers/Admin/BlogController.php:18
* @route '/admin/blogs'
*/
const indexForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\BlogController::index
* @see app/Http/Controllers/Admin/BlogController.php:18
* @route '/admin/blogs'
*/
indexForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\BlogController::index
* @see app/Http/Controllers/Admin/BlogController.php:18
* @route '/admin/blogs'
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
* @see \App\Http\Controllers\Admin\BlogController::store
* @see app/Http/Controllers/Admin/BlogController.php:29
* @route '/admin/blogs'
*/
export const store = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

store.definition = {
    methods: ["post"],
    url: '/admin/blogs',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Admin\BlogController::store
* @see app/Http/Controllers/Admin/BlogController.php:29
* @route '/admin/blogs'
*/
store.url = (options?: RouteQueryOptions) => {
    return store.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\BlogController::store
* @see app/Http/Controllers/Admin/BlogController.php:29
* @route '/admin/blogs'
*/
store.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\BlogController::store
* @see app/Http/Controllers/Admin/BlogController.php:29
* @route '/admin/blogs'
*/
const storeForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\BlogController::store
* @see app/Http/Controllers/Admin/BlogController.php:29
* @route '/admin/blogs'
*/
storeForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

store.form = storeForm

/**
* @see \App\Http\Controllers\Admin\BlogController::update
* @see app/Http/Controllers/Admin/BlogController.php:44
* @route '/admin/blogs/{blogPost}'
*/
export const update = (args: { blogPost: number | { id: number } } | [blogPost: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: update.url(args, options),
    method: 'post',
})

update.definition = {
    methods: ["post"],
    url: '/admin/blogs/{blogPost}',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Admin\BlogController::update
* @see app/Http/Controllers/Admin/BlogController.php:44
* @route '/admin/blogs/{blogPost}'
*/
update.url = (args: { blogPost: number | { id: number } } | [blogPost: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { blogPost: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { blogPost: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            blogPost: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        blogPost: typeof args.blogPost === 'object'
        ? args.blogPost.id
        : args.blogPost,
    }

    return update.definition.url
            .replace('{blogPost}', parsedArgs.blogPost.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\BlogController::update
* @see app/Http/Controllers/Admin/BlogController.php:44
* @route '/admin/blogs/{blogPost}'
*/
update.post = (args: { blogPost: number | { id: number } } | [blogPost: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: update.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\BlogController::update
* @see app/Http/Controllers/Admin/BlogController.php:44
* @route '/admin/blogs/{blogPost}'
*/
const updateForm = (args: { blogPost: number | { id: number } } | [blogPost: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: update.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\BlogController::update
* @see app/Http/Controllers/Admin/BlogController.php:44
* @route '/admin/blogs/{blogPost}'
*/
updateForm.post = (args: { blogPost: number | { id: number } } | [blogPost: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: update.url(args, options),
    method: 'post',
})

update.form = updateForm

/**
* @see \App\Http\Controllers\Admin\BlogController::destroy
* @see app/Http/Controllers/Admin/BlogController.php:69
* @route '/admin/blogs/{blogPost}'
*/
export const destroy = (args: { blogPost: number | { id: number } } | [blogPost: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy.url(args, options),
    method: 'delete',
})

destroy.definition = {
    methods: ["delete"],
    url: '/admin/blogs/{blogPost}',
} satisfies RouteDefinition<["delete"]>

/**
* @see \App\Http\Controllers\Admin\BlogController::destroy
* @see app/Http/Controllers/Admin/BlogController.php:69
* @route '/admin/blogs/{blogPost}'
*/
destroy.url = (args: { blogPost: number | { id: number } } | [blogPost: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { blogPost: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { blogPost: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            blogPost: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        blogPost: typeof args.blogPost === 'object'
        ? args.blogPost.id
        : args.blogPost,
    }

    return destroy.definition.url
            .replace('{blogPost}', parsedArgs.blogPost.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\BlogController::destroy
* @see app/Http/Controllers/Admin/BlogController.php:69
* @route '/admin/blogs/{blogPost}'
*/
destroy.delete = (args: { blogPost: number | { id: number } } | [blogPost: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy.url(args, options),
    method: 'delete',
})

/**
* @see \App\Http\Controllers\Admin\BlogController::destroy
* @see app/Http/Controllers/Admin/BlogController.php:69
* @route '/admin/blogs/{blogPost}'
*/
const destroyForm = (args: { blogPost: number | { id: number } } | [blogPost: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroy.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\BlogController::destroy
* @see app/Http/Controllers/Admin/BlogController.php:69
* @route '/admin/blogs/{blogPost}'
*/
destroyForm.delete = (args: { blogPost: number | { id: number } } | [blogPost: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroy.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

destroy.form = destroyForm

const blogs = {
    index: Object.assign(index, index),
    store: Object.assign(store, store),
    update: Object.assign(update, update),
    destroy: Object.assign(destroy, destroy),
}

export default blogs