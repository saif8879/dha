import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../wayfinder'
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

const steps = {
    store: Object.assign(store, store),
}

export default steps