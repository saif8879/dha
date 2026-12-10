import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../wayfinder'
/**
* @see \App\Http\Controllers\PublicProposalController::show
* @see app/Http/Controllers/PublicProposalController.php:13
* @route '/proposals/{proposal}'
*/
export const show = (args: { proposal: string | { public_token: string } } | [proposal: string | { public_token: string } ] | string | { public_token: string }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

show.definition = {
    methods: ["get","head"],
    url: '/proposals/{proposal}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\PublicProposalController::show
* @see app/Http/Controllers/PublicProposalController.php:13
* @route '/proposals/{proposal}'
*/
show.url = (args: { proposal: string | { public_token: string } } | [proposal: string | { public_token: string } ] | string | { public_token: string }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { proposal: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'public_token' in args) {
        args = { proposal: args.public_token }
    }

    if (Array.isArray(args)) {
        args = {
            proposal: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        proposal: typeof args.proposal === 'object'
        ? args.proposal.public_token
        : args.proposal,
    }

    return show.definition.url
            .replace('{proposal}', parsedArgs.proposal.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\PublicProposalController::show
* @see app/Http/Controllers/PublicProposalController.php:13
* @route '/proposals/{proposal}'
*/
show.get = (args: { proposal: string | { public_token: string } } | [proposal: string | { public_token: string } ] | string | { public_token: string }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\PublicProposalController::show
* @see app/Http/Controllers/PublicProposalController.php:13
* @route '/proposals/{proposal}'
*/
show.head = (args: { proposal: string | { public_token: string } } | [proposal: string | { public_token: string } ] | string | { public_token: string }, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: show.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\PublicProposalController::show
* @see app/Http/Controllers/PublicProposalController.php:13
* @route '/proposals/{proposal}'
*/
const showForm = (args: { proposal: string | { public_token: string } } | [proposal: string | { public_token: string } ] | string | { public_token: string }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\PublicProposalController::show
* @see app/Http/Controllers/PublicProposalController.php:13
* @route '/proposals/{proposal}'
*/
showForm.get = (args: { proposal: string | { public_token: string } } | [proposal: string | { public_token: string } ] | string | { public_token: string }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\PublicProposalController::show
* @see app/Http/Controllers/PublicProposalController.php:13
* @route '/proposals/{proposal}'
*/
showForm.head = (args: { proposal: string | { public_token: string } } | [proposal: string | { public_token: string } ] | string | { public_token: string }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

show.form = showForm

/**
* @see \App\Http\Controllers\PublicProposalController::respond
* @see app/Http/Controllers/PublicProposalController.php:20
* @route '/proposals/{proposal}/respond'
*/
export const respond = (args: { proposal: string | { public_token: string } } | [proposal: string | { public_token: string } ] | string | { public_token: string }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: respond.url(args, options),
    method: 'post',
})

respond.definition = {
    methods: ["post"],
    url: '/proposals/{proposal}/respond',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\PublicProposalController::respond
* @see app/Http/Controllers/PublicProposalController.php:20
* @route '/proposals/{proposal}/respond'
*/
respond.url = (args: { proposal: string | { public_token: string } } | [proposal: string | { public_token: string } ] | string | { public_token: string }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { proposal: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'public_token' in args) {
        args = { proposal: args.public_token }
    }

    if (Array.isArray(args)) {
        args = {
            proposal: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        proposal: typeof args.proposal === 'object'
        ? args.proposal.public_token
        : args.proposal,
    }

    return respond.definition.url
            .replace('{proposal}', parsedArgs.proposal.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\PublicProposalController::respond
* @see app/Http/Controllers/PublicProposalController.php:20
* @route '/proposals/{proposal}/respond'
*/
respond.post = (args: { proposal: string | { public_token: string } } | [proposal: string | { public_token: string } ] | string | { public_token: string }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: respond.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\PublicProposalController::respond
* @see app/Http/Controllers/PublicProposalController.php:20
* @route '/proposals/{proposal}/respond'
*/
const respondForm = (args: { proposal: string | { public_token: string } } | [proposal: string | { public_token: string } ] | string | { public_token: string }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: respond.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\PublicProposalController::respond
* @see app/Http/Controllers/PublicProposalController.php:20
* @route '/proposals/{proposal}/respond'
*/
respondForm.post = (args: { proposal: string | { public_token: string } } | [proposal: string | { public_token: string } ] | string | { public_token: string }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: respond.url(args, options),
    method: 'post',
})

respond.form = respondForm

const proposals = {
    show: Object.assign(show, show),
    respond: Object.assign(respond, respond),
}

export default proposals