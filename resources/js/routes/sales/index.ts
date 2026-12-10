import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../wayfinder'
import leads2ef265 from './leads'
import ordersB47e5f from './orders'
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
* @see \App\Http\Controllers\BusinessOsPageController::pipeline
* @see app/Http/Controllers/BusinessOsPageController.php:22
* @route '/sales/pipeline'
*/
export const pipeline = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: pipeline.url(options),
    method: 'get',
})

pipeline.definition = {
    methods: ["get","head"],
    url: '/sales/pipeline',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\BusinessOsPageController::pipeline
* @see app/Http/Controllers/BusinessOsPageController.php:22
* @route '/sales/pipeline'
*/
pipeline.url = (options?: RouteQueryOptions) => {
    return pipeline.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\BusinessOsPageController::pipeline
* @see app/Http/Controllers/BusinessOsPageController.php:22
* @route '/sales/pipeline'
*/
pipeline.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: pipeline.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\BusinessOsPageController::pipeline
* @see app/Http/Controllers/BusinessOsPageController.php:22
* @route '/sales/pipeline'
*/
pipeline.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: pipeline.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\BusinessOsPageController::pipeline
* @see app/Http/Controllers/BusinessOsPageController.php:22
* @route '/sales/pipeline'
*/
const pipelineForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: pipeline.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\BusinessOsPageController::pipeline
* @see app/Http/Controllers/BusinessOsPageController.php:22
* @route '/sales/pipeline'
*/
pipelineForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: pipeline.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\BusinessOsPageController::pipeline
* @see app/Http/Controllers/BusinessOsPageController.php:22
* @route '/sales/pipeline'
*/
pipelineForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: pipeline.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

pipeline.form = pipelineForm

/**
* @see \App\Http\Controllers\BusinessOsPageController::proposals
* @see app/Http/Controllers/BusinessOsPageController.php:22
* @route '/sales/proposals'
*/
export const proposals = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: proposals.url(options),
    method: 'get',
})

proposals.definition = {
    methods: ["get","head"],
    url: '/sales/proposals',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\BusinessOsPageController::proposals
* @see app/Http/Controllers/BusinessOsPageController.php:22
* @route '/sales/proposals'
*/
proposals.url = (options?: RouteQueryOptions) => {
    return proposals.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\BusinessOsPageController::proposals
* @see app/Http/Controllers/BusinessOsPageController.php:22
* @route '/sales/proposals'
*/
proposals.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: proposals.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\BusinessOsPageController::proposals
* @see app/Http/Controllers/BusinessOsPageController.php:22
* @route '/sales/proposals'
*/
proposals.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: proposals.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\BusinessOsPageController::proposals
* @see app/Http/Controllers/BusinessOsPageController.php:22
* @route '/sales/proposals'
*/
const proposalsForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: proposals.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\BusinessOsPageController::proposals
* @see app/Http/Controllers/BusinessOsPageController.php:22
* @route '/sales/proposals'
*/
proposalsForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: proposals.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\BusinessOsPageController::proposals
* @see app/Http/Controllers/BusinessOsPageController.php:22
* @route '/sales/proposals'
*/
proposalsForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: proposals.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

proposals.form = proposalsForm

const sales = {
    leads: Object.assign(leads, leads2ef265),
    orders: Object.assign(orders, ordersB47e5f),
    pipeline: Object.assign(pipeline, pipeline),
    proposals: Object.assign(proposals, proposals),
}

export default sales