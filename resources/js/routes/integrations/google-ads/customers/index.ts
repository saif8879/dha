import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\GoogleAdsController::update
* @see app/Http/Controllers/GoogleAdsController.php:151
* @route '/integrations/google-ads/customers/{customer}'
*/
export const update = (args: { customer: number | { id: number } } | [customer: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: update.url(args, options),
    method: 'put',
})

update.definition = {
    methods: ["put"],
    url: '/integrations/google-ads/customers/{customer}',
} satisfies RouteDefinition<["put"]>

/**
* @see \App\Http\Controllers\GoogleAdsController::update
* @see app/Http/Controllers/GoogleAdsController.php:151
* @route '/integrations/google-ads/customers/{customer}'
*/
update.url = (args: { customer: number | { id: number } } | [customer: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { customer: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { customer: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            customer: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        customer: typeof args.customer === 'object'
        ? args.customer.id
        : args.customer,
    }

    return update.definition.url
            .replace('{customer}', parsedArgs.customer.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\GoogleAdsController::update
* @see app/Http/Controllers/GoogleAdsController.php:151
* @route '/integrations/google-ads/customers/{customer}'
*/
update.put = (args: { customer: number | { id: number } } | [customer: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: update.url(args, options),
    method: 'put',
})

/**
* @see \App\Http\Controllers\GoogleAdsController::update
* @see app/Http/Controllers/GoogleAdsController.php:151
* @route '/integrations/google-ads/customers/{customer}'
*/
const updateForm = (args: { customer: number | { id: number } } | [customer: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: update.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\GoogleAdsController::update
* @see app/Http/Controllers/GoogleAdsController.php:151
* @route '/integrations/google-ads/customers/{customer}'
*/
updateForm.put = (args: { customer: number | { id: number } } | [customer: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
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
* @see \App\Http\Controllers\GoogleAdsController::poll
* @see app/Http/Controllers/GoogleAdsController.php:176
* @route '/integrations/google-ads/customers/{customer}/poll'
*/
export const poll = (args: { customer: number | { id: number } } | [customer: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: poll.url(args, options),
    method: 'post',
})

poll.definition = {
    methods: ["post"],
    url: '/integrations/google-ads/customers/{customer}/poll',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\GoogleAdsController::poll
* @see app/Http/Controllers/GoogleAdsController.php:176
* @route '/integrations/google-ads/customers/{customer}/poll'
*/
poll.url = (args: { customer: number | { id: number } } | [customer: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { customer: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { customer: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            customer: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        customer: typeof args.customer === 'object'
        ? args.customer.id
        : args.customer,
    }

    return poll.definition.url
            .replace('{customer}', parsedArgs.customer.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\GoogleAdsController::poll
* @see app/Http/Controllers/GoogleAdsController.php:176
* @route '/integrations/google-ads/customers/{customer}/poll'
*/
poll.post = (args: { customer: number | { id: number } } | [customer: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: poll.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\GoogleAdsController::poll
* @see app/Http/Controllers/GoogleAdsController.php:176
* @route '/integrations/google-ads/customers/{customer}/poll'
*/
const pollForm = (args: { customer: number | { id: number } } | [customer: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: poll.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\GoogleAdsController::poll
* @see app/Http/Controllers/GoogleAdsController.php:176
* @route '/integrations/google-ads/customers/{customer}/poll'
*/
pollForm.post = (args: { customer: number | { id: number } } | [customer: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: poll.url(args, options),
    method: 'post',
})

poll.form = pollForm

const customers = {
    update: Object.assign(update, update),
    poll: Object.assign(poll, poll),
}

export default customers