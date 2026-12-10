import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Admin\BrandAmbassadorController::index
* @see app/Http/Controllers/Admin/BrandAmbassadorController.php:21
* @route '/admin/ambassadors'
*/
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/admin/ambassadors',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Admin\BrandAmbassadorController::index
* @see app/Http/Controllers/Admin/BrandAmbassadorController.php:21
* @route '/admin/ambassadors'
*/
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\BrandAmbassadorController::index
* @see app/Http/Controllers/Admin/BrandAmbassadorController.php:21
* @route '/admin/ambassadors'
*/
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\BrandAmbassadorController::index
* @see app/Http/Controllers/Admin/BrandAmbassadorController.php:21
* @route '/admin/ambassadors'
*/
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Admin\BrandAmbassadorController::index
* @see app/Http/Controllers/Admin/BrandAmbassadorController.php:21
* @route '/admin/ambassadors'
*/
const indexForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\BrandAmbassadorController::index
* @see app/Http/Controllers/Admin/BrandAmbassadorController.php:21
* @route '/admin/ambassadors'
*/
indexForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\BrandAmbassadorController::index
* @see app/Http/Controllers/Admin/BrandAmbassadorController.php:21
* @route '/admin/ambassadors'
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
* @see \App\Http\Controllers\Admin\BrandAmbassadorController::uploadVideo
* @see app/Http/Controllers/Admin/BrandAmbassadorController.php:77
* @route '/admin/ambassadors/video-upload'
*/
export const uploadVideo = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: uploadVideo.url(options),
    method: 'post',
})

uploadVideo.definition = {
    methods: ["post"],
    url: '/admin/ambassadors/video-upload',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Admin\BrandAmbassadorController::uploadVideo
* @see app/Http/Controllers/Admin/BrandAmbassadorController.php:77
* @route '/admin/ambassadors/video-upload'
*/
uploadVideo.url = (options?: RouteQueryOptions) => {
    return uploadVideo.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\BrandAmbassadorController::uploadVideo
* @see app/Http/Controllers/Admin/BrandAmbassadorController.php:77
* @route '/admin/ambassadors/video-upload'
*/
uploadVideo.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: uploadVideo.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\BrandAmbassadorController::uploadVideo
* @see app/Http/Controllers/Admin/BrandAmbassadorController.php:77
* @route '/admin/ambassadors/video-upload'
*/
const uploadVideoForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: uploadVideo.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\BrandAmbassadorController::uploadVideo
* @see app/Http/Controllers/Admin/BrandAmbassadorController.php:77
* @route '/admin/ambassadors/video-upload'
*/
uploadVideoForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: uploadVideo.url(options),
    method: 'post',
})

uploadVideo.form = uploadVideoForm

/**
* @see \App\Http\Controllers\Admin\BrandAmbassadorController::store
* @see app/Http/Controllers/Admin/BrandAmbassadorController.php:50
* @route '/admin/ambassadors'
*/
export const store = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

store.definition = {
    methods: ["post"],
    url: '/admin/ambassadors',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Admin\BrandAmbassadorController::store
* @see app/Http/Controllers/Admin/BrandAmbassadorController.php:50
* @route '/admin/ambassadors'
*/
store.url = (options?: RouteQueryOptions) => {
    return store.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\BrandAmbassadorController::store
* @see app/Http/Controllers/Admin/BrandAmbassadorController.php:50
* @route '/admin/ambassadors'
*/
store.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\BrandAmbassadorController::store
* @see app/Http/Controllers/Admin/BrandAmbassadorController.php:50
* @route '/admin/ambassadors'
*/
const storeForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\BrandAmbassadorController::store
* @see app/Http/Controllers/Admin/BrandAmbassadorController.php:50
* @route '/admin/ambassadors'
*/
storeForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

store.form = storeForm

/**
* @see \App\Http\Controllers\Admin\BrandAmbassadorController::updateImageGenerationSettings
* @see app/Http/Controllers/Admin/BrandAmbassadorController.php:40
* @route '/admin/ambassadors/image-generation-settings'
*/
export const updateImageGenerationSettings = (options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: updateImageGenerationSettings.url(options),
    method: 'put',
})

updateImageGenerationSettings.definition = {
    methods: ["put"],
    url: '/admin/ambassadors/image-generation-settings',
} satisfies RouteDefinition<["put"]>

/**
* @see \App\Http\Controllers\Admin\BrandAmbassadorController::updateImageGenerationSettings
* @see app/Http/Controllers/Admin/BrandAmbassadorController.php:40
* @route '/admin/ambassadors/image-generation-settings'
*/
updateImageGenerationSettings.url = (options?: RouteQueryOptions) => {
    return updateImageGenerationSettings.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\BrandAmbassadorController::updateImageGenerationSettings
* @see app/Http/Controllers/Admin/BrandAmbassadorController.php:40
* @route '/admin/ambassadors/image-generation-settings'
*/
updateImageGenerationSettings.put = (options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: updateImageGenerationSettings.url(options),
    method: 'put',
})

/**
* @see \App\Http\Controllers\Admin\BrandAmbassadorController::updateImageGenerationSettings
* @see app/Http/Controllers/Admin/BrandAmbassadorController.php:40
* @route '/admin/ambassadors/image-generation-settings'
*/
const updateImageGenerationSettingsForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: updateImageGenerationSettings.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\BrandAmbassadorController::updateImageGenerationSettings
* @see app/Http/Controllers/Admin/BrandAmbassadorController.php:40
* @route '/admin/ambassadors/image-generation-settings'
*/
updateImageGenerationSettingsForm.put = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: updateImageGenerationSettings.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

updateImageGenerationSettings.form = updateImageGenerationSettingsForm

/**
* @see \App\Http\Controllers\Admin\BrandAmbassadorController::update
* @see app/Http/Controllers/Admin/BrandAmbassadorController.php:60
* @route '/admin/ambassadors/{ambassador}'
*/
export const update = (args: { ambassador: number | { id: number } } | [ambassador: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: update.url(args, options),
    method: 'post',
})

update.definition = {
    methods: ["post"],
    url: '/admin/ambassadors/{ambassador}',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Admin\BrandAmbassadorController::update
* @see app/Http/Controllers/Admin/BrandAmbassadorController.php:60
* @route '/admin/ambassadors/{ambassador}'
*/
update.url = (args: { ambassador: number | { id: number } } | [ambassador: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { ambassador: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { ambassador: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            ambassador: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        ambassador: typeof args.ambassador === 'object'
        ? args.ambassador.id
        : args.ambassador,
    }

    return update.definition.url
            .replace('{ambassador}', parsedArgs.ambassador.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\BrandAmbassadorController::update
* @see app/Http/Controllers/Admin/BrandAmbassadorController.php:60
* @route '/admin/ambassadors/{ambassador}'
*/
update.post = (args: { ambassador: number | { id: number } } | [ambassador: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: update.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\BrandAmbassadorController::update
* @see app/Http/Controllers/Admin/BrandAmbassadorController.php:60
* @route '/admin/ambassadors/{ambassador}'
*/
const updateForm = (args: { ambassador: number | { id: number } } | [ambassador: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: update.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\BrandAmbassadorController::update
* @see app/Http/Controllers/Admin/BrandAmbassadorController.php:60
* @route '/admin/ambassadors/{ambassador}'
*/
updateForm.post = (args: { ambassador: number | { id: number } } | [ambassador: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: update.url(args, options),
    method: 'post',
})

update.form = updateForm

/**
* @see \App\Http\Controllers\Admin\BrandAmbassadorController::archive
* @see app/Http/Controllers/Admin/BrandAmbassadorController.php:102
* @route '/admin/ambassadors/{ambassador}/archive'
*/
export const archive = (args: { ambassador: number | { id: number } } | [ambassador: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: archive.url(args, options),
    method: 'patch',
})

archive.definition = {
    methods: ["patch"],
    url: '/admin/ambassadors/{ambassador}/archive',
} satisfies RouteDefinition<["patch"]>

/**
* @see \App\Http\Controllers\Admin\BrandAmbassadorController::archive
* @see app/Http/Controllers/Admin/BrandAmbassadorController.php:102
* @route '/admin/ambassadors/{ambassador}/archive'
*/
archive.url = (args: { ambassador: number | { id: number } } | [ambassador: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { ambassador: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { ambassador: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            ambassador: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        ambassador: typeof args.ambassador === 'object'
        ? args.ambassador.id
        : args.ambassador,
    }

    return archive.definition.url
            .replace('{ambassador}', parsedArgs.ambassador.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\BrandAmbassadorController::archive
* @see app/Http/Controllers/Admin/BrandAmbassadorController.php:102
* @route '/admin/ambassadors/{ambassador}/archive'
*/
archive.patch = (args: { ambassador: number | { id: number } } | [ambassador: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: archive.url(args, options),
    method: 'patch',
})

/**
* @see \App\Http\Controllers\Admin\BrandAmbassadorController::archive
* @see app/Http/Controllers/Admin/BrandAmbassadorController.php:102
* @route '/admin/ambassadors/{ambassador}/archive'
*/
const archiveForm = (args: { ambassador: number | { id: number } } | [ambassador: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: archive.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PATCH',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\BrandAmbassadorController::archive
* @see app/Http/Controllers/Admin/BrandAmbassadorController.php:102
* @route '/admin/ambassadors/{ambassador}/archive'
*/
archiveForm.patch = (args: { ambassador: number | { id: number } } | [ambassador: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: archive.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PATCH',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

archive.form = archiveForm

/**
* @see \App\Http\Controllers\Admin\BrandAmbassadorController::destroy
* @see app/Http/Controllers/Admin/BrandAmbassadorController.php:109
* @route '/admin/ambassadors/{ambassador}'
*/
export const destroy = (args: { ambassador: number | { id: number } } | [ambassador: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy.url(args, options),
    method: 'delete',
})

destroy.definition = {
    methods: ["delete"],
    url: '/admin/ambassadors/{ambassador}',
} satisfies RouteDefinition<["delete"]>

/**
* @see \App\Http\Controllers\Admin\BrandAmbassadorController::destroy
* @see app/Http/Controllers/Admin/BrandAmbassadorController.php:109
* @route '/admin/ambassadors/{ambassador}'
*/
destroy.url = (args: { ambassador: number | { id: number } } | [ambassador: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { ambassador: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { ambassador: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            ambassador: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        ambassador: typeof args.ambassador === 'object'
        ? args.ambassador.id
        : args.ambassador,
    }

    return destroy.definition.url
            .replace('{ambassador}', parsedArgs.ambassador.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\BrandAmbassadorController::destroy
* @see app/Http/Controllers/Admin/BrandAmbassadorController.php:109
* @route '/admin/ambassadors/{ambassador}'
*/
destroy.delete = (args: { ambassador: number | { id: number } } | [ambassador: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy.url(args, options),
    method: 'delete',
})

/**
* @see \App\Http\Controllers\Admin\BrandAmbassadorController::destroy
* @see app/Http/Controllers/Admin/BrandAmbassadorController.php:109
* @route '/admin/ambassadors/{ambassador}'
*/
const destroyForm = (args: { ambassador: number | { id: number } } | [ambassador: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroy.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\BrandAmbassadorController::destroy
* @see app/Http/Controllers/Admin/BrandAmbassadorController.php:109
* @route '/admin/ambassadors/{ambassador}'
*/
destroyForm.delete = (args: { ambassador: number | { id: number } } | [ambassador: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroy.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

destroy.form = destroyForm

const BrandAmbassadorController = { index, uploadVideo, store, updateImageGenerationSettings, update, archive, destroy }

export default BrandAmbassadorController