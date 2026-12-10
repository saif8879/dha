import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../wayfinder'
/**
* @see \App\Http\Controllers\Admin\TenantDataController::index
* @see app/Http/Controllers/Admin/TenantDataController.php:68
* @route '/admin/customers'
*/
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/admin/customers',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Admin\TenantDataController::index
* @see app/Http/Controllers/Admin/TenantDataController.php:68
* @route '/admin/customers'
*/
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\TenantDataController::index
* @see app/Http/Controllers/Admin/TenantDataController.php:68
* @route '/admin/customers'
*/
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\TenantDataController::index
* @see app/Http/Controllers/Admin/TenantDataController.php:68
* @route '/admin/customers'
*/
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Admin\TenantDataController::index
* @see app/Http/Controllers/Admin/TenantDataController.php:68
* @route '/admin/customers'
*/
const indexForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\TenantDataController::index
* @see app/Http/Controllers/Admin/TenantDataController.php:68
* @route '/admin/customers'
*/
indexForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\TenantDataController::index
* @see app/Http/Controllers/Admin/TenantDataController.php:68
* @route '/admin/customers'
*/
indexForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

index.form = indexForm

/**
* @see \App\Http\Controllers\Admin\TenantDataController::appointments
* @see app/Http/Controllers/Admin/TenantDataController.php:106
* @route '/admin/customers/{customer}/appointments'
*/
export const appointments = (args: { customer: number | { id: number } } | [customer: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: appointments.url(args, options),
    method: 'get',
})

appointments.definition = {
    methods: ["get","head"],
    url: '/admin/customers/{customer}/appointments',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Admin\TenantDataController::appointments
* @see app/Http/Controllers/Admin/TenantDataController.php:106
* @route '/admin/customers/{customer}/appointments'
*/
appointments.url = (args: { customer: number | { id: number } } | [customer: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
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

    return appointments.definition.url
            .replace('{customer}', parsedArgs.customer.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\TenantDataController::appointments
* @see app/Http/Controllers/Admin/TenantDataController.php:106
* @route '/admin/customers/{customer}/appointments'
*/
appointments.get = (args: { customer: number | { id: number } } | [customer: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: appointments.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\TenantDataController::appointments
* @see app/Http/Controllers/Admin/TenantDataController.php:106
* @route '/admin/customers/{customer}/appointments'
*/
appointments.head = (args: { customer: number | { id: number } } | [customer: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: appointments.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Admin\TenantDataController::appointments
* @see app/Http/Controllers/Admin/TenantDataController.php:106
* @route '/admin/customers/{customer}/appointments'
*/
const appointmentsForm = (args: { customer: number | { id: number } } | [customer: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: appointments.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\TenantDataController::appointments
* @see app/Http/Controllers/Admin/TenantDataController.php:106
* @route '/admin/customers/{customer}/appointments'
*/
appointmentsForm.get = (args: { customer: number | { id: number } } | [customer: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: appointments.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\TenantDataController::appointments
* @see app/Http/Controllers/Admin/TenantDataController.php:106
* @route '/admin/customers/{customer}/appointments'
*/
appointmentsForm.head = (args: { customer: number | { id: number } } | [customer: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: appointments.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

appointments.form = appointmentsForm

const customers = {
    index: Object.assign(index, index),
    appointments: Object.assign(appointments, appointments),
}

export default customers