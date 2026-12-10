import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../wayfinder'
import loginDf2c2a from './login'
import register702019 from './register'
import withdrawalsD50b04 from './withdrawals'
import paymentSettings3ef9dc from './payment-settings'
/**
* @see \App\Http\Controllers\InfluencerAuthController::login
* @see app/Http/Controllers/InfluencerAuthController.php:17
* @route '/influencer/login'
*/
export const login = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: login.url(options),
    method: 'get',
})

login.definition = {
    methods: ["get","head"],
    url: '/influencer/login',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\InfluencerAuthController::login
* @see app/Http/Controllers/InfluencerAuthController.php:17
* @route '/influencer/login'
*/
login.url = (options?: RouteQueryOptions) => {
    return login.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\InfluencerAuthController::login
* @see app/Http/Controllers/InfluencerAuthController.php:17
* @route '/influencer/login'
*/
login.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: login.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\InfluencerAuthController::login
* @see app/Http/Controllers/InfluencerAuthController.php:17
* @route '/influencer/login'
*/
login.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: login.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\InfluencerAuthController::login
* @see app/Http/Controllers/InfluencerAuthController.php:17
* @route '/influencer/login'
*/
const loginForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: login.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\InfluencerAuthController::login
* @see app/Http/Controllers/InfluencerAuthController.php:17
* @route '/influencer/login'
*/
loginForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: login.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\InfluencerAuthController::login
* @see app/Http/Controllers/InfluencerAuthController.php:17
* @route '/influencer/login'
*/
loginForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: login.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

login.form = loginForm

/**
* @see \App\Http\Controllers\InfluencerAuthController::register
* @see app/Http/Controllers/InfluencerAuthController.php:27
* @route '/influencer/register'
*/
export const register = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: register.url(options),
    method: 'get',
})

register.definition = {
    methods: ["get","head"],
    url: '/influencer/register',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\InfluencerAuthController::register
* @see app/Http/Controllers/InfluencerAuthController.php:27
* @route '/influencer/register'
*/
register.url = (options?: RouteQueryOptions) => {
    return register.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\InfluencerAuthController::register
* @see app/Http/Controllers/InfluencerAuthController.php:27
* @route '/influencer/register'
*/
register.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: register.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\InfluencerAuthController::register
* @see app/Http/Controllers/InfluencerAuthController.php:27
* @route '/influencer/register'
*/
register.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: register.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\InfluencerAuthController::register
* @see app/Http/Controllers/InfluencerAuthController.php:27
* @route '/influencer/register'
*/
const registerForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: register.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\InfluencerAuthController::register
* @see app/Http/Controllers/InfluencerAuthController.php:27
* @route '/influencer/register'
*/
registerForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: register.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\InfluencerAuthController::register
* @see app/Http/Controllers/InfluencerAuthController.php:27
* @route '/influencer/register'
*/
registerForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: register.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

register.form = registerForm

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

const influencer = {
    login: Object.assign(login, loginDf2c2a),
    register: Object.assign(register, register702019),
    dashboard: Object.assign(dashboard, dashboard),
    referrals: Object.assign(referrals, referrals),
    history: Object.assign(history, history),
    withdrawals: Object.assign(withdrawals, withdrawalsD50b04),
    paymentSettings: Object.assign(paymentSettings, paymentSettings3ef9dc),
}

export default influencer