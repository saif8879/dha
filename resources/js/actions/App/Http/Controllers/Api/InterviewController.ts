import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Api\InterviewController::show
* @see app/Http/Controllers/Api/InterviewController.php:27
* @route '/api/mobile/interview'
*/
const showaae087bd87cb43a231b5034c88a5534a = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: showaae087bd87cb43a231b5034c88a5534a.url(options),
    method: 'get',
})

showaae087bd87cb43a231b5034c88a5534a.definition = {
    methods: ["get","head"],
    url: '/api/mobile/interview',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Api\InterviewController::show
* @see app/Http/Controllers/Api/InterviewController.php:27
* @route '/api/mobile/interview'
*/
showaae087bd87cb43a231b5034c88a5534a.url = (options?: RouteQueryOptions) => {
    return showaae087bd87cb43a231b5034c88a5534a.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\InterviewController::show
* @see app/Http/Controllers/Api/InterviewController.php:27
* @route '/api/mobile/interview'
*/
showaae087bd87cb43a231b5034c88a5534a.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: showaae087bd87cb43a231b5034c88a5534a.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\InterviewController::show
* @see app/Http/Controllers/Api/InterviewController.php:27
* @route '/api/mobile/interview'
*/
showaae087bd87cb43a231b5034c88a5534a.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: showaae087bd87cb43a231b5034c88a5534a.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Api\InterviewController::show
* @see app/Http/Controllers/Api/InterviewController.php:27
* @route '/api/mobile/interview'
*/
const showaae087bd87cb43a231b5034c88a5534aForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: showaae087bd87cb43a231b5034c88a5534a.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\InterviewController::show
* @see app/Http/Controllers/Api/InterviewController.php:27
* @route '/api/mobile/interview'
*/
showaae087bd87cb43a231b5034c88a5534aForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: showaae087bd87cb43a231b5034c88a5534a.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\InterviewController::show
* @see app/Http/Controllers/Api/InterviewController.php:27
* @route '/api/mobile/interview'
*/
showaae087bd87cb43a231b5034c88a5534aForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: showaae087bd87cb43a231b5034c88a5534a.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

showaae087bd87cb43a231b5034c88a5534a.form = showaae087bd87cb43a231b5034c88a5534aForm
/**
* @see \App\Http\Controllers\Api\InterviewController::show
* @see app/Http/Controllers/Api/InterviewController.php:27
* @route '/api/interview'
*/
const showfb08a1630252bbf4b9d4f98a99193385 = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: showfb08a1630252bbf4b9d4f98a99193385.url(options),
    method: 'get',
})

showfb08a1630252bbf4b9d4f98a99193385.definition = {
    methods: ["get","head"],
    url: '/api/interview',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Api\InterviewController::show
* @see app/Http/Controllers/Api/InterviewController.php:27
* @route '/api/interview'
*/
showfb08a1630252bbf4b9d4f98a99193385.url = (options?: RouteQueryOptions) => {
    return showfb08a1630252bbf4b9d4f98a99193385.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\InterviewController::show
* @see app/Http/Controllers/Api/InterviewController.php:27
* @route '/api/interview'
*/
showfb08a1630252bbf4b9d4f98a99193385.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: showfb08a1630252bbf4b9d4f98a99193385.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\InterviewController::show
* @see app/Http/Controllers/Api/InterviewController.php:27
* @route '/api/interview'
*/
showfb08a1630252bbf4b9d4f98a99193385.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: showfb08a1630252bbf4b9d4f98a99193385.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Api\InterviewController::show
* @see app/Http/Controllers/Api/InterviewController.php:27
* @route '/api/interview'
*/
const showfb08a1630252bbf4b9d4f98a99193385Form = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: showfb08a1630252bbf4b9d4f98a99193385.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\InterviewController::show
* @see app/Http/Controllers/Api/InterviewController.php:27
* @route '/api/interview'
*/
showfb08a1630252bbf4b9d4f98a99193385Form.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: showfb08a1630252bbf4b9d4f98a99193385.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\InterviewController::show
* @see app/Http/Controllers/Api/InterviewController.php:27
* @route '/api/interview'
*/
showfb08a1630252bbf4b9d4f98a99193385Form.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: showfb08a1630252bbf4b9d4f98a99193385.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

showfb08a1630252bbf4b9d4f98a99193385.form = showfb08a1630252bbf4b9d4f98a99193385Form
/**
* @see \App\Http\Controllers\Api\InterviewController::show
* @see app/Http/Controllers/Api/InterviewController.php:27
* @route '/api/admin/users/{trainingUser}/interview'
*/
const show235d8a9a23b1c5cef3686f6399b9fbda = (args: { trainingUser: string | number } | [trainingUser: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show235d8a9a23b1c5cef3686f6399b9fbda.url(args, options),
    method: 'get',
})

show235d8a9a23b1c5cef3686f6399b9fbda.definition = {
    methods: ["get","head"],
    url: '/api/admin/users/{trainingUser}/interview',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Api\InterviewController::show
* @see app/Http/Controllers/Api/InterviewController.php:27
* @route '/api/admin/users/{trainingUser}/interview'
*/
show235d8a9a23b1c5cef3686f6399b9fbda.url = (args: { trainingUser: string | number } | [trainingUser: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { trainingUser: args }
    }

    if (Array.isArray(args)) {
        args = {
            trainingUser: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        trainingUser: args.trainingUser,
    }

    return show235d8a9a23b1c5cef3686f6399b9fbda.definition.url
            .replace('{trainingUser}', parsedArgs.trainingUser.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\InterviewController::show
* @see app/Http/Controllers/Api/InterviewController.php:27
* @route '/api/admin/users/{trainingUser}/interview'
*/
show235d8a9a23b1c5cef3686f6399b9fbda.get = (args: { trainingUser: string | number } | [trainingUser: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show235d8a9a23b1c5cef3686f6399b9fbda.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\InterviewController::show
* @see app/Http/Controllers/Api/InterviewController.php:27
* @route '/api/admin/users/{trainingUser}/interview'
*/
show235d8a9a23b1c5cef3686f6399b9fbda.head = (args: { trainingUser: string | number } | [trainingUser: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: show235d8a9a23b1c5cef3686f6399b9fbda.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Api\InterviewController::show
* @see app/Http/Controllers/Api/InterviewController.php:27
* @route '/api/admin/users/{trainingUser}/interview'
*/
const show235d8a9a23b1c5cef3686f6399b9fbdaForm = (args: { trainingUser: string | number } | [trainingUser: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show235d8a9a23b1c5cef3686f6399b9fbda.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\InterviewController::show
* @see app/Http/Controllers/Api/InterviewController.php:27
* @route '/api/admin/users/{trainingUser}/interview'
*/
show235d8a9a23b1c5cef3686f6399b9fbdaForm.get = (args: { trainingUser: string | number } | [trainingUser: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show235d8a9a23b1c5cef3686f6399b9fbda.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\InterviewController::show
* @see app/Http/Controllers/Api/InterviewController.php:27
* @route '/api/admin/users/{trainingUser}/interview'
*/
show235d8a9a23b1c5cef3686f6399b9fbdaForm.head = (args: { trainingUser: string | number } | [trainingUser: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show235d8a9a23b1c5cef3686f6399b9fbda.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

show235d8a9a23b1c5cef3686f6399b9fbda.form = show235d8a9a23b1c5cef3686f6399b9fbdaForm

/**
* Multiple routes resolve to \App\Http\Controllers\Api\InterviewController::show, so this export is a
* dictionary keyed by URI rather than a callable. Call a specific route with `show['<uri>'](...)`,
* or import the route by name from your generated `routes/` directory.
*/
export const show = {
    '/api/mobile/interview': showaae087bd87cb43a231b5034c88a5534a,
    '/api/interview': showfb08a1630252bbf4b9d4f98a99193385,
    '/api/admin/users/{trainingUser}/interview': show235d8a9a23b1c5cef3686f6399b9fbda,
}

/**
* @see \App\Http\Controllers\Api\InterviewController::start
* @see app/Http/Controllers/Api/InterviewController.php:34
* @route '/api/mobile/interview/start'
*/
const startf5970acbe8834009f8a0ca70bb23be0f = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: startf5970acbe8834009f8a0ca70bb23be0f.url(options),
    method: 'post',
})

startf5970acbe8834009f8a0ca70bb23be0f.definition = {
    methods: ["post"],
    url: '/api/mobile/interview/start',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\InterviewController::start
* @see app/Http/Controllers/Api/InterviewController.php:34
* @route '/api/mobile/interview/start'
*/
startf5970acbe8834009f8a0ca70bb23be0f.url = (options?: RouteQueryOptions) => {
    return startf5970acbe8834009f8a0ca70bb23be0f.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\InterviewController::start
* @see app/Http/Controllers/Api/InterviewController.php:34
* @route '/api/mobile/interview/start'
*/
startf5970acbe8834009f8a0ca70bb23be0f.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: startf5970acbe8834009f8a0ca70bb23be0f.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\InterviewController::start
* @see app/Http/Controllers/Api/InterviewController.php:34
* @route '/api/mobile/interview/start'
*/
const startf5970acbe8834009f8a0ca70bb23be0fForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: startf5970acbe8834009f8a0ca70bb23be0f.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\InterviewController::start
* @see app/Http/Controllers/Api/InterviewController.php:34
* @route '/api/mobile/interview/start'
*/
startf5970acbe8834009f8a0ca70bb23be0fForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: startf5970acbe8834009f8a0ca70bb23be0f.url(options),
    method: 'post',
})

startf5970acbe8834009f8a0ca70bb23be0f.form = startf5970acbe8834009f8a0ca70bb23be0fForm
/**
* @see \App\Http\Controllers\Api\InterviewController::start
* @see app/Http/Controllers/Api/InterviewController.php:34
* @route '/api/interview/start'
*/
const startb490f81478ef7a315f4fc2103220cc81 = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: startb490f81478ef7a315f4fc2103220cc81.url(options),
    method: 'post',
})

startb490f81478ef7a315f4fc2103220cc81.definition = {
    methods: ["post"],
    url: '/api/interview/start',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\InterviewController::start
* @see app/Http/Controllers/Api/InterviewController.php:34
* @route '/api/interview/start'
*/
startb490f81478ef7a315f4fc2103220cc81.url = (options?: RouteQueryOptions) => {
    return startb490f81478ef7a315f4fc2103220cc81.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\InterviewController::start
* @see app/Http/Controllers/Api/InterviewController.php:34
* @route '/api/interview/start'
*/
startb490f81478ef7a315f4fc2103220cc81.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: startb490f81478ef7a315f4fc2103220cc81.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\InterviewController::start
* @see app/Http/Controllers/Api/InterviewController.php:34
* @route '/api/interview/start'
*/
const startb490f81478ef7a315f4fc2103220cc81Form = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: startb490f81478ef7a315f4fc2103220cc81.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\InterviewController::start
* @see app/Http/Controllers/Api/InterviewController.php:34
* @route '/api/interview/start'
*/
startb490f81478ef7a315f4fc2103220cc81Form.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: startb490f81478ef7a315f4fc2103220cc81.url(options),
    method: 'post',
})

startb490f81478ef7a315f4fc2103220cc81.form = startb490f81478ef7a315f4fc2103220cc81Form
/**
* @see \App\Http\Controllers\Api\InterviewController::start
* @see app/Http/Controllers/Api/InterviewController.php:34
* @route '/api/admin/users/{trainingUser}/interview/start'
*/
const start9610a7177dfb2f93c4debc102a868a6b = (args: { trainingUser: string | number } | [trainingUser: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: start9610a7177dfb2f93c4debc102a868a6b.url(args, options),
    method: 'post',
})

start9610a7177dfb2f93c4debc102a868a6b.definition = {
    methods: ["post"],
    url: '/api/admin/users/{trainingUser}/interview/start',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\InterviewController::start
* @see app/Http/Controllers/Api/InterviewController.php:34
* @route '/api/admin/users/{trainingUser}/interview/start'
*/
start9610a7177dfb2f93c4debc102a868a6b.url = (args: { trainingUser: string | number } | [trainingUser: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { trainingUser: args }
    }

    if (Array.isArray(args)) {
        args = {
            trainingUser: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        trainingUser: args.trainingUser,
    }

    return start9610a7177dfb2f93c4debc102a868a6b.definition.url
            .replace('{trainingUser}', parsedArgs.trainingUser.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\InterviewController::start
* @see app/Http/Controllers/Api/InterviewController.php:34
* @route '/api/admin/users/{trainingUser}/interview/start'
*/
start9610a7177dfb2f93c4debc102a868a6b.post = (args: { trainingUser: string | number } | [trainingUser: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: start9610a7177dfb2f93c4debc102a868a6b.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\InterviewController::start
* @see app/Http/Controllers/Api/InterviewController.php:34
* @route '/api/admin/users/{trainingUser}/interview/start'
*/
const start9610a7177dfb2f93c4debc102a868a6bForm = (args: { trainingUser: string | number } | [trainingUser: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: start9610a7177dfb2f93c4debc102a868a6b.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\InterviewController::start
* @see app/Http/Controllers/Api/InterviewController.php:34
* @route '/api/admin/users/{trainingUser}/interview/start'
*/
start9610a7177dfb2f93c4debc102a868a6bForm.post = (args: { trainingUser: string | number } | [trainingUser: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: start9610a7177dfb2f93c4debc102a868a6b.url(args, options),
    method: 'post',
})

start9610a7177dfb2f93c4debc102a868a6b.form = start9610a7177dfb2f93c4debc102a868a6bForm

/**
* Multiple routes resolve to \App\Http\Controllers\Api\InterviewController::start, so this export is a
* dictionary keyed by URI rather than a callable. Call a specific route with `start['<uri>'](...)`,
* or import the route by name from your generated `routes/` directory.
*/
export const start = {
    '/api/mobile/interview/start': startf5970acbe8834009f8a0ca70bb23be0f,
    '/api/interview/start': startb490f81478ef7a315f4fc2103220cc81,
    '/api/admin/users/{trainingUser}/interview/start': start9610a7177dfb2f93c4debc102a868a6b,
}

/**
* @see \App\Http\Controllers\Api\InterviewController::answer
* @see app/Http/Controllers/Api/InterviewController.php:183
* @route '/api/mobile/interview/answer'
*/
const answerf3ea454d97d71052e01dc9c98b81e385 = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: answerf3ea454d97d71052e01dc9c98b81e385.url(options),
    method: 'post',
})

answerf3ea454d97d71052e01dc9c98b81e385.definition = {
    methods: ["post"],
    url: '/api/mobile/interview/answer',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\InterviewController::answer
* @see app/Http/Controllers/Api/InterviewController.php:183
* @route '/api/mobile/interview/answer'
*/
answerf3ea454d97d71052e01dc9c98b81e385.url = (options?: RouteQueryOptions) => {
    return answerf3ea454d97d71052e01dc9c98b81e385.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\InterviewController::answer
* @see app/Http/Controllers/Api/InterviewController.php:183
* @route '/api/mobile/interview/answer'
*/
answerf3ea454d97d71052e01dc9c98b81e385.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: answerf3ea454d97d71052e01dc9c98b81e385.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\InterviewController::answer
* @see app/Http/Controllers/Api/InterviewController.php:183
* @route '/api/mobile/interview/answer'
*/
const answerf3ea454d97d71052e01dc9c98b81e385Form = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: answerf3ea454d97d71052e01dc9c98b81e385.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\InterviewController::answer
* @see app/Http/Controllers/Api/InterviewController.php:183
* @route '/api/mobile/interview/answer'
*/
answerf3ea454d97d71052e01dc9c98b81e385Form.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: answerf3ea454d97d71052e01dc9c98b81e385.url(options),
    method: 'post',
})

answerf3ea454d97d71052e01dc9c98b81e385.form = answerf3ea454d97d71052e01dc9c98b81e385Form
/**
* @see \App\Http\Controllers\Api\InterviewController::answer
* @see app/Http/Controllers/Api/InterviewController.php:183
* @route '/api/interview/answer'
*/
const answer0252a5a52bebfbfbbf85a88cf23e0e8a = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: answer0252a5a52bebfbfbbf85a88cf23e0e8a.url(options),
    method: 'post',
})

answer0252a5a52bebfbfbbf85a88cf23e0e8a.definition = {
    methods: ["post"],
    url: '/api/interview/answer',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\InterviewController::answer
* @see app/Http/Controllers/Api/InterviewController.php:183
* @route '/api/interview/answer'
*/
answer0252a5a52bebfbfbbf85a88cf23e0e8a.url = (options?: RouteQueryOptions) => {
    return answer0252a5a52bebfbfbbf85a88cf23e0e8a.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\InterviewController::answer
* @see app/Http/Controllers/Api/InterviewController.php:183
* @route '/api/interview/answer'
*/
answer0252a5a52bebfbfbbf85a88cf23e0e8a.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: answer0252a5a52bebfbfbbf85a88cf23e0e8a.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\InterviewController::answer
* @see app/Http/Controllers/Api/InterviewController.php:183
* @route '/api/interview/answer'
*/
const answer0252a5a52bebfbfbbf85a88cf23e0e8aForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: answer0252a5a52bebfbfbbf85a88cf23e0e8a.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\InterviewController::answer
* @see app/Http/Controllers/Api/InterviewController.php:183
* @route '/api/interview/answer'
*/
answer0252a5a52bebfbfbbf85a88cf23e0e8aForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: answer0252a5a52bebfbfbbf85a88cf23e0e8a.url(options),
    method: 'post',
})

answer0252a5a52bebfbfbbf85a88cf23e0e8a.form = answer0252a5a52bebfbfbbf85a88cf23e0e8aForm
/**
* @see \App\Http\Controllers\Api\InterviewController::answer
* @see app/Http/Controllers/Api/InterviewController.php:183
* @route '/api/admin/users/{trainingUser}/interview/answer'
*/
const answerc47ea7480a59dc82cbed96e18d4e2daa = (args: { trainingUser: string | number } | [trainingUser: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: answerc47ea7480a59dc82cbed96e18d4e2daa.url(args, options),
    method: 'post',
})

answerc47ea7480a59dc82cbed96e18d4e2daa.definition = {
    methods: ["post"],
    url: '/api/admin/users/{trainingUser}/interview/answer',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\InterviewController::answer
* @see app/Http/Controllers/Api/InterviewController.php:183
* @route '/api/admin/users/{trainingUser}/interview/answer'
*/
answerc47ea7480a59dc82cbed96e18d4e2daa.url = (args: { trainingUser: string | number } | [trainingUser: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { trainingUser: args }
    }

    if (Array.isArray(args)) {
        args = {
            trainingUser: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        trainingUser: args.trainingUser,
    }

    return answerc47ea7480a59dc82cbed96e18d4e2daa.definition.url
            .replace('{trainingUser}', parsedArgs.trainingUser.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\InterviewController::answer
* @see app/Http/Controllers/Api/InterviewController.php:183
* @route '/api/admin/users/{trainingUser}/interview/answer'
*/
answerc47ea7480a59dc82cbed96e18d4e2daa.post = (args: { trainingUser: string | number } | [trainingUser: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: answerc47ea7480a59dc82cbed96e18d4e2daa.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\InterviewController::answer
* @see app/Http/Controllers/Api/InterviewController.php:183
* @route '/api/admin/users/{trainingUser}/interview/answer'
*/
const answerc47ea7480a59dc82cbed96e18d4e2daaForm = (args: { trainingUser: string | number } | [trainingUser: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: answerc47ea7480a59dc82cbed96e18d4e2daa.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\InterviewController::answer
* @see app/Http/Controllers/Api/InterviewController.php:183
* @route '/api/admin/users/{trainingUser}/interview/answer'
*/
answerc47ea7480a59dc82cbed96e18d4e2daaForm.post = (args: { trainingUser: string | number } | [trainingUser: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: answerc47ea7480a59dc82cbed96e18d4e2daa.url(args, options),
    method: 'post',
})

answerc47ea7480a59dc82cbed96e18d4e2daa.form = answerc47ea7480a59dc82cbed96e18d4e2daaForm

/**
* Multiple routes resolve to \App\Http\Controllers\Api\InterviewController::answer, so this export is a
* dictionary keyed by URI rather than a callable. Call a specific route with `answer['<uri>'](...)`,
* or import the route by name from your generated `routes/` directory.
*/
export const answer = {
    '/api/mobile/interview/answer': answerf3ea454d97d71052e01dc9c98b81e385,
    '/api/interview/answer': answer0252a5a52bebfbfbbf85a88cf23e0e8a,
    '/api/admin/users/{trainingUser}/interview/answer': answerc47ea7480a59dc82cbed96e18d4e2daa,
}

/**
* @see \App\Http\Controllers\Api\InterviewController::updateTrainingData
* @see app/Http/Controllers/Api/InterviewController.php:346
* @route '/api/mobile/interview/training-data'
*/
const updateTrainingData18a69a8043530b98f8794632b398bdc4 = (options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: updateTrainingData18a69a8043530b98f8794632b398bdc4.url(options),
    method: 'put',
})

updateTrainingData18a69a8043530b98f8794632b398bdc4.definition = {
    methods: ["put"],
    url: '/api/mobile/interview/training-data',
} satisfies RouteDefinition<["put"]>

/**
* @see \App\Http\Controllers\Api\InterviewController::updateTrainingData
* @see app/Http/Controllers/Api/InterviewController.php:346
* @route '/api/mobile/interview/training-data'
*/
updateTrainingData18a69a8043530b98f8794632b398bdc4.url = (options?: RouteQueryOptions) => {
    return updateTrainingData18a69a8043530b98f8794632b398bdc4.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\InterviewController::updateTrainingData
* @see app/Http/Controllers/Api/InterviewController.php:346
* @route '/api/mobile/interview/training-data'
*/
updateTrainingData18a69a8043530b98f8794632b398bdc4.put = (options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: updateTrainingData18a69a8043530b98f8794632b398bdc4.url(options),
    method: 'put',
})

/**
* @see \App\Http\Controllers\Api\InterviewController::updateTrainingData
* @see app/Http/Controllers/Api/InterviewController.php:346
* @route '/api/mobile/interview/training-data'
*/
const updateTrainingData18a69a8043530b98f8794632b398bdc4Form = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: updateTrainingData18a69a8043530b98f8794632b398bdc4.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\InterviewController::updateTrainingData
* @see app/Http/Controllers/Api/InterviewController.php:346
* @route '/api/mobile/interview/training-data'
*/
updateTrainingData18a69a8043530b98f8794632b398bdc4Form.put = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: updateTrainingData18a69a8043530b98f8794632b398bdc4.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

updateTrainingData18a69a8043530b98f8794632b398bdc4.form = updateTrainingData18a69a8043530b98f8794632b398bdc4Form
/**
* @see \App\Http\Controllers\Api\InterviewController::updateTrainingData
* @see app/Http/Controllers/Api/InterviewController.php:346
* @route '/api/interview/training-data'
*/
const updateTrainingDatafecf77f47c2fa12a163fd3c11c4a9c59 = (options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: updateTrainingDatafecf77f47c2fa12a163fd3c11c4a9c59.url(options),
    method: 'put',
})

updateTrainingDatafecf77f47c2fa12a163fd3c11c4a9c59.definition = {
    methods: ["put"],
    url: '/api/interview/training-data',
} satisfies RouteDefinition<["put"]>

/**
* @see \App\Http\Controllers\Api\InterviewController::updateTrainingData
* @see app/Http/Controllers/Api/InterviewController.php:346
* @route '/api/interview/training-data'
*/
updateTrainingDatafecf77f47c2fa12a163fd3c11c4a9c59.url = (options?: RouteQueryOptions) => {
    return updateTrainingDatafecf77f47c2fa12a163fd3c11c4a9c59.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\InterviewController::updateTrainingData
* @see app/Http/Controllers/Api/InterviewController.php:346
* @route '/api/interview/training-data'
*/
updateTrainingDatafecf77f47c2fa12a163fd3c11c4a9c59.put = (options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: updateTrainingDatafecf77f47c2fa12a163fd3c11c4a9c59.url(options),
    method: 'put',
})

/**
* @see \App\Http\Controllers\Api\InterviewController::updateTrainingData
* @see app/Http/Controllers/Api/InterviewController.php:346
* @route '/api/interview/training-data'
*/
const updateTrainingDatafecf77f47c2fa12a163fd3c11c4a9c59Form = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: updateTrainingDatafecf77f47c2fa12a163fd3c11c4a9c59.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\InterviewController::updateTrainingData
* @see app/Http/Controllers/Api/InterviewController.php:346
* @route '/api/interview/training-data'
*/
updateTrainingDatafecf77f47c2fa12a163fd3c11c4a9c59Form.put = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: updateTrainingDatafecf77f47c2fa12a163fd3c11c4a9c59.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

updateTrainingDatafecf77f47c2fa12a163fd3c11c4a9c59.form = updateTrainingDatafecf77f47c2fa12a163fd3c11c4a9c59Form
/**
* @see \App\Http\Controllers\Api\InterviewController::updateTrainingData
* @see app/Http/Controllers/Api/InterviewController.php:346
* @route '/api/admin/users/{trainingUser}/interview/training-data'
*/
const updateTrainingData8a4660f04de5e1f59880785bca2e391f = (args: { trainingUser: string | number } | [trainingUser: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: updateTrainingData8a4660f04de5e1f59880785bca2e391f.url(args, options),
    method: 'put',
})

updateTrainingData8a4660f04de5e1f59880785bca2e391f.definition = {
    methods: ["put"],
    url: '/api/admin/users/{trainingUser}/interview/training-data',
} satisfies RouteDefinition<["put"]>

/**
* @see \App\Http\Controllers\Api\InterviewController::updateTrainingData
* @see app/Http/Controllers/Api/InterviewController.php:346
* @route '/api/admin/users/{trainingUser}/interview/training-data'
*/
updateTrainingData8a4660f04de5e1f59880785bca2e391f.url = (args: { trainingUser: string | number } | [trainingUser: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { trainingUser: args }
    }

    if (Array.isArray(args)) {
        args = {
            trainingUser: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        trainingUser: args.trainingUser,
    }

    return updateTrainingData8a4660f04de5e1f59880785bca2e391f.definition.url
            .replace('{trainingUser}', parsedArgs.trainingUser.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\InterviewController::updateTrainingData
* @see app/Http/Controllers/Api/InterviewController.php:346
* @route '/api/admin/users/{trainingUser}/interview/training-data'
*/
updateTrainingData8a4660f04de5e1f59880785bca2e391f.put = (args: { trainingUser: string | number } | [trainingUser: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: updateTrainingData8a4660f04de5e1f59880785bca2e391f.url(args, options),
    method: 'put',
})

/**
* @see \App\Http\Controllers\Api\InterviewController::updateTrainingData
* @see app/Http/Controllers/Api/InterviewController.php:346
* @route '/api/admin/users/{trainingUser}/interview/training-data'
*/
const updateTrainingData8a4660f04de5e1f59880785bca2e391fForm = (args: { trainingUser: string | number } | [trainingUser: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: updateTrainingData8a4660f04de5e1f59880785bca2e391f.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\InterviewController::updateTrainingData
* @see app/Http/Controllers/Api/InterviewController.php:346
* @route '/api/admin/users/{trainingUser}/interview/training-data'
*/
updateTrainingData8a4660f04de5e1f59880785bca2e391fForm.put = (args: { trainingUser: string | number } | [trainingUser: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: updateTrainingData8a4660f04de5e1f59880785bca2e391f.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

updateTrainingData8a4660f04de5e1f59880785bca2e391f.form = updateTrainingData8a4660f04de5e1f59880785bca2e391fForm

/**
* Multiple routes resolve to \App\Http\Controllers\Api\InterviewController::updateTrainingData, so this export is a
* dictionary keyed by URI rather than a callable. Call a specific route with `updateTrainingData['<uri>'](...)`,
* or import the route by name from your generated `routes/` directory.
*/
export const updateTrainingData = {
    '/api/mobile/interview/training-data': updateTrainingData18a69a8043530b98f8794632b398bdc4,
    '/api/interview/training-data': updateTrainingDatafecf77f47c2fa12a163fd3c11c4a9c59,
    '/api/admin/users/{trainingUser}/interview/training-data': updateTrainingData8a4660f04de5e1f59880785bca2e391f,
}

/**
* @see \App\Http\Controllers\Api\InterviewController::updateAnswer
* @see app/Http/Controllers/Api/InterviewController.php:318
* @route '/api/mobile/interview/answer/{index}'
*/
const updateAnswer71cb835b9da02cefdde9723b0952f3c6 = (args: { index: string | number } | [index: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: updateAnswer71cb835b9da02cefdde9723b0952f3c6.url(args, options),
    method: 'put',
})

updateAnswer71cb835b9da02cefdde9723b0952f3c6.definition = {
    methods: ["put"],
    url: '/api/mobile/interview/answer/{index}',
} satisfies RouteDefinition<["put"]>

/**
* @see \App\Http\Controllers\Api\InterviewController::updateAnswer
* @see app/Http/Controllers/Api/InterviewController.php:318
* @route '/api/mobile/interview/answer/{index}'
*/
updateAnswer71cb835b9da02cefdde9723b0952f3c6.url = (args: { index: string | number } | [index: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { index: args }
    }

    if (Array.isArray(args)) {
        args = {
            index: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        index: args.index,
    }

    return updateAnswer71cb835b9da02cefdde9723b0952f3c6.definition.url
            .replace('{index}', parsedArgs.index.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\InterviewController::updateAnswer
* @see app/Http/Controllers/Api/InterviewController.php:318
* @route '/api/mobile/interview/answer/{index}'
*/
updateAnswer71cb835b9da02cefdde9723b0952f3c6.put = (args: { index: string | number } | [index: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: updateAnswer71cb835b9da02cefdde9723b0952f3c6.url(args, options),
    method: 'put',
})

/**
* @see \App\Http\Controllers\Api\InterviewController::updateAnswer
* @see app/Http/Controllers/Api/InterviewController.php:318
* @route '/api/mobile/interview/answer/{index}'
*/
const updateAnswer71cb835b9da02cefdde9723b0952f3c6Form = (args: { index: string | number } | [index: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: updateAnswer71cb835b9da02cefdde9723b0952f3c6.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\InterviewController::updateAnswer
* @see app/Http/Controllers/Api/InterviewController.php:318
* @route '/api/mobile/interview/answer/{index}'
*/
updateAnswer71cb835b9da02cefdde9723b0952f3c6Form.put = (args: { index: string | number } | [index: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: updateAnswer71cb835b9da02cefdde9723b0952f3c6.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

updateAnswer71cb835b9da02cefdde9723b0952f3c6.form = updateAnswer71cb835b9da02cefdde9723b0952f3c6Form
/**
* @see \App\Http\Controllers\Api\InterviewController::updateAnswer
* @see app/Http/Controllers/Api/InterviewController.php:318
* @route '/api/interview/answer/{index}'
*/
const updateAnswer4eab1bb8080c9ac6daffa22025bfd368 = (args: { index: string | number } | [index: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: updateAnswer4eab1bb8080c9ac6daffa22025bfd368.url(args, options),
    method: 'put',
})

updateAnswer4eab1bb8080c9ac6daffa22025bfd368.definition = {
    methods: ["put"],
    url: '/api/interview/answer/{index}',
} satisfies RouteDefinition<["put"]>

/**
* @see \App\Http\Controllers\Api\InterviewController::updateAnswer
* @see app/Http/Controllers/Api/InterviewController.php:318
* @route '/api/interview/answer/{index}'
*/
updateAnswer4eab1bb8080c9ac6daffa22025bfd368.url = (args: { index: string | number } | [index: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { index: args }
    }

    if (Array.isArray(args)) {
        args = {
            index: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        index: args.index,
    }

    return updateAnswer4eab1bb8080c9ac6daffa22025bfd368.definition.url
            .replace('{index}', parsedArgs.index.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\InterviewController::updateAnswer
* @see app/Http/Controllers/Api/InterviewController.php:318
* @route '/api/interview/answer/{index}'
*/
updateAnswer4eab1bb8080c9ac6daffa22025bfd368.put = (args: { index: string | number } | [index: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: updateAnswer4eab1bb8080c9ac6daffa22025bfd368.url(args, options),
    method: 'put',
})

/**
* @see \App\Http\Controllers\Api\InterviewController::updateAnswer
* @see app/Http/Controllers/Api/InterviewController.php:318
* @route '/api/interview/answer/{index}'
*/
const updateAnswer4eab1bb8080c9ac6daffa22025bfd368Form = (args: { index: string | number } | [index: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: updateAnswer4eab1bb8080c9ac6daffa22025bfd368.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\InterviewController::updateAnswer
* @see app/Http/Controllers/Api/InterviewController.php:318
* @route '/api/interview/answer/{index}'
*/
updateAnswer4eab1bb8080c9ac6daffa22025bfd368Form.put = (args: { index: string | number } | [index: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: updateAnswer4eab1bb8080c9ac6daffa22025bfd368.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

updateAnswer4eab1bb8080c9ac6daffa22025bfd368.form = updateAnswer4eab1bb8080c9ac6daffa22025bfd368Form
/**
* @see \App\Http\Controllers\Api\InterviewController::updateAnswer
* @see app/Http/Controllers/Api/InterviewController.php:318
* @route '/api/admin/users/{trainingUser}/interview/answer/{index}'
*/
const updateAnswer2045297b7327a475bc366e8705457cc9 = (args: { trainingUser: string | number, index: string | number } | [trainingUser: string | number, index: string | number ], options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: updateAnswer2045297b7327a475bc366e8705457cc9.url(args, options),
    method: 'put',
})

updateAnswer2045297b7327a475bc366e8705457cc9.definition = {
    methods: ["put"],
    url: '/api/admin/users/{trainingUser}/interview/answer/{index}',
} satisfies RouteDefinition<["put"]>

/**
* @see \App\Http\Controllers\Api\InterviewController::updateAnswer
* @see app/Http/Controllers/Api/InterviewController.php:318
* @route '/api/admin/users/{trainingUser}/interview/answer/{index}'
*/
updateAnswer2045297b7327a475bc366e8705457cc9.url = (args: { trainingUser: string | number, index: string | number } | [trainingUser: string | number, index: string | number ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            trainingUser: args[0],
            index: args[1],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        trainingUser: args.trainingUser,
        index: args.index,
    }

    return updateAnswer2045297b7327a475bc366e8705457cc9.definition.url
            .replace('{trainingUser}', parsedArgs.trainingUser.toString())
            .replace('{index}', parsedArgs.index.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\InterviewController::updateAnswer
* @see app/Http/Controllers/Api/InterviewController.php:318
* @route '/api/admin/users/{trainingUser}/interview/answer/{index}'
*/
updateAnswer2045297b7327a475bc366e8705457cc9.put = (args: { trainingUser: string | number, index: string | number } | [trainingUser: string | number, index: string | number ], options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: updateAnswer2045297b7327a475bc366e8705457cc9.url(args, options),
    method: 'put',
})

/**
* @see \App\Http\Controllers\Api\InterviewController::updateAnswer
* @see app/Http/Controllers/Api/InterviewController.php:318
* @route '/api/admin/users/{trainingUser}/interview/answer/{index}'
*/
const updateAnswer2045297b7327a475bc366e8705457cc9Form = (args: { trainingUser: string | number, index: string | number } | [trainingUser: string | number, index: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: updateAnswer2045297b7327a475bc366e8705457cc9.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\InterviewController::updateAnswer
* @see app/Http/Controllers/Api/InterviewController.php:318
* @route '/api/admin/users/{trainingUser}/interview/answer/{index}'
*/
updateAnswer2045297b7327a475bc366e8705457cc9Form.put = (args: { trainingUser: string | number, index: string | number } | [trainingUser: string | number, index: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: updateAnswer2045297b7327a475bc366e8705457cc9.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

updateAnswer2045297b7327a475bc366e8705457cc9.form = updateAnswer2045297b7327a475bc366e8705457cc9Form

/**
* Multiple routes resolve to \App\Http\Controllers\Api\InterviewController::updateAnswer, so this export is a
* dictionary keyed by URI rather than a callable. Call a specific route with `updateAnswer['<uri>'](...)`,
* or import the route by name from your generated `routes/` directory.
*/
export const updateAnswer = {
    '/api/mobile/interview/answer/{index}': updateAnswer71cb835b9da02cefdde9723b0952f3c6,
    '/api/interview/answer/{index}': updateAnswer4eab1bb8080c9ac6daffa22025bfd368,
    '/api/admin/users/{trainingUser}/interview/answer/{index}': updateAnswer2045297b7327a475bc366e8705457cc9,
}

const InterviewController = { show, start, answer, updateTrainingData, updateAnswer }

export default InterviewController