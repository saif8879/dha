import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../wayfinder'
/**
* @see \App\Http\Controllers\MobileAssociationController::android
* @see app/Http/Controllers/MobileAssociationController.php:9
* @route '/.well-known/assetlinks.json'
*/
export const android = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: android.url(options),
    method: 'get',
})

android.definition = {
    methods: ["get","head"],
    url: '/.well-known/assetlinks.json',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\MobileAssociationController::android
* @see app/Http/Controllers/MobileAssociationController.php:9
* @route '/.well-known/assetlinks.json'
*/
android.url = (options?: RouteQueryOptions) => {
    return android.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\MobileAssociationController::android
* @see app/Http/Controllers/MobileAssociationController.php:9
* @route '/.well-known/assetlinks.json'
*/
android.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: android.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\MobileAssociationController::android
* @see app/Http/Controllers/MobileAssociationController.php:9
* @route '/.well-known/assetlinks.json'
*/
android.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: android.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\MobileAssociationController::android
* @see app/Http/Controllers/MobileAssociationController.php:9
* @route '/.well-known/assetlinks.json'
*/
const androidForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: android.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\MobileAssociationController::android
* @see app/Http/Controllers/MobileAssociationController.php:9
* @route '/.well-known/assetlinks.json'
*/
androidForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: android.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\MobileAssociationController::android
* @see app/Http/Controllers/MobileAssociationController.php:9
* @route '/.well-known/assetlinks.json'
*/
androidForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: android.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

android.form = androidForm

/**
* @see \App\Http\Controllers\MobileAssociationController::apple
* @see app/Http/Controllers/MobileAssociationController.php:23
* @route '/.well-known/apple-app-site-association'
*/
export const apple = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: apple.url(options),
    method: 'get',
})

apple.definition = {
    methods: ["get","head"],
    url: '/.well-known/apple-app-site-association',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\MobileAssociationController::apple
* @see app/Http/Controllers/MobileAssociationController.php:23
* @route '/.well-known/apple-app-site-association'
*/
apple.url = (options?: RouteQueryOptions) => {
    return apple.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\MobileAssociationController::apple
* @see app/Http/Controllers/MobileAssociationController.php:23
* @route '/.well-known/apple-app-site-association'
*/
apple.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: apple.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\MobileAssociationController::apple
* @see app/Http/Controllers/MobileAssociationController.php:23
* @route '/.well-known/apple-app-site-association'
*/
apple.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: apple.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\MobileAssociationController::apple
* @see app/Http/Controllers/MobileAssociationController.php:23
* @route '/.well-known/apple-app-site-association'
*/
const appleForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: apple.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\MobileAssociationController::apple
* @see app/Http/Controllers/MobileAssociationController.php:23
* @route '/.well-known/apple-app-site-association'
*/
appleForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: apple.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\MobileAssociationController::apple
* @see app/Http/Controllers/MobileAssociationController.php:23
* @route '/.well-known/apple-app-site-association'
*/
appleForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: apple.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

apple.form = appleForm

const mobileAssociation = {
    android: Object.assign(android, android),
    apple: Object.assign(apple, apple),
}

export default mobileAssociation