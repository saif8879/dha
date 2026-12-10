import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Admin\TenantDataController::whatsapp
* @see app/Http/Controllers/Admin/TenantDataController.php:27
* @route '/admin/whatsapp'
*/
export const whatsapp = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: whatsapp.url(options),
    method: 'get',
})

whatsapp.definition = {
    methods: ["get","head"],
    url: '/admin/whatsapp',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Admin\TenantDataController::whatsapp
* @see app/Http/Controllers/Admin/TenantDataController.php:27
* @route '/admin/whatsapp'
*/
whatsapp.url = (options?: RouteQueryOptions) => {
    return whatsapp.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\TenantDataController::whatsapp
* @see app/Http/Controllers/Admin/TenantDataController.php:27
* @route '/admin/whatsapp'
*/
whatsapp.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: whatsapp.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\TenantDataController::whatsapp
* @see app/Http/Controllers/Admin/TenantDataController.php:27
* @route '/admin/whatsapp'
*/
whatsapp.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: whatsapp.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Admin\TenantDataController::whatsapp
* @see app/Http/Controllers/Admin/TenantDataController.php:27
* @route '/admin/whatsapp'
*/
const whatsappForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: whatsapp.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\TenantDataController::whatsapp
* @see app/Http/Controllers/Admin/TenantDataController.php:27
* @route '/admin/whatsapp'
*/
whatsappForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: whatsapp.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\TenantDataController::whatsapp
* @see app/Http/Controllers/Admin/TenantDataController.php:27
* @route '/admin/whatsapp'
*/
whatsappForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: whatsapp.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

whatsapp.form = whatsappForm

/**
* @see \App\Http\Controllers\Admin\TenantDataController::customers
* @see app/Http/Controllers/Admin/TenantDataController.php:68
* @route '/admin/customers'
*/
export const customers = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: customers.url(options),
    method: 'get',
})

customers.definition = {
    methods: ["get","head"],
    url: '/admin/customers',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Admin\TenantDataController::customers
* @see app/Http/Controllers/Admin/TenantDataController.php:68
* @route '/admin/customers'
*/
customers.url = (options?: RouteQueryOptions) => {
    return customers.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\TenantDataController::customers
* @see app/Http/Controllers/Admin/TenantDataController.php:68
* @route '/admin/customers'
*/
customers.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: customers.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\TenantDataController::customers
* @see app/Http/Controllers/Admin/TenantDataController.php:68
* @route '/admin/customers'
*/
customers.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: customers.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Admin\TenantDataController::customers
* @see app/Http/Controllers/Admin/TenantDataController.php:68
* @route '/admin/customers'
*/
const customersForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: customers.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\TenantDataController::customers
* @see app/Http/Controllers/Admin/TenantDataController.php:68
* @route '/admin/customers'
*/
customersForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: customers.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\TenantDataController::customers
* @see app/Http/Controllers/Admin/TenantDataController.php:68
* @route '/admin/customers'
*/
customersForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: customers.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

customers.form = customersForm

/**
* @see \App\Http\Controllers\Admin\TenantDataController::customerAppointments
* @see app/Http/Controllers/Admin/TenantDataController.php:106
* @route '/admin/customers/{customer}/appointments'
*/
export const customerAppointments = (args: { customer: number | { id: number } } | [customer: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: customerAppointments.url(args, options),
    method: 'get',
})

customerAppointments.definition = {
    methods: ["get","head"],
    url: '/admin/customers/{customer}/appointments',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Admin\TenantDataController::customerAppointments
* @see app/Http/Controllers/Admin/TenantDataController.php:106
* @route '/admin/customers/{customer}/appointments'
*/
customerAppointments.url = (args: { customer: number | { id: number } } | [customer: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { customer: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { customer: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            customer: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        customer: typeof args.customer === 'object'
        ? args.customer.id
        : args.customer,
    }

    return customerAppointments.definition.url
            .replace('{customer}', parsedArgs.customer.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\TenantDataController::customerAppointments
* @see app/Http/Controllers/Admin/TenantDataController.php:106
* @route '/admin/customers/{customer}/appointments'
*/
customerAppointments.get = (args: { customer: number | { id: number } } | [customer: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: customerAppointments.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\TenantDataController::customerAppointments
* @see app/Http/Controllers/Admin/TenantDataController.php:106
* @route '/admin/customers/{customer}/appointments'
*/
customerAppointments.head = (args: { customer: number | { id: number } } | [customer: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: customerAppointments.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Admin\TenantDataController::customerAppointments
* @see app/Http/Controllers/Admin/TenantDataController.php:106
* @route '/admin/customers/{customer}/appointments'
*/
const customerAppointmentsForm = (args: { customer: number | { id: number } } | [customer: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: customerAppointments.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\TenantDataController::customerAppointments
* @see app/Http/Controllers/Admin/TenantDataController.php:106
* @route '/admin/customers/{customer}/appointments'
*/
customerAppointmentsForm.get = (args: { customer: number | { id: number } } | [customer: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: customerAppointments.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\TenantDataController::customerAppointments
* @see app/Http/Controllers/Admin/TenantDataController.php:106
* @route '/admin/customers/{customer}/appointments'
*/
customerAppointmentsForm.head = (args: { customer: number | { id: number } } | [customer: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: customerAppointments.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

customerAppointments.form = customerAppointmentsForm

/**
* @see \App\Http\Controllers\Admin\TenantDataController::leads
* @see app/Http/Controllers/Admin/TenantDataController.php:143
* @route '/admin/leads'
*/
export const leads = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: leads.url(options),
    method: 'get',
})

leads.definition = {
    methods: ["get","head"],
    url: '/admin/leads',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Admin\TenantDataController::leads
* @see app/Http/Controllers/Admin/TenantDataController.php:143
* @route '/admin/leads'
*/
leads.url = (options?: RouteQueryOptions) => {
    return leads.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\TenantDataController::leads
* @see app/Http/Controllers/Admin/TenantDataController.php:143
* @route '/admin/leads'
*/
leads.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: leads.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\TenantDataController::leads
* @see app/Http/Controllers/Admin/TenantDataController.php:143
* @route '/admin/leads'
*/
leads.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: leads.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Admin\TenantDataController::leads
* @see app/Http/Controllers/Admin/TenantDataController.php:143
* @route '/admin/leads'
*/
const leadsForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: leads.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\TenantDataController::leads
* @see app/Http/Controllers/Admin/TenantDataController.php:143
* @route '/admin/leads'
*/
leadsForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: leads.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\TenantDataController::leads
* @see app/Http/Controllers/Admin/TenantDataController.php:143
* @route '/admin/leads'
*/
leadsForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: leads.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

leads.form = leadsForm

/**
* @see \App\Http\Controllers\Admin\TenantDataController::orders
* @see app/Http/Controllers/Admin/TenantDataController.php:178
* @route '/admin/orders'
*/
export const orders = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: orders.url(options),
    method: 'get',
})

orders.definition = {
    methods: ["get","head"],
    url: '/admin/orders',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Admin\TenantDataController::orders
* @see app/Http/Controllers/Admin/TenantDataController.php:178
* @route '/admin/orders'
*/
orders.url = (options?: RouteQueryOptions) => {
    return orders.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\TenantDataController::orders
* @see app/Http/Controllers/Admin/TenantDataController.php:178
* @route '/admin/orders'
*/
orders.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: orders.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\TenantDataController::orders
* @see app/Http/Controllers/Admin/TenantDataController.php:178
* @route '/admin/orders'
*/
orders.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: orders.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Admin\TenantDataController::orders
* @see app/Http/Controllers/Admin/TenantDataController.php:178
* @route '/admin/orders'
*/
const ordersForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: orders.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\TenantDataController::orders
* @see app/Http/Controllers/Admin/TenantDataController.php:178
* @route '/admin/orders'
*/
ordersForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: orders.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\TenantDataController::orders
* @see app/Http/Controllers/Admin/TenantDataController.php:178
* @route '/admin/orders'
*/
ordersForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: orders.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

orders.form = ordersForm

/**
* @see \App\Http\Controllers\Admin\TenantDataController::chats
* @see app/Http/Controllers/Admin/TenantDataController.php:211
* @route '/admin/chats'
*/
export const chats = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: chats.url(options),
    method: 'get',
})

chats.definition = {
    methods: ["get","head"],
    url: '/admin/chats',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Admin\TenantDataController::chats
* @see app/Http/Controllers/Admin/TenantDataController.php:211
* @route '/admin/chats'
*/
chats.url = (options?: RouteQueryOptions) => {
    return chats.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\TenantDataController::chats
* @see app/Http/Controllers/Admin/TenantDataController.php:211
* @route '/admin/chats'
*/
chats.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: chats.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\TenantDataController::chats
* @see app/Http/Controllers/Admin/TenantDataController.php:211
* @route '/admin/chats'
*/
chats.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: chats.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Admin\TenantDataController::chats
* @see app/Http/Controllers/Admin/TenantDataController.php:211
* @route '/admin/chats'
*/
const chatsForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: chats.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\TenantDataController::chats
* @see app/Http/Controllers/Admin/TenantDataController.php:211
* @route '/admin/chats'
*/
chatsForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: chats.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\TenantDataController::chats
* @see app/Http/Controllers/Admin/TenantDataController.php:211
* @route '/admin/chats'
*/
chatsForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: chats.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

chats.form = chatsForm

/**
* @see \App\Http\Controllers\Admin\TenantDataController::routing
* @see app/Http/Controllers/Admin/TenantDataController.php:250
* @route '/admin/routing'
*/
export const routing = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: routing.url(options),
    method: 'get',
})

routing.definition = {
    methods: ["get","head"],
    url: '/admin/routing',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Admin\TenantDataController::routing
* @see app/Http/Controllers/Admin/TenantDataController.php:250
* @route '/admin/routing'
*/
routing.url = (options?: RouteQueryOptions) => {
    return routing.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\TenantDataController::routing
* @see app/Http/Controllers/Admin/TenantDataController.php:250
* @route '/admin/routing'
*/
routing.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: routing.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\TenantDataController::routing
* @see app/Http/Controllers/Admin/TenantDataController.php:250
* @route '/admin/routing'
*/
routing.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: routing.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Admin\TenantDataController::routing
* @see app/Http/Controllers/Admin/TenantDataController.php:250
* @route '/admin/routing'
*/
const routingForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: routing.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\TenantDataController::routing
* @see app/Http/Controllers/Admin/TenantDataController.php:250
* @route '/admin/routing'
*/
routingForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: routing.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\TenantDataController::routing
* @see app/Http/Controllers/Admin/TenantDataController.php:250
* @route '/admin/routing'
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
* @see \App\Http\Controllers\Admin\TenantDataController::templates
* @see app/Http/Controllers/Admin/TenantDataController.php:278
* @route '/admin/templates'
*/
export const templates = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: templates.url(options),
    method: 'get',
})

templates.definition = {
    methods: ["get","head"],
    url: '/admin/templates',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Admin\TenantDataController::templates
* @see app/Http/Controllers/Admin/TenantDataController.php:278
* @route '/admin/templates'
*/
templates.url = (options?: RouteQueryOptions) => {
    return templates.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\TenantDataController::templates
* @see app/Http/Controllers/Admin/TenantDataController.php:278
* @route '/admin/templates'
*/
templates.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: templates.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\TenantDataController::templates
* @see app/Http/Controllers/Admin/TenantDataController.php:278
* @route '/admin/templates'
*/
templates.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: templates.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Admin\TenantDataController::templates
* @see app/Http/Controllers/Admin/TenantDataController.php:278
* @route '/admin/templates'
*/
const templatesForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: templates.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\TenantDataController::templates
* @see app/Http/Controllers/Admin/TenantDataController.php:278
* @route '/admin/templates'
*/
templatesForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: templates.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\TenantDataController::templates
* @see app/Http/Controllers/Admin/TenantDataController.php:278
* @route '/admin/templates'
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
* @see \App\Http\Controllers\Admin\TenantDataController::broadcasts
* @see app/Http/Controllers/Admin/TenantDataController.php:306
* @route '/admin/broadcasts'
*/
export const broadcasts = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: broadcasts.url(options),
    method: 'get',
})

broadcasts.definition = {
    methods: ["get","head"],
    url: '/admin/broadcasts',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Admin\TenantDataController::broadcasts
* @see app/Http/Controllers/Admin/TenantDataController.php:306
* @route '/admin/broadcasts'
*/
broadcasts.url = (options?: RouteQueryOptions) => {
    return broadcasts.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\TenantDataController::broadcasts
* @see app/Http/Controllers/Admin/TenantDataController.php:306
* @route '/admin/broadcasts'
*/
broadcasts.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: broadcasts.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\TenantDataController::broadcasts
* @see app/Http/Controllers/Admin/TenantDataController.php:306
* @route '/admin/broadcasts'
*/
broadcasts.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: broadcasts.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Admin\TenantDataController::broadcasts
* @see app/Http/Controllers/Admin/TenantDataController.php:306
* @route '/admin/broadcasts'
*/
const broadcastsForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: broadcasts.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\TenantDataController::broadcasts
* @see app/Http/Controllers/Admin/TenantDataController.php:306
* @route '/admin/broadcasts'
*/
broadcastsForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: broadcasts.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\TenantDataController::broadcasts
* @see app/Http/Controllers/Admin/TenantDataController.php:306
* @route '/admin/broadcasts'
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

/**
* @see \App\Http\Controllers\Admin\TenantDataController::calendars
* @see app/Http/Controllers/Admin/TenantDataController.php:335
* @route '/admin/calendars'
*/
export const calendars = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: calendars.url(options),
    method: 'get',
})

calendars.definition = {
    methods: ["get","head"],
    url: '/admin/calendars',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Admin\TenantDataController::calendars
* @see app/Http/Controllers/Admin/TenantDataController.php:335
* @route '/admin/calendars'
*/
calendars.url = (options?: RouteQueryOptions) => {
    return calendars.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\TenantDataController::calendars
* @see app/Http/Controllers/Admin/TenantDataController.php:335
* @route '/admin/calendars'
*/
calendars.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: calendars.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\TenantDataController::calendars
* @see app/Http/Controllers/Admin/TenantDataController.php:335
* @route '/admin/calendars'
*/
calendars.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: calendars.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Admin\TenantDataController::calendars
* @see app/Http/Controllers/Admin/TenantDataController.php:335
* @route '/admin/calendars'
*/
const calendarsForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: calendars.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\TenantDataController::calendars
* @see app/Http/Controllers/Admin/TenantDataController.php:335
* @route '/admin/calendars'
*/
calendarsForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: calendars.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\TenantDataController::calendars
* @see app/Http/Controllers/Admin/TenantDataController.php:335
* @route '/admin/calendars'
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
* @see \App\Http\Controllers\Admin\TenantDataController::appointments
* @see app/Http/Controllers/Admin/TenantDataController.php:362
* @route '/admin/appointments'
*/
export const appointments = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: appointments.url(options),
    method: 'get',
})

appointments.definition = {
    methods: ["get","head"],
    url: '/admin/appointments',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Admin\TenantDataController::appointments
* @see app/Http/Controllers/Admin/TenantDataController.php:362
* @route '/admin/appointments'
*/
appointments.url = (options?: RouteQueryOptions) => {
    return appointments.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\TenantDataController::appointments
* @see app/Http/Controllers/Admin/TenantDataController.php:362
* @route '/admin/appointments'
*/
appointments.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: appointments.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\TenantDataController::appointments
* @see app/Http/Controllers/Admin/TenantDataController.php:362
* @route '/admin/appointments'
*/
appointments.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: appointments.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Admin\TenantDataController::appointments
* @see app/Http/Controllers/Admin/TenantDataController.php:362
* @route '/admin/appointments'
*/
const appointmentsForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: appointments.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\TenantDataController::appointments
* @see app/Http/Controllers/Admin/TenantDataController.php:362
* @route '/admin/appointments'
*/
appointmentsForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: appointments.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\TenantDataController::appointments
* @see app/Http/Controllers/Admin/TenantDataController.php:362
* @route '/admin/appointments'
*/
appointmentsForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: appointments.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

appointments.form = appointmentsForm

/**
* @see \App\Http\Controllers\Admin\TenantDataController::training
* @see app/Http/Controllers/Admin/TenantDataController.php:398
* @route '/admin/training'
*/
export const training = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: training.url(options),
    method: 'get',
})

training.definition = {
    methods: ["get","head"],
    url: '/admin/training',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Admin\TenantDataController::training
* @see app/Http/Controllers/Admin/TenantDataController.php:398
* @route '/admin/training'
*/
training.url = (options?: RouteQueryOptions) => {
    return training.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\TenantDataController::training
* @see app/Http/Controllers/Admin/TenantDataController.php:398
* @route '/admin/training'
*/
training.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: training.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\TenantDataController::training
* @see app/Http/Controllers/Admin/TenantDataController.php:398
* @route '/admin/training'
*/
training.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: training.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Admin\TenantDataController::training
* @see app/Http/Controllers/Admin/TenantDataController.php:398
* @route '/admin/training'
*/
const trainingForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: training.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\TenantDataController::training
* @see app/Http/Controllers/Admin/TenantDataController.php:398
* @route '/admin/training'
*/
trainingForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: training.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\TenantDataController::training
* @see app/Http/Controllers/Admin/TenantDataController.php:398
* @route '/admin/training'
*/
trainingForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: training.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

training.form = trainingForm

/**
* @see \App\Http\Controllers\Admin\TenantDataController::trainingChat
* @see app/Http/Controllers/Admin/TenantDataController.php:444
* @route '/admin/training/{user}'
*/
export const trainingChat = (args: { user: number | { id: number } } | [user: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: trainingChat.url(args, options),
    method: 'get',
})

trainingChat.definition = {
    methods: ["get","head"],
    url: '/admin/training/{user}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Admin\TenantDataController::trainingChat
* @see app/Http/Controllers/Admin/TenantDataController.php:444
* @route '/admin/training/{user}'
*/
trainingChat.url = (args: { user: number | { id: number } } | [user: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { user: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { user: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            user: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        user: typeof args.user === 'object'
        ? args.user.id
        : args.user,
    }

    return trainingChat.definition.url
            .replace('{user}', parsedArgs.user.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\TenantDataController::trainingChat
* @see app/Http/Controllers/Admin/TenantDataController.php:444
* @route '/admin/training/{user}'
*/
trainingChat.get = (args: { user: number | { id: number } } | [user: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: trainingChat.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\TenantDataController::trainingChat
* @see app/Http/Controllers/Admin/TenantDataController.php:444
* @route '/admin/training/{user}'
*/
trainingChat.head = (args: { user: number | { id: number } } | [user: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: trainingChat.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Admin\TenantDataController::trainingChat
* @see app/Http/Controllers/Admin/TenantDataController.php:444
* @route '/admin/training/{user}'
*/
const trainingChatForm = (args: { user: number | { id: number } } | [user: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: trainingChat.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\TenantDataController::trainingChat
* @see app/Http/Controllers/Admin/TenantDataController.php:444
* @route '/admin/training/{user}'
*/
trainingChatForm.get = (args: { user: number | { id: number } } | [user: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: trainingChat.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\TenantDataController::trainingChat
* @see app/Http/Controllers/Admin/TenantDataController.php:444
* @route '/admin/training/{user}'
*/
trainingChatForm.head = (args: { user: number | { id: number } } | [user: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: trainingChat.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

trainingChat.form = trainingChatForm

/**
* @see \App\Http\Controllers\Admin\TenantDataController::reports
* @see app/Http/Controllers/Admin/TenantDataController.php:469
* @route '/admin/reports'
*/
export const reports = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: reports.url(options),
    method: 'get',
})

reports.definition = {
    methods: ["get","head"],
    url: '/admin/reports',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Admin\TenantDataController::reports
* @see app/Http/Controllers/Admin/TenantDataController.php:469
* @route '/admin/reports'
*/
reports.url = (options?: RouteQueryOptions) => {
    return reports.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\TenantDataController::reports
* @see app/Http/Controllers/Admin/TenantDataController.php:469
* @route '/admin/reports'
*/
reports.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: reports.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\TenantDataController::reports
* @see app/Http/Controllers/Admin/TenantDataController.php:469
* @route '/admin/reports'
*/
reports.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: reports.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Admin\TenantDataController::reports
* @see app/Http/Controllers/Admin/TenantDataController.php:469
* @route '/admin/reports'
*/
const reportsForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: reports.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\TenantDataController::reports
* @see app/Http/Controllers/Admin/TenantDataController.php:469
* @route '/admin/reports'
*/
reportsForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: reports.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\TenantDataController::reports
* @see app/Http/Controllers/Admin/TenantDataController.php:469
* @route '/admin/reports'
*/
reportsForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: reports.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

reports.form = reportsForm

const TenantDataController = { whatsapp, customers, customerAppointments, leads, orders, chats, routing, templates, broadcasts, calendars, appointments, training, trainingChat, reports }

export default TenantDataController