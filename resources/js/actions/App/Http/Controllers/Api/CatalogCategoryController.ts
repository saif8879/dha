import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Api\CatalogCategoryController::store
* @see app/Http/Controllers/Api/CatalogCategoryController.php:13
* @route '/api/mobile/catalog-categories'
*/
const store7f52ef4655f259f717cad56cc999dec9 = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store7f52ef4655f259f717cad56cc999dec9.url(options),
    method: 'post',
})

store7f52ef4655f259f717cad56cc999dec9.definition = {
    methods: ["post"],
    url: '/api/mobile/catalog-categories',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\CatalogCategoryController::store
* @see app/Http/Controllers/Api/CatalogCategoryController.php:13
* @route '/api/mobile/catalog-categories'
*/
store7f52ef4655f259f717cad56cc999dec9.url = (options?: RouteQueryOptions) => {
    return store7f52ef4655f259f717cad56cc999dec9.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\CatalogCategoryController::store
* @see app/Http/Controllers/Api/CatalogCategoryController.php:13
* @route '/api/mobile/catalog-categories'
*/
store7f52ef4655f259f717cad56cc999dec9.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store7f52ef4655f259f717cad56cc999dec9.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\CatalogCategoryController::store
* @see app/Http/Controllers/Api/CatalogCategoryController.php:13
* @route '/api/mobile/catalog-categories'
*/
const store7f52ef4655f259f717cad56cc999dec9Form = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store7f52ef4655f259f717cad56cc999dec9.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\CatalogCategoryController::store
* @see app/Http/Controllers/Api/CatalogCategoryController.php:13
* @route '/api/mobile/catalog-categories'
*/
store7f52ef4655f259f717cad56cc999dec9Form.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store7f52ef4655f259f717cad56cc999dec9.url(options),
    method: 'post',
})

store7f52ef4655f259f717cad56cc999dec9.form = store7f52ef4655f259f717cad56cc999dec9Form
/**
* @see \App\Http\Controllers\Api\CatalogCategoryController::store
* @see app/Http/Controllers/Api/CatalogCategoryController.php:13
* @route '/api/catalog-categories'
*/
const storee4886a570ebe7b82a353df409edfe1f2 = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: storee4886a570ebe7b82a353df409edfe1f2.url(options),
    method: 'post',
})

storee4886a570ebe7b82a353df409edfe1f2.definition = {
    methods: ["post"],
    url: '/api/catalog-categories',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\CatalogCategoryController::store
* @see app/Http/Controllers/Api/CatalogCategoryController.php:13
* @route '/api/catalog-categories'
*/
storee4886a570ebe7b82a353df409edfe1f2.url = (options?: RouteQueryOptions) => {
    return storee4886a570ebe7b82a353df409edfe1f2.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\CatalogCategoryController::store
* @see app/Http/Controllers/Api/CatalogCategoryController.php:13
* @route '/api/catalog-categories'
*/
storee4886a570ebe7b82a353df409edfe1f2.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: storee4886a570ebe7b82a353df409edfe1f2.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\CatalogCategoryController::store
* @see app/Http/Controllers/Api/CatalogCategoryController.php:13
* @route '/api/catalog-categories'
*/
const storee4886a570ebe7b82a353df409edfe1f2Form = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: storee4886a570ebe7b82a353df409edfe1f2.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\CatalogCategoryController::store
* @see app/Http/Controllers/Api/CatalogCategoryController.php:13
* @route '/api/catalog-categories'
*/
storee4886a570ebe7b82a353df409edfe1f2Form.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: storee4886a570ebe7b82a353df409edfe1f2.url(options),
    method: 'post',
})

storee4886a570ebe7b82a353df409edfe1f2.form = storee4886a570ebe7b82a353df409edfe1f2Form

/**
* Multiple routes resolve to \App\Http\Controllers\Api\CatalogCategoryController::store, so this export is a
* dictionary keyed by URI rather than a callable. Call a specific route with `store['<uri>'](...)`,
* or import the route by name from your generated `routes/` directory.
*/
export const store = {
    '/api/mobile/catalog-categories': store7f52ef4655f259f717cad56cc999dec9,
    '/api/catalog-categories': storee4886a570ebe7b82a353df409edfe1f2,
}

/**
* @see \App\Http\Controllers\Api\CatalogCategoryController::update
* @see app/Http/Controllers/Api/CatalogCategoryController.php:21
* @route '/api/mobile/catalog-categories/{catalogCategory}'
*/
const updatef43128f9c373fe6e0c09ab6212b57ba9 = (args: { catalogCategory: number | { id: number } } | [catalogCategory: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: updatef43128f9c373fe6e0c09ab6212b57ba9.url(args, options),
    method: 'put',
})

updatef43128f9c373fe6e0c09ab6212b57ba9.definition = {
    methods: ["put"],
    url: '/api/mobile/catalog-categories/{catalogCategory}',
} satisfies RouteDefinition<["put"]>

/**
* @see \App\Http\Controllers\Api\CatalogCategoryController::update
* @see app/Http/Controllers/Api/CatalogCategoryController.php:21
* @route '/api/mobile/catalog-categories/{catalogCategory}'
*/
updatef43128f9c373fe6e0c09ab6212b57ba9.url = (args: { catalogCategory: number | { id: number } } | [catalogCategory: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { catalogCategory: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { catalogCategory: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            catalogCategory: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        catalogCategory: typeof args.catalogCategory === 'object'
        ? args.catalogCategory.id
        : args.catalogCategory,
    }

    return updatef43128f9c373fe6e0c09ab6212b57ba9.definition.url
            .replace('{catalogCategory}', parsedArgs.catalogCategory.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\CatalogCategoryController::update
* @see app/Http/Controllers/Api/CatalogCategoryController.php:21
* @route '/api/mobile/catalog-categories/{catalogCategory}'
*/
updatef43128f9c373fe6e0c09ab6212b57ba9.put = (args: { catalogCategory: number | { id: number } } | [catalogCategory: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: updatef43128f9c373fe6e0c09ab6212b57ba9.url(args, options),
    method: 'put',
})

/**
* @see \App\Http\Controllers\Api\CatalogCategoryController::update
* @see app/Http/Controllers/Api/CatalogCategoryController.php:21
* @route '/api/mobile/catalog-categories/{catalogCategory}'
*/
const updatef43128f9c373fe6e0c09ab6212b57ba9Form = (args: { catalogCategory: number | { id: number } } | [catalogCategory: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: updatef43128f9c373fe6e0c09ab6212b57ba9.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\CatalogCategoryController::update
* @see app/Http/Controllers/Api/CatalogCategoryController.php:21
* @route '/api/mobile/catalog-categories/{catalogCategory}'
*/
updatef43128f9c373fe6e0c09ab6212b57ba9Form.put = (args: { catalogCategory: number | { id: number } } | [catalogCategory: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: updatef43128f9c373fe6e0c09ab6212b57ba9.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

updatef43128f9c373fe6e0c09ab6212b57ba9.form = updatef43128f9c373fe6e0c09ab6212b57ba9Form
/**
* @see \App\Http\Controllers\Api\CatalogCategoryController::update
* @see app/Http/Controllers/Api/CatalogCategoryController.php:21
* @route '/api/catalog-categories/{catalogCategory}'
*/
const updatef73a061f4b0ac38c31158f2770668b1c = (args: { catalogCategory: number | { id: number } } | [catalogCategory: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: updatef73a061f4b0ac38c31158f2770668b1c.url(args, options),
    method: 'put',
})

updatef73a061f4b0ac38c31158f2770668b1c.definition = {
    methods: ["put"],
    url: '/api/catalog-categories/{catalogCategory}',
} satisfies RouteDefinition<["put"]>

/**
* @see \App\Http\Controllers\Api\CatalogCategoryController::update
* @see app/Http/Controllers/Api/CatalogCategoryController.php:21
* @route '/api/catalog-categories/{catalogCategory}'
*/
updatef73a061f4b0ac38c31158f2770668b1c.url = (args: { catalogCategory: number | { id: number } } | [catalogCategory: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { catalogCategory: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { catalogCategory: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            catalogCategory: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        catalogCategory: typeof args.catalogCategory === 'object'
        ? args.catalogCategory.id
        : args.catalogCategory,
    }

    return updatef73a061f4b0ac38c31158f2770668b1c.definition.url
            .replace('{catalogCategory}', parsedArgs.catalogCategory.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\CatalogCategoryController::update
* @see app/Http/Controllers/Api/CatalogCategoryController.php:21
* @route '/api/catalog-categories/{catalogCategory}'
*/
updatef73a061f4b0ac38c31158f2770668b1c.put = (args: { catalogCategory: number | { id: number } } | [catalogCategory: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: updatef73a061f4b0ac38c31158f2770668b1c.url(args, options),
    method: 'put',
})

/**
* @see \App\Http\Controllers\Api\CatalogCategoryController::update
* @see app/Http/Controllers/Api/CatalogCategoryController.php:21
* @route '/api/catalog-categories/{catalogCategory}'
*/
const updatef73a061f4b0ac38c31158f2770668b1cForm = (args: { catalogCategory: number | { id: number } } | [catalogCategory: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: updatef73a061f4b0ac38c31158f2770668b1c.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\CatalogCategoryController::update
* @see app/Http/Controllers/Api/CatalogCategoryController.php:21
* @route '/api/catalog-categories/{catalogCategory}'
*/
updatef73a061f4b0ac38c31158f2770668b1cForm.put = (args: { catalogCategory: number | { id: number } } | [catalogCategory: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: updatef73a061f4b0ac38c31158f2770668b1c.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

updatef73a061f4b0ac38c31158f2770668b1c.form = updatef73a061f4b0ac38c31158f2770668b1cForm

/**
* Multiple routes resolve to \App\Http\Controllers\Api\CatalogCategoryController::update, so this export is a
* dictionary keyed by URI rather than a callable. Call a specific route with `update['<uri>'](...)`,
* or import the route by name from your generated `routes/` directory.
*/
export const update = {
    '/api/mobile/catalog-categories/{catalogCategory}': updatef43128f9c373fe6e0c09ab6212b57ba9,
    '/api/catalog-categories/{catalogCategory}': updatef73a061f4b0ac38c31158f2770668b1c,
}

/**
* @see \App\Http\Controllers\Api\CatalogCategoryController::destroy
* @see app/Http/Controllers/Api/CatalogCategoryController.php:29
* @route '/api/mobile/catalog-categories/{catalogCategory}'
*/
const destroyf43128f9c373fe6e0c09ab6212b57ba9 = (args: { catalogCategory: number | { id: number } } | [catalogCategory: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroyf43128f9c373fe6e0c09ab6212b57ba9.url(args, options),
    method: 'delete',
})

destroyf43128f9c373fe6e0c09ab6212b57ba9.definition = {
    methods: ["delete"],
    url: '/api/mobile/catalog-categories/{catalogCategory}',
} satisfies RouteDefinition<["delete"]>

/**
* @see \App\Http\Controllers\Api\CatalogCategoryController::destroy
* @see app/Http/Controllers/Api/CatalogCategoryController.php:29
* @route '/api/mobile/catalog-categories/{catalogCategory}'
*/
destroyf43128f9c373fe6e0c09ab6212b57ba9.url = (args: { catalogCategory: number | { id: number } } | [catalogCategory: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { catalogCategory: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { catalogCategory: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            catalogCategory: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        catalogCategory: typeof args.catalogCategory === 'object'
        ? args.catalogCategory.id
        : args.catalogCategory,
    }

    return destroyf43128f9c373fe6e0c09ab6212b57ba9.definition.url
            .replace('{catalogCategory}', parsedArgs.catalogCategory.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\CatalogCategoryController::destroy
* @see app/Http/Controllers/Api/CatalogCategoryController.php:29
* @route '/api/mobile/catalog-categories/{catalogCategory}'
*/
destroyf43128f9c373fe6e0c09ab6212b57ba9.delete = (args: { catalogCategory: number | { id: number } } | [catalogCategory: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroyf43128f9c373fe6e0c09ab6212b57ba9.url(args, options),
    method: 'delete',
})

/**
* @see \App\Http\Controllers\Api\CatalogCategoryController::destroy
* @see app/Http/Controllers/Api/CatalogCategoryController.php:29
* @route '/api/mobile/catalog-categories/{catalogCategory}'
*/
const destroyf43128f9c373fe6e0c09ab6212b57ba9Form = (args: { catalogCategory: number | { id: number } } | [catalogCategory: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroyf43128f9c373fe6e0c09ab6212b57ba9.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\CatalogCategoryController::destroy
* @see app/Http/Controllers/Api/CatalogCategoryController.php:29
* @route '/api/mobile/catalog-categories/{catalogCategory}'
*/
destroyf43128f9c373fe6e0c09ab6212b57ba9Form.delete = (args: { catalogCategory: number | { id: number } } | [catalogCategory: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroyf43128f9c373fe6e0c09ab6212b57ba9.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

destroyf43128f9c373fe6e0c09ab6212b57ba9.form = destroyf43128f9c373fe6e0c09ab6212b57ba9Form
/**
* @see \App\Http\Controllers\Api\CatalogCategoryController::destroy
* @see app/Http/Controllers/Api/CatalogCategoryController.php:29
* @route '/api/catalog-categories/{catalogCategory}'
*/
const destroyf73a061f4b0ac38c31158f2770668b1c = (args: { catalogCategory: number | { id: number } } | [catalogCategory: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroyf73a061f4b0ac38c31158f2770668b1c.url(args, options),
    method: 'delete',
})

destroyf73a061f4b0ac38c31158f2770668b1c.definition = {
    methods: ["delete"],
    url: '/api/catalog-categories/{catalogCategory}',
} satisfies RouteDefinition<["delete"]>

/**
* @see \App\Http\Controllers\Api\CatalogCategoryController::destroy
* @see app/Http/Controllers/Api/CatalogCategoryController.php:29
* @route '/api/catalog-categories/{catalogCategory}'
*/
destroyf73a061f4b0ac38c31158f2770668b1c.url = (args: { catalogCategory: number | { id: number } } | [catalogCategory: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { catalogCategory: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { catalogCategory: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            catalogCategory: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        catalogCategory: typeof args.catalogCategory === 'object'
        ? args.catalogCategory.id
        : args.catalogCategory,
    }

    return destroyf73a061f4b0ac38c31158f2770668b1c.definition.url
            .replace('{catalogCategory}', parsedArgs.catalogCategory.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\CatalogCategoryController::destroy
* @see app/Http/Controllers/Api/CatalogCategoryController.php:29
* @route '/api/catalog-categories/{catalogCategory}'
*/
destroyf73a061f4b0ac38c31158f2770668b1c.delete = (args: { catalogCategory: number | { id: number } } | [catalogCategory: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroyf73a061f4b0ac38c31158f2770668b1c.url(args, options),
    method: 'delete',
})

/**
* @see \App\Http\Controllers\Api\CatalogCategoryController::destroy
* @see app/Http/Controllers/Api/CatalogCategoryController.php:29
* @route '/api/catalog-categories/{catalogCategory}'
*/
const destroyf73a061f4b0ac38c31158f2770668b1cForm = (args: { catalogCategory: number | { id: number } } | [catalogCategory: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroyf73a061f4b0ac38c31158f2770668b1c.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\CatalogCategoryController::destroy
* @see app/Http/Controllers/Api/CatalogCategoryController.php:29
* @route '/api/catalog-categories/{catalogCategory}'
*/
destroyf73a061f4b0ac38c31158f2770668b1cForm.delete = (args: { catalogCategory: number | { id: number } } | [catalogCategory: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroyf73a061f4b0ac38c31158f2770668b1c.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

destroyf73a061f4b0ac38c31158f2770668b1c.form = destroyf73a061f4b0ac38c31158f2770668b1cForm

/**
* Multiple routes resolve to \App\Http\Controllers\Api\CatalogCategoryController::destroy, so this export is a
* dictionary keyed by URI rather than a callable. Call a specific route with `destroy['<uri>'](...)`,
* or import the route by name from your generated `routes/` directory.
*/
export const destroy = {
    '/api/mobile/catalog-categories/{catalogCategory}': destroyf43128f9c373fe6e0c09ab6212b57ba9,
    '/api/catalog-categories/{catalogCategory}': destroyf73a061f4b0ac38c31158f2770668b1c,
}

const CatalogCategoryController = { store, update, destroy }

export default CatalogCategoryController