import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Admin\PagePermissionController::index
* @see app/Http/Controllers/Admin/PagePermissionController.php:18
* @route '/admin/permissions'
*/
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/admin/permissions',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Admin\PagePermissionController::index
* @see app/Http/Controllers/Admin/PagePermissionController.php:18
* @route '/admin/permissions'
*/
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\PagePermissionController::index
* @see app/Http/Controllers/Admin/PagePermissionController.php:18
* @route '/admin/permissions'
*/
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\PagePermissionController::index
* @see app/Http/Controllers/Admin/PagePermissionController.php:18
* @route '/admin/permissions'
*/
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Admin\PagePermissionController::index
* @see app/Http/Controllers/Admin/PagePermissionController.php:18
* @route '/admin/permissions'
*/
const indexForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\PagePermissionController::index
* @see app/Http/Controllers/Admin/PagePermissionController.php:18
* @route '/admin/permissions'
*/
indexForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\PagePermissionController::index
* @see app/Http/Controllers/Admin/PagePermissionController.php:18
* @route '/admin/permissions'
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
* @see \App\Http\Controllers\Admin\PagePermissionController::storePermission
* @see app/Http/Controllers/Admin/PagePermissionController.php:62
* @route '/admin/permissions/common'
*/
export const storePermission = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: storePermission.url(options),
    method: 'post',
})

storePermission.definition = {
    methods: ["post"],
    url: '/admin/permissions/common',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Admin\PagePermissionController::storePermission
* @see app/Http/Controllers/Admin/PagePermissionController.php:62
* @route '/admin/permissions/common'
*/
storePermission.url = (options?: RouteQueryOptions) => {
    return storePermission.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\PagePermissionController::storePermission
* @see app/Http/Controllers/Admin/PagePermissionController.php:62
* @route '/admin/permissions/common'
*/
storePermission.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: storePermission.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\PagePermissionController::storePermission
* @see app/Http/Controllers/Admin/PagePermissionController.php:62
* @route '/admin/permissions/common'
*/
const storePermissionForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: storePermission.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\PagePermissionController::storePermission
* @see app/Http/Controllers/Admin/PagePermissionController.php:62
* @route '/admin/permissions/common'
*/
storePermissionForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: storePermission.url(options),
    method: 'post',
})

storePermission.form = storePermissionForm

/**
* @see \App\Http\Controllers\Admin\PagePermissionController::destroyPermission
* @see app/Http/Controllers/Admin/PagePermissionController.php:80
* @route '/admin/permissions/common/{permission}'
*/
export const destroyPermission = (args: { permission: number | { id: number } } | [permission: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroyPermission.url(args, options),
    method: 'delete',
})

destroyPermission.definition = {
    methods: ["delete"],
    url: '/admin/permissions/common/{permission}',
} satisfies RouteDefinition<["delete"]>

/**
* @see \App\Http\Controllers\Admin\PagePermissionController::destroyPermission
* @see app/Http/Controllers/Admin/PagePermissionController.php:80
* @route '/admin/permissions/common/{permission}'
*/
destroyPermission.url = (args: { permission: number | { id: number } } | [permission: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { permission: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { permission: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            permission: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        permission: typeof args.permission === 'object'
        ? args.permission.id
        : args.permission,
    }

    return destroyPermission.definition.url
            .replace('{permission}', parsedArgs.permission.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\PagePermissionController::destroyPermission
* @see app/Http/Controllers/Admin/PagePermissionController.php:80
* @route '/admin/permissions/common/{permission}'
*/
destroyPermission.delete = (args: { permission: number | { id: number } } | [permission: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroyPermission.url(args, options),
    method: 'delete',
})

/**
* @see \App\Http\Controllers\Admin\PagePermissionController::destroyPermission
* @see app/Http/Controllers/Admin/PagePermissionController.php:80
* @route '/admin/permissions/common/{permission}'
*/
const destroyPermissionForm = (args: { permission: number | { id: number } } | [permission: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroyPermission.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\PagePermissionController::destroyPermission
* @see app/Http/Controllers/Admin/PagePermissionController.php:80
* @route '/admin/permissions/common/{permission}'
*/
destroyPermissionForm.delete = (args: { permission: number | { id: number } } | [permission: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroyPermission.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

destroyPermission.form = destroyPermissionForm

/**
* @see \App\Http\Controllers\Admin\PagePermissionController::storePackage
* @see app/Http/Controllers/Admin/PagePermissionController.php:109
* @route '/admin/permissions/packages'
*/
export const storePackage = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: storePackage.url(options),
    method: 'post',
})

storePackage.definition = {
    methods: ["post"],
    url: '/admin/permissions/packages',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Admin\PagePermissionController::storePackage
* @see app/Http/Controllers/Admin/PagePermissionController.php:109
* @route '/admin/permissions/packages'
*/
storePackage.url = (options?: RouteQueryOptions) => {
    return storePackage.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\PagePermissionController::storePackage
* @see app/Http/Controllers/Admin/PagePermissionController.php:109
* @route '/admin/permissions/packages'
*/
storePackage.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: storePackage.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\PagePermissionController::storePackage
* @see app/Http/Controllers/Admin/PagePermissionController.php:109
* @route '/admin/permissions/packages'
*/
const storePackageForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: storePackage.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\PagePermissionController::storePackage
* @see app/Http/Controllers/Admin/PagePermissionController.php:109
* @route '/admin/permissions/packages'
*/
storePackageForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: storePackage.url(options),
    method: 'post',
})

storePackage.form = storePackageForm

/**
* @see \App\Http\Controllers\Admin\PagePermissionController::updatePackage
* @see app/Http/Controllers/Admin/PagePermissionController.php:143
* @route '/admin/permissions/packages/{plan}'
*/
export const updatePackage = (args: { plan: number | { id: number } } | [plan: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: updatePackage.url(args, options),
    method: 'put',
})

updatePackage.definition = {
    methods: ["put"],
    url: '/admin/permissions/packages/{plan}',
} satisfies RouteDefinition<["put"]>

/**
* @see \App\Http\Controllers\Admin\PagePermissionController::updatePackage
* @see app/Http/Controllers/Admin/PagePermissionController.php:143
* @route '/admin/permissions/packages/{plan}'
*/
updatePackage.url = (args: { plan: number | { id: number } } | [plan: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { plan: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { plan: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            plan: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        plan: typeof args.plan === 'object'
        ? args.plan.id
        : args.plan,
    }

    return updatePackage.definition.url
            .replace('{plan}', parsedArgs.plan.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\PagePermissionController::updatePackage
* @see app/Http/Controllers/Admin/PagePermissionController.php:143
* @route '/admin/permissions/packages/{plan}'
*/
updatePackage.put = (args: { plan: number | { id: number } } | [plan: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: updatePackage.url(args, options),
    method: 'put',
})

/**
* @see \App\Http\Controllers\Admin\PagePermissionController::updatePackage
* @see app/Http/Controllers/Admin/PagePermissionController.php:143
* @route '/admin/permissions/packages/{plan}'
*/
const updatePackageForm = (args: { plan: number | { id: number } } | [plan: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: updatePackage.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\PagePermissionController::updatePackage
* @see app/Http/Controllers/Admin/PagePermissionController.php:143
* @route '/admin/permissions/packages/{plan}'
*/
updatePackageForm.put = (args: { plan: number | { id: number } } | [plan: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: updatePackage.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

updatePackage.form = updatePackageForm

const PagePermissionController = { index, storePermission, destroyPermission, storePackage, updatePackage }

export default PagePermissionController