import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Api\BroadcastCampaignController::index
* @see app/Http/Controllers/Api/BroadcastCampaignController.php:15
* @route '/api/mobile/broadcast-campaigns'
*/
const index66574de939f9382707fbedabe92856a2 = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index66574de939f9382707fbedabe92856a2.url(options),
    method: 'get',
})

index66574de939f9382707fbedabe92856a2.definition = {
    methods: ["get","head"],
    url: '/api/mobile/broadcast-campaigns',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Api\BroadcastCampaignController::index
* @see app/Http/Controllers/Api/BroadcastCampaignController.php:15
* @route '/api/mobile/broadcast-campaigns'
*/
index66574de939f9382707fbedabe92856a2.url = (options?: RouteQueryOptions) => {
    return index66574de939f9382707fbedabe92856a2.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\BroadcastCampaignController::index
* @see app/Http/Controllers/Api/BroadcastCampaignController.php:15
* @route '/api/mobile/broadcast-campaigns'
*/
index66574de939f9382707fbedabe92856a2.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index66574de939f9382707fbedabe92856a2.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\BroadcastCampaignController::index
* @see app/Http/Controllers/Api/BroadcastCampaignController.php:15
* @route '/api/mobile/broadcast-campaigns'
*/
index66574de939f9382707fbedabe92856a2.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index66574de939f9382707fbedabe92856a2.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Api\BroadcastCampaignController::index
* @see app/Http/Controllers/Api/BroadcastCampaignController.php:15
* @route '/api/mobile/broadcast-campaigns'
*/
const index66574de939f9382707fbedabe92856a2Form = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index66574de939f9382707fbedabe92856a2.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\BroadcastCampaignController::index
* @see app/Http/Controllers/Api/BroadcastCampaignController.php:15
* @route '/api/mobile/broadcast-campaigns'
*/
index66574de939f9382707fbedabe92856a2Form.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index66574de939f9382707fbedabe92856a2.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\BroadcastCampaignController::index
* @see app/Http/Controllers/Api/BroadcastCampaignController.php:15
* @route '/api/mobile/broadcast-campaigns'
*/
index66574de939f9382707fbedabe92856a2Form.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index66574de939f9382707fbedabe92856a2.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

index66574de939f9382707fbedabe92856a2.form = index66574de939f9382707fbedabe92856a2Form
/**
* @see \App\Http\Controllers\Api\BroadcastCampaignController::index
* @see app/Http/Controllers/Api/BroadcastCampaignController.php:15
* @route '/api/broadcast-campaigns'
*/
const index9d6f9270de88152e29baf23180aa80aa = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index9d6f9270de88152e29baf23180aa80aa.url(options),
    method: 'get',
})

index9d6f9270de88152e29baf23180aa80aa.definition = {
    methods: ["get","head"],
    url: '/api/broadcast-campaigns',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Api\BroadcastCampaignController::index
* @see app/Http/Controllers/Api/BroadcastCampaignController.php:15
* @route '/api/broadcast-campaigns'
*/
index9d6f9270de88152e29baf23180aa80aa.url = (options?: RouteQueryOptions) => {
    return index9d6f9270de88152e29baf23180aa80aa.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\BroadcastCampaignController::index
* @see app/Http/Controllers/Api/BroadcastCampaignController.php:15
* @route '/api/broadcast-campaigns'
*/
index9d6f9270de88152e29baf23180aa80aa.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index9d6f9270de88152e29baf23180aa80aa.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\BroadcastCampaignController::index
* @see app/Http/Controllers/Api/BroadcastCampaignController.php:15
* @route '/api/broadcast-campaigns'
*/
index9d6f9270de88152e29baf23180aa80aa.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index9d6f9270de88152e29baf23180aa80aa.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Api\BroadcastCampaignController::index
* @see app/Http/Controllers/Api/BroadcastCampaignController.php:15
* @route '/api/broadcast-campaigns'
*/
const index9d6f9270de88152e29baf23180aa80aaForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index9d6f9270de88152e29baf23180aa80aa.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\BroadcastCampaignController::index
* @see app/Http/Controllers/Api/BroadcastCampaignController.php:15
* @route '/api/broadcast-campaigns'
*/
index9d6f9270de88152e29baf23180aa80aaForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index9d6f9270de88152e29baf23180aa80aa.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\BroadcastCampaignController::index
* @see app/Http/Controllers/Api/BroadcastCampaignController.php:15
* @route '/api/broadcast-campaigns'
*/
index9d6f9270de88152e29baf23180aa80aaForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index9d6f9270de88152e29baf23180aa80aa.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

index9d6f9270de88152e29baf23180aa80aa.form = index9d6f9270de88152e29baf23180aa80aaForm

/**
* Multiple routes resolve to \App\Http\Controllers\Api\BroadcastCampaignController::index, so this export is a
* dictionary keyed by URI rather than a callable. Call a specific route with `index['<uri>'](...)`,
* or import the route by name from your generated `routes/` directory.
*/
export const index = {
    '/api/mobile/broadcast-campaigns': index66574de939f9382707fbedabe92856a2,
    '/api/broadcast-campaigns': index9d6f9270de88152e29baf23180aa80aa,
}

/**
* @see \App\Http\Controllers\Api\BroadcastCampaignController::store
* @see app/Http/Controllers/Api/BroadcastCampaignController.php:22
* @route '/api/mobile/broadcast-campaigns'
*/
const store66574de939f9382707fbedabe92856a2 = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store66574de939f9382707fbedabe92856a2.url(options),
    method: 'post',
})

store66574de939f9382707fbedabe92856a2.definition = {
    methods: ["post"],
    url: '/api/mobile/broadcast-campaigns',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\BroadcastCampaignController::store
* @see app/Http/Controllers/Api/BroadcastCampaignController.php:22
* @route '/api/mobile/broadcast-campaigns'
*/
store66574de939f9382707fbedabe92856a2.url = (options?: RouteQueryOptions) => {
    return store66574de939f9382707fbedabe92856a2.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\BroadcastCampaignController::store
* @see app/Http/Controllers/Api/BroadcastCampaignController.php:22
* @route '/api/mobile/broadcast-campaigns'
*/
store66574de939f9382707fbedabe92856a2.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store66574de939f9382707fbedabe92856a2.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\BroadcastCampaignController::store
* @see app/Http/Controllers/Api/BroadcastCampaignController.php:22
* @route '/api/mobile/broadcast-campaigns'
*/
const store66574de939f9382707fbedabe92856a2Form = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store66574de939f9382707fbedabe92856a2.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\BroadcastCampaignController::store
* @see app/Http/Controllers/Api/BroadcastCampaignController.php:22
* @route '/api/mobile/broadcast-campaigns'
*/
store66574de939f9382707fbedabe92856a2Form.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store66574de939f9382707fbedabe92856a2.url(options),
    method: 'post',
})

store66574de939f9382707fbedabe92856a2.form = store66574de939f9382707fbedabe92856a2Form
/**
* @see \App\Http\Controllers\Api\BroadcastCampaignController::store
* @see app/Http/Controllers/Api/BroadcastCampaignController.php:22
* @route '/api/broadcast-campaigns'
*/
const store9d6f9270de88152e29baf23180aa80aa = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store9d6f9270de88152e29baf23180aa80aa.url(options),
    method: 'post',
})

store9d6f9270de88152e29baf23180aa80aa.definition = {
    methods: ["post"],
    url: '/api/broadcast-campaigns',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\BroadcastCampaignController::store
* @see app/Http/Controllers/Api/BroadcastCampaignController.php:22
* @route '/api/broadcast-campaigns'
*/
store9d6f9270de88152e29baf23180aa80aa.url = (options?: RouteQueryOptions) => {
    return store9d6f9270de88152e29baf23180aa80aa.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\BroadcastCampaignController::store
* @see app/Http/Controllers/Api/BroadcastCampaignController.php:22
* @route '/api/broadcast-campaigns'
*/
store9d6f9270de88152e29baf23180aa80aa.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store9d6f9270de88152e29baf23180aa80aa.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\BroadcastCampaignController::store
* @see app/Http/Controllers/Api/BroadcastCampaignController.php:22
* @route '/api/broadcast-campaigns'
*/
const store9d6f9270de88152e29baf23180aa80aaForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store9d6f9270de88152e29baf23180aa80aa.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\BroadcastCampaignController::store
* @see app/Http/Controllers/Api/BroadcastCampaignController.php:22
* @route '/api/broadcast-campaigns'
*/
store9d6f9270de88152e29baf23180aa80aaForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store9d6f9270de88152e29baf23180aa80aa.url(options),
    method: 'post',
})

store9d6f9270de88152e29baf23180aa80aa.form = store9d6f9270de88152e29baf23180aa80aaForm

/**
* Multiple routes resolve to \App\Http\Controllers\Api\BroadcastCampaignController::store, so this export is a
* dictionary keyed by URI rather than a callable. Call a specific route with `store['<uri>'](...)`,
* or import the route by name from your generated `routes/` directory.
*/
export const store = {
    '/api/mobile/broadcast-campaigns': store66574de939f9382707fbedabe92856a2,
    '/api/broadcast-campaigns': store9d6f9270de88152e29baf23180aa80aa,
}

/**
* @see \App\Http\Controllers\Api\BroadcastCampaignController::show
* @see app/Http/Controllers/Api/BroadcastCampaignController.php:41
* @route '/api/mobile/broadcast-campaigns/{broadcastCampaign}'
*/
const showd986906eb9927e20e88a47cd03f31754 = (args: { broadcastCampaign: number | { id: number } } | [broadcastCampaign: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: showd986906eb9927e20e88a47cd03f31754.url(args, options),
    method: 'get',
})

showd986906eb9927e20e88a47cd03f31754.definition = {
    methods: ["get","head"],
    url: '/api/mobile/broadcast-campaigns/{broadcastCampaign}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Api\BroadcastCampaignController::show
* @see app/Http/Controllers/Api/BroadcastCampaignController.php:41
* @route '/api/mobile/broadcast-campaigns/{broadcastCampaign}'
*/
showd986906eb9927e20e88a47cd03f31754.url = (args: { broadcastCampaign: number | { id: number } } | [broadcastCampaign: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { broadcastCampaign: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { broadcastCampaign: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            broadcastCampaign: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        broadcastCampaign: typeof args.broadcastCampaign === 'object'
        ? args.broadcastCampaign.id
        : args.broadcastCampaign,
    }

    return showd986906eb9927e20e88a47cd03f31754.definition.url
            .replace('{broadcastCampaign}', parsedArgs.broadcastCampaign.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\BroadcastCampaignController::show
* @see app/Http/Controllers/Api/BroadcastCampaignController.php:41
* @route '/api/mobile/broadcast-campaigns/{broadcastCampaign}'
*/
showd986906eb9927e20e88a47cd03f31754.get = (args: { broadcastCampaign: number | { id: number } } | [broadcastCampaign: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: showd986906eb9927e20e88a47cd03f31754.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\BroadcastCampaignController::show
* @see app/Http/Controllers/Api/BroadcastCampaignController.php:41
* @route '/api/mobile/broadcast-campaigns/{broadcastCampaign}'
*/
showd986906eb9927e20e88a47cd03f31754.head = (args: { broadcastCampaign: number | { id: number } } | [broadcastCampaign: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: showd986906eb9927e20e88a47cd03f31754.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Api\BroadcastCampaignController::show
* @see app/Http/Controllers/Api/BroadcastCampaignController.php:41
* @route '/api/mobile/broadcast-campaigns/{broadcastCampaign}'
*/
const showd986906eb9927e20e88a47cd03f31754Form = (args: { broadcastCampaign: number | { id: number } } | [broadcastCampaign: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: showd986906eb9927e20e88a47cd03f31754.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\BroadcastCampaignController::show
* @see app/Http/Controllers/Api/BroadcastCampaignController.php:41
* @route '/api/mobile/broadcast-campaigns/{broadcastCampaign}'
*/
showd986906eb9927e20e88a47cd03f31754Form.get = (args: { broadcastCampaign: number | { id: number } } | [broadcastCampaign: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: showd986906eb9927e20e88a47cd03f31754.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\BroadcastCampaignController::show
* @see app/Http/Controllers/Api/BroadcastCampaignController.php:41
* @route '/api/mobile/broadcast-campaigns/{broadcastCampaign}'
*/
showd986906eb9927e20e88a47cd03f31754Form.head = (args: { broadcastCampaign: number | { id: number } } | [broadcastCampaign: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: showd986906eb9927e20e88a47cd03f31754.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

showd986906eb9927e20e88a47cd03f31754.form = showd986906eb9927e20e88a47cd03f31754Form
/**
* @see \App\Http\Controllers\Api\BroadcastCampaignController::show
* @see app/Http/Controllers/Api/BroadcastCampaignController.php:41
* @route '/api/broadcast-campaigns/{broadcastCampaign}'
*/
const showb43889396687b08f38c463c1cdc50257 = (args: { broadcastCampaign: number | { id: number } } | [broadcastCampaign: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: showb43889396687b08f38c463c1cdc50257.url(args, options),
    method: 'get',
})

showb43889396687b08f38c463c1cdc50257.definition = {
    methods: ["get","head"],
    url: '/api/broadcast-campaigns/{broadcastCampaign}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Api\BroadcastCampaignController::show
* @see app/Http/Controllers/Api/BroadcastCampaignController.php:41
* @route '/api/broadcast-campaigns/{broadcastCampaign}'
*/
showb43889396687b08f38c463c1cdc50257.url = (args: { broadcastCampaign: number | { id: number } } | [broadcastCampaign: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { broadcastCampaign: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { broadcastCampaign: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            broadcastCampaign: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        broadcastCampaign: typeof args.broadcastCampaign === 'object'
        ? args.broadcastCampaign.id
        : args.broadcastCampaign,
    }

    return showb43889396687b08f38c463c1cdc50257.definition.url
            .replace('{broadcastCampaign}', parsedArgs.broadcastCampaign.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\BroadcastCampaignController::show
* @see app/Http/Controllers/Api/BroadcastCampaignController.php:41
* @route '/api/broadcast-campaigns/{broadcastCampaign}'
*/
showb43889396687b08f38c463c1cdc50257.get = (args: { broadcastCampaign: number | { id: number } } | [broadcastCampaign: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: showb43889396687b08f38c463c1cdc50257.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\BroadcastCampaignController::show
* @see app/Http/Controllers/Api/BroadcastCampaignController.php:41
* @route '/api/broadcast-campaigns/{broadcastCampaign}'
*/
showb43889396687b08f38c463c1cdc50257.head = (args: { broadcastCampaign: number | { id: number } } | [broadcastCampaign: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: showb43889396687b08f38c463c1cdc50257.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Api\BroadcastCampaignController::show
* @see app/Http/Controllers/Api/BroadcastCampaignController.php:41
* @route '/api/broadcast-campaigns/{broadcastCampaign}'
*/
const showb43889396687b08f38c463c1cdc50257Form = (args: { broadcastCampaign: number | { id: number } } | [broadcastCampaign: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: showb43889396687b08f38c463c1cdc50257.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\BroadcastCampaignController::show
* @see app/Http/Controllers/Api/BroadcastCampaignController.php:41
* @route '/api/broadcast-campaigns/{broadcastCampaign}'
*/
showb43889396687b08f38c463c1cdc50257Form.get = (args: { broadcastCampaign: number | { id: number } } | [broadcastCampaign: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: showb43889396687b08f38c463c1cdc50257.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\BroadcastCampaignController::show
* @see app/Http/Controllers/Api/BroadcastCampaignController.php:41
* @route '/api/broadcast-campaigns/{broadcastCampaign}'
*/
showb43889396687b08f38c463c1cdc50257Form.head = (args: { broadcastCampaign: number | { id: number } } | [broadcastCampaign: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: showb43889396687b08f38c463c1cdc50257.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

showb43889396687b08f38c463c1cdc50257.form = showb43889396687b08f38c463c1cdc50257Form

/**
* Multiple routes resolve to \App\Http\Controllers\Api\BroadcastCampaignController::show, so this export is a
* dictionary keyed by URI rather than a callable. Call a specific route with `show['<uri>'](...)`,
* or import the route by name from your generated `routes/` directory.
*/
export const show = {
    '/api/mobile/broadcast-campaigns/{broadcastCampaign}': showd986906eb9927e20e88a47cd03f31754,
    '/api/broadcast-campaigns/{broadcastCampaign}': showb43889396687b08f38c463c1cdc50257,
}

/**
* @see \App\Http\Controllers\Api\BroadcastCampaignController::update
* @see app/Http/Controllers/Api/BroadcastCampaignController.php:56
* @route '/api/mobile/broadcast-campaigns/{broadcastCampaign}'
*/
const updated986906eb9927e20e88a47cd03f31754 = (args: { broadcastCampaign: number | { id: number } } | [broadcastCampaign: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: updated986906eb9927e20e88a47cd03f31754.url(args, options),
    method: 'put',
})

updated986906eb9927e20e88a47cd03f31754.definition = {
    methods: ["put"],
    url: '/api/mobile/broadcast-campaigns/{broadcastCampaign}',
} satisfies RouteDefinition<["put"]>

/**
* @see \App\Http\Controllers\Api\BroadcastCampaignController::update
* @see app/Http/Controllers/Api/BroadcastCampaignController.php:56
* @route '/api/mobile/broadcast-campaigns/{broadcastCampaign}'
*/
updated986906eb9927e20e88a47cd03f31754.url = (args: { broadcastCampaign: number | { id: number } } | [broadcastCampaign: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { broadcastCampaign: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { broadcastCampaign: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            broadcastCampaign: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        broadcastCampaign: typeof args.broadcastCampaign === 'object'
        ? args.broadcastCampaign.id
        : args.broadcastCampaign,
    }

    return updated986906eb9927e20e88a47cd03f31754.definition.url
            .replace('{broadcastCampaign}', parsedArgs.broadcastCampaign.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\BroadcastCampaignController::update
* @see app/Http/Controllers/Api/BroadcastCampaignController.php:56
* @route '/api/mobile/broadcast-campaigns/{broadcastCampaign}'
*/
updated986906eb9927e20e88a47cd03f31754.put = (args: { broadcastCampaign: number | { id: number } } | [broadcastCampaign: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: updated986906eb9927e20e88a47cd03f31754.url(args, options),
    method: 'put',
})

/**
* @see \App\Http\Controllers\Api\BroadcastCampaignController::update
* @see app/Http/Controllers/Api/BroadcastCampaignController.php:56
* @route '/api/mobile/broadcast-campaigns/{broadcastCampaign}'
*/
const updated986906eb9927e20e88a47cd03f31754Form = (args: { broadcastCampaign: number | { id: number } } | [broadcastCampaign: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: updated986906eb9927e20e88a47cd03f31754.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\BroadcastCampaignController::update
* @see app/Http/Controllers/Api/BroadcastCampaignController.php:56
* @route '/api/mobile/broadcast-campaigns/{broadcastCampaign}'
*/
updated986906eb9927e20e88a47cd03f31754Form.put = (args: { broadcastCampaign: number | { id: number } } | [broadcastCampaign: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: updated986906eb9927e20e88a47cd03f31754.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

updated986906eb9927e20e88a47cd03f31754.form = updated986906eb9927e20e88a47cd03f31754Form
/**
* @see \App\Http\Controllers\Api\BroadcastCampaignController::update
* @see app/Http/Controllers/Api/BroadcastCampaignController.php:56
* @route '/api/broadcast-campaigns/{broadcastCampaign}'
*/
const updateb43889396687b08f38c463c1cdc50257 = (args: { broadcastCampaign: number | { id: number } } | [broadcastCampaign: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: updateb43889396687b08f38c463c1cdc50257.url(args, options),
    method: 'put',
})

updateb43889396687b08f38c463c1cdc50257.definition = {
    methods: ["put"],
    url: '/api/broadcast-campaigns/{broadcastCampaign}',
} satisfies RouteDefinition<["put"]>

/**
* @see \App\Http\Controllers\Api\BroadcastCampaignController::update
* @see app/Http/Controllers/Api/BroadcastCampaignController.php:56
* @route '/api/broadcast-campaigns/{broadcastCampaign}'
*/
updateb43889396687b08f38c463c1cdc50257.url = (args: { broadcastCampaign: number | { id: number } } | [broadcastCampaign: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { broadcastCampaign: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { broadcastCampaign: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            broadcastCampaign: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        broadcastCampaign: typeof args.broadcastCampaign === 'object'
        ? args.broadcastCampaign.id
        : args.broadcastCampaign,
    }

    return updateb43889396687b08f38c463c1cdc50257.definition.url
            .replace('{broadcastCampaign}', parsedArgs.broadcastCampaign.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\BroadcastCampaignController::update
* @see app/Http/Controllers/Api/BroadcastCampaignController.php:56
* @route '/api/broadcast-campaigns/{broadcastCampaign}'
*/
updateb43889396687b08f38c463c1cdc50257.put = (args: { broadcastCampaign: number | { id: number } } | [broadcastCampaign: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: updateb43889396687b08f38c463c1cdc50257.url(args, options),
    method: 'put',
})

/**
* @see \App\Http\Controllers\Api\BroadcastCampaignController::update
* @see app/Http/Controllers/Api/BroadcastCampaignController.php:56
* @route '/api/broadcast-campaigns/{broadcastCampaign}'
*/
const updateb43889396687b08f38c463c1cdc50257Form = (args: { broadcastCampaign: number | { id: number } } | [broadcastCampaign: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: updateb43889396687b08f38c463c1cdc50257.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\BroadcastCampaignController::update
* @see app/Http/Controllers/Api/BroadcastCampaignController.php:56
* @route '/api/broadcast-campaigns/{broadcastCampaign}'
*/
updateb43889396687b08f38c463c1cdc50257Form.put = (args: { broadcastCampaign: number | { id: number } } | [broadcastCampaign: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: updateb43889396687b08f38c463c1cdc50257.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

updateb43889396687b08f38c463c1cdc50257.form = updateb43889396687b08f38c463c1cdc50257Form

/**
* Multiple routes resolve to \App\Http\Controllers\Api\BroadcastCampaignController::update, so this export is a
* dictionary keyed by URI rather than a callable. Call a specific route with `update['<uri>'](...)`,
* or import the route by name from your generated `routes/` directory.
*/
export const update = {
    '/api/mobile/broadcast-campaigns/{broadcastCampaign}': updated986906eb9927e20e88a47cd03f31754,
    '/api/broadcast-campaigns/{broadcastCampaign}': updateb43889396687b08f38c463c1cdc50257,
}

/**
* @see \App\Http\Controllers\Api\BroadcastCampaignController::destroy
* @see app/Http/Controllers/Api/BroadcastCampaignController.php:77
* @route '/api/mobile/broadcast-campaigns/{broadcastCampaign}'
*/
const destroyd986906eb9927e20e88a47cd03f31754 = (args: { broadcastCampaign: number | { id: number } } | [broadcastCampaign: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroyd986906eb9927e20e88a47cd03f31754.url(args, options),
    method: 'delete',
})

destroyd986906eb9927e20e88a47cd03f31754.definition = {
    methods: ["delete"],
    url: '/api/mobile/broadcast-campaigns/{broadcastCampaign}',
} satisfies RouteDefinition<["delete"]>

/**
* @see \App\Http\Controllers\Api\BroadcastCampaignController::destroy
* @see app/Http/Controllers/Api/BroadcastCampaignController.php:77
* @route '/api/mobile/broadcast-campaigns/{broadcastCampaign}'
*/
destroyd986906eb9927e20e88a47cd03f31754.url = (args: { broadcastCampaign: number | { id: number } } | [broadcastCampaign: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { broadcastCampaign: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { broadcastCampaign: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            broadcastCampaign: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        broadcastCampaign: typeof args.broadcastCampaign === 'object'
        ? args.broadcastCampaign.id
        : args.broadcastCampaign,
    }

    return destroyd986906eb9927e20e88a47cd03f31754.definition.url
            .replace('{broadcastCampaign}', parsedArgs.broadcastCampaign.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\BroadcastCampaignController::destroy
* @see app/Http/Controllers/Api/BroadcastCampaignController.php:77
* @route '/api/mobile/broadcast-campaigns/{broadcastCampaign}'
*/
destroyd986906eb9927e20e88a47cd03f31754.delete = (args: { broadcastCampaign: number | { id: number } } | [broadcastCampaign: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroyd986906eb9927e20e88a47cd03f31754.url(args, options),
    method: 'delete',
})

/**
* @see \App\Http\Controllers\Api\BroadcastCampaignController::destroy
* @see app/Http/Controllers/Api/BroadcastCampaignController.php:77
* @route '/api/mobile/broadcast-campaigns/{broadcastCampaign}'
*/
const destroyd986906eb9927e20e88a47cd03f31754Form = (args: { broadcastCampaign: number | { id: number } } | [broadcastCampaign: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroyd986906eb9927e20e88a47cd03f31754.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\BroadcastCampaignController::destroy
* @see app/Http/Controllers/Api/BroadcastCampaignController.php:77
* @route '/api/mobile/broadcast-campaigns/{broadcastCampaign}'
*/
destroyd986906eb9927e20e88a47cd03f31754Form.delete = (args: { broadcastCampaign: number | { id: number } } | [broadcastCampaign: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroyd986906eb9927e20e88a47cd03f31754.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

destroyd986906eb9927e20e88a47cd03f31754.form = destroyd986906eb9927e20e88a47cd03f31754Form
/**
* @see \App\Http\Controllers\Api\BroadcastCampaignController::destroy
* @see app/Http/Controllers/Api/BroadcastCampaignController.php:77
* @route '/api/broadcast-campaigns/{broadcastCampaign}'
*/
const destroyb43889396687b08f38c463c1cdc50257 = (args: { broadcastCampaign: number | { id: number } } | [broadcastCampaign: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroyb43889396687b08f38c463c1cdc50257.url(args, options),
    method: 'delete',
})

destroyb43889396687b08f38c463c1cdc50257.definition = {
    methods: ["delete"],
    url: '/api/broadcast-campaigns/{broadcastCampaign}',
} satisfies RouteDefinition<["delete"]>

/**
* @see \App\Http\Controllers\Api\BroadcastCampaignController::destroy
* @see app/Http/Controllers/Api/BroadcastCampaignController.php:77
* @route '/api/broadcast-campaigns/{broadcastCampaign}'
*/
destroyb43889396687b08f38c463c1cdc50257.url = (args: { broadcastCampaign: number | { id: number } } | [broadcastCampaign: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { broadcastCampaign: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { broadcastCampaign: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            broadcastCampaign: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        broadcastCampaign: typeof args.broadcastCampaign === 'object'
        ? args.broadcastCampaign.id
        : args.broadcastCampaign,
    }

    return destroyb43889396687b08f38c463c1cdc50257.definition.url
            .replace('{broadcastCampaign}', parsedArgs.broadcastCampaign.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\BroadcastCampaignController::destroy
* @see app/Http/Controllers/Api/BroadcastCampaignController.php:77
* @route '/api/broadcast-campaigns/{broadcastCampaign}'
*/
destroyb43889396687b08f38c463c1cdc50257.delete = (args: { broadcastCampaign: number | { id: number } } | [broadcastCampaign: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroyb43889396687b08f38c463c1cdc50257.url(args, options),
    method: 'delete',
})

/**
* @see \App\Http\Controllers\Api\BroadcastCampaignController::destroy
* @see app/Http/Controllers/Api/BroadcastCampaignController.php:77
* @route '/api/broadcast-campaigns/{broadcastCampaign}'
*/
const destroyb43889396687b08f38c463c1cdc50257Form = (args: { broadcastCampaign: number | { id: number } } | [broadcastCampaign: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroyb43889396687b08f38c463c1cdc50257.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\BroadcastCampaignController::destroy
* @see app/Http/Controllers/Api/BroadcastCampaignController.php:77
* @route '/api/broadcast-campaigns/{broadcastCampaign}'
*/
destroyb43889396687b08f38c463c1cdc50257Form.delete = (args: { broadcastCampaign: number | { id: number } } | [broadcastCampaign: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroyb43889396687b08f38c463c1cdc50257.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

destroyb43889396687b08f38c463c1cdc50257.form = destroyb43889396687b08f38c463c1cdc50257Form

/**
* Multiple routes resolve to \App\Http\Controllers\Api\BroadcastCampaignController::destroy, so this export is a
* dictionary keyed by URI rather than a callable. Call a specific route with `destroy['<uri>'](...)`,
* or import the route by name from your generated `routes/` directory.
*/
export const destroy = {
    '/api/mobile/broadcast-campaigns/{broadcastCampaign}': destroyd986906eb9927e20e88a47cd03f31754,
    '/api/broadcast-campaigns/{broadcastCampaign}': destroyb43889396687b08f38c463c1cdc50257,
}

/**
* @see \App\Http\Controllers\Api\BroadcastCampaignController::queue
* @see app/Http/Controllers/Api/BroadcastCampaignController.php:86
* @route '/api/mobile/broadcast-campaigns/{broadcastCampaign}/queue'
*/
const queuead287b6a44cb1004683a8a685929c8fa = (args: { broadcastCampaign: number | { id: number } } | [broadcastCampaign: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: queuead287b6a44cb1004683a8a685929c8fa.url(args, options),
    method: 'post',
})

queuead287b6a44cb1004683a8a685929c8fa.definition = {
    methods: ["post"],
    url: '/api/mobile/broadcast-campaigns/{broadcastCampaign}/queue',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\BroadcastCampaignController::queue
* @see app/Http/Controllers/Api/BroadcastCampaignController.php:86
* @route '/api/mobile/broadcast-campaigns/{broadcastCampaign}/queue'
*/
queuead287b6a44cb1004683a8a685929c8fa.url = (args: { broadcastCampaign: number | { id: number } } | [broadcastCampaign: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { broadcastCampaign: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { broadcastCampaign: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            broadcastCampaign: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        broadcastCampaign: typeof args.broadcastCampaign === 'object'
        ? args.broadcastCampaign.id
        : args.broadcastCampaign,
    }

    return queuead287b6a44cb1004683a8a685929c8fa.definition.url
            .replace('{broadcastCampaign}', parsedArgs.broadcastCampaign.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\BroadcastCampaignController::queue
* @see app/Http/Controllers/Api/BroadcastCampaignController.php:86
* @route '/api/mobile/broadcast-campaigns/{broadcastCampaign}/queue'
*/
queuead287b6a44cb1004683a8a685929c8fa.post = (args: { broadcastCampaign: number | { id: number } } | [broadcastCampaign: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: queuead287b6a44cb1004683a8a685929c8fa.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\BroadcastCampaignController::queue
* @see app/Http/Controllers/Api/BroadcastCampaignController.php:86
* @route '/api/mobile/broadcast-campaigns/{broadcastCampaign}/queue'
*/
const queuead287b6a44cb1004683a8a685929c8faForm = (args: { broadcastCampaign: number | { id: number } } | [broadcastCampaign: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: queuead287b6a44cb1004683a8a685929c8fa.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\BroadcastCampaignController::queue
* @see app/Http/Controllers/Api/BroadcastCampaignController.php:86
* @route '/api/mobile/broadcast-campaigns/{broadcastCampaign}/queue'
*/
queuead287b6a44cb1004683a8a685929c8faForm.post = (args: { broadcastCampaign: number | { id: number } } | [broadcastCampaign: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: queuead287b6a44cb1004683a8a685929c8fa.url(args, options),
    method: 'post',
})

queuead287b6a44cb1004683a8a685929c8fa.form = queuead287b6a44cb1004683a8a685929c8faForm
/**
* @see \App\Http\Controllers\Api\BroadcastCampaignController::queue
* @see app/Http/Controllers/Api/BroadcastCampaignController.php:86
* @route '/api/broadcast-campaigns/{broadcastCampaign}/queue'
*/
const queue527adde391439ee61c38527b544199c2 = (args: { broadcastCampaign: number | { id: number } } | [broadcastCampaign: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: queue527adde391439ee61c38527b544199c2.url(args, options),
    method: 'post',
})

queue527adde391439ee61c38527b544199c2.definition = {
    methods: ["post"],
    url: '/api/broadcast-campaigns/{broadcastCampaign}/queue',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\BroadcastCampaignController::queue
* @see app/Http/Controllers/Api/BroadcastCampaignController.php:86
* @route '/api/broadcast-campaigns/{broadcastCampaign}/queue'
*/
queue527adde391439ee61c38527b544199c2.url = (args: { broadcastCampaign: number | { id: number } } | [broadcastCampaign: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { broadcastCampaign: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { broadcastCampaign: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            broadcastCampaign: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        broadcastCampaign: typeof args.broadcastCampaign === 'object'
        ? args.broadcastCampaign.id
        : args.broadcastCampaign,
    }

    return queue527adde391439ee61c38527b544199c2.definition.url
            .replace('{broadcastCampaign}', parsedArgs.broadcastCampaign.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\BroadcastCampaignController::queue
* @see app/Http/Controllers/Api/BroadcastCampaignController.php:86
* @route '/api/broadcast-campaigns/{broadcastCampaign}/queue'
*/
queue527adde391439ee61c38527b544199c2.post = (args: { broadcastCampaign: number | { id: number } } | [broadcastCampaign: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: queue527adde391439ee61c38527b544199c2.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\BroadcastCampaignController::queue
* @see app/Http/Controllers/Api/BroadcastCampaignController.php:86
* @route '/api/broadcast-campaigns/{broadcastCampaign}/queue'
*/
const queue527adde391439ee61c38527b544199c2Form = (args: { broadcastCampaign: number | { id: number } } | [broadcastCampaign: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: queue527adde391439ee61c38527b544199c2.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\BroadcastCampaignController::queue
* @see app/Http/Controllers/Api/BroadcastCampaignController.php:86
* @route '/api/broadcast-campaigns/{broadcastCampaign}/queue'
*/
queue527adde391439ee61c38527b544199c2Form.post = (args: { broadcastCampaign: number | { id: number } } | [broadcastCampaign: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: queue527adde391439ee61c38527b544199c2.url(args, options),
    method: 'post',
})

queue527adde391439ee61c38527b544199c2.form = queue527adde391439ee61c38527b544199c2Form

/**
* Multiple routes resolve to \App\Http\Controllers\Api\BroadcastCampaignController::queue, so this export is a
* dictionary keyed by URI rather than a callable. Call a specific route with `queue['<uri>'](...)`,
* or import the route by name from your generated `routes/` directory.
*/
export const queue = {
    '/api/mobile/broadcast-campaigns/{broadcastCampaign}/queue': queuead287b6a44cb1004683a8a685929c8fa,
    '/api/broadcast-campaigns/{broadcastCampaign}/queue': queue527adde391439ee61c38527b544199c2,
}

/**
* @see \App\Http\Controllers\Api\BroadcastCampaignController::retry
* @see app/Http/Controllers/Api/BroadcastCampaignController.php:93
* @route '/api/mobile/broadcast-campaigns/{broadcastCampaign}/retry'
*/
const retry246c387f6e97979de575df586d15a04e = (args: { broadcastCampaign: number | { id: number } } | [broadcastCampaign: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: retry246c387f6e97979de575df586d15a04e.url(args, options),
    method: 'post',
})

retry246c387f6e97979de575df586d15a04e.definition = {
    methods: ["post"],
    url: '/api/mobile/broadcast-campaigns/{broadcastCampaign}/retry',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\BroadcastCampaignController::retry
* @see app/Http/Controllers/Api/BroadcastCampaignController.php:93
* @route '/api/mobile/broadcast-campaigns/{broadcastCampaign}/retry'
*/
retry246c387f6e97979de575df586d15a04e.url = (args: { broadcastCampaign: number | { id: number } } | [broadcastCampaign: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { broadcastCampaign: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { broadcastCampaign: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            broadcastCampaign: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        broadcastCampaign: typeof args.broadcastCampaign === 'object'
        ? args.broadcastCampaign.id
        : args.broadcastCampaign,
    }

    return retry246c387f6e97979de575df586d15a04e.definition.url
            .replace('{broadcastCampaign}', parsedArgs.broadcastCampaign.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\BroadcastCampaignController::retry
* @see app/Http/Controllers/Api/BroadcastCampaignController.php:93
* @route '/api/mobile/broadcast-campaigns/{broadcastCampaign}/retry'
*/
retry246c387f6e97979de575df586d15a04e.post = (args: { broadcastCampaign: number | { id: number } } | [broadcastCampaign: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: retry246c387f6e97979de575df586d15a04e.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\BroadcastCampaignController::retry
* @see app/Http/Controllers/Api/BroadcastCampaignController.php:93
* @route '/api/mobile/broadcast-campaigns/{broadcastCampaign}/retry'
*/
const retry246c387f6e97979de575df586d15a04eForm = (args: { broadcastCampaign: number | { id: number } } | [broadcastCampaign: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: retry246c387f6e97979de575df586d15a04e.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\BroadcastCampaignController::retry
* @see app/Http/Controllers/Api/BroadcastCampaignController.php:93
* @route '/api/mobile/broadcast-campaigns/{broadcastCampaign}/retry'
*/
retry246c387f6e97979de575df586d15a04eForm.post = (args: { broadcastCampaign: number | { id: number } } | [broadcastCampaign: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: retry246c387f6e97979de575df586d15a04e.url(args, options),
    method: 'post',
})

retry246c387f6e97979de575df586d15a04e.form = retry246c387f6e97979de575df586d15a04eForm
/**
* @see \App\Http\Controllers\Api\BroadcastCampaignController::retry
* @see app/Http/Controllers/Api/BroadcastCampaignController.php:93
* @route '/api/broadcast-campaigns/{broadcastCampaign}/retry'
*/
const retrye7589c3d474447e49a7067d6e14da2bc = (args: { broadcastCampaign: number | { id: number } } | [broadcastCampaign: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: retrye7589c3d474447e49a7067d6e14da2bc.url(args, options),
    method: 'post',
})

retrye7589c3d474447e49a7067d6e14da2bc.definition = {
    methods: ["post"],
    url: '/api/broadcast-campaigns/{broadcastCampaign}/retry',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\BroadcastCampaignController::retry
* @see app/Http/Controllers/Api/BroadcastCampaignController.php:93
* @route '/api/broadcast-campaigns/{broadcastCampaign}/retry'
*/
retrye7589c3d474447e49a7067d6e14da2bc.url = (args: { broadcastCampaign: number | { id: number } } | [broadcastCampaign: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { broadcastCampaign: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { broadcastCampaign: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            broadcastCampaign: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        broadcastCampaign: typeof args.broadcastCampaign === 'object'
        ? args.broadcastCampaign.id
        : args.broadcastCampaign,
    }

    return retrye7589c3d474447e49a7067d6e14da2bc.definition.url
            .replace('{broadcastCampaign}', parsedArgs.broadcastCampaign.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\BroadcastCampaignController::retry
* @see app/Http/Controllers/Api/BroadcastCampaignController.php:93
* @route '/api/broadcast-campaigns/{broadcastCampaign}/retry'
*/
retrye7589c3d474447e49a7067d6e14da2bc.post = (args: { broadcastCampaign: number | { id: number } } | [broadcastCampaign: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: retrye7589c3d474447e49a7067d6e14da2bc.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\BroadcastCampaignController::retry
* @see app/Http/Controllers/Api/BroadcastCampaignController.php:93
* @route '/api/broadcast-campaigns/{broadcastCampaign}/retry'
*/
const retrye7589c3d474447e49a7067d6e14da2bcForm = (args: { broadcastCampaign: number | { id: number } } | [broadcastCampaign: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: retrye7589c3d474447e49a7067d6e14da2bc.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\BroadcastCampaignController::retry
* @see app/Http/Controllers/Api/BroadcastCampaignController.php:93
* @route '/api/broadcast-campaigns/{broadcastCampaign}/retry'
*/
retrye7589c3d474447e49a7067d6e14da2bcForm.post = (args: { broadcastCampaign: number | { id: number } } | [broadcastCampaign: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: retrye7589c3d474447e49a7067d6e14da2bc.url(args, options),
    method: 'post',
})

retrye7589c3d474447e49a7067d6e14da2bc.form = retrye7589c3d474447e49a7067d6e14da2bcForm

/**
* Multiple routes resolve to \App\Http\Controllers\Api\BroadcastCampaignController::retry, so this export is a
* dictionary keyed by URI rather than a callable. Call a specific route with `retry['<uri>'](...)`,
* or import the route by name from your generated `routes/` directory.
*/
export const retry = {
    '/api/mobile/broadcast-campaigns/{broadcastCampaign}/retry': retry246c387f6e97979de575df586d15a04e,
    '/api/broadcast-campaigns/{broadcastCampaign}/retry': retrye7589c3d474447e49a7067d6e14da2bc,
}

/**
* @see \App\Http\Controllers\Api\BroadcastCampaignController::cancel
* @see app/Http/Controllers/Api/BroadcastCampaignController.php:101
* @route '/api/mobile/broadcast-campaigns/{broadcastCampaign}/cancel'
*/
const cancel5591e72556ee8925f9fbd37e3604e042 = (args: { broadcastCampaign: number | { id: number } } | [broadcastCampaign: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: cancel5591e72556ee8925f9fbd37e3604e042.url(args, options),
    method: 'post',
})

cancel5591e72556ee8925f9fbd37e3604e042.definition = {
    methods: ["post"],
    url: '/api/mobile/broadcast-campaigns/{broadcastCampaign}/cancel',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\BroadcastCampaignController::cancel
* @see app/Http/Controllers/Api/BroadcastCampaignController.php:101
* @route '/api/mobile/broadcast-campaigns/{broadcastCampaign}/cancel'
*/
cancel5591e72556ee8925f9fbd37e3604e042.url = (args: { broadcastCampaign: number | { id: number } } | [broadcastCampaign: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { broadcastCampaign: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { broadcastCampaign: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            broadcastCampaign: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        broadcastCampaign: typeof args.broadcastCampaign === 'object'
        ? args.broadcastCampaign.id
        : args.broadcastCampaign,
    }

    return cancel5591e72556ee8925f9fbd37e3604e042.definition.url
            .replace('{broadcastCampaign}', parsedArgs.broadcastCampaign.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\BroadcastCampaignController::cancel
* @see app/Http/Controllers/Api/BroadcastCampaignController.php:101
* @route '/api/mobile/broadcast-campaigns/{broadcastCampaign}/cancel'
*/
cancel5591e72556ee8925f9fbd37e3604e042.post = (args: { broadcastCampaign: number | { id: number } } | [broadcastCampaign: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: cancel5591e72556ee8925f9fbd37e3604e042.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\BroadcastCampaignController::cancel
* @see app/Http/Controllers/Api/BroadcastCampaignController.php:101
* @route '/api/mobile/broadcast-campaigns/{broadcastCampaign}/cancel'
*/
const cancel5591e72556ee8925f9fbd37e3604e042Form = (args: { broadcastCampaign: number | { id: number } } | [broadcastCampaign: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: cancel5591e72556ee8925f9fbd37e3604e042.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\BroadcastCampaignController::cancel
* @see app/Http/Controllers/Api/BroadcastCampaignController.php:101
* @route '/api/mobile/broadcast-campaigns/{broadcastCampaign}/cancel'
*/
cancel5591e72556ee8925f9fbd37e3604e042Form.post = (args: { broadcastCampaign: number | { id: number } } | [broadcastCampaign: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: cancel5591e72556ee8925f9fbd37e3604e042.url(args, options),
    method: 'post',
})

cancel5591e72556ee8925f9fbd37e3604e042.form = cancel5591e72556ee8925f9fbd37e3604e042Form
/**
* @see \App\Http\Controllers\Api\BroadcastCampaignController::cancel
* @see app/Http/Controllers/Api/BroadcastCampaignController.php:101
* @route '/api/broadcast-campaigns/{broadcastCampaign}/cancel'
*/
const cancelf88fd546f7b2b0f4ad69bedc359b6b58 = (args: { broadcastCampaign: number | { id: number } } | [broadcastCampaign: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: cancelf88fd546f7b2b0f4ad69bedc359b6b58.url(args, options),
    method: 'post',
})

cancelf88fd546f7b2b0f4ad69bedc359b6b58.definition = {
    methods: ["post"],
    url: '/api/broadcast-campaigns/{broadcastCampaign}/cancel',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\BroadcastCampaignController::cancel
* @see app/Http/Controllers/Api/BroadcastCampaignController.php:101
* @route '/api/broadcast-campaigns/{broadcastCampaign}/cancel'
*/
cancelf88fd546f7b2b0f4ad69bedc359b6b58.url = (args: { broadcastCampaign: number | { id: number } } | [broadcastCampaign: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { broadcastCampaign: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { broadcastCampaign: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            broadcastCampaign: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        broadcastCampaign: typeof args.broadcastCampaign === 'object'
        ? args.broadcastCampaign.id
        : args.broadcastCampaign,
    }

    return cancelf88fd546f7b2b0f4ad69bedc359b6b58.definition.url
            .replace('{broadcastCampaign}', parsedArgs.broadcastCampaign.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\BroadcastCampaignController::cancel
* @see app/Http/Controllers/Api/BroadcastCampaignController.php:101
* @route '/api/broadcast-campaigns/{broadcastCampaign}/cancel'
*/
cancelf88fd546f7b2b0f4ad69bedc359b6b58.post = (args: { broadcastCampaign: number | { id: number } } | [broadcastCampaign: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: cancelf88fd546f7b2b0f4ad69bedc359b6b58.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\BroadcastCampaignController::cancel
* @see app/Http/Controllers/Api/BroadcastCampaignController.php:101
* @route '/api/broadcast-campaigns/{broadcastCampaign}/cancel'
*/
const cancelf88fd546f7b2b0f4ad69bedc359b6b58Form = (args: { broadcastCampaign: number | { id: number } } | [broadcastCampaign: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: cancelf88fd546f7b2b0f4ad69bedc359b6b58.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\BroadcastCampaignController::cancel
* @see app/Http/Controllers/Api/BroadcastCampaignController.php:101
* @route '/api/broadcast-campaigns/{broadcastCampaign}/cancel'
*/
cancelf88fd546f7b2b0f4ad69bedc359b6b58Form.post = (args: { broadcastCampaign: number | { id: number } } | [broadcastCampaign: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: cancelf88fd546f7b2b0f4ad69bedc359b6b58.url(args, options),
    method: 'post',
})

cancelf88fd546f7b2b0f4ad69bedc359b6b58.form = cancelf88fd546f7b2b0f4ad69bedc359b6b58Form

/**
* Multiple routes resolve to \App\Http\Controllers\Api\BroadcastCampaignController::cancel, so this export is a
* dictionary keyed by URI rather than a callable. Call a specific route with `cancel['<uri>'](...)`,
* or import the route by name from your generated `routes/` directory.
*/
export const cancel = {
    '/api/mobile/broadcast-campaigns/{broadcastCampaign}/cancel': cancel5591e72556ee8925f9fbd37e3604e042,
    '/api/broadcast-campaigns/{broadcastCampaign}/cancel': cancelf88fd546f7b2b0f4ad69bedc359b6b58,
}

const BroadcastCampaignController = { index, store, show, update, destroy, queue, retry, cancel }

export default BroadcastCampaignController