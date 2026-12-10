import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../wayfinder'
/**
* @see \App\Http\Controllers\BusinessOsPageController::settings
* @see app/Http/Controllers/BusinessOsPageController.php:22
* @route '/workspace'
*/
export const settings = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: settings.url(options),
    method: 'get',
})

settings.definition = {
    methods: ["get","head"],
    url: '/workspace',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\BusinessOsPageController::settings
* @see app/Http/Controllers/BusinessOsPageController.php:22
* @route '/workspace'
*/
settings.url = (options?: RouteQueryOptions) => {
    return settings.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\BusinessOsPageController::settings
* @see app/Http/Controllers/BusinessOsPageController.php:22
* @route '/workspace'
*/
settings.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: settings.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\BusinessOsPageController::settings
* @see app/Http/Controllers/BusinessOsPageController.php:22
* @route '/workspace'
*/
settings.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: settings.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\BusinessOsPageController::settings
* @see app/Http/Controllers/BusinessOsPageController.php:22
* @route '/workspace'
*/
const settingsForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: settings.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\BusinessOsPageController::settings
* @see app/Http/Controllers/BusinessOsPageController.php:22
* @route '/workspace'
*/
settingsForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: settings.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\BusinessOsPageController::settings
* @see app/Http/Controllers/BusinessOsPageController.php:22
* @route '/workspace'
*/
settingsForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: settings.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

settings.form = settingsForm

/**
* @see \App\Http\Controllers\BusinessOsPageController::plan
* @see app/Http/Controllers/BusinessOsPageController.php:22
* @route '/workspace/plan'
*/
export const plan = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: plan.url(options),
    method: 'get',
})

plan.definition = {
    methods: ["get","head"],
    url: '/workspace/plan',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\BusinessOsPageController::plan
* @see app/Http/Controllers/BusinessOsPageController.php:22
* @route '/workspace/plan'
*/
plan.url = (options?: RouteQueryOptions) => {
    return plan.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\BusinessOsPageController::plan
* @see app/Http/Controllers/BusinessOsPageController.php:22
* @route '/workspace/plan'
*/
plan.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: plan.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\BusinessOsPageController::plan
* @see app/Http/Controllers/BusinessOsPageController.php:22
* @route '/workspace/plan'
*/
plan.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: plan.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\BusinessOsPageController::plan
* @see app/Http/Controllers/BusinessOsPageController.php:22
* @route '/workspace/plan'
*/
const planForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: plan.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\BusinessOsPageController::plan
* @see app/Http/Controllers/BusinessOsPageController.php:22
* @route '/workspace/plan'
*/
planForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: plan.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\BusinessOsPageController::plan
* @see app/Http/Controllers/BusinessOsPageController.php:22
* @route '/workspace/plan'
*/
planForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: plan.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

plan.form = planForm

const workspace = {
    settings: Object.assign(settings, settings),
    plan: Object.assign(plan, plan),
}

export default workspace