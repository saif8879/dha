import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../wayfinder'
/**
* @see \App\Http\Controllers\PortalController::store
* @see app/Http/Controllers/PortalController.php:31
* @route '/portal/{workspace}/register'
*/
export const store = (args: { workspace: string | { slug: string } } | [workspace: string | { slug: string } ] | string | { slug: string }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(args, options),
    method: 'post',
})

store.definition = {
    methods: ["post"],
    url: '/portal/{workspace}/register',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\PortalController::store
* @see app/Http/Controllers/PortalController.php:31
* @route '/portal/{workspace}/register'
*/
store.url = (args: { workspace: string | { slug: string } } | [workspace: string | { slug: string } ] | string | { slug: string }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { workspace: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'slug' in args) {
        args = { workspace: args.slug }
    }

    if (Array.isArray(args)) {
        args = {
            workspace: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        workspace: typeof args.workspace === 'object'
        ? args.workspace.slug
        : args.workspace,
    }

    return store.definition.url
            .replace('{workspace}', parsedArgs.workspace.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\PortalController::store
* @see app/Http/Controllers/PortalController.php:31
* @route '/portal/{workspace}/register'
*/
store.post = (args: { workspace: string | { slug: string } } | [workspace: string | { slug: string } ] | string | { slug: string }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\PortalController::store
* @see app/Http/Controllers/PortalController.php:31
* @route '/portal/{workspace}/register'
*/
const storeForm = (args: { workspace: string | { slug: string } } | [workspace: string | { slug: string } ] | string | { slug: string }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\PortalController::store
* @see app/Http/Controllers/PortalController.php:31
* @route '/portal/{workspace}/register'
*/
storeForm.post = (args: { workspace: string | { slug: string } } | [workspace: string | { slug: string } ] | string | { slug: string }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(args, options),
    method: 'post',
})

store.form = storeForm

const registration = {
    store: Object.assign(store, store),
}

export default registration