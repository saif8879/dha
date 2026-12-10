import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Auth\MobileLinkController::create
* @see app/Http/Controllers/Auth/MobileLinkController.php:17
* @route '/link-mobile'
*/
export const create = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: create.url(options),
    method: 'get',
})

create.definition = {
    methods: ["get","head"],
    url: '/link-mobile',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Auth\MobileLinkController::create
* @see app/Http/Controllers/Auth/MobileLinkController.php:17
* @route '/link-mobile'
*/
create.url = (options?: RouteQueryOptions) => {
    return create.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Auth\MobileLinkController::create
* @see app/Http/Controllers/Auth/MobileLinkController.php:17
* @route '/link-mobile'
*/
create.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: create.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Auth\MobileLinkController::create
* @see app/Http/Controllers/Auth/MobileLinkController.php:17
* @route '/link-mobile'
*/
create.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: create.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Auth\MobileLinkController::create
* @see app/Http/Controllers/Auth/MobileLinkController.php:17
* @route '/link-mobile'
*/
const createForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: create.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Auth\MobileLinkController::create
* @see app/Http/Controllers/Auth/MobileLinkController.php:17
* @route '/link-mobile'
*/
createForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: create.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Auth\MobileLinkController::create
* @see app/Http/Controllers/Auth/MobileLinkController.php:17
* @route '/link-mobile'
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
* @see \App\Http\Controllers\Auth\MobileLinkController::store
* @see app/Http/Controllers/Auth/MobileLinkController.php:64
* @route '/link-mobile'
*/
export const store = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

store.definition = {
    methods: ["post"],
    url: '/link-mobile',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Auth\MobileLinkController::store
* @see app/Http/Controllers/Auth/MobileLinkController.php:64
* @route '/link-mobile'
*/
store.url = (options?: RouteQueryOptions) => {
    return store.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Auth\MobileLinkController::store
* @see app/Http/Controllers/Auth/MobileLinkController.php:64
* @route '/link-mobile'
*/
store.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Auth\MobileLinkController::store
* @see app/Http/Controllers/Auth/MobileLinkController.php:64
* @route '/link-mobile'
*/
const storeForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Auth\MobileLinkController::store
* @see app/Http/Controllers/Auth/MobileLinkController.php:64
* @route '/link-mobile'
*/
storeForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

store.form = storeForm

/**
* @see \App\Http\Controllers\Auth\MobileLinkController::skip
* @see app/Http/Controllers/Auth/MobileLinkController.php:90
* @route '/link-mobile/skip'
*/
export const skip = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: skip.url(options),
    method: 'post',
})

skip.definition = {
    methods: ["post"],
    url: '/link-mobile/skip',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Auth\MobileLinkController::skip
* @see app/Http/Controllers/Auth/MobileLinkController.php:90
* @route '/link-mobile/skip'
*/
skip.url = (options?: RouteQueryOptions) => {
    return skip.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Auth\MobileLinkController::skip
* @see app/Http/Controllers/Auth/MobileLinkController.php:90
* @route '/link-mobile/skip'
*/
skip.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: skip.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Auth\MobileLinkController::skip
* @see app/Http/Controllers/Auth/MobileLinkController.php:90
* @route '/link-mobile/skip'
*/
const skipForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: skip.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Auth\MobileLinkController::skip
* @see app/Http/Controllers/Auth/MobileLinkController.php:90
* @route '/link-mobile/skip'
*/
skipForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: skip.url(options),
    method: 'post',
})

skip.form = skipForm

/**
* @see \App\Http\Controllers\Auth\MobileLinkController::requestOtp
* @see app/Http/Controllers/Auth/MobileLinkController.php:46
* @route '/link-mobile/otp'
*/
export const requestOtp = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: requestOtp.url(options),
    method: 'post',
})

requestOtp.definition = {
    methods: ["post"],
    url: '/link-mobile/otp',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Auth\MobileLinkController::requestOtp
* @see app/Http/Controllers/Auth/MobileLinkController.php:46
* @route '/link-mobile/otp'
*/
requestOtp.url = (options?: RouteQueryOptions) => {
    return requestOtp.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Auth\MobileLinkController::requestOtp
* @see app/Http/Controllers/Auth/MobileLinkController.php:46
* @route '/link-mobile/otp'
*/
requestOtp.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: requestOtp.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Auth\MobileLinkController::requestOtp
* @see app/Http/Controllers/Auth/MobileLinkController.php:46
* @route '/link-mobile/otp'
*/
const requestOtpForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: requestOtp.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Auth\MobileLinkController::requestOtp
* @see app/Http/Controllers/Auth/MobileLinkController.php:46
* @route '/link-mobile/otp'
*/
requestOtpForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: requestOtp.url(options),
    method: 'post',
})

requestOtp.form = requestOtpForm

/**
* @see \App\Http\Controllers\Auth\MobileLinkController::verify
* @see app/Http/Controllers/Auth/MobileLinkController.php:104
* @route '/link-mobile/verify'
*/
export const verify = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: verify.url(options),
    method: 'post',
})

verify.definition = {
    methods: ["post"],
    url: '/link-mobile/verify',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Auth\MobileLinkController::verify
* @see app/Http/Controllers/Auth/MobileLinkController.php:104
* @route '/link-mobile/verify'
*/
verify.url = (options?: RouteQueryOptions) => {
    return verify.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Auth\MobileLinkController::verify
* @see app/Http/Controllers/Auth/MobileLinkController.php:104
* @route '/link-mobile/verify'
*/
verify.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: verify.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Auth\MobileLinkController::verify
* @see app/Http/Controllers/Auth/MobileLinkController.php:104
* @route '/link-mobile/verify'
*/
const verifyForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: verify.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Auth\MobileLinkController::verify
* @see app/Http/Controllers/Auth/MobileLinkController.php:104
* @route '/link-mobile/verify'
*/
verifyForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: verify.url(options),
    method: 'post',
})

verify.form = verifyForm

const MobileLinkController = { create, store, skip, requestOtp, verify }

export default MobileLinkController