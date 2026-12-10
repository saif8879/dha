import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../wayfinder'
/**
* @see \Inertia\Controller::__invoke
* @see vendor/inertiajs/inertia-laravel/src/Controller.php:13
* @route '/'
*/
const Controller980bb49ee7ae63891f1d891d2fbcf1c9 = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: Controller980bb49ee7ae63891f1d891d2fbcf1c9.url(options),
    method: 'get',
})

Controller980bb49ee7ae63891f1d891d2fbcf1c9.definition = {
    methods: ["get","head"],
    url: '/',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Inertia\Controller::__invoke
* @see vendor/inertiajs/inertia-laravel/src/Controller.php:13
* @route '/'
*/
Controller980bb49ee7ae63891f1d891d2fbcf1c9.url = (options?: RouteQueryOptions) => {
    return Controller980bb49ee7ae63891f1d891d2fbcf1c9.definition.url + queryParams(options)
}

/**
* @see \Inertia\Controller::__invoke
* @see vendor/inertiajs/inertia-laravel/src/Controller.php:13
* @route '/'
*/
Controller980bb49ee7ae63891f1d891d2fbcf1c9.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: Controller980bb49ee7ae63891f1d891d2fbcf1c9.url(options),
    method: 'get',
})

/**
* @see \Inertia\Controller::__invoke
* @see vendor/inertiajs/inertia-laravel/src/Controller.php:13
* @route '/'
*/
Controller980bb49ee7ae63891f1d891d2fbcf1c9.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: Controller980bb49ee7ae63891f1d891d2fbcf1c9.url(options),
    method: 'head',
})

/**
* @see \Inertia\Controller::__invoke
* @see vendor/inertiajs/inertia-laravel/src/Controller.php:13
* @route '/'
*/
const Controller980bb49ee7ae63891f1d891d2fbcf1c9Form = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: Controller980bb49ee7ae63891f1d891d2fbcf1c9.url(options),
    method: 'get',
})

/**
* @see \Inertia\Controller::__invoke
* @see vendor/inertiajs/inertia-laravel/src/Controller.php:13
* @route '/'
*/
Controller980bb49ee7ae63891f1d891d2fbcf1c9Form.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: Controller980bb49ee7ae63891f1d891d2fbcf1c9.url(options),
    method: 'get',
})

/**
* @see \Inertia\Controller::__invoke
* @see vendor/inertiajs/inertia-laravel/src/Controller.php:13
* @route '/'
*/
Controller980bb49ee7ae63891f1d891d2fbcf1c9Form.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: Controller980bb49ee7ae63891f1d891d2fbcf1c9.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

Controller980bb49ee7ae63891f1d891d2fbcf1c9.form = Controller980bb49ee7ae63891f1d891d2fbcf1c9Form
/**
* @see \Inertia\Controller::__invoke
* @see vendor/inertiajs/inertia-laravel/src/Controller.php:13
* @route '/website/pricing'
*/
const Controller81fbb8981ae18c5f63103461d09ae8a8 = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: Controller81fbb8981ae18c5f63103461d09ae8a8.url(options),
    method: 'get',
})

Controller81fbb8981ae18c5f63103461d09ae8a8.definition = {
    methods: ["get","head"],
    url: '/website/pricing',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Inertia\Controller::__invoke
* @see vendor/inertiajs/inertia-laravel/src/Controller.php:13
* @route '/website/pricing'
*/
Controller81fbb8981ae18c5f63103461d09ae8a8.url = (options?: RouteQueryOptions) => {
    return Controller81fbb8981ae18c5f63103461d09ae8a8.definition.url + queryParams(options)
}

/**
* @see \Inertia\Controller::__invoke
* @see vendor/inertiajs/inertia-laravel/src/Controller.php:13
* @route '/website/pricing'
*/
Controller81fbb8981ae18c5f63103461d09ae8a8.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: Controller81fbb8981ae18c5f63103461d09ae8a8.url(options),
    method: 'get',
})

/**
* @see \Inertia\Controller::__invoke
* @see vendor/inertiajs/inertia-laravel/src/Controller.php:13
* @route '/website/pricing'
*/
Controller81fbb8981ae18c5f63103461d09ae8a8.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: Controller81fbb8981ae18c5f63103461d09ae8a8.url(options),
    method: 'head',
})

/**
* @see \Inertia\Controller::__invoke
* @see vendor/inertiajs/inertia-laravel/src/Controller.php:13
* @route '/website/pricing'
*/
const Controller81fbb8981ae18c5f63103461d09ae8a8Form = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: Controller81fbb8981ae18c5f63103461d09ae8a8.url(options),
    method: 'get',
})

/**
* @see \Inertia\Controller::__invoke
* @see vendor/inertiajs/inertia-laravel/src/Controller.php:13
* @route '/website/pricing'
*/
Controller81fbb8981ae18c5f63103461d09ae8a8Form.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: Controller81fbb8981ae18c5f63103461d09ae8a8.url(options),
    method: 'get',
})

/**
* @see \Inertia\Controller::__invoke
* @see vendor/inertiajs/inertia-laravel/src/Controller.php:13
* @route '/website/pricing'
*/
Controller81fbb8981ae18c5f63103461d09ae8a8Form.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: Controller81fbb8981ae18c5f63103461d09ae8a8.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

Controller81fbb8981ae18c5f63103461d09ae8a8.form = Controller81fbb8981ae18c5f63103461d09ae8a8Form
/**
* @see \Inertia\Controller::__invoke
* @see vendor/inertiajs/inertia-laravel/src/Controller.php:13
* @route '/website/features'
*/
const Controller2fdac306e8c8839ac46a1ebde1d63757 = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: Controller2fdac306e8c8839ac46a1ebde1d63757.url(options),
    method: 'get',
})

Controller2fdac306e8c8839ac46a1ebde1d63757.definition = {
    methods: ["get","head"],
    url: '/website/features',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Inertia\Controller::__invoke
* @see vendor/inertiajs/inertia-laravel/src/Controller.php:13
* @route '/website/features'
*/
Controller2fdac306e8c8839ac46a1ebde1d63757.url = (options?: RouteQueryOptions) => {
    return Controller2fdac306e8c8839ac46a1ebde1d63757.definition.url + queryParams(options)
}

/**
* @see \Inertia\Controller::__invoke
* @see vendor/inertiajs/inertia-laravel/src/Controller.php:13
* @route '/website/features'
*/
Controller2fdac306e8c8839ac46a1ebde1d63757.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: Controller2fdac306e8c8839ac46a1ebde1d63757.url(options),
    method: 'get',
})

/**
* @see \Inertia\Controller::__invoke
* @see vendor/inertiajs/inertia-laravel/src/Controller.php:13
* @route '/website/features'
*/
Controller2fdac306e8c8839ac46a1ebde1d63757.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: Controller2fdac306e8c8839ac46a1ebde1d63757.url(options),
    method: 'head',
})

/**
* @see \Inertia\Controller::__invoke
* @see vendor/inertiajs/inertia-laravel/src/Controller.php:13
* @route '/website/features'
*/
const Controller2fdac306e8c8839ac46a1ebde1d63757Form = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: Controller2fdac306e8c8839ac46a1ebde1d63757.url(options),
    method: 'get',
})

/**
* @see \Inertia\Controller::__invoke
* @see vendor/inertiajs/inertia-laravel/src/Controller.php:13
* @route '/website/features'
*/
Controller2fdac306e8c8839ac46a1ebde1d63757Form.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: Controller2fdac306e8c8839ac46a1ebde1d63757.url(options),
    method: 'get',
})

/**
* @see \Inertia\Controller::__invoke
* @see vendor/inertiajs/inertia-laravel/src/Controller.php:13
* @route '/website/features'
*/
Controller2fdac306e8c8839ac46a1ebde1d63757Form.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: Controller2fdac306e8c8839ac46a1ebde1d63757.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

Controller2fdac306e8c8839ac46a1ebde1d63757.form = Controller2fdac306e8c8839ac46a1ebde1d63757Form
/**
* @see \Inertia\Controller::__invoke
* @see vendor/inertiajs/inertia-laravel/src/Controller.php:13
* @route '/website/about'
*/
const Controller481d4ae14ac4ec1dabb7e5f2a88e3f81 = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: Controller481d4ae14ac4ec1dabb7e5f2a88e3f81.url(options),
    method: 'get',
})

Controller481d4ae14ac4ec1dabb7e5f2a88e3f81.definition = {
    methods: ["get","head"],
    url: '/website/about',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Inertia\Controller::__invoke
* @see vendor/inertiajs/inertia-laravel/src/Controller.php:13
* @route '/website/about'
*/
Controller481d4ae14ac4ec1dabb7e5f2a88e3f81.url = (options?: RouteQueryOptions) => {
    return Controller481d4ae14ac4ec1dabb7e5f2a88e3f81.definition.url + queryParams(options)
}

/**
* @see \Inertia\Controller::__invoke
* @see vendor/inertiajs/inertia-laravel/src/Controller.php:13
* @route '/website/about'
*/
Controller481d4ae14ac4ec1dabb7e5f2a88e3f81.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: Controller481d4ae14ac4ec1dabb7e5f2a88e3f81.url(options),
    method: 'get',
})

/**
* @see \Inertia\Controller::__invoke
* @see vendor/inertiajs/inertia-laravel/src/Controller.php:13
* @route '/website/about'
*/
Controller481d4ae14ac4ec1dabb7e5f2a88e3f81.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: Controller481d4ae14ac4ec1dabb7e5f2a88e3f81.url(options),
    method: 'head',
})

/**
* @see \Inertia\Controller::__invoke
* @see vendor/inertiajs/inertia-laravel/src/Controller.php:13
* @route '/website/about'
*/
const Controller481d4ae14ac4ec1dabb7e5f2a88e3f81Form = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: Controller481d4ae14ac4ec1dabb7e5f2a88e3f81.url(options),
    method: 'get',
})

/**
* @see \Inertia\Controller::__invoke
* @see vendor/inertiajs/inertia-laravel/src/Controller.php:13
* @route '/website/about'
*/
Controller481d4ae14ac4ec1dabb7e5f2a88e3f81Form.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: Controller481d4ae14ac4ec1dabb7e5f2a88e3f81.url(options),
    method: 'get',
})

/**
* @see \Inertia\Controller::__invoke
* @see vendor/inertiajs/inertia-laravel/src/Controller.php:13
* @route '/website/about'
*/
Controller481d4ae14ac4ec1dabb7e5f2a88e3f81Form.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: Controller481d4ae14ac4ec1dabb7e5f2a88e3f81.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

Controller481d4ae14ac4ec1dabb7e5f2a88e3f81.form = Controller481d4ae14ac4ec1dabb7e5f2a88e3f81Form
/**
* @see \Inertia\Controller::__invoke
* @see vendor/inertiajs/inertia-laravel/src/Controller.php:13
* @route '/website/contact'
*/
const Controllerc9428bd64352c5201de8f13541d4312f = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: Controllerc9428bd64352c5201de8f13541d4312f.url(options),
    method: 'get',
})

Controllerc9428bd64352c5201de8f13541d4312f.definition = {
    methods: ["get","head"],
    url: '/website/contact',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Inertia\Controller::__invoke
* @see vendor/inertiajs/inertia-laravel/src/Controller.php:13
* @route '/website/contact'
*/
Controllerc9428bd64352c5201de8f13541d4312f.url = (options?: RouteQueryOptions) => {
    return Controllerc9428bd64352c5201de8f13541d4312f.definition.url + queryParams(options)
}

/**
* @see \Inertia\Controller::__invoke
* @see vendor/inertiajs/inertia-laravel/src/Controller.php:13
* @route '/website/contact'
*/
Controllerc9428bd64352c5201de8f13541d4312f.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: Controllerc9428bd64352c5201de8f13541d4312f.url(options),
    method: 'get',
})

/**
* @see \Inertia\Controller::__invoke
* @see vendor/inertiajs/inertia-laravel/src/Controller.php:13
* @route '/website/contact'
*/
Controllerc9428bd64352c5201de8f13541d4312f.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: Controllerc9428bd64352c5201de8f13541d4312f.url(options),
    method: 'head',
})

/**
* @see \Inertia\Controller::__invoke
* @see vendor/inertiajs/inertia-laravel/src/Controller.php:13
* @route '/website/contact'
*/
const Controllerc9428bd64352c5201de8f13541d4312fForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: Controllerc9428bd64352c5201de8f13541d4312f.url(options),
    method: 'get',
})

/**
* @see \Inertia\Controller::__invoke
* @see vendor/inertiajs/inertia-laravel/src/Controller.php:13
* @route '/website/contact'
*/
Controllerc9428bd64352c5201de8f13541d4312fForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: Controllerc9428bd64352c5201de8f13541d4312f.url(options),
    method: 'get',
})

/**
* @see \Inertia\Controller::__invoke
* @see vendor/inertiajs/inertia-laravel/src/Controller.php:13
* @route '/website/contact'
*/
Controllerc9428bd64352c5201de8f13541d4312fForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: Controllerc9428bd64352c5201de8f13541d4312f.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

Controllerc9428bd64352c5201de8f13541d4312f.form = Controllerc9428bd64352c5201de8f13541d4312fForm
/**
* @see \Inertia\Controller::__invoke
* @see vendor/inertiajs/inertia-laravel/src/Controller.php:13
* @route '/whatsapp/prevent-ban'
*/
const Controller724b666392a066d07f34f4feb46936a1 = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: Controller724b666392a066d07f34f4feb46936a1.url(options),
    method: 'get',
})

Controller724b666392a066d07f34f4feb46936a1.definition = {
    methods: ["get","head"],
    url: '/whatsapp/prevent-ban',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Inertia\Controller::__invoke
* @see vendor/inertiajs/inertia-laravel/src/Controller.php:13
* @route '/whatsapp/prevent-ban'
*/
Controller724b666392a066d07f34f4feb46936a1.url = (options?: RouteQueryOptions) => {
    return Controller724b666392a066d07f34f4feb46936a1.definition.url + queryParams(options)
}

/**
* @see \Inertia\Controller::__invoke
* @see vendor/inertiajs/inertia-laravel/src/Controller.php:13
* @route '/whatsapp/prevent-ban'
*/
Controller724b666392a066d07f34f4feb46936a1.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: Controller724b666392a066d07f34f4feb46936a1.url(options),
    method: 'get',
})

/**
* @see \Inertia\Controller::__invoke
* @see vendor/inertiajs/inertia-laravel/src/Controller.php:13
* @route '/whatsapp/prevent-ban'
*/
Controller724b666392a066d07f34f4feb46936a1.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: Controller724b666392a066d07f34f4feb46936a1.url(options),
    method: 'head',
})

/**
* @see \Inertia\Controller::__invoke
* @see vendor/inertiajs/inertia-laravel/src/Controller.php:13
* @route '/whatsapp/prevent-ban'
*/
const Controller724b666392a066d07f34f4feb46936a1Form = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: Controller724b666392a066d07f34f4feb46936a1.url(options),
    method: 'get',
})

/**
* @see \Inertia\Controller::__invoke
* @see vendor/inertiajs/inertia-laravel/src/Controller.php:13
* @route '/whatsapp/prevent-ban'
*/
Controller724b666392a066d07f34f4feb46936a1Form.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: Controller724b666392a066d07f34f4feb46936a1.url(options),
    method: 'get',
})

/**
* @see \Inertia\Controller::__invoke
* @see vendor/inertiajs/inertia-laravel/src/Controller.php:13
* @route '/whatsapp/prevent-ban'
*/
Controller724b666392a066d07f34f4feb46936a1Form.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: Controller724b666392a066d07f34f4feb46936a1.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

Controller724b666392a066d07f34f4feb46936a1.form = Controller724b666392a066d07f34f4feb46936a1Form
/**
* @see \Inertia\Controller::__invoke
* @see vendor/inertiajs/inertia-laravel/src/Controller.php:13
* @route '/admin/requirement-tracker'
*/
const Controllerabbafd69b2529a57a5a3bb26ee11cc97 = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: Controllerabbafd69b2529a57a5a3bb26ee11cc97.url(options),
    method: 'get',
})

Controllerabbafd69b2529a57a5a3bb26ee11cc97.definition = {
    methods: ["get","head"],
    url: '/admin/requirement-tracker',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Inertia\Controller::__invoke
* @see vendor/inertiajs/inertia-laravel/src/Controller.php:13
* @route '/admin/requirement-tracker'
*/
Controllerabbafd69b2529a57a5a3bb26ee11cc97.url = (options?: RouteQueryOptions) => {
    return Controllerabbafd69b2529a57a5a3bb26ee11cc97.definition.url + queryParams(options)
}

/**
* @see \Inertia\Controller::__invoke
* @see vendor/inertiajs/inertia-laravel/src/Controller.php:13
* @route '/admin/requirement-tracker'
*/
Controllerabbafd69b2529a57a5a3bb26ee11cc97.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: Controllerabbafd69b2529a57a5a3bb26ee11cc97.url(options),
    method: 'get',
})

/**
* @see \Inertia\Controller::__invoke
* @see vendor/inertiajs/inertia-laravel/src/Controller.php:13
* @route '/admin/requirement-tracker'
*/
Controllerabbafd69b2529a57a5a3bb26ee11cc97.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: Controllerabbafd69b2529a57a5a3bb26ee11cc97.url(options),
    method: 'head',
})

/**
* @see \Inertia\Controller::__invoke
* @see vendor/inertiajs/inertia-laravel/src/Controller.php:13
* @route '/admin/requirement-tracker'
*/
const Controllerabbafd69b2529a57a5a3bb26ee11cc97Form = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: Controllerabbafd69b2529a57a5a3bb26ee11cc97.url(options),
    method: 'get',
})

/**
* @see \Inertia\Controller::__invoke
* @see vendor/inertiajs/inertia-laravel/src/Controller.php:13
* @route '/admin/requirement-tracker'
*/
Controllerabbafd69b2529a57a5a3bb26ee11cc97Form.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: Controllerabbafd69b2529a57a5a3bb26ee11cc97.url(options),
    method: 'get',
})

/**
* @see \Inertia\Controller::__invoke
* @see vendor/inertiajs/inertia-laravel/src/Controller.php:13
* @route '/admin/requirement-tracker'
*/
Controllerabbafd69b2529a57a5a3bb26ee11cc97Form.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: Controllerabbafd69b2529a57a5a3bb26ee11cc97.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

Controllerabbafd69b2529a57a5a3bb26ee11cc97.form = Controllerabbafd69b2529a57a5a3bb26ee11cc97Form
/**
* @see \Inertia\Controller::__invoke
* @see vendor/inertiajs/inertia-laravel/src/Controller.php:13
* @route '/settings/appearance'
*/
const Controllere19ee86e9cf603ce1a59a1ec5d21dec5 = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: Controllere19ee86e9cf603ce1a59a1ec5d21dec5.url(options),
    method: 'get',
})

Controllere19ee86e9cf603ce1a59a1ec5d21dec5.definition = {
    methods: ["get","head"],
    url: '/settings/appearance',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Inertia\Controller::__invoke
* @see vendor/inertiajs/inertia-laravel/src/Controller.php:13
* @route '/settings/appearance'
*/
Controllere19ee86e9cf603ce1a59a1ec5d21dec5.url = (options?: RouteQueryOptions) => {
    return Controllere19ee86e9cf603ce1a59a1ec5d21dec5.definition.url + queryParams(options)
}

/**
* @see \Inertia\Controller::__invoke
* @see vendor/inertiajs/inertia-laravel/src/Controller.php:13
* @route '/settings/appearance'
*/
Controllere19ee86e9cf603ce1a59a1ec5d21dec5.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: Controllere19ee86e9cf603ce1a59a1ec5d21dec5.url(options),
    method: 'get',
})

/**
* @see \Inertia\Controller::__invoke
* @see vendor/inertiajs/inertia-laravel/src/Controller.php:13
* @route '/settings/appearance'
*/
Controllere19ee86e9cf603ce1a59a1ec5d21dec5.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: Controllere19ee86e9cf603ce1a59a1ec5d21dec5.url(options),
    method: 'head',
})

/**
* @see \Inertia\Controller::__invoke
* @see vendor/inertiajs/inertia-laravel/src/Controller.php:13
* @route '/settings/appearance'
*/
const Controllere19ee86e9cf603ce1a59a1ec5d21dec5Form = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: Controllere19ee86e9cf603ce1a59a1ec5d21dec5.url(options),
    method: 'get',
})

/**
* @see \Inertia\Controller::__invoke
* @see vendor/inertiajs/inertia-laravel/src/Controller.php:13
* @route '/settings/appearance'
*/
Controllere19ee86e9cf603ce1a59a1ec5d21dec5Form.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: Controllere19ee86e9cf603ce1a59a1ec5d21dec5.url(options),
    method: 'get',
})

/**
* @see \Inertia\Controller::__invoke
* @see vendor/inertiajs/inertia-laravel/src/Controller.php:13
* @route '/settings/appearance'
*/
Controllere19ee86e9cf603ce1a59a1ec5d21dec5Form.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: Controllere19ee86e9cf603ce1a59a1ec5d21dec5.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

Controllere19ee86e9cf603ce1a59a1ec5d21dec5.form = Controllere19ee86e9cf603ce1a59a1ec5d21dec5Form

/**
* Multiple routes resolve to \Inertia\Controller::Controller, so this export is a
* dictionary keyed by URI rather than a callable. Call a specific route with `Controller['<uri>'](...)`,
* or import the route by name from your generated `routes/` directory.
*/
const Controller = {
    '/': Controller980bb49ee7ae63891f1d891d2fbcf1c9,
    '/website/pricing': Controller81fbb8981ae18c5f63103461d09ae8a8,
    '/website/features': Controller2fdac306e8c8839ac46a1ebde1d63757,
    '/website/about': Controller481d4ae14ac4ec1dabb7e5f2a88e3f81,
    '/website/contact': Controllerc9428bd64352c5201de8f13541d4312f,
    '/whatsapp/prevent-ban': Controller724b666392a066d07f34f4feb46936a1,
    '/admin/requirement-tracker': Controllerabbafd69b2529a57a5a3bb26ee11cc97,
    '/settings/appearance': Controllere19ee86e9cf603ce1a59a1ec5d21dec5,
}

export default Controller