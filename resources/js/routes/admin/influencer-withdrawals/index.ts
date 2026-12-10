import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../wayfinder'
/**
* @see \App\Http\Controllers\Admin\InfluencerWithdrawalController::index
* @see app/Http/Controllers/Admin/InfluencerWithdrawalController.php:16
* @route '/admin/influencer-withdrawals'
*/
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/admin/influencer-withdrawals',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Admin\InfluencerWithdrawalController::index
* @see app/Http/Controllers/Admin/InfluencerWithdrawalController.php:16
* @route '/admin/influencer-withdrawals'
*/
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\InfluencerWithdrawalController::index
* @see app/Http/Controllers/Admin/InfluencerWithdrawalController.php:16
* @route '/admin/influencer-withdrawals'
*/
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\InfluencerWithdrawalController::index
* @see app/Http/Controllers/Admin/InfluencerWithdrawalController.php:16
* @route '/admin/influencer-withdrawals'
*/
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Admin\InfluencerWithdrawalController::index
* @see app/Http/Controllers/Admin/InfluencerWithdrawalController.php:16
* @route '/admin/influencer-withdrawals'
*/
const indexForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\InfluencerWithdrawalController::index
* @see app/Http/Controllers/Admin/InfluencerWithdrawalController.php:16
* @route '/admin/influencer-withdrawals'
*/
indexForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\InfluencerWithdrawalController::index
* @see app/Http/Controllers/Admin/InfluencerWithdrawalController.php:16
* @route '/admin/influencer-withdrawals'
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
* @see \App\Http\Controllers\Admin\InfluencerWithdrawalController::update
* @see app/Http/Controllers/Admin/InfluencerWithdrawalController.php:34
* @route '/admin/influencer-withdrawals/{withdrawal}'
*/
export const update = (args: { withdrawal: number | { id: number } } | [withdrawal: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: update.url(args, options),
    method: 'patch',
})

update.definition = {
    methods: ["patch"],
    url: '/admin/influencer-withdrawals/{withdrawal}',
} satisfies RouteDefinition<["patch"]>

/**
* @see \App\Http\Controllers\Admin\InfluencerWithdrawalController::update
* @see app/Http/Controllers/Admin/InfluencerWithdrawalController.php:34
* @route '/admin/influencer-withdrawals/{withdrawal}'
*/
update.url = (args: { withdrawal: number | { id: number } } | [withdrawal: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { withdrawal: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { withdrawal: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            withdrawal: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        withdrawal: typeof args.withdrawal === 'object'
        ? args.withdrawal.id
        : args.withdrawal,
    }

    return update.definition.url
            .replace('{withdrawal}', parsedArgs.withdrawal.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\InfluencerWithdrawalController::update
* @see app/Http/Controllers/Admin/InfluencerWithdrawalController.php:34
* @route '/admin/influencer-withdrawals/{withdrawal}'
*/
update.patch = (args: { withdrawal: number | { id: number } } | [withdrawal: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: update.url(args, options),
    method: 'patch',
})

/**
* @see \App\Http\Controllers\Admin\InfluencerWithdrawalController::update
* @see app/Http/Controllers/Admin/InfluencerWithdrawalController.php:34
* @route '/admin/influencer-withdrawals/{withdrawal}'
*/
const updateForm = (args: { withdrawal: number | { id: number } } | [withdrawal: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: update.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PATCH',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\InfluencerWithdrawalController::update
* @see app/Http/Controllers/Admin/InfluencerWithdrawalController.php:34
* @route '/admin/influencer-withdrawals/{withdrawal}'
*/
updateForm.patch = (args: { withdrawal: number | { id: number } } | [withdrawal: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: update.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PATCH',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

update.form = updateForm

const influencerWithdrawals = {
    index: Object.assign(index, index),
    update: Object.assign(update, update),
}

export default influencerWithdrawals