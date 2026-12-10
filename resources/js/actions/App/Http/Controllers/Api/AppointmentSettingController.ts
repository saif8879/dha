import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Api\AppointmentSettingController::show
* @see app/Http/Controllers/Api/AppointmentSettingController.php:16
* @route '/api/mobile/appointment-settings'
*/
const showc0743657a4c2c0b65a4d52624c5f3777 = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: showc0743657a4c2c0b65a4d52624c5f3777.url(options),
    method: 'get',
})

showc0743657a4c2c0b65a4d52624c5f3777.definition = {
    methods: ["get","head"],
    url: '/api/mobile/appointment-settings',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Api\AppointmentSettingController::show
* @see app/Http/Controllers/Api/AppointmentSettingController.php:16
* @route '/api/mobile/appointment-settings'
*/
showc0743657a4c2c0b65a4d52624c5f3777.url = (options?: RouteQueryOptions) => {
    return showc0743657a4c2c0b65a4d52624c5f3777.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\AppointmentSettingController::show
* @see app/Http/Controllers/Api/AppointmentSettingController.php:16
* @route '/api/mobile/appointment-settings'
*/
showc0743657a4c2c0b65a4d52624c5f3777.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: showc0743657a4c2c0b65a4d52624c5f3777.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\AppointmentSettingController::show
* @see app/Http/Controllers/Api/AppointmentSettingController.php:16
* @route '/api/mobile/appointment-settings'
*/
showc0743657a4c2c0b65a4d52624c5f3777.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: showc0743657a4c2c0b65a4d52624c5f3777.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Api\AppointmentSettingController::show
* @see app/Http/Controllers/Api/AppointmentSettingController.php:16
* @route '/api/mobile/appointment-settings'
*/
const showc0743657a4c2c0b65a4d52624c5f3777Form = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: showc0743657a4c2c0b65a4d52624c5f3777.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\AppointmentSettingController::show
* @see app/Http/Controllers/Api/AppointmentSettingController.php:16
* @route '/api/mobile/appointment-settings'
*/
showc0743657a4c2c0b65a4d52624c5f3777Form.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: showc0743657a4c2c0b65a4d52624c5f3777.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\AppointmentSettingController::show
* @see app/Http/Controllers/Api/AppointmentSettingController.php:16
* @route '/api/mobile/appointment-settings'
*/
showc0743657a4c2c0b65a4d52624c5f3777Form.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: showc0743657a4c2c0b65a4d52624c5f3777.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

showc0743657a4c2c0b65a4d52624c5f3777.form = showc0743657a4c2c0b65a4d52624c5f3777Form
/**
* @see \App\Http\Controllers\Api\AppointmentSettingController::show
* @see app/Http/Controllers/Api/AppointmentSettingController.php:16
* @route '/api/appointment-settings'
*/
const show46aeadbc9e40e078349d88af34fe73bc = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show46aeadbc9e40e078349d88af34fe73bc.url(options),
    method: 'get',
})

show46aeadbc9e40e078349d88af34fe73bc.definition = {
    methods: ["get","head"],
    url: '/api/appointment-settings',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Api\AppointmentSettingController::show
* @see app/Http/Controllers/Api/AppointmentSettingController.php:16
* @route '/api/appointment-settings'
*/
show46aeadbc9e40e078349d88af34fe73bc.url = (options?: RouteQueryOptions) => {
    return show46aeadbc9e40e078349d88af34fe73bc.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\AppointmentSettingController::show
* @see app/Http/Controllers/Api/AppointmentSettingController.php:16
* @route '/api/appointment-settings'
*/
show46aeadbc9e40e078349d88af34fe73bc.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show46aeadbc9e40e078349d88af34fe73bc.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\AppointmentSettingController::show
* @see app/Http/Controllers/Api/AppointmentSettingController.php:16
* @route '/api/appointment-settings'
*/
show46aeadbc9e40e078349d88af34fe73bc.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: show46aeadbc9e40e078349d88af34fe73bc.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Api\AppointmentSettingController::show
* @see app/Http/Controllers/Api/AppointmentSettingController.php:16
* @route '/api/appointment-settings'
*/
const show46aeadbc9e40e078349d88af34fe73bcForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show46aeadbc9e40e078349d88af34fe73bc.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\AppointmentSettingController::show
* @see app/Http/Controllers/Api/AppointmentSettingController.php:16
* @route '/api/appointment-settings'
*/
show46aeadbc9e40e078349d88af34fe73bcForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show46aeadbc9e40e078349d88af34fe73bc.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\AppointmentSettingController::show
* @see app/Http/Controllers/Api/AppointmentSettingController.php:16
* @route '/api/appointment-settings'
*/
show46aeadbc9e40e078349d88af34fe73bcForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show46aeadbc9e40e078349d88af34fe73bc.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

show46aeadbc9e40e078349d88af34fe73bc.form = show46aeadbc9e40e078349d88af34fe73bcForm

/**
* Multiple routes resolve to \App\Http\Controllers\Api\AppointmentSettingController::show, so this export is a
* dictionary keyed by URI rather than a callable. Call a specific route with `show['<uri>'](...)`,
* or import the route by name from your generated `routes/` directory.
*/
export const show = {
    '/api/mobile/appointment-settings': showc0743657a4c2c0b65a4d52624c5f3777,
    '/api/appointment-settings': show46aeadbc9e40e078349d88af34fe73bc,
}

/**
* @see \App\Http\Controllers\Api\AppointmentSettingController::update
* @see app/Http/Controllers/Api/AppointmentSettingController.php:23
* @route '/api/mobile/appointment-settings'
*/
const updatec0743657a4c2c0b65a4d52624c5f3777 = (options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: updatec0743657a4c2c0b65a4d52624c5f3777.url(options),
    method: 'put',
})

updatec0743657a4c2c0b65a4d52624c5f3777.definition = {
    methods: ["put"],
    url: '/api/mobile/appointment-settings',
} satisfies RouteDefinition<["put"]>

/**
* @see \App\Http\Controllers\Api\AppointmentSettingController::update
* @see app/Http/Controllers/Api/AppointmentSettingController.php:23
* @route '/api/mobile/appointment-settings'
*/
updatec0743657a4c2c0b65a4d52624c5f3777.url = (options?: RouteQueryOptions) => {
    return updatec0743657a4c2c0b65a4d52624c5f3777.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\AppointmentSettingController::update
* @see app/Http/Controllers/Api/AppointmentSettingController.php:23
* @route '/api/mobile/appointment-settings'
*/
updatec0743657a4c2c0b65a4d52624c5f3777.put = (options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: updatec0743657a4c2c0b65a4d52624c5f3777.url(options),
    method: 'put',
})

/**
* @see \App\Http\Controllers\Api\AppointmentSettingController::update
* @see app/Http/Controllers/Api/AppointmentSettingController.php:23
* @route '/api/mobile/appointment-settings'
*/
const updatec0743657a4c2c0b65a4d52624c5f3777Form = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: updatec0743657a4c2c0b65a4d52624c5f3777.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\AppointmentSettingController::update
* @see app/Http/Controllers/Api/AppointmentSettingController.php:23
* @route '/api/mobile/appointment-settings'
*/
updatec0743657a4c2c0b65a4d52624c5f3777Form.put = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: updatec0743657a4c2c0b65a4d52624c5f3777.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

updatec0743657a4c2c0b65a4d52624c5f3777.form = updatec0743657a4c2c0b65a4d52624c5f3777Form
/**
* @see \App\Http\Controllers\Api\AppointmentSettingController::update
* @see app/Http/Controllers/Api/AppointmentSettingController.php:23
* @route '/api/appointment-settings'
*/
const update46aeadbc9e40e078349d88af34fe73bc = (options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: update46aeadbc9e40e078349d88af34fe73bc.url(options),
    method: 'put',
})

update46aeadbc9e40e078349d88af34fe73bc.definition = {
    methods: ["put"],
    url: '/api/appointment-settings',
} satisfies RouteDefinition<["put"]>

/**
* @see \App\Http\Controllers\Api\AppointmentSettingController::update
* @see app/Http/Controllers/Api/AppointmentSettingController.php:23
* @route '/api/appointment-settings'
*/
update46aeadbc9e40e078349d88af34fe73bc.url = (options?: RouteQueryOptions) => {
    return update46aeadbc9e40e078349d88af34fe73bc.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\AppointmentSettingController::update
* @see app/Http/Controllers/Api/AppointmentSettingController.php:23
* @route '/api/appointment-settings'
*/
update46aeadbc9e40e078349d88af34fe73bc.put = (options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: update46aeadbc9e40e078349d88af34fe73bc.url(options),
    method: 'put',
})

/**
* @see \App\Http\Controllers\Api\AppointmentSettingController::update
* @see app/Http/Controllers/Api/AppointmentSettingController.php:23
* @route '/api/appointment-settings'
*/
const update46aeadbc9e40e078349d88af34fe73bcForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: update46aeadbc9e40e078349d88af34fe73bc.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\AppointmentSettingController::update
* @see app/Http/Controllers/Api/AppointmentSettingController.php:23
* @route '/api/appointment-settings'
*/
update46aeadbc9e40e078349d88af34fe73bcForm.put = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: update46aeadbc9e40e078349d88af34fe73bc.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

update46aeadbc9e40e078349d88af34fe73bc.form = update46aeadbc9e40e078349d88af34fe73bcForm

/**
* Multiple routes resolve to \App\Http\Controllers\Api\AppointmentSettingController::update, so this export is a
* dictionary keyed by URI rather than a callable. Call a specific route with `update['<uri>'](...)`,
* or import the route by name from your generated `routes/` directory.
*/
export const update = {
    '/api/mobile/appointment-settings': updatec0743657a4c2c0b65a4d52624c5f3777,
    '/api/appointment-settings': update46aeadbc9e40e078349d88af34fe73bc,
}

const AppointmentSettingController = { show, update }

export default AppointmentSettingController