import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Admin\BillingController::settings
* @see app/Http/Controllers/Admin/BillingController.php:20
* @route '/admin/settings/billing'
*/
export const settings = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: settings.url(options),
    method: 'get',
})

settings.definition = {
    methods: ["get","head"],
    url: '/admin/settings/billing',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Admin\BillingController::settings
* @see app/Http/Controllers/Admin/BillingController.php:20
* @route '/admin/settings/billing'
*/
settings.url = (options?: RouteQueryOptions) => {
    return settings.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\BillingController::settings
* @see app/Http/Controllers/Admin/BillingController.php:20
* @route '/admin/settings/billing'
*/
settings.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: settings.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\BillingController::settings
* @see app/Http/Controllers/Admin/BillingController.php:20
* @route '/admin/settings/billing'
*/
settings.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: settings.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Admin\BillingController::settings
* @see app/Http/Controllers/Admin/BillingController.php:20
* @route '/admin/settings/billing'
*/
const settingsForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: settings.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\BillingController::settings
* @see app/Http/Controllers/Admin/BillingController.php:20
* @route '/admin/settings/billing'
*/
settingsForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: settings.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\BillingController::settings
* @see app/Http/Controllers/Admin/BillingController.php:20
* @route '/admin/settings/billing'
*/
settingsForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: settings.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

settings.form = settingsForm

/**
* @see \App\Http\Controllers\Admin\BillingController::updateSettings
* @see app/Http/Controllers/Admin/BillingController.php:28
* @route '/admin/settings/billing'
*/
export const updateSettings = (options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: updateSettings.url(options),
    method: 'put',
})

updateSettings.definition = {
    methods: ["put"],
    url: '/admin/settings/billing',
} satisfies RouteDefinition<["put"]>

/**
* @see \App\Http\Controllers\Admin\BillingController::updateSettings
* @see app/Http/Controllers/Admin/BillingController.php:28
* @route '/admin/settings/billing'
*/
updateSettings.url = (options?: RouteQueryOptions) => {
    return updateSettings.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\BillingController::updateSettings
* @see app/Http/Controllers/Admin/BillingController.php:28
* @route '/admin/settings/billing'
*/
updateSettings.put = (options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: updateSettings.url(options),
    method: 'put',
})

/**
* @see \App\Http\Controllers\Admin\BillingController::updateSettings
* @see app/Http/Controllers/Admin/BillingController.php:28
* @route '/admin/settings/billing'
*/
const updateSettingsForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: updateSettings.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\BillingController::updateSettings
* @see app/Http/Controllers/Admin/BillingController.php:28
* @route '/admin/settings/billing'
*/
updateSettingsForm.put = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: updateSettings.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

updateSettings.form = updateSettingsForm

/**
* @see \App\Http\Controllers\Admin\BillingController::invoices
* @see app/Http/Controllers/Admin/BillingController.php:77
* @route '/admin/billing/invoices'
*/
export const invoices = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: invoices.url(options),
    method: 'get',
})

invoices.definition = {
    methods: ["get","head"],
    url: '/admin/billing/invoices',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Admin\BillingController::invoices
* @see app/Http/Controllers/Admin/BillingController.php:77
* @route '/admin/billing/invoices'
*/
invoices.url = (options?: RouteQueryOptions) => {
    return invoices.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\BillingController::invoices
* @see app/Http/Controllers/Admin/BillingController.php:77
* @route '/admin/billing/invoices'
*/
invoices.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: invoices.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\BillingController::invoices
* @see app/Http/Controllers/Admin/BillingController.php:77
* @route '/admin/billing/invoices'
*/
invoices.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: invoices.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Admin\BillingController::invoices
* @see app/Http/Controllers/Admin/BillingController.php:77
* @route '/admin/billing/invoices'
*/
const invoicesForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: invoices.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\BillingController::invoices
* @see app/Http/Controllers/Admin/BillingController.php:77
* @route '/admin/billing/invoices'
*/
invoicesForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: invoices.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\BillingController::invoices
* @see app/Http/Controllers/Admin/BillingController.php:77
* @route '/admin/billing/invoices'
*/
invoicesForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: invoices.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

invoices.form = invoicesForm

/**
* @see \App\Http\Controllers\Admin\BillingController::invoice
* @see app/Http/Controllers/Admin/BillingController.php:105
* @route '/admin/billing/invoices/{invoice}'
*/
export const invoice = (args: { invoice: number | { id: number } } | [invoice: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: invoice.url(args, options),
    method: 'get',
})

invoice.definition = {
    methods: ["get","head"],
    url: '/admin/billing/invoices/{invoice}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Admin\BillingController::invoice
* @see app/Http/Controllers/Admin/BillingController.php:105
* @route '/admin/billing/invoices/{invoice}'
*/
invoice.url = (args: { invoice: number | { id: number } } | [invoice: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { invoice: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { invoice: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            invoice: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        invoice: typeof args.invoice === 'object'
        ? args.invoice.id
        : args.invoice,
    }

    return invoice.definition.url
            .replace('{invoice}', parsedArgs.invoice.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\BillingController::invoice
* @see app/Http/Controllers/Admin/BillingController.php:105
* @route '/admin/billing/invoices/{invoice}'
*/
invoice.get = (args: { invoice: number | { id: number } } | [invoice: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: invoice.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\BillingController::invoice
* @see app/Http/Controllers/Admin/BillingController.php:105
* @route '/admin/billing/invoices/{invoice}'
*/
invoice.head = (args: { invoice: number | { id: number } } | [invoice: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: invoice.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Admin\BillingController::invoice
* @see app/Http/Controllers/Admin/BillingController.php:105
* @route '/admin/billing/invoices/{invoice}'
*/
const invoiceForm = (args: { invoice: number | { id: number } } | [invoice: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: invoice.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\BillingController::invoice
* @see app/Http/Controllers/Admin/BillingController.php:105
* @route '/admin/billing/invoices/{invoice}'
*/
invoiceForm.get = (args: { invoice: number | { id: number } } | [invoice: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: invoice.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\BillingController::invoice
* @see app/Http/Controllers/Admin/BillingController.php:105
* @route '/admin/billing/invoices/{invoice}'
*/
invoiceForm.head = (args: { invoice: number | { id: number } } | [invoice: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: invoice.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

invoice.form = invoiceForm

const BillingController = { settings, updateSettings, invoices, invoice }

export default BillingController