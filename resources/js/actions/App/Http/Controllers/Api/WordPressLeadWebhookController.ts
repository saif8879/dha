import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Api\WordPressLeadWebhookController::__invoke
* @see app/Http/Controllers/Api/WordPressLeadWebhookController.php:14
* @route '/api/webhooks/wordpress/{connection}'
*/
const WordPressLeadWebhookController = (args: { connection: string | { public_id: string } } | [connection: string | { public_id: string } ] | string | { public_id: string }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: WordPressLeadWebhookController.url(args, options),
    method: 'post',
})

WordPressLeadWebhookController.definition = {
    methods: ["post"],
    url: '/api/webhooks/wordpress/{connection}',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\WordPressLeadWebhookController::__invoke
* @see app/Http/Controllers/Api/WordPressLeadWebhookController.php:14
* @route '/api/webhooks/wordpress/{connection}'
*/
WordPressLeadWebhookController.url = (args: { connection: string | { public_id: string } } | [connection: string | { public_id: string } ] | string | { public_id: string }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { connection: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'public_id' in args) {
        args = { connection: args.public_id }
    }

    if (Array.isArray(args)) {
        args = {
            connection: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        connection: typeof args.connection === 'object'
        ? args.connection.public_id
        : args.connection,
    }

    return WordPressLeadWebhookController.definition.url
            .replace('{connection}', parsedArgs.connection.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\WordPressLeadWebhookController::__invoke
* @see app/Http/Controllers/Api/WordPressLeadWebhookController.php:14
* @route '/api/webhooks/wordpress/{connection}'
*/
WordPressLeadWebhookController.post = (args: { connection: string | { public_id: string } } | [connection: string | { public_id: string } ] | string | { public_id: string }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: WordPressLeadWebhookController.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\WordPressLeadWebhookController::__invoke
* @see app/Http/Controllers/Api/WordPressLeadWebhookController.php:14
* @route '/api/webhooks/wordpress/{connection}'
*/
const WordPressLeadWebhookControllerForm = (args: { connection: string | { public_id: string } } | [connection: string | { public_id: string } ] | string | { public_id: string }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: WordPressLeadWebhookController.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\WordPressLeadWebhookController::__invoke
* @see app/Http/Controllers/Api/WordPressLeadWebhookController.php:14
* @route '/api/webhooks/wordpress/{connection}'
*/
WordPressLeadWebhookControllerForm.post = (args: { connection: string | { public_id: string } } | [connection: string | { public_id: string } ] | string | { public_id: string }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: WordPressLeadWebhookController.url(args, options),
    method: 'post',
})

WordPressLeadWebhookController.form = WordPressLeadWebhookControllerForm

export default WordPressLeadWebhookController