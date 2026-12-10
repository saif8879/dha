import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\CustomerDetailController::__invoke
* @see app/Http/Controllers/CustomerDetailController.php:18
* @route '/customers/{conversation}'
*/
const CustomerDetailController = (args: { conversation: number | { id: number } } | [conversation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: CustomerDetailController.url(args, options),
    method: 'get',
})

CustomerDetailController.definition = {
    methods: ["get","head"],
    url: '/customers/{conversation}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\CustomerDetailController::__invoke
* @see app/Http/Controllers/CustomerDetailController.php:18
* @route '/customers/{conversation}'
*/
CustomerDetailController.url = (args: { conversation: number | { id: number } } | [conversation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { conversation: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { conversation: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            conversation: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        conversation: typeof args.conversation === 'object'
        ? args.conversation.id
        : args.conversation,
    }

    return CustomerDetailController.definition.url
            .replace('{conversation}', parsedArgs.conversation.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\CustomerDetailController::__invoke
* @see app/Http/Controllers/CustomerDetailController.php:18
* @route '/customers/{conversation}'
*/
CustomerDetailController.get = (args: { conversation: number | { id: number } } | [conversation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: CustomerDetailController.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\CustomerDetailController::__invoke
* @see app/Http/Controllers/CustomerDetailController.php:18
* @route '/customers/{conversation}'
*/
CustomerDetailController.head = (args: { conversation: number | { id: number } } | [conversation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: CustomerDetailController.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\CustomerDetailController::__invoke
* @see app/Http/Controllers/CustomerDetailController.php:18
* @route '/customers/{conversation}'
*/
const CustomerDetailControllerForm = (args: { conversation: number | { id: number } } | [conversation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: CustomerDetailController.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\CustomerDetailController::__invoke
* @see app/Http/Controllers/CustomerDetailController.php:18
* @route '/customers/{conversation}'
*/
CustomerDetailControllerForm.get = (args: { conversation: number | { id: number } } | [conversation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: CustomerDetailController.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\CustomerDetailController::__invoke
* @see app/Http/Controllers/CustomerDetailController.php:18
* @route '/customers/{conversation}'
*/
CustomerDetailControllerForm.head = (args: { conversation: number | { id: number } } | [conversation: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: CustomerDetailController.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

CustomerDetailController.form = CustomerDetailControllerForm

export default CustomerDetailController