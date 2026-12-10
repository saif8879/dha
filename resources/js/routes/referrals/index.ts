import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../wayfinder'
/**
* @see \App\Http\Controllers\ReferralPageController::page
* @see app/Http/Controllers/ReferralPageController.php:14
* @route '/refer-and-earn'
*/
export const page = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: page.url(options),
    method: 'get',
})

page.definition = {
    methods: ["get","head"],
    url: '/refer-and-earn',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\ReferralPageController::page
* @see app/Http/Controllers/ReferralPageController.php:14
* @route '/refer-and-earn'
*/
page.url = (options?: RouteQueryOptions) => {
    return page.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\ReferralPageController::page
* @see app/Http/Controllers/ReferralPageController.php:14
* @route '/refer-and-earn'
*/
page.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: page.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\ReferralPageController::page
* @see app/Http/Controllers/ReferralPageController.php:14
* @route '/refer-and-earn'
*/
page.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: page.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\ReferralPageController::page
* @see app/Http/Controllers/ReferralPageController.php:14
* @route '/refer-and-earn'
*/
const pageForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: page.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\ReferralPageController::page
* @see app/Http/Controllers/ReferralPageController.php:14
* @route '/refer-and-earn'
*/
pageForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: page.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\ReferralPageController::page
* @see app/Http/Controllers/ReferralPageController.php:14
* @route '/refer-and-earn'
*/
pageForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: page.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

page.form = pageForm

const referrals = {
    page: Object.assign(page, page),
}

export default referrals