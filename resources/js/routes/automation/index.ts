import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../wayfinder'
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
* @see \App\Http\Controllers\BusinessOsPageController::workflows
* @see app/Http/Controllers/BusinessOsPageController.php:22
* @route '/automation/workflows'
*/
export const workflows = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: workflows.url(options),
    method: 'get',
})

workflows.definition = {
    methods: ["get","head"],
    url: '/automation/workflows',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\BusinessOsPageController::workflows
* @see app/Http/Controllers/BusinessOsPageController.php:22
* @route '/automation/workflows'
*/
workflows.url = (options?: RouteQueryOptions) => {
    return workflows.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\BusinessOsPageController::workflows
* @see app/Http/Controllers/BusinessOsPageController.php:22
* @route '/automation/workflows'
*/
workflows.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: workflows.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\BusinessOsPageController::workflows
* @see app/Http/Controllers/BusinessOsPageController.php:22
* @route '/automation/workflows'
*/
workflows.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: workflows.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\BusinessOsPageController::workflows
* @see app/Http/Controllers/BusinessOsPageController.php:22
* @route '/automation/workflows'
*/
const workflowsForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: workflows.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\BusinessOsPageController::workflows
* @see app/Http/Controllers/BusinessOsPageController.php:22
* @route '/automation/workflows'
*/
workflowsForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: workflows.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\BusinessOsPageController::workflows
* @see app/Http/Controllers/BusinessOsPageController.php:22
* @route '/automation/workflows'
*/
workflowsForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: workflows.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

workflows.form = workflowsForm

/**
* @see \App\Http\Controllers\AutomationPageController::calendars
* @see app/Http/Controllers/AutomationPageController.php:70
* @route '/automation/calendars'
*/
export const calendars = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: calendars.url(options),
    method: 'get',
})

calendars.definition = {
    methods: ["get","head"],
    url: '/automation/calendars',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\AutomationPageController::calendars
* @see app/Http/Controllers/AutomationPageController.php:70
* @route '/automation/calendars'
*/
calendars.url = (options?: RouteQueryOptions) => {
    return calendars.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\AutomationPageController::calendars
* @see app/Http/Controllers/AutomationPageController.php:70
* @route '/automation/calendars'
*/
calendars.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: calendars.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\AutomationPageController::calendars
* @see app/Http/Controllers/AutomationPageController.php:70
* @route '/automation/calendars'
*/
calendars.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: calendars.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\AutomationPageController::calendars
* @see app/Http/Controllers/AutomationPageController.php:70
* @route '/automation/calendars'
*/
const calendarsForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: calendars.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\AutomationPageController::calendars
* @see app/Http/Controllers/AutomationPageController.php:70
* @route '/automation/calendars'
*/
calendarsForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: calendars.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\AutomationPageController::calendars
* @see app/Http/Controllers/AutomationPageController.php:70
* @route '/automation/calendars'
*/
calendarsForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: calendars.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

calendars.form = calendarsForm

/**
* @see \App\Http\Controllers\ComingSoonModuleController::__invoke
* @see app/Http/Controllers/ComingSoonModuleController.php:12
* @route '/automation/linkedin'
*/
export const linkedin = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: linkedin.url(options),
    method: 'get',
})

linkedin.definition = {
    methods: ["get","head"],
    url: '/automation/linkedin',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\ComingSoonModuleController::__invoke
* @see app/Http/Controllers/ComingSoonModuleController.php:12
* @route '/automation/linkedin'
*/
linkedin.url = (options?: RouteQueryOptions) => {
    return linkedin.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\ComingSoonModuleController::__invoke
* @see app/Http/Controllers/ComingSoonModuleController.php:12
* @route '/automation/linkedin'
*/
linkedin.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: linkedin.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\ComingSoonModuleController::__invoke
* @see app/Http/Controllers/ComingSoonModuleController.php:12
* @route '/automation/linkedin'
*/
linkedin.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: linkedin.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\ComingSoonModuleController::__invoke
* @see app/Http/Controllers/ComingSoonModuleController.php:12
* @route '/automation/linkedin'
*/
const linkedinForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: linkedin.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\ComingSoonModuleController::__invoke
* @see app/Http/Controllers/ComingSoonModuleController.php:12
* @route '/automation/linkedin'
*/
linkedinForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: linkedin.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\ComingSoonModuleController::__invoke
* @see app/Http/Controllers/ComingSoonModuleController.php:12
* @route '/automation/linkedin'
*/
linkedinForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: linkedin.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

linkedin.form = linkedinForm

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/automation/templates'
*/
export const templates = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: templates.url(options),
    method: 'get',
})

templates.definition = {
    methods: ["get","head","post","put","patch","delete","options"],
    url: '/automation/templates',
} satisfies RouteDefinition<["get","head","post","put","patch","delete","options"]>

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/automation/templates'
*/
templates.url = (options?: RouteQueryOptions) => {
    return templates.definition.url + queryParams(options)
}

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/automation/templates'
*/
templates.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: templates.url(options),
    method: 'get',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/automation/templates'
*/
templates.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: templates.url(options),
    method: 'head',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/automation/templates'
*/
templates.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: templates.url(options),
    method: 'post',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/automation/templates'
*/
templates.put = (options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: templates.url(options),
    method: 'put',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/automation/templates'
*/
templates.patch = (options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: templates.url(options),
    method: 'patch',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/automation/templates'
*/
templates.delete = (options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: templates.url(options),
    method: 'delete',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/automation/templates'
*/
templates.options = (options?: RouteQueryOptions): RouteDefinition<'options'> => ({
    url: templates.url(options),
    method: 'options',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/automation/templates'
*/
const templatesForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: templates.url(options),
    method: 'get',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/automation/templates'
*/
templatesForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: templates.url(options),
    method: 'get',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/automation/templates'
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

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/automation/templates'
*/
templatesForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: templates.url(options),
    method: 'post',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/automation/templates'
*/
templatesForm.put = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: templates.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/automation/templates'
*/
templatesForm.patch = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: templates.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PATCH',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/automation/templates'
*/
templatesForm.delete = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: templates.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/automation/templates'
*/
templatesForm.options = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: templates.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'OPTIONS',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

templates.form = templatesForm

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/automation/broadcasts'
*/
export const broadcasts = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: broadcasts.url(options),
    method: 'get',
})

broadcasts.definition = {
    methods: ["get","head","post","put","patch","delete","options"],
    url: '/automation/broadcasts',
} satisfies RouteDefinition<["get","head","post","put","patch","delete","options"]>

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/automation/broadcasts'
*/
broadcasts.url = (options?: RouteQueryOptions) => {
    return broadcasts.definition.url + queryParams(options)
}

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/automation/broadcasts'
*/
broadcasts.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: broadcasts.url(options),
    method: 'get',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/automation/broadcasts'
*/
broadcasts.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: broadcasts.url(options),
    method: 'head',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/automation/broadcasts'
*/
broadcasts.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: broadcasts.url(options),
    method: 'post',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/automation/broadcasts'
*/
broadcasts.put = (options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: broadcasts.url(options),
    method: 'put',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/automation/broadcasts'
*/
broadcasts.patch = (options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: broadcasts.url(options),
    method: 'patch',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/automation/broadcasts'
*/
broadcasts.delete = (options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: broadcasts.url(options),
    method: 'delete',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/automation/broadcasts'
*/
broadcasts.options = (options?: RouteQueryOptions): RouteDefinition<'options'> => ({
    url: broadcasts.url(options),
    method: 'options',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/automation/broadcasts'
*/
const broadcastsForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: broadcasts.url(options),
    method: 'get',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/automation/broadcasts'
*/
broadcastsForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: broadcasts.url(options),
    method: 'get',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/automation/broadcasts'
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

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/automation/broadcasts'
*/
broadcastsForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: broadcasts.url(options),
    method: 'post',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/automation/broadcasts'
*/
broadcastsForm.put = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: broadcasts.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/automation/broadcasts'
*/
broadcastsForm.patch = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: broadcasts.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PATCH',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/automation/broadcasts'
*/
broadcastsForm.delete = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: broadcasts.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/automation/broadcasts'
*/
broadcastsForm.options = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: broadcasts.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'OPTIONS',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

broadcasts.form = broadcastsForm

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/automation/integrations'
*/
export const integrations = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: integrations.url(options),
    method: 'get',
})

integrations.definition = {
    methods: ["get","head","post","put","patch","delete","options"],
    url: '/automation/integrations',
} satisfies RouteDefinition<["get","head","post","put","patch","delete","options"]>

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/automation/integrations'
*/
integrations.url = (options?: RouteQueryOptions) => {
    return integrations.definition.url + queryParams(options)
}

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/automation/integrations'
*/
integrations.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: integrations.url(options),
    method: 'get',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/automation/integrations'
*/
integrations.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: integrations.url(options),
    method: 'head',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/automation/integrations'
*/
integrations.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: integrations.url(options),
    method: 'post',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/automation/integrations'
*/
integrations.put = (options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: integrations.url(options),
    method: 'put',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/automation/integrations'
*/
integrations.patch = (options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: integrations.url(options),
    method: 'patch',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/automation/integrations'
*/
integrations.delete = (options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: integrations.url(options),
    method: 'delete',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/automation/integrations'
*/
integrations.options = (options?: RouteQueryOptions): RouteDefinition<'options'> => ({
    url: integrations.url(options),
    method: 'options',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/automation/integrations'
*/
const integrationsForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: integrations.url(options),
    method: 'get',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/automation/integrations'
*/
integrationsForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: integrations.url(options),
    method: 'get',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/automation/integrations'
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

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/automation/integrations'
*/
integrationsForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: integrations.url(options),
    method: 'post',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/automation/integrations'
*/
integrationsForm.put = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: integrations.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/automation/integrations'
*/
integrationsForm.patch = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: integrations.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PATCH',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/automation/integrations'
*/
integrationsForm.delete = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: integrations.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/automation/integrations'
*/
integrationsForm.options = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: integrations.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'OPTIONS',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

integrations.form = integrationsForm

const automation = {
    routing: Object.assign(routing, routing),
    workflows: Object.assign(workflows, workflows),
    calendars: Object.assign(calendars, calendars),
    linkedin: Object.assign(linkedin, linkedin),
    templates: Object.assign(templates, templates),
    broadcasts: Object.assign(broadcasts, broadcasts),
    integrations: Object.assign(integrations, integrations),
}

export default automation