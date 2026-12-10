import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Api\BusinessOsController::currentAgent
* @see app/Http/Controllers/Api/BusinessOsController.php:38
* @route '/api/mobile/v1/agent'
*/
const currentAgent0d691f97b5275665637771f91b3075b8 = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: currentAgent0d691f97b5275665637771f91b3075b8.url(options),
    method: 'get',
})

currentAgent0d691f97b5275665637771f91b3075b8.definition = {
    methods: ["get","head"],
    url: '/api/mobile/v1/agent',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Api\BusinessOsController::currentAgent
* @see app/Http/Controllers/Api/BusinessOsController.php:38
* @route '/api/mobile/v1/agent'
*/
currentAgent0d691f97b5275665637771f91b3075b8.url = (options?: RouteQueryOptions) => {
    return currentAgent0d691f97b5275665637771f91b3075b8.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\BusinessOsController::currentAgent
* @see app/Http/Controllers/Api/BusinessOsController.php:38
* @route '/api/mobile/v1/agent'
*/
currentAgent0d691f97b5275665637771f91b3075b8.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: currentAgent0d691f97b5275665637771f91b3075b8.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\BusinessOsController::currentAgent
* @see app/Http/Controllers/Api/BusinessOsController.php:38
* @route '/api/mobile/v1/agent'
*/
currentAgent0d691f97b5275665637771f91b3075b8.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: currentAgent0d691f97b5275665637771f91b3075b8.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Api\BusinessOsController::currentAgent
* @see app/Http/Controllers/Api/BusinessOsController.php:38
* @route '/api/mobile/v1/agent'
*/
const currentAgent0d691f97b5275665637771f91b3075b8Form = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: currentAgent0d691f97b5275665637771f91b3075b8.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\BusinessOsController::currentAgent
* @see app/Http/Controllers/Api/BusinessOsController.php:38
* @route '/api/mobile/v1/agent'
*/
currentAgent0d691f97b5275665637771f91b3075b8Form.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: currentAgent0d691f97b5275665637771f91b3075b8.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\BusinessOsController::currentAgent
* @see app/Http/Controllers/Api/BusinessOsController.php:38
* @route '/api/mobile/v1/agent'
*/
currentAgent0d691f97b5275665637771f91b3075b8Form.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: currentAgent0d691f97b5275665637771f91b3075b8.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

currentAgent0d691f97b5275665637771f91b3075b8.form = currentAgent0d691f97b5275665637771f91b3075b8Form
/**
* @see \App\Http\Controllers\Api\BusinessOsController::currentAgent
* @see app/Http/Controllers/Api/BusinessOsController.php:38
* @route '/api/v1/agent'
*/
const currentAgenta8a456125d420d4edf030b1b2c6f62b0 = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: currentAgenta8a456125d420d4edf030b1b2c6f62b0.url(options),
    method: 'get',
})

currentAgenta8a456125d420d4edf030b1b2c6f62b0.definition = {
    methods: ["get","head"],
    url: '/api/v1/agent',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Api\BusinessOsController::currentAgent
* @see app/Http/Controllers/Api/BusinessOsController.php:38
* @route '/api/v1/agent'
*/
currentAgenta8a456125d420d4edf030b1b2c6f62b0.url = (options?: RouteQueryOptions) => {
    return currentAgenta8a456125d420d4edf030b1b2c6f62b0.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\BusinessOsController::currentAgent
* @see app/Http/Controllers/Api/BusinessOsController.php:38
* @route '/api/v1/agent'
*/
currentAgenta8a456125d420d4edf030b1b2c6f62b0.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: currentAgenta8a456125d420d4edf030b1b2c6f62b0.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\BusinessOsController::currentAgent
* @see app/Http/Controllers/Api/BusinessOsController.php:38
* @route '/api/v1/agent'
*/
currentAgenta8a456125d420d4edf030b1b2c6f62b0.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: currentAgenta8a456125d420d4edf030b1b2c6f62b0.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Api\BusinessOsController::currentAgent
* @see app/Http/Controllers/Api/BusinessOsController.php:38
* @route '/api/v1/agent'
*/
const currentAgenta8a456125d420d4edf030b1b2c6f62b0Form = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: currentAgenta8a456125d420d4edf030b1b2c6f62b0.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\BusinessOsController::currentAgent
* @see app/Http/Controllers/Api/BusinessOsController.php:38
* @route '/api/v1/agent'
*/
currentAgenta8a456125d420d4edf030b1b2c6f62b0Form.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: currentAgenta8a456125d420d4edf030b1b2c6f62b0.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\BusinessOsController::currentAgent
* @see app/Http/Controllers/Api/BusinessOsController.php:38
* @route '/api/v1/agent'
*/
currentAgenta8a456125d420d4edf030b1b2c6f62b0Form.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: currentAgenta8a456125d420d4edf030b1b2c6f62b0.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

currentAgenta8a456125d420d4edf030b1b2c6f62b0.form = currentAgenta8a456125d420d4edf030b1b2c6f62b0Form

/**
* Multiple routes resolve to \App\Http\Controllers\Api\BusinessOsController::currentAgent, so this export is a
* dictionary keyed by URI rather than a callable. Call a specific route with `currentAgent['<uri>'](...)`,
* or import the route by name from your generated `routes/` directory.
*/
export const currentAgent = {
    '/api/mobile/v1/agent': currentAgent0d691f97b5275665637771f91b3075b8,
    '/api/v1/agent': currentAgenta8a456125d420d4edf030b1b2c6f62b0,
}

/**
* @see \App\Http\Controllers\Api\BusinessOsController::updateCurrentAgent
* @see app/Http/Controllers/Api/BusinessOsController.php:43
* @route '/api/mobile/v1/agent'
*/
const updateCurrentAgent0d691f97b5275665637771f91b3075b8 = (options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: updateCurrentAgent0d691f97b5275665637771f91b3075b8.url(options),
    method: 'put',
})

updateCurrentAgent0d691f97b5275665637771f91b3075b8.definition = {
    methods: ["put"],
    url: '/api/mobile/v1/agent',
} satisfies RouteDefinition<["put"]>

/**
* @see \App\Http\Controllers\Api\BusinessOsController::updateCurrentAgent
* @see app/Http/Controllers/Api/BusinessOsController.php:43
* @route '/api/mobile/v1/agent'
*/
updateCurrentAgent0d691f97b5275665637771f91b3075b8.url = (options?: RouteQueryOptions) => {
    return updateCurrentAgent0d691f97b5275665637771f91b3075b8.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\BusinessOsController::updateCurrentAgent
* @see app/Http/Controllers/Api/BusinessOsController.php:43
* @route '/api/mobile/v1/agent'
*/
updateCurrentAgent0d691f97b5275665637771f91b3075b8.put = (options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: updateCurrentAgent0d691f97b5275665637771f91b3075b8.url(options),
    method: 'put',
})

/**
* @see \App\Http\Controllers\Api\BusinessOsController::updateCurrentAgent
* @see app/Http/Controllers/Api/BusinessOsController.php:43
* @route '/api/mobile/v1/agent'
*/
const updateCurrentAgent0d691f97b5275665637771f91b3075b8Form = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: updateCurrentAgent0d691f97b5275665637771f91b3075b8.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\BusinessOsController::updateCurrentAgent
* @see app/Http/Controllers/Api/BusinessOsController.php:43
* @route '/api/mobile/v1/agent'
*/
updateCurrentAgent0d691f97b5275665637771f91b3075b8Form.put = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: updateCurrentAgent0d691f97b5275665637771f91b3075b8.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

updateCurrentAgent0d691f97b5275665637771f91b3075b8.form = updateCurrentAgent0d691f97b5275665637771f91b3075b8Form
/**
* @see \App\Http\Controllers\Api\BusinessOsController::updateCurrentAgent
* @see app/Http/Controllers/Api/BusinessOsController.php:43
* @route '/api/v1/agent'
*/
const updateCurrentAgenta8a456125d420d4edf030b1b2c6f62b0 = (options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: updateCurrentAgenta8a456125d420d4edf030b1b2c6f62b0.url(options),
    method: 'put',
})

updateCurrentAgenta8a456125d420d4edf030b1b2c6f62b0.definition = {
    methods: ["put"],
    url: '/api/v1/agent',
} satisfies RouteDefinition<["put"]>

/**
* @see \App\Http\Controllers\Api\BusinessOsController::updateCurrentAgent
* @see app/Http/Controllers/Api/BusinessOsController.php:43
* @route '/api/v1/agent'
*/
updateCurrentAgenta8a456125d420d4edf030b1b2c6f62b0.url = (options?: RouteQueryOptions) => {
    return updateCurrentAgenta8a456125d420d4edf030b1b2c6f62b0.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\BusinessOsController::updateCurrentAgent
* @see app/Http/Controllers/Api/BusinessOsController.php:43
* @route '/api/v1/agent'
*/
updateCurrentAgenta8a456125d420d4edf030b1b2c6f62b0.put = (options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: updateCurrentAgenta8a456125d420d4edf030b1b2c6f62b0.url(options),
    method: 'put',
})

/**
* @see \App\Http\Controllers\Api\BusinessOsController::updateCurrentAgent
* @see app/Http/Controllers/Api/BusinessOsController.php:43
* @route '/api/v1/agent'
*/
const updateCurrentAgenta8a456125d420d4edf030b1b2c6f62b0Form = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: updateCurrentAgenta8a456125d420d4edf030b1b2c6f62b0.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\BusinessOsController::updateCurrentAgent
* @see app/Http/Controllers/Api/BusinessOsController.php:43
* @route '/api/v1/agent'
*/
updateCurrentAgenta8a456125d420d4edf030b1b2c6f62b0Form.put = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: updateCurrentAgenta8a456125d420d4edf030b1b2c6f62b0.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

updateCurrentAgenta8a456125d420d4edf030b1b2c6f62b0.form = updateCurrentAgenta8a456125d420d4edf030b1b2c6f62b0Form

/**
* Multiple routes resolve to \App\Http\Controllers\Api\BusinessOsController::updateCurrentAgent, so this export is a
* dictionary keyed by URI rather than a callable. Call a specific route with `updateCurrentAgent['<uri>'](...)`,
* or import the route by name from your generated `routes/` directory.
*/
export const updateCurrentAgent = {
    '/api/mobile/v1/agent': updateCurrentAgent0d691f97b5275665637771f91b3075b8,
    '/api/v1/agent': updateCurrentAgenta8a456125d420d4edf030b1b2c6f62b0,
}

/**
* @see \App\Http\Controllers\Api\BusinessOsController::capabilities
* @see app/Http/Controllers/Api/BusinessOsController.php:73
* @route '/api/mobile/v1/business-os/capabilities'
*/
const capabilities8e649adaf47d9f5dfce38579a85f2d5c = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: capabilities8e649adaf47d9f5dfce38579a85f2d5c.url(options),
    method: 'get',
})

capabilities8e649adaf47d9f5dfce38579a85f2d5c.definition = {
    methods: ["get","head"],
    url: '/api/mobile/v1/business-os/capabilities',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Api\BusinessOsController::capabilities
* @see app/Http/Controllers/Api/BusinessOsController.php:73
* @route '/api/mobile/v1/business-os/capabilities'
*/
capabilities8e649adaf47d9f5dfce38579a85f2d5c.url = (options?: RouteQueryOptions) => {
    return capabilities8e649adaf47d9f5dfce38579a85f2d5c.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\BusinessOsController::capabilities
* @see app/Http/Controllers/Api/BusinessOsController.php:73
* @route '/api/mobile/v1/business-os/capabilities'
*/
capabilities8e649adaf47d9f5dfce38579a85f2d5c.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: capabilities8e649adaf47d9f5dfce38579a85f2d5c.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\BusinessOsController::capabilities
* @see app/Http/Controllers/Api/BusinessOsController.php:73
* @route '/api/mobile/v1/business-os/capabilities'
*/
capabilities8e649adaf47d9f5dfce38579a85f2d5c.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: capabilities8e649adaf47d9f5dfce38579a85f2d5c.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Api\BusinessOsController::capabilities
* @see app/Http/Controllers/Api/BusinessOsController.php:73
* @route '/api/mobile/v1/business-os/capabilities'
*/
const capabilities8e649adaf47d9f5dfce38579a85f2d5cForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: capabilities8e649adaf47d9f5dfce38579a85f2d5c.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\BusinessOsController::capabilities
* @see app/Http/Controllers/Api/BusinessOsController.php:73
* @route '/api/mobile/v1/business-os/capabilities'
*/
capabilities8e649adaf47d9f5dfce38579a85f2d5cForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: capabilities8e649adaf47d9f5dfce38579a85f2d5c.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\BusinessOsController::capabilities
* @see app/Http/Controllers/Api/BusinessOsController.php:73
* @route '/api/mobile/v1/business-os/capabilities'
*/
capabilities8e649adaf47d9f5dfce38579a85f2d5cForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: capabilities8e649adaf47d9f5dfce38579a85f2d5c.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

capabilities8e649adaf47d9f5dfce38579a85f2d5c.form = capabilities8e649adaf47d9f5dfce38579a85f2d5cForm
/**
* @see \App\Http\Controllers\Api\BusinessOsController::capabilities
* @see app/Http/Controllers/Api/BusinessOsController.php:73
* @route '/api/v1/business-os/capabilities'
*/
const capabilitiesb40ea1b8f1fe34a56ea1a742b53bb4a5 = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: capabilitiesb40ea1b8f1fe34a56ea1a742b53bb4a5.url(options),
    method: 'get',
})

capabilitiesb40ea1b8f1fe34a56ea1a742b53bb4a5.definition = {
    methods: ["get","head"],
    url: '/api/v1/business-os/capabilities',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Api\BusinessOsController::capabilities
* @see app/Http/Controllers/Api/BusinessOsController.php:73
* @route '/api/v1/business-os/capabilities'
*/
capabilitiesb40ea1b8f1fe34a56ea1a742b53bb4a5.url = (options?: RouteQueryOptions) => {
    return capabilitiesb40ea1b8f1fe34a56ea1a742b53bb4a5.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\BusinessOsController::capabilities
* @see app/Http/Controllers/Api/BusinessOsController.php:73
* @route '/api/v1/business-os/capabilities'
*/
capabilitiesb40ea1b8f1fe34a56ea1a742b53bb4a5.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: capabilitiesb40ea1b8f1fe34a56ea1a742b53bb4a5.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\BusinessOsController::capabilities
* @see app/Http/Controllers/Api/BusinessOsController.php:73
* @route '/api/v1/business-os/capabilities'
*/
capabilitiesb40ea1b8f1fe34a56ea1a742b53bb4a5.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: capabilitiesb40ea1b8f1fe34a56ea1a742b53bb4a5.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Api\BusinessOsController::capabilities
* @see app/Http/Controllers/Api/BusinessOsController.php:73
* @route '/api/v1/business-os/capabilities'
*/
const capabilitiesb40ea1b8f1fe34a56ea1a742b53bb4a5Form = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: capabilitiesb40ea1b8f1fe34a56ea1a742b53bb4a5.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\BusinessOsController::capabilities
* @see app/Http/Controllers/Api/BusinessOsController.php:73
* @route '/api/v1/business-os/capabilities'
*/
capabilitiesb40ea1b8f1fe34a56ea1a742b53bb4a5Form.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: capabilitiesb40ea1b8f1fe34a56ea1a742b53bb4a5.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\BusinessOsController::capabilities
* @see app/Http/Controllers/Api/BusinessOsController.php:73
* @route '/api/v1/business-os/capabilities'
*/
capabilitiesb40ea1b8f1fe34a56ea1a742b53bb4a5Form.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: capabilitiesb40ea1b8f1fe34a56ea1a742b53bb4a5.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

capabilitiesb40ea1b8f1fe34a56ea1a742b53bb4a5.form = capabilitiesb40ea1b8f1fe34a56ea1a742b53bb4a5Form

/**
* Multiple routes resolve to \App\Http\Controllers\Api\BusinessOsController::capabilities, so this export is a
* dictionary keyed by URI rather than a callable. Call a specific route with `capabilities['<uri>'](...)`,
* or import the route by name from your generated `routes/` directory.
*/
export const capabilities = {
    '/api/mobile/v1/business-os/capabilities': capabilities8e649adaf47d9f5dfce38579a85f2d5c,
    '/api/v1/business-os/capabilities': capabilitiesb40ea1b8f1fe34a56ea1a742b53bb4a5,
}

/**
* @see \App\Http\Controllers\Api\BusinessOsController::saveTeam
* @see app/Http/Controllers/Api/BusinessOsController.php:124
* @route '/api/mobile/v1/business-os/teams'
*/
const saveTeamf489490aa1a6e05cab49c20a7cdeec62 = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: saveTeamf489490aa1a6e05cab49c20a7cdeec62.url(options),
    method: 'post',
})

saveTeamf489490aa1a6e05cab49c20a7cdeec62.definition = {
    methods: ["post"],
    url: '/api/mobile/v1/business-os/teams',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\BusinessOsController::saveTeam
* @see app/Http/Controllers/Api/BusinessOsController.php:124
* @route '/api/mobile/v1/business-os/teams'
*/
saveTeamf489490aa1a6e05cab49c20a7cdeec62.url = (options?: RouteQueryOptions) => {
    return saveTeamf489490aa1a6e05cab49c20a7cdeec62.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\BusinessOsController::saveTeam
* @see app/Http/Controllers/Api/BusinessOsController.php:124
* @route '/api/mobile/v1/business-os/teams'
*/
saveTeamf489490aa1a6e05cab49c20a7cdeec62.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: saveTeamf489490aa1a6e05cab49c20a7cdeec62.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\BusinessOsController::saveTeam
* @see app/Http/Controllers/Api/BusinessOsController.php:124
* @route '/api/mobile/v1/business-os/teams'
*/
const saveTeamf489490aa1a6e05cab49c20a7cdeec62Form = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: saveTeamf489490aa1a6e05cab49c20a7cdeec62.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\BusinessOsController::saveTeam
* @see app/Http/Controllers/Api/BusinessOsController.php:124
* @route '/api/mobile/v1/business-os/teams'
*/
saveTeamf489490aa1a6e05cab49c20a7cdeec62Form.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: saveTeamf489490aa1a6e05cab49c20a7cdeec62.url(options),
    method: 'post',
})

saveTeamf489490aa1a6e05cab49c20a7cdeec62.form = saveTeamf489490aa1a6e05cab49c20a7cdeec62Form
/**
* @see \App\Http\Controllers\Api\BusinessOsController::saveTeam
* @see app/Http/Controllers/Api/BusinessOsController.php:124
* @route '/api/v1/business-os/teams'
*/
const saveTeam3d7b22cb5d79d030480d258823b1c4a5 = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: saveTeam3d7b22cb5d79d030480d258823b1c4a5.url(options),
    method: 'post',
})

saveTeam3d7b22cb5d79d030480d258823b1c4a5.definition = {
    methods: ["post"],
    url: '/api/v1/business-os/teams',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\BusinessOsController::saveTeam
* @see app/Http/Controllers/Api/BusinessOsController.php:124
* @route '/api/v1/business-os/teams'
*/
saveTeam3d7b22cb5d79d030480d258823b1c4a5.url = (options?: RouteQueryOptions) => {
    return saveTeam3d7b22cb5d79d030480d258823b1c4a5.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\BusinessOsController::saveTeam
* @see app/Http/Controllers/Api/BusinessOsController.php:124
* @route '/api/v1/business-os/teams'
*/
saveTeam3d7b22cb5d79d030480d258823b1c4a5.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: saveTeam3d7b22cb5d79d030480d258823b1c4a5.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\BusinessOsController::saveTeam
* @see app/Http/Controllers/Api/BusinessOsController.php:124
* @route '/api/v1/business-os/teams'
*/
const saveTeam3d7b22cb5d79d030480d258823b1c4a5Form = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: saveTeam3d7b22cb5d79d030480d258823b1c4a5.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\BusinessOsController::saveTeam
* @see app/Http/Controllers/Api/BusinessOsController.php:124
* @route '/api/v1/business-os/teams'
*/
saveTeam3d7b22cb5d79d030480d258823b1c4a5Form.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: saveTeam3d7b22cb5d79d030480d258823b1c4a5.url(options),
    method: 'post',
})

saveTeam3d7b22cb5d79d030480d258823b1c4a5.form = saveTeam3d7b22cb5d79d030480d258823b1c4a5Form

/**
* Multiple routes resolve to \App\Http\Controllers\Api\BusinessOsController::saveTeam, so this export is a
* dictionary keyed by URI rather than a callable. Call a specific route with `saveTeam['<uri>'](...)`,
* or import the route by name from your generated `routes/` directory.
*/
export const saveTeam = {
    '/api/mobile/v1/business-os/teams': saveTeamf489490aa1a6e05cab49c20a7cdeec62,
    '/api/v1/business-os/teams': saveTeam3d7b22cb5d79d030480d258823b1c4a5,
}

/**
* @see \App\Http\Controllers\Api\BusinessOsController::saveProviderCredential
* @see app/Http/Controllers/Api/BusinessOsController.php:147
* @route '/api/mobile/v1/business-os/provider-credentials'
*/
export const saveProviderCredential = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: saveProviderCredential.url(options),
    method: 'post',
})

saveProviderCredential.definition = {
    methods: ["post"],
    url: '/api/mobile/v1/business-os/provider-credentials',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\BusinessOsController::saveProviderCredential
* @see app/Http/Controllers/Api/BusinessOsController.php:147
* @route '/api/mobile/v1/business-os/provider-credentials'
*/
saveProviderCredential.url = (options?: RouteQueryOptions) => {
    return saveProviderCredential.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\BusinessOsController::saveProviderCredential
* @see app/Http/Controllers/Api/BusinessOsController.php:147
* @route '/api/mobile/v1/business-os/provider-credentials'
*/
saveProviderCredential.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: saveProviderCredential.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\BusinessOsController::saveProviderCredential
* @see app/Http/Controllers/Api/BusinessOsController.php:147
* @route '/api/mobile/v1/business-os/provider-credentials'
*/
const saveProviderCredentialForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: saveProviderCredential.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\BusinessOsController::saveProviderCredential
* @see app/Http/Controllers/Api/BusinessOsController.php:147
* @route '/api/mobile/v1/business-os/provider-credentials'
*/
saveProviderCredentialForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: saveProviderCredential.url(options),
    method: 'post',
})

saveProviderCredential.form = saveProviderCredentialForm

/**
* @see \App\Http\Controllers\Api\BusinessOsController::saveKnowledgeSource
* @see app/Http/Controllers/Api/BusinessOsController.php:224
* @route '/api/mobile/v1/business-os/knowledge-sources'
*/
const saveKnowledgeSource4a79b502fee296a5fc23e13594e7ee54 = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: saveKnowledgeSource4a79b502fee296a5fc23e13594e7ee54.url(options),
    method: 'post',
})

saveKnowledgeSource4a79b502fee296a5fc23e13594e7ee54.definition = {
    methods: ["post"],
    url: '/api/mobile/v1/business-os/knowledge-sources',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\BusinessOsController::saveKnowledgeSource
* @see app/Http/Controllers/Api/BusinessOsController.php:224
* @route '/api/mobile/v1/business-os/knowledge-sources'
*/
saveKnowledgeSource4a79b502fee296a5fc23e13594e7ee54.url = (options?: RouteQueryOptions) => {
    return saveKnowledgeSource4a79b502fee296a5fc23e13594e7ee54.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\BusinessOsController::saveKnowledgeSource
* @see app/Http/Controllers/Api/BusinessOsController.php:224
* @route '/api/mobile/v1/business-os/knowledge-sources'
*/
saveKnowledgeSource4a79b502fee296a5fc23e13594e7ee54.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: saveKnowledgeSource4a79b502fee296a5fc23e13594e7ee54.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\BusinessOsController::saveKnowledgeSource
* @see app/Http/Controllers/Api/BusinessOsController.php:224
* @route '/api/mobile/v1/business-os/knowledge-sources'
*/
const saveKnowledgeSource4a79b502fee296a5fc23e13594e7ee54Form = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: saveKnowledgeSource4a79b502fee296a5fc23e13594e7ee54.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\BusinessOsController::saveKnowledgeSource
* @see app/Http/Controllers/Api/BusinessOsController.php:224
* @route '/api/mobile/v1/business-os/knowledge-sources'
*/
saveKnowledgeSource4a79b502fee296a5fc23e13594e7ee54Form.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: saveKnowledgeSource4a79b502fee296a5fc23e13594e7ee54.url(options),
    method: 'post',
})

saveKnowledgeSource4a79b502fee296a5fc23e13594e7ee54.form = saveKnowledgeSource4a79b502fee296a5fc23e13594e7ee54Form
/**
* @see \App\Http\Controllers\Api\BusinessOsController::saveKnowledgeSource
* @see app/Http/Controllers/Api/BusinessOsController.php:224
* @route '/api/v1/business-os/knowledge-sources'
*/
const saveKnowledgeSourceb24426d0432d6395d285aeac2d471792 = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: saveKnowledgeSourceb24426d0432d6395d285aeac2d471792.url(options),
    method: 'post',
})

saveKnowledgeSourceb24426d0432d6395d285aeac2d471792.definition = {
    methods: ["post"],
    url: '/api/v1/business-os/knowledge-sources',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\BusinessOsController::saveKnowledgeSource
* @see app/Http/Controllers/Api/BusinessOsController.php:224
* @route '/api/v1/business-os/knowledge-sources'
*/
saveKnowledgeSourceb24426d0432d6395d285aeac2d471792.url = (options?: RouteQueryOptions) => {
    return saveKnowledgeSourceb24426d0432d6395d285aeac2d471792.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\BusinessOsController::saveKnowledgeSource
* @see app/Http/Controllers/Api/BusinessOsController.php:224
* @route '/api/v1/business-os/knowledge-sources'
*/
saveKnowledgeSourceb24426d0432d6395d285aeac2d471792.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: saveKnowledgeSourceb24426d0432d6395d285aeac2d471792.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\BusinessOsController::saveKnowledgeSource
* @see app/Http/Controllers/Api/BusinessOsController.php:224
* @route '/api/v1/business-os/knowledge-sources'
*/
const saveKnowledgeSourceb24426d0432d6395d285aeac2d471792Form = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: saveKnowledgeSourceb24426d0432d6395d285aeac2d471792.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\BusinessOsController::saveKnowledgeSource
* @see app/Http/Controllers/Api/BusinessOsController.php:224
* @route '/api/v1/business-os/knowledge-sources'
*/
saveKnowledgeSourceb24426d0432d6395d285aeac2d471792Form.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: saveKnowledgeSourceb24426d0432d6395d285aeac2d471792.url(options),
    method: 'post',
})

saveKnowledgeSourceb24426d0432d6395d285aeac2d471792.form = saveKnowledgeSourceb24426d0432d6395d285aeac2d471792Form

/**
* Multiple routes resolve to \App\Http\Controllers\Api\BusinessOsController::saveKnowledgeSource, so this export is a
* dictionary keyed by URI rather than a callable. Call a specific route with `saveKnowledgeSource['<uri>'](...)`,
* or import the route by name from your generated `routes/` directory.
*/
export const saveKnowledgeSource = {
    '/api/mobile/v1/business-os/knowledge-sources': saveKnowledgeSource4a79b502fee296a5fc23e13594e7ee54,
    '/api/v1/business-os/knowledge-sources': saveKnowledgeSourceb24426d0432d6395d285aeac2d471792,
}

/**
* @see \App\Http\Controllers\Api\BusinessOsController::listKnowledgeSources
* @see app/Http/Controllers/Api/BusinessOsController.php:312
* @route '/api/mobile/v1/business-os/knowledge-sources'
*/
const listKnowledgeSources4a79b502fee296a5fc23e13594e7ee54 = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: listKnowledgeSources4a79b502fee296a5fc23e13594e7ee54.url(options),
    method: 'get',
})

listKnowledgeSources4a79b502fee296a5fc23e13594e7ee54.definition = {
    methods: ["get","head"],
    url: '/api/mobile/v1/business-os/knowledge-sources',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Api\BusinessOsController::listKnowledgeSources
* @see app/Http/Controllers/Api/BusinessOsController.php:312
* @route '/api/mobile/v1/business-os/knowledge-sources'
*/
listKnowledgeSources4a79b502fee296a5fc23e13594e7ee54.url = (options?: RouteQueryOptions) => {
    return listKnowledgeSources4a79b502fee296a5fc23e13594e7ee54.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\BusinessOsController::listKnowledgeSources
* @see app/Http/Controllers/Api/BusinessOsController.php:312
* @route '/api/mobile/v1/business-os/knowledge-sources'
*/
listKnowledgeSources4a79b502fee296a5fc23e13594e7ee54.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: listKnowledgeSources4a79b502fee296a5fc23e13594e7ee54.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\BusinessOsController::listKnowledgeSources
* @see app/Http/Controllers/Api/BusinessOsController.php:312
* @route '/api/mobile/v1/business-os/knowledge-sources'
*/
listKnowledgeSources4a79b502fee296a5fc23e13594e7ee54.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: listKnowledgeSources4a79b502fee296a5fc23e13594e7ee54.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Api\BusinessOsController::listKnowledgeSources
* @see app/Http/Controllers/Api/BusinessOsController.php:312
* @route '/api/mobile/v1/business-os/knowledge-sources'
*/
const listKnowledgeSources4a79b502fee296a5fc23e13594e7ee54Form = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: listKnowledgeSources4a79b502fee296a5fc23e13594e7ee54.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\BusinessOsController::listKnowledgeSources
* @see app/Http/Controllers/Api/BusinessOsController.php:312
* @route '/api/mobile/v1/business-os/knowledge-sources'
*/
listKnowledgeSources4a79b502fee296a5fc23e13594e7ee54Form.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: listKnowledgeSources4a79b502fee296a5fc23e13594e7ee54.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\BusinessOsController::listKnowledgeSources
* @see app/Http/Controllers/Api/BusinessOsController.php:312
* @route '/api/mobile/v1/business-os/knowledge-sources'
*/
listKnowledgeSources4a79b502fee296a5fc23e13594e7ee54Form.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: listKnowledgeSources4a79b502fee296a5fc23e13594e7ee54.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

listKnowledgeSources4a79b502fee296a5fc23e13594e7ee54.form = listKnowledgeSources4a79b502fee296a5fc23e13594e7ee54Form
/**
* @see \App\Http\Controllers\Api\BusinessOsController::listKnowledgeSources
* @see app/Http/Controllers/Api/BusinessOsController.php:312
* @route '/api/v1/business-os/knowledge-sources'
*/
const listKnowledgeSourcesb24426d0432d6395d285aeac2d471792 = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: listKnowledgeSourcesb24426d0432d6395d285aeac2d471792.url(options),
    method: 'get',
})

listKnowledgeSourcesb24426d0432d6395d285aeac2d471792.definition = {
    methods: ["get","head"],
    url: '/api/v1/business-os/knowledge-sources',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Api\BusinessOsController::listKnowledgeSources
* @see app/Http/Controllers/Api/BusinessOsController.php:312
* @route '/api/v1/business-os/knowledge-sources'
*/
listKnowledgeSourcesb24426d0432d6395d285aeac2d471792.url = (options?: RouteQueryOptions) => {
    return listKnowledgeSourcesb24426d0432d6395d285aeac2d471792.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\BusinessOsController::listKnowledgeSources
* @see app/Http/Controllers/Api/BusinessOsController.php:312
* @route '/api/v1/business-os/knowledge-sources'
*/
listKnowledgeSourcesb24426d0432d6395d285aeac2d471792.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: listKnowledgeSourcesb24426d0432d6395d285aeac2d471792.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\BusinessOsController::listKnowledgeSources
* @see app/Http/Controllers/Api/BusinessOsController.php:312
* @route '/api/v1/business-os/knowledge-sources'
*/
listKnowledgeSourcesb24426d0432d6395d285aeac2d471792.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: listKnowledgeSourcesb24426d0432d6395d285aeac2d471792.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Api\BusinessOsController::listKnowledgeSources
* @see app/Http/Controllers/Api/BusinessOsController.php:312
* @route '/api/v1/business-os/knowledge-sources'
*/
const listKnowledgeSourcesb24426d0432d6395d285aeac2d471792Form = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: listKnowledgeSourcesb24426d0432d6395d285aeac2d471792.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\BusinessOsController::listKnowledgeSources
* @see app/Http/Controllers/Api/BusinessOsController.php:312
* @route '/api/v1/business-os/knowledge-sources'
*/
listKnowledgeSourcesb24426d0432d6395d285aeac2d471792Form.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: listKnowledgeSourcesb24426d0432d6395d285aeac2d471792.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\BusinessOsController::listKnowledgeSources
* @see app/Http/Controllers/Api/BusinessOsController.php:312
* @route '/api/v1/business-os/knowledge-sources'
*/
listKnowledgeSourcesb24426d0432d6395d285aeac2d471792Form.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: listKnowledgeSourcesb24426d0432d6395d285aeac2d471792.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

listKnowledgeSourcesb24426d0432d6395d285aeac2d471792.form = listKnowledgeSourcesb24426d0432d6395d285aeac2d471792Form

/**
* Multiple routes resolve to \App\Http\Controllers\Api\BusinessOsController::listKnowledgeSources, so this export is a
* dictionary keyed by URI rather than a callable. Call a specific route with `listKnowledgeSources['<uri>'](...)`,
* or import the route by name from your generated `routes/` directory.
*/
export const listKnowledgeSources = {
    '/api/mobile/v1/business-os/knowledge-sources': listKnowledgeSources4a79b502fee296a5fc23e13594e7ee54,
    '/api/v1/business-os/knowledge-sources': listKnowledgeSourcesb24426d0432d6395d285aeac2d471792,
}

/**
* @see \App\Http\Controllers\Api\BusinessOsController::saveKnowledgePdfs
* @see app/Http/Controllers/Api/BusinessOsController.php:264
* @route '/api/mobile/v1/business-os/knowledge-pdfs'
*/
const saveKnowledgePdfs3f7c21ba4cd68d9ea0a9687d96e0c664 = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: saveKnowledgePdfs3f7c21ba4cd68d9ea0a9687d96e0c664.url(options),
    method: 'post',
})

saveKnowledgePdfs3f7c21ba4cd68d9ea0a9687d96e0c664.definition = {
    methods: ["post"],
    url: '/api/mobile/v1/business-os/knowledge-pdfs',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\BusinessOsController::saveKnowledgePdfs
* @see app/Http/Controllers/Api/BusinessOsController.php:264
* @route '/api/mobile/v1/business-os/knowledge-pdfs'
*/
saveKnowledgePdfs3f7c21ba4cd68d9ea0a9687d96e0c664.url = (options?: RouteQueryOptions) => {
    return saveKnowledgePdfs3f7c21ba4cd68d9ea0a9687d96e0c664.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\BusinessOsController::saveKnowledgePdfs
* @see app/Http/Controllers/Api/BusinessOsController.php:264
* @route '/api/mobile/v1/business-os/knowledge-pdfs'
*/
saveKnowledgePdfs3f7c21ba4cd68d9ea0a9687d96e0c664.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: saveKnowledgePdfs3f7c21ba4cd68d9ea0a9687d96e0c664.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\BusinessOsController::saveKnowledgePdfs
* @see app/Http/Controllers/Api/BusinessOsController.php:264
* @route '/api/mobile/v1/business-os/knowledge-pdfs'
*/
const saveKnowledgePdfs3f7c21ba4cd68d9ea0a9687d96e0c664Form = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: saveKnowledgePdfs3f7c21ba4cd68d9ea0a9687d96e0c664.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\BusinessOsController::saveKnowledgePdfs
* @see app/Http/Controllers/Api/BusinessOsController.php:264
* @route '/api/mobile/v1/business-os/knowledge-pdfs'
*/
saveKnowledgePdfs3f7c21ba4cd68d9ea0a9687d96e0c664Form.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: saveKnowledgePdfs3f7c21ba4cd68d9ea0a9687d96e0c664.url(options),
    method: 'post',
})

saveKnowledgePdfs3f7c21ba4cd68d9ea0a9687d96e0c664.form = saveKnowledgePdfs3f7c21ba4cd68d9ea0a9687d96e0c664Form
/**
* @see \App\Http\Controllers\Api\BusinessOsController::saveKnowledgePdfs
* @see app/Http/Controllers/Api/BusinessOsController.php:264
* @route '/api/v1/business-os/knowledge-pdfs'
*/
const saveKnowledgePdfs317402b9e88676d31931bd786be50262 = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: saveKnowledgePdfs317402b9e88676d31931bd786be50262.url(options),
    method: 'post',
})

saveKnowledgePdfs317402b9e88676d31931bd786be50262.definition = {
    methods: ["post"],
    url: '/api/v1/business-os/knowledge-pdfs',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\BusinessOsController::saveKnowledgePdfs
* @see app/Http/Controllers/Api/BusinessOsController.php:264
* @route '/api/v1/business-os/knowledge-pdfs'
*/
saveKnowledgePdfs317402b9e88676d31931bd786be50262.url = (options?: RouteQueryOptions) => {
    return saveKnowledgePdfs317402b9e88676d31931bd786be50262.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\BusinessOsController::saveKnowledgePdfs
* @see app/Http/Controllers/Api/BusinessOsController.php:264
* @route '/api/v1/business-os/knowledge-pdfs'
*/
saveKnowledgePdfs317402b9e88676d31931bd786be50262.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: saveKnowledgePdfs317402b9e88676d31931bd786be50262.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\BusinessOsController::saveKnowledgePdfs
* @see app/Http/Controllers/Api/BusinessOsController.php:264
* @route '/api/v1/business-os/knowledge-pdfs'
*/
const saveKnowledgePdfs317402b9e88676d31931bd786be50262Form = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: saveKnowledgePdfs317402b9e88676d31931bd786be50262.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\BusinessOsController::saveKnowledgePdfs
* @see app/Http/Controllers/Api/BusinessOsController.php:264
* @route '/api/v1/business-os/knowledge-pdfs'
*/
saveKnowledgePdfs317402b9e88676d31931bd786be50262Form.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: saveKnowledgePdfs317402b9e88676d31931bd786be50262.url(options),
    method: 'post',
})

saveKnowledgePdfs317402b9e88676d31931bd786be50262.form = saveKnowledgePdfs317402b9e88676d31931bd786be50262Form

/**
* Multiple routes resolve to \App\Http\Controllers\Api\BusinessOsController::saveKnowledgePdfs, so this export is a
* dictionary keyed by URI rather than a callable. Call a specific route with `saveKnowledgePdfs['<uri>'](...)`,
* or import the route by name from your generated `routes/` directory.
*/
export const saveKnowledgePdfs = {
    '/api/mobile/v1/business-os/knowledge-pdfs': saveKnowledgePdfs3f7c21ba4cd68d9ea0a9687d96e0c664,
    '/api/v1/business-os/knowledge-pdfs': saveKnowledgePdfs317402b9e88676d31931bd786be50262,
}

/**
* @see \App\Http\Controllers\Api\BusinessOsController::approveKnowledgeSource
* @see app/Http/Controllers/Api/BusinessOsController.php:324
* @route '/api/mobile/v1/business-os/knowledge-sources/{knowledgeSource}/approve'
*/
const approveKnowledgeSource1e8bf14d0f8dc3df903ee913c2941f29 = (args: { knowledgeSource: number | { id: number } } | [knowledgeSource: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: approveKnowledgeSource1e8bf14d0f8dc3df903ee913c2941f29.url(args, options),
    method: 'post',
})

approveKnowledgeSource1e8bf14d0f8dc3df903ee913c2941f29.definition = {
    methods: ["post"],
    url: '/api/mobile/v1/business-os/knowledge-sources/{knowledgeSource}/approve',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\BusinessOsController::approveKnowledgeSource
* @see app/Http/Controllers/Api/BusinessOsController.php:324
* @route '/api/mobile/v1/business-os/knowledge-sources/{knowledgeSource}/approve'
*/
approveKnowledgeSource1e8bf14d0f8dc3df903ee913c2941f29.url = (args: { knowledgeSource: number | { id: number } } | [knowledgeSource: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { knowledgeSource: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { knowledgeSource: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            knowledgeSource: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        knowledgeSource: typeof args.knowledgeSource === 'object'
        ? args.knowledgeSource.id
        : args.knowledgeSource,
    }

    return approveKnowledgeSource1e8bf14d0f8dc3df903ee913c2941f29.definition.url
            .replace('{knowledgeSource}', parsedArgs.knowledgeSource.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\BusinessOsController::approveKnowledgeSource
* @see app/Http/Controllers/Api/BusinessOsController.php:324
* @route '/api/mobile/v1/business-os/knowledge-sources/{knowledgeSource}/approve'
*/
approveKnowledgeSource1e8bf14d0f8dc3df903ee913c2941f29.post = (args: { knowledgeSource: number | { id: number } } | [knowledgeSource: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: approveKnowledgeSource1e8bf14d0f8dc3df903ee913c2941f29.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\BusinessOsController::approveKnowledgeSource
* @see app/Http/Controllers/Api/BusinessOsController.php:324
* @route '/api/mobile/v1/business-os/knowledge-sources/{knowledgeSource}/approve'
*/
const approveKnowledgeSource1e8bf14d0f8dc3df903ee913c2941f29Form = (args: { knowledgeSource: number | { id: number } } | [knowledgeSource: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: approveKnowledgeSource1e8bf14d0f8dc3df903ee913c2941f29.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\BusinessOsController::approveKnowledgeSource
* @see app/Http/Controllers/Api/BusinessOsController.php:324
* @route '/api/mobile/v1/business-os/knowledge-sources/{knowledgeSource}/approve'
*/
approveKnowledgeSource1e8bf14d0f8dc3df903ee913c2941f29Form.post = (args: { knowledgeSource: number | { id: number } } | [knowledgeSource: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: approveKnowledgeSource1e8bf14d0f8dc3df903ee913c2941f29.url(args, options),
    method: 'post',
})

approveKnowledgeSource1e8bf14d0f8dc3df903ee913c2941f29.form = approveKnowledgeSource1e8bf14d0f8dc3df903ee913c2941f29Form
/**
* @see \App\Http\Controllers\Api\BusinessOsController::approveKnowledgeSource
* @see app/Http/Controllers/Api/BusinessOsController.php:324
* @route '/api/v1/business-os/knowledge-sources/{knowledgeSource}/approve'
*/
const approveKnowledgeSourcef248cb491412c7d6447dcc1c81c89544 = (args: { knowledgeSource: number | { id: number } } | [knowledgeSource: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: approveKnowledgeSourcef248cb491412c7d6447dcc1c81c89544.url(args, options),
    method: 'post',
})

approveKnowledgeSourcef248cb491412c7d6447dcc1c81c89544.definition = {
    methods: ["post"],
    url: '/api/v1/business-os/knowledge-sources/{knowledgeSource}/approve',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\BusinessOsController::approveKnowledgeSource
* @see app/Http/Controllers/Api/BusinessOsController.php:324
* @route '/api/v1/business-os/knowledge-sources/{knowledgeSource}/approve'
*/
approveKnowledgeSourcef248cb491412c7d6447dcc1c81c89544.url = (args: { knowledgeSource: number | { id: number } } | [knowledgeSource: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { knowledgeSource: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { knowledgeSource: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            knowledgeSource: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        knowledgeSource: typeof args.knowledgeSource === 'object'
        ? args.knowledgeSource.id
        : args.knowledgeSource,
    }

    return approveKnowledgeSourcef248cb491412c7d6447dcc1c81c89544.definition.url
            .replace('{knowledgeSource}', parsedArgs.knowledgeSource.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\BusinessOsController::approveKnowledgeSource
* @see app/Http/Controllers/Api/BusinessOsController.php:324
* @route '/api/v1/business-os/knowledge-sources/{knowledgeSource}/approve'
*/
approveKnowledgeSourcef248cb491412c7d6447dcc1c81c89544.post = (args: { knowledgeSource: number | { id: number } } | [knowledgeSource: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: approveKnowledgeSourcef248cb491412c7d6447dcc1c81c89544.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\BusinessOsController::approveKnowledgeSource
* @see app/Http/Controllers/Api/BusinessOsController.php:324
* @route '/api/v1/business-os/knowledge-sources/{knowledgeSource}/approve'
*/
const approveKnowledgeSourcef248cb491412c7d6447dcc1c81c89544Form = (args: { knowledgeSource: number | { id: number } } | [knowledgeSource: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: approveKnowledgeSourcef248cb491412c7d6447dcc1c81c89544.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\BusinessOsController::approveKnowledgeSource
* @see app/Http/Controllers/Api/BusinessOsController.php:324
* @route '/api/v1/business-os/knowledge-sources/{knowledgeSource}/approve'
*/
approveKnowledgeSourcef248cb491412c7d6447dcc1c81c89544Form.post = (args: { knowledgeSource: number | { id: number } } | [knowledgeSource: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: approveKnowledgeSourcef248cb491412c7d6447dcc1c81c89544.url(args, options),
    method: 'post',
})

approveKnowledgeSourcef248cb491412c7d6447dcc1c81c89544.form = approveKnowledgeSourcef248cb491412c7d6447dcc1c81c89544Form

/**
* Multiple routes resolve to \App\Http\Controllers\Api\BusinessOsController::approveKnowledgeSource, so this export is a
* dictionary keyed by URI rather than a callable. Call a specific route with `approveKnowledgeSource['<uri>'](...)`,
* or import the route by name from your generated `routes/` directory.
*/
export const approveKnowledgeSource = {
    '/api/mobile/v1/business-os/knowledge-sources/{knowledgeSource}/approve': approveKnowledgeSource1e8bf14d0f8dc3df903ee913c2941f29,
    '/api/v1/business-os/knowledge-sources/{knowledgeSource}/approve': approveKnowledgeSourcef248cb491412c7d6447dcc1c81c89544,
}

/**
* @see \App\Http\Controllers\Api\BusinessOsController::deleteKnowledgeSource
* @see app/Http/Controllers/Api/BusinessOsController.php:342
* @route '/api/mobile/v1/business-os/knowledge-sources/{knowledgeSource}'
*/
const deleteKnowledgeSource96f415374d9004506f1e09d4daac08be = (args: { knowledgeSource: number | { id: number } } | [knowledgeSource: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: deleteKnowledgeSource96f415374d9004506f1e09d4daac08be.url(args, options),
    method: 'delete',
})

deleteKnowledgeSource96f415374d9004506f1e09d4daac08be.definition = {
    methods: ["delete"],
    url: '/api/mobile/v1/business-os/knowledge-sources/{knowledgeSource}',
} satisfies RouteDefinition<["delete"]>

/**
* @see \App\Http\Controllers\Api\BusinessOsController::deleteKnowledgeSource
* @see app/Http/Controllers/Api/BusinessOsController.php:342
* @route '/api/mobile/v1/business-os/knowledge-sources/{knowledgeSource}'
*/
deleteKnowledgeSource96f415374d9004506f1e09d4daac08be.url = (args: { knowledgeSource: number | { id: number } } | [knowledgeSource: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { knowledgeSource: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { knowledgeSource: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            knowledgeSource: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        knowledgeSource: typeof args.knowledgeSource === 'object'
        ? args.knowledgeSource.id
        : args.knowledgeSource,
    }

    return deleteKnowledgeSource96f415374d9004506f1e09d4daac08be.definition.url
            .replace('{knowledgeSource}', parsedArgs.knowledgeSource.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\BusinessOsController::deleteKnowledgeSource
* @see app/Http/Controllers/Api/BusinessOsController.php:342
* @route '/api/mobile/v1/business-os/knowledge-sources/{knowledgeSource}'
*/
deleteKnowledgeSource96f415374d9004506f1e09d4daac08be.delete = (args: { knowledgeSource: number | { id: number } } | [knowledgeSource: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: deleteKnowledgeSource96f415374d9004506f1e09d4daac08be.url(args, options),
    method: 'delete',
})

/**
* @see \App\Http\Controllers\Api\BusinessOsController::deleteKnowledgeSource
* @see app/Http/Controllers/Api/BusinessOsController.php:342
* @route '/api/mobile/v1/business-os/knowledge-sources/{knowledgeSource}'
*/
const deleteKnowledgeSource96f415374d9004506f1e09d4daac08beForm = (args: { knowledgeSource: number | { id: number } } | [knowledgeSource: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: deleteKnowledgeSource96f415374d9004506f1e09d4daac08be.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\BusinessOsController::deleteKnowledgeSource
* @see app/Http/Controllers/Api/BusinessOsController.php:342
* @route '/api/mobile/v1/business-os/knowledge-sources/{knowledgeSource}'
*/
deleteKnowledgeSource96f415374d9004506f1e09d4daac08beForm.delete = (args: { knowledgeSource: number | { id: number } } | [knowledgeSource: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: deleteKnowledgeSource96f415374d9004506f1e09d4daac08be.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

deleteKnowledgeSource96f415374d9004506f1e09d4daac08be.form = deleteKnowledgeSource96f415374d9004506f1e09d4daac08beForm
/**
* @see \App\Http\Controllers\Api\BusinessOsController::deleteKnowledgeSource
* @see app/Http/Controllers/Api/BusinessOsController.php:342
* @route '/api/v1/business-os/knowledge-sources/{knowledgeSource}'
*/
const deleteKnowledgeSource9d958eba53e63cadd6c3a37b22f83821 = (args: { knowledgeSource: number | { id: number } } | [knowledgeSource: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: deleteKnowledgeSource9d958eba53e63cadd6c3a37b22f83821.url(args, options),
    method: 'delete',
})

deleteKnowledgeSource9d958eba53e63cadd6c3a37b22f83821.definition = {
    methods: ["delete"],
    url: '/api/v1/business-os/knowledge-sources/{knowledgeSource}',
} satisfies RouteDefinition<["delete"]>

/**
* @see \App\Http\Controllers\Api\BusinessOsController::deleteKnowledgeSource
* @see app/Http/Controllers/Api/BusinessOsController.php:342
* @route '/api/v1/business-os/knowledge-sources/{knowledgeSource}'
*/
deleteKnowledgeSource9d958eba53e63cadd6c3a37b22f83821.url = (args: { knowledgeSource: number | { id: number } } | [knowledgeSource: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { knowledgeSource: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { knowledgeSource: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            knowledgeSource: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        knowledgeSource: typeof args.knowledgeSource === 'object'
        ? args.knowledgeSource.id
        : args.knowledgeSource,
    }

    return deleteKnowledgeSource9d958eba53e63cadd6c3a37b22f83821.definition.url
            .replace('{knowledgeSource}', parsedArgs.knowledgeSource.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\BusinessOsController::deleteKnowledgeSource
* @see app/Http/Controllers/Api/BusinessOsController.php:342
* @route '/api/v1/business-os/knowledge-sources/{knowledgeSource}'
*/
deleteKnowledgeSource9d958eba53e63cadd6c3a37b22f83821.delete = (args: { knowledgeSource: number | { id: number } } | [knowledgeSource: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: deleteKnowledgeSource9d958eba53e63cadd6c3a37b22f83821.url(args, options),
    method: 'delete',
})

/**
* @see \App\Http\Controllers\Api\BusinessOsController::deleteKnowledgeSource
* @see app/Http/Controllers/Api/BusinessOsController.php:342
* @route '/api/v1/business-os/knowledge-sources/{knowledgeSource}'
*/
const deleteKnowledgeSource9d958eba53e63cadd6c3a37b22f83821Form = (args: { knowledgeSource: number | { id: number } } | [knowledgeSource: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: deleteKnowledgeSource9d958eba53e63cadd6c3a37b22f83821.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\BusinessOsController::deleteKnowledgeSource
* @see app/Http/Controllers/Api/BusinessOsController.php:342
* @route '/api/v1/business-os/knowledge-sources/{knowledgeSource}'
*/
deleteKnowledgeSource9d958eba53e63cadd6c3a37b22f83821Form.delete = (args: { knowledgeSource: number | { id: number } } | [knowledgeSource: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: deleteKnowledgeSource9d958eba53e63cadd6c3a37b22f83821.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

deleteKnowledgeSource9d958eba53e63cadd6c3a37b22f83821.form = deleteKnowledgeSource9d958eba53e63cadd6c3a37b22f83821Form

/**
* Multiple routes resolve to \App\Http\Controllers\Api\BusinessOsController::deleteKnowledgeSource, so this export is a
* dictionary keyed by URI rather than a callable. Call a specific route with `deleteKnowledgeSource['<uri>'](...)`,
* or import the route by name from your generated `routes/` directory.
*/
export const deleteKnowledgeSource = {
    '/api/mobile/v1/business-os/knowledge-sources/{knowledgeSource}': deleteKnowledgeSource96f415374d9004506f1e09d4daac08be,
    '/api/v1/business-os/knowledge-sources/{knowledgeSource}': deleteKnowledgeSource9d958eba53e63cadd6c3a37b22f83821,
}

/**
* @see \App\Http\Controllers\Api\BusinessOsController::reindexKnowledgeSource
* @see app/Http/Controllers/Api/BusinessOsController.php:364
* @route '/api/mobile/v1/business-os/knowledge-sources/{knowledgeSource}/reindex'
*/
const reindexKnowledgeSource1b66d1e68778a046cd4749b8eb754a9b = (args: { knowledgeSource: number | { id: number } } | [knowledgeSource: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: reindexKnowledgeSource1b66d1e68778a046cd4749b8eb754a9b.url(args, options),
    method: 'post',
})

reindexKnowledgeSource1b66d1e68778a046cd4749b8eb754a9b.definition = {
    methods: ["post"],
    url: '/api/mobile/v1/business-os/knowledge-sources/{knowledgeSource}/reindex',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\BusinessOsController::reindexKnowledgeSource
* @see app/Http/Controllers/Api/BusinessOsController.php:364
* @route '/api/mobile/v1/business-os/knowledge-sources/{knowledgeSource}/reindex'
*/
reindexKnowledgeSource1b66d1e68778a046cd4749b8eb754a9b.url = (args: { knowledgeSource: number | { id: number } } | [knowledgeSource: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { knowledgeSource: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { knowledgeSource: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            knowledgeSource: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        knowledgeSource: typeof args.knowledgeSource === 'object'
        ? args.knowledgeSource.id
        : args.knowledgeSource,
    }

    return reindexKnowledgeSource1b66d1e68778a046cd4749b8eb754a9b.definition.url
            .replace('{knowledgeSource}', parsedArgs.knowledgeSource.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\BusinessOsController::reindexKnowledgeSource
* @see app/Http/Controllers/Api/BusinessOsController.php:364
* @route '/api/mobile/v1/business-os/knowledge-sources/{knowledgeSource}/reindex'
*/
reindexKnowledgeSource1b66d1e68778a046cd4749b8eb754a9b.post = (args: { knowledgeSource: number | { id: number } } | [knowledgeSource: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: reindexKnowledgeSource1b66d1e68778a046cd4749b8eb754a9b.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\BusinessOsController::reindexKnowledgeSource
* @see app/Http/Controllers/Api/BusinessOsController.php:364
* @route '/api/mobile/v1/business-os/knowledge-sources/{knowledgeSource}/reindex'
*/
const reindexKnowledgeSource1b66d1e68778a046cd4749b8eb754a9bForm = (args: { knowledgeSource: number | { id: number } } | [knowledgeSource: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: reindexKnowledgeSource1b66d1e68778a046cd4749b8eb754a9b.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\BusinessOsController::reindexKnowledgeSource
* @see app/Http/Controllers/Api/BusinessOsController.php:364
* @route '/api/mobile/v1/business-os/knowledge-sources/{knowledgeSource}/reindex'
*/
reindexKnowledgeSource1b66d1e68778a046cd4749b8eb754a9bForm.post = (args: { knowledgeSource: number | { id: number } } | [knowledgeSource: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: reindexKnowledgeSource1b66d1e68778a046cd4749b8eb754a9b.url(args, options),
    method: 'post',
})

reindexKnowledgeSource1b66d1e68778a046cd4749b8eb754a9b.form = reindexKnowledgeSource1b66d1e68778a046cd4749b8eb754a9bForm
/**
* @see \App\Http\Controllers\Api\BusinessOsController::reindexKnowledgeSource
* @see app/Http/Controllers/Api/BusinessOsController.php:364
* @route '/api/v1/business-os/knowledge-sources/{knowledgeSource}/reindex'
*/
const reindexKnowledgeSource5671d04a81204a4437a049639477ae8a = (args: { knowledgeSource: number | { id: number } } | [knowledgeSource: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: reindexKnowledgeSource5671d04a81204a4437a049639477ae8a.url(args, options),
    method: 'post',
})

reindexKnowledgeSource5671d04a81204a4437a049639477ae8a.definition = {
    methods: ["post"],
    url: '/api/v1/business-os/knowledge-sources/{knowledgeSource}/reindex',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\BusinessOsController::reindexKnowledgeSource
* @see app/Http/Controllers/Api/BusinessOsController.php:364
* @route '/api/v1/business-os/knowledge-sources/{knowledgeSource}/reindex'
*/
reindexKnowledgeSource5671d04a81204a4437a049639477ae8a.url = (args: { knowledgeSource: number | { id: number } } | [knowledgeSource: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { knowledgeSource: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { knowledgeSource: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            knowledgeSource: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        knowledgeSource: typeof args.knowledgeSource === 'object'
        ? args.knowledgeSource.id
        : args.knowledgeSource,
    }

    return reindexKnowledgeSource5671d04a81204a4437a049639477ae8a.definition.url
            .replace('{knowledgeSource}', parsedArgs.knowledgeSource.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\BusinessOsController::reindexKnowledgeSource
* @see app/Http/Controllers/Api/BusinessOsController.php:364
* @route '/api/v1/business-os/knowledge-sources/{knowledgeSource}/reindex'
*/
reindexKnowledgeSource5671d04a81204a4437a049639477ae8a.post = (args: { knowledgeSource: number | { id: number } } | [knowledgeSource: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: reindexKnowledgeSource5671d04a81204a4437a049639477ae8a.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\BusinessOsController::reindexKnowledgeSource
* @see app/Http/Controllers/Api/BusinessOsController.php:364
* @route '/api/v1/business-os/knowledge-sources/{knowledgeSource}/reindex'
*/
const reindexKnowledgeSource5671d04a81204a4437a049639477ae8aForm = (args: { knowledgeSource: number | { id: number } } | [knowledgeSource: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: reindexKnowledgeSource5671d04a81204a4437a049639477ae8a.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\BusinessOsController::reindexKnowledgeSource
* @see app/Http/Controllers/Api/BusinessOsController.php:364
* @route '/api/v1/business-os/knowledge-sources/{knowledgeSource}/reindex'
*/
reindexKnowledgeSource5671d04a81204a4437a049639477ae8aForm.post = (args: { knowledgeSource: number | { id: number } } | [knowledgeSource: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: reindexKnowledgeSource5671d04a81204a4437a049639477ae8a.url(args, options),
    method: 'post',
})

reindexKnowledgeSource5671d04a81204a4437a049639477ae8a.form = reindexKnowledgeSource5671d04a81204a4437a049639477ae8aForm

/**
* Multiple routes resolve to \App\Http\Controllers\Api\BusinessOsController::reindexKnowledgeSource, so this export is a
* dictionary keyed by URI rather than a callable. Call a specific route with `reindexKnowledgeSource['<uri>'](...)`,
* or import the route by name from your generated `routes/` directory.
*/
export const reindexKnowledgeSource = {
    '/api/mobile/v1/business-os/knowledge-sources/{knowledgeSource}/reindex': reindexKnowledgeSource1b66d1e68778a046cd4749b8eb754a9b,
    '/api/v1/business-os/knowledge-sources/{knowledgeSource}/reindex': reindexKnowledgeSource5671d04a81204a4437a049639477ae8a,
}

/**
* @see \App\Http\Controllers\Api\BusinessOsController::savePipeline
* @see app/Http/Controllers/Api/BusinessOsController.php:392
* @route '/api/mobile/v1/business-os/pipelines'
*/
const savePipeline7e6cd550d523eb8d97f37e35b32e9eb4 = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: savePipeline7e6cd550d523eb8d97f37e35b32e9eb4.url(options),
    method: 'post',
})

savePipeline7e6cd550d523eb8d97f37e35b32e9eb4.definition = {
    methods: ["post"],
    url: '/api/mobile/v1/business-os/pipelines',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\BusinessOsController::savePipeline
* @see app/Http/Controllers/Api/BusinessOsController.php:392
* @route '/api/mobile/v1/business-os/pipelines'
*/
savePipeline7e6cd550d523eb8d97f37e35b32e9eb4.url = (options?: RouteQueryOptions) => {
    return savePipeline7e6cd550d523eb8d97f37e35b32e9eb4.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\BusinessOsController::savePipeline
* @see app/Http/Controllers/Api/BusinessOsController.php:392
* @route '/api/mobile/v1/business-os/pipelines'
*/
savePipeline7e6cd550d523eb8d97f37e35b32e9eb4.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: savePipeline7e6cd550d523eb8d97f37e35b32e9eb4.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\BusinessOsController::savePipeline
* @see app/Http/Controllers/Api/BusinessOsController.php:392
* @route '/api/mobile/v1/business-os/pipelines'
*/
const savePipeline7e6cd550d523eb8d97f37e35b32e9eb4Form = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: savePipeline7e6cd550d523eb8d97f37e35b32e9eb4.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\BusinessOsController::savePipeline
* @see app/Http/Controllers/Api/BusinessOsController.php:392
* @route '/api/mobile/v1/business-os/pipelines'
*/
savePipeline7e6cd550d523eb8d97f37e35b32e9eb4Form.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: savePipeline7e6cd550d523eb8d97f37e35b32e9eb4.url(options),
    method: 'post',
})

savePipeline7e6cd550d523eb8d97f37e35b32e9eb4.form = savePipeline7e6cd550d523eb8d97f37e35b32e9eb4Form
/**
* @see \App\Http\Controllers\Api\BusinessOsController::savePipeline
* @see app/Http/Controllers/Api/BusinessOsController.php:392
* @route '/api/v1/business-os/pipelines'
*/
const savePipelined5d3d440fddac15b3d33e126d3ac3c83 = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: savePipelined5d3d440fddac15b3d33e126d3ac3c83.url(options),
    method: 'post',
})

savePipelined5d3d440fddac15b3d33e126d3ac3c83.definition = {
    methods: ["post"],
    url: '/api/v1/business-os/pipelines',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\BusinessOsController::savePipeline
* @see app/Http/Controllers/Api/BusinessOsController.php:392
* @route '/api/v1/business-os/pipelines'
*/
savePipelined5d3d440fddac15b3d33e126d3ac3c83.url = (options?: RouteQueryOptions) => {
    return savePipelined5d3d440fddac15b3d33e126d3ac3c83.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\BusinessOsController::savePipeline
* @see app/Http/Controllers/Api/BusinessOsController.php:392
* @route '/api/v1/business-os/pipelines'
*/
savePipelined5d3d440fddac15b3d33e126d3ac3c83.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: savePipelined5d3d440fddac15b3d33e126d3ac3c83.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\BusinessOsController::savePipeline
* @see app/Http/Controllers/Api/BusinessOsController.php:392
* @route '/api/v1/business-os/pipelines'
*/
const savePipelined5d3d440fddac15b3d33e126d3ac3c83Form = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: savePipelined5d3d440fddac15b3d33e126d3ac3c83.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\BusinessOsController::savePipeline
* @see app/Http/Controllers/Api/BusinessOsController.php:392
* @route '/api/v1/business-os/pipelines'
*/
savePipelined5d3d440fddac15b3d33e126d3ac3c83Form.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: savePipelined5d3d440fddac15b3d33e126d3ac3c83.url(options),
    method: 'post',
})

savePipelined5d3d440fddac15b3d33e126d3ac3c83.form = savePipelined5d3d440fddac15b3d33e126d3ac3c83Form

/**
* Multiple routes resolve to \App\Http\Controllers\Api\BusinessOsController::savePipeline, so this export is a
* dictionary keyed by URI rather than a callable. Call a specific route with `savePipeline['<uri>'](...)`,
* or import the route by name from your generated `routes/` directory.
*/
export const savePipeline = {
    '/api/mobile/v1/business-os/pipelines': savePipeline7e6cd550d523eb8d97f37e35b32e9eb4,
    '/api/v1/business-os/pipelines': savePipelined5d3d440fddac15b3d33e126d3ac3c83,
}

/**
* @see \App\Http\Controllers\Api\BusinessOsController::saveOpportunity
* @see app/Http/Controllers/Api/BusinessOsController.php:427
* @route '/api/mobile/v1/business-os/opportunities'
*/
const saveOpportunity0a91a644ba7dd2489d3731d7f0adb130 = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: saveOpportunity0a91a644ba7dd2489d3731d7f0adb130.url(options),
    method: 'post',
})

saveOpportunity0a91a644ba7dd2489d3731d7f0adb130.definition = {
    methods: ["post"],
    url: '/api/mobile/v1/business-os/opportunities',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\BusinessOsController::saveOpportunity
* @see app/Http/Controllers/Api/BusinessOsController.php:427
* @route '/api/mobile/v1/business-os/opportunities'
*/
saveOpportunity0a91a644ba7dd2489d3731d7f0adb130.url = (options?: RouteQueryOptions) => {
    return saveOpportunity0a91a644ba7dd2489d3731d7f0adb130.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\BusinessOsController::saveOpportunity
* @see app/Http/Controllers/Api/BusinessOsController.php:427
* @route '/api/mobile/v1/business-os/opportunities'
*/
saveOpportunity0a91a644ba7dd2489d3731d7f0adb130.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: saveOpportunity0a91a644ba7dd2489d3731d7f0adb130.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\BusinessOsController::saveOpportunity
* @see app/Http/Controllers/Api/BusinessOsController.php:427
* @route '/api/mobile/v1/business-os/opportunities'
*/
const saveOpportunity0a91a644ba7dd2489d3731d7f0adb130Form = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: saveOpportunity0a91a644ba7dd2489d3731d7f0adb130.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\BusinessOsController::saveOpportunity
* @see app/Http/Controllers/Api/BusinessOsController.php:427
* @route '/api/mobile/v1/business-os/opportunities'
*/
saveOpportunity0a91a644ba7dd2489d3731d7f0adb130Form.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: saveOpportunity0a91a644ba7dd2489d3731d7f0adb130.url(options),
    method: 'post',
})

saveOpportunity0a91a644ba7dd2489d3731d7f0adb130.form = saveOpportunity0a91a644ba7dd2489d3731d7f0adb130Form
/**
* @see \App\Http\Controllers\Api\BusinessOsController::saveOpportunity
* @see app/Http/Controllers/Api/BusinessOsController.php:427
* @route '/api/v1/business-os/opportunities'
*/
const saveOpportunitybb546f10cd950ba5e5f4dfd29cd1ea41 = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: saveOpportunitybb546f10cd950ba5e5f4dfd29cd1ea41.url(options),
    method: 'post',
})

saveOpportunitybb546f10cd950ba5e5f4dfd29cd1ea41.definition = {
    methods: ["post"],
    url: '/api/v1/business-os/opportunities',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\BusinessOsController::saveOpportunity
* @see app/Http/Controllers/Api/BusinessOsController.php:427
* @route '/api/v1/business-os/opportunities'
*/
saveOpportunitybb546f10cd950ba5e5f4dfd29cd1ea41.url = (options?: RouteQueryOptions) => {
    return saveOpportunitybb546f10cd950ba5e5f4dfd29cd1ea41.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\BusinessOsController::saveOpportunity
* @see app/Http/Controllers/Api/BusinessOsController.php:427
* @route '/api/v1/business-os/opportunities'
*/
saveOpportunitybb546f10cd950ba5e5f4dfd29cd1ea41.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: saveOpportunitybb546f10cd950ba5e5f4dfd29cd1ea41.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\BusinessOsController::saveOpportunity
* @see app/Http/Controllers/Api/BusinessOsController.php:427
* @route '/api/v1/business-os/opportunities'
*/
const saveOpportunitybb546f10cd950ba5e5f4dfd29cd1ea41Form = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: saveOpportunitybb546f10cd950ba5e5f4dfd29cd1ea41.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\BusinessOsController::saveOpportunity
* @see app/Http/Controllers/Api/BusinessOsController.php:427
* @route '/api/v1/business-os/opportunities'
*/
saveOpportunitybb546f10cd950ba5e5f4dfd29cd1ea41Form.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: saveOpportunitybb546f10cd950ba5e5f4dfd29cd1ea41.url(options),
    method: 'post',
})

saveOpportunitybb546f10cd950ba5e5f4dfd29cd1ea41.form = saveOpportunitybb546f10cd950ba5e5f4dfd29cd1ea41Form

/**
* Multiple routes resolve to \App\Http\Controllers\Api\BusinessOsController::saveOpportunity, so this export is a
* dictionary keyed by URI rather than a callable. Call a specific route with `saveOpportunity['<uri>'](...)`,
* or import the route by name from your generated `routes/` directory.
*/
export const saveOpportunity = {
    '/api/mobile/v1/business-os/opportunities': saveOpportunity0a91a644ba7dd2489d3731d7f0adb130,
    '/api/v1/business-os/opportunities': saveOpportunitybb546f10cd950ba5e5f4dfd29cd1ea41,
}

/**
* @see \App\Http\Controllers\Api\BusinessOsController::convertLead
* @see app/Http/Controllers/Api/BusinessOsController.php:459
* @route '/api/mobile/v1/business-os/leads/{lead}/convert'
*/
const convertLeadf422864525ba426983f8383a98f0a6f8 = (args: { lead: number | { id: number } } | [lead: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: convertLeadf422864525ba426983f8383a98f0a6f8.url(args, options),
    method: 'post',
})

convertLeadf422864525ba426983f8383a98f0a6f8.definition = {
    methods: ["post"],
    url: '/api/mobile/v1/business-os/leads/{lead}/convert',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\BusinessOsController::convertLead
* @see app/Http/Controllers/Api/BusinessOsController.php:459
* @route '/api/mobile/v1/business-os/leads/{lead}/convert'
*/
convertLeadf422864525ba426983f8383a98f0a6f8.url = (args: { lead: number | { id: number } } | [lead: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { lead: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { lead: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            lead: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        lead: typeof args.lead === 'object'
        ? args.lead.id
        : args.lead,
    }

    return convertLeadf422864525ba426983f8383a98f0a6f8.definition.url
            .replace('{lead}', parsedArgs.lead.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\BusinessOsController::convertLead
* @see app/Http/Controllers/Api/BusinessOsController.php:459
* @route '/api/mobile/v1/business-os/leads/{lead}/convert'
*/
convertLeadf422864525ba426983f8383a98f0a6f8.post = (args: { lead: number | { id: number } } | [lead: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: convertLeadf422864525ba426983f8383a98f0a6f8.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\BusinessOsController::convertLead
* @see app/Http/Controllers/Api/BusinessOsController.php:459
* @route '/api/mobile/v1/business-os/leads/{lead}/convert'
*/
const convertLeadf422864525ba426983f8383a98f0a6f8Form = (args: { lead: number | { id: number } } | [lead: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: convertLeadf422864525ba426983f8383a98f0a6f8.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\BusinessOsController::convertLead
* @see app/Http/Controllers/Api/BusinessOsController.php:459
* @route '/api/mobile/v1/business-os/leads/{lead}/convert'
*/
convertLeadf422864525ba426983f8383a98f0a6f8Form.post = (args: { lead: number | { id: number } } | [lead: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: convertLeadf422864525ba426983f8383a98f0a6f8.url(args, options),
    method: 'post',
})

convertLeadf422864525ba426983f8383a98f0a6f8.form = convertLeadf422864525ba426983f8383a98f0a6f8Form
/**
* @see \App\Http\Controllers\Api\BusinessOsController::convertLead
* @see app/Http/Controllers/Api/BusinessOsController.php:459
* @route '/api/v1/business-os/leads/{lead}/convert'
*/
const convertLead3736119b49387d675dad2249f4173c0f = (args: { lead: number | { id: number } } | [lead: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: convertLead3736119b49387d675dad2249f4173c0f.url(args, options),
    method: 'post',
})

convertLead3736119b49387d675dad2249f4173c0f.definition = {
    methods: ["post"],
    url: '/api/v1/business-os/leads/{lead}/convert',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\BusinessOsController::convertLead
* @see app/Http/Controllers/Api/BusinessOsController.php:459
* @route '/api/v1/business-os/leads/{lead}/convert'
*/
convertLead3736119b49387d675dad2249f4173c0f.url = (args: { lead: number | { id: number } } | [lead: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { lead: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { lead: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            lead: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        lead: typeof args.lead === 'object'
        ? args.lead.id
        : args.lead,
    }

    return convertLead3736119b49387d675dad2249f4173c0f.definition.url
            .replace('{lead}', parsedArgs.lead.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\BusinessOsController::convertLead
* @see app/Http/Controllers/Api/BusinessOsController.php:459
* @route '/api/v1/business-os/leads/{lead}/convert'
*/
convertLead3736119b49387d675dad2249f4173c0f.post = (args: { lead: number | { id: number } } | [lead: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: convertLead3736119b49387d675dad2249f4173c0f.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\BusinessOsController::convertLead
* @see app/Http/Controllers/Api/BusinessOsController.php:459
* @route '/api/v1/business-os/leads/{lead}/convert'
*/
const convertLead3736119b49387d675dad2249f4173c0fForm = (args: { lead: number | { id: number } } | [lead: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: convertLead3736119b49387d675dad2249f4173c0f.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\BusinessOsController::convertLead
* @see app/Http/Controllers/Api/BusinessOsController.php:459
* @route '/api/v1/business-os/leads/{lead}/convert'
*/
convertLead3736119b49387d675dad2249f4173c0fForm.post = (args: { lead: number | { id: number } } | [lead: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: convertLead3736119b49387d675dad2249f4173c0f.url(args, options),
    method: 'post',
})

convertLead3736119b49387d675dad2249f4173c0f.form = convertLead3736119b49387d675dad2249f4173c0fForm

/**
* Multiple routes resolve to \App\Http\Controllers\Api\BusinessOsController::convertLead, so this export is a
* dictionary keyed by URI rather than a callable. Call a specific route with `convertLead['<uri>'](...)`,
* or import the route by name from your generated `routes/` directory.
*/
export const convertLead = {
    '/api/mobile/v1/business-os/leads/{lead}/convert': convertLeadf422864525ba426983f8383a98f0a6f8,
    '/api/v1/business-os/leads/{lead}/convert': convertLead3736119b49387d675dad2249f4173c0f,
}

/**
* @see \App\Http\Controllers\Api\BusinessOsController::convertOpportunity
* @see app/Http/Controllers/Api/BusinessOsController.php:491
* @route '/api/mobile/v1/business-os/opportunities/{opportunity}/convert'
*/
const convertOpportunityedb2abc21bbf8b4f5ce14e9cf07fa711 = (args: { opportunity: number | { id: number } } | [opportunity: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: convertOpportunityedb2abc21bbf8b4f5ce14e9cf07fa711.url(args, options),
    method: 'post',
})

convertOpportunityedb2abc21bbf8b4f5ce14e9cf07fa711.definition = {
    methods: ["post"],
    url: '/api/mobile/v1/business-os/opportunities/{opportunity}/convert',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\BusinessOsController::convertOpportunity
* @see app/Http/Controllers/Api/BusinessOsController.php:491
* @route '/api/mobile/v1/business-os/opportunities/{opportunity}/convert'
*/
convertOpportunityedb2abc21bbf8b4f5ce14e9cf07fa711.url = (args: { opportunity: number | { id: number } } | [opportunity: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { opportunity: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { opportunity: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            opportunity: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        opportunity: typeof args.opportunity === 'object'
        ? args.opportunity.id
        : args.opportunity,
    }

    return convertOpportunityedb2abc21bbf8b4f5ce14e9cf07fa711.definition.url
            .replace('{opportunity}', parsedArgs.opportunity.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\BusinessOsController::convertOpportunity
* @see app/Http/Controllers/Api/BusinessOsController.php:491
* @route '/api/mobile/v1/business-os/opportunities/{opportunity}/convert'
*/
convertOpportunityedb2abc21bbf8b4f5ce14e9cf07fa711.post = (args: { opportunity: number | { id: number } } | [opportunity: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: convertOpportunityedb2abc21bbf8b4f5ce14e9cf07fa711.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\BusinessOsController::convertOpportunity
* @see app/Http/Controllers/Api/BusinessOsController.php:491
* @route '/api/mobile/v1/business-os/opportunities/{opportunity}/convert'
*/
const convertOpportunityedb2abc21bbf8b4f5ce14e9cf07fa711Form = (args: { opportunity: number | { id: number } } | [opportunity: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: convertOpportunityedb2abc21bbf8b4f5ce14e9cf07fa711.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\BusinessOsController::convertOpportunity
* @see app/Http/Controllers/Api/BusinessOsController.php:491
* @route '/api/mobile/v1/business-os/opportunities/{opportunity}/convert'
*/
convertOpportunityedb2abc21bbf8b4f5ce14e9cf07fa711Form.post = (args: { opportunity: number | { id: number } } | [opportunity: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: convertOpportunityedb2abc21bbf8b4f5ce14e9cf07fa711.url(args, options),
    method: 'post',
})

convertOpportunityedb2abc21bbf8b4f5ce14e9cf07fa711.form = convertOpportunityedb2abc21bbf8b4f5ce14e9cf07fa711Form
/**
* @see \App\Http\Controllers\Api\BusinessOsController::convertOpportunity
* @see app/Http/Controllers/Api/BusinessOsController.php:491
* @route '/api/v1/business-os/opportunities/{opportunity}/convert'
*/
const convertOpportunity4c02681ee50f1069f7363827d08b4bb4 = (args: { opportunity: number | { id: number } } | [opportunity: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: convertOpportunity4c02681ee50f1069f7363827d08b4bb4.url(args, options),
    method: 'post',
})

convertOpportunity4c02681ee50f1069f7363827d08b4bb4.definition = {
    methods: ["post"],
    url: '/api/v1/business-os/opportunities/{opportunity}/convert',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\BusinessOsController::convertOpportunity
* @see app/Http/Controllers/Api/BusinessOsController.php:491
* @route '/api/v1/business-os/opportunities/{opportunity}/convert'
*/
convertOpportunity4c02681ee50f1069f7363827d08b4bb4.url = (args: { opportunity: number | { id: number } } | [opportunity: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { opportunity: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { opportunity: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            opportunity: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        opportunity: typeof args.opportunity === 'object'
        ? args.opportunity.id
        : args.opportunity,
    }

    return convertOpportunity4c02681ee50f1069f7363827d08b4bb4.definition.url
            .replace('{opportunity}', parsedArgs.opportunity.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\BusinessOsController::convertOpportunity
* @see app/Http/Controllers/Api/BusinessOsController.php:491
* @route '/api/v1/business-os/opportunities/{opportunity}/convert'
*/
convertOpportunity4c02681ee50f1069f7363827d08b4bb4.post = (args: { opportunity: number | { id: number } } | [opportunity: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: convertOpportunity4c02681ee50f1069f7363827d08b4bb4.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\BusinessOsController::convertOpportunity
* @see app/Http/Controllers/Api/BusinessOsController.php:491
* @route '/api/v1/business-os/opportunities/{opportunity}/convert'
*/
const convertOpportunity4c02681ee50f1069f7363827d08b4bb4Form = (args: { opportunity: number | { id: number } } | [opportunity: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: convertOpportunity4c02681ee50f1069f7363827d08b4bb4.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\BusinessOsController::convertOpportunity
* @see app/Http/Controllers/Api/BusinessOsController.php:491
* @route '/api/v1/business-os/opportunities/{opportunity}/convert'
*/
convertOpportunity4c02681ee50f1069f7363827d08b4bb4Form.post = (args: { opportunity: number | { id: number } } | [opportunity: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: convertOpportunity4c02681ee50f1069f7363827d08b4bb4.url(args, options),
    method: 'post',
})

convertOpportunity4c02681ee50f1069f7363827d08b4bb4.form = convertOpportunity4c02681ee50f1069f7363827d08b4bb4Form

/**
* Multiple routes resolve to \App\Http\Controllers\Api\BusinessOsController::convertOpportunity, so this export is a
* dictionary keyed by URI rather than a callable. Call a specific route with `convertOpportunity['<uri>'](...)`,
* or import the route by name from your generated `routes/` directory.
*/
export const convertOpportunity = {
    '/api/mobile/v1/business-os/opportunities/{opportunity}/convert': convertOpportunityedb2abc21bbf8b4f5ce14e9cf07fa711,
    '/api/v1/business-os/opportunities/{opportunity}/convert': convertOpportunity4c02681ee50f1069f7363827d08b4bb4,
}

/**
* @see \App\Http\Controllers\Api\BusinessOsController::saveWorkflow
* @see app/Http/Controllers/Api/BusinessOsController.php:525
* @route '/api/mobile/v1/business-os/workflows'
*/
const saveWorkflow34145a493d36067970f445e98cb52cd2 = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: saveWorkflow34145a493d36067970f445e98cb52cd2.url(options),
    method: 'post',
})

saveWorkflow34145a493d36067970f445e98cb52cd2.definition = {
    methods: ["post"],
    url: '/api/mobile/v1/business-os/workflows',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\BusinessOsController::saveWorkflow
* @see app/Http/Controllers/Api/BusinessOsController.php:525
* @route '/api/mobile/v1/business-os/workflows'
*/
saveWorkflow34145a493d36067970f445e98cb52cd2.url = (options?: RouteQueryOptions) => {
    return saveWorkflow34145a493d36067970f445e98cb52cd2.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\BusinessOsController::saveWorkflow
* @see app/Http/Controllers/Api/BusinessOsController.php:525
* @route '/api/mobile/v1/business-os/workflows'
*/
saveWorkflow34145a493d36067970f445e98cb52cd2.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: saveWorkflow34145a493d36067970f445e98cb52cd2.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\BusinessOsController::saveWorkflow
* @see app/Http/Controllers/Api/BusinessOsController.php:525
* @route '/api/mobile/v1/business-os/workflows'
*/
const saveWorkflow34145a493d36067970f445e98cb52cd2Form = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: saveWorkflow34145a493d36067970f445e98cb52cd2.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\BusinessOsController::saveWorkflow
* @see app/Http/Controllers/Api/BusinessOsController.php:525
* @route '/api/mobile/v1/business-os/workflows'
*/
saveWorkflow34145a493d36067970f445e98cb52cd2Form.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: saveWorkflow34145a493d36067970f445e98cb52cd2.url(options),
    method: 'post',
})

saveWorkflow34145a493d36067970f445e98cb52cd2.form = saveWorkflow34145a493d36067970f445e98cb52cd2Form
/**
* @see \App\Http\Controllers\Api\BusinessOsController::saveWorkflow
* @see app/Http/Controllers/Api/BusinessOsController.php:525
* @route '/api/v1/business-os/workflows'
*/
const saveWorkflow7747ef3a437b24fc78619a82d6ccef60 = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: saveWorkflow7747ef3a437b24fc78619a82d6ccef60.url(options),
    method: 'post',
})

saveWorkflow7747ef3a437b24fc78619a82d6ccef60.definition = {
    methods: ["post"],
    url: '/api/v1/business-os/workflows',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\BusinessOsController::saveWorkflow
* @see app/Http/Controllers/Api/BusinessOsController.php:525
* @route '/api/v1/business-os/workflows'
*/
saveWorkflow7747ef3a437b24fc78619a82d6ccef60.url = (options?: RouteQueryOptions) => {
    return saveWorkflow7747ef3a437b24fc78619a82d6ccef60.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\BusinessOsController::saveWorkflow
* @see app/Http/Controllers/Api/BusinessOsController.php:525
* @route '/api/v1/business-os/workflows'
*/
saveWorkflow7747ef3a437b24fc78619a82d6ccef60.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: saveWorkflow7747ef3a437b24fc78619a82d6ccef60.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\BusinessOsController::saveWorkflow
* @see app/Http/Controllers/Api/BusinessOsController.php:525
* @route '/api/v1/business-os/workflows'
*/
const saveWorkflow7747ef3a437b24fc78619a82d6ccef60Form = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: saveWorkflow7747ef3a437b24fc78619a82d6ccef60.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\BusinessOsController::saveWorkflow
* @see app/Http/Controllers/Api/BusinessOsController.php:525
* @route '/api/v1/business-os/workflows'
*/
saveWorkflow7747ef3a437b24fc78619a82d6ccef60Form.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: saveWorkflow7747ef3a437b24fc78619a82d6ccef60.url(options),
    method: 'post',
})

saveWorkflow7747ef3a437b24fc78619a82d6ccef60.form = saveWorkflow7747ef3a437b24fc78619a82d6ccef60Form

/**
* Multiple routes resolve to \App\Http\Controllers\Api\BusinessOsController::saveWorkflow, so this export is a
* dictionary keyed by URI rather than a callable. Call a specific route with `saveWorkflow['<uri>'](...)`,
* or import the route by name from your generated `routes/` directory.
*/
export const saveWorkflow = {
    '/api/mobile/v1/business-os/workflows': saveWorkflow34145a493d36067970f445e98cb52cd2,
    '/api/v1/business-os/workflows': saveWorkflow7747ef3a437b24fc78619a82d6ccef60,
}

/**
* @see \App\Http\Controllers\Api\BusinessOsController::executeWorkflow
* @see app/Http/Controllers/Api/BusinessOsController.php:669
* @route '/api/mobile/v1/business-os/workflows/{workflow}/execute'
*/
const executeWorkflow17b36a06326f935965b454bef2da0c69 = (args: { workflow: number | { id: number } } | [workflow: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: executeWorkflow17b36a06326f935965b454bef2da0c69.url(args, options),
    method: 'post',
})

executeWorkflow17b36a06326f935965b454bef2da0c69.definition = {
    methods: ["post"],
    url: '/api/mobile/v1/business-os/workflows/{workflow}/execute',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\BusinessOsController::executeWorkflow
* @see app/Http/Controllers/Api/BusinessOsController.php:669
* @route '/api/mobile/v1/business-os/workflows/{workflow}/execute'
*/
executeWorkflow17b36a06326f935965b454bef2da0c69.url = (args: { workflow: number | { id: number } } | [workflow: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { workflow: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { workflow: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            workflow: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        workflow: typeof args.workflow === 'object'
        ? args.workflow.id
        : args.workflow,
    }

    return executeWorkflow17b36a06326f935965b454bef2da0c69.definition.url
            .replace('{workflow}', parsedArgs.workflow.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\BusinessOsController::executeWorkflow
* @see app/Http/Controllers/Api/BusinessOsController.php:669
* @route '/api/mobile/v1/business-os/workflows/{workflow}/execute'
*/
executeWorkflow17b36a06326f935965b454bef2da0c69.post = (args: { workflow: number | { id: number } } | [workflow: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: executeWorkflow17b36a06326f935965b454bef2da0c69.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\BusinessOsController::executeWorkflow
* @see app/Http/Controllers/Api/BusinessOsController.php:669
* @route '/api/mobile/v1/business-os/workflows/{workflow}/execute'
*/
const executeWorkflow17b36a06326f935965b454bef2da0c69Form = (args: { workflow: number | { id: number } } | [workflow: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: executeWorkflow17b36a06326f935965b454bef2da0c69.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\BusinessOsController::executeWorkflow
* @see app/Http/Controllers/Api/BusinessOsController.php:669
* @route '/api/mobile/v1/business-os/workflows/{workflow}/execute'
*/
executeWorkflow17b36a06326f935965b454bef2da0c69Form.post = (args: { workflow: number | { id: number } } | [workflow: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: executeWorkflow17b36a06326f935965b454bef2da0c69.url(args, options),
    method: 'post',
})

executeWorkflow17b36a06326f935965b454bef2da0c69.form = executeWorkflow17b36a06326f935965b454bef2da0c69Form
/**
* @see \App\Http\Controllers\Api\BusinessOsController::executeWorkflow
* @see app/Http/Controllers/Api/BusinessOsController.php:669
* @route '/api/v1/business-os/workflows/{workflow}/execute'
*/
const executeWorkflowb154bdb331423f5170eee3da7543f8e0 = (args: { workflow: number | { id: number } } | [workflow: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: executeWorkflowb154bdb331423f5170eee3da7543f8e0.url(args, options),
    method: 'post',
})

executeWorkflowb154bdb331423f5170eee3da7543f8e0.definition = {
    methods: ["post"],
    url: '/api/v1/business-os/workflows/{workflow}/execute',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\BusinessOsController::executeWorkflow
* @see app/Http/Controllers/Api/BusinessOsController.php:669
* @route '/api/v1/business-os/workflows/{workflow}/execute'
*/
executeWorkflowb154bdb331423f5170eee3da7543f8e0.url = (args: { workflow: number | { id: number } } | [workflow: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { workflow: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { workflow: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            workflow: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        workflow: typeof args.workflow === 'object'
        ? args.workflow.id
        : args.workflow,
    }

    return executeWorkflowb154bdb331423f5170eee3da7543f8e0.definition.url
            .replace('{workflow}', parsedArgs.workflow.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\BusinessOsController::executeWorkflow
* @see app/Http/Controllers/Api/BusinessOsController.php:669
* @route '/api/v1/business-os/workflows/{workflow}/execute'
*/
executeWorkflowb154bdb331423f5170eee3da7543f8e0.post = (args: { workflow: number | { id: number } } | [workflow: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: executeWorkflowb154bdb331423f5170eee3da7543f8e0.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\BusinessOsController::executeWorkflow
* @see app/Http/Controllers/Api/BusinessOsController.php:669
* @route '/api/v1/business-os/workflows/{workflow}/execute'
*/
const executeWorkflowb154bdb331423f5170eee3da7543f8e0Form = (args: { workflow: number | { id: number } } | [workflow: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: executeWorkflowb154bdb331423f5170eee3da7543f8e0.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\BusinessOsController::executeWorkflow
* @see app/Http/Controllers/Api/BusinessOsController.php:669
* @route '/api/v1/business-os/workflows/{workflow}/execute'
*/
executeWorkflowb154bdb331423f5170eee3da7543f8e0Form.post = (args: { workflow: number | { id: number } } | [workflow: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: executeWorkflowb154bdb331423f5170eee3da7543f8e0.url(args, options),
    method: 'post',
})

executeWorkflowb154bdb331423f5170eee3da7543f8e0.form = executeWorkflowb154bdb331423f5170eee3da7543f8e0Form

/**
* Multiple routes resolve to \App\Http\Controllers\Api\BusinessOsController::executeWorkflow, so this export is a
* dictionary keyed by URI rather than a callable. Call a specific route with `executeWorkflow['<uri>'](...)`,
* or import the route by name from your generated `routes/` directory.
*/
export const executeWorkflow = {
    '/api/mobile/v1/business-os/workflows/{workflow}/execute': executeWorkflow17b36a06326f935965b454bef2da0c69,
    '/api/v1/business-os/workflows/{workflow}/execute': executeWorkflowb154bdb331423f5170eee3da7543f8e0,
}

/**
* @see \App\Http\Controllers\Api\BusinessOsController::saveProject
* @see app/Http/Controllers/Api/BusinessOsController.php:557
* @route '/api/mobile/v1/business-os/projects'
*/
const saveProjectf88cacea8aa104237a72ee2f9f991788 = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: saveProjectf88cacea8aa104237a72ee2f9f991788.url(options),
    method: 'post',
})

saveProjectf88cacea8aa104237a72ee2f9f991788.definition = {
    methods: ["post"],
    url: '/api/mobile/v1/business-os/projects',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\BusinessOsController::saveProject
* @see app/Http/Controllers/Api/BusinessOsController.php:557
* @route '/api/mobile/v1/business-os/projects'
*/
saveProjectf88cacea8aa104237a72ee2f9f991788.url = (options?: RouteQueryOptions) => {
    return saveProjectf88cacea8aa104237a72ee2f9f991788.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\BusinessOsController::saveProject
* @see app/Http/Controllers/Api/BusinessOsController.php:557
* @route '/api/mobile/v1/business-os/projects'
*/
saveProjectf88cacea8aa104237a72ee2f9f991788.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: saveProjectf88cacea8aa104237a72ee2f9f991788.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\BusinessOsController::saveProject
* @see app/Http/Controllers/Api/BusinessOsController.php:557
* @route '/api/mobile/v1/business-os/projects'
*/
const saveProjectf88cacea8aa104237a72ee2f9f991788Form = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: saveProjectf88cacea8aa104237a72ee2f9f991788.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\BusinessOsController::saveProject
* @see app/Http/Controllers/Api/BusinessOsController.php:557
* @route '/api/mobile/v1/business-os/projects'
*/
saveProjectf88cacea8aa104237a72ee2f9f991788Form.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: saveProjectf88cacea8aa104237a72ee2f9f991788.url(options),
    method: 'post',
})

saveProjectf88cacea8aa104237a72ee2f9f991788.form = saveProjectf88cacea8aa104237a72ee2f9f991788Form
/**
* @see \App\Http\Controllers\Api\BusinessOsController::saveProject
* @see app/Http/Controllers/Api/BusinessOsController.php:557
* @route '/api/v1/business-os/projects'
*/
const saveProject0a83b3fbacf44bbbf2e29d5306fe87b6 = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: saveProject0a83b3fbacf44bbbf2e29d5306fe87b6.url(options),
    method: 'post',
})

saveProject0a83b3fbacf44bbbf2e29d5306fe87b6.definition = {
    methods: ["post"],
    url: '/api/v1/business-os/projects',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\BusinessOsController::saveProject
* @see app/Http/Controllers/Api/BusinessOsController.php:557
* @route '/api/v1/business-os/projects'
*/
saveProject0a83b3fbacf44bbbf2e29d5306fe87b6.url = (options?: RouteQueryOptions) => {
    return saveProject0a83b3fbacf44bbbf2e29d5306fe87b6.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\BusinessOsController::saveProject
* @see app/Http/Controllers/Api/BusinessOsController.php:557
* @route '/api/v1/business-os/projects'
*/
saveProject0a83b3fbacf44bbbf2e29d5306fe87b6.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: saveProject0a83b3fbacf44bbbf2e29d5306fe87b6.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\BusinessOsController::saveProject
* @see app/Http/Controllers/Api/BusinessOsController.php:557
* @route '/api/v1/business-os/projects'
*/
const saveProject0a83b3fbacf44bbbf2e29d5306fe87b6Form = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: saveProject0a83b3fbacf44bbbf2e29d5306fe87b6.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\BusinessOsController::saveProject
* @see app/Http/Controllers/Api/BusinessOsController.php:557
* @route '/api/v1/business-os/projects'
*/
saveProject0a83b3fbacf44bbbf2e29d5306fe87b6Form.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: saveProject0a83b3fbacf44bbbf2e29d5306fe87b6.url(options),
    method: 'post',
})

saveProject0a83b3fbacf44bbbf2e29d5306fe87b6.form = saveProject0a83b3fbacf44bbbf2e29d5306fe87b6Form

/**
* Multiple routes resolve to \App\Http\Controllers\Api\BusinessOsController::saveProject, so this export is a
* dictionary keyed by URI rather than a callable. Call a specific route with `saveProject['<uri>'](...)`,
* or import the route by name from your generated `routes/` directory.
*/
export const saveProject = {
    '/api/mobile/v1/business-os/projects': saveProjectf88cacea8aa104237a72ee2f9f991788,
    '/api/v1/business-os/projects': saveProject0a83b3fbacf44bbbf2e29d5306fe87b6,
}

/**
* @see \App\Http\Controllers\Api\BusinessOsController::saveProposal
* @see app/Http/Controllers/Api/BusinessOsController.php:592
* @route '/api/mobile/v1/business-os/proposals'
*/
const saveProposal4b35825b2e0abe6372b25df639dccb72 = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: saveProposal4b35825b2e0abe6372b25df639dccb72.url(options),
    method: 'post',
})

saveProposal4b35825b2e0abe6372b25df639dccb72.definition = {
    methods: ["post"],
    url: '/api/mobile/v1/business-os/proposals',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\BusinessOsController::saveProposal
* @see app/Http/Controllers/Api/BusinessOsController.php:592
* @route '/api/mobile/v1/business-os/proposals'
*/
saveProposal4b35825b2e0abe6372b25df639dccb72.url = (options?: RouteQueryOptions) => {
    return saveProposal4b35825b2e0abe6372b25df639dccb72.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\BusinessOsController::saveProposal
* @see app/Http/Controllers/Api/BusinessOsController.php:592
* @route '/api/mobile/v1/business-os/proposals'
*/
saveProposal4b35825b2e0abe6372b25df639dccb72.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: saveProposal4b35825b2e0abe6372b25df639dccb72.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\BusinessOsController::saveProposal
* @see app/Http/Controllers/Api/BusinessOsController.php:592
* @route '/api/mobile/v1/business-os/proposals'
*/
const saveProposal4b35825b2e0abe6372b25df639dccb72Form = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: saveProposal4b35825b2e0abe6372b25df639dccb72.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\BusinessOsController::saveProposal
* @see app/Http/Controllers/Api/BusinessOsController.php:592
* @route '/api/mobile/v1/business-os/proposals'
*/
saveProposal4b35825b2e0abe6372b25df639dccb72Form.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: saveProposal4b35825b2e0abe6372b25df639dccb72.url(options),
    method: 'post',
})

saveProposal4b35825b2e0abe6372b25df639dccb72.form = saveProposal4b35825b2e0abe6372b25df639dccb72Form
/**
* @see \App\Http\Controllers\Api\BusinessOsController::saveProposal
* @see app/Http/Controllers/Api/BusinessOsController.php:592
* @route '/api/v1/business-os/proposals'
*/
const saveProposala100eb7c48299f1f3b1d0a1cdd7cc507 = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: saveProposala100eb7c48299f1f3b1d0a1cdd7cc507.url(options),
    method: 'post',
})

saveProposala100eb7c48299f1f3b1d0a1cdd7cc507.definition = {
    methods: ["post"],
    url: '/api/v1/business-os/proposals',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\BusinessOsController::saveProposal
* @see app/Http/Controllers/Api/BusinessOsController.php:592
* @route '/api/v1/business-os/proposals'
*/
saveProposala100eb7c48299f1f3b1d0a1cdd7cc507.url = (options?: RouteQueryOptions) => {
    return saveProposala100eb7c48299f1f3b1d0a1cdd7cc507.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\BusinessOsController::saveProposal
* @see app/Http/Controllers/Api/BusinessOsController.php:592
* @route '/api/v1/business-os/proposals'
*/
saveProposala100eb7c48299f1f3b1d0a1cdd7cc507.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: saveProposala100eb7c48299f1f3b1d0a1cdd7cc507.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\BusinessOsController::saveProposal
* @see app/Http/Controllers/Api/BusinessOsController.php:592
* @route '/api/v1/business-os/proposals'
*/
const saveProposala100eb7c48299f1f3b1d0a1cdd7cc507Form = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: saveProposala100eb7c48299f1f3b1d0a1cdd7cc507.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\BusinessOsController::saveProposal
* @see app/Http/Controllers/Api/BusinessOsController.php:592
* @route '/api/v1/business-os/proposals'
*/
saveProposala100eb7c48299f1f3b1d0a1cdd7cc507Form.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: saveProposala100eb7c48299f1f3b1d0a1cdd7cc507.url(options),
    method: 'post',
})

saveProposala100eb7c48299f1f3b1d0a1cdd7cc507.form = saveProposala100eb7c48299f1f3b1d0a1cdd7cc507Form

/**
* Multiple routes resolve to \App\Http\Controllers\Api\BusinessOsController::saveProposal, so this export is a
* dictionary keyed by URI rather than a callable. Call a specific route with `saveProposal['<uri>'](...)`,
* or import the route by name from your generated `routes/` directory.
*/
export const saveProposal = {
    '/api/mobile/v1/business-os/proposals': saveProposal4b35825b2e0abe6372b25df639dccb72,
    '/api/v1/business-os/proposals': saveProposala100eb7c48299f1f3b1d0a1cdd7cc507,
}

/**
* @see \App\Http\Controllers\Api\BusinessOsController::convertProposal
* @see app/Http/Controllers/Api/BusinessOsController.php:636
* @route '/api/mobile/v1/business-os/proposals/{proposal}/convert'
*/
const convertProposal99f69a32087ac09d11f7524db09edc68 = (args: { proposal: number | { id: number } } | [proposal: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: convertProposal99f69a32087ac09d11f7524db09edc68.url(args, options),
    method: 'post',
})

convertProposal99f69a32087ac09d11f7524db09edc68.definition = {
    methods: ["post"],
    url: '/api/mobile/v1/business-os/proposals/{proposal}/convert',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\BusinessOsController::convertProposal
* @see app/Http/Controllers/Api/BusinessOsController.php:636
* @route '/api/mobile/v1/business-os/proposals/{proposal}/convert'
*/
convertProposal99f69a32087ac09d11f7524db09edc68.url = (args: { proposal: number | { id: number } } | [proposal: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { proposal: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { proposal: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            proposal: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        proposal: typeof args.proposal === 'object'
        ? args.proposal.id
        : args.proposal,
    }

    return convertProposal99f69a32087ac09d11f7524db09edc68.definition.url
            .replace('{proposal}', parsedArgs.proposal.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\BusinessOsController::convertProposal
* @see app/Http/Controllers/Api/BusinessOsController.php:636
* @route '/api/mobile/v1/business-os/proposals/{proposal}/convert'
*/
convertProposal99f69a32087ac09d11f7524db09edc68.post = (args: { proposal: number | { id: number } } | [proposal: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: convertProposal99f69a32087ac09d11f7524db09edc68.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\BusinessOsController::convertProposal
* @see app/Http/Controllers/Api/BusinessOsController.php:636
* @route '/api/mobile/v1/business-os/proposals/{proposal}/convert'
*/
const convertProposal99f69a32087ac09d11f7524db09edc68Form = (args: { proposal: number | { id: number } } | [proposal: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: convertProposal99f69a32087ac09d11f7524db09edc68.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\BusinessOsController::convertProposal
* @see app/Http/Controllers/Api/BusinessOsController.php:636
* @route '/api/mobile/v1/business-os/proposals/{proposal}/convert'
*/
convertProposal99f69a32087ac09d11f7524db09edc68Form.post = (args: { proposal: number | { id: number } } | [proposal: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: convertProposal99f69a32087ac09d11f7524db09edc68.url(args, options),
    method: 'post',
})

convertProposal99f69a32087ac09d11f7524db09edc68.form = convertProposal99f69a32087ac09d11f7524db09edc68Form
/**
* @see \App\Http\Controllers\Api\BusinessOsController::convertProposal
* @see app/Http/Controllers/Api/BusinessOsController.php:636
* @route '/api/v1/business-os/proposals/{proposal}/convert'
*/
const convertProposalc6bd198f8172696a3d9bfd9789f65136 = (args: { proposal: number | { id: number } } | [proposal: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: convertProposalc6bd198f8172696a3d9bfd9789f65136.url(args, options),
    method: 'post',
})

convertProposalc6bd198f8172696a3d9bfd9789f65136.definition = {
    methods: ["post"],
    url: '/api/v1/business-os/proposals/{proposal}/convert',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\BusinessOsController::convertProposal
* @see app/Http/Controllers/Api/BusinessOsController.php:636
* @route '/api/v1/business-os/proposals/{proposal}/convert'
*/
convertProposalc6bd198f8172696a3d9bfd9789f65136.url = (args: { proposal: number | { id: number } } | [proposal: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { proposal: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { proposal: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            proposal: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        proposal: typeof args.proposal === 'object'
        ? args.proposal.id
        : args.proposal,
    }

    return convertProposalc6bd198f8172696a3d9bfd9789f65136.definition.url
            .replace('{proposal}', parsedArgs.proposal.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\BusinessOsController::convertProposal
* @see app/Http/Controllers/Api/BusinessOsController.php:636
* @route '/api/v1/business-os/proposals/{proposal}/convert'
*/
convertProposalc6bd198f8172696a3d9bfd9789f65136.post = (args: { proposal: number | { id: number } } | [proposal: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: convertProposalc6bd198f8172696a3d9bfd9789f65136.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\BusinessOsController::convertProposal
* @see app/Http/Controllers/Api/BusinessOsController.php:636
* @route '/api/v1/business-os/proposals/{proposal}/convert'
*/
const convertProposalc6bd198f8172696a3d9bfd9789f65136Form = (args: { proposal: number | { id: number } } | [proposal: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: convertProposalc6bd198f8172696a3d9bfd9789f65136.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\BusinessOsController::convertProposal
* @see app/Http/Controllers/Api/BusinessOsController.php:636
* @route '/api/v1/business-os/proposals/{proposal}/convert'
*/
convertProposalc6bd198f8172696a3d9bfd9789f65136Form.post = (args: { proposal: number | { id: number } } | [proposal: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: convertProposalc6bd198f8172696a3d9bfd9789f65136.url(args, options),
    method: 'post',
})

convertProposalc6bd198f8172696a3d9bfd9789f65136.form = convertProposalc6bd198f8172696a3d9bfd9789f65136Form

/**
* Multiple routes resolve to \App\Http\Controllers\Api\BusinessOsController::convertProposal, so this export is a
* dictionary keyed by URI rather than a callable. Call a specific route with `convertProposal['<uri>'](...)`,
* or import the route by name from your generated `routes/` directory.
*/
export const convertProposal = {
    '/api/mobile/v1/business-os/proposals/{proposal}/convert': convertProposal99f69a32087ac09d11f7524db09edc68,
    '/api/v1/business-os/proposals/{proposal}/convert': convertProposalc6bd198f8172696a3d9bfd9789f65136,
}

/**
* @see \App\Http\Controllers\Api\BusinessOsController::changeSubscription
* @see app/Http/Controllers/Api/BusinessOsController.php:682
* @route '/api/mobile/v1/business-os/subscriptions'
*/
const changeSubscription0402604233882cf1da28f2258254a61f = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: changeSubscription0402604233882cf1da28f2258254a61f.url(options),
    method: 'post',
})

changeSubscription0402604233882cf1da28f2258254a61f.definition = {
    methods: ["post"],
    url: '/api/mobile/v1/business-os/subscriptions',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\BusinessOsController::changeSubscription
* @see app/Http/Controllers/Api/BusinessOsController.php:682
* @route '/api/mobile/v1/business-os/subscriptions'
*/
changeSubscription0402604233882cf1da28f2258254a61f.url = (options?: RouteQueryOptions) => {
    return changeSubscription0402604233882cf1da28f2258254a61f.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\BusinessOsController::changeSubscription
* @see app/Http/Controllers/Api/BusinessOsController.php:682
* @route '/api/mobile/v1/business-os/subscriptions'
*/
changeSubscription0402604233882cf1da28f2258254a61f.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: changeSubscription0402604233882cf1da28f2258254a61f.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\BusinessOsController::changeSubscription
* @see app/Http/Controllers/Api/BusinessOsController.php:682
* @route '/api/mobile/v1/business-os/subscriptions'
*/
const changeSubscription0402604233882cf1da28f2258254a61fForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: changeSubscription0402604233882cf1da28f2258254a61f.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\BusinessOsController::changeSubscription
* @see app/Http/Controllers/Api/BusinessOsController.php:682
* @route '/api/mobile/v1/business-os/subscriptions'
*/
changeSubscription0402604233882cf1da28f2258254a61fForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: changeSubscription0402604233882cf1da28f2258254a61f.url(options),
    method: 'post',
})

changeSubscription0402604233882cf1da28f2258254a61f.form = changeSubscription0402604233882cf1da28f2258254a61fForm
/**
* @see \App\Http\Controllers\Api\BusinessOsController::changeSubscription
* @see app/Http/Controllers/Api/BusinessOsController.php:682
* @route '/api/v1/business-os/subscriptions'
*/
const changeSubscriptiona8974ef94b1da13ed0bfda6c638e825f = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: changeSubscriptiona8974ef94b1da13ed0bfda6c638e825f.url(options),
    method: 'post',
})

changeSubscriptiona8974ef94b1da13ed0bfda6c638e825f.definition = {
    methods: ["post"],
    url: '/api/v1/business-os/subscriptions',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\BusinessOsController::changeSubscription
* @see app/Http/Controllers/Api/BusinessOsController.php:682
* @route '/api/v1/business-os/subscriptions'
*/
changeSubscriptiona8974ef94b1da13ed0bfda6c638e825f.url = (options?: RouteQueryOptions) => {
    return changeSubscriptiona8974ef94b1da13ed0bfda6c638e825f.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\BusinessOsController::changeSubscription
* @see app/Http/Controllers/Api/BusinessOsController.php:682
* @route '/api/v1/business-os/subscriptions'
*/
changeSubscriptiona8974ef94b1da13ed0bfda6c638e825f.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: changeSubscriptiona8974ef94b1da13ed0bfda6c638e825f.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\BusinessOsController::changeSubscription
* @see app/Http/Controllers/Api/BusinessOsController.php:682
* @route '/api/v1/business-os/subscriptions'
*/
const changeSubscriptiona8974ef94b1da13ed0bfda6c638e825fForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: changeSubscriptiona8974ef94b1da13ed0bfda6c638e825f.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\BusinessOsController::changeSubscription
* @see app/Http/Controllers/Api/BusinessOsController.php:682
* @route '/api/v1/business-os/subscriptions'
*/
changeSubscriptiona8974ef94b1da13ed0bfda6c638e825fForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: changeSubscriptiona8974ef94b1da13ed0bfda6c638e825f.url(options),
    method: 'post',
})

changeSubscriptiona8974ef94b1da13ed0bfda6c638e825f.form = changeSubscriptiona8974ef94b1da13ed0bfda6c638e825fForm

/**
* Multiple routes resolve to \App\Http\Controllers\Api\BusinessOsController::changeSubscription, so this export is a
* dictionary keyed by URI rather than a callable. Call a specific route with `changeSubscription['<uri>'](...)`,
* or import the route by name from your generated `routes/` directory.
*/
export const changeSubscription = {
    '/api/mobile/v1/business-os/subscriptions': changeSubscription0402604233882cf1da28f2258254a61f,
    '/api/v1/business-os/subscriptions': changeSubscriptiona8974ef94b1da13ed0bfda6c638e825f,
}

/**
* @see \App\Http\Controllers\Api\BusinessOsController::saveTicket
* @see app/Http/Controllers/Api/BusinessOsController.php:717
* @route '/api/mobile/v1/business-os/tickets'
*/
const saveTicket006bce4e779df798aba98ccc875697ef = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: saveTicket006bce4e779df798aba98ccc875697ef.url(options),
    method: 'post',
})

saveTicket006bce4e779df798aba98ccc875697ef.definition = {
    methods: ["post"],
    url: '/api/mobile/v1/business-os/tickets',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\BusinessOsController::saveTicket
* @see app/Http/Controllers/Api/BusinessOsController.php:717
* @route '/api/mobile/v1/business-os/tickets'
*/
saveTicket006bce4e779df798aba98ccc875697ef.url = (options?: RouteQueryOptions) => {
    return saveTicket006bce4e779df798aba98ccc875697ef.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\BusinessOsController::saveTicket
* @see app/Http/Controllers/Api/BusinessOsController.php:717
* @route '/api/mobile/v1/business-os/tickets'
*/
saveTicket006bce4e779df798aba98ccc875697ef.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: saveTicket006bce4e779df798aba98ccc875697ef.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\BusinessOsController::saveTicket
* @see app/Http/Controllers/Api/BusinessOsController.php:717
* @route '/api/mobile/v1/business-os/tickets'
*/
const saveTicket006bce4e779df798aba98ccc875697efForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: saveTicket006bce4e779df798aba98ccc875697ef.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\BusinessOsController::saveTicket
* @see app/Http/Controllers/Api/BusinessOsController.php:717
* @route '/api/mobile/v1/business-os/tickets'
*/
saveTicket006bce4e779df798aba98ccc875697efForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: saveTicket006bce4e779df798aba98ccc875697ef.url(options),
    method: 'post',
})

saveTicket006bce4e779df798aba98ccc875697ef.form = saveTicket006bce4e779df798aba98ccc875697efForm
/**
* @see \App\Http\Controllers\Api\BusinessOsController::saveTicket
* @see app/Http/Controllers/Api/BusinessOsController.php:717
* @route '/api/v1/business-os/tickets'
*/
const saveTicket4253957b7815974c1e7c2b0de34e5665 = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: saveTicket4253957b7815974c1e7c2b0de34e5665.url(options),
    method: 'post',
})

saveTicket4253957b7815974c1e7c2b0de34e5665.definition = {
    methods: ["post"],
    url: '/api/v1/business-os/tickets',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\BusinessOsController::saveTicket
* @see app/Http/Controllers/Api/BusinessOsController.php:717
* @route '/api/v1/business-os/tickets'
*/
saveTicket4253957b7815974c1e7c2b0de34e5665.url = (options?: RouteQueryOptions) => {
    return saveTicket4253957b7815974c1e7c2b0de34e5665.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\BusinessOsController::saveTicket
* @see app/Http/Controllers/Api/BusinessOsController.php:717
* @route '/api/v1/business-os/tickets'
*/
saveTicket4253957b7815974c1e7c2b0de34e5665.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: saveTicket4253957b7815974c1e7c2b0de34e5665.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\BusinessOsController::saveTicket
* @see app/Http/Controllers/Api/BusinessOsController.php:717
* @route '/api/v1/business-os/tickets'
*/
const saveTicket4253957b7815974c1e7c2b0de34e5665Form = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: saveTicket4253957b7815974c1e7c2b0de34e5665.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\BusinessOsController::saveTicket
* @see app/Http/Controllers/Api/BusinessOsController.php:717
* @route '/api/v1/business-os/tickets'
*/
saveTicket4253957b7815974c1e7c2b0de34e5665Form.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: saveTicket4253957b7815974c1e7c2b0de34e5665.url(options),
    method: 'post',
})

saveTicket4253957b7815974c1e7c2b0de34e5665.form = saveTicket4253957b7815974c1e7c2b0de34e5665Form

/**
* Multiple routes resolve to \App\Http\Controllers\Api\BusinessOsController::saveTicket, so this export is a
* dictionary keyed by URI rather than a callable. Call a specific route with `saveTicket['<uri>'](...)`,
* or import the route by name from your generated `routes/` directory.
*/
export const saveTicket = {
    '/api/mobile/v1/business-os/tickets': saveTicket006bce4e779df798aba98ccc875697ef,
    '/api/v1/business-os/tickets': saveTicket4253957b7815974c1e7c2b0de34e5665,
}

/**
* @see \App\Http\Controllers\Api\BusinessOsController::saveFinancialDocument
* @see app/Http/Controllers/Api/BusinessOsController.php:752
* @route '/api/mobile/v1/business-os/financial-documents'
*/
const saveFinancialDocument1907f68e9ace6c96226d78c954d99190 = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: saveFinancialDocument1907f68e9ace6c96226d78c954d99190.url(options),
    method: 'post',
})

saveFinancialDocument1907f68e9ace6c96226d78c954d99190.definition = {
    methods: ["post"],
    url: '/api/mobile/v1/business-os/financial-documents',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\BusinessOsController::saveFinancialDocument
* @see app/Http/Controllers/Api/BusinessOsController.php:752
* @route '/api/mobile/v1/business-os/financial-documents'
*/
saveFinancialDocument1907f68e9ace6c96226d78c954d99190.url = (options?: RouteQueryOptions) => {
    return saveFinancialDocument1907f68e9ace6c96226d78c954d99190.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\BusinessOsController::saveFinancialDocument
* @see app/Http/Controllers/Api/BusinessOsController.php:752
* @route '/api/mobile/v1/business-os/financial-documents'
*/
saveFinancialDocument1907f68e9ace6c96226d78c954d99190.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: saveFinancialDocument1907f68e9ace6c96226d78c954d99190.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\BusinessOsController::saveFinancialDocument
* @see app/Http/Controllers/Api/BusinessOsController.php:752
* @route '/api/mobile/v1/business-os/financial-documents'
*/
const saveFinancialDocument1907f68e9ace6c96226d78c954d99190Form = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: saveFinancialDocument1907f68e9ace6c96226d78c954d99190.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\BusinessOsController::saveFinancialDocument
* @see app/Http/Controllers/Api/BusinessOsController.php:752
* @route '/api/mobile/v1/business-os/financial-documents'
*/
saveFinancialDocument1907f68e9ace6c96226d78c954d99190Form.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: saveFinancialDocument1907f68e9ace6c96226d78c954d99190.url(options),
    method: 'post',
})

saveFinancialDocument1907f68e9ace6c96226d78c954d99190.form = saveFinancialDocument1907f68e9ace6c96226d78c954d99190Form
/**
* @see \App\Http\Controllers\Api\BusinessOsController::saveFinancialDocument
* @see app/Http/Controllers/Api/BusinessOsController.php:752
* @route '/api/v1/business-os/financial-documents'
*/
const saveFinancialDocumentdfaea09839912a21fef6d8b6340aec49 = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: saveFinancialDocumentdfaea09839912a21fef6d8b6340aec49.url(options),
    method: 'post',
})

saveFinancialDocumentdfaea09839912a21fef6d8b6340aec49.definition = {
    methods: ["post"],
    url: '/api/v1/business-os/financial-documents',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\BusinessOsController::saveFinancialDocument
* @see app/Http/Controllers/Api/BusinessOsController.php:752
* @route '/api/v1/business-os/financial-documents'
*/
saveFinancialDocumentdfaea09839912a21fef6d8b6340aec49.url = (options?: RouteQueryOptions) => {
    return saveFinancialDocumentdfaea09839912a21fef6d8b6340aec49.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\BusinessOsController::saveFinancialDocument
* @see app/Http/Controllers/Api/BusinessOsController.php:752
* @route '/api/v1/business-os/financial-documents'
*/
saveFinancialDocumentdfaea09839912a21fef6d8b6340aec49.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: saveFinancialDocumentdfaea09839912a21fef6d8b6340aec49.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\BusinessOsController::saveFinancialDocument
* @see app/Http/Controllers/Api/BusinessOsController.php:752
* @route '/api/v1/business-os/financial-documents'
*/
const saveFinancialDocumentdfaea09839912a21fef6d8b6340aec49Form = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: saveFinancialDocumentdfaea09839912a21fef6d8b6340aec49.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\BusinessOsController::saveFinancialDocument
* @see app/Http/Controllers/Api/BusinessOsController.php:752
* @route '/api/v1/business-os/financial-documents'
*/
saveFinancialDocumentdfaea09839912a21fef6d8b6340aec49Form.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: saveFinancialDocumentdfaea09839912a21fef6d8b6340aec49.url(options),
    method: 'post',
})

saveFinancialDocumentdfaea09839912a21fef6d8b6340aec49.form = saveFinancialDocumentdfaea09839912a21fef6d8b6340aec49Form

/**
* Multiple routes resolve to \App\Http\Controllers\Api\BusinessOsController::saveFinancialDocument, so this export is a
* dictionary keyed by URI rather than a callable. Call a specific route with `saveFinancialDocument['<uri>'](...)`,
* or import the route by name from your generated `routes/` directory.
*/
export const saveFinancialDocument = {
    '/api/mobile/v1/business-os/financial-documents': saveFinancialDocument1907f68e9ace6c96226d78c954d99190,
    '/api/v1/business-os/financial-documents': saveFinancialDocumentdfaea09839912a21fef6d8b6340aec49,
}

/**
* @see \App\Http\Controllers\Api\BusinessOsController::forbidAgentCreation
* @see app/Http/Controllers/Api/BusinessOsController.php:68
* @route '/api/v1/agent'
*/
const forbidAgentCreationa8a456125d420d4edf030b1b2c6f62b0 = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: forbidAgentCreationa8a456125d420d4edf030b1b2c6f62b0.url(options),
    method: 'post',
})

forbidAgentCreationa8a456125d420d4edf030b1b2c6f62b0.definition = {
    methods: ["post"],
    url: '/api/v1/agent',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\BusinessOsController::forbidAgentCreation
* @see app/Http/Controllers/Api/BusinessOsController.php:68
* @route '/api/v1/agent'
*/
forbidAgentCreationa8a456125d420d4edf030b1b2c6f62b0.url = (options?: RouteQueryOptions) => {
    return forbidAgentCreationa8a456125d420d4edf030b1b2c6f62b0.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\BusinessOsController::forbidAgentCreation
* @see app/Http/Controllers/Api/BusinessOsController.php:68
* @route '/api/v1/agent'
*/
forbidAgentCreationa8a456125d420d4edf030b1b2c6f62b0.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: forbidAgentCreationa8a456125d420d4edf030b1b2c6f62b0.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\BusinessOsController::forbidAgentCreation
* @see app/Http/Controllers/Api/BusinessOsController.php:68
* @route '/api/v1/agent'
*/
const forbidAgentCreationa8a456125d420d4edf030b1b2c6f62b0Form = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: forbidAgentCreationa8a456125d420d4edf030b1b2c6f62b0.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\BusinessOsController::forbidAgentCreation
* @see app/Http/Controllers/Api/BusinessOsController.php:68
* @route '/api/v1/agent'
*/
forbidAgentCreationa8a456125d420d4edf030b1b2c6f62b0Form.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: forbidAgentCreationa8a456125d420d4edf030b1b2c6f62b0.url(options),
    method: 'post',
})

forbidAgentCreationa8a456125d420d4edf030b1b2c6f62b0.form = forbidAgentCreationa8a456125d420d4edf030b1b2c6f62b0Form
/**
* @see \App\Http\Controllers\Api\BusinessOsController::forbidAgentCreation
* @see app/Http/Controllers/Api/BusinessOsController.php:68
* @route '/api/v1/business-os/ai/agents'
*/
const forbidAgentCreationd27c0fa841a318bc6dac87cc44ae547c = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: forbidAgentCreationd27c0fa841a318bc6dac87cc44ae547c.url(options),
    method: 'post',
})

forbidAgentCreationd27c0fa841a318bc6dac87cc44ae547c.definition = {
    methods: ["post"],
    url: '/api/v1/business-os/ai/agents',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\BusinessOsController::forbidAgentCreation
* @see app/Http/Controllers/Api/BusinessOsController.php:68
* @route '/api/v1/business-os/ai/agents'
*/
forbidAgentCreationd27c0fa841a318bc6dac87cc44ae547c.url = (options?: RouteQueryOptions) => {
    return forbidAgentCreationd27c0fa841a318bc6dac87cc44ae547c.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\BusinessOsController::forbidAgentCreation
* @see app/Http/Controllers/Api/BusinessOsController.php:68
* @route '/api/v1/business-os/ai/agents'
*/
forbidAgentCreationd27c0fa841a318bc6dac87cc44ae547c.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: forbidAgentCreationd27c0fa841a318bc6dac87cc44ae547c.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\BusinessOsController::forbidAgentCreation
* @see app/Http/Controllers/Api/BusinessOsController.php:68
* @route '/api/v1/business-os/ai/agents'
*/
const forbidAgentCreationd27c0fa841a318bc6dac87cc44ae547cForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: forbidAgentCreationd27c0fa841a318bc6dac87cc44ae547c.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\BusinessOsController::forbidAgentCreation
* @see app/Http/Controllers/Api/BusinessOsController.php:68
* @route '/api/v1/business-os/ai/agents'
*/
forbidAgentCreationd27c0fa841a318bc6dac87cc44ae547cForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: forbidAgentCreationd27c0fa841a318bc6dac87cc44ae547c.url(options),
    method: 'post',
})

forbidAgentCreationd27c0fa841a318bc6dac87cc44ae547c.form = forbidAgentCreationd27c0fa841a318bc6dac87cc44ae547cForm

/**
* Multiple routes resolve to \App\Http\Controllers\Api\BusinessOsController::forbidAgentCreation, so this export is a
* dictionary keyed by URI rather than a callable. Call a specific route with `forbidAgentCreation['<uri>'](...)`,
* or import the route by name from your generated `routes/` directory.
*/
export const forbidAgentCreation = {
    '/api/v1/agent': forbidAgentCreationa8a456125d420d4edf030b1b2c6f62b0,
    '/api/v1/business-os/ai/agents': forbidAgentCreationd27c0fa841a318bc6dac87cc44ae547c,
}

const BusinessOsController = { currentAgent, updateCurrentAgent, capabilities, saveTeam, saveProviderCredential, saveKnowledgeSource, listKnowledgeSources, saveKnowledgePdfs, approveKnowledgeSource, deleteKnowledgeSource, reindexKnowledgeSource, savePipeline, saveOpportunity, convertLead, convertOpportunity, saveWorkflow, executeWorkflow, saveProject, saveProposal, convertProposal, changeSubscription, saveTicket, saveFinancialDocument, forbidAgentCreation }

export default BusinessOsController