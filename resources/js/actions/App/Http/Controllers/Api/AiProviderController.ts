import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Api\AiProviderController::show
* @see app/Http/Controllers/Api/AiProviderController.php:22
* @route '/api/mobile/v1/ai-provider'
*/
const show4d26fbd168701975f396cf8c85e6adac = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show4d26fbd168701975f396cf8c85e6adac.url(options),
    method: 'get',
})

show4d26fbd168701975f396cf8c85e6adac.definition = {
    methods: ["get","head"],
    url: '/api/mobile/v1/ai-provider',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Api\AiProviderController::show
* @see app/Http/Controllers/Api/AiProviderController.php:22
* @route '/api/mobile/v1/ai-provider'
*/
show4d26fbd168701975f396cf8c85e6adac.url = (options?: RouteQueryOptions) => {
    return show4d26fbd168701975f396cf8c85e6adac.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\AiProviderController::show
* @see app/Http/Controllers/Api/AiProviderController.php:22
* @route '/api/mobile/v1/ai-provider'
*/
show4d26fbd168701975f396cf8c85e6adac.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show4d26fbd168701975f396cf8c85e6adac.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\AiProviderController::show
* @see app/Http/Controllers/Api/AiProviderController.php:22
* @route '/api/mobile/v1/ai-provider'
*/
show4d26fbd168701975f396cf8c85e6adac.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: show4d26fbd168701975f396cf8c85e6adac.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Api\AiProviderController::show
* @see app/Http/Controllers/Api/AiProviderController.php:22
* @route '/api/mobile/v1/ai-provider'
*/
const show4d26fbd168701975f396cf8c85e6adacForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show4d26fbd168701975f396cf8c85e6adac.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\AiProviderController::show
* @see app/Http/Controllers/Api/AiProviderController.php:22
* @route '/api/mobile/v1/ai-provider'
*/
show4d26fbd168701975f396cf8c85e6adacForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show4d26fbd168701975f396cf8c85e6adac.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\AiProviderController::show
* @see app/Http/Controllers/Api/AiProviderController.php:22
* @route '/api/mobile/v1/ai-provider'
*/
show4d26fbd168701975f396cf8c85e6adacForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show4d26fbd168701975f396cf8c85e6adac.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

show4d26fbd168701975f396cf8c85e6adac.form = show4d26fbd168701975f396cf8c85e6adacForm
/**
* @see \App\Http\Controllers\Api\AiProviderController::show
* @see app/Http/Controllers/Api/AiProviderController.php:22
* @route '/api/v1/ai-provider'
*/
const show799c97aca6c343dca7b9e665dea5c105 = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show799c97aca6c343dca7b9e665dea5c105.url(options),
    method: 'get',
})

show799c97aca6c343dca7b9e665dea5c105.definition = {
    methods: ["get","head"],
    url: '/api/v1/ai-provider',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Api\AiProviderController::show
* @see app/Http/Controllers/Api/AiProviderController.php:22
* @route '/api/v1/ai-provider'
*/
show799c97aca6c343dca7b9e665dea5c105.url = (options?: RouteQueryOptions) => {
    return show799c97aca6c343dca7b9e665dea5c105.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\AiProviderController::show
* @see app/Http/Controllers/Api/AiProviderController.php:22
* @route '/api/v1/ai-provider'
*/
show799c97aca6c343dca7b9e665dea5c105.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show799c97aca6c343dca7b9e665dea5c105.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\AiProviderController::show
* @see app/Http/Controllers/Api/AiProviderController.php:22
* @route '/api/v1/ai-provider'
*/
show799c97aca6c343dca7b9e665dea5c105.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: show799c97aca6c343dca7b9e665dea5c105.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Api\AiProviderController::show
* @see app/Http/Controllers/Api/AiProviderController.php:22
* @route '/api/v1/ai-provider'
*/
const show799c97aca6c343dca7b9e665dea5c105Form = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show799c97aca6c343dca7b9e665dea5c105.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\AiProviderController::show
* @see app/Http/Controllers/Api/AiProviderController.php:22
* @route '/api/v1/ai-provider'
*/
show799c97aca6c343dca7b9e665dea5c105Form.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show799c97aca6c343dca7b9e665dea5c105.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\AiProviderController::show
* @see app/Http/Controllers/Api/AiProviderController.php:22
* @route '/api/v1/ai-provider'
*/
show799c97aca6c343dca7b9e665dea5c105Form.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show799c97aca6c343dca7b9e665dea5c105.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

show799c97aca6c343dca7b9e665dea5c105.form = show799c97aca6c343dca7b9e665dea5c105Form

/**
* Multiple routes resolve to \App\Http\Controllers\Api\AiProviderController::show, so this export is a
* dictionary keyed by URI rather than a callable. Call a specific route with `show['<uri>'](...)`,
* or import the route by name from your generated `routes/` directory.
*/
export const show = {
    '/api/mobile/v1/ai-provider': show4d26fbd168701975f396cf8c85e6adac,
    '/api/v1/ai-provider': show799c97aca6c343dca7b9e665dea5c105,
}

/**
* @see \App\Http\Controllers\Api\AiProviderController::update
* @see app/Http/Controllers/Api/AiProviderController.php:29
* @route '/api/mobile/v1/ai-provider'
*/
const update4d26fbd168701975f396cf8c85e6adac = (options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: update4d26fbd168701975f396cf8c85e6adac.url(options),
    method: 'put',
})

update4d26fbd168701975f396cf8c85e6adac.definition = {
    methods: ["put"],
    url: '/api/mobile/v1/ai-provider',
} satisfies RouteDefinition<["put"]>

/**
* @see \App\Http\Controllers\Api\AiProviderController::update
* @see app/Http/Controllers/Api/AiProviderController.php:29
* @route '/api/mobile/v1/ai-provider'
*/
update4d26fbd168701975f396cf8c85e6adac.url = (options?: RouteQueryOptions) => {
    return update4d26fbd168701975f396cf8c85e6adac.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\AiProviderController::update
* @see app/Http/Controllers/Api/AiProviderController.php:29
* @route '/api/mobile/v1/ai-provider'
*/
update4d26fbd168701975f396cf8c85e6adac.put = (options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: update4d26fbd168701975f396cf8c85e6adac.url(options),
    method: 'put',
})

/**
* @see \App\Http\Controllers\Api\AiProviderController::update
* @see app/Http/Controllers/Api/AiProviderController.php:29
* @route '/api/mobile/v1/ai-provider'
*/
const update4d26fbd168701975f396cf8c85e6adacForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: update4d26fbd168701975f396cf8c85e6adac.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\AiProviderController::update
* @see app/Http/Controllers/Api/AiProviderController.php:29
* @route '/api/mobile/v1/ai-provider'
*/
update4d26fbd168701975f396cf8c85e6adacForm.put = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: update4d26fbd168701975f396cf8c85e6adac.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

update4d26fbd168701975f396cf8c85e6adac.form = update4d26fbd168701975f396cf8c85e6adacForm
/**
* @see \App\Http\Controllers\Api\AiProviderController::update
* @see app/Http/Controllers/Api/AiProviderController.php:29
* @route '/api/v1/ai-provider'
*/
const update799c97aca6c343dca7b9e665dea5c105 = (options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: update799c97aca6c343dca7b9e665dea5c105.url(options),
    method: 'put',
})

update799c97aca6c343dca7b9e665dea5c105.definition = {
    methods: ["put"],
    url: '/api/v1/ai-provider',
} satisfies RouteDefinition<["put"]>

/**
* @see \App\Http\Controllers\Api\AiProviderController::update
* @see app/Http/Controllers/Api/AiProviderController.php:29
* @route '/api/v1/ai-provider'
*/
update799c97aca6c343dca7b9e665dea5c105.url = (options?: RouteQueryOptions) => {
    return update799c97aca6c343dca7b9e665dea5c105.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\AiProviderController::update
* @see app/Http/Controllers/Api/AiProviderController.php:29
* @route '/api/v1/ai-provider'
*/
update799c97aca6c343dca7b9e665dea5c105.put = (options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: update799c97aca6c343dca7b9e665dea5c105.url(options),
    method: 'put',
})

/**
* @see \App\Http\Controllers\Api\AiProviderController::update
* @see app/Http/Controllers/Api/AiProviderController.php:29
* @route '/api/v1/ai-provider'
*/
const update799c97aca6c343dca7b9e665dea5c105Form = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: update799c97aca6c343dca7b9e665dea5c105.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\AiProviderController::update
* @see app/Http/Controllers/Api/AiProviderController.php:29
* @route '/api/v1/ai-provider'
*/
update799c97aca6c343dca7b9e665dea5c105Form.put = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: update799c97aca6c343dca7b9e665dea5c105.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

update799c97aca6c343dca7b9e665dea5c105.form = update799c97aca6c343dca7b9e665dea5c105Form

/**
* Multiple routes resolve to \App\Http\Controllers\Api\AiProviderController::update, so this export is a
* dictionary keyed by URI rather than a callable. Call a specific route with `update['<uri>'](...)`,
* or import the route by name from your generated `routes/` directory.
*/
export const update = {
    '/api/mobile/v1/ai-provider': update4d26fbd168701975f396cf8c85e6adac,
    '/api/v1/ai-provider': update799c97aca6c343dca7b9e665dea5c105,
}

/**
* @see \App\Http\Controllers\Api\AiProviderController::test
* @see app/Http/Controllers/Api/AiProviderController.php:105
* @route '/api/mobile/v1/ai-provider/test'
*/
const testc8ab82724be6229f357f6608d7b35e1e = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: testc8ab82724be6229f357f6608d7b35e1e.url(options),
    method: 'post',
})

testc8ab82724be6229f357f6608d7b35e1e.definition = {
    methods: ["post"],
    url: '/api/mobile/v1/ai-provider/test',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\AiProviderController::test
* @see app/Http/Controllers/Api/AiProviderController.php:105
* @route '/api/mobile/v1/ai-provider/test'
*/
testc8ab82724be6229f357f6608d7b35e1e.url = (options?: RouteQueryOptions) => {
    return testc8ab82724be6229f357f6608d7b35e1e.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\AiProviderController::test
* @see app/Http/Controllers/Api/AiProviderController.php:105
* @route '/api/mobile/v1/ai-provider/test'
*/
testc8ab82724be6229f357f6608d7b35e1e.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: testc8ab82724be6229f357f6608d7b35e1e.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\AiProviderController::test
* @see app/Http/Controllers/Api/AiProviderController.php:105
* @route '/api/mobile/v1/ai-provider/test'
*/
const testc8ab82724be6229f357f6608d7b35e1eForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: testc8ab82724be6229f357f6608d7b35e1e.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\AiProviderController::test
* @see app/Http/Controllers/Api/AiProviderController.php:105
* @route '/api/mobile/v1/ai-provider/test'
*/
testc8ab82724be6229f357f6608d7b35e1eForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: testc8ab82724be6229f357f6608d7b35e1e.url(options),
    method: 'post',
})

testc8ab82724be6229f357f6608d7b35e1e.form = testc8ab82724be6229f357f6608d7b35e1eForm
/**
* @see \App\Http\Controllers\Api\AiProviderController::test
* @see app/Http/Controllers/Api/AiProviderController.php:105
* @route '/api/v1/ai-provider/test'
*/
const testfa1ec97f19e3731fed8569552eaeb210 = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: testfa1ec97f19e3731fed8569552eaeb210.url(options),
    method: 'post',
})

testfa1ec97f19e3731fed8569552eaeb210.definition = {
    methods: ["post"],
    url: '/api/v1/ai-provider/test',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\AiProviderController::test
* @see app/Http/Controllers/Api/AiProviderController.php:105
* @route '/api/v1/ai-provider/test'
*/
testfa1ec97f19e3731fed8569552eaeb210.url = (options?: RouteQueryOptions) => {
    return testfa1ec97f19e3731fed8569552eaeb210.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\AiProviderController::test
* @see app/Http/Controllers/Api/AiProviderController.php:105
* @route '/api/v1/ai-provider/test'
*/
testfa1ec97f19e3731fed8569552eaeb210.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: testfa1ec97f19e3731fed8569552eaeb210.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\AiProviderController::test
* @see app/Http/Controllers/Api/AiProviderController.php:105
* @route '/api/v1/ai-provider/test'
*/
const testfa1ec97f19e3731fed8569552eaeb210Form = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: testfa1ec97f19e3731fed8569552eaeb210.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\AiProviderController::test
* @see app/Http/Controllers/Api/AiProviderController.php:105
* @route '/api/v1/ai-provider/test'
*/
testfa1ec97f19e3731fed8569552eaeb210Form.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: testfa1ec97f19e3731fed8569552eaeb210.url(options),
    method: 'post',
})

testfa1ec97f19e3731fed8569552eaeb210.form = testfa1ec97f19e3731fed8569552eaeb210Form

/**
* Multiple routes resolve to \App\Http\Controllers\Api\AiProviderController::test, so this export is a
* dictionary keyed by URI rather than a callable. Call a specific route with `test['<uri>'](...)`,
* or import the route by name from your generated `routes/` directory.
*/
export const test = {
    '/api/mobile/v1/ai-provider/test': testc8ab82724be6229f357f6608d7b35e1e,
    '/api/v1/ai-provider/test': testfa1ec97f19e3731fed8569552eaeb210,
}

/**
* @see \App\Http\Controllers\Api\AiProviderController::destroy
* @see app/Http/Controllers/Api/AiProviderController.php:136
* @route '/api/mobile/v1/ai-provider'
*/
const destroy4d26fbd168701975f396cf8c85e6adac = (options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy4d26fbd168701975f396cf8c85e6adac.url(options),
    method: 'delete',
})

destroy4d26fbd168701975f396cf8c85e6adac.definition = {
    methods: ["delete"],
    url: '/api/mobile/v1/ai-provider',
} satisfies RouteDefinition<["delete"]>

/**
* @see \App\Http\Controllers\Api\AiProviderController::destroy
* @see app/Http/Controllers/Api/AiProviderController.php:136
* @route '/api/mobile/v1/ai-provider'
*/
destroy4d26fbd168701975f396cf8c85e6adac.url = (options?: RouteQueryOptions) => {
    return destroy4d26fbd168701975f396cf8c85e6adac.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\AiProviderController::destroy
* @see app/Http/Controllers/Api/AiProviderController.php:136
* @route '/api/mobile/v1/ai-provider'
*/
destroy4d26fbd168701975f396cf8c85e6adac.delete = (options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy4d26fbd168701975f396cf8c85e6adac.url(options),
    method: 'delete',
})

/**
* @see \App\Http\Controllers\Api\AiProviderController::destroy
* @see app/Http/Controllers/Api/AiProviderController.php:136
* @route '/api/mobile/v1/ai-provider'
*/
const destroy4d26fbd168701975f396cf8c85e6adacForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroy4d26fbd168701975f396cf8c85e6adac.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\AiProviderController::destroy
* @see app/Http/Controllers/Api/AiProviderController.php:136
* @route '/api/mobile/v1/ai-provider'
*/
destroy4d26fbd168701975f396cf8c85e6adacForm.delete = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroy4d26fbd168701975f396cf8c85e6adac.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

destroy4d26fbd168701975f396cf8c85e6adac.form = destroy4d26fbd168701975f396cf8c85e6adacForm
/**
* @see \App\Http\Controllers\Api\AiProviderController::destroy
* @see app/Http/Controllers/Api/AiProviderController.php:136
* @route '/api/v1/ai-provider'
*/
const destroy799c97aca6c343dca7b9e665dea5c105 = (options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy799c97aca6c343dca7b9e665dea5c105.url(options),
    method: 'delete',
})

destroy799c97aca6c343dca7b9e665dea5c105.definition = {
    methods: ["delete"],
    url: '/api/v1/ai-provider',
} satisfies RouteDefinition<["delete"]>

/**
* @see \App\Http\Controllers\Api\AiProviderController::destroy
* @see app/Http/Controllers/Api/AiProviderController.php:136
* @route '/api/v1/ai-provider'
*/
destroy799c97aca6c343dca7b9e665dea5c105.url = (options?: RouteQueryOptions) => {
    return destroy799c97aca6c343dca7b9e665dea5c105.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\AiProviderController::destroy
* @see app/Http/Controllers/Api/AiProviderController.php:136
* @route '/api/v1/ai-provider'
*/
destroy799c97aca6c343dca7b9e665dea5c105.delete = (options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy799c97aca6c343dca7b9e665dea5c105.url(options),
    method: 'delete',
})

/**
* @see \App\Http\Controllers\Api\AiProviderController::destroy
* @see app/Http/Controllers/Api/AiProviderController.php:136
* @route '/api/v1/ai-provider'
*/
const destroy799c97aca6c343dca7b9e665dea5c105Form = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroy799c97aca6c343dca7b9e665dea5c105.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\AiProviderController::destroy
* @see app/Http/Controllers/Api/AiProviderController.php:136
* @route '/api/v1/ai-provider'
*/
destroy799c97aca6c343dca7b9e665dea5c105Form.delete = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroy799c97aca6c343dca7b9e665dea5c105.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

destroy799c97aca6c343dca7b9e665dea5c105.form = destroy799c97aca6c343dca7b9e665dea5c105Form

/**
* Multiple routes resolve to \App\Http\Controllers\Api\AiProviderController::destroy, so this export is a
* dictionary keyed by URI rather than a callable. Call a specific route with `destroy['<uri>'](...)`,
* or import the route by name from your generated `routes/` directory.
*/
export const destroy = {
    '/api/mobile/v1/ai-provider': destroy4d26fbd168701975f396cf8c85e6adac,
    '/api/v1/ai-provider': destroy799c97aca6c343dca7b9e665dea5c105,
}

const AiProviderController = { show, update, test, destroy }

export default AiProviderController