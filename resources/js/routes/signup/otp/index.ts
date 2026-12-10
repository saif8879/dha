import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../wayfinder'
/**
* @see \App\Http\Controllers\Auth\SignupController::request
* @see app/Http/Controllers/Auth/SignupController.php:49
* @route '/signup/otp'
*/
export const request = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: request.url(options),
    method: 'post',
})

request.definition = {
    methods: ["post"],
    url: '/signup/otp',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Auth\SignupController::request
* @see app/Http/Controllers/Auth/SignupController.php:49
* @route '/signup/otp'
*/
request.url = (options?: RouteQueryOptions) => {
    return request.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Auth\SignupController::request
* @see app/Http/Controllers/Auth/SignupController.php:49
* @route '/signup/otp'
*/
request.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: request.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Auth\SignupController::request
* @see app/Http/Controllers/Auth/SignupController.php:49
* @route '/signup/otp'
*/
const requestForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: request.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Auth\SignupController::request
* @see app/Http/Controllers/Auth/SignupController.php:49
* @route '/signup/otp'
*/
requestForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: request.url(options),
    method: 'post',
})

request.form = requestForm

/**
* @see \App\Http\Controllers\Auth\SignupController::verify
* @see app/Http/Controllers/Auth/SignupController.php:127
* @route '/signup/verify'
*/
export const verify = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: verify.url(options),
    method: 'post',
})

verify.definition = {
    methods: ["post"],
    url: '/signup/verify',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Auth\SignupController::verify
* @see app/Http/Controllers/Auth/SignupController.php:127
* @route '/signup/verify'
*/
verify.url = (options?: RouteQueryOptions) => {
    return verify.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Auth\SignupController::verify
* @see app/Http/Controllers/Auth/SignupController.php:127
* @route '/signup/verify'
*/
verify.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: verify.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Auth\SignupController::verify
* @see app/Http/Controllers/Auth/SignupController.php:127
* @route '/signup/verify'
*/
const verifyForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: verify.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Auth\SignupController::verify
* @see app/Http/Controllers/Auth/SignupController.php:127
* @route '/signup/verify'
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