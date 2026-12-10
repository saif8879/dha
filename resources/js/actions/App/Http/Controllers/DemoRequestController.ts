import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\DemoRequestController::create
* @see app/Http/Controllers/DemoRequestController.php:25
* @route '/website/demo'
*/
export const create = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: create.url(options),
    method: 'get',
})

create.definition = {
    methods: ["get","head"],
    url: '/website/demo',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\DemoRequestController::create
* @see app/Http/Controllers/DemoRequestController.php:25
* @route '/website/demo'
*/
create.url = (options?: RouteQueryOptions) => {
    return create.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\DemoRequestController::create
* @see app/Http/Controllers/DemoRequestController.php:25
* @route '/website/demo'
*/
create.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: create.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\DemoRequestController::create
* @see app/Http/Controllers/DemoRequestController.php:25
* @route '/website/demo'
*/
create.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: create.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\DemoRequestController::create
* @see app/Http/Controllers/DemoRequestController.php:25
* @route '/website/demo'
*/
const createForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: create.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\DemoRequestController::create
* @see app/Http/Controllers/DemoRequestController.php:25
* @route '/website/demo'
*/
createForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: create.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\DemoRequestController::create
* @see app/Http/Controllers/DemoRequestController.php:25
* @route '/website/demo'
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

/**
* @see \App\Http\Controllers\DemoRequestController::googleCallback
* @see app/Http/Controllers/DemoRequestController.php:114
* @route '/website/demo/google/callback'
*/
export const googleCallback = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: googleCallback.url(options),
    method: 'get',
})

googleCallback.definition = {
    methods: ["get","head"],
    url: '/website/demo/google/callback',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\DemoRequestController::googleCallback
* @see app/Http/Controllers/DemoRequestController.php:114
* @route '/website/demo/google/callback'
*/
googleCallback.url = (options?: RouteQueryOptions) => {
    return googleCallback.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\DemoRequestController::googleCallback
* @see app/Http/Controllers/DemoRequestController.php:114
* @route '/website/demo/google/callback'
*/
googleCallback.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: googleCallback.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\DemoRequestController::googleCallback
* @see app/Http/Controllers/DemoRequestController.php:114
* @route '/website/demo/google/callback'
*/
googleCallback.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: googleCallback.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\DemoRequestController::googleCallback
* @see app/Http/Controllers/DemoRequestController.php:114
* @route '/website/demo/google/callback'
*/
const googleCallbackForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: googleCallback.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\DemoRequestController::googleCallback
* @see app/Http/Controllers/DemoRequestController.php:114
* @route '/website/demo/google/callback'
*/
googleCallbackForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: googleCallback.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\DemoRequestController::googleCallback
* @see app/Http/Controllers/DemoRequestController.php:114
* @route '/website/demo/google/callback'
*/
googleCallbackForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: googleCallback.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

googleCallback.form = googleCallbackForm

const DemoRequestController = { create, store, googleCallback }

export default DemoRequestController