import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Api\MobileEmployeeController::index
* @see app/Http/Controllers/Api/MobileEmployeeController.php:15
* @route '/api/mobile/employees'
*/
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/api/mobile/employees',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Api\MobileEmployeeController::index
* @see app/Http/Controllers/Api/MobileEmployeeController.php:15
* @route '/api/mobile/employees'
*/
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\MobileEmployeeController::index
* @see app/Http/Controllers/Api/MobileEmployeeController.php:15
* @route '/api/mobile/employees'
*/
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\MobileEmployeeController::index
* @see app/Http/Controllers/Api/MobileEmployeeController.php:15
* @route '/api/mobile/employees'
*/
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Api\MobileEmployeeController::index
* @see app/Http/Controllers/Api/MobileEmployeeController.php:15
* @route '/api/mobile/employees'
*/
const indexForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\MobileEmployeeController::index
* @see app/Http/Controllers/Api/MobileEmployeeController.php:15
* @route '/api/mobile/employees'
*/
indexForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\MobileEmployeeController::index
* @see app/Http/Controllers/Api/MobileEmployeeController.php:15
* @route '/api/mobile/employees'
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
* @see \App\Http\Controllers\Api\MobileEmployeeController::store
* @see app/Http/Controllers/Api/MobileEmployeeController.php:20
* @route '/api/mobile/employees'
*/
export const store = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

store.definition = {
    methods: ["post"],
    url: '/api/mobile/employees',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\MobileEmployeeController::store
* @see app/Http/Controllers/Api/MobileEmployeeController.php:20
* @route '/api/mobile/employees'
*/
store.url = (options?: RouteQueryOptions) => {
    return store.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\MobileEmployeeController::store
* @see app/Http/Controllers/Api/MobileEmployeeController.php:20
* @route '/api/mobile/employees'
*/
store.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\MobileEmployeeController::store
* @see app/Http/Controllers/Api/MobileEmployeeController.php:20
* @route '/api/mobile/employees'
*/
const storeForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\MobileEmployeeController::store
* @see app/Http/Controllers/Api/MobileEmployeeController.php:20
* @route '/api/mobile/employees'
*/
storeForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

store.form = storeForm

/**
* @see \App\Http\Controllers\Api\MobileEmployeeController::update
* @see app/Http/Controllers/Api/MobileEmployeeController.php:40
* @route '/api/mobile/employees/{employee}'
*/
export const update = (args: { employee: number | { id: number } } | [employee: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: update.url(args, options),
    method: 'put',
})

update.definition = {
    methods: ["put"],
    url: '/api/mobile/employees/{employee}',
} satisfies RouteDefinition<["put"]>

/**
* @see \App\Http\Controllers\Api\MobileEmployeeController::update
* @see app/Http/Controllers/Api/MobileEmployeeController.php:40
* @route '/api/mobile/employees/{employee}'
*/
update.url = (args: { employee: number | { id: number } } | [employee: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { employee: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { employee: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            employee: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        employee: typeof args.employee === 'object'
        ? args.employee.id
        : args.employee,
    }

    return update.definition.url
            .replace('{employee}', parsedArgs.employee.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\MobileEmployeeController::update
* @see app/Http/Controllers/Api/MobileEmployeeController.php:40
* @route '/api/mobile/employees/{employee}'
*/
update.put = (args: { employee: number | { id: number } } | [employee: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: update.url(args, options),
    method: 'put',
})

/**
* @see \App\Http\Controllers\Api\MobileEmployeeController::update
* @see app/Http/Controllers/Api/MobileEmployeeController.php:40
* @route '/api/mobile/employees/{employee}'
*/
const updateForm = (args: { employee: number | { id: number } } | [employee: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: update.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\MobileEmployeeController::update
* @see app/Http/Controllers/Api/MobileEmployeeController.php:40
* @route '/api/mobile/employees/{employee}'
*/
updateForm.put = (args: { employee: number | { id: number } } | [employee: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: update.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

update.form = updateForm

/**
* @see \App\Http\Controllers\Api\MobileEmployeeController::deactivate
* @see app/Http/Controllers/Api/MobileEmployeeController.php:62
* @route '/api/mobile/employees/{employee}/deactivate'
*/
export const deactivate = (args: { employee: number | { id: number } } | [employee: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: deactivate.url(args, options),
    method: 'post',
})

deactivate.definition = {
    methods: ["post"],
    url: '/api/mobile/employees/{employee}/deactivate',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\MobileEmployeeController::deactivate
* @see app/Http/Controllers/Api/MobileEmployeeController.php:62
* @route '/api/mobile/employees/{employee}/deactivate'
*/
deactivate.url = (args: { employee: number | { id: number } } | [employee: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { employee: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { employee: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            employee: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        employee: typeof args.employee === 'object'
        ? args.employee.id
        : args.employee,
    }

    return deactivate.definition.url
            .replace('{employee}', parsedArgs.employee.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\MobileEmployeeController::deactivate
* @see app/Http/Controllers/Api/MobileEmployeeController.php:62
* @route '/api/mobile/employees/{employee}/deactivate'
*/
deactivate.post = (args: { employee: number | { id: number } } | [employee: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: deactivate.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\MobileEmployeeController::deactivate
* @see app/Http/Controllers/Api/MobileEmployeeController.php:62
* @route '/api/mobile/employees/{employee}/deactivate'
*/
const deactivateForm = (args: { employee: number | { id: number } } | [employee: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: deactivate.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\MobileEmployeeController::deactivate
* @see app/Http/Controllers/Api/MobileEmployeeController.php:62
* @route '/api/mobile/employees/{employee}/deactivate'
*/
deactivateForm.post = (args: { employee: number | { id: number } } | [employee: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: deactivate.url(args, options),
    method: 'post',
})

deactivate.form = deactivateForm

/**
* @see \App\Http\Controllers\Api\MobileEmployeeController::reactivate
* @see app/Http/Controllers/Api/MobileEmployeeController.php:75
* @route '/api/mobile/employees/{employee}/reactivate'
*/
export const reactivate = (args: { employee: number | { id: number } } | [employee: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: reactivate.url(args, options),
    method: 'post',
})

reactivate.definition = {
    methods: ["post"],
    url: '/api/mobile/employees/{employee}/reactivate',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\MobileEmployeeController::reactivate
* @see app/Http/Controllers/Api/MobileEmployeeController.php:75
* @route '/api/mobile/employees/{employee}/reactivate'
*/
reactivate.url = (args: { employee: number | { id: number } } | [employee: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { employee: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { employee: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            employee: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        employee: typeof args.employee === 'object'
        ? args.employee.id
        : args.employee,
    }

    return reactivate.definition.url
            .replace('{employee}', parsedArgs.employee.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\MobileEmployeeController::reactivate
* @see app/Http/Controllers/Api/MobileEmployeeController.php:75
* @route '/api/mobile/employees/{employee}/reactivate'
*/
reactivate.post = (args: { employee: number | { id: number } } | [employee: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: reactivate.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\MobileEmployeeController::reactivate
* @see app/Http/Controllers/Api/MobileEmployeeController.php:75
* @route '/api/mobile/employees/{employee}/reactivate'
*/
const reactivateForm = (args: { employee: number | { id: number } } | [employee: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: reactivate.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\MobileEmployeeController::reactivate
* @see app/Http/Controllers/Api/MobileEmployeeController.php:75
* @route '/api/mobile/employees/{employee}/reactivate'
*/
reactivateForm.post = (args: { employee: number | { id: number } } | [employee: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: reactivate.url(args, options),
    method: 'post',
})

reactivate.form = reactivateForm

/**
* @see \App\Http\Controllers\Api\MobileEmployeeController::cancelInvitation
* @see app/Http/Controllers/Api/MobileEmployeeController.php:88
* @route '/api/mobile/employee-invitations/{invitation}'
*/
export const cancelInvitation = (args: { invitation: number | { id: number } } | [invitation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: cancelInvitation.url(args, options),
    method: 'delete',
})

cancelInvitation.definition = {
    methods: ["delete"],
    url: '/api/mobile/employee-invitations/{invitation}',
} satisfies RouteDefinition<["delete"]>

/**
* @see \App\Http\Controllers\Api\MobileEmployeeController::cancelInvitation
* @see app/Http/Controllers/Api/MobileEmployeeController.php:88
* @route '/api/mobile/employee-invitations/{invitation}'
*/
cancelInvitation.url = (args: { invitation: number | { id: number } } | [invitation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { invitation: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { invitation: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            invitation: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        invitation: typeof args.invitation === 'object'
        ? args.invitation.id
        : args.invitation,
    }

    return cancelInvitation.definition.url
            .replace('{invitation}', parsedArgs.invitation.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\MobileEmployeeController::cancelInvitation
* @see app/Http/Controllers/Api/MobileEmployeeController.php:88
* @route '/api/mobile/employee-invitations/{invitation}'
*/
cancelInvitation.delete = (args: { invitation: number | { id: number } } | [invitation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: cancelInvitation.url(args, options),
    method: 'delete',
})

/**
* @see \App\Http\Controllers\Api\MobileEmployeeController::cancelInvitation
* @see app/Http/Controllers/Api/MobileEmployeeController.php:88
* @route '/api/mobile/employee-invitations/{invitation}'
*/
const cancelInvitationForm = (args: { invitation: number | { id: number } } | [invitation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: cancelInvitation.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\MobileEmployeeController::cancelInvitation
* @see app/Http/Controllers/Api/MobileEmployeeController.php:88
* @route '/api/mobile/employee-invitations/{invitation}'
*/
cancelInvitationForm.delete = (args: { invitation: number | { id: number } } | [invitation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: cancelInvitation.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

cancelInvitation.form = cancelInvitationForm

/**
* @see \App\Http\Controllers\Api\MobileEmployeeController::resendInvitation
* @see app/Http/Controllers/Api/MobileEmployeeController.php:101
* @route '/api/mobile/employee-invitations/{invitation}/resend'
*/
export const resendInvitation = (args: { invitation: number | { id: number } } | [invitation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: resendInvitation.url(args, options),
    method: 'post',
})

resendInvitation.definition = {
    methods: ["post"],
    url: '/api/mobile/employee-invitations/{invitation}/resend',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\MobileEmployeeController::resendInvitation
* @see app/Http/Controllers/Api/MobileEmployeeController.php:101
* @route '/api/mobile/employee-invitations/{invitation}/resend'
*/
resendInvitation.url = (args: { invitation: number | { id: number } } | [invitation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { invitation: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { invitation: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            invitation: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        invitation: typeof args.invitation === 'object'
        ? args.invitation.id
        : args.invitation,
    }

    return resendInvitation.definition.url
            .replace('{invitation}', parsedArgs.invitation.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\MobileEmployeeController::resendInvitation
* @see app/Http/Controllers/Api/MobileEmployeeController.php:101
* @route '/api/mobile/employee-invitations/{invitation}/resend'
*/
resendInvitation.post = (args: { invitation: number | { id: number } } | [invitation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: resendInvitation.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\MobileEmployeeController::resendInvitation
* @see app/Http/Controllers/Api/MobileEmployeeController.php:101
* @route '/api/mobile/employee-invitations/{invitation}/resend'
*/
const resendInvitationForm = (args: { invitation: number | { id: number } } | [invitation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: resendInvitation.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\MobileEmployeeController::resendInvitation
* @see app/Http/Controllers/Api/MobileEmployeeController.php:101
* @route '/api/mobile/employee-invitations/{invitation}/resend'
*/
resendInvitationForm.post = (args: { invitation: number | { id: number } } | [invitation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: resendInvitation.url(args, options),
    method: 'post',
})

resendInvitation.form = resendInvitationForm

const MobileEmployeeController = { index, store, update, deactivate, reactivate, cancelInvitation, resendInvitation }

export default MobileEmployeeController