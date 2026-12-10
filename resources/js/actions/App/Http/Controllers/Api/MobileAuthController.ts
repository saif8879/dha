import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Api\MobileAuthController::login
* @see app/Http/Controllers/Api/MobileAuthController.php:123
* @route '/api/mobile/login'
*/
export const login = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: login.url(options),
    method: 'post',
})

login.definition = {
    methods: ["post"],
    url: '/api/mobile/login',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\MobileAuthController::login
* @see app/Http/Controllers/Api/MobileAuthController.php:123
* @route '/api/mobile/login'
*/
login.url = (options?: RouteQueryOptions) => {
    return login.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\MobileAuthController::login
* @see app/Http/Controllers/Api/MobileAuthController.php:123
* @route '/api/mobile/login'
*/
login.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: login.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\MobileAuthController::login
* @see app/Http/Controllers/Api/MobileAuthController.php:123
* @route '/api/mobile/login'
*/
const loginForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: login.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\MobileAuthController::login
* @see app/Http/Controllers/Api/MobileAuthController.php:123
* @route '/api/mobile/login'
*/
loginForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: login.url(options),
    method: 'post',
})

login.form = loginForm

/**
* @see \App\Http\Controllers\Api\MobileAuthController::requestSignupOtp
* @see app/Http/Controllers/Api/MobileAuthController.php:23
* @route '/api/mobile/signup/otp'
*/
export const requestSignupOtp = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: requestSignupOtp.url(options),
    method: 'post',
})

requestSignupOtp.definition = {
    methods: ["post"],
    url: '/api/mobile/signup/otp',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\MobileAuthController::requestSignupOtp
* @see app/Http/Controllers/Api/MobileAuthController.php:23
* @route '/api/mobile/signup/otp'
*/
requestSignupOtp.url = (options?: RouteQueryOptions) => {
    return requestSignupOtp.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\MobileAuthController::requestSignupOtp
* @see app/Http/Controllers/Api/MobileAuthController.php:23
* @route '/api/mobile/signup/otp'
*/
requestSignupOtp.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: requestSignupOtp.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\MobileAuthController::requestSignupOtp
* @see app/Http/Controllers/Api/MobileAuthController.php:23
* @route '/api/mobile/signup/otp'
*/
const requestSignupOtpForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: requestSignupOtp.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\MobileAuthController::requestSignupOtp
* @see app/Http/Controllers/Api/MobileAuthController.php:23
* @route '/api/mobile/signup/otp'
*/
requestSignupOtpForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: requestSignupOtp.url(options),
    method: 'post',
})

requestSignupOtp.form = requestSignupOtpForm

/**
* @see \App\Http\Controllers\Api\MobileAuthController::verifySignupOtp
* @see app/Http/Controllers/Api/MobileAuthController.php:47
* @route '/api/mobile/signup/verify'
*/
export const verifySignupOtp = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: verifySignupOtp.url(options),
    method: 'post',
})

verifySignupOtp.definition = {
    methods: ["post"],
    url: '/api/mobile/signup/verify',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\MobileAuthController::verifySignupOtp
* @see app/Http/Controllers/Api/MobileAuthController.php:47
* @route '/api/mobile/signup/verify'
*/
verifySignupOtp.url = (options?: RouteQueryOptions) => {
    return verifySignupOtp.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\MobileAuthController::verifySignupOtp
* @see app/Http/Controllers/Api/MobileAuthController.php:47
* @route '/api/mobile/signup/verify'
*/
verifySignupOtp.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: verifySignupOtp.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\MobileAuthController::verifySignupOtp
* @see app/Http/Controllers/Api/MobileAuthController.php:47
* @route '/api/mobile/signup/verify'
*/
const verifySignupOtpForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: verifySignupOtp.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\MobileAuthController::verifySignupOtp
* @see app/Http/Controllers/Api/MobileAuthController.php:47
* @route '/api/mobile/signup/verify'
*/
verifySignupOtpForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: verifySignupOtp.url(options),
    method: 'post',
})

verifySignupOtp.form = verifySignupOtpForm

/**
* @see \App\Http\Controllers\Api\MobileAuthController::requestPasswordResetOtp
* @see app/Http/Controllers/Api/MobileAuthController.php:73
* @route '/api/mobile/password/otp'
*/
export const requestPasswordResetOtp = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: requestPasswordResetOtp.url(options),
    method: 'post',
})

requestPasswordResetOtp.definition = {
    methods: ["post"],
    url: '/api/mobile/password/otp',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\MobileAuthController::requestPasswordResetOtp
* @see app/Http/Controllers/Api/MobileAuthController.php:73
* @route '/api/mobile/password/otp'
*/
requestPasswordResetOtp.url = (options?: RouteQueryOptions) => {
    return requestPasswordResetOtp.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\MobileAuthController::requestPasswordResetOtp
* @see app/Http/Controllers/Api/MobileAuthController.php:73
* @route '/api/mobile/password/otp'
*/
requestPasswordResetOtp.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: requestPasswordResetOtp.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\MobileAuthController::requestPasswordResetOtp
* @see app/Http/Controllers/Api/MobileAuthController.php:73
* @route '/api/mobile/password/otp'
*/
const requestPasswordResetOtpForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: requestPasswordResetOtp.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\MobileAuthController::requestPasswordResetOtp
* @see app/Http/Controllers/Api/MobileAuthController.php:73
* @route '/api/mobile/password/otp'
*/
requestPasswordResetOtpForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: requestPasswordResetOtp.url(options),
    method: 'post',
})

requestPasswordResetOtp.form = requestPasswordResetOtpForm

/**
* @see \App\Http\Controllers\Api\MobileAuthController::resetPasswordWithOtp
* @see app/Http/Controllers/Api/MobileAuthController.php:97
* @route '/api/mobile/password/reset'
*/
export const resetPasswordWithOtp = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: resetPasswordWithOtp.url(options),
    method: 'post',
})

resetPasswordWithOtp.definition = {
    methods: ["post"],
    url: '/api/mobile/password/reset',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\MobileAuthController::resetPasswordWithOtp
* @see app/Http/Controllers/Api/MobileAuthController.php:97
* @route '/api/mobile/password/reset'
*/
resetPasswordWithOtp.url = (options?: RouteQueryOptions) => {
    return resetPasswordWithOtp.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\MobileAuthController::resetPasswordWithOtp
* @see app/Http/Controllers/Api/MobileAuthController.php:97
* @route '/api/mobile/password/reset'
*/
resetPasswordWithOtp.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: resetPasswordWithOtp.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\MobileAuthController::resetPasswordWithOtp
* @see app/Http/Controllers/Api/MobileAuthController.php:97
* @route '/api/mobile/password/reset'
*/
const resetPasswordWithOtpForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: resetPasswordWithOtp.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\MobileAuthController::resetPasswordWithOtp
* @see app/Http/Controllers/Api/MobileAuthController.php:97
* @route '/api/mobile/password/reset'
*/
resetPasswordWithOtpForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: resetPasswordWithOtp.url(options),
    method: 'post',
})

resetPasswordWithOtp.form = resetPasswordWithOtpForm

/**
* @see \App\Http\Controllers\Api\MobileAuthController::twoFactorChallenge
* @see app/Http/Controllers/Api/MobileAuthController.php:178
* @route '/api/mobile/two-factor-challenge'
*/
export const twoFactorChallenge = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: twoFactorChallenge.url(options),
    method: 'post',
})

twoFactorChallenge.definition = {
    methods: ["post"],
    url: '/api/mobile/two-factor-challenge',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\MobileAuthController::twoFactorChallenge
* @see app/Http/Controllers/Api/MobileAuthController.php:178
* @route '/api/mobile/two-factor-challenge'
*/
twoFactorChallenge.url = (options?: RouteQueryOptions) => {
    return twoFactorChallenge.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\MobileAuthController::twoFactorChallenge
* @see app/Http/Controllers/Api/MobileAuthController.php:178
* @route '/api/mobile/two-factor-challenge'
*/
twoFactorChallenge.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: twoFactorChallenge.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\MobileAuthController::twoFactorChallenge
* @see app/Http/Controllers/Api/MobileAuthController.php:178
* @route '/api/mobile/two-factor-challenge'
*/
const twoFactorChallengeForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: twoFactorChallenge.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\MobileAuthController::twoFactorChallenge
* @see app/Http/Controllers/Api/MobileAuthController.php:178
* @route '/api/mobile/two-factor-challenge'
*/
twoFactorChallengeForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: twoFactorChallenge.url(options),
    method: 'post',
})

twoFactorChallenge.form = twoFactorChallengeForm

/**
* @see \App\Http\Controllers\Api\MobileAuthController::me
* @see app/Http/Controllers/Api/MobileAuthController.php:245
* @route '/api/mobile/me'
*/
export const me = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: me.url(options),
    method: 'get',
})

me.definition = {
    methods: ["get","head"],
    url: '/api/mobile/me',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Api\MobileAuthController::me
* @see app/Http/Controllers/Api/MobileAuthController.php:245
* @route '/api/mobile/me'
*/
me.url = (options?: RouteQueryOptions) => {
    return me.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\MobileAuthController::me
* @see app/Http/Controllers/Api/MobileAuthController.php:245
* @route '/api/mobile/me'
*/
me.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: me.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\MobileAuthController::me
* @see app/Http/Controllers/Api/MobileAuthController.php:245
* @route '/api/mobile/me'
*/
me.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: me.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Api\MobileAuthController::me
* @see app/Http/Controllers/Api/MobileAuthController.php:245
* @route '/api/mobile/me'
*/
const meForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: me.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\MobileAuthController::me
* @see app/Http/Controllers/Api/MobileAuthController.php:245
* @route '/api/mobile/me'
*/
meForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: me.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\MobileAuthController::me
* @see app/Http/Controllers/Api/MobileAuthController.php:245
* @route '/api/mobile/me'
*/
meForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: me.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

me.form = meForm

/**
* @see \App\Http\Controllers\Api\MobileAuthController::logout
* @see app/Http/Controllers/Api/MobileAuthController.php:253
* @route '/api/mobile/logout'
*/
export const logout = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: logout.url(options),
    method: 'post',
})

logout.definition = {
    methods: ["post"],
    url: '/api/mobile/logout',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\MobileAuthController::logout
* @see app/Http/Controllers/Api/MobileAuthController.php:253
* @route '/api/mobile/logout'
*/
logout.url = (options?: RouteQueryOptions) => {
    return logout.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\MobileAuthController::logout
* @see app/Http/Controllers/Api/MobileAuthController.php:253
* @route '/api/mobile/logout'
*/
logout.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: logout.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\MobileAuthController::logout
* @see app/Http/Controllers/Api/MobileAuthController.php:253
* @route '/api/mobile/logout'
*/
const logoutForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: logout.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\MobileAuthController::logout
* @see app/Http/Controllers/Api/MobileAuthController.php:253
* @route '/api/mobile/logout'
*/
logoutForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: logout.url(options),
    method: 'post',
})

logout.form = logoutForm

const MobileAuthController = { login, requestSignupOtp, verifySignupOtp, requestPasswordResetOtp, resetPasswordWithOtp, twoFactorChallenge, me, logout }

export default MobileAuthController