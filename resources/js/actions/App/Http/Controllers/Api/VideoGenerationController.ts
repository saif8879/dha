import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Api\VideoGenerationController::store
* @see app/Http/Controllers/Api/VideoGenerationController.php:17
* @route '/api/video-generations'
*/
export const store = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

store.definition = {
    methods: ["post"],
    url: '/api/video-generations',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\VideoGenerationController::store
* @see app/Http/Controllers/Api/VideoGenerationController.php:17
* @route '/api/video-generations'
*/
store.url = (options?: RouteQueryOptions) => {
    return store.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\VideoGenerationController::store
* @see app/Http/Controllers/Api/VideoGenerationController.php:17
* @route '/api/video-generations'
*/
store.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\VideoGenerationController::store
* @see app/Http/Controllers/Api/VideoGenerationController.php:17
* @route '/api/video-generations'
*/
const storeForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\VideoGenerationController::store
* @see app/Http/Controllers/Api/VideoGenerationController.php:17
* @route '/api/video-generations'
*/
storeForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

store.form = storeForm

/**
* @see \App\Http\Controllers\Api\VideoGenerationController::managed
* @see app/Http/Controllers/Api/VideoGenerationController.php:37
* @route '/api/video-generations/managed'
*/
export const managed = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: managed.url(options),
    method: 'post',
})

managed.definition = {
    methods: ["post"],
    url: '/api/video-generations/managed',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\VideoGenerationController::managed
* @see app/Http/Controllers/Api/VideoGenerationController.php:37
* @route '/api/video-generations/managed'
*/
managed.url = (options?: RouteQueryOptions) => {
    return managed.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\VideoGenerationController::managed
* @see app/Http/Controllers/Api/VideoGenerationController.php:37
* @route '/api/video-generations/managed'
*/
managed.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: managed.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\VideoGenerationController::managed
* @see app/Http/Controllers/Api/VideoGenerationController.php:37
* @route '/api/video-generations/managed'
*/
const managedForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: managed.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\VideoGenerationController::managed
* @see app/Http/Controllers/Api/VideoGenerationController.php:37
* @route '/api/video-generations/managed'
*/
managedForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: managed.url(options),
    method: 'post',
})

managed.form = managedForm

/**
* @see \App\Http\Controllers\Api\VideoGenerationController::show
* @see app/Http/Controllers/Api/VideoGenerationController.php:52
* @route '/api/video-generations/{video}'
*/
export const show = (args: { video: string | { public_id: string } } | [video: string | { public_id: string } ] | string | { public_id: string }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

show.definition = {
    methods: ["get","head"],
    url: '/api/video-generations/{video}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Api\VideoGenerationController::show
* @see app/Http/Controllers/Api/VideoGenerationController.php:52
* @route '/api/video-generations/{video}'
*/
show.url = (args: { video: string | { public_id: string } } | [video: string | { public_id: string } ] | string | { public_id: string }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { video: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'public_id' in args) {
        args = { video: args.public_id }
    }

    if (Array.isArray(args)) {
        args = {
            video: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        video: typeof args.video === 'object'
        ? args.video.public_id
        : args.video,
    }

    return show.definition.url
            .replace('{video}', parsedArgs.video.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\VideoGenerationController::show
* @see app/Http/Controllers/Api/VideoGenerationController.php:52
* @route '/api/video-generations/{video}'
*/
show.get = (args: { video: string | { public_id: string } } | [video: string | { public_id: string } ] | string | { public_id: string }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\VideoGenerationController::show
* @see app/Http/Controllers/Api/VideoGenerationController.php:52
* @route '/api/video-generations/{video}'
*/
show.head = (args: { video: string | { public_id: string } } | [video: string | { public_id: string } ] | string | { public_id: string }, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: show.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Api\VideoGenerationController::show
* @see app/Http/Controllers/Api/VideoGenerationController.php:52
* @route '/api/video-generations/{video}'
*/
const showForm = (args: { video: string | { public_id: string } } | [video: string | { public_id: string } ] | string | { public_id: string }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\VideoGenerationController::show
* @see app/Http/Controllers/Api/VideoGenerationController.php:52
* @route '/api/video-generations/{video}'
*/
showForm.get = (args: { video: string | { public_id: string } } | [video: string | { public_id: string } ] | string | { public_id: string }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\VideoGenerationController::show
* @see app/Http/Controllers/Api/VideoGenerationController.php:52
* @route '/api/video-generations/{video}'
*/
showForm.head = (args: { video: string | { public_id: string } } | [video: string | { public_id: string } ] | string | { public_id: string }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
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
* @see \App\Http\Controllers\Api\VideoGenerationController::approve
* @see app/Http/Controllers/Api/VideoGenerationController.php:59
* @route '/api/video-generations/{video}/approve'
*/
export const approve = (args: { video: string | { public_id: string } } | [video: string | { public_id: string } ] | string | { public_id: string }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: approve.url(args, options),
    method: 'post',
})

approve.definition = {
    methods: ["post"],
    url: '/api/video-generations/{video}/approve',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\VideoGenerationController::approve
* @see app/Http/Controllers/Api/VideoGenerationController.php:59
* @route '/api/video-generations/{video}/approve'
*/
approve.url = (args: { video: string | { public_id: string } } | [video: string | { public_id: string } ] | string | { public_id: string }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { video: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'public_id' in args) {
        args = { video: args.public_id }
    }

    if (Array.isArray(args)) {
        args = {
            video: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        video: typeof args.video === 'object'
        ? args.video.public_id
        : args.video,
    }

    return approve.definition.url
            .replace('{video}', parsedArgs.video.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\VideoGenerationController::approve
* @see app/Http/Controllers/Api/VideoGenerationController.php:59
* @route '/api/video-generations/{video}/approve'
*/
approve.post = (args: { video: string | { public_id: string } } | [video: string | { public_id: string } ] | string | { public_id: string }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: approve.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\VideoGenerationController::approve
* @see app/Http/Controllers/Api/VideoGenerationController.php:59
* @route '/api/video-generations/{video}/approve'
*/
const approveForm = (args: { video: string | { public_id: string } } | [video: string | { public_id: string } ] | string | { public_id: string }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: approve.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\VideoGenerationController::approve
* @see app/Http/Controllers/Api/VideoGenerationController.php:59
* @route '/api/video-generations/{video}/approve'
*/
approveForm.post = (args: { video: string | { public_id: string } } | [video: string | { public_id: string } ] | string | { public_id: string }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: approve.url(args, options),
    method: 'post',
})

approve.form = approveForm

/**
* @see \App\Http\Controllers\Api\VideoGenerationController::revision
* @see app/Http/Controllers/Api/VideoGenerationController.php:68
* @route '/api/video-generations/{video}/revision'
*/
export const revision = (args: { video: string | { public_id: string } } | [video: string | { public_id: string } ] | string | { public_id: string }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: revision.url(args, options),
    method: 'post',
})

revision.definition = {
    methods: ["post"],
    url: '/api/video-generations/{video}/revision',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\VideoGenerationController::revision
* @see app/Http/Controllers/Api/VideoGenerationController.php:68
* @route '/api/video-generations/{video}/revision'
*/
revision.url = (args: { video: string | { public_id: string } } | [video: string | { public_id: string } ] | string | { public_id: string }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { video: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'public_id' in args) {
        args = { video: args.public_id }
    }

    if (Array.isArray(args)) {
        args = {
            video: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        video: typeof args.video === 'object'
        ? args.video.public_id
        : args.video,
    }

    return revision.definition.url
            .replace('{video}', parsedArgs.video.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\VideoGenerationController::revision
* @see app/Http/Controllers/Api/VideoGenerationController.php:68
* @route '/api/video-generations/{video}/revision'
*/
revision.post = (args: { video: string | { public_id: string } } | [video: string | { public_id: string } ] | string | { public_id: string }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: revision.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\VideoGenerationController::revision
* @see app/Http/Controllers/Api/VideoGenerationController.php:68
* @route '/api/video-generations/{video}/revision'
*/
const revisionForm = (args: { video: string | { public_id: string } } | [video: string | { public_id: string } ] | string | { public_id: string }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: revision.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\VideoGenerationController::revision
* @see app/Http/Controllers/Api/VideoGenerationController.php:68
* @route '/api/video-generations/{video}/revision'
*/
revisionForm.post = (args: { video: string | { public_id: string } } | [video: string | { public_id: string } ] | string | { public_id: string }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: revision.url(args, options),
    method: 'post',
})

revision.form = revisionForm

const VideoGenerationController = { store, managed, show, approve, revision }

export default VideoGenerationController