import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Api\MediaLibraryController::store
* @see app/Http/Controllers/Api/MediaLibraryController.php:26
* @route '/api/mobile/media-library'
*/
const storee008ab9cf4c275392ccb988606ff3736 = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: storee008ab9cf4c275392ccb988606ff3736.url(options),
    method: 'post',
})

storee008ab9cf4c275392ccb988606ff3736.definition = {
    methods: ["post"],
    url: '/api/mobile/media-library',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\MediaLibraryController::store
* @see app/Http/Controllers/Api/MediaLibraryController.php:26
* @route '/api/mobile/media-library'
*/
storee008ab9cf4c275392ccb988606ff3736.url = (options?: RouteQueryOptions) => {
    return storee008ab9cf4c275392ccb988606ff3736.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\MediaLibraryController::store
* @see app/Http/Controllers/Api/MediaLibraryController.php:26
* @route '/api/mobile/media-library'
*/
storee008ab9cf4c275392ccb988606ff3736.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: storee008ab9cf4c275392ccb988606ff3736.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\MediaLibraryController::store
* @see app/Http/Controllers/Api/MediaLibraryController.php:26
* @route '/api/mobile/media-library'
*/
const storee008ab9cf4c275392ccb988606ff3736Form = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: storee008ab9cf4c275392ccb988606ff3736.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\MediaLibraryController::store
* @see app/Http/Controllers/Api/MediaLibraryController.php:26
* @route '/api/mobile/media-library'
*/
storee008ab9cf4c275392ccb988606ff3736Form.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: storee008ab9cf4c275392ccb988606ff3736.url(options),
    method: 'post',
})

storee008ab9cf4c275392ccb988606ff3736.form = storee008ab9cf4c275392ccb988606ff3736Form
/**
* @see \App\Http\Controllers\Api\MediaLibraryController::store
* @see app/Http/Controllers/Api/MediaLibraryController.php:26
* @route '/api/media-library'
*/
const store5fde84ff08fcbe01335dfc7f4bd52157 = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store5fde84ff08fcbe01335dfc7f4bd52157.url(options),
    method: 'post',
})

store5fde84ff08fcbe01335dfc7f4bd52157.definition = {
    methods: ["post"],
    url: '/api/media-library',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\MediaLibraryController::store
* @see app/Http/Controllers/Api/MediaLibraryController.php:26
* @route '/api/media-library'
*/
store5fde84ff08fcbe01335dfc7f4bd52157.url = (options?: RouteQueryOptions) => {
    return store5fde84ff08fcbe01335dfc7f4bd52157.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\MediaLibraryController::store
* @see app/Http/Controllers/Api/MediaLibraryController.php:26
* @route '/api/media-library'
*/
store5fde84ff08fcbe01335dfc7f4bd52157.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store5fde84ff08fcbe01335dfc7f4bd52157.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\MediaLibraryController::store
* @see app/Http/Controllers/Api/MediaLibraryController.php:26
* @route '/api/media-library'
*/
const store5fde84ff08fcbe01335dfc7f4bd52157Form = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store5fde84ff08fcbe01335dfc7f4bd52157.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\MediaLibraryController::store
* @see app/Http/Controllers/Api/MediaLibraryController.php:26
* @route '/api/media-library'
*/
store5fde84ff08fcbe01335dfc7f4bd52157Form.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store5fde84ff08fcbe01335dfc7f4bd52157.url(options),
    method: 'post',
})

store5fde84ff08fcbe01335dfc7f4bd52157.form = store5fde84ff08fcbe01335dfc7f4bd52157Form

/**
* Multiple routes resolve to \App\Http\Controllers\Api\MediaLibraryController::store, so this export is a
* dictionary keyed by URI rather than a callable. Call a specific route with `store['<uri>'](...)`,
* or import the route by name from your generated `routes/` directory.
*/
export const store = {
    '/api/mobile/media-library': storee008ab9cf4c275392ccb988606ff3736,
    '/api/media-library': store5fde84ff08fcbe01335dfc7f4bd52157,
}

/**
* @see \App\Http\Controllers\Api\MediaLibraryController::generatePrompt
* @see app/Http/Controllers/Api/MediaLibraryController.php:256
* @route '/api/mobile/media-library/generate-prompt'
*/
const generatePromptd7a12c60a5f5d5d7495f1c25604340ef = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: generatePromptd7a12c60a5f5d5d7495f1c25604340ef.url(options),
    method: 'post',
})

generatePromptd7a12c60a5f5d5d7495f1c25604340ef.definition = {
    methods: ["post"],
    url: '/api/mobile/media-library/generate-prompt',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\MediaLibraryController::generatePrompt
* @see app/Http/Controllers/Api/MediaLibraryController.php:256
* @route '/api/mobile/media-library/generate-prompt'
*/
generatePromptd7a12c60a5f5d5d7495f1c25604340ef.url = (options?: RouteQueryOptions) => {
    return generatePromptd7a12c60a5f5d5d7495f1c25604340ef.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\MediaLibraryController::generatePrompt
* @see app/Http/Controllers/Api/MediaLibraryController.php:256
* @route '/api/mobile/media-library/generate-prompt'
*/
generatePromptd7a12c60a5f5d5d7495f1c25604340ef.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: generatePromptd7a12c60a5f5d5d7495f1c25604340ef.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\MediaLibraryController::generatePrompt
* @see app/Http/Controllers/Api/MediaLibraryController.php:256
* @route '/api/mobile/media-library/generate-prompt'
*/
const generatePromptd7a12c60a5f5d5d7495f1c25604340efForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: generatePromptd7a12c60a5f5d5d7495f1c25604340ef.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\MediaLibraryController::generatePrompt
* @see app/Http/Controllers/Api/MediaLibraryController.php:256
* @route '/api/mobile/media-library/generate-prompt'
*/
generatePromptd7a12c60a5f5d5d7495f1c25604340efForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: generatePromptd7a12c60a5f5d5d7495f1c25604340ef.url(options),
    method: 'post',
})

generatePromptd7a12c60a5f5d5d7495f1c25604340ef.form = generatePromptd7a12c60a5f5d5d7495f1c25604340efForm
/**
* @see \App\Http\Controllers\Api\MediaLibraryController::generatePrompt
* @see app/Http/Controllers/Api/MediaLibraryController.php:256
* @route '/api/media-library/generate-prompt'
*/
const generatePrompt85fbadc209408f62f161f629491f567c = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: generatePrompt85fbadc209408f62f161f629491f567c.url(options),
    method: 'post',
})

generatePrompt85fbadc209408f62f161f629491f567c.definition = {
    methods: ["post"],
    url: '/api/media-library/generate-prompt',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\MediaLibraryController::generatePrompt
* @see app/Http/Controllers/Api/MediaLibraryController.php:256
* @route '/api/media-library/generate-prompt'
*/
generatePrompt85fbadc209408f62f161f629491f567c.url = (options?: RouteQueryOptions) => {
    return generatePrompt85fbadc209408f62f161f629491f567c.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\MediaLibraryController::generatePrompt
* @see app/Http/Controllers/Api/MediaLibraryController.php:256
* @route '/api/media-library/generate-prompt'
*/
generatePrompt85fbadc209408f62f161f629491f567c.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: generatePrompt85fbadc209408f62f161f629491f567c.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\MediaLibraryController::generatePrompt
* @see app/Http/Controllers/Api/MediaLibraryController.php:256
* @route '/api/media-library/generate-prompt'
*/
const generatePrompt85fbadc209408f62f161f629491f567cForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: generatePrompt85fbadc209408f62f161f629491f567c.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\MediaLibraryController::generatePrompt
* @see app/Http/Controllers/Api/MediaLibraryController.php:256
* @route '/api/media-library/generate-prompt'
*/
generatePrompt85fbadc209408f62f161f629491f567cForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: generatePrompt85fbadc209408f62f161f629491f567c.url(options),
    method: 'post',
})

generatePrompt85fbadc209408f62f161f629491f567c.form = generatePrompt85fbadc209408f62f161f629491f567cForm

/**
* Multiple routes resolve to \App\Http\Controllers\Api\MediaLibraryController::generatePrompt, so this export is a
* dictionary keyed by URI rather than a callable. Call a specific route with `generatePrompt['<uri>'](...)`,
* or import the route by name from your generated `routes/` directory.
*/
export const generatePrompt = {
    '/api/mobile/media-library/generate-prompt': generatePromptd7a12c60a5f5d5d7495f1c25604340ef,
    '/api/media-library/generate-prompt': generatePrompt85fbadc209408f62f161f629491f567c,
}

/**
* @see \App\Http\Controllers\Api\MediaLibraryController::generateBatch
* @see app/Http/Controllers/Api/MediaLibraryController.php:144
* @route '/api/mobile/media-library/generate-batch'
*/
const generateBatch979f3ef8f552d7e775799d9f5a78089b = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: generateBatch979f3ef8f552d7e775799d9f5a78089b.url(options),
    method: 'post',
})

generateBatch979f3ef8f552d7e775799d9f5a78089b.definition = {
    methods: ["post"],
    url: '/api/mobile/media-library/generate-batch',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\MediaLibraryController::generateBatch
* @see app/Http/Controllers/Api/MediaLibraryController.php:144
* @route '/api/mobile/media-library/generate-batch'
*/
generateBatch979f3ef8f552d7e775799d9f5a78089b.url = (options?: RouteQueryOptions) => {
    return generateBatch979f3ef8f552d7e775799d9f5a78089b.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\MediaLibraryController::generateBatch
* @see app/Http/Controllers/Api/MediaLibraryController.php:144
* @route '/api/mobile/media-library/generate-batch'
*/
generateBatch979f3ef8f552d7e775799d9f5a78089b.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: generateBatch979f3ef8f552d7e775799d9f5a78089b.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\MediaLibraryController::generateBatch
* @see app/Http/Controllers/Api/MediaLibraryController.php:144
* @route '/api/mobile/media-library/generate-batch'
*/
const generateBatch979f3ef8f552d7e775799d9f5a78089bForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: generateBatch979f3ef8f552d7e775799d9f5a78089b.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\MediaLibraryController::generateBatch
* @see app/Http/Controllers/Api/MediaLibraryController.php:144
* @route '/api/mobile/media-library/generate-batch'
*/
generateBatch979f3ef8f552d7e775799d9f5a78089bForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: generateBatch979f3ef8f552d7e775799d9f5a78089b.url(options),
    method: 'post',
})

generateBatch979f3ef8f552d7e775799d9f5a78089b.form = generateBatch979f3ef8f552d7e775799d9f5a78089bForm
/**
* @see \App\Http\Controllers\Api\MediaLibraryController::generateBatch
* @see app/Http/Controllers/Api/MediaLibraryController.php:144
* @route '/api/media-library/generate-batch'
*/
const generateBatch5d9734f88b5cd140ae4cf7b7830ae074 = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: generateBatch5d9734f88b5cd140ae4cf7b7830ae074.url(options),
    method: 'post',
})

generateBatch5d9734f88b5cd140ae4cf7b7830ae074.definition = {
    methods: ["post"],
    url: '/api/media-library/generate-batch',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\MediaLibraryController::generateBatch
* @see app/Http/Controllers/Api/MediaLibraryController.php:144
* @route '/api/media-library/generate-batch'
*/
generateBatch5d9734f88b5cd140ae4cf7b7830ae074.url = (options?: RouteQueryOptions) => {
    return generateBatch5d9734f88b5cd140ae4cf7b7830ae074.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\MediaLibraryController::generateBatch
* @see app/Http/Controllers/Api/MediaLibraryController.php:144
* @route '/api/media-library/generate-batch'
*/
generateBatch5d9734f88b5cd140ae4cf7b7830ae074.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: generateBatch5d9734f88b5cd140ae4cf7b7830ae074.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\MediaLibraryController::generateBatch
* @see app/Http/Controllers/Api/MediaLibraryController.php:144
* @route '/api/media-library/generate-batch'
*/
const generateBatch5d9734f88b5cd140ae4cf7b7830ae074Form = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: generateBatch5d9734f88b5cd140ae4cf7b7830ae074.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\MediaLibraryController::generateBatch
* @see app/Http/Controllers/Api/MediaLibraryController.php:144
* @route '/api/media-library/generate-batch'
*/
generateBatch5d9734f88b5cd140ae4cf7b7830ae074Form.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: generateBatch5d9734f88b5cd140ae4cf7b7830ae074.url(options),
    method: 'post',
})

generateBatch5d9734f88b5cd140ae4cf7b7830ae074.form = generateBatch5d9734f88b5cd140ae4cf7b7830ae074Form

/**
* Multiple routes resolve to \App\Http\Controllers\Api\MediaLibraryController::generateBatch, so this export is a
* dictionary keyed by URI rather than a callable. Call a specific route with `generateBatch['<uri>'](...)`,
* or import the route by name from your generated `routes/` directory.
*/
export const generateBatch = {
    '/api/mobile/media-library/generate-batch': generateBatch979f3ef8f552d7e775799d9f5a78089b,
    '/api/media-library/generate-batch': generateBatch5d9734f88b5cd140ae4cf7b7830ae074,
}

/**
* @see \App\Http\Controllers\Api\MediaLibraryController::generate
* @see app/Http/Controllers/Api/MediaLibraryController.php:53
* @route '/api/mobile/media-library/generate'
*/
const generate2c5e604ff0457b71ce5990c85c244d6b = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: generate2c5e604ff0457b71ce5990c85c244d6b.url(options),
    method: 'post',
})

generate2c5e604ff0457b71ce5990c85c244d6b.definition = {
    methods: ["post"],
    url: '/api/mobile/media-library/generate',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\MediaLibraryController::generate
* @see app/Http/Controllers/Api/MediaLibraryController.php:53
* @route '/api/mobile/media-library/generate'
*/
generate2c5e604ff0457b71ce5990c85c244d6b.url = (options?: RouteQueryOptions) => {
    return generate2c5e604ff0457b71ce5990c85c244d6b.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\MediaLibraryController::generate
* @see app/Http/Controllers/Api/MediaLibraryController.php:53
* @route '/api/mobile/media-library/generate'
*/
generate2c5e604ff0457b71ce5990c85c244d6b.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: generate2c5e604ff0457b71ce5990c85c244d6b.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\MediaLibraryController::generate
* @see app/Http/Controllers/Api/MediaLibraryController.php:53
* @route '/api/mobile/media-library/generate'
*/
const generate2c5e604ff0457b71ce5990c85c244d6bForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: generate2c5e604ff0457b71ce5990c85c244d6b.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\MediaLibraryController::generate
* @see app/Http/Controllers/Api/MediaLibraryController.php:53
* @route '/api/mobile/media-library/generate'
*/
generate2c5e604ff0457b71ce5990c85c244d6bForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: generate2c5e604ff0457b71ce5990c85c244d6b.url(options),
    method: 'post',
})

generate2c5e604ff0457b71ce5990c85c244d6b.form = generate2c5e604ff0457b71ce5990c85c244d6bForm
/**
* @see \App\Http\Controllers\Api\MediaLibraryController::generate
* @see app/Http/Controllers/Api/MediaLibraryController.php:53
* @route '/api/media-library/generate'
*/
const generatee989c2e1e2c85654e0b04e4b8c606e79 = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: generatee989c2e1e2c85654e0b04e4b8c606e79.url(options),
    method: 'post',
})

generatee989c2e1e2c85654e0b04e4b8c606e79.definition = {
    methods: ["post"],
    url: '/api/media-library/generate',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\MediaLibraryController::generate
* @see app/Http/Controllers/Api/MediaLibraryController.php:53
* @route '/api/media-library/generate'
*/
generatee989c2e1e2c85654e0b04e4b8c606e79.url = (options?: RouteQueryOptions) => {
    return generatee989c2e1e2c85654e0b04e4b8c606e79.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\MediaLibraryController::generate
* @see app/Http/Controllers/Api/MediaLibraryController.php:53
* @route '/api/media-library/generate'
*/
generatee989c2e1e2c85654e0b04e4b8c606e79.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: generatee989c2e1e2c85654e0b04e4b8c606e79.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\MediaLibraryController::generate
* @see app/Http/Controllers/Api/MediaLibraryController.php:53
* @route '/api/media-library/generate'
*/
const generatee989c2e1e2c85654e0b04e4b8c606e79Form = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: generatee989c2e1e2c85654e0b04e4b8c606e79.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\MediaLibraryController::generate
* @see app/Http/Controllers/Api/MediaLibraryController.php:53
* @route '/api/media-library/generate'
*/
generatee989c2e1e2c85654e0b04e4b8c606e79Form.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: generatee989c2e1e2c85654e0b04e4b8c606e79.url(options),
    method: 'post',
})

generatee989c2e1e2c85654e0b04e4b8c606e79.form = generatee989c2e1e2c85654e0b04e4b8c606e79Form

/**
* Multiple routes resolve to \App\Http\Controllers\Api\MediaLibraryController::generate, so this export is a
* dictionary keyed by URI rather than a callable. Call a specific route with `generate['<uri>'](...)`,
* or import the route by name from your generated `routes/` directory.
*/
export const generate = {
    '/api/mobile/media-library/generate': generate2c5e604ff0457b71ce5990c85c244d6b,
    '/api/media-library/generate': generatee989c2e1e2c85654e0b04e4b8c606e79,
}

/**
* @see \App\Http\Controllers\Api\MediaLibraryController::generationStatus
* @see app/Http/Controllers/Api/MediaLibraryController.php:332
* @route '/api/mobile/media-library/generation-jobs/{jobId}'
*/
const generationStatuse336f9ef8c1ef84a7a86a7a418ce357a = (args: { jobId: string | number } | [jobId: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: generationStatuse336f9ef8c1ef84a7a86a7a418ce357a.url(args, options),
    method: 'get',
})

generationStatuse336f9ef8c1ef84a7a86a7a418ce357a.definition = {
    methods: ["get","head"],
    url: '/api/mobile/media-library/generation-jobs/{jobId}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Api\MediaLibraryController::generationStatus
* @see app/Http/Controllers/Api/MediaLibraryController.php:332
* @route '/api/mobile/media-library/generation-jobs/{jobId}'
*/
generationStatuse336f9ef8c1ef84a7a86a7a418ce357a.url = (args: { jobId: string | number } | [jobId: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { jobId: args }
    }

    if (Array.isArray(args)) {
        args = {
            jobId: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        jobId: args.jobId,
    }

    return generationStatuse336f9ef8c1ef84a7a86a7a418ce357a.definition.url
            .replace('{jobId}', parsedArgs.jobId.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\MediaLibraryController::generationStatus
* @see app/Http/Controllers/Api/MediaLibraryController.php:332
* @route '/api/mobile/media-library/generation-jobs/{jobId}'
*/
generationStatuse336f9ef8c1ef84a7a86a7a418ce357a.get = (args: { jobId: string | number } | [jobId: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: generationStatuse336f9ef8c1ef84a7a86a7a418ce357a.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\MediaLibraryController::generationStatus
* @see app/Http/Controllers/Api/MediaLibraryController.php:332
* @route '/api/mobile/media-library/generation-jobs/{jobId}'
*/
generationStatuse336f9ef8c1ef84a7a86a7a418ce357a.head = (args: { jobId: string | number } | [jobId: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: generationStatuse336f9ef8c1ef84a7a86a7a418ce357a.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Api\MediaLibraryController::generationStatus
* @see app/Http/Controllers/Api/MediaLibraryController.php:332
* @route '/api/mobile/media-library/generation-jobs/{jobId}'
*/
const generationStatuse336f9ef8c1ef84a7a86a7a418ce357aForm = (args: { jobId: string | number } | [jobId: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: generationStatuse336f9ef8c1ef84a7a86a7a418ce357a.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\MediaLibraryController::generationStatus
* @see app/Http/Controllers/Api/MediaLibraryController.php:332
* @route '/api/mobile/media-library/generation-jobs/{jobId}'
*/
generationStatuse336f9ef8c1ef84a7a86a7a418ce357aForm.get = (args: { jobId: string | number } | [jobId: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: generationStatuse336f9ef8c1ef84a7a86a7a418ce357a.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\MediaLibraryController::generationStatus
* @see app/Http/Controllers/Api/MediaLibraryController.php:332
* @route '/api/mobile/media-library/generation-jobs/{jobId}'
*/
generationStatuse336f9ef8c1ef84a7a86a7a418ce357aForm.head = (args: { jobId: string | number } | [jobId: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: generationStatuse336f9ef8c1ef84a7a86a7a418ce357a.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

generationStatuse336f9ef8c1ef84a7a86a7a418ce357a.form = generationStatuse336f9ef8c1ef84a7a86a7a418ce357aForm
/**
* @see \App\Http\Controllers\Api\MediaLibraryController::generationStatus
* @see app/Http/Controllers/Api/MediaLibraryController.php:332
* @route '/api/media-library/generation-jobs/{jobId}'
*/
const generationStatus281306896346f5087e6364d27e1f2885 = (args: { jobId: string | number } | [jobId: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: generationStatus281306896346f5087e6364d27e1f2885.url(args, options),
    method: 'get',
})

generationStatus281306896346f5087e6364d27e1f2885.definition = {
    methods: ["get","head"],
    url: '/api/media-library/generation-jobs/{jobId}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Api\MediaLibraryController::generationStatus
* @see app/Http/Controllers/Api/MediaLibraryController.php:332
* @route '/api/media-library/generation-jobs/{jobId}'
*/
generationStatus281306896346f5087e6364d27e1f2885.url = (args: { jobId: string | number } | [jobId: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { jobId: args }
    }

    if (Array.isArray(args)) {
        args = {
            jobId: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        jobId: args.jobId,
    }

    return generationStatus281306896346f5087e6364d27e1f2885.definition.url
            .replace('{jobId}', parsedArgs.jobId.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\MediaLibraryController::generationStatus
* @see app/Http/Controllers/Api/MediaLibraryController.php:332
* @route '/api/media-library/generation-jobs/{jobId}'
*/
generationStatus281306896346f5087e6364d27e1f2885.get = (args: { jobId: string | number } | [jobId: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: generationStatus281306896346f5087e6364d27e1f2885.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\MediaLibraryController::generationStatus
* @see app/Http/Controllers/Api/MediaLibraryController.php:332
* @route '/api/media-library/generation-jobs/{jobId}'
*/
generationStatus281306896346f5087e6364d27e1f2885.head = (args: { jobId: string | number } | [jobId: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: generationStatus281306896346f5087e6364d27e1f2885.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Api\MediaLibraryController::generationStatus
* @see app/Http/Controllers/Api/MediaLibraryController.php:332
* @route '/api/media-library/generation-jobs/{jobId}'
*/
const generationStatus281306896346f5087e6364d27e1f2885Form = (args: { jobId: string | number } | [jobId: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: generationStatus281306896346f5087e6364d27e1f2885.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\MediaLibraryController::generationStatus
* @see app/Http/Controllers/Api/MediaLibraryController.php:332
* @route '/api/media-library/generation-jobs/{jobId}'
*/
generationStatus281306896346f5087e6364d27e1f2885Form.get = (args: { jobId: string | number } | [jobId: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: generationStatus281306896346f5087e6364d27e1f2885.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\MediaLibraryController::generationStatus
* @see app/Http/Controllers/Api/MediaLibraryController.php:332
* @route '/api/media-library/generation-jobs/{jobId}'
*/
generationStatus281306896346f5087e6364d27e1f2885Form.head = (args: { jobId: string | number } | [jobId: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: generationStatus281306896346f5087e6364d27e1f2885.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

generationStatus281306896346f5087e6364d27e1f2885.form = generationStatus281306896346f5087e6364d27e1f2885Form

/**
* Multiple routes resolve to \App\Http\Controllers\Api\MediaLibraryController::generationStatus, so this export is a
* dictionary keyed by URI rather than a callable. Call a specific route with `generationStatus['<uri>'](...)`,
* or import the route by name from your generated `routes/` directory.
*/
export const generationStatus = {
    '/api/mobile/media-library/generation-jobs/{jobId}': generationStatuse336f9ef8c1ef84a7a86a7a418ce357a,
    '/api/media-library/generation-jobs/{jobId}': generationStatus281306896346f5087e6364d27e1f2885,
}

/**
* @see \App\Http\Controllers\Api\MediaLibraryController::update
* @see app/Http/Controllers/Api/MediaLibraryController.php:342
* @route '/api/mobile/media-library/{image}'
*/
const updated74888ec7c7475f1fd2561ff3c24dc9a = (args: { image: number | { id: number } } | [image: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: updated74888ec7c7475f1fd2561ff3c24dc9a.url(args, options),
    method: 'put',
})

updated74888ec7c7475f1fd2561ff3c24dc9a.definition = {
    methods: ["put"],
    url: '/api/mobile/media-library/{image}',
} satisfies RouteDefinition<["put"]>

/**
* @see \App\Http\Controllers\Api\MediaLibraryController::update
* @see app/Http/Controllers/Api/MediaLibraryController.php:342
* @route '/api/mobile/media-library/{image}'
*/
updated74888ec7c7475f1fd2561ff3c24dc9a.url = (args: { image: number | { id: number } } | [image: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { image: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { image: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            image: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        image: typeof args.image === 'object'
        ? args.image.id
        : args.image,
    }

    return updated74888ec7c7475f1fd2561ff3c24dc9a.definition.url
            .replace('{image}', parsedArgs.image.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\MediaLibraryController::update
* @see app/Http/Controllers/Api/MediaLibraryController.php:342
* @route '/api/mobile/media-library/{image}'
*/
updated74888ec7c7475f1fd2561ff3c24dc9a.put = (args: { image: number | { id: number } } | [image: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: updated74888ec7c7475f1fd2561ff3c24dc9a.url(args, options),
    method: 'put',
})

/**
* @see \App\Http\Controllers\Api\MediaLibraryController::update
* @see app/Http/Controllers/Api/MediaLibraryController.php:342
* @route '/api/mobile/media-library/{image}'
*/
const updated74888ec7c7475f1fd2561ff3c24dc9aForm = (args: { image: number | { id: number } } | [image: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: updated74888ec7c7475f1fd2561ff3c24dc9a.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\MediaLibraryController::update
* @see app/Http/Controllers/Api/MediaLibraryController.php:342
* @route '/api/mobile/media-library/{image}'
*/
updated74888ec7c7475f1fd2561ff3c24dc9aForm.put = (args: { image: number | { id: number } } | [image: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: updated74888ec7c7475f1fd2561ff3c24dc9a.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

updated74888ec7c7475f1fd2561ff3c24dc9a.form = updated74888ec7c7475f1fd2561ff3c24dc9aForm
/**
* @see \App\Http\Controllers\Api\MediaLibraryController::update
* @see app/Http/Controllers/Api/MediaLibraryController.php:342
* @route '/api/media-library/{image}'
*/
const update0a04698c88d190c35a2c49440c11e852 = (args: { image: number | { id: number } } | [image: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: update0a04698c88d190c35a2c49440c11e852.url(args, options),
    method: 'put',
})

update0a04698c88d190c35a2c49440c11e852.definition = {
    methods: ["put"],
    url: '/api/media-library/{image}',
} satisfies RouteDefinition<["put"]>

/**
* @see \App\Http\Controllers\Api\MediaLibraryController::update
* @see app/Http/Controllers/Api/MediaLibraryController.php:342
* @route '/api/media-library/{image}'
*/
update0a04698c88d190c35a2c49440c11e852.url = (args: { image: number | { id: number } } | [image: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { image: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { image: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            image: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        image: typeof args.image === 'object'
        ? args.image.id
        : args.image,
    }

    return update0a04698c88d190c35a2c49440c11e852.definition.url
            .replace('{image}', parsedArgs.image.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\MediaLibraryController::update
* @see app/Http/Controllers/Api/MediaLibraryController.php:342
* @route '/api/media-library/{image}'
*/
update0a04698c88d190c35a2c49440c11e852.put = (args: { image: number | { id: number } } | [image: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: update0a04698c88d190c35a2c49440c11e852.url(args, options),
    method: 'put',
})

/**
* @see \App\Http\Controllers\Api\MediaLibraryController::update
* @see app/Http/Controllers/Api/MediaLibraryController.php:342
* @route '/api/media-library/{image}'
*/
const update0a04698c88d190c35a2c49440c11e852Form = (args: { image: number | { id: number } } | [image: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: update0a04698c88d190c35a2c49440c11e852.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\MediaLibraryController::update
* @see app/Http/Controllers/Api/MediaLibraryController.php:342
* @route '/api/media-library/{image}'
*/
update0a04698c88d190c35a2c49440c11e852Form.put = (args: { image: number | { id: number } } | [image: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: update0a04698c88d190c35a2c49440c11e852.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

update0a04698c88d190c35a2c49440c11e852.form = update0a04698c88d190c35a2c49440c11e852Form

/**
* Multiple routes resolve to \App\Http\Controllers\Api\MediaLibraryController::update, so this export is a
* dictionary keyed by URI rather than a callable. Call a specific route with `update['<uri>'](...)`,
* or import the route by name from your generated `routes/` directory.
*/
export const update = {
    '/api/mobile/media-library/{image}': updated74888ec7c7475f1fd2561ff3c24dc9a,
    '/api/media-library/{image}': update0a04698c88d190c35a2c49440c11e852,
}

/**
* @see \App\Http\Controllers\Api\MediaLibraryController::destroy
* @see app/Http/Controllers/Api/MediaLibraryController.php:351
* @route '/api/mobile/media-library/{image}'
*/
const destroyd74888ec7c7475f1fd2561ff3c24dc9a = (args: { image: number | { id: number } } | [image: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroyd74888ec7c7475f1fd2561ff3c24dc9a.url(args, options),
    method: 'delete',
})

destroyd74888ec7c7475f1fd2561ff3c24dc9a.definition = {
    methods: ["delete"],
    url: '/api/mobile/media-library/{image}',
} satisfies RouteDefinition<["delete"]>

/**
* @see \App\Http\Controllers\Api\MediaLibraryController::destroy
* @see app/Http/Controllers/Api/MediaLibraryController.php:351
* @route '/api/mobile/media-library/{image}'
*/
destroyd74888ec7c7475f1fd2561ff3c24dc9a.url = (args: { image: number | { id: number } } | [image: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { image: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { image: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            image: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        image: typeof args.image === 'object'
        ? args.image.id
        : args.image,
    }

    return destroyd74888ec7c7475f1fd2561ff3c24dc9a.definition.url
            .replace('{image}', parsedArgs.image.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\MediaLibraryController::destroy
* @see app/Http/Controllers/Api/MediaLibraryController.php:351
* @route '/api/mobile/media-library/{image}'
*/
destroyd74888ec7c7475f1fd2561ff3c24dc9a.delete = (args: { image: number | { id: number } } | [image: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroyd74888ec7c7475f1fd2561ff3c24dc9a.url(args, options),
    method: 'delete',
})

/**
* @see \App\Http\Controllers\Api\MediaLibraryController::destroy
* @see app/Http/Controllers/Api/MediaLibraryController.php:351
* @route '/api/mobile/media-library/{image}'
*/
const destroyd74888ec7c7475f1fd2561ff3c24dc9aForm = (args: { image: number | { id: number } } | [image: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroyd74888ec7c7475f1fd2561ff3c24dc9a.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\MediaLibraryController::destroy
* @see app/Http/Controllers/Api/MediaLibraryController.php:351
* @route '/api/mobile/media-library/{image}'
*/
destroyd74888ec7c7475f1fd2561ff3c24dc9aForm.delete = (args: { image: number | { id: number } } | [image: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroyd74888ec7c7475f1fd2561ff3c24dc9a.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

destroyd74888ec7c7475f1fd2561ff3c24dc9a.form = destroyd74888ec7c7475f1fd2561ff3c24dc9aForm
/**
* @see \App\Http\Controllers\Api\MediaLibraryController::destroy
* @see app/Http/Controllers/Api/MediaLibraryController.php:351
* @route '/api/media-library/{image}'
*/
const destroy0a04698c88d190c35a2c49440c11e852 = (args: { image: number | { id: number } } | [image: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy0a04698c88d190c35a2c49440c11e852.url(args, options),
    method: 'delete',
})

destroy0a04698c88d190c35a2c49440c11e852.definition = {
    methods: ["delete"],
    url: '/api/media-library/{image}',
} satisfies RouteDefinition<["delete"]>

/**
* @see \App\Http\Controllers\Api\MediaLibraryController::destroy
* @see app/Http/Controllers/Api/MediaLibraryController.php:351
* @route '/api/media-library/{image}'
*/
destroy0a04698c88d190c35a2c49440c11e852.url = (args: { image: number | { id: number } } | [image: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { image: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { image: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            image: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        image: typeof args.image === 'object'
        ? args.image.id
        : args.image,
    }

    return destroy0a04698c88d190c35a2c49440c11e852.definition.url
            .replace('{image}', parsedArgs.image.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\MediaLibraryController::destroy
* @see app/Http/Controllers/Api/MediaLibraryController.php:351
* @route '/api/media-library/{image}'
*/
destroy0a04698c88d190c35a2c49440c11e852.delete = (args: { image: number | { id: number } } | [image: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy0a04698c88d190c35a2c49440c11e852.url(args, options),
    method: 'delete',
})

/**
* @see \App\Http\Controllers\Api\MediaLibraryController::destroy
* @see app/Http/Controllers/Api/MediaLibraryController.php:351
* @route '/api/media-library/{image}'
*/
const destroy0a04698c88d190c35a2c49440c11e852Form = (args: { image: number | { id: number } } | [image: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroy0a04698c88d190c35a2c49440c11e852.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\MediaLibraryController::destroy
* @see app/Http/Controllers/Api/MediaLibraryController.php:351
* @route '/api/media-library/{image}'
*/
destroy0a04698c88d190c35a2c49440c11e852Form.delete = (args: { image: number | { id: number } } | [image: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroy0a04698c88d190c35a2c49440c11e852.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

destroy0a04698c88d190c35a2c49440c11e852.form = destroy0a04698c88d190c35a2c49440c11e852Form

/**
* Multiple routes resolve to \App\Http\Controllers\Api\MediaLibraryController::destroy, so this export is a
* dictionary keyed by URI rather than a callable. Call a specific route with `destroy['<uri>'](...)`,
* or import the route by name from your generated `routes/` directory.
*/
export const destroy = {
    '/api/mobile/media-library/{image}': destroyd74888ec7c7475f1fd2561ff3c24dc9a,
    '/api/media-library/{image}': destroy0a04698c88d190c35a2c49440c11e852,
}

const MediaLibraryController = { store, generatePrompt, generateBatch, generate, generationStatus, update, destroy }

export default MediaLibraryController