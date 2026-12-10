import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\PaymentReportController::exportMethod
* @see app/Http/Controllers/PaymentReportController.php:68
* @route '/api/mobile/reports/payments/export'
*/
const exportMethodc4e751a156688a6bf604ca6bf180da94 = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: exportMethodc4e751a156688a6bf604ca6bf180da94.url(options),
    method: 'get',
})

exportMethodc4e751a156688a6bf604ca6bf180da94.definition = {
    methods: ["get","head"],
    url: '/api/mobile/reports/payments/export',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\PaymentReportController::exportMethod
* @see app/Http/Controllers/PaymentReportController.php:68
* @route '/api/mobile/reports/payments/export'
*/
exportMethodc4e751a156688a6bf604ca6bf180da94.url = (options?: RouteQueryOptions) => {
    return exportMethodc4e751a156688a6bf604ca6bf180da94.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\PaymentReportController::exportMethod
* @see app/Http/Controllers/PaymentReportController.php:68
* @route '/api/mobile/reports/payments/export'
*/
exportMethodc4e751a156688a6bf604ca6bf180da94.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: exportMethodc4e751a156688a6bf604ca6bf180da94.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\PaymentReportController::exportMethod
* @see app/Http/Controllers/PaymentReportController.php:68
* @route '/api/mobile/reports/payments/export'
*/
exportMethodc4e751a156688a6bf604ca6bf180da94.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: exportMethodc4e751a156688a6bf604ca6bf180da94.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\PaymentReportController::exportMethod
* @see app/Http/Controllers/PaymentReportController.php:68
* @route '/api/mobile/reports/payments/export'
*/
const exportMethodc4e751a156688a6bf604ca6bf180da94Form = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: exportMethodc4e751a156688a6bf604ca6bf180da94.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\PaymentReportController::exportMethod
* @see app/Http/Controllers/PaymentReportController.php:68
* @route '/api/mobile/reports/payments/export'
*/
exportMethodc4e751a156688a6bf604ca6bf180da94Form.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: exportMethodc4e751a156688a6bf604ca6bf180da94.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\PaymentReportController::exportMethod
* @see app/Http/Controllers/PaymentReportController.php:68
* @route '/api/mobile/reports/payments/export'
*/
exportMethodc4e751a156688a6bf604ca6bf180da94Form.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: exportMethodc4e751a156688a6bf604ca6bf180da94.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

exportMethodc4e751a156688a6bf604ca6bf180da94.form = exportMethodc4e751a156688a6bf604ca6bf180da94Form
/**
* @see \App\Http\Controllers\PaymentReportController::exportMethod
* @see app/Http/Controllers/PaymentReportController.php:68
* @route '/finance/payments/export'
*/
const exportMethod0bdff8076307727d0c27f6a0af3b1fe7 = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: exportMethod0bdff8076307727d0c27f6a0af3b1fe7.url(options),
    method: 'get',
})

exportMethod0bdff8076307727d0c27f6a0af3b1fe7.definition = {
    methods: ["get","head"],
    url: '/finance/payments/export',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\PaymentReportController::exportMethod
* @see app/Http/Controllers/PaymentReportController.php:68
* @route '/finance/payments/export'
*/
exportMethod0bdff8076307727d0c27f6a0af3b1fe7.url = (options?: RouteQueryOptions) => {
    return exportMethod0bdff8076307727d0c27f6a0af3b1fe7.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\PaymentReportController::exportMethod
* @see app/Http/Controllers/PaymentReportController.php:68
* @route '/finance/payments/export'
*/
exportMethod0bdff8076307727d0c27f6a0af3b1fe7.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: exportMethod0bdff8076307727d0c27f6a0af3b1fe7.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\PaymentReportController::exportMethod
* @see app/Http/Controllers/PaymentReportController.php:68
* @route '/finance/payments/export'
*/
exportMethod0bdff8076307727d0c27f6a0af3b1fe7.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: exportMethod0bdff8076307727d0c27f6a0af3b1fe7.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\PaymentReportController::exportMethod
* @see app/Http/Controllers/PaymentReportController.php:68
* @route '/finance/payments/export'
*/
const exportMethod0bdff8076307727d0c27f6a0af3b1fe7Form = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: exportMethod0bdff8076307727d0c27f6a0af3b1fe7.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\PaymentReportController::exportMethod
* @see app/Http/Controllers/PaymentReportController.php:68
* @route '/finance/payments/export'
*/
exportMethod0bdff8076307727d0c27f6a0af3b1fe7Form.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: exportMethod0bdff8076307727d0c27f6a0af3b1fe7.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\PaymentReportController::exportMethod
* @see app/Http/Controllers/PaymentReportController.php:68
* @route '/finance/payments/export'
*/
exportMethod0bdff8076307727d0c27f6a0af3b1fe7Form.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: exportMethod0bdff8076307727d0c27f6a0af3b1fe7.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

exportMethod0bdff8076307727d0c27f6a0af3b1fe7.form = exportMethod0bdff8076307727d0c27f6a0af3b1fe7Form

/**
* Multiple routes resolve to \App\Http\Controllers\PaymentReportController::export, so this export is a
* dictionary keyed by URI rather than a callable. Call a specific route with `exportMethod['<uri>'](...)`,
* or import the route by name from your generated `routes/` directory.
*/
export const exportMethod = {
    '/api/mobile/reports/payments/export': exportMethodc4e751a156688a6bf604ca6bf180da94,
    '/finance/payments/export': exportMethod0bdff8076307727d0c27f6a0af3b1fe7,
}

/**
* @see \App\Http\Controllers\PaymentReportController::index
* @see app/Http/Controllers/PaymentReportController.php:15
* @route '/finance/payments'
*/
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/finance/payments',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\PaymentReportController::index
* @see app/Http/Controllers/PaymentReportController.php:15
* @route '/finance/payments'
*/
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\PaymentReportController::index
* @see app/Http/Controllers/PaymentReportController.php:15
* @route '/finance/payments'
*/
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\PaymentReportController::index
* @see app/Http/Controllers/PaymentReportController.php:15
* @route '/finance/payments'
*/
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\PaymentReportController::index
* @see app/Http/Controllers/PaymentReportController.php:15
* @route '/finance/payments'
*/
const indexForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\PaymentReportController::index
* @see app/Http/Controllers/PaymentReportController.php:15
* @route '/finance/payments'
*/
indexForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\PaymentReportController::index
* @see app/Http/Controllers/PaymentReportController.php:15
* @route '/finance/payments'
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
* @see \App\Http\Controllers\PaymentReportController::adminIndex
* @see app/Http/Controllers/PaymentReportController.php:30
* @route '/admin/reports/payments'
*/
export const adminIndex = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: adminIndex.url(options),
    method: 'get',
})

adminIndex.definition = {
    methods: ["get","head"],
    url: '/admin/reports/payments',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\PaymentReportController::adminIndex
* @see app/Http/Controllers/PaymentReportController.php:30
* @route '/admin/reports/payments'
*/
adminIndex.url = (options?: RouteQueryOptions) => {
    return adminIndex.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\PaymentReportController::adminIndex
* @see app/Http/Controllers/PaymentReportController.php:30
* @route '/admin/reports/payments'
*/
adminIndex.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: adminIndex.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\PaymentReportController::adminIndex
* @see app/Http/Controllers/PaymentReportController.php:30
* @route '/admin/reports/payments'
*/
adminIndex.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: adminIndex.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\PaymentReportController::adminIndex
* @see app/Http/Controllers/PaymentReportController.php:30
* @route '/admin/reports/payments'
*/
const adminIndexForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: adminIndex.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\PaymentReportController::adminIndex
* @see app/Http/Controllers/PaymentReportController.php:30
* @route '/admin/reports/payments'
*/
adminIndexForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: adminIndex.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\PaymentReportController::adminIndex
* @see app/Http/Controllers/PaymentReportController.php:30
* @route '/admin/reports/payments'
*/
adminIndexForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: adminIndex.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

adminIndex.form = adminIndexForm

/**
* @see \App\Http\Controllers\PaymentReportController::adminExport
* @see app/Http/Controllers/PaymentReportController.php:73
* @route '/admin/reports/payments/export'
*/
export const adminExport = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: adminExport.url(options),
    method: 'get',
})

adminExport.definition = {
    methods: ["get","head"],
    url: '/admin/reports/payments/export',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\PaymentReportController::adminExport
* @see app/Http/Controllers/PaymentReportController.php:73
* @route '/admin/reports/payments/export'
*/
adminExport.url = (options?: RouteQueryOptions) => {
    return adminExport.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\PaymentReportController::adminExport
* @see app/Http/Controllers/PaymentReportController.php:73
* @route '/admin/reports/payments/export'
*/
adminExport.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: adminExport.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\PaymentReportController::adminExport
* @see app/Http/Controllers/PaymentReportController.php:73
* @route '/admin/reports/payments/export'
*/
adminExport.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: adminExport.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\PaymentReportController::adminExport
* @see app/Http/Controllers/PaymentReportController.php:73
* @route '/admin/reports/payments/export'
*/
const adminExportForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: adminExport.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\PaymentReportController::adminExport
* @see app/Http/Controllers/PaymentReportController.php:73
* @route '/admin/reports/payments/export'
*/
adminExportForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: adminExport.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\PaymentReportController::adminExport
* @see app/Http/Controllers/PaymentReportController.php:73
* @route '/admin/reports/payments/export'
*/
adminExportForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: adminExport.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

adminExport.form = adminExportForm

const PaymentReportController = { exportMethod, index, adminIndex, adminExport, export: exportMethod }

export default PaymentReportController