import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Admin\AuditController::__invoke
* @see app/Http/Controllers/Admin/AuditController.php:18
* @route '/admin/audits'
*/
const AuditController = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: AuditController.url(options),
    method: 'get',
})

AuditController.definition = {
    methods: ["get","head"],
    url: '/admin/audits',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Admin\AuditController::__invoke
* @see app/Http/Controllers/Admin/AuditController.php:18
* @route '/admin/audits'
*/
AuditController.url = (options?: RouteQueryOptions) => {
    return AuditController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\AuditController::__invoke
* @see app/Http/Controllers/Admin/AuditController.php:18
* @route '/admin/audits'
*/
AuditController.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: AuditController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\AuditController::__invoke
* @see app/Http/Controllers/Admin/AuditController.php:18
* @route '/admin/audits'
*/
AuditController.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: AuditController.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Admin\AuditController::__invoke
* @see app/Http/Controllers/Admin/AuditController.php:18
* @route '/admin/audits'
*/
const AuditControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: AuditController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\AuditController::__invoke
* @see app/Http/Controllers/Admin/AuditController.php:18
* @route '/admin/audits'
*/
AuditControllerForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: AuditController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\AuditController::__invoke
* @see app/Http/Controllers/Admin/AuditController.php:18
* @route '/admin/audits'
*/
AuditControllerForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: AuditController.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

AuditController.form = AuditControllerForm

export default AuditController