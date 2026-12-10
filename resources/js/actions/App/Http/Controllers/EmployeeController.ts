import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\EmployeeController::index
* @see app/Http/Controllers/EmployeeController.php:16
* @route '/employees'
*/
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/employees',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\EmployeeController::index
* @see app/Http/Controllers/EmployeeController.php:16
* @route '/employees'
*/
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\EmployeeController::index
* @see app/Http/Controllers/EmployeeController.php:16
* @route '/employees'
*/
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\EmployeeController::index
* @see app/Http/Controllers/EmployeeController.php:16
* @route '/employees'
*/
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\EmployeeController::index
* @see app/Http/Controllers/EmployeeController.php:16
* @route '/employees'
*/
const indexForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\EmployeeController::index
* @see app/Http/Controllers/EmployeeController.php:16
* @route '/employees'
*/
indexForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\EmployeeController::index
* @see app/Http/Controllers/EmployeeController.php:16
* @route '/employees'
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
* @see \App\Http\Controllers\EmployeeController::storeBusiness
* @see app/Http/Controllers/EmployeeController.php:21
* @route '/businesses'
*/
export const storeBusiness = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: storeBusiness.url(options),
    method: 'post',
})

storeBusiness.definition = {
    methods: ["post"],
    url: '/businesses',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\EmployeeController::storeBusiness
* @see app/Http/Controllers/EmployeeController.php:21
* @route '/businesses'
*/
storeBusiness.url = (options?: RouteQueryOptions) => {
    return storeBusiness.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\EmployeeController::storeBusiness
* @see app/Http/Controllers/EmployeeController.php:21
* @route '/businesses'
*/
storeBusiness.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: storeBusiness.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\EmployeeController::storeBusiness
* @see app/Http/Controllers/EmployeeController.php:21
* @route '/businesses'
*/
const storeBusinessForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: storeBusiness.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\EmployeeController::storeBusiness
* @see app/Http/Controllers/EmployeeController.php:21
* @route '/businesses'
*/
storeBusinessForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: storeBusiness.url(options),
    method: 'post',
})

storeBusiness.form = storeBusinessForm

/**
* @see \App\Http\Controllers\EmployeeController::switchBusiness
* @see app/Http/Controllers/EmployeeController.php:34
* @route '/businesses/switch'
*/
export const switchBusiness = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: switchBusiness.url(options),
    method: 'post',
})

switchBusiness.definition = {
    methods: ["post"],
    url: '/businesses/switch',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\EmployeeController::switchBusiness
* @see app/Http/Controllers/EmployeeController.php:34
* @route '/businesses/switch'
*/
switchBusiness.url = (options?: RouteQueryOptions) => {
    return switchBusiness.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\EmployeeController::switchBusiness
* @see app/Http/Controllers/EmployeeController.php:34
* @route '/businesses/switch'
*/
switchBusiness.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: switchBusiness.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\EmployeeController::switchBusiness
* @see app/Http/Controllers/EmployeeController.php:34
* @route '/businesses/switch'
*/
const switchBusinessForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: switchBusiness.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\EmployeeController::switchBusiness
* @see app/Http/Controllers/EmployeeController.php:34
* @route '/businesses/switch'
*/
switchBusinessForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: switchBusiness.url(options),
    method: 'post',
})

switchBusiness.form = switchBusinessForm

/**
* @see \App\Http\Controllers\EmployeeController::storeBranch
* @see app/Http/Controllers/EmployeeController.php:43
* @route '/branches'
*/
export const storeBranch = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: storeBranch.url(options),
    method: 'post',
})

storeBranch.definition = {
    methods: ["post"],
    url: '/branches',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\EmployeeController::storeBranch
* @see app/Http/Controllers/EmployeeController.php:43
* @route '/branches'
*/
storeBranch.url = (options?: RouteQueryOptions) => {
    return storeBranch.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\EmployeeController::storeBranch
* @see app/Http/Controllers/EmployeeController.php:43
* @route '/branches'
*/
storeBranch.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: storeBranch.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\EmployeeController::storeBranch
* @see app/Http/Controllers/EmployeeController.php:43
* @route '/branches'
*/
const storeBranchForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: storeBranch.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\EmployeeController::storeBranch
* @see app/Http/Controllers/EmployeeController.php:43
* @route '/branches'
*/
storeBranchForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: storeBranch.url(options),
    method: 'post',
})

storeBranch.form = storeBranchForm

/**
* @see \App\Http\Controllers\EmployeeController::store
* @see app/Http/Controllers/EmployeeController.php:56
* @route '/employees'
*/
export const store = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

store.definition = {
    methods: ["post"],
    url: '/employees',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\EmployeeController::store
* @see app/Http/Controllers/EmployeeController.php:56
* @route '/employees'
*/
store.url = (options?: RouteQueryOptions) => {
    return store.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\EmployeeController::store
* @see app/Http/Controllers/EmployeeController.php:56
* @route '/employees'
*/
store.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\EmployeeController::store
* @see app/Http/Controllers/EmployeeController.php:56
* @route '/employees'
*/
const storeForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\EmployeeController::store
* @see app/Http/Controllers/EmployeeController.php:56
* @route '/employees'
*/
storeForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

store.form = storeForm

/**
* @see \App\Http\Controllers\EmployeeController::update
* @see app/Http/Controllers/EmployeeController.php:74
* @route '/employees/{employee}'
*/
export const update = (args: { employee: number | { id: number } } | [employee: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: update.url(args, options),
    method: 'put',
})

update.definition = {
    methods: ["put"],
    url: '/employees/{employee}',
} satisfies RouteDefinition<["put"]>

/**
* @see \App\Http\Controllers\EmployeeController::update
* @see app/Http/Controllers/EmployeeController.php:74
* @route '/employees/{employee}'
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
* @see \App\Http\Controllers\EmployeeController::update
* @see app/Http/Controllers/EmployeeController.php:74
* @route '/employees/{employee}'
*/
update.put = (args: { employee: number | { id: number } } | [employee: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: update.url(args, options),
    method: 'put',
})

/**
* @see \App\Http\Controllers\EmployeeController::update
* @see app/Http/Controllers/EmployeeController.php:74
* @route '/employees/{employee}'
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
* @see \App\Http\Controllers\EmployeeController::update
* @see app/Http/Controllers/EmployeeController.php:74
* @route '/employees/{employee}'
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
* @see \App\Http\Controllers\EmployeeController::deactivate
* @see app/Http/Controllers/EmployeeController.php:94
* @route '/employees/{employee}/deactivate'
*/
export const deactivate = (args: { employee: number | { id: number } } | [employee: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: deactivate.url(args, options),
    method: 'post',
})

deactivate.definition = {
    methods: ["post"],
    url: '/employees/{employee}/deactivate',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\EmployeeController::deactivate
* @see app/Http/Controllers/EmployeeController.php:94
* @route '/employees/{employee}/deactivate'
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
* @see \App\Http\Controllers\EmployeeController::deactivate
* @see app/Http/Controllers/EmployeeController.php:94
* @route '/employees/{employee}/deactivate'
*/
deactivate.post = (args: { employee: number | { id: number } } | [employee: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: deactivate.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\EmployeeController::deactivate
* @see app/Http/Controllers/EmployeeController.php:94
* @route '/employees/{employee}/deactivate'
*/
const deactivateForm = (args: { employee: number | { id: number } } | [employee: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: deactivate.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\EmployeeController::deactivate
* @see app/Http/Controllers/EmployeeController.php:94
* @route '/employees/{employee}/deactivate'
*/
deactivateForm.post = (args: { employee: number | { id: number } } | [employee: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: deactivate.url(args, options),
    method: 'post',
})

deactivate.form = deactivateForm

/**
* @see \App\Http\Controllers\EmployeeController::reactivate
* @see app/Http/Controllers/EmployeeController.php:104
* @route '/employees/{employee}/reactivate'
*/
export const reactivate = (args: { employee: number | { id: number } } | [employee: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: reactivate.url(args, options),
    method: 'post',
})

reactivate.definition = {
    methods: ["post"],
    url: '/employees/{employee}/reactivate',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\EmployeeController::reactivate
* @see app/Http/Controllers/EmployeeController.php:104
* @route '/employees/{employee}/reactivate'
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
* @see \App\Http\Controllers\EmployeeController::reactivate
* @see app/Http/Controllers/EmployeeController.php:104
* @route '/employees/{employee}/reactivate'
*/
reactivate.post = (args: { employee: number | { id: number } } | [employee: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: reactivate.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\EmployeeController::reactivate
* @see app/Http/Controllers/EmployeeController.php:104
* @route '/employees/{employee}/reactivate'
*/
const reactivateForm = (args: { employee: number | { id: number } } | [employee: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: reactivate.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\EmployeeController::reactivate
* @see app/Http/Controllers/EmployeeController.php:104
* @route '/employees/{employee}/reactivate'
*/
reactivateForm.post = (args: { employee: number | { id: number } } | [employee: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: reactivate.url(args, options),
    method: 'post',
})

reactivate.form = reactivateForm

/**
* @see \App\Http\Controllers\EmployeeController::cancelInvitation
* @see app/Http/Controllers/EmployeeController.php:114
* @route '/employee-invitations/{invitation}'
*/
export const cancelInvitation = (args: { invitation: number | { id: number } } | [invitation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: cancelInvitation.url(args, options),
    method: 'delete',
})

cancelInvitation.definition = {
    methods: ["delete"],
    url: '/employee-invitations/{invitation}',
} satisfies RouteDefinition<["delete"]>

/**
* @see \App\Http\Controllers\EmployeeController::cancelInvitation
* @see app/Http/Controllers/EmployeeController.php:114
* @route '/employee-invitations/{invitation}'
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
* @see \App\Http\Controllers\EmployeeController::cancelInvitation
* @see app/Http/Controllers/EmployeeController.php:114
* @route '/employee-invitations/{invitation}'
*/
cancelInvitation.delete = (args: { invitation: number | { id: number } } | [invitation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: cancelInvitation.url(args, options),
    method: 'delete',
})

/**
* @see \App\Http\Controllers\EmployeeController::cancelInvitation
* @see app/Http/Controllers/EmployeeController.php:114
* @route '/employee-invitations/{invitation}'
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
* @see \App\Http\Controllers\EmployeeController::cancelInvitation
* @see app/Http/Controllers/EmployeeController.php:114
* @route '/employee-invitations/{invitation}'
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
* @see \App\Http\Controllers\EmployeeController::resendInvitation
* @see app/Http/Controllers/EmployeeController.php:124
* @route '/employee-invitations/{invitation}/resend'
*/
export const resendInvitation = (args: { invitation: number | { id: number } } | [invitation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: resendInvitation.url(args, options),
    method: 'post',
})

resendInvitation.definition = {
    methods: ["post"],
    url: '/employee-invitations/{invitation}/resend',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\EmployeeController::resendInvitation
* @see app/Http/Controllers/EmployeeController.php:124
* @route '/employee-invitations/{invitation}/resend'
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
* @see \App\Http\Controllers\EmployeeController::resendInvitation
* @see app/Http/Controllers/EmployeeController.php:124
* @route '/employee-invitations/{invitation}/resend'
*/
resendInvitation.post = (args: { invitation: number | { id: number } } | [invitation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: resendInvitation.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\EmployeeController::resendInvitation
* @see app/Http/Controllers/EmployeeController.php:124
* @route '/employee-invitations/{invitation}/resend'
*/
const resendInvitationForm = (args: { invitation: number | { id: number } } | [invitation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: resendInvitation.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\EmployeeController::resendInvitation
* @see app/Http/Controllers/EmployeeController.php:124
* @route '/employee-invitations/{invitation}/resend'
*/
resendInvitationForm.post = (args: { invitation: number | { id: number } } | [invitation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: resendInvitation.url(args, options),
    method: 'post',
})

resendInvitation.form = resendInvitationForm

const EmployeeController = { index, storeBusiness, switchBusiness, storeBranch, store, update, deactivate, reactivate, cancelInvitation, resendInvitation }

export default EmployeeController