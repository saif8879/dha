import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\CustomerImportController::index
* @see app/Http/Controllers/CustomerImportController.php:18
* @route '/customers/import'
*/
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/customers/import',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\CustomerImportController::index
* @see app/Http/Controllers/CustomerImportController.php:18
* @route '/customers/import'
*/
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\CustomerImportController::index
* @see app/Http/Controllers/CustomerImportController.php:18
* @route '/customers/import'
*/
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\CustomerImportController::index
* @see app/Http/Controllers/CustomerImportController.php:18
* @route '/customers/import'
*/
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\CustomerImportController::index
* @see app/Http/Controllers/CustomerImportController.php:18
* @route '/customers/import'
*/
const indexForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\CustomerImportController::index
* @see app/Http/Controllers/CustomerImportController.php:18
* @route '/customers/import'
*/
indexForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\CustomerImportController::index
* @see app/Http/Controllers/CustomerImportController.php:18
* @route '/customers/import'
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

/**
* @see \App\Http\Controllers\CustomerImportController::store
* @see app/Http/Controllers/CustomerImportController.php:28
* @route '/customers/import'
*/
export const store = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

store.definition = {
    methods: ["post"],
    url: '/customers/import',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\CustomerImportController::store
* @see app/Http/Controllers/CustomerImportController.php:28
* @route '/customers/import'
*/
store.url = (options?: RouteQueryOptions) => {
    return store.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\CustomerImportController::store
* @see app/Http/Controllers/CustomerImportController.php:28
* @route '/customers/import'
*/
store.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\CustomerImportController::store
* @see app/Http/Controllers/CustomerImportController.php:28
* @route '/customers/import'
*/
const storeForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\CustomerImportController::store
* @see app/Http/Controllers/CustomerImportController.php:28
* @route '/customers/import'
*/
storeForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

store.form = storeForm

/**
* @see \App\Http\Controllers\CustomerImportController::template
* @see app/Http/Controllers/CustomerImportController.php:164
* @route '/customers/import/template'
*/
export const template = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: template.url(options),
    method: 'get',
})

template.definition = {
    methods: ["get","head"],
    url: '/customers/import/template',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\CustomerImportController::template
* @see app/Http/Controllers/CustomerImportController.php:164
* @route '/customers/import/template'
*/
template.url = (options?: RouteQueryOptions) => {
    return template.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\CustomerImportController::template
* @see app/Http/Controllers/CustomerImportController.php:164
* @route '/customers/import/template'
*/
template.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: template.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\CustomerImportController::template
* @see app/Http/Controllers/CustomerImportController.php:164
* @route '/customers/import/template'
*/
template.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: template.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\CustomerImportController::template
* @see app/Http/Controllers/CustomerImportController.php:164
* @route '/customers/import/template'
*/
const templateForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: template.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\CustomerImportController::template
* @see app/Http/Controllers/CustomerImportController.php:164
* @route '/customers/import/template'
*/
templateForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: template.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\CustomerImportController::template
* @see app/Http/Controllers/CustomerImportController.php:164
* @route '/customers/import/template'
*/
templateForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: template.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

template.form = templateForm

const CustomerImportController = { index, store, template }

export default CustomerImportController