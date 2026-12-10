import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\InfluencerPortalController::dashboard
* @see app/Http/Controllers/InfluencerPortalController.php:18
* @route '/influencer/dashboard'
*/
export const dashboard = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: dashboard.url(options),
    method: 'get',
})

dashboard.definition = {
    methods: ["get","head"],
    url: '/influencer/dashboard',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\InfluencerPortalController::dashboard
* @see app/Http/Controllers/InfluencerPortalController.php:18
* @route '/influencer/dashboard'
*/
dashboard.url = (options?: RouteQueryOptions) => {
    return dashboard.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\InfluencerPortalController::dashboard
* @see app/Http/Controllers/InfluencerPortalController.php:18
* @route '/influencer/dashboard'
*/
dashboard.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: dashboard.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\InfluencerPortalController::dashboard
* @see app/Http/Controllers/InfluencerPortalController.php:18
* @route '/influencer/dashboard'
*/
dashboard.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: dashboard.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\InfluencerPortalController::dashboard
* @see app/Http/Controllers/InfluencerPortalController.php:18
* @route '/influencer/dashboard'
*/
const dashboardForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: dashboard.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\InfluencerPortalController::dashboard
* @see app/Http/Controllers/InfluencerPortalController.php:18
* @route '/influencer/dashboard'
*/
dashboardForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: dashboard.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\InfluencerPortalController::dashboard
* @see app/Http/Controllers/InfluencerPortalController.php:18
* @route '/influencer/dashboard'
*/
dashboardForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: dashboard.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

dashboard.form = dashboardForm

/**
* @see \App\Http\Controllers\InfluencerPortalController::referrals
* @see app/Http/Controllers/InfluencerPortalController.php:32
* @route '/influencer/referrals'
*/
export const referrals = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: referrals.url(options),
    method: 'get',
})

referrals.definition = {
    methods: ["get","head"],
    url: '/influencer/referrals',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\InfluencerPortalController::referrals
* @see app/Http/Controllers/InfluencerPortalController.php:32
* @route '/influencer/referrals'
*/
referrals.url = (options?: RouteQueryOptions) => {
    return referrals.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\InfluencerPortalController::referrals
* @see app/Http/Controllers/InfluencerPortalController.php:32
* @route '/influencer/referrals'
*/
referrals.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: referrals.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\InfluencerPortalController::referrals
* @see app/Http/Controllers/InfluencerPortalController.php:32
* @route '/influencer/referrals'
*/
referrals.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: referrals.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\InfluencerPortalController::referrals
* @see app/Http/Controllers/InfluencerPortalController.php:32
* @route '/influencer/referrals'
*/
const referralsForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: referrals.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\InfluencerPortalController::referrals
* @see app/Http/Controllers/InfluencerPortalController.php:32
* @route '/influencer/referrals'
*/
referralsForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: referrals.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\InfluencerPortalController::referrals
* @see app/Http/Controllers/InfluencerPortalController.php:32
* @route '/influencer/referrals'
*/
referralsForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: referrals.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

referrals.form = referralsForm

/**
* @see \App\Http\Controllers\InfluencerPortalController::history
* @see app/Http/Controllers/InfluencerPortalController.php:47
* @route '/influencer/history'
*/
export const history = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: history.url(options),
    method: 'get',
})

history.definition = {
    methods: ["get","head"],
    url: '/influencer/history',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\InfluencerPortalController::history
* @see app/Http/Controllers/InfluencerPortalController.php:47
* @route '/influencer/history'
*/
history.url = (options?: RouteQueryOptions) => {
    return history.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\InfluencerPortalController::history
* @see app/Http/Controllers/InfluencerPortalController.php:47
* @route '/influencer/history'
*/
history.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: history.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\InfluencerPortalController::history
* @see app/Http/Controllers/InfluencerPortalController.php:47
* @route '/influencer/history'
*/
history.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: history.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\InfluencerPortalController::history
* @see app/Http/Controllers/InfluencerPortalController.php:47
* @route '/influencer/history'
*/
const historyForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: history.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\InfluencerPortalController::history
* @see app/Http/Controllers/InfluencerPortalController.php:47
* @route '/influencer/history'
*/
historyForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: history.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\InfluencerPortalController::history
* @see app/Http/Controllers/InfluencerPortalController.php:47
* @route '/influencer/history'
*/
historyForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: history.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

history.form = historyForm

/**
* @see \App\Http\Controllers\InfluencerPortalController::withdrawals
* @see app/Http/Controllers/InfluencerPortalController.php:57
* @route '/influencer/withdrawals'
*/
export const withdrawals = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: withdrawals.url(options),
    method: 'get',
})

withdrawals.definition = {
    methods: ["get","head"],
    url: '/influencer/withdrawals',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\InfluencerPortalController::withdrawals
* @see app/Http/Controllers/InfluencerPortalController.php:57
* @route '/influencer/withdrawals'
*/
withdrawals.url = (options?: RouteQueryOptions) => {
    return withdrawals.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\InfluencerPortalController::withdrawals
* @see app/Http/Controllers/InfluencerPortalController.php:57
* @route '/influencer/withdrawals'
*/
withdrawals.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: withdrawals.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\InfluencerPortalController::withdrawals
* @see app/Http/Controllers/InfluencerPortalController.php:57
* @route '/influencer/withdrawals'
*/
withdrawals.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: withdrawals.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\InfluencerPortalController::withdrawals
* @see app/Http/Controllers/InfluencerPortalController.php:57
* @route '/influencer/withdrawals'
*/
const withdrawalsForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: withdrawals.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\InfluencerPortalController::withdrawals
* @see app/Http/Controllers/InfluencerPortalController.php:57
* @route '/influencer/withdrawals'
*/
withdrawalsForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: withdrawals.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\InfluencerPortalController::withdrawals
* @see app/Http/Controllers/InfluencerPortalController.php:57
* @route '/influencer/withdrawals'
*/
withdrawalsForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: withdrawals.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

withdrawals.form = withdrawalsForm

/**
* @see \App\Http\Controllers\InfluencerPortalController::requestWithdrawal
* @see app/Http/Controllers/InfluencerPortalController.php:70
* @route '/influencer/withdrawals'
*/
export const requestWithdrawal = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: requestWithdrawal.url(options),
    method: 'post',
})

requestWithdrawal.definition = {
    methods: ["post"],
    url: '/influencer/withdrawals',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\InfluencerPortalController::requestWithdrawal
* @see app/Http/Controllers/InfluencerPortalController.php:70
* @route '/influencer/withdrawals'
*/
requestWithdrawal.url = (options?: RouteQueryOptions) => {
    return requestWithdrawal.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\InfluencerPortalController::requestWithdrawal
* @see app/Http/Controllers/InfluencerPortalController.php:70
* @route '/influencer/withdrawals'
*/
requestWithdrawal.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: requestWithdrawal.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\InfluencerPortalController::requestWithdrawal
* @see app/Http/Controllers/InfluencerPortalController.php:70
* @route '/influencer/withdrawals'
*/
const requestWithdrawalForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: requestWithdrawal.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\InfluencerPortalController::requestWithdrawal
* @see app/Http/Controllers/InfluencerPortalController.php:70
* @route '/influencer/withdrawals'
*/
requestWithdrawalForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: requestWithdrawal.url(options),
    method: 'post',
})

requestWithdrawal.form = requestWithdrawalForm

/**
* @see \App\Http\Controllers\InfluencerPortalController::paymentSettings
* @see app/Http/Controllers/InfluencerPortalController.php:79
* @route '/influencer/payment-settings'
*/
export const paymentSettings = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: paymentSettings.url(options),
    method: 'get',
})

paymentSettings.definition = {
    methods: ["get","head"],
    url: '/influencer/payment-settings',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\InfluencerPortalController::paymentSettings
* @see app/Http/Controllers/InfluencerPortalController.php:79
* @route '/influencer/payment-settings'
*/
paymentSettings.url = (options?: RouteQueryOptions) => {
    return paymentSettings.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\InfluencerPortalController::paymentSettings
* @see app/Http/Controllers/InfluencerPortalController.php:79
* @route '/influencer/payment-settings'
*/
paymentSettings.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: paymentSettings.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\InfluencerPortalController::paymentSettings
* @see app/Http/Controllers/InfluencerPortalController.php:79
* @route '/influencer/payment-settings'
*/
paymentSettings.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: paymentSettings.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\InfluencerPortalController::paymentSettings
* @see app/Http/Controllers/InfluencerPortalController.php:79
* @route '/influencer/payment-settings'
*/
const paymentSettingsForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: paymentSettings.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\InfluencerPortalController::paymentSettings
* @see app/Http/Controllers/InfluencerPortalController.php:79
* @route '/influencer/payment-settings'
*/
paymentSettingsForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: paymentSettings.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\InfluencerPortalController::paymentSettings
* @see app/Http/Controllers/InfluencerPortalController.php:79
* @route '/influencer/payment-settings'
*/
paymentSettingsForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: paymentSettings.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

paymentSettings.form = paymentSettingsForm

/**
* @see \App\Http\Controllers\InfluencerPortalController::storePaymentMethod
* @see app/Http/Controllers/InfluencerPortalController.php:89
* @route '/influencer/payment-settings'
*/
export const storePaymentMethod = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: storePaymentMethod.url(options),
    method: 'post',
})

storePaymentMethod.definition = {
    methods: ["post"],
    url: '/influencer/payment-settings',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\InfluencerPortalController::storePaymentMethod
* @see app/Http/Controllers/InfluencerPortalController.php:89
* @route '/influencer/payment-settings'
*/
storePaymentMethod.url = (options?: RouteQueryOptions) => {
    return storePaymentMethod.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\InfluencerPortalController::storePaymentMethod
* @see app/Http/Controllers/InfluencerPortalController.php:89
* @route '/influencer/payment-settings'
*/
storePaymentMethod.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: storePaymentMethod.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\InfluencerPortalController::storePaymentMethod
* @see app/Http/Controllers/InfluencerPortalController.php:89
* @route '/influencer/payment-settings'
*/
const storePaymentMethodForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: storePaymentMethod.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\InfluencerPortalController::storePaymentMethod
* @see app/Http/Controllers/InfluencerPortalController.php:89
* @route '/influencer/payment-settings'
*/
storePaymentMethodForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: storePaymentMethod.url(options),
    method: 'post',
})

storePaymentMethod.form = storePaymentMethodForm

/**
* @see \App\Http\Controllers\InfluencerPortalController::primaryPaymentMethod
* @see app/Http/Controllers/InfluencerPortalController.php:130
* @route '/influencer/payment-settings/{method}/primary'
*/
export const primaryPaymentMethod = (args: { method: number | { id: number } } | [method: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: primaryPaymentMethod.url(args, options),
    method: 'patch',
})

primaryPaymentMethod.definition = {
    methods: ["patch"],
    url: '/influencer/payment-settings/{method}/primary',
} satisfies RouteDefinition<["patch"]>

/**
* @see \App\Http\Controllers\InfluencerPortalController::primaryPaymentMethod
* @see app/Http/Controllers/InfluencerPortalController.php:130
* @route '/influencer/payment-settings/{method}/primary'
*/
primaryPaymentMethod.url = (args: { method: number | { id: number } } | [method: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { method: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { method: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            method: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        method: typeof args.method === 'object'
        ? args.method.id
        : args.method,
    }

    return primaryPaymentMethod.definition.url
            .replace('{method}', parsedArgs.method.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\InfluencerPortalController::primaryPaymentMethod
* @see app/Http/Controllers/InfluencerPortalController.php:130
* @route '/influencer/payment-settings/{method}/primary'
*/
primaryPaymentMethod.patch = (args: { method: number | { id: number } } | [method: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: primaryPaymentMethod.url(args, options),
    method: 'patch',
})

/**
* @see \App\Http\Controllers\InfluencerPortalController::primaryPaymentMethod
* @see app/Http/Controllers/InfluencerPortalController.php:130
* @route '/influencer/payment-settings/{method}/primary'
*/
const primaryPaymentMethodForm = (args: { method: number | { id: number } } | [method: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: primaryPaymentMethod.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PATCH',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\InfluencerPortalController::primaryPaymentMethod
* @see app/Http/Controllers/InfluencerPortalController.php:130
* @route '/influencer/payment-settings/{method}/primary'
*/
primaryPaymentMethodForm.patch = (args: { method: number | { id: number } } | [method: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: primaryPaymentMethod.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PATCH',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

primaryPaymentMethod.form = primaryPaymentMethodForm

/**
* @see \App\Http\Controllers\InfluencerPortalController::destroyPaymentMethod
* @see app/Http/Controllers/InfluencerPortalController.php:142
* @route '/influencer/payment-settings/{method}'
*/
export const destroyPaymentMethod = (args: { method: number | { id: number } } | [method: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroyPaymentMethod.url(args, options),
    method: 'delete',
})

destroyPaymentMethod.definition = {
    methods: ["delete"],
    url: '/influencer/payment-settings/{method}',
} satisfies RouteDefinition<["delete"]>

/**
* @see \App\Http\Controllers\InfluencerPortalController::destroyPaymentMethod
* @see app/Http/Controllers/InfluencerPortalController.php:142
* @route '/influencer/payment-settings/{method}'
*/
destroyPaymentMethod.url = (args: { method: number | { id: number } } | [method: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { method: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { method: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            method: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        method: typeof args.method === 'object'
        ? args.method.id
        : args.method,
    }

    return destroyPaymentMethod.definition.url
            .replace('{method}', parsedArgs.method.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\InfluencerPortalController::destroyPaymentMethod
* @see app/Http/Controllers/InfluencerPortalController.php:142
* @route '/influencer/payment-settings/{method}'
*/
destroyPaymentMethod.delete = (args: { method: number | { id: number } } | [method: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroyPaymentMethod.url(args, options),
    method: 'delete',
})

/**
* @see \App\Http\Controllers\InfluencerPortalController::destroyPaymentMethod
* @see app/Http/Controllers/InfluencerPortalController.php:142
* @route '/influencer/payment-settings/{method}'
*/
const destroyPaymentMethodForm = (args: { method: number | { id: number } } | [method: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroyPaymentMethod.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\InfluencerPortalController::destroyPaymentMethod
* @see app/Http/Controllers/InfluencerPortalController.php:142
* @route '/influencer/payment-settings/{method}'
*/
destroyPaymentMethodForm.delete = (args: { method: number | { id: number } } | [method: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroyPaymentMethod.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

destroyPaymentMethod.form = destroyPaymentMethodForm

const InfluencerPortalController = { dashboard, referrals, history, withdrawals, requestWithdrawal, paymentSettings, storePaymentMethod, primaryPaymentMethod, destroyPaymentMethod }

export default InfluencerPortalController