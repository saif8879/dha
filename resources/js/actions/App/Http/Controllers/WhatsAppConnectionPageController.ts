import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\WhatsAppConnectionPageController::__invoke
* @see app/Http/Controllers/WhatsAppConnectionPageController.php:11
* @route '/whatsapp/connections'
*/
const WhatsAppConnectionPageController = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: WhatsAppConnectionPageController.url(options),
    method: 'get',
})

WhatsAppConnectionPageController.definition = {
    methods: ["get","head"],
    url: '/whatsapp/connections',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\WhatsAppConnectionPageController::__invoke
* @see app/Http/Controllers/WhatsAppConnectionPageController.php:11
* @route '/whatsapp/connections'
*/
WhatsAppConnectionPageController.url = (options?: RouteQueryOptions) => {
    return WhatsAppConnectionPageController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\WhatsAppConnectionPageController::__invoke
* @see app/Http/Controllers/WhatsAppConnectionPageController.php:11
* @route '/whatsapp/connections'
*/
WhatsAppConnectionPageController.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: WhatsAppConnectionPageController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\WhatsAppConnectionPageController::__invoke
* @see app/Http/Controllers/WhatsAppConnectionPageController.php:11
* @route '/whatsapp/connections'
*/
WhatsAppConnectionPageController.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: WhatsAppConnectionPageController.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\WhatsAppConnectionPageController::__invoke
* @see app/Http/Controllers/WhatsAppConnectionPageController.php:11
* @route '/whatsapp/connections'
*/
const WhatsAppConnectionPageControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: WhatsAppConnectionPageController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\WhatsAppConnectionPageController::__invoke
* @see app/Http/Controllers/WhatsAppConnectionPageController.php:11
* @route '/whatsapp/connections'
*/
WhatsAppConnectionPageControllerForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: WhatsAppConnectionPageController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\WhatsAppConnectionPageController::__invoke
* @see app/Http/Controllers/WhatsAppConnectionPageController.php:11
* @route '/whatsapp/connections'
*/
WhatsAppConnectionPageControllerForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: WhatsAppConnectionPageController.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

WhatsAppConnectionPageController.form = WhatsAppConnectionPageControllerForm

export default WhatsAppConnectionPageController