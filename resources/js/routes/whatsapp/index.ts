import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../wayfinder'
/**
* @see \App\Http\Controllers\WhatsAppConnectionPageController::__invoke
* @see app/Http/Controllers/WhatsAppConnectionPageController.php:11
* @route '/whatsapp/connections'
*/
export const connections = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: connections.url(options),
    method: 'get',
})

connections.definition = {
    methods: ["get","head"],
    url: '/whatsapp/connections',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\WhatsAppConnectionPageController::__invoke
* @see app/Http/Controllers/WhatsAppConnectionPageController.php:11
* @route '/whatsapp/connections'
*/
connections.url = (options?: RouteQueryOptions) => {
    return connections.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\WhatsAppConnectionPageController::__invoke
* @see app/Http/Controllers/WhatsAppConnectionPageController.php:11
* @route '/whatsapp/connections'
*/
connections.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: connections.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\WhatsAppConnectionPageController::__invoke
* @see app/Http/Controllers/WhatsAppConnectionPageController.php:11
* @route '/whatsapp/connections'
*/
connections.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: connections.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\WhatsAppConnectionPageController::__invoke
* @see app/Http/Controllers/WhatsAppConnectionPageController.php:11
* @route '/whatsapp/connections'
*/
const connectionsForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: connections.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\WhatsAppConnectionPageController::__invoke
* @see app/Http/Controllers/WhatsAppConnectionPageController.php:11
* @route '/whatsapp/connections'
*/
connectionsForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: connections.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\WhatsAppConnectionPageController::__invoke
* @see app/Http/Controllers/WhatsAppConnectionPageController.php:11
* @route '/whatsapp/connections'
*/
connectionsForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: connections.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

connections.form = connectionsForm

/**
* @see \Inertia\Controller::__invoke
* @see vendor/inertiajs/inertia-laravel/src/Controller.php:13
* @route '/whatsapp/prevent-ban'
*/
export const preventBan = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: preventBan.url(options),
    method: 'get',
})

preventBan.definition = {
    methods: ["get","head"],
    url: '/whatsapp/prevent-ban',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Inertia\Controller::__invoke
* @see vendor/inertiajs/inertia-laravel/src/Controller.php:13
* @route '/whatsapp/prevent-ban'
*/
preventBan.url = (options?: RouteQueryOptions) => {
    return preventBan.definition.url + queryParams(options)
}

/**
* @see \Inertia\Controller::__invoke
* @see vendor/inertiajs/inertia-laravel/src/Controller.php:13
* @route '/whatsapp/prevent-ban'
*/
preventBan.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: preventBan.url(options),
    method: 'get',
})

/**
* @see \Inertia\Controller::__invoke
* @see vendor/inertiajs/inertia-laravel/src/Controller.php:13
* @route '/whatsapp/prevent-ban'
*/
preventBan.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: preventBan.url(options),
    method: 'head',
})

/**
* @see \Inertia\Controller::__invoke
* @see vendor/inertiajs/inertia-laravel/src/Controller.php:13
* @route '/whatsapp/prevent-ban'
*/
const preventBanForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: preventBan.url(options),
    method: 'get',
})

/**
* @see \Inertia\Controller::__invoke
* @see vendor/inertiajs/inertia-laravel/src/Controller.php:13
* @route '/whatsapp/prevent-ban'
*/
preventBanForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: preventBan.url(options),
    method: 'get',
})

/**
* @see \Inertia\Controller::__invoke
* @see vendor/inertiajs/inertia-laravel/src/Controller.php:13
* @route '/whatsapp/prevent-ban'
*/
preventBanForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: preventBan.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

preventBan.form = preventBanForm

const whatsapp = {
    connections: Object.assign(connections, connections),
    preventBan: Object.assign(preventBan, preventBan),
}

export default whatsapp