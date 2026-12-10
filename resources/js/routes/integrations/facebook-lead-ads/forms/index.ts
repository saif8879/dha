import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\MetaLeadAdsController::update
* @see app/Http/Controllers/MetaLeadAdsController.php:226
* @route '/integrations/facebook-lead-ads/forms/{form}'
*/
export const update = (args: { form: number | { id: number } } | [form: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: update.url(args, options),
    method: 'put',
})

update.definition = {
    methods: ["put"],
    url: '/integrations/facebook-lead-ads/forms/{form}',
} satisfies RouteDefinition<["put"]>

/**
* @see \App\Http\Controllers\MetaLeadAdsController::update
* @see app/Http/Controllers/MetaLeadAdsController.php:226
* @route '/integrations/facebook-lead-ads/forms/{form}'
*/
update.url = (args: { form: number | { id: number } } | [form: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { form: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { form: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            form: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        form: typeof args.form === 'object'
        ? args.form.id
        : args.form,
    }

    return update.definition.url
            .replace('{form}', parsedArgs.form.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\MetaLeadAdsController::update
* @see app/Http/Controllers/MetaLeadAdsController.php:226
* @route '/integrations/facebook-lead-ads/forms/{form}'
*/
update.put = (args: { form: number | { id: number } } | [form: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: update.url(args, options),
    method: 'put',
})

/**
* @see \App\Http\Controllers\MetaLeadAdsController::update
* @see app/Http/Controllers/MetaLeadAdsController.php:226
* @route '/integrations/facebook-lead-ads/forms/{form}'
*/
const updateForm = (args: { form: number | { id: number } } | [form: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: update.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\MetaLeadAdsController::update
* @see app/Http/Controllers/MetaLeadAdsController.php:226
* @route '/integrations/facebook-lead-ads/forms/{form}'
*/
updateForm.put = (args: { form: number | { id: number } } | [form: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: update.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

update.form = updateForm

const forms = {
    update: Object.assign(update, update),
}

export default forms