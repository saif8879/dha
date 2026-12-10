import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../wayfinder'
import google from './google'
/**
* @see \App\Http\Controllers\DemoRequestController::store
* @see app/Http/Controllers/DemoRequestController.php:38
* @route '/website/demo'
*/
export const store = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

store.definition = {
    methods: ["post"],
    url: '/website/demo',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\DemoRequestController::store
* @see app/Http/Controllers/DemoRequestController.php:38
* @route '/website/demo'
*/
store.url = (options?: RouteQueryOptions) => {
    return store.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\DemoRequestController::store
* @see app/Http/Controllers/DemoRequestController.php:38
* @route '/website/demo'
*/
store.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\DemoRequestController::store
* @see app/Http/Controllers/DemoRequestController.php:38
* @route '/website/demo'
*/
const storeForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\DemoRequestController::store
* @see app/Http/Controllers/DemoRequestController.php:38
* @route '/website/demo'
*/
storeForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

store.form = storeForm

const demo = {
    store: Object.assign(store, store),
    google: Object.assign(google, google),
}

export default demo