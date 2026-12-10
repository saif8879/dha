import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../wayfinder'
/**
* @see \App\Http\Controllers\InfluencerPortalController::store
* @see app/Http/Controllers/InfluencerPortalController.php:70
* @route '/influencer/withdrawals'
*/
export const store = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

store.definition = {
    methods: ["post"],
    url: '/influencer/withdrawals',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\InfluencerPortalController::store
* @see app/Http/Controllers/InfluencerPortalController.php:70
* @route '/influencer/withdrawals'
*/
store.url = (options?: RouteQueryOptions) => {
    return store.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\InfluencerPortalController::store
* @see app/Http/Controllers/InfluencerPortalController.php:70
* @route '/influencer/withdrawals'
*/
store.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\InfluencerPortalController::store
* @see app/Http/Controllers/InfluencerPortalController.php:70
* @route '/influencer/withdrawals'
*/
const storeForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\InfluencerPortalController::store
* @see app/Http/Controllers/InfluencerPortalController.php:70
* @route '/influencer/withdrawals'
*/
storeForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

store.form = storeForm

const withdrawals = {
    store: Object.assign(store, store),
}

export default withdrawals