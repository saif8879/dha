import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\AutomationPageController::routing
* @see app/Http/Controllers/AutomationPageController.php:19
* @route '/automation/routing'
*/
export const routing = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: routing.url(options),
    method: 'get',
})

routing.definition = {
    methods: ["get","head"],
    url: '/automation/routing',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\AutomationPageController::routing
* @see app/Http/Controllers/AutomationPageController.php:19
* @route '/automation/routing'
*/
routing.url = (options?: RouteQueryOptions) => {
    return routing.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\AutomationPageController::routing
* @see app/Http/Controllers/AutomationPageController.php:19
* @route '/automation/routing'
*/
routing.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: routing.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\AutomationPageController::routing
* @see app/Http/Controllers/AutomationPageController.php:19
* @route '/automation/routing'
*/
routing.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: routing.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\AutomationPageController::routing
* @see app/Http/Controllers/AutomationPageController.php:19
* @route '/automation/routing'
*/
const routingForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: routing.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\AutomationPageController::routing
* @see app/Http/Controllers/AutomationPageController.php:19
* @route '/automation/routing'
*/
routingForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: routing.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\AutomationPageController::routing
* @see app/Http/Controllers/AutomationPageController.php:19
* @route '/automation/routing'
*/
routingForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: routing.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

routing.form = routingForm

/**
* @see \App\Http\Controllers\AutomationPageController::integrations
* @see app/Http/Controllers/AutomationPageController.php:70
* @route '/automation/calendars'
*/
export const integrations = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: integrations.url(options),
    method: 'get',
})

integrations.definition = {
    methods: ["get","head"],
    url: '/automation/calendars',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\AutomationPageController::integrations
* @see app/Http/Controllers/AutomationPageController.php:70
* @route '/automation/calendars'
*/
integrations.url = (options?: RouteQueryOptions) => {
    return integrations.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\AutomationPageController::integrations
* @see app/Http/Controllers/AutomationPageController.php:70
* @route '/automation/calendars'
*/
integrations.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: integrations.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\AutomationPageController::integrations
* @see app/Http/Controllers/AutomationPageController.php:70
* @route '/automation/calendars'
*/
integrations.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: integrations.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\AutomationPageController::integrations
* @see app/Http/Controllers/AutomationPageController.php:70
* @route '/automation/calendars'
*/
const integrationsForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: integrations.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\AutomationPageController::integrations
* @see app/Http/Controllers/AutomationPageController.php:70
* @route '/automation/calendars'
*/
integrationsForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: integrations.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\AutomationPageController::integrations
* @see app/Http/Controllers/AutomationPageController.php:70
* @route '/automation/calendars'
*/
integrationsForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: integrations.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

integrations.form = integrationsForm

/**
* @see \App\Http\Controllers\AutomationPageController::templates
* @see app/Http/Controllers/AutomationPageController.php:34
* @route '/marketing/templates'
*/
export const templates = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: templates.url(options),
    method: 'get',
})

templates.definition = {
    methods: ["get","head"],
    url: '/marketing/templates',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\AutomationPageController::templates
* @see app/Http/Controllers/AutomationPageController.php:34
* @route '/marketing/templates'
*/
templates.url = (options?: RouteQueryOptions) => {
    return templates.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\AutomationPageController::templates
* @see app/Http/Controllers/AutomationPageController.php:34
* @route '/marketing/templates'
*/
templates.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: templates.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\AutomationPageController::templates
* @see app/Http/Controllers/AutomationPageController.php:34
* @route '/marketing/templates'
*/
templates.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: templates.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\AutomationPageController::templates
* @see app/Http/Controllers/AutomationPageController.php:34
* @route '/marketing/templates'
*/
const templatesForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: templates.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\AutomationPageController::templates
* @see app/Http/Controllers/AutomationPageController.php:34
* @route '/marketing/templates'
*/
templatesForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: templates.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\AutomationPageController::templates
* @see app/Http/Controllers/AutomationPageController.php:34
* @route '/marketing/templates'
*/
templatesForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: templates.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

templates.form = templatesForm

/**
* @see \App\Http\Controllers\AutomationPageController::broadcasts
* @see app/Http/Controllers/AutomationPageController.php:46
* @route '/marketing/campaigns'
*/
export const broadcasts = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: broadcasts.url(options),
    method: 'get',
})

broadcasts.definition = {
    methods: ["get","head"],
    url: '/marketing/campaigns',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\AutomationPageController::broadcasts
* @see app/Http/Controllers/AutomationPageController.php:46
* @route '/marketing/campaigns'
*/
broadcasts.url = (options?: RouteQueryOptions) => {
    return broadcasts.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\AutomationPageController::broadcasts
* @see app/Http/Controllers/AutomationPageController.php:46
* @route '/marketing/campaigns'
*/
broadcasts.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: broadcasts.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\AutomationPageController::broadcasts
* @see app/Http/Controllers/AutomationPageController.php:46
* @route '/marketing/campaigns'
*/
broadcasts.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: broadcasts.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\AutomationPageController::broadcasts
* @see app/Http/Controllers/AutomationPageController.php:46
* @route '/marketing/campaigns'
*/
const broadcastsForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: broadcasts.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\AutomationPageController::broadcasts
* @see app/Http/Controllers/AutomationPageController.php:46
* @route '/marketing/campaigns'
*/
broadcastsForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: broadcasts.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\AutomationPageController::broadcasts
* @see app/Http/Controllers/AutomationPageController.php:46
* @route '/marketing/campaigns'
*/
broadcastsForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: broadcasts.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

broadcasts.form = broadcastsForm

const AutomationPageController = { routing, integrations, templates, broadcasts }

export default AutomationPageController