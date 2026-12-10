import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Api\MobileAccountController::show
* @see app/Http/Controllers/Api/MobileAccountController.php:19
* @route '/api/mobile/account'
*/
export const show = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(options),
    method: 'get',
})

show.definition = {
    methods: ["get","head"],
    url: '/api/mobile/account',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Api\MobileAccountController::show
* @see app/Http/Controllers/Api/MobileAccountController.php:19
* @route '/api/mobile/account'
*/
show.url = (options?: RouteQueryOptions) => {
    return show.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\MobileAccountController::show
* @see app/Http/Controllers/Api/MobileAccountController.php:19
* @route '/api/mobile/account'
*/
show.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\MobileAccountController::show
* @see app/Http/Controllers/Api/MobileAccountController.php:19
* @route '/api/mobile/account'
*/
show.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: show.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Api\MobileAccountController::show
* @see app/Http/Controllers/Api/MobileAccountController.php:19
* @route '/api/mobile/account'
*/
const showForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\MobileAccountController::show
* @see app/Http/Controllers/Api/MobileAccountController.php:19
* @route '/api/mobile/account'
*/
showForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\MobileAccountController::show
* @see app/Http/Controllers/Api/MobileAccountController.php:19
* @route '/api/mobile/account'
*/
showForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

show.form = showForm

/**
* @see \App\Http\Controllers\Api\MobileAccountController::updateProfile
* @see app/Http/Controllers/Api/MobileAccountController.php:37
* @route '/api/mobile/account/profile'
*/
export const updateProfile = (options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: updateProfile.url(options),
    method: 'put',
})

updateProfile.definition = {
    methods: ["put"],
    url: '/api/mobile/account/profile',
} satisfies RouteDefinition<["put"]>

/**
* @see \App\Http\Controllers\Api\MobileAccountController::updateProfile
* @see app/Http/Controllers/Api/MobileAccountController.php:37
* @route '/api/mobile/account/profile'
*/
updateProfile.url = (options?: RouteQueryOptions) => {
    return updateProfile.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\MobileAccountController::updateProfile
* @see app/Http/Controllers/Api/MobileAccountController.php:37
* @route '/api/mobile/account/profile'
*/
updateProfile.put = (options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: updateProfile.url(options),
    method: 'put',
})

/**
* @see \App\Http\Controllers\Api\MobileAccountController::updateProfile
* @see app/Http/Controllers/Api/MobileAccountController.php:37
* @route '/api/mobile/account/profile'
*/
const updateProfileForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: updateProfile.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\MobileAccountController::updateProfile
* @see app/Http/Controllers/Api/MobileAccountController.php:37
* @route '/api/mobile/account/profile'
*/
updateProfileForm.put = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: updateProfile.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

updateProfile.form = updateProfileForm

/**
* @see \App\Http\Controllers\Api\MobileAccountController::updatePassword
* @see app/Http/Controllers/Api/MobileAccountController.php:66
* @route '/api/mobile/account/password'
*/
export const updatePassword = (options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: updatePassword.url(options),
    method: 'put',
})

updatePassword.definition = {
    methods: ["put"],
    url: '/api/mobile/account/password',
} satisfies RouteDefinition<["put"]>

/**
* @see \App\Http\Controllers\Api\MobileAccountController::updatePassword
* @see app/Http/Controllers/Api/MobileAccountController.php:66
* @route '/api/mobile/account/password'
*/
updatePassword.url = (options?: RouteQueryOptions) => {
    return updatePassword.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\MobileAccountController::updatePassword
* @see app/Http/Controllers/Api/MobileAccountController.php:66
* @route '/api/mobile/account/password'
*/
updatePassword.put = (options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: updatePassword.url(options),
    method: 'put',
})

/**
* @see \App\Http\Controllers\Api\MobileAccountController::updatePassword
* @see app/Http/Controllers/Api/MobileAccountController.php:66
* @route '/api/mobile/account/password'
*/
const updatePasswordForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: updatePassword.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\MobileAccountController::updatePassword
* @see app/Http/Controllers/Api/MobileAccountController.php:66
* @route '/api/mobile/account/password'
*/
updatePasswordForm.put = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: updatePassword.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

updatePassword.form = updatePasswordForm

/**
* @see \App\Http\Controllers\Api\MobileAccountController::destroy
* @see app/Http/Controllers/Api/MobileAccountController.php:85
* @route '/api/mobile/account'
*/
export const destroy = (options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy.url(options),
    method: 'delete',
})

destroy.definition = {
    methods: ["delete"],
    url: '/api/mobile/account',
} satisfies RouteDefinition<["delete"]>

/**
* @see \App\Http\Controllers\Api\MobileAccountController::destroy
* @see app/Http/Controllers/Api/MobileAccountController.php:85
* @route '/api/mobile/account'
*/
destroy.url = (options?: RouteQueryOptions) => {
    return destroy.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\MobileAccountController::destroy
* @see app/Http/Controllers/Api/MobileAccountController.php:85
* @route '/api/mobile/account'
*/
destroy.delete = (options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy.url(options),
    method: 'delete',
})

/**
* @see \App\Http\Controllers\Api\MobileAccountController::destroy
* @see app/Http/Controllers/Api/MobileAccountController.php:85
* @route '/api/mobile/account'
*/
const destroyForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroy.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\MobileAccountController::destroy
* @see app/Http/Controllers/Api/MobileAccountController.php:85
* @route '/api/mobile/account'
*/
destroyForm.delete = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroy.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

destroy.form = destroyForm

/**
* @see \App\Http\Controllers\Api\MobileAccountController::enableTwoFactor
* @see app/Http/Controllers/Api/MobileAccountController.php:98
* @route '/api/mobile/account/two-factor/enable'
*/
export const enableTwoFactor = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: enableTwoFactor.url(options),
    method: 'post',
})

enableTwoFactor.definition = {
    methods: ["post"],
    url: '/api/mobile/account/two-factor/enable',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\MobileAccountController::enableTwoFactor
* @see app/Http/Controllers/Api/MobileAccountController.php:98
* @route '/api/mobile/account/two-factor/enable'
*/
enableTwoFactor.url = (options?: RouteQueryOptions) => {
    return enableTwoFactor.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\MobileAccountController::enableTwoFactor
* @see app/Http/Controllers/Api/MobileAccountController.php:98
* @route '/api/mobile/account/two-factor/enable'
*/
enableTwoFactor.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: enableTwoFactor.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\MobileAccountController::enableTwoFactor
* @see app/Http/Controllers/Api/MobileAccountController.php:98
* @route '/api/mobile/account/two-factor/enable'
*/
const enableTwoFactorForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: enableTwoFactor.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\MobileAccountController::enableTwoFactor
* @see app/Http/Controllers/Api/MobileAccountController.php:98
* @route '/api/mobile/account/two-factor/enable'
*/
enableTwoFactorForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: enableTwoFactor.url(options),
    method: 'post',
})

enableTwoFactor.form = enableTwoFactorForm

/**
* @see \App\Http\Controllers\Api\MobileAccountController::confirmTwoFactor
* @see app/Http/Controllers/Api/MobileAccountController.php:113
* @route '/api/mobile/account/two-factor/confirm'
*/
export const confirmTwoFactor = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: confirmTwoFactor.url(options),
    method: 'post',
})

confirmTwoFactor.definition = {
    methods: ["post"],
    url: '/api/mobile/account/two-factor/confirm',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\MobileAccountController::confirmTwoFactor
* @see app/Http/Controllers/Api/MobileAccountController.php:113
* @route '/api/mobile/account/two-factor/confirm'
*/
confirmTwoFactor.url = (options?: RouteQueryOptions) => {
    return confirmTwoFactor.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\MobileAccountController::confirmTwoFactor
* @see app/Http/Controllers/Api/MobileAccountController.php:113
* @route '/api/mobile/account/two-factor/confirm'
*/
confirmTwoFactor.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: confirmTwoFactor.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\MobileAccountController::confirmTwoFactor
* @see app/Http/Controllers/Api/MobileAccountController.php:113
* @route '/api/mobile/account/two-factor/confirm'
*/
const confirmTwoFactorForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: confirmTwoFactor.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\MobileAccountController::confirmTwoFactor
* @see app/Http/Controllers/Api/MobileAccountController.php:113
* @route '/api/mobile/account/two-factor/confirm'
*/
confirmTwoFactorForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: confirmTwoFactor.url(options),
    method: 'post',
})

confirmTwoFactor.form = confirmTwoFactorForm

/**
* @see \App\Http\Controllers\Api\MobileAccountController::disableTwoFactor
* @see app/Http/Controllers/Api/MobileAccountController.php:126
* @route '/api/mobile/account/two-factor'
*/
export const disableTwoFactor = (options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: disableTwoFactor.url(options),
    method: 'delete',
})

disableTwoFactor.definition = {
    methods: ["delete"],
    url: '/api/mobile/account/two-factor',
} satisfies RouteDefinition<["delete"]>

/**
* @see \App\Http\Controllers\Api\MobileAccountController::disableTwoFactor
* @see app/Http/Controllers/Api/MobileAccountController.php:126
* @route '/api/mobile/account/two-factor'
*/
disableTwoFactor.url = (options?: RouteQueryOptions) => {
    return disableTwoFactor.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\MobileAccountController::disableTwoFactor
* @see app/Http/Controllers/Api/MobileAccountController.php:126
* @route '/api/mobile/account/two-factor'
*/
disableTwoFactor.delete = (options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: disableTwoFactor.url(options),
    method: 'delete',
})

/**
* @see \App\Http\Controllers\Api\MobileAccountController::disableTwoFactor
* @see app/Http/Controllers/Api/MobileAccountController.php:126
* @route '/api/mobile/account/two-factor'
*/
const disableTwoFactorForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: disableTwoFactor.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\MobileAccountController::disableTwoFactor
* @see app/Http/Controllers/Api/MobileAccountController.php:126
* @route '/api/mobile/account/two-factor'
*/
disableTwoFactorForm.delete = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: disableTwoFactor.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

disableTwoFactor.form = disableTwoFactorForm

/**
* @see \App\Http\Controllers\Api\MobileAccountController::recoveryCodes
* @see app/Http/Controllers/Api/MobileAccountController.php:136
* @route '/api/mobile/account/two-factor/recovery-codes'
*/
export const recoveryCodes = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: recoveryCodes.url(options),
    method: 'post',
})

recoveryCodes.definition = {
    methods: ["post"],
    url: '/api/mobile/account/two-factor/recovery-codes',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\MobileAccountController::recoveryCodes
* @see app/Http/Controllers/Api/MobileAccountController.php:136
* @route '/api/mobile/account/two-factor/recovery-codes'
*/
recoveryCodes.url = (options?: RouteQueryOptions) => {
    return recoveryCodes.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\MobileAccountController::recoveryCodes
* @see app/Http/Controllers/Api/MobileAccountController.php:136
* @route '/api/mobile/account/two-factor/recovery-codes'
*/
recoveryCodes.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: recoveryCodes.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\MobileAccountController::recoveryCodes
* @see app/Http/Controllers/Api/MobileAccountController.php:136
* @route '/api/mobile/account/two-factor/recovery-codes'
*/
const recoveryCodesForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: recoveryCodes.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\MobileAccountController::recoveryCodes
* @see app/Http/Controllers/Api/MobileAccountController.php:136
* @route '/api/mobile/account/two-factor/recovery-codes'
*/
recoveryCodesForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: recoveryCodes.url(options),
    method: 'post',
})

recoveryCodes.form = recoveryCodesForm

const MobileAccountController = { show, updateProfile, updatePassword, destroy, enableTwoFactor, confirmTwoFactor, disableTwoFactor, recoveryCodes }

export default MobileAccountController