import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\RegistrationOnboardingController::show
* @see app/Http/Controllers/RegistrationOnboardingController.php:66
* @route '/onboarding'
*/
export const show = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(options),
    method: 'get',
})

show.definition = {
    methods: ["get","head"],
    url: '/onboarding',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RegistrationOnboardingController::show
* @see app/Http/Controllers/RegistrationOnboardingController.php:66
* @route '/onboarding'
*/
show.url = (options?: RouteQueryOptions) => {
    return show.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\RegistrationOnboardingController::show
* @see app/Http/Controllers/RegistrationOnboardingController.php:66
* @route '/onboarding'
*/
show.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RegistrationOnboardingController::show
* @see app/Http/Controllers/RegistrationOnboardingController.php:66
* @route '/onboarding'
*/
show.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: show.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RegistrationOnboardingController::show
* @see app/Http/Controllers/RegistrationOnboardingController.php:66
* @route '/onboarding'
*/
const showForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RegistrationOnboardingController::show
* @see app/Http/Controllers/RegistrationOnboardingController.php:66
* @route '/onboarding'
*/
showForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RegistrationOnboardingController::show
* @see app/Http/Controllers/RegistrationOnboardingController.php:66
* @route '/onboarding'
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
* @see \App\Http\Controllers\RegistrationOnboardingController::store
* @see app/Http/Controllers/RegistrationOnboardingController.php:104
* @route '/onboarding/steps/{step}'
*/
export const store = (args: { step: string | number } | [step: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: store.url(args, options),
    method: 'put',
})

store.definition = {
    methods: ["put"],
    url: '/onboarding/steps/{step}',
} satisfies RouteDefinition<["put"]>

/**
* @see \App\Http\Controllers\RegistrationOnboardingController::store
* @see app/Http/Controllers/RegistrationOnboardingController.php:104
* @route '/onboarding/steps/{step}'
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
* @see \App\Http\Controllers\RegistrationOnboardingController::store
* @see app/Http/Controllers/RegistrationOnboardingController.php:104
* @route '/onboarding/steps/{step}'
*/
store.put = (args: { step: string | number } | [step: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: store.url(args, options),
    method: 'put',
})

/**
* @see \App\Http\Controllers\RegistrationOnboardingController::store
* @see app/Http/Controllers/RegistrationOnboardingController.php:104
* @route '/onboarding/steps/{step}'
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
* @see \App\Http\Controllers\RegistrationOnboardingController::store
* @see app/Http/Controllers/RegistrationOnboardingController.php:104
* @route '/onboarding/steps/{step}'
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
* @see \App\Http\Controllers\RegistrationOnboardingController::back
* @see app/Http/Controllers/RegistrationOnboardingController.php:144
* @route '/onboarding/back'
*/
export const back = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: back.url(options),
    method: 'post',
})

back.definition = {
    methods: ["post"],
    url: '/onboarding/back',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\RegistrationOnboardingController::back
* @see app/Http/Controllers/RegistrationOnboardingController.php:144
* @route '/onboarding/back'
*/
back.url = (options?: RouteQueryOptions) => {
    return back.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\RegistrationOnboardingController::back
* @see app/Http/Controllers/RegistrationOnboardingController.php:144
* @route '/onboarding/back'
*/
back.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: back.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\RegistrationOnboardingController::back
* @see app/Http/Controllers/RegistrationOnboardingController.php:144
* @route '/onboarding/back'
*/
const backForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: back.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\RegistrationOnboardingController::back
* @see app/Http/Controllers/RegistrationOnboardingController.php:144
* @route '/onboarding/back'
*/
backForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: back.url(options),
    method: 'post',
})

back.form = backForm

/**
* @see \App\Http\Controllers\RegistrationOnboardingController::complete
* @see app/Http/Controllers/RegistrationOnboardingController.php:154
* @route '/onboarding/complete'
*/
export const complete = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: complete.url(options),
    method: 'post',
})

complete.definition = {
    methods: ["post"],
    url: '/onboarding/complete',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\RegistrationOnboardingController::complete
* @see app/Http/Controllers/RegistrationOnboardingController.php:154
* @route '/onboarding/complete'
*/
complete.url = (options?: RouteQueryOptions) => {
    return complete.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\RegistrationOnboardingController::complete
* @see app/Http/Controllers/RegistrationOnboardingController.php:154
* @route '/onboarding/complete'
*/
complete.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: complete.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\RegistrationOnboardingController::complete
* @see app/Http/Controllers/RegistrationOnboardingController.php:154
* @route '/onboarding/complete'
*/
const completeForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: complete.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\RegistrationOnboardingController::complete
* @see app/Http/Controllers/RegistrationOnboardingController.php:154
* @route '/onboarding/complete'
*/
completeForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: complete.url(options),
    method: 'post',
})

complete.form = completeForm

const RegistrationOnboardingController = { show, store, back, complete }

export default RegistrationOnboardingController