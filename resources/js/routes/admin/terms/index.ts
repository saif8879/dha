import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../wayfinder'
/**
* @see \App\Http\Controllers\Admin\LegalPageController::edit
* @see app/Http/Controllers/Admin/LegalPageController.php:16
* @route '/admin/terms-and-conditions'
*/
export const edit = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: edit.url(options),
    method: 'get',
})

edit.definition = {
    methods: ["get","head"],
    url: '/admin/terms-and-conditions',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Admin\LegalPageController::edit
* @see app/Http/Controllers/Admin/LegalPageController.php:16
* @route '/admin/terms-and-conditions'
*/
edit.url = (options?: RouteQueryOptions) => {
    return edit.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\LegalPageController::edit
* @see app/Http/Controllers/Admin/LegalPageController.php:16
* @route '/admin/terms-and-conditions'
*/
edit.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: edit.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\LegalPageController::edit
* @see app/Http/Controllers/Admin/LegalPageController.php:16
* @route '/admin/terms-and-conditions'
*/
edit.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: edit.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Admin\LegalPageController::edit
* @see app/Http/Controllers/Admin/LegalPageController.php:16
* @route '/admin/terms-and-conditions'
*/
const editForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: edit.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\LegalPageController::edit
* @see app/Http/Controllers/Admin/LegalPageController.php:16
* @route '/admin/terms-and-conditions'
*/
editForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: edit.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\LegalPageController::edit
* @see app/Http/Controllers/Admin/LegalPageController.php:16
* @route '/admin/terms-and-conditions'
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
* @route '/admin/terms-and-conditions'
*/
export const update = (options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: update.url(options),
    method: 'put',
})

update.definition = {
    methods: ["put"],
    url: '/admin/terms-and-conditions',
} satisfies RouteDefinition<["put"]>

/**
* @see \App\Http\Controllers\Admin\LegalPageController::update
* @see app/Http/Controllers/Admin/LegalPageController.php:34
* @route '/admin/terms-and-conditions'
*/
update.url = (options?: RouteQueryOptions) => {
    return update.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\LegalPageController::update
* @see app/Http/Controllers/Admin/LegalPageController.php:34
* @route '/admin/terms-and-conditions'
*/
update.put = (options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: update.url(options),
    method: 'put',
})

/**
* @see \App\Http\Controllers\Admin\LegalPageController::update
* @see app/Http/Controllers/Admin/LegalPageController.php:34
* @route '/admin/terms-and-conditions'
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
* @route '/admin/terms-and-conditions'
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

const terms = {
    edit: Object.assign(edit, edit),
    update: Object.assign(update, update),
}

export default terms