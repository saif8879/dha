import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Api\MobileInstallationController::store
* @see app/Http/Controllers/Api/MobileInstallationController.php:16
* @route '/api/mobile/installations'
*/
export const store = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

store.definition = {
    methods: ["post"],
    url: '/api/mobile/installations',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\MobileInstallationController::store
* @see app/Http/Controllers/Api/MobileInstallationController.php:16
* @route '/api/mobile/installations'
*/
store.url = (options?: RouteQueryOptions) => {
    return store.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\MobileInstallationController::store
* @see app/Http/Controllers/Api/MobileInstallationController.php:16
* @route '/api/mobile/installations'
*/
store.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\MobileInstallationController::store
* @see app/Http/Controllers/Api/MobileInstallationController.php:16
* @route '/api/mobile/installations'
*/
const storeForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\MobileInstallationController::store
* @see app/Http/Controllers/Api/MobileInstallationController.php:16
* @route '/api/mobile/installations'
*/
storeForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

store.form = storeForm

/**
* @see \App\Http\Controllers\Api\MobileInstallationController::update
* @see app/Http/Controllers/Api/MobileInstallationController.php:43
* @route '/api/mobile/installations/current'
*/
export const update = (options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: update.url(options),
    method: 'put',
})

update.definition = {
    methods: ["put"],
    url: '/api/mobile/installations/current',
} satisfies RouteDefinition<["put"]>

/**
* @see \App\Http\Controllers\Api\MobileInstallationController::update
* @see app/Http/Controllers/Api/MobileInstallationController.php:43
* @route '/api/mobile/installations/current'
*/
update.url = (options?: RouteQueryOptions) => {
    return update.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\MobileInstallationController::update
* @see app/Http/Controllers/Api/MobileInstallationController.php:43
* @route '/api/mobile/installations/current'
*/
update.put = (options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: update.url(options),
    method: 'put',
})

/**
* @see \App\Http\Controllers\Api\MobileInstallationController::update
* @see app/Http/Controllers/Api/MobileInstallationController.php:43
* @route '/api/mobile/installations/current'
*/
const updateForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: update.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\MobileInstallationController::update
* @see app/Http/Controllers/Api/MobileInstallationController.php:43
* @route '/api/mobile/installations/current'
*/
updateForm.put = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: update.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

update.form = updateForm

/**
* @see \App\Http\Controllers\Api\MobileInstallationController::schedule
* @see app/Http/Controllers/Api/MobileInstallationController.php:84
* @route '/api/mobile/installations/current/notification-schedule'
*/
export const schedule = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: schedule.url(options),
    method: 'get',
})

schedule.definition = {
    methods: ["get","head"],
    url: '/api/mobile/installations/current/notification-schedule',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Api\MobileInstallationController::schedule
* @see app/Http/Controllers/Api/MobileInstallationController.php:84
* @route '/api/mobile/installations/current/notification-schedule'
*/
schedule.url = (options?: RouteQueryOptions) => {
    return schedule.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\MobileInstallationController::schedule
* @see app/Http/Controllers/Api/MobileInstallationController.php:84
* @route '/api/mobile/installations/current/notification-schedule'
*/
schedule.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: schedule.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\MobileInstallationController::schedule
* @see app/Http/Controllers/Api/MobileInstallationController.php:84
* @route '/api/mobile/installations/current/notification-schedule'
*/
schedule.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: schedule.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Api\MobileInstallationController::schedule
* @see app/Http/Controllers/Api/MobileInstallationController.php:84
* @route '/api/mobile/installations/current/notification-schedule'
*/
const scheduleForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: schedule.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\MobileInstallationController::schedule
* @see app/Http/Controllers/Api/MobileInstallationController.php:84
* @route '/api/mobile/installations/current/notification-schedule'
*/
scheduleForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: schedule.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\MobileInstallationController::schedule
* @see app/Http/Controllers/Api/MobileInstallationController.php:84
* @route '/api/mobile/installations/current/notification-schedule'
*/
scheduleForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: schedule.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

schedule.form = scheduleForm

/**
* @see \App\Http\Controllers\Api\MobileInstallationController::acknowledge
* @see app/Http/Controllers/Api/MobileInstallationController.php:106
* @route '/api/mobile/installations/current/notification-schedule/{delivery}/acknowledge'
*/
export const acknowledge = (args: { delivery: string | { public_id: string } } | [delivery: string | { public_id: string } ] | string | { public_id: string }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: acknowledge.url(args, options),
    method: 'post',
})

acknowledge.definition = {
    methods: ["post"],
    url: '/api/mobile/installations/current/notification-schedule/{delivery}/acknowledge',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\MobileInstallationController::acknowledge
* @see app/Http/Controllers/Api/MobileInstallationController.php:106
* @route '/api/mobile/installations/current/notification-schedule/{delivery}/acknowledge'
*/
acknowledge.url = (args: { delivery: string | { public_id: string } } | [delivery: string | { public_id: string } ] | string | { public_id: string }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { delivery: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'public_id' in args) {
        args = { delivery: args.public_id }
    }

    if (Array.isArray(args)) {
        args = {
            delivery: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        delivery: typeof args.delivery === 'object'
        ? args.delivery.public_id
        : args.delivery,
    }

    return acknowledge.definition.url
            .replace('{delivery}', parsedArgs.delivery.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\MobileInstallationController::acknowledge
* @see app/Http/Controllers/Api/MobileInstallationController.php:106
* @route '/api/mobile/installations/current/notification-schedule/{delivery}/acknowledge'
*/
acknowledge.post = (args: { delivery: string | { public_id: string } } | [delivery: string | { public_id: string } ] | string | { public_id: string }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: acknowledge.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\MobileInstallationController::acknowledge
* @see app/Http/Controllers/Api/MobileInstallationController.php:106
* @route '/api/mobile/installations/current/notification-schedule/{delivery}/acknowledge'
*/
const acknowledgeForm = (args: { delivery: string | { public_id: string } } | [delivery: string | { public_id: string } ] | string | { public_id: string }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: acknowledge.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\MobileInstallationController::acknowledge
* @see app/Http/Controllers/Api/MobileInstallationController.php:106
* @route '/api/mobile/installations/current/notification-schedule/{delivery}/acknowledge'
*/
acknowledgeForm.post = (args: { delivery: string | { public_id: string } } | [delivery: string | { public_id: string } ] | string | { public_id: string }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: acknowledge.url(args, options),
    method: 'post',
})

acknowledge.form = acknowledgeForm

/**
* @see \App\Http\Controllers\Api\MobileInstallationController::claim
* @see app/Http/Controllers/Api/MobileInstallationController.php:63
* @route '/api/mobile/installations/current/claim'
*/
export const claim = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: claim.url(options),
    method: 'post',
})

claim.definition = {
    methods: ["post"],
    url: '/api/mobile/installations/current/claim',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\MobileInstallationController::claim
* @see app/Http/Controllers/Api/MobileInstallationController.php:63
* @route '/api/mobile/installations/current/claim'
*/
claim.url = (options?: RouteQueryOptions) => {
    return claim.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\MobileInstallationController::claim
* @see app/Http/Controllers/Api/MobileInstallationController.php:63
* @route '/api/mobile/installations/current/claim'
*/
claim.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: claim.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\MobileInstallationController::claim
* @see app/Http/Controllers/Api/MobileInstallationController.php:63
* @route '/api/mobile/installations/current/claim'
*/
const claimForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: claim.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\MobileInstallationController::claim
* @see app/Http/Controllers/Api/MobileInstallationController.php:63
* @route '/api/mobile/installations/current/claim'
*/
claimForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: claim.url(options),
    method: 'post',
})

claim.form = claimForm

const MobileInstallationController = { store, update, schedule, acknowledge, claim }

export default MobileInstallationController