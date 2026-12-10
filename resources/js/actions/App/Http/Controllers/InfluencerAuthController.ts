import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\InfluencerAuthController::login
* @see app/Http/Controllers/InfluencerAuthController.php:17
* @route '/influencer/login'
*/
export const login = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: login.url(options),
    method: 'get',
})

login.definition = {
    methods: ["get","head"],
    url: '/influencer/login',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\InfluencerAuthController::login
* @see app/Http/Controllers/InfluencerAuthController.php:17
* @route '/influencer/login'
*/
login.url = (options?: RouteQueryOptions) => {
    return login.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\InfluencerAuthController::login
* @see app/Http/Controllers/InfluencerAuthController.php:17
* @route '/influencer/login'
*/
login.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: login.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\InfluencerAuthController::login
* @see app/Http/Controllers/InfluencerAuthController.php:17
* @route '/influencer/login'
*/
login.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: login.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\InfluencerAuthController::login
* @see app/Http/Controllers/InfluencerAuthController.php:17
* @route '/influencer/login'
*/
const loginForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: login.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\InfluencerAuthController::login
* @see app/Http/Controllers/InfluencerAuthController.php:17
* @route '/influencer/login'
*/
loginForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: login.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\InfluencerAuthController::login
* @see app/Http/Controllers/InfluencerAuthController.php:17
* @route '/influencer/login'
*/
loginForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: login.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

login.form = loginForm

/**
* @see \App\Http\Controllers\InfluencerAuthController::register
* @see app/Http/Controllers/InfluencerAuthController.php:27
* @route '/influencer/register'
*/
export const register = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: register.url(options),
    method: 'get',
})

register.definition = {
    methods: ["get","head"],
    url: '/influencer/register',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\InfluencerAuthController::register
* @see app/Http/Controllers/InfluencerAuthController.php:27
* @route '/influencer/register'
*/
register.url = (options?: RouteQueryOptions) => {
    return register.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\InfluencerAuthController::register
* @see app/Http/Controllers/InfluencerAuthController.php:27
* @route '/influencer/register'
*/
register.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: register.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\InfluencerAuthController::register
* @see app/Http/Controllers/InfluencerAuthController.php:27
* @route '/influencer/register'
*/
register.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: register.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\InfluencerAuthController::register
* @see app/Http/Controllers/InfluencerAuthController.php:27
* @route '/influencer/register'
*/
const registerForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: register.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\InfluencerAuthController::register
* @see app/Http/Controllers/InfluencerAuthController.php:27
* @route '/influencer/register'
*/
registerForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: register.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\InfluencerAuthController::register
* @see app/Http/Controllers/InfluencerAuthController.php:27
* @route '/influencer/register'
*/
registerForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: register.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

register.form = registerForm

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
* @see \App\Http\Controllers\InfluencerAuthController::verifyRegistration
* @see app/Http/Controllers/InfluencerAuthController.php:55
* @route '/influencer/register/verify'
*/
export const verifyRegistration = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: verifyRegistration.url(options),
    method: 'post',
})

verifyRegistration.definition = {
    methods: ["post"],
    url: '/influencer/register/verify',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\InfluencerAuthController::verifyRegistration
* @see app/Http/Controllers/InfluencerAuthController.php:55
* @route '/influencer/register/verify'
*/
verifyRegistration.url = (options?: RouteQueryOptions) => {
    return verifyRegistration.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\InfluencerAuthController::verifyRegistration
* @see app/Http/Controllers/InfluencerAuthController.php:55
* @route '/influencer/register/verify'
*/
verifyRegistration.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: verifyRegistration.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\InfluencerAuthController::verifyRegistration
* @see app/Http/Controllers/InfluencerAuthController.php:55
* @route '/influencer/register/verify'
*/
const verifyRegistrationForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: verifyRegistration.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\InfluencerAuthController::verifyRegistration
* @see app/Http/Controllers/InfluencerAuthController.php:55
* @route '/influencer/register/verify'
*/
verifyRegistrationForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: verifyRegistration.url(options),
    method: 'post',
})

verifyRegistration.form = verifyRegistrationForm

/**
* @see \App\Http\Controllers\InfluencerAuthController::requestLoginOtp
* @see app/Http/Controllers/InfluencerAuthController.php:69
* @route '/influencer/login/otp'
*/
export const requestLoginOtp = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: requestLoginOtp.url(options),
    method: 'post',
})

requestLoginOtp.definition = {
    methods: ["post"],
    url: '/influencer/login/otp',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\InfluencerAuthController::requestLoginOtp
* @see app/Http/Controllers/InfluencerAuthController.php:69
* @route '/influencer/login/otp'
*/
requestLoginOtp.url = (options?: RouteQueryOptions) => {
    return requestLoginOtp.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\InfluencerAuthController::requestLoginOtp
* @see app/Http/Controllers/InfluencerAuthController.php:69
* @route '/influencer/login/otp'
*/
requestLoginOtp.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: requestLoginOtp.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\InfluencerAuthController::requestLoginOtp
* @see app/Http/Controllers/InfluencerAuthController.php:69
* @route '/influencer/login/otp'
*/
const requestLoginOtpForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: requestLoginOtp.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\InfluencerAuthController::requestLoginOtp
* @see app/Http/Controllers/InfluencerAuthController.php:69
* @route '/influencer/login/otp'
*/
requestLoginOtpForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: requestLoginOtp.url(options),
    method: 'post',
})

requestLoginOtp.form = requestLoginOtpForm

/**
* @see \App\Http\Controllers\InfluencerAuthController::verifyLoginOtp
* @see app/Http/Controllers/InfluencerAuthController.php:83
* @route '/influencer/login/verify'
*/
export const verifyLoginOtp = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: verifyLoginOtp.url(options),
    method: 'post',
})

verifyLoginOtp.definition = {
    methods: ["post"],
    url: '/influencer/login/verify',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\InfluencerAuthController::verifyLoginOtp
* @see app/Http/Controllers/InfluencerAuthController.php:83
* @route '/influencer/login/verify'
*/
verifyLoginOtp.url = (options?: RouteQueryOptions) => {
    return verifyLoginOtp.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\InfluencerAuthController::verifyLoginOtp
* @see app/Http/Controllers/InfluencerAuthController.php:83
* @route '/influencer/login/verify'
*/
verifyLoginOtp.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: verifyLoginOtp.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\InfluencerAuthController::verifyLoginOtp
* @see app/Http/Controllers/InfluencerAuthController.php:83
* @route '/influencer/login/verify'
*/
const verifyLoginOtpForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: verifyLoginOtp.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\InfluencerAuthController::verifyLoginOtp
* @see app/Http/Controllers/InfluencerAuthController.php:83
* @route '/influencer/login/verify'
*/
verifyLoginOtpForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: verifyLoginOtp.url(options),
    method: 'post',
})

verifyLoginOtp.form = verifyLoginOtpForm

const InfluencerAuthController = { login, register, store, verifyRegistration, requestLoginOtp, verifyLoginOtp }

export default InfluencerAuthController