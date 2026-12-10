import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../wayfinder'
/**
* @see \App\Http\Controllers\InfluencerAuthController::store
* @see app/Http/Controllers/InfluencerAuthController.php:35
* @route '/influencer/register'
*/
export const store = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

store.definition = {
    methods: ["post"],
    url: '/influencer/register',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\InfluencerAuthController::store
* @see app/Http/Controllers/InfluencerAuthController.php:35
* @route '/influencer/register'
*/
store.url = (options?: RouteQueryOptions) => {
    return store.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\InfluencerAuthController::store
* @see app/Http/Controllers/InfluencerAuthController.php:35
* @route '/influencer/register'
*/
store.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\InfluencerAuthController::store
* @see app/Http/Controllers/InfluencerAuthController.php:35
* @route '/influencer/register'
*/
const storeForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\InfluencerAuthController::store
* @see app/Http/Controllers/InfluencerAuthController.php:35
* @route '/influencer/register'
*/
storeForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

store.form = storeForm

/**
* @see \App\Http\Controllers\InfluencerAuthController::verify
* @see app/Http/Controllers/InfluencerAuthController.php:55
* @route '/influencer/register/verify'
*/
export const verify = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: verify.url(options),
    method: 'post',
})

verify.definition = {
    methods: ["post"],
    url: '/influencer/register/verify',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\InfluencerAuthController::verify
* @see app/Http/Controllers/InfluencerAuthController.php:55
* @route '/influencer/register/verify'
*/
verify.url = (options?: RouteQueryOptions) => {
    return verify.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\InfluencerAuthController::verify
* @see app/Http/Controllers/InfluencerAuthController.php:55
* @route '/influencer/register/verify'
*/
verify.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: verify.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\InfluencerAuthController::verify
* @see app/Http/Controllers/InfluencerAuthController.php:55
* @route '/influencer/register/verify'
*/
const verifyForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: verify.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\InfluencerAuthController::verify
* @see app/Http/Controllers/InfluencerAuthController.php:55
* @route '/influencer/register/verify'
*/
verifyForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: verify.url(options),
    method: 'post',
})

verify.form = verifyForm

const register = {
    store: Object.assign(store, store),
    verify: Object.assign(verify, verify),
}

export default register