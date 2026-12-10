import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Admin\VideoGenerationController::index
* @see app/Http/Controllers/Admin/VideoGenerationController.php:19
* @route '/admin/video-generation'
*/
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/admin/video-generation',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Admin\VideoGenerationController::index
* @see app/Http/Controllers/Admin/VideoGenerationController.php:19
* @route '/admin/video-generation'
*/
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\VideoGenerationController::index
* @see app/Http/Controllers/Admin/VideoGenerationController.php:19
* @route '/admin/video-generation'
*/
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\VideoGenerationController::index
* @see app/Http/Controllers/Admin/VideoGenerationController.php:19
* @route '/admin/video-generation'
*/
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Admin\VideoGenerationController::index
* @see app/Http/Controllers/Admin/VideoGenerationController.php:19
* @route '/admin/video-generation'
*/
const indexForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\VideoGenerationController::index
* @see app/Http/Controllers/Admin/VideoGenerationController.php:19
* @route '/admin/video-generation'
*/
indexForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\VideoGenerationController::index
* @see app/Http/Controllers/Admin/VideoGenerationController.php:19
* @route '/admin/video-generation'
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
* @see \App\Http\Controllers\Admin\VideoGenerationController::updateSettings
* @see app/Http/Controllers/Admin/VideoGenerationController.php:40
* @route '/admin/video-generation/settings'
*/
export const updateSettings = (options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: updateSettings.url(options),
    method: 'put',
})

updateSettings.definition = {
    methods: ["put"],
    url: '/admin/video-generation/settings',
} satisfies RouteDefinition<["put"]>

/**
* @see \App\Http\Controllers\Admin\VideoGenerationController::updateSettings
* @see app/Http/Controllers/Admin/VideoGenerationController.php:40
* @route '/admin/video-generation/settings'
*/
updateSettings.url = (options?: RouteQueryOptions) => {
    return updateSettings.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\VideoGenerationController::updateSettings
* @see app/Http/Controllers/Admin/VideoGenerationController.php:40
* @route '/admin/video-generation/settings'
*/
updateSettings.put = (options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: updateSettings.url(options),
    method: 'put',
})

/**
* @see \App\Http\Controllers\Admin\VideoGenerationController::updateSettings
* @see app/Http/Controllers/Admin/VideoGenerationController.php:40
* @route '/admin/video-generation/settings'
*/
const updateSettingsForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: updateSettings.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\VideoGenerationController::updateSettings
* @see app/Http/Controllers/Admin/VideoGenerationController.php:40
* @route '/admin/video-generation/settings'
*/
updateSettingsForm.put = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: updateSettings.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

updateSettings.form = updateSettingsForm

/**
* @see \App\Http\Controllers\Admin\VideoGenerationController::update
* @see app/Http/Controllers/Admin/VideoGenerationController.php:54
* @route '/admin/video-generation/{video}'
*/
export const update = (args: { video: string | { public_id: string } } | [video: string | { public_id: string } ] | string | { public_id: string }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: update.url(args, options),
    method: 'post',
})

update.definition = {
    methods: ["post"],
    url: '/admin/video-generation/{video}',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Admin\VideoGenerationController::update
* @see app/Http/Controllers/Admin/VideoGenerationController.php:54
* @route '/admin/video-generation/{video}'
*/
update.url = (args: { video: string | { public_id: string } } | [video: string | { public_id: string } ] | string | { public_id: string }, options?: RouteQueryOptions) => {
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

    return update.definition.url
            .replace('{video}', parsedArgs.video.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\VideoGenerationController::update
* @see app/Http/Controllers/Admin/VideoGenerationController.php:54
* @route '/admin/video-generation/{video}'
*/
update.post = (args: { video: string | { public_id: string } } | [video: string | { public_id: string } ] | string | { public_id: string }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: update.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\VideoGenerationController::update
* @see app/Http/Controllers/Admin/VideoGenerationController.php:54
* @route '/admin/video-generation/{video}'
*/
const updateForm = (args: { video: string | { public_id: string } } | [video: string | { public_id: string } ] | string | { public_id: string }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: update.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\VideoGenerationController::update
* @see app/Http/Controllers/Admin/VideoGenerationController.php:54
* @route '/admin/video-generation/{video}'
*/
updateForm.post = (args: { video: string | { public_id: string } } | [video: string | { public_id: string } ] | string | { public_id: string }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: update.url(args, options),
    method: 'post',
})

update.form = updateForm

const VideoGenerationController = { index, updateSettings, update }

export default VideoGenerationController