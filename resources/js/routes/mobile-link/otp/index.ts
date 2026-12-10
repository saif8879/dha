import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../wayfinder'
/**
* @see \App\Http\Controllers\Auth\MobileLinkController::request
* @see app/Http/Controllers/Auth/MobileLinkController.php:46
* @route '/link-mobile/otp'
*/
export const request = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: request.url(options),
    method: 'post',
})

request.definition = {
    methods: ["post"],
    url: '/link-mobile/otp',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Auth\MobileLinkController::request
* @see app/Http/Controllers/Auth/MobileLinkController.php:46
* @route '/link-mobile/otp'
*/
request.url = (options?: RouteQueryOptions) => {
    return request.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Auth\MobileLinkController::request
* @see app/Http/Controllers/Auth/MobileLinkController.php:46
* @route '/link-mobile/otp'
*/
request.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: request.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Auth\MobileLinkController::request
* @see app/Http/Controllers/Auth/MobileLinkController.php:46
* @route '/link-mobile/otp'
*/
const requestForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: request.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Auth\MobileLinkController::request
* @see app/Http/Controllers/Auth/MobileLinkController.php:46
* @route '/link-mobile/otp'
*/
requestForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: request.url(options),
    method: 'post',
})

request.form = requestForm

const otp = {
    request: Object.assign(request, request),
}

export default otp