import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../wayfinder'
import facebookLeadAds from './facebook-lead-ads'
import googleAds from './google-ads'
import googleSheets from './google-sheets'
import shopify from './shopify'
import wordpress from './wordpress'
/**
* @see \App\Http\Controllers\IntegrationPageController::__invoke
* @see app/Http/Controllers/IntegrationPageController.php:25
* @route '/integrations'
*/
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/integrations',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\IntegrationPageController::__invoke
* @see app/Http/Controllers/IntegrationPageController.php:25
* @route '/integrations'
*/
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\IntegrationPageController::__invoke
* @see app/Http/Controllers/IntegrationPageController.php:25
* @route '/integrations'
*/
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\IntegrationPageController::__invoke
* @see app/Http/Controllers/IntegrationPageController.php:25
* @route '/integrations'
*/
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\IntegrationPageController::__invoke
* @see app/Http/Controllers/IntegrationPageController.php:25
* @route '/integrations'
*/
const indexForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\IntegrationPageController::__invoke
* @see app/Http/Controllers/IntegrationPageController.php:25
* @route '/integrations'
*/
indexForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\IntegrationPageController::__invoke
* @see app/Http/Controllers/IntegrationPageController.php:25
* @route '/integrations'
*/
indexForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

index.form = indexForm

const integrations = {
    index: Object.assign(index, index),
    facebookLeadAds: Object.assign(facebookLeadAds, facebookLeadAds),
    googleAds: Object.assign(googleAds, googleAds),
    googleSheets: Object.assign(googleSheets, googleSheets),
    shopify: Object.assign(shopify, shopify),
    wordpress: Object.assign(wordpress, wordpress),
}

export default integrations