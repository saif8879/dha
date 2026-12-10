import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\SalesPageController::leads
* @see app/Http/Controllers/SalesPageController.php:14
* @route '/sales/leads'
*/
export const leads = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: leads.url(options),
    method: 'get',
})

leads.definition = {
    methods: ["get","head"],
    url: '/sales/leads',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\SalesPageController::leads
* @see app/Http/Controllers/SalesPageController.php:14
* @route '/sales/leads'
*/
leads.url = (options?: RouteQueryOptions) => {
    return leads.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\SalesPageController::leads
* @see app/Http/Controllers/SalesPageController.php:14
* @route '/sales/leads'
*/
leads.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: leads.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\SalesPageController::leads
* @see app/Http/Controllers/SalesPageController.php:14
* @route '/sales/leads'
*/
leads.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: leads.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\SalesPageController::leads
* @see app/Http/Controllers/SalesPageController.php:14
* @route '/sales/leads'
*/
const leadsForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: leads.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\SalesPageController::leads
* @see app/Http/Controllers/SalesPageController.php:14
* @route '/sales/leads'
*/
leadsForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: leads.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\SalesPageController::leads
* @see app/Http/Controllers/SalesPageController.php:14
* @route '/sales/leads'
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
* @see \App\Http\Controllers\SalesPageController::createLead
* @see app/Http/Controllers/SalesPageController.php:33
* @route '/sales/leads/new'
*/
export const createLead = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: createLead.url(options),
    method: 'get',
})

createLead.definition = {
    methods: ["get","head"],
    url: '/sales/leads/new',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\SalesPageController::createLead
* @see app/Http/Controllers/SalesPageController.php:33
* @route '/sales/leads/new'
*/
createLead.url = (options?: RouteQueryOptions) => {
    return createLead.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\SalesPageController::createLead
* @see app/Http/Controllers/SalesPageController.php:33
* @route '/sales/leads/new'
*/
createLead.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: createLead.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\SalesPageController::createLead
* @see app/Http/Controllers/SalesPageController.php:33
* @route '/sales/leads/new'
*/
createLead.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: createLead.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\SalesPageController::createLead
* @see app/Http/Controllers/SalesPageController.php:33
* @route '/sales/leads/new'
*/
const createLeadForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: createLead.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\SalesPageController::createLead
* @see app/Http/Controllers/SalesPageController.php:33
* @route '/sales/leads/new'
*/
createLeadForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: createLead.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\SalesPageController::createLead
* @see app/Http/Controllers/SalesPageController.php:33
* @route '/sales/leads/new'
*/
createLeadForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: createLead.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

createLead.form = createLeadForm

/**
* @see \App\Http\Controllers\SalesPageController::orders
* @see app/Http/Controllers/SalesPageController.php:53
* @route '/sales/orders'
*/
export const orders = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: orders.url(options),
    method: 'get',
})

orders.definition = {
    methods: ["get","head"],
    url: '/sales/orders',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\SalesPageController::orders
* @see app/Http/Controllers/SalesPageController.php:53
* @route '/sales/orders'
*/
orders.url = (options?: RouteQueryOptions) => {
    return orders.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\SalesPageController::orders
* @see app/Http/Controllers/SalesPageController.php:53
* @route '/sales/orders'
*/
orders.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: orders.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\SalesPageController::orders
* @see app/Http/Controllers/SalesPageController.php:53
* @route '/sales/orders'
*/
orders.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: orders.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\SalesPageController::orders
* @see app/Http/Controllers/SalesPageController.php:53
* @route '/sales/orders'
*/
const ordersForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: orders.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\SalesPageController::orders
* @see app/Http/Controllers/SalesPageController.php:53
* @route '/sales/orders'
*/
ordersForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: orders.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\SalesPageController::orders
* @see app/Http/Controllers/SalesPageController.php:53
* @route '/sales/orders'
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
* @see \App\Http\Controllers\SalesPageController::createOrder
* @see app/Http/Controllers/SalesPageController.php:67
* @route '/sales/orders/new'
*/
export const createOrder = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: createOrder.url(options),
    method: 'get',
})

createOrder.definition = {
    methods: ["get","head"],
    url: '/sales/orders/new',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\SalesPageController::createOrder
* @see app/Http/Controllers/SalesPageController.php:67
* @route '/sales/orders/new'
*/
createOrder.url = (options?: RouteQueryOptions) => {
    return createOrder.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\SalesPageController::createOrder
* @see app/Http/Controllers/SalesPageController.php:67
* @route '/sales/orders/new'
*/
createOrder.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: createOrder.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\SalesPageController::createOrder
* @see app/Http/Controllers/SalesPageController.php:67
* @route '/sales/orders/new'
*/
createOrder.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: createOrder.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\SalesPageController::createOrder
* @see app/Http/Controllers/SalesPageController.php:67
* @route '/sales/orders/new'
*/
const createOrderForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: createOrder.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\SalesPageController::createOrder
* @see app/Http/Controllers/SalesPageController.php:67
* @route '/sales/orders/new'
*/
createOrderForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: createOrder.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\SalesPageController::createOrder
* @see app/Http/Controllers/SalesPageController.php:67
* @route '/sales/orders/new'
*/
createOrderForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: createOrder.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

createOrder.form = createOrderForm

const SalesPageController = { leads, createLead, orders, createOrder }

export default SalesPageController