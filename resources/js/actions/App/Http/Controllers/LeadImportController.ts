import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\LeadImportController::index
* @see app/Http/Controllers/LeadImportController.php:21
* @route '/sales/leads/import'
*/
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/sales/leads/import',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\LeadImportController::index
* @see app/Http/Controllers/LeadImportController.php:21
* @route '/sales/leads/import'
*/
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\LeadImportController::index
* @see app/Http/Controllers/LeadImportController.php:21
* @route '/sales/leads/import'
*/
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\LeadImportController::index
* @see app/Http/Controllers/LeadImportController.php:21
* @route '/sales/leads/import'
*/
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\LeadImportController::index
* @see app/Http/Controllers/LeadImportController.php:21
* @route '/sales/leads/import'
*/
const indexForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\LeadImportController::index
* @see app/Http/Controllers/LeadImportController.php:21
* @route '/sales/leads/import'
*/
indexForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\LeadImportController::index
* @see app/Http/Controllers/LeadImportController.php:21
* @route '/sales/leads/import'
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
* @see \App\Http\Controllers\LeadImportController::store
* @see app/Http/Controllers/LeadImportController.php:31
* @route '/sales/leads/import'
*/
export const store = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

store.definition = {
    methods: ["post"],
    url: '/sales/leads/import',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\LeadImportController::store
* @see app/Http/Controllers/LeadImportController.php:31
* @route '/sales/leads/import'
*/
store.url = (options?: RouteQueryOptions) => {
    return store.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\LeadImportController::store
* @see app/Http/Controllers/LeadImportController.php:31
* @route '/sales/leads/import'
*/
store.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\LeadImportController::store
* @see app/Http/Controllers/LeadImportController.php:31
* @route '/sales/leads/import'
*/
const storeForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\LeadImportController::store
* @see app/Http/Controllers/LeadImportController.php:31
* @route '/sales/leads/import'
*/
storeForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

store.form = storeForm

/**
* @see \App\Http\Controllers\LeadImportController::template
* @see app/Http/Controllers/LeadImportController.php:227
* @route '/sales/leads/import/template'
*/
export const template = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: template.url(options),
    method: 'get',
})

template.definition = {
    methods: ["get","head"],
    url: '/sales/leads/import/template',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\LeadImportController::template
* @see app/Http/Controllers/LeadImportController.php:227
* @route '/sales/leads/import/template'
*/
template.url = (options?: RouteQueryOptions) => {
    return template.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\LeadImportController::template
* @see app/Http/Controllers/LeadImportController.php:227
* @route '/sales/leads/import/template'
*/
template.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: template.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\LeadImportController::template
* @see app/Http/Controllers/LeadImportController.php:227
* @route '/sales/leads/import/template'
*/
template.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: template.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\LeadImportController::template
* @see app/Http/Controllers/LeadImportController.php:227
* @route '/sales/leads/import/template'
*/
const templateForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: template.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\LeadImportController::template
* @see app/Http/Controllers/LeadImportController.php:227
* @route '/sales/leads/import/template'
*/
templateForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: template.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\LeadImportController::template
* @see app/Http/Controllers/LeadImportController.php:227
* @route '/sales/leads/import/template'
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

const LeadImportController = { index, store, template }

export default LeadImportController