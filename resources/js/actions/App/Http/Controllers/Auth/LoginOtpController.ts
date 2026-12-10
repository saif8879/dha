import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Auth\LoginOtpController::request
* @see app/Http/Controllers/Auth/LoginOtpController.php:19
* @route '/login/otp'
*/
export const request = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: request.url(options),
    method: 'post',
})

request.definition = {
    methods: ["post"],
    url: '/login/otp',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Auth\LoginOtpController::request
* @see app/Http/Controllers/Auth/LoginOtpController.php:19
* @route '/login/otp'
*/
request.url = (options?: RouteQueryOptions) => {
    return request.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Auth\LoginOtpController::request
* @see app/Http/Controllers/Auth/LoginOtpController.php:19
* @route '/login/otp'
*/
request.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: request.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Auth\LoginOtpController::request
* @see app/Http/Controllers/Auth/LoginOtpController.php:19
* @route '/login/otp'
*/
const requestForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: request.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Auth\LoginOtpController::request
* @see app/Http/Controllers/Auth/LoginOtpController.php:19
* @route '/login/otp'
*/
requestForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: request.url(options),
    method: 'post',
})

request.form = requestForm

/**
* @see \App\Http\Controllers\Auth\LoginOtpController::verify
* @see app/Http/Controllers/Auth/LoginOtpController.php:59
* @route '/login/verify'
*/
export const verify = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: verify.url(options),
    method: 'post',
})

verify.definition = {
    methods: ["post"],
    url: '/login/verify',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Auth\LoginOtpController::verify
* @see app/Http/Controllers/Auth/LoginOtpController.php:59
* @route '/login/verify'
*/
verify.url = (options?: RouteQueryOptions) => {
    return verify.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Auth\LoginOtpController::verify
* @see app/Http/Controllers/Auth/LoginOtpController.php:59
* @route '/login/verify'
*/
verify.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: verify.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Auth\LoginOtpController::verify
* @see app/Http/Controllers/Auth/LoginOtpController.php:59
* @route '/login/verify'
*/
const verifyForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: verify.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Auth\LoginOtpController::verify
* @see app/Http/Controllers/Auth/LoginOtpController.php:59
* @route '/login/verify'
*/
verifyForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: verify.url(options),
    method: 'post',
})

verify.form = verifyForm

/**
* @see \App\Http\Controllers\Auth\LoginOtpController::requestLegacyEmail
* @see app/Http/Controllers/Auth/LoginOtpController.php:126
* @route '/login/legacy-email/otp'
*/
export const requestLegacyEmail = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: requestLegacyEmail.url(options),
    method: 'post',
})

requestLegacyEmail.definition = {
    methods: ["post"],
    url: '/login/legacy-email/otp',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Auth\LoginOtpController::requestLegacyEmail
* @see app/Http/Controllers/Auth/LoginOtpController.php:126
* @route '/login/legacy-email/otp'
*/
requestLegacyEmail.url = (options?: RouteQueryOptions) => {
    return requestLegacyEmail.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Auth\LoginOtpController::requestLegacyEmail
* @see app/Http/Controllers/Auth/LoginOtpController.php:126
* @route '/login/legacy-email/otp'
*/
requestLegacyEmail.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: requestLegacyEmail.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Auth\LoginOtpController::requestLegacyEmail
* @see app/Http/Controllers/Auth/LoginOtpController.php:126
* @route '/login/legacy-email/otp'
*/
const requestLegacyEmailForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: requestLegacyEmail.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Auth\LoginOtpController::requestLegacyEmail
* @see app/Http/Controllers/Auth/LoginOtpController.php:126
* @route '/login/legacy-email/otp'
*/
requestLegacyEmailForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: requestLegacyEmail.url(options),
    method: 'post',
})

requestLegacyEmail.form = requestLegacyEmailForm

/**
* @see \App\Http\Controllers\Auth\LoginOtpController::verifyLegacyEmail
* @see app/Http/Controllers/Auth/LoginOtpController.php:133
* @route '/login/legacy-email/verify'
*/
export const verifyLegacyEmail = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: verifyLegacyEmail.url(options),
    method: 'post',
})

verifyLegacyEmail.definition = {
    methods: ["post"],
    url: '/login/legacy-email/verify',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Auth\LoginOtpController::verifyLegacyEmail
* @see app/Http/Controllers/Auth/LoginOtpController.php:133
* @route '/login/legacy-email/verify'
*/
verifyLegacyEmail.url = (options?: RouteQueryOptions) => {
    return verifyLegacyEmail.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Auth\LoginOtpController::verifyLegacyEmail
* @see app/Http/Controllers/Auth/LoginOtpController.php:133
* @route '/login/legacy-email/verify'
*/
verifyLegacyEmail.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: verifyLegacyEmail.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Auth\LoginOtpController::verifyLegacyEmail
* @see app/Http/Controllers/Auth/LoginOtpController.php:133
* @route '/login/legacy-email/verify'
*/
const verifyLegacyEmailForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: verifyLegacyEmail.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Auth\LoginOtpController::verifyLegacyEmail
* @see app/Http/Controllers/Auth/LoginOtpController.php:133
* @route '/login/legacy-email/verify'
*/
verifyLegacyEmailForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: verifyLegacyEmail.url(options),
    method: 'post',
})

verifyLegacyEmail.form = verifyLegacyEmailForm

const LoginOtpController = { request, verify, requestLegacyEmail, verifyLegacyEmail }

export default LoginOtpController