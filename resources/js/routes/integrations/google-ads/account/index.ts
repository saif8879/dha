import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\GoogleAdsController::destroy
* @see app/Http/Controllers/GoogleAdsController.php:191
* @route '/integrations/google-ads/account'
*/
export const destroy = (options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy.url(options),
    method: 'delete',
})

destroy.definition = {
    methods: ["delete"],
    url: '/integrations/google-ads/account',
} satisfies RouteDefinition<["delete"]>

/**
* @see \App\Http\Controllers\GoogleAdsController::destroy
* @see app/Http/Controllers/GoogleAdsController.php:191
* @route '/integrations/google-ads/account'
*/
destroy.url = (options?: RouteQueryOptions) => {
    return destroy.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\GoogleAdsController::destroy
* @see app/Http/Controllers/GoogleAdsController.php:191
* @route '/integrations/google-ads/account'
*/
destroy.delete = (options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy.url(options),
    method: 'delete',
})

/**
* @see \App\Http\Controllers\GoogleAdsController::destroy
* @see app/Http/Controllers/GoogleAdsController.php:191
* @route '/integrations/google-ads/account'
*/
const destroyForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroy.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\GoogleAdsController::destroy
* @see app/Http/Controllers/GoogleAdsController.php:191
* @route '/integrations/google-ads/account'
*/
destroyForm.delete = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroy.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

destroy.form = destroyForm

const account = {
    destroy: Object.assign(destroy, destroy),
}

export default account