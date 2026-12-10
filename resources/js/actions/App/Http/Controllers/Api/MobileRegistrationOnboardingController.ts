import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Api\MobileRegistrationOnboardingController::show
* @see app/Http/Controllers/Api/MobileRegistrationOnboardingController.php:66
* @route '/api/mobile/onboarding'
*/
export const show = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(options),
    method: 'get',
})

show.definition = {
    methods: ["get","head"],
    url: '/api/mobile/onboarding',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Api\MobileRegistrationOnboardingController::show
* @see app/Http/Controllers/Api/MobileRegistrationOnboardingController.php:66
* @route '/api/mobile/onboarding'
*/
show.url = (options?: RouteQueryOptions) => {
    return show.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\MobileRegistrationOnboardingController::show
* @see app/Http/Controllers/Api/MobileRegistrationOnboardingController.php:66
* @route '/api/mobile/onboarding'
*/
show.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\MobileRegistrationOnboardingController::show
* @see app/Http/Controllers/Api/MobileRegistrationOnboardingController.php:66
* @route '/api/mobile/onboarding'
*/
show.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: show.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Api\MobileRegistrationOnboardingController::show
* @see app/Http/Controllers/Api/MobileRegistrationOnboardingController.php:66
* @route '/api/mobile/onboarding'
*/
const showForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\MobileRegistrationOnboardingController::show
* @see app/Http/Controllers/Api/MobileRegistrationOnboardingController.php:66
* @route '/api/mobile/onboarding'
*/
showForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\MobileRegistrationOnboardingController::show
* @see app/Http/Controllers/Api/MobileRegistrationOnboardingController.php:66
* @route '/api/mobile/onboarding'
*/
showForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

show.form = showForm

/**
* @see \App\Http\Controllers\Api\MobileRegistrationOnboardingController::scanWebsite
* @see app/Http/Controllers/Api/MobileRegistrationOnboardingController.php:110
* @route '/api/mobile/onboarding/website-scan'
*/
export const scanWebsite = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: scanWebsite.url(options),
    method: 'post',
})

scanWebsite.definition = {
    methods: ["post"],
    url: '/api/mobile/onboarding/website-scan',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\MobileRegistrationOnboardingController::scanWebsite
* @see app/Http/Controllers/Api/MobileRegistrationOnboardingController.php:110
* @route '/api/mobile/onboarding/website-scan'
*/
scanWebsite.url = (options?: RouteQueryOptions) => {
    return scanWebsite.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\MobileRegistrationOnboardingController::scanWebsite
* @see app/Http/Controllers/Api/MobileRegistrationOnboardingController.php:110
* @route '/api/mobile/onboarding/website-scan'
*/
scanWebsite.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: scanWebsite.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\MobileRegistrationOnboardingController::scanWebsite
* @see app/Http/Controllers/Api/MobileRegistrationOnboardingController.php:110
* @route '/api/mobile/onboarding/website-scan'
*/
const scanWebsiteForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: scanWebsite.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\MobileRegistrationOnboardingController::scanWebsite
* @see app/Http/Controllers/Api/MobileRegistrationOnboardingController.php:110
* @route '/api/mobile/onboarding/website-scan'
*/
scanWebsiteForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: scanWebsite.url(options),
    method: 'post',
})

scanWebsite.form = scanWebsiteForm

/**
* @see \App\Http\Controllers\Api\MobileRegistrationOnboardingController::store
* @see app/Http/Controllers/Api/MobileRegistrationOnboardingController.php:71
* @route '/api/mobile/onboarding/steps/{step}'
*/
export const store = (args: { step: string | number } | [step: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: store.url(args, options),
    method: 'put',
})

store.definition = {
    methods: ["put"],
    url: '/api/mobile/onboarding/steps/{step}',
} satisfies RouteDefinition<["put"]>

/**
* @see \App\Http\Controllers\Api\MobileRegistrationOnboardingController::store
* @see app/Http/Controllers/Api/MobileRegistrationOnboardingController.php:71
* @route '/api/mobile/onboarding/steps/{step}'
*/
store.url = (args: { step: string | number } | [step: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { step: args }
    }

    if (Array.isArray(args)) {
        args = {
            step: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        step: args.step,
    }

    return store.definition.url
            .replace('{step}', parsedArgs.step.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\MobileRegistrationOnboardingController::store
* @see app/Http/Controllers/Api/MobileRegistrationOnboardingController.php:71
* @route '/api/mobile/onboarding/steps/{step}'
*/
store.put = (args: { step: string | number } | [step: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: store.url(args, options),
    method: 'put',
})

/**
* @see \App\Http\Controllers\Api\MobileRegistrationOnboardingController::store
* @see app/Http/Controllers/Api/MobileRegistrationOnboardingController.php:71
* @route '/api/mobile/onboarding/steps/{step}'
*/
const storeForm = (args: { step: string | number } | [step: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\MobileRegistrationOnboardingController::store
* @see app/Http/Controllers/Api/MobileRegistrationOnboardingController.php:71
* @route '/api/mobile/onboarding/steps/{step}'
*/
storeForm.put = (args: { step: string | number } | [step: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

store.form = storeForm

/**
* @see \App\Http\Controllers\Api\MobileRegistrationOnboardingController::back
* @see app/Http/Controllers/Api/MobileRegistrationOnboardingController.php:121
* @route '/api/mobile/onboarding/back'
*/
export const back = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: back.url(options),
    method: 'post',
})

back.definition = {
    methods: ["post"],
    url: '/api/mobile/onboarding/back',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\MobileRegistrationOnboardingController::back
* @see app/Http/Controllers/Api/MobileRegistrationOnboardingController.php:121
* @route '/api/mobile/onboarding/back'
*/
back.url = (options?: RouteQueryOptions) => {
    return back.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\MobileRegistrationOnboardingController::back
* @see app/Http/Controllers/Api/MobileRegistrationOnboardingController.php:121
* @route '/api/mobile/onboarding/back'
*/
back.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: back.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\MobileRegistrationOnboardingController::back
* @see app/Http/Controllers/Api/MobileRegistrationOnboardingController.php:121
* @route '/api/mobile/onboarding/back'
*/
const backForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: back.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\MobileRegistrationOnboardingController::back
* @see app/Http/Controllers/Api/MobileRegistrationOnboardingController.php:121
* @route '/api/mobile/onboarding/back'
*/
backForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: back.url(options),
    method: 'post',
})

back.form = backForm

/**
* @see \App\Http\Controllers\Api\MobileRegistrationOnboardingController::complete
* @see app/Http/Controllers/Api/MobileRegistrationOnboardingController.php:131
* @route '/api/mobile/onboarding/complete'
*/
export const complete = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: complete.url(options),
    method: 'post',
})

complete.definition = {
    methods: ["post"],
    url: '/api/mobile/onboarding/complete',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\MobileRegistrationOnboardingController::complete
* @see app/Http/Controllers/Api/MobileRegistrationOnboardingController.php:131
* @route '/api/mobile/onboarding/complete'
*/
complete.url = (options?: RouteQueryOptions) => {
    return complete.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\MobileRegistrationOnboardingController::complete
* @see app/Http/Controllers/Api/MobileRegistrationOnboardingController.php:131
* @route '/api/mobile/onboarding/complete'
*/
complete.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: complete.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\MobileRegistrationOnboardingController::complete
* @see app/Http/Controllers/Api/MobileRegistrationOnboardingController.php:131
* @route '/api/mobile/onboarding/complete'
*/
const completeForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: complete.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\MobileRegistrationOnboardingController::complete
* @see app/Http/Controllers/Api/MobileRegistrationOnboardingController.php:131
* @route '/api/mobile/onboarding/complete'
*/
completeForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: complete.url(options),
    method: 'post',
})

complete.form = completeForm

const MobileRegistrationOnboardingController = { show, scanWebsite, store, back, complete }

export default MobileRegistrationOnboardingController