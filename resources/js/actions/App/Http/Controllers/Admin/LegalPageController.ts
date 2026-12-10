import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Admin\LegalPageController::edit
* @see app/Http/Controllers/Admin/LegalPageController.php:16
* @route '/admin/terms-and-conditions'
*/
const editb6877c5528b87792d7c95fac4c6e57be = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: editb6877c5528b87792d7c95fac4c6e57be.url(options),
    method: 'get',
})

editb6877c5528b87792d7c95fac4c6e57be.definition = {
    methods: ["get","head"],
    url: '/admin/terms-and-conditions',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Admin\LegalPageController::edit
* @see app/Http/Controllers/Admin/LegalPageController.php:16
* @route '/admin/terms-and-conditions'
*/
editb6877c5528b87792d7c95fac4c6e57be.url = (options?: RouteQueryOptions) => {
    return editb6877c5528b87792d7c95fac4c6e57be.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\LegalPageController::edit
* @see app/Http/Controllers/Admin/LegalPageController.php:16
* @route '/admin/terms-and-conditions'
*/
editb6877c5528b87792d7c95fac4c6e57be.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: editb6877c5528b87792d7c95fac4c6e57be.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\LegalPageController::edit
* @see app/Http/Controllers/Admin/LegalPageController.php:16
* @route '/admin/terms-and-conditions'
*/
editb6877c5528b87792d7c95fac4c6e57be.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: editb6877c5528b87792d7c95fac4c6e57be.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Admin\LegalPageController::edit
* @see app/Http/Controllers/Admin/LegalPageController.php:16
* @route '/admin/terms-and-conditions'
*/
const editb6877c5528b87792d7c95fac4c6e57beForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: editb6877c5528b87792d7c95fac4c6e57be.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\LegalPageController::edit
* @see app/Http/Controllers/Admin/LegalPageController.php:16
* @route '/admin/terms-and-conditions'
*/
editb6877c5528b87792d7c95fac4c6e57beForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: editb6877c5528b87792d7c95fac4c6e57be.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\LegalPageController::edit
* @see app/Http/Controllers/Admin/LegalPageController.php:16
* @route '/admin/terms-and-conditions'
*/
editb6877c5528b87792d7c95fac4c6e57beForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: editb6877c5528b87792d7c95fac4c6e57be.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

editb6877c5528b87792d7c95fac4c6e57be.form = editb6877c5528b87792d7c95fac4c6e57beForm
/**
* @see \App\Http\Controllers\Admin\LegalPageController::edit
* @see app/Http/Controllers/Admin/LegalPageController.php:16
* @route '/admin/privacy-policy'
*/
const editaadcacfb01da0542c3c48d8056969105 = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: editaadcacfb01da0542c3c48d8056969105.url(options),
    method: 'get',
})

editaadcacfb01da0542c3c48d8056969105.definition = {
    methods: ["get","head"],
    url: '/admin/privacy-policy',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Admin\LegalPageController::edit
* @see app/Http/Controllers/Admin/LegalPageController.php:16
* @route '/admin/privacy-policy'
*/
editaadcacfb01da0542c3c48d8056969105.url = (options?: RouteQueryOptions) => {
    return editaadcacfb01da0542c3c48d8056969105.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\LegalPageController::edit
* @see app/Http/Controllers/Admin/LegalPageController.php:16
* @route '/admin/privacy-policy'
*/
editaadcacfb01da0542c3c48d8056969105.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: editaadcacfb01da0542c3c48d8056969105.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\LegalPageController::edit
* @see app/Http/Controllers/Admin/LegalPageController.php:16
* @route '/admin/privacy-policy'
*/
editaadcacfb01da0542c3c48d8056969105.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: editaadcacfb01da0542c3c48d8056969105.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Admin\LegalPageController::edit
* @see app/Http/Controllers/Admin/LegalPageController.php:16
* @route '/admin/privacy-policy'
*/
const editaadcacfb01da0542c3c48d8056969105Form = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: editaadcacfb01da0542c3c48d8056969105.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\LegalPageController::edit
* @see app/Http/Controllers/Admin/LegalPageController.php:16
* @route '/admin/privacy-policy'
*/
editaadcacfb01da0542c3c48d8056969105Form.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: editaadcacfb01da0542c3c48d8056969105.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\LegalPageController::edit
* @see app/Http/Controllers/Admin/LegalPageController.php:16
* @route '/admin/privacy-policy'
*/
editaadcacfb01da0542c3c48d8056969105Form.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: editaadcacfb01da0542c3c48d8056969105.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

editaadcacfb01da0542c3c48d8056969105.form = editaadcacfb01da0542c3c48d8056969105Form

/**
* Multiple routes resolve to \App\Http\Controllers\Admin\LegalPageController::edit, so this export is a
* dictionary keyed by URI rather than a callable. Call a specific route with `edit['<uri>'](...)`,
* or import the route by name from your generated `routes/` directory.
*/
export const edit = {
    '/admin/terms-and-conditions': editb6877c5528b87792d7c95fac4c6e57be,
    '/admin/privacy-policy': editaadcacfb01da0542c3c48d8056969105,
}

/**
* @see \App\Http\Controllers\Admin\LegalPageController::update
* @see app/Http/Controllers/Admin/LegalPageController.php:34
* @route '/admin/terms-and-conditions'
*/
const updateb6877c5528b87792d7c95fac4c6e57be = (options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: updateb6877c5528b87792d7c95fac4c6e57be.url(options),
    method: 'put',
})

updateb6877c5528b87792d7c95fac4c6e57be.definition = {
    methods: ["put"],
    url: '/admin/terms-and-conditions',
} satisfies RouteDefinition<["put"]>

/**
* @see \App\Http\Controllers\Admin\LegalPageController::update
* @see app/Http/Controllers/Admin/LegalPageController.php:34
* @route '/admin/terms-and-conditions'
*/
updateb6877c5528b87792d7c95fac4c6e57be.url = (options?: RouteQueryOptions) => {
    return updateb6877c5528b87792d7c95fac4c6e57be.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\LegalPageController::update
* @see app/Http/Controllers/Admin/LegalPageController.php:34
* @route '/admin/terms-and-conditions'
*/
updateb6877c5528b87792d7c95fac4c6e57be.put = (options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: updateb6877c5528b87792d7c95fac4c6e57be.url(options),
    method: 'put',
})

/**
* @see \App\Http\Controllers\Admin\LegalPageController::update
* @see app/Http/Controllers/Admin/LegalPageController.php:34
* @route '/admin/terms-and-conditions'
*/
const updateb6877c5528b87792d7c95fac4c6e57beForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: updateb6877c5528b87792d7c95fac4c6e57be.url({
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
updateb6877c5528b87792d7c95fac4c6e57beForm.put = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: updateb6877c5528b87792d7c95fac4c6e57be.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

updateb6877c5528b87792d7c95fac4c6e57be.form = updateb6877c5528b87792d7c95fac4c6e57beForm
/**
* @see \App\Http\Controllers\Admin\LegalPageController::update
* @see app/Http/Controllers/Admin/LegalPageController.php:34
* @route '/admin/privacy-policy'
*/
const updateaadcacfb01da0542c3c48d8056969105 = (options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: updateaadcacfb01da0542c3c48d8056969105.url(options),
    method: 'put',
})

updateaadcacfb01da0542c3c48d8056969105.definition = {
    methods: ["put"],
    url: '/admin/privacy-policy',
} satisfies RouteDefinition<["put"]>

/**
* @see \App\Http\Controllers\Admin\LegalPageController::update
* @see app/Http/Controllers/Admin/LegalPageController.php:34
* @route '/admin/privacy-policy'
*/
updateaadcacfb01da0542c3c48d8056969105.url = (options?: RouteQueryOptions) => {
    return updateaadcacfb01da0542c3c48d8056969105.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\LegalPageController::update
* @see app/Http/Controllers/Admin/LegalPageController.php:34
* @route '/admin/privacy-policy'
*/
updateaadcacfb01da0542c3c48d8056969105.put = (options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: updateaadcacfb01da0542c3c48d8056969105.url(options),
    method: 'put',
})

/**
* @see \App\Http\Controllers\Admin\LegalPageController::update
* @see app/Http/Controllers/Admin/LegalPageController.php:34
* @route '/admin/privacy-policy'
*/
const updateaadcacfb01da0542c3c48d8056969105Form = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: updateaadcacfb01da0542c3c48d8056969105.url({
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
updateaadcacfb01da0542c3c48d8056969105Form.put = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: updateaadcacfb01da0542c3c48d8056969105.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

updateaadcacfb01da0542c3c48d8056969105.form = updateaadcacfb01da0542c3c48d8056969105Form

/**
* Multiple routes resolve to \App\Http\Controllers\Admin\LegalPageController::update, so this export is a
* dictionary keyed by URI rather than a callable. Call a specific route with `update['<uri>'](...)`,
* or import the route by name from your generated `routes/` directory.
*/
export const update = {
    '/admin/terms-and-conditions': updateb6877c5528b87792d7c95fac4c6e57be,
    '/admin/privacy-policy': updateaadcacfb01da0542c3c48d8056969105,
}

const LegalPageController = { edit, update }

export default LegalPageController