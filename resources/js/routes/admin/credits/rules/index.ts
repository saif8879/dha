import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\Admin\CreditManagementController::update
* @see app/Http/Controllers/Admin/CreditManagementController.php:55
* @route '/admin/credits/rules'
*/
export const update = (options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: update.url(options),
    method: 'put',
})

update.definition = {
    methods: ["put"],
    url: '/admin/credits/rules',
} satisfies RouteDefinition<["put"]>

/**
* @see \App\Http\Controllers\Admin\CreditManagementController::update
* @see app/Http/Controllers/Admin/CreditManagementController.php:55
* @route '/admin/credits/rules'
*/
update.url = (options?: RouteQueryOptions) => {
    return update.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\CreditManagementController::update
* @see app/Http/Controllers/Admin/CreditManagementController.php:55
* @route '/admin/credits/rules'
*/
update.put = (options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: update.url(options),
    method: 'put',
})

/**
* @see \App\Http\Controllers\Admin\CreditManagementController::update
* @see app/Http/Controllers/Admin/CreditManagementController.php:55
* @route '/admin/credits/rules'
*/
const updateForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: update.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\CreditManagementController::update
* @see app/Http/Controllers/Admin/CreditManagementController.php:55
* @route '/admin/credits/rules'
*/
updateForm.put = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: update.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

update.form = updateForm

const rules = {
    update: Object.assign(update, update),
}

export default rules