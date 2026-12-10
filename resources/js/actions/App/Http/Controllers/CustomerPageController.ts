import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\CustomerPageController::__invoke
* @see app/Http/Controllers/CustomerPageController.php:19
* @route '/customers'
*/
const CustomerPageController = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: CustomerPageController.url(options),
    method: 'get',
})

CustomerPageController.definition = {
    methods: ["get","head"],
    url: '/customers',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\CustomerPageController::__invoke
* @see app/Http/Controllers/CustomerPageController.php:19
* @route '/customers'
*/
CustomerPageController.url = (options?: RouteQueryOptions) => {
    return CustomerPageController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\CustomerPageController::__invoke
* @see app/Http/Controllers/CustomerPageController.php:19
* @route '/customers'
*/
CustomerPageController.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: CustomerPageController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\CustomerPageController::__invoke
* @see app/Http/Controllers/CustomerPageController.php:19
* @route '/customers'
*/
CustomerPageController.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: CustomerPageController.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\CustomerPageController::__invoke
* @see app/Http/Controllers/CustomerPageController.php:19
* @route '/customers'
*/
const CustomerPageControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: CustomerPageController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\CustomerPageController::__invoke
* @see app/Http/Controllers/CustomerPageController.php:19
* @route '/customers'
*/
CustomerPageControllerForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: CustomerPageController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\CustomerPageController::__invoke
* @see app/Http/Controllers/CustomerPageController.php:19
* @route '/customers'
*/
CustomerPageControllerForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: CustomerPageController.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

CustomerPageController.form = CustomerPageControllerForm

/**
* @see \App\Http\Controllers\CustomerPageController::toggleBlock
* @see app/Http/Controllers/CustomerPageController.php:110
* @route '/customers/{customer}/block'
*/
export const toggleBlock = (args: { customer: number | { id: number } } | [customer: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: toggleBlock.url(args, options),
    method: 'post',
})

toggleBlock.definition = {
    methods: ["post"],
    url: '/customers/{customer}/block',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\CustomerPageController::toggleBlock
* @see app/Http/Controllers/CustomerPageController.php:110
* @route '/customers/{customer}/block'
*/
toggleBlock.url = (args: { customer: number | { id: number } } | [customer: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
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

    return toggleBlock.definition.url
            .replace('{customer}', parsedArgs.customer.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\CustomerPageController::toggleBlock
* @see app/Http/Controllers/CustomerPageController.php:110
* @route '/customers/{customer}/block'
*/
toggleBlock.post = (args: { customer: number | { id: number } } | [customer: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: toggleBlock.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\CustomerPageController::toggleBlock
* @see app/Http/Controllers/CustomerPageController.php:110
* @route '/customers/{customer}/block'
*/
const toggleBlockForm = (args: { customer: number | { id: number } } | [customer: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: toggleBlock.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\CustomerPageController::toggleBlock
* @see app/Http/Controllers/CustomerPageController.php:110
* @route '/customers/{customer}/block'
*/
toggleBlockForm.post = (args: { customer: number | { id: number } } | [customer: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: toggleBlock.url(args, options),
    method: 'post',
})

toggleBlock.form = toggleBlockForm

CustomerPageController.toggleBlock = toggleBlock

export default CustomerPageController