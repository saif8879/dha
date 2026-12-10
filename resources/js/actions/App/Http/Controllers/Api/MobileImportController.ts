import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Api\MobileImportController::customerTemplate
* @see app/Http/Controllers/Api/MobileImportController.php:24
* @route '/api/mobile/imports/customers/template'
*/
export const customerTemplate = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: customerTemplate.url(options),
    method: 'get',
})

customerTemplate.definition = {
    methods: ["get","head"],
    url: '/api/mobile/imports/customers/template',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Api\MobileImportController::customerTemplate
* @see app/Http/Controllers/Api/MobileImportController.php:24
* @route '/api/mobile/imports/customers/template'
*/
customerTemplate.url = (options?: RouteQueryOptions) => {
    return customerTemplate.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\MobileImportController::customerTemplate
* @see app/Http/Controllers/Api/MobileImportController.php:24
* @route '/api/mobile/imports/customers/template'
*/
customerTemplate.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: customerTemplate.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\MobileImportController::customerTemplate
* @see app/Http/Controllers/Api/MobileImportController.php:24
* @route '/api/mobile/imports/customers/template'
*/
customerTemplate.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: customerTemplate.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Api\MobileImportController::customerTemplate
* @see app/Http/Controllers/Api/MobileImportController.php:24
* @route '/api/mobile/imports/customers/template'
*/
const customerTemplateForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: customerTemplate.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\MobileImportController::customerTemplate
* @see app/Http/Controllers/Api/MobileImportController.php:24
* @route '/api/mobile/imports/customers/template'
*/
customerTemplateForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: customerTemplate.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\MobileImportController::customerTemplate
* @see app/Http/Controllers/Api/MobileImportController.php:24
* @route '/api/mobile/imports/customers/template'
*/
customerTemplateForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: customerTemplate.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

customerTemplate.form = customerTemplateForm

/**
* @see \App\Http\Controllers\Api\MobileImportController::customers
* @see app/Http/Controllers/Api/MobileImportController.php:42
* @route '/api/mobile/imports/customers'
*/
export const customers = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: customers.url(options),
    method: 'post',
})

customers.definition = {
    methods: ["post"],
    url: '/api/mobile/imports/customers',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\MobileImportController::customers
* @see app/Http/Controllers/Api/MobileImportController.php:42
* @route '/api/mobile/imports/customers'
*/
customers.url = (options?: RouteQueryOptions) => {
    return customers.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\MobileImportController::customers
* @see app/Http/Controllers/Api/MobileImportController.php:42
* @route '/api/mobile/imports/customers'
*/
customers.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: customers.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\MobileImportController::customers
* @see app/Http/Controllers/Api/MobileImportController.php:42
* @route '/api/mobile/imports/customers'
*/
const customersForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: customers.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\MobileImportController::customers
* @see app/Http/Controllers/Api/MobileImportController.php:42
* @route '/api/mobile/imports/customers'
*/
customersForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: customers.url(options),
    method: 'post',
})

customers.form = customersForm

/**
* @see \App\Http\Controllers\Api\MobileImportController::leadTemplate
* @see app/Http/Controllers/Api/MobileImportController.php:33
* @route '/api/mobile/imports/leads/template'
*/
export const leadTemplate = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: leadTemplate.url(options),
    method: 'get',
})

leadTemplate.definition = {
    methods: ["get","head"],
    url: '/api/mobile/imports/leads/template',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Api\MobileImportController::leadTemplate
* @see app/Http/Controllers/Api/MobileImportController.php:33
* @route '/api/mobile/imports/leads/template'
*/
leadTemplate.url = (options?: RouteQueryOptions) => {
    return leadTemplate.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\MobileImportController::leadTemplate
* @see app/Http/Controllers/Api/MobileImportController.php:33
* @route '/api/mobile/imports/leads/template'
*/
leadTemplate.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: leadTemplate.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\MobileImportController::leadTemplate
* @see app/Http/Controllers/Api/MobileImportController.php:33
* @route '/api/mobile/imports/leads/template'
*/
leadTemplate.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: leadTemplate.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Api\MobileImportController::leadTemplate
* @see app/Http/Controllers/Api/MobileImportController.php:33
* @route '/api/mobile/imports/leads/template'
*/
const leadTemplateForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: leadTemplate.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\MobileImportController::leadTemplate
* @see app/Http/Controllers/Api/MobileImportController.php:33
* @route '/api/mobile/imports/leads/template'
*/
leadTemplateForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: leadTemplate.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\MobileImportController::leadTemplate
* @see app/Http/Controllers/Api/MobileImportController.php:33
* @route '/api/mobile/imports/leads/template'
*/
leadTemplateForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: leadTemplate.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

leadTemplate.form = leadTemplateForm

/**
* @see \App\Http\Controllers\Api\MobileImportController::leads
* @see app/Http/Controllers/Api/MobileImportController.php:129
* @route '/api/mobile/imports/leads'
*/
export const leads = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: leads.url(options),
    method: 'post',
})

leads.definition = {
    methods: ["post"],
    url: '/api/mobile/imports/leads',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\MobileImportController::leads
* @see app/Http/Controllers/Api/MobileImportController.php:129
* @route '/api/mobile/imports/leads'
*/
leads.url = (options?: RouteQueryOptions) => {
    return leads.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\MobileImportController::leads
* @see app/Http/Controllers/Api/MobileImportController.php:129
* @route '/api/mobile/imports/leads'
*/
leads.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: leads.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\MobileImportController::leads
* @see app/Http/Controllers/Api/MobileImportController.php:129
* @route '/api/mobile/imports/leads'
*/
const leadsForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: leads.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\MobileImportController::leads
* @see app/Http/Controllers/Api/MobileImportController.php:129
* @route '/api/mobile/imports/leads'
*/
leadsForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: leads.url(options),
    method: 'post',
})

leads.form = leadsForm

const MobileImportController = { customerTemplate, customers, leadTemplate, leads }

export default MobileImportController