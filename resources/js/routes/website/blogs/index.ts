import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../wayfinder'
/**
* @see \App\Http\Controllers\BlogPageController::index
* @see app/Http/Controllers/BlogPageController.php:11
* @route '/website/blogs'
*/
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/website/blogs',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\BlogPageController::index
* @see app/Http/Controllers/BlogPageController.php:11
* @route '/website/blogs'
*/
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\BlogPageController::index
* @see app/Http/Controllers/BlogPageController.php:11
* @route '/website/blogs'
*/
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\BlogPageController::index
* @see app/Http/Controllers/BlogPageController.php:11
* @route '/website/blogs'
*/
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\BlogPageController::index
* @see app/Http/Controllers/BlogPageController.php:11
* @route '/website/blogs'
*/
const indexForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\BlogPageController::index
* @see app/Http/Controllers/BlogPageController.php:11
* @route '/website/blogs'
*/
indexForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\BlogPageController::index
* @see app/Http/Controllers/BlogPageController.php:11
* @route '/website/blogs'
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
* @see \App\Http\Controllers\BlogPageController::show
* @see app/Http/Controllers/BlogPageController.php:27
* @route '/website/blogs/{blogPost}'
*/
export const show = (args: { blogPost: string | { slug: string } } | [blogPost: string | { slug: string } ] | string | { slug: string }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

show.definition = {
    methods: ["get","head"],
    url: '/website/blogs/{blogPost}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\BlogPageController::show
* @see app/Http/Controllers/BlogPageController.php:27
* @route '/website/blogs/{blogPost}'
*/
show.url = (args: { blogPost: string | { slug: string } } | [blogPost: string | { slug: string } ] | string | { slug: string }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { blogPost: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'slug' in args) {
        args = { blogPost: args.slug }
    }

    if (Array.isArray(args)) {
        args = {
            blogPost: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        blogPost: typeof args.blogPost === 'object'
        ? args.blogPost.slug
        : args.blogPost,
    }

    return show.definition.url
            .replace('{blogPost}', parsedArgs.blogPost.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\BlogPageController::show
* @see app/Http/Controllers/BlogPageController.php:27
* @route '/website/blogs/{blogPost}'
*/
show.get = (args: { blogPost: string | { slug: string } } | [blogPost: string | { slug: string } ] | string | { slug: string }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\BlogPageController::show
* @see app/Http/Controllers/BlogPageController.php:27
* @route '/website/blogs/{blogPost}'
*/
show.head = (args: { blogPost: string | { slug: string } } | [blogPost: string | { slug: string } ] | string | { slug: string }, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: show.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\BlogPageController::show
* @see app/Http/Controllers/BlogPageController.php:27
* @route '/website/blogs/{blogPost}'
*/
const showForm = (args: { blogPost: string | { slug: string } } | [blogPost: string | { slug: string } ] | string | { slug: string }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\BlogPageController::show
* @see app/Http/Controllers/BlogPageController.php:27
* @route '/website/blogs/{blogPost}'
*/
showForm.get = (args: { blogPost: string | { slug: string } } | [blogPost: string | { slug: string } ] | string | { slug: string }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\BlogPageController::show
* @see app/Http/Controllers/BlogPageController.php:27
* @route '/website/blogs/{blogPost}'
*/
showForm.head = (args: { blogPost: string | { slug: string } } | [blogPost: string | { slug: string } ] | string | { slug: string }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

show.form = showForm

const blogs = {
    index: Object.assign(index, index),
    show: Object.assign(show, show),
}

export default blogs