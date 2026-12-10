import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../wayfinder'
/**
* @see \App\Http\Controllers\Admin\LegalPageController::edit
* @see app/Http/Controllers/Admin/LegalPageController.php:16
* @route '/admin/privacy-policy'
*/
export const edit = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: edit.url(options),
    method: 'get',
})

edit.definition = {
    methods: ["get","head"],
    url: '/admin/privacy-policy',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Admin\LegalPageController::edit
* @see app/Http/Controllers/Admin/LegalPageController.php:16
* @route '/admin/privacy-policy'
*/
edit.url = (options?: RouteQueryOptions) => {
    return edit.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\LegalPageController::edit
* @see app/Http/Controllers/Admin/LegalPageController.php:16
* @route '/admin/privacy-policy'
*/
edit.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: edit.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\LegalPageController::edit
* @see app/Http/Controllers/Admin/LegalPageController.php:16
* @route '/admin/privacy-policy'
*/
edit.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: edit.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Admin\LegalPageController::edit
* @see app/Http/Controllers/Admin/LegalPageController.php:16
* @route '/admin/privacy-policy'
*/
const editForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: edit.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\LegalPageController::edit
* @see app/Http/Controllers/Admin/LegalPageController.php:16
* @route '/admin/privacy-policy'
*/
editForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: edit.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\LegalPageController::edit
* @see app/Http/Controllers/Admin/LegalPageController.php:16
* @route '/admin/privacy-policy'
*/
editForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: edit.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

edit.form = editForm

/**
* @see \App\Http\Controllers\Admin\LegalPageController::update
* @see app/Http/Controllers/Admin/LegalPageController.php:34
* @route '/admin/privacy-policy'
*/
export const update = (options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: update.url(options),
    method: 'put',
})

update.definition = {
    methods: ["put"],
    url: '/admin/privacy-policy',
} satisfies RouteDefinition<["put"]>

/**
* @see \App\Http\Controllers\Admin\LegalPageController::update
* @see app/Http/Controllers/Admin/LegalPageController.php:34
* @route '/admin/privacy-policy'
*/
update.url = (options?: RouteQueryOptions) => {
    return update.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\LegalPageController::update
* @see app/Http/Controllers/Admin/LegalPageController.php:34
* @route '/admin/privacy-policy'
*/
update.put = (options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: update.url(options),
    method: 'put',
})

/**
* @see \App\Http\Controllers\Admin\LegalPageController::update
* @see app/Http/Controllers/Admin/LegalPageController.php:34
* @route '/admin/privacy-policy'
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
* @see \App\Http\Controllers\Admin\LegalPageController::update
* @see app/Http/Controllers/Admin/LegalPageController.php:34
* @route '/admin/privacy-policy'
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

const privacy = {
    edit: Object.assign(edit, edit),
    update: Object.assign(update, update),
}

export default privacy