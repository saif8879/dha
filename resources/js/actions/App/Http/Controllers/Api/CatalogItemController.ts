import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Api\CatalogItemController::generateDescription
* @see app/Http/Controllers/Api/CatalogItemController.php:81
* @route '/api/mobile/catalog-items/generate-description'
*/
const generateDescriptionbd0755fecd3be98fbb87af450285bd2a = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: generateDescriptionbd0755fecd3be98fbb87af450285bd2a.url(options),
    method: 'post',
})

generateDescriptionbd0755fecd3be98fbb87af450285bd2a.definition = {
    methods: ["post"],
    url: '/api/mobile/catalog-items/generate-description',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\CatalogItemController::generateDescription
* @see app/Http/Controllers/Api/CatalogItemController.php:81
* @route '/api/mobile/catalog-items/generate-description'
*/
generateDescriptionbd0755fecd3be98fbb87af450285bd2a.url = (options?: RouteQueryOptions) => {
    return generateDescriptionbd0755fecd3be98fbb87af450285bd2a.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\CatalogItemController::generateDescription
* @see app/Http/Controllers/Api/CatalogItemController.php:81
* @route '/api/mobile/catalog-items/generate-description'
*/
generateDescriptionbd0755fecd3be98fbb87af450285bd2a.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: generateDescriptionbd0755fecd3be98fbb87af450285bd2a.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\CatalogItemController::generateDescription
* @see app/Http/Controllers/Api/CatalogItemController.php:81
* @route '/api/mobile/catalog-items/generate-description'
*/
const generateDescriptionbd0755fecd3be98fbb87af450285bd2aForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: generateDescriptionbd0755fecd3be98fbb87af450285bd2a.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\CatalogItemController::generateDescription
* @see app/Http/Controllers/Api/CatalogItemController.php:81
* @route '/api/mobile/catalog-items/generate-description'
*/
generateDescriptionbd0755fecd3be98fbb87af450285bd2aForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: generateDescriptionbd0755fecd3be98fbb87af450285bd2a.url(options),
    method: 'post',
})

generateDescriptionbd0755fecd3be98fbb87af450285bd2a.form = generateDescriptionbd0755fecd3be98fbb87af450285bd2aForm
/**
* @see \App\Http\Controllers\Api\CatalogItemController::generateDescription
* @see app/Http/Controllers/Api/CatalogItemController.php:81
* @route '/api/catalog-items/generate-description'
*/
const generateDescriptionafe2a0130bb74ecb1192417b66385121 = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: generateDescriptionafe2a0130bb74ecb1192417b66385121.url(options),
    method: 'post',
})

generateDescriptionafe2a0130bb74ecb1192417b66385121.definition = {
    methods: ["post"],
    url: '/api/catalog-items/generate-description',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\CatalogItemController::generateDescription
* @see app/Http/Controllers/Api/CatalogItemController.php:81
* @route '/api/catalog-items/generate-description'
*/
generateDescriptionafe2a0130bb74ecb1192417b66385121.url = (options?: RouteQueryOptions) => {
    return generateDescriptionafe2a0130bb74ecb1192417b66385121.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\CatalogItemController::generateDescription
* @see app/Http/Controllers/Api/CatalogItemController.php:81
* @route '/api/catalog-items/generate-description'
*/
generateDescriptionafe2a0130bb74ecb1192417b66385121.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: generateDescriptionafe2a0130bb74ecb1192417b66385121.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\CatalogItemController::generateDescription
* @see app/Http/Controllers/Api/CatalogItemController.php:81
* @route '/api/catalog-items/generate-description'
*/
const generateDescriptionafe2a0130bb74ecb1192417b66385121Form = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: generateDescriptionafe2a0130bb74ecb1192417b66385121.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\CatalogItemController::generateDescription
* @see app/Http/Controllers/Api/CatalogItemController.php:81
* @route '/api/catalog-items/generate-description'
*/
generateDescriptionafe2a0130bb74ecb1192417b66385121Form.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: generateDescriptionafe2a0130bb74ecb1192417b66385121.url(options),
    method: 'post',
})

generateDescriptionafe2a0130bb74ecb1192417b66385121.form = generateDescriptionafe2a0130bb74ecb1192417b66385121Form

/**
* Multiple routes resolve to \App\Http\Controllers\Api\CatalogItemController::generateDescription, so this export is a
* dictionary keyed by URI rather than a callable. Call a specific route with `generateDescription['<uri>'](...)`,
* or import the route by name from your generated `routes/` directory.
*/
export const generateDescription = {
    '/api/mobile/catalog-items/generate-description': generateDescriptionbd0755fecd3be98fbb87af450285bd2a,
    '/api/catalog-items/generate-description': generateDescriptionafe2a0130bb74ecb1192417b66385121,
}

/**
* @see \App\Http\Controllers\Api\CatalogItemController::store
* @see app/Http/Controllers/Api/CatalogItemController.php:19
* @route '/api/mobile/catalog-items'
*/
const store6bb17f5a05ad76fff0ca4f5460b27272 = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store6bb17f5a05ad76fff0ca4f5460b27272.url(options),
    method: 'post',
})

store6bb17f5a05ad76fff0ca4f5460b27272.definition = {
    methods: ["post"],
    url: '/api/mobile/catalog-items',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\CatalogItemController::store
* @see app/Http/Controllers/Api/CatalogItemController.php:19
* @route '/api/mobile/catalog-items'
*/
store6bb17f5a05ad76fff0ca4f5460b27272.url = (options?: RouteQueryOptions) => {
    return store6bb17f5a05ad76fff0ca4f5460b27272.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\CatalogItemController::store
* @see app/Http/Controllers/Api/CatalogItemController.php:19
* @route '/api/mobile/catalog-items'
*/
store6bb17f5a05ad76fff0ca4f5460b27272.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store6bb17f5a05ad76fff0ca4f5460b27272.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\CatalogItemController::store
* @see app/Http/Controllers/Api/CatalogItemController.php:19
* @route '/api/mobile/catalog-items'
*/
const store6bb17f5a05ad76fff0ca4f5460b27272Form = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store6bb17f5a05ad76fff0ca4f5460b27272.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\CatalogItemController::store
* @see app/Http/Controllers/Api/CatalogItemController.php:19
* @route '/api/mobile/catalog-items'
*/
store6bb17f5a05ad76fff0ca4f5460b27272Form.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store6bb17f5a05ad76fff0ca4f5460b27272.url(options),
    method: 'post',
})

store6bb17f5a05ad76fff0ca4f5460b27272.form = store6bb17f5a05ad76fff0ca4f5460b27272Form
/**
* @see \App\Http\Controllers\Api\CatalogItemController::store
* @see app/Http/Controllers/Api/CatalogItemController.php:19
* @route '/api/catalog-items'
*/
const storefd9c99044306a9db165a2bb42c4a06ec = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: storefd9c99044306a9db165a2bb42c4a06ec.url(options),
    method: 'post',
})

storefd9c99044306a9db165a2bb42c4a06ec.definition = {
    methods: ["post"],
    url: '/api/catalog-items',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\CatalogItemController::store
* @see app/Http/Controllers/Api/CatalogItemController.php:19
* @route '/api/catalog-items'
*/
storefd9c99044306a9db165a2bb42c4a06ec.url = (options?: RouteQueryOptions) => {
    return storefd9c99044306a9db165a2bb42c4a06ec.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\CatalogItemController::store
* @see app/Http/Controllers/Api/CatalogItemController.php:19
* @route '/api/catalog-items'
*/
storefd9c99044306a9db165a2bb42c4a06ec.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: storefd9c99044306a9db165a2bb42c4a06ec.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\CatalogItemController::store
* @see app/Http/Controllers/Api/CatalogItemController.php:19
* @route '/api/catalog-items'
*/
const storefd9c99044306a9db165a2bb42c4a06ecForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: storefd9c99044306a9db165a2bb42c4a06ec.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\CatalogItemController::store
* @see app/Http/Controllers/Api/CatalogItemController.php:19
* @route '/api/catalog-items'
*/
storefd9c99044306a9db165a2bb42c4a06ecForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: storefd9c99044306a9db165a2bb42c4a06ec.url(options),
    method: 'post',
})

storefd9c99044306a9db165a2bb42c4a06ec.form = storefd9c99044306a9db165a2bb42c4a06ecForm

/**
* Multiple routes resolve to \App\Http\Controllers\Api\CatalogItemController::store, so this export is a
* dictionary keyed by URI rather than a callable. Call a specific route with `store['<uri>'](...)`,
* or import the route by name from your generated `routes/` directory.
*/
export const store = {
    '/api/mobile/catalog-items': store6bb17f5a05ad76fff0ca4f5460b27272,
    '/api/catalog-items': storefd9c99044306a9db165a2bb42c4a06ec,
}

/**
* @see \App\Http\Controllers\Api\CatalogItemController::update
* @see app/Http/Controllers/Api/CatalogItemController.php:42
* @route '/api/mobile/catalog-items/{catalogItem}'
*/
const updatec4091d5f4a07602b4aac51a77e0424fb = (args: { catalogItem: number | { id: number } } | [catalogItem: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: updatec4091d5f4a07602b4aac51a77e0424fb.url(args, options),
    method: 'put',
})

updatec4091d5f4a07602b4aac51a77e0424fb.definition = {
    methods: ["put"],
    url: '/api/mobile/catalog-items/{catalogItem}',
} satisfies RouteDefinition<["put"]>

/**
* @see \App\Http\Controllers\Api\CatalogItemController::update
* @see app/Http/Controllers/Api/CatalogItemController.php:42
* @route '/api/mobile/catalog-items/{catalogItem}'
*/
updatec4091d5f4a07602b4aac51a77e0424fb.url = (args: { catalogItem: number | { id: number } } | [catalogItem: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { catalogItem: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { catalogItem: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            catalogItem: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        catalogItem: typeof args.catalogItem === 'object'
        ? args.catalogItem.id
        : args.catalogItem,
    }

    return updatec4091d5f4a07602b4aac51a77e0424fb.definition.url
            .replace('{catalogItem}', parsedArgs.catalogItem.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\CatalogItemController::update
* @see app/Http/Controllers/Api/CatalogItemController.php:42
* @route '/api/mobile/catalog-items/{catalogItem}'
*/
updatec4091d5f4a07602b4aac51a77e0424fb.put = (args: { catalogItem: number | { id: number } } | [catalogItem: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: updatec4091d5f4a07602b4aac51a77e0424fb.url(args, options),
    method: 'put',
})

/**
* @see \App\Http\Controllers\Api\CatalogItemController::update
* @see app/Http/Controllers/Api/CatalogItemController.php:42
* @route '/api/mobile/catalog-items/{catalogItem}'
*/
const updatec4091d5f4a07602b4aac51a77e0424fbForm = (args: { catalogItem: number | { id: number } } | [catalogItem: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: updatec4091d5f4a07602b4aac51a77e0424fb.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\CatalogItemController::update
* @see app/Http/Controllers/Api/CatalogItemController.php:42
* @route '/api/mobile/catalog-items/{catalogItem}'
*/
updatec4091d5f4a07602b4aac51a77e0424fbForm.put = (args: { catalogItem: number | { id: number } } | [catalogItem: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: updatec4091d5f4a07602b4aac51a77e0424fb.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

updatec4091d5f4a07602b4aac51a77e0424fb.form = updatec4091d5f4a07602b4aac51a77e0424fbForm
/**
* @see \App\Http\Controllers\Api\CatalogItemController::update
* @see app/Http/Controllers/Api/CatalogItemController.php:42
* @route '/api/catalog-items/{catalogItem}'
*/
const update67bf94251226e88fb148ca26ce3c8b0d = (args: { catalogItem: number | { id: number } } | [catalogItem: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: update67bf94251226e88fb148ca26ce3c8b0d.url(args, options),
    method: 'put',
})

update67bf94251226e88fb148ca26ce3c8b0d.definition = {
    methods: ["put"],
    url: '/api/catalog-items/{catalogItem}',
} satisfies RouteDefinition<["put"]>

/**
* @see \App\Http\Controllers\Api\CatalogItemController::update
* @see app/Http/Controllers/Api/CatalogItemController.php:42
* @route '/api/catalog-items/{catalogItem}'
*/
update67bf94251226e88fb148ca26ce3c8b0d.url = (args: { catalogItem: number | { id: number } } | [catalogItem: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { catalogItem: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { catalogItem: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            catalogItem: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        catalogItem: typeof args.catalogItem === 'object'
        ? args.catalogItem.id
        : args.catalogItem,
    }

    return update67bf94251226e88fb148ca26ce3c8b0d.definition.url
            .replace('{catalogItem}', parsedArgs.catalogItem.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\CatalogItemController::update
* @see app/Http/Controllers/Api/CatalogItemController.php:42
* @route '/api/catalog-items/{catalogItem}'
*/
update67bf94251226e88fb148ca26ce3c8b0d.put = (args: { catalogItem: number | { id: number } } | [catalogItem: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: update67bf94251226e88fb148ca26ce3c8b0d.url(args, options),
    method: 'put',
})

/**
* @see \App\Http\Controllers\Api\CatalogItemController::update
* @see app/Http/Controllers/Api/CatalogItemController.php:42
* @route '/api/catalog-items/{catalogItem}'
*/
const update67bf94251226e88fb148ca26ce3c8b0dForm = (args: { catalogItem: number | { id: number } } | [catalogItem: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: update67bf94251226e88fb148ca26ce3c8b0d.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\CatalogItemController::update
* @see app/Http/Controllers/Api/CatalogItemController.php:42
* @route '/api/catalog-items/{catalogItem}'
*/
update67bf94251226e88fb148ca26ce3c8b0dForm.put = (args: { catalogItem: number | { id: number } } | [catalogItem: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: update67bf94251226e88fb148ca26ce3c8b0d.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

update67bf94251226e88fb148ca26ce3c8b0d.form = update67bf94251226e88fb148ca26ce3c8b0dForm

/**
* Multiple routes resolve to \App\Http\Controllers\Api\CatalogItemController::update, so this export is a
* dictionary keyed by URI rather than a callable. Call a specific route with `update['<uri>'](...)`,
* or import the route by name from your generated `routes/` directory.
*/
export const update = {
    '/api/mobile/catalog-items/{catalogItem}': updatec4091d5f4a07602b4aac51a77e0424fb,
    '/api/catalog-items/{catalogItem}': update67bf94251226e88fb148ca26ce3c8b0d,
}

/**
* @see \App\Http\Controllers\Api\CatalogItemController::destroy
* @see app/Http/Controllers/Api/CatalogItemController.php:68
* @route '/api/mobile/catalog-items/{catalogItem}'
*/
const destroyc4091d5f4a07602b4aac51a77e0424fb = (args: { catalogItem: number | { id: number } } | [catalogItem: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroyc4091d5f4a07602b4aac51a77e0424fb.url(args, options),
    method: 'delete',
})

destroyc4091d5f4a07602b4aac51a77e0424fb.definition = {
    methods: ["delete"],
    url: '/api/mobile/catalog-items/{catalogItem}',
} satisfies RouteDefinition<["delete"]>

/**
* @see \App\Http\Controllers\Api\CatalogItemController::destroy
* @see app/Http/Controllers/Api/CatalogItemController.php:68
* @route '/api/mobile/catalog-items/{catalogItem}'
*/
destroyc4091d5f4a07602b4aac51a77e0424fb.url = (args: { catalogItem: number | { id: number } } | [catalogItem: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { catalogItem: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { catalogItem: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            catalogItem: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        catalogItem: typeof args.catalogItem === 'object'
        ? args.catalogItem.id
        : args.catalogItem,
    }

    return destroyc4091d5f4a07602b4aac51a77e0424fb.definition.url
            .replace('{catalogItem}', parsedArgs.catalogItem.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\CatalogItemController::destroy
* @see app/Http/Controllers/Api/CatalogItemController.php:68
* @route '/api/mobile/catalog-items/{catalogItem}'
*/
destroyc4091d5f4a07602b4aac51a77e0424fb.delete = (args: { catalogItem: number | { id: number } } | [catalogItem: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroyc4091d5f4a07602b4aac51a77e0424fb.url(args, options),
    method: 'delete',
})

/**
* @see \App\Http\Controllers\Api\CatalogItemController::destroy
* @see app/Http/Controllers/Api/CatalogItemController.php:68
* @route '/api/mobile/catalog-items/{catalogItem}'
*/
const destroyc4091d5f4a07602b4aac51a77e0424fbForm = (args: { catalogItem: number | { id: number } } | [catalogItem: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroyc4091d5f4a07602b4aac51a77e0424fb.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\CatalogItemController::destroy
* @see app/Http/Controllers/Api/CatalogItemController.php:68
* @route '/api/mobile/catalog-items/{catalogItem}'
*/
destroyc4091d5f4a07602b4aac51a77e0424fbForm.delete = (args: { catalogItem: number | { id: number } } | [catalogItem: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroyc4091d5f4a07602b4aac51a77e0424fb.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

destroyc4091d5f4a07602b4aac51a77e0424fb.form = destroyc4091d5f4a07602b4aac51a77e0424fbForm
/**
* @see \App\Http\Controllers\Api\CatalogItemController::destroy
* @see app/Http/Controllers/Api/CatalogItemController.php:68
* @route '/api/catalog-items/{catalogItem}'
*/
const destroy67bf94251226e88fb148ca26ce3c8b0d = (args: { catalogItem: number | { id: number } } | [catalogItem: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy67bf94251226e88fb148ca26ce3c8b0d.url(args, options),
    method: 'delete',
})

destroy67bf94251226e88fb148ca26ce3c8b0d.definition = {
    methods: ["delete"],
    url: '/api/catalog-items/{catalogItem}',
} satisfies RouteDefinition<["delete"]>

/**
* @see \App\Http\Controllers\Api\CatalogItemController::destroy
* @see app/Http/Controllers/Api/CatalogItemController.php:68
* @route '/api/catalog-items/{catalogItem}'
*/
destroy67bf94251226e88fb148ca26ce3c8b0d.url = (args: { catalogItem: number | { id: number } } | [catalogItem: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { catalogItem: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { catalogItem: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            catalogItem: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        catalogItem: typeof args.catalogItem === 'object'
        ? args.catalogItem.id
        : args.catalogItem,
    }

    return destroy67bf94251226e88fb148ca26ce3c8b0d.definition.url
            .replace('{catalogItem}', parsedArgs.catalogItem.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\CatalogItemController::destroy
* @see app/Http/Controllers/Api/CatalogItemController.php:68
* @route '/api/catalog-items/{catalogItem}'
*/
destroy67bf94251226e88fb148ca26ce3c8b0d.delete = (args: { catalogItem: number | { id: number } } | [catalogItem: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy67bf94251226e88fb148ca26ce3c8b0d.url(args, options),
    method: 'delete',
})

/**
* @see \App\Http\Controllers\Api\CatalogItemController::destroy
* @see app/Http/Controllers/Api/CatalogItemController.php:68
* @route '/api/catalog-items/{catalogItem}'
*/
const destroy67bf94251226e88fb148ca26ce3c8b0dForm = (args: { catalogItem: number | { id: number } } | [catalogItem: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroy67bf94251226e88fb148ca26ce3c8b0d.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\CatalogItemController::destroy
* @see app/Http/Controllers/Api/CatalogItemController.php:68
* @route '/api/catalog-items/{catalogItem}'
*/
destroy67bf94251226e88fb148ca26ce3c8b0dForm.delete = (args: { catalogItem: number | { id: number } } | [catalogItem: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroy67bf94251226e88fb148ca26ce3c8b0d.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

destroy67bf94251226e88fb148ca26ce3c8b0d.form = destroy67bf94251226e88fb148ca26ce3c8b0dForm

/**
* Multiple routes resolve to \App\Http\Controllers\Api\CatalogItemController::destroy, so this export is a
* dictionary keyed by URI rather than a callable. Call a specific route with `destroy['<uri>'](...)`,
* or import the route by name from your generated `routes/` directory.
*/
export const destroy = {
    '/api/mobile/catalog-items/{catalogItem}': destroyc4091d5f4a07602b4aac51a77e0424fb,
    '/api/catalog-items/{catalogItem}': destroy67bf94251226e88fb148ca26ce3c8b0d,
}

const CatalogItemController = { generateDescription, store, update, destroy }

export default CatalogItemController