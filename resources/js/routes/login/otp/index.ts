import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../wayfinder'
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

const otp = {
    request: Object.assign(request, request),
    verify: Object.assign(verify, verify),
}

export default otp