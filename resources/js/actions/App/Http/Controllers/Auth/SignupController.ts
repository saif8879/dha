import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Auth\SignupController::create
* @see app/Http/Controllers/Auth/SignupController.php:22
* @route '/signup'
*/
export const create = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: create.url(options),
    method: 'get',
})

create.definition = {
    methods: ["get","head"],
    url: '/signup',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Auth\SignupController::create
* @see app/Http/Controllers/Auth/SignupController.php:22
* @route '/signup'
*/
create.url = (options?: RouteQueryOptions) => {
    return create.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Auth\SignupController::create
* @see app/Http/Controllers/Auth/SignupController.php:22
* @route '/signup'
*/
create.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: create.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Auth\SignupController::create
* @see app/Http/Controllers/Auth/SignupController.php:22
* @route '/signup'
*/
create.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: create.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Auth\SignupController::create
* @see app/Http/Controllers/Auth/SignupController.php:22
* @route '/signup'
*/
const createForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: create.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Auth\SignupController::create
* @see app/Http/Controllers/Auth/SignupController.php:22
* @route '/signup'
*/
createForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: create.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Auth\SignupController::create
* @see app/Http/Controllers/Auth/SignupController.php:22
* @route '/signup'
*/
createForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: create.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

create.form = createForm

/**
* @see \App\Http\Controllers\Auth\SignupController::requestOtp
* @see app/Http/Controllers/Auth/SignupController.php:49
* @route '/signup/otp'
*/
export const requestOtp = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: requestOtp.url(options),
    method: 'post',
})

requestOtp.definition = {
    methods: ["post"],
    url: '/signup/otp',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Auth\SignupController::requestOtp
* @see app/Http/Controllers/Auth/SignupController.php:49
* @route '/signup/otp'
*/
requestOtp.url = (options?: RouteQueryOptions) => {
    return requestOtp.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Auth\SignupController::requestOtp
* @see app/Http/Controllers/Auth/SignupController.php:49
* @route '/signup/otp'
*/
requestOtp.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: requestOtp.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Auth\SignupController::requestOtp
* @see app/Http/Controllers/Auth/SignupController.php:49
* @route '/signup/otp'
*/
const requestOtpForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: requestOtp.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Auth\SignupController::requestOtp
* @see app/Http/Controllers/Auth/SignupController.php:49
* @route '/signup/otp'
*/
requestOtpForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: requestOtp.url(options),
    method: 'post',
})

requestOtp.form = requestOtpForm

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

const SignupController = { create, requestOtp, verify }

export default SignupController