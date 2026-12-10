import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Admin\InfluencerController::index
* @see app/Http/Controllers/Admin/InfluencerController.php:19
* @route '/admin/influencers'
*/
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/admin/influencers',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Admin\InfluencerController::index
* @see app/Http/Controllers/Admin/InfluencerController.php:19
* @route '/admin/influencers'
*/
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\InfluencerController::index
* @see app/Http/Controllers/Admin/InfluencerController.php:19
* @route '/admin/influencers'
*/
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\InfluencerController::index
* @see app/Http/Controllers/Admin/InfluencerController.php:19
* @route '/admin/influencers'
*/
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Admin\InfluencerController::index
* @see app/Http/Controllers/Admin/InfluencerController.php:19
* @route '/admin/influencers'
*/
const indexForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\InfluencerController::index
* @see app/Http/Controllers/Admin/InfluencerController.php:19
* @route '/admin/influencers'
*/
indexForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\InfluencerController::index
* @see app/Http/Controllers/Admin/InfluencerController.php:19
* @route '/admin/influencers'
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
* @see \App\Http\Controllers\Admin\InfluencerController::store
* @see app/Http/Controllers/Admin/InfluencerController.php:45
* @route '/admin/influencers'
*/
export const store = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

store.definition = {
    methods: ["post"],
    url: '/admin/influencers',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Admin\InfluencerController::store
* @see app/Http/Controllers/Admin/InfluencerController.php:45
* @route '/admin/influencers'
*/
store.url = (options?: RouteQueryOptions) => {
    return store.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\InfluencerController::store
* @see app/Http/Controllers/Admin/InfluencerController.php:45
* @route '/admin/influencers'
*/
store.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\InfluencerController::store
* @see app/Http/Controllers/Admin/InfluencerController.php:45
* @route '/admin/influencers'
*/
const storeForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\InfluencerController::store
* @see app/Http/Controllers/Admin/InfluencerController.php:45
* @route '/admin/influencers'
*/
storeForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

store.form = storeForm

/**
* @see \App\Http\Controllers\Admin\InfluencerController::show
* @see app/Http/Controllers/Admin/InfluencerController.php:63
* @route '/admin/influencers/{influencer}'
*/
export const show = (args: { influencer: number | { id: number } } | [influencer: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

show.definition = {
    methods: ["get","head"],
    url: '/admin/influencers/{influencer}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Admin\InfluencerController::show
* @see app/Http/Controllers/Admin/InfluencerController.php:63
* @route '/admin/influencers/{influencer}'
*/
show.url = (args: { influencer: number | { id: number } } | [influencer: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { influencer: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { influencer: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            influencer: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        influencer: typeof args.influencer === 'object'
        ? args.influencer.id
        : args.influencer,
    }

    return show.definition.url
            .replace('{influencer}', parsedArgs.influencer.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\InfluencerController::show
* @see app/Http/Controllers/Admin/InfluencerController.php:63
* @route '/admin/influencers/{influencer}'
*/
show.get = (args: { influencer: number | { id: number } } | [influencer: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\InfluencerController::show
* @see app/Http/Controllers/Admin/InfluencerController.php:63
* @route '/admin/influencers/{influencer}'
*/
show.head = (args: { influencer: number | { id: number } } | [influencer: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: show.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Admin\InfluencerController::show
* @see app/Http/Controllers/Admin/InfluencerController.php:63
* @route '/admin/influencers/{influencer}'
*/
const showForm = (args: { influencer: number | { id: number } } | [influencer: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\InfluencerController::show
* @see app/Http/Controllers/Admin/InfluencerController.php:63
* @route '/admin/influencers/{influencer}'
*/
showForm.get = (args: { influencer: number | { id: number } } | [influencer: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\InfluencerController::show
* @see app/Http/Controllers/Admin/InfluencerController.php:63
* @route '/admin/influencers/{influencer}'
*/
showForm.head = (args: { influencer: number | { id: number } } | [influencer: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

show.form = showForm

/**
* @see \App\Http\Controllers\Admin\InfluencerController::updateStatus
* @see app/Http/Controllers/Admin/InfluencerController.php:81
* @route '/admin/influencers/{influencer}/status'
*/
export const updateStatus = (args: { influencer: number | { id: number } } | [influencer: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: updateStatus.url(args, options),
    method: 'patch',
})

updateStatus.definition = {
    methods: ["patch"],
    url: '/admin/influencers/{influencer}/status',
} satisfies RouteDefinition<["patch"]>

/**
* @see \App\Http\Controllers\Admin\InfluencerController::updateStatus
* @see app/Http/Controllers/Admin/InfluencerController.php:81
* @route '/admin/influencers/{influencer}/status'
*/
updateStatus.url = (args: { influencer: number | { id: number } } | [influencer: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { influencer: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { influencer: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            influencer: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        influencer: typeof args.influencer === 'object'
        ? args.influencer.id
        : args.influencer,
    }

    return updateStatus.definition.url
            .replace('{influencer}', parsedArgs.influencer.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\InfluencerController::updateStatus
* @see app/Http/Controllers/Admin/InfluencerController.php:81
* @route '/admin/influencers/{influencer}/status'
*/
updateStatus.patch = (args: { influencer: number | { id: number } } | [influencer: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: updateStatus.url(args, options),
    method: 'patch',
})

/**
* @see \App\Http\Controllers\Admin\InfluencerController::updateStatus
* @see app/Http/Controllers/Admin/InfluencerController.php:81
* @route '/admin/influencers/{influencer}/status'
*/
const updateStatusForm = (args: { influencer: number | { id: number } } | [influencer: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: updateStatus.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PATCH',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\InfluencerController::updateStatus
* @see app/Http/Controllers/Admin/InfluencerController.php:81
* @route '/admin/influencers/{influencer}/status'
*/
updateStatusForm.patch = (args: { influencer: number | { id: number } } | [influencer: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: updateStatus.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PATCH',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

updateStatus.form = updateStatusForm

const InfluencerController = { index, store, show, updateStatus }

export default InfluencerController