import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../wayfinder'
/**
* @see \App\Http\Controllers\InfluencerAuthController::otp
* @see app/Http/Controllers/InfluencerAuthController.php:69
* @route '/influencer/login/otp'
*/
export const otp = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: otp.url(options),
    method: 'post',
})

otp.definition = {
    methods: ["post"],
    url: '/influencer/login/otp',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\InfluencerAuthController::otp
* @see app/Http/Controllers/InfluencerAuthController.php:69
* @route '/influencer/login/otp'
*/
otp.url = (options?: RouteQueryOptions) => {
    return otp.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\InfluencerAuthController::otp
* @see app/Http/Controllers/InfluencerAuthController.php:69
* @route '/influencer/login/otp'
*/
otp.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: otp.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\InfluencerAuthController::otp
* @see app/Http/Controllers/InfluencerAuthController.php:69
* @route '/influencer/login/otp'
*/
const otpForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: otp.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\InfluencerAuthController::otp
* @see app/Http/Controllers/InfluencerAuthController.php:69
* @route '/influencer/login/otp'
*/
otpForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: otp.url(options),
    method: 'post',
})

otp.form = otpForm

/**
* @see \App\Http\Controllers\InfluencerAuthController::verify
* @see app/Http/Controllers/InfluencerAuthController.php:83
* @route '/influencer/login/verify'
*/
export const verify = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: verify.url(options),
    method: 'post',
})

verify.definition = {
    methods: ["post"],
    url: '/influencer/login/verify',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\InfluencerAuthController::verify
* @see app/Http/Controllers/InfluencerAuthController.php:83
* @route '/influencer/login/verify'
*/
verify.url = (options?: RouteQueryOptions) => {
    return verify.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\InfluencerAuthController::verify
* @see app/Http/Controllers/InfluencerAuthController.php:83
* @route '/influencer/login/verify'
*/
verify.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: verify.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\InfluencerAuthController::verify
* @see app/Http/Controllers/InfluencerAuthController.php:83
* @route '/influencer/login/verify'
*/
const verifyForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: verify.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\InfluencerAuthController::verify
* @see app/Http/Controllers/InfluencerAuthController.php:83
* @route '/influencer/login/verify'
*/
verifyForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: verify.url(options),
    method: 'post',
})

verify.form = verifyForm

const login = {
    otp: Object.assign(otp, otp),
    verify: Object.assign(verify, verify),
}

export default login