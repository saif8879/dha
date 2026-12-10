import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Api\WhatsAppInstanceController::status
* @see app/Http/Controllers/Api/WhatsAppInstanceController.php:44
* @route '/api/mobile/whatsapp-instances/{instance}/status'
*/
const status62329d0c88993a7fd27f4d33f06cf87f = (args: { instance: number | { id: number } } | [instance: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: status62329d0c88993a7fd27f4d33f06cf87f.url(args, options),
    method: 'get',
})

status62329d0c88993a7fd27f4d33f06cf87f.definition = {
    methods: ["get","head"],
    url: '/api/mobile/whatsapp-instances/{instance}/status',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Api\WhatsAppInstanceController::status
* @see app/Http/Controllers/Api/WhatsAppInstanceController.php:44
* @route '/api/mobile/whatsapp-instances/{instance}/status'
*/
status62329d0c88993a7fd27f4d33f06cf87f.url = (args: { instance: number | { id: number } } | [instance: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { instance: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { instance: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            instance: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        instance: typeof args.instance === 'object'
        ? args.instance.id
        : args.instance,
    }

    return status62329d0c88993a7fd27f4d33f06cf87f.definition.url
            .replace('{instance}', parsedArgs.instance.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\WhatsAppInstanceController::status
* @see app/Http/Controllers/Api/WhatsAppInstanceController.php:44
* @route '/api/mobile/whatsapp-instances/{instance}/status'
*/
status62329d0c88993a7fd27f4d33f06cf87f.get = (args: { instance: number | { id: number } } | [instance: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: status62329d0c88993a7fd27f4d33f06cf87f.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\WhatsAppInstanceController::status
* @see app/Http/Controllers/Api/WhatsAppInstanceController.php:44
* @route '/api/mobile/whatsapp-instances/{instance}/status'
*/
status62329d0c88993a7fd27f4d33f06cf87f.head = (args: { instance: number | { id: number } } | [instance: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: status62329d0c88993a7fd27f4d33f06cf87f.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Api\WhatsAppInstanceController::status
* @see app/Http/Controllers/Api/WhatsAppInstanceController.php:44
* @route '/api/mobile/whatsapp-instances/{instance}/status'
*/
const status62329d0c88993a7fd27f4d33f06cf87fForm = (args: { instance: number | { id: number } } | [instance: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: status62329d0c88993a7fd27f4d33f06cf87f.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\WhatsAppInstanceController::status
* @see app/Http/Controllers/Api/WhatsAppInstanceController.php:44
* @route '/api/mobile/whatsapp-instances/{instance}/status'
*/
status62329d0c88993a7fd27f4d33f06cf87fForm.get = (args: { instance: number | { id: number } } | [instance: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: status62329d0c88993a7fd27f4d33f06cf87f.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\WhatsAppInstanceController::status
* @see app/Http/Controllers/Api/WhatsAppInstanceController.php:44
* @route '/api/mobile/whatsapp-instances/{instance}/status'
*/
status62329d0c88993a7fd27f4d33f06cf87fForm.head = (args: { instance: number | { id: number } } | [instance: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: status62329d0c88993a7fd27f4d33f06cf87f.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

status62329d0c88993a7fd27f4d33f06cf87f.form = status62329d0c88993a7fd27f4d33f06cf87fForm
/**
* @see \App\Http\Controllers\Api\WhatsAppInstanceController::status
* @see app/Http/Controllers/Api/WhatsAppInstanceController.php:44
* @route '/api/whatsapp-instances/{instance}/status'
*/
const status6121e7afebe05c6e6235b0cc3b87007a = (args: { instance: number | { id: number } } | [instance: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: status6121e7afebe05c6e6235b0cc3b87007a.url(args, options),
    method: 'get',
})

status6121e7afebe05c6e6235b0cc3b87007a.definition = {
    methods: ["get","head"],
    url: '/api/whatsapp-instances/{instance}/status',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Api\WhatsAppInstanceController::status
* @see app/Http/Controllers/Api/WhatsAppInstanceController.php:44
* @route '/api/whatsapp-instances/{instance}/status'
*/
status6121e7afebe05c6e6235b0cc3b87007a.url = (args: { instance: number | { id: number } } | [instance: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { instance: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { instance: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            instance: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        instance: typeof args.instance === 'object'
        ? args.instance.id
        : args.instance,
    }

    return status6121e7afebe05c6e6235b0cc3b87007a.definition.url
            .replace('{instance}', parsedArgs.instance.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\WhatsAppInstanceController::status
* @see app/Http/Controllers/Api/WhatsAppInstanceController.php:44
* @route '/api/whatsapp-instances/{instance}/status'
*/
status6121e7afebe05c6e6235b0cc3b87007a.get = (args: { instance: number | { id: number } } | [instance: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: status6121e7afebe05c6e6235b0cc3b87007a.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\WhatsAppInstanceController::status
* @see app/Http/Controllers/Api/WhatsAppInstanceController.php:44
* @route '/api/whatsapp-instances/{instance}/status'
*/
status6121e7afebe05c6e6235b0cc3b87007a.head = (args: { instance: number | { id: number } } | [instance: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: status6121e7afebe05c6e6235b0cc3b87007a.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Api\WhatsAppInstanceController::status
* @see app/Http/Controllers/Api/WhatsAppInstanceController.php:44
* @route '/api/whatsapp-instances/{instance}/status'
*/
const status6121e7afebe05c6e6235b0cc3b87007aForm = (args: { instance: number | { id: number } } | [instance: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: status6121e7afebe05c6e6235b0cc3b87007a.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\WhatsAppInstanceController::status
* @see app/Http/Controllers/Api/WhatsAppInstanceController.php:44
* @route '/api/whatsapp-instances/{instance}/status'
*/
status6121e7afebe05c6e6235b0cc3b87007aForm.get = (args: { instance: number | { id: number } } | [instance: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: status6121e7afebe05c6e6235b0cc3b87007a.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\WhatsAppInstanceController::status
* @see app/Http/Controllers/Api/WhatsAppInstanceController.php:44
* @route '/api/whatsapp-instances/{instance}/status'
*/
status6121e7afebe05c6e6235b0cc3b87007aForm.head = (args: { instance: number | { id: number } } | [instance: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: status6121e7afebe05c6e6235b0cc3b87007a.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

status6121e7afebe05c6e6235b0cc3b87007a.form = status6121e7afebe05c6e6235b0cc3b87007aForm

/**
* Multiple routes resolve to \App\Http\Controllers\Api\WhatsAppInstanceController::status, so this export is a
* dictionary keyed by URI rather than a callable. Call a specific route with `status['<uri>'](...)`,
* or import the route by name from your generated `routes/` directory.
*/
export const status = {
    '/api/mobile/whatsapp-instances/{instance}/status': status62329d0c88993a7fd27f4d33f06cf87f,
    '/api/whatsapp-instances/{instance}/status': status6121e7afebe05c6e6235b0cc3b87007a,
}

/**
* @see \App\Http\Controllers\Api\WhatsAppInstanceController::qr
* @see app/Http/Controllers/Api/WhatsAppInstanceController.php:71
* @route '/api/mobile/whatsapp-instances/{instance}/qr'
*/
const qrf366dd7dfacac8e32d196db98f15c0b7 = (args: { instance: number | { id: number } } | [instance: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: qrf366dd7dfacac8e32d196db98f15c0b7.url(args, options),
    method: 'get',
})

qrf366dd7dfacac8e32d196db98f15c0b7.definition = {
    methods: ["get","head"],
    url: '/api/mobile/whatsapp-instances/{instance}/qr',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Api\WhatsAppInstanceController::qr
* @see app/Http/Controllers/Api/WhatsAppInstanceController.php:71
* @route '/api/mobile/whatsapp-instances/{instance}/qr'
*/
qrf366dd7dfacac8e32d196db98f15c0b7.url = (args: { instance: number | { id: number } } | [instance: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { instance: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { instance: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            instance: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        instance: typeof args.instance === 'object'
        ? args.instance.id
        : args.instance,
    }

    return qrf366dd7dfacac8e32d196db98f15c0b7.definition.url
            .replace('{instance}', parsedArgs.instance.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\WhatsAppInstanceController::qr
* @see app/Http/Controllers/Api/WhatsAppInstanceController.php:71
* @route '/api/mobile/whatsapp-instances/{instance}/qr'
*/
qrf366dd7dfacac8e32d196db98f15c0b7.get = (args: { instance: number | { id: number } } | [instance: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: qrf366dd7dfacac8e32d196db98f15c0b7.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\WhatsAppInstanceController::qr
* @see app/Http/Controllers/Api/WhatsAppInstanceController.php:71
* @route '/api/mobile/whatsapp-instances/{instance}/qr'
*/
qrf366dd7dfacac8e32d196db98f15c0b7.head = (args: { instance: number | { id: number } } | [instance: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: qrf366dd7dfacac8e32d196db98f15c0b7.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Api\WhatsAppInstanceController::qr
* @see app/Http/Controllers/Api/WhatsAppInstanceController.php:71
* @route '/api/mobile/whatsapp-instances/{instance}/qr'
*/
const qrf366dd7dfacac8e32d196db98f15c0b7Form = (args: { instance: number | { id: number } } | [instance: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: qrf366dd7dfacac8e32d196db98f15c0b7.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\WhatsAppInstanceController::qr
* @see app/Http/Controllers/Api/WhatsAppInstanceController.php:71
* @route '/api/mobile/whatsapp-instances/{instance}/qr'
*/
qrf366dd7dfacac8e32d196db98f15c0b7Form.get = (args: { instance: number | { id: number } } | [instance: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: qrf366dd7dfacac8e32d196db98f15c0b7.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\WhatsAppInstanceController::qr
* @see app/Http/Controllers/Api/WhatsAppInstanceController.php:71
* @route '/api/mobile/whatsapp-instances/{instance}/qr'
*/
qrf366dd7dfacac8e32d196db98f15c0b7Form.head = (args: { instance: number | { id: number } } | [instance: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: qrf366dd7dfacac8e32d196db98f15c0b7.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

qrf366dd7dfacac8e32d196db98f15c0b7.form = qrf366dd7dfacac8e32d196db98f15c0b7Form
/**
* @see \App\Http\Controllers\Api\WhatsAppInstanceController::qr
* @see app/Http/Controllers/Api/WhatsAppInstanceController.php:71
* @route '/api/whatsapp-instances/{instance}/qr'
*/
const qr96b8188ed93ddd2357d755596bd2a6cc = (args: { instance: number | { id: number } } | [instance: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: qr96b8188ed93ddd2357d755596bd2a6cc.url(args, options),
    method: 'get',
})

qr96b8188ed93ddd2357d755596bd2a6cc.definition = {
    methods: ["get","head"],
    url: '/api/whatsapp-instances/{instance}/qr',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Api\WhatsAppInstanceController::qr
* @see app/Http/Controllers/Api/WhatsAppInstanceController.php:71
* @route '/api/whatsapp-instances/{instance}/qr'
*/
qr96b8188ed93ddd2357d755596bd2a6cc.url = (args: { instance: number | { id: number } } | [instance: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { instance: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { instance: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            instance: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        instance: typeof args.instance === 'object'
        ? args.instance.id
        : args.instance,
    }

    return qr96b8188ed93ddd2357d755596bd2a6cc.definition.url
            .replace('{instance}', parsedArgs.instance.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\WhatsAppInstanceController::qr
* @see app/Http/Controllers/Api/WhatsAppInstanceController.php:71
* @route '/api/whatsapp-instances/{instance}/qr'
*/
qr96b8188ed93ddd2357d755596bd2a6cc.get = (args: { instance: number | { id: number } } | [instance: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: qr96b8188ed93ddd2357d755596bd2a6cc.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\WhatsAppInstanceController::qr
* @see app/Http/Controllers/Api/WhatsAppInstanceController.php:71
* @route '/api/whatsapp-instances/{instance}/qr'
*/
qr96b8188ed93ddd2357d755596bd2a6cc.head = (args: { instance: number | { id: number } } | [instance: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: qr96b8188ed93ddd2357d755596bd2a6cc.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Api\WhatsAppInstanceController::qr
* @see app/Http/Controllers/Api/WhatsAppInstanceController.php:71
* @route '/api/whatsapp-instances/{instance}/qr'
*/
const qr96b8188ed93ddd2357d755596bd2a6ccForm = (args: { instance: number | { id: number } } | [instance: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: qr96b8188ed93ddd2357d755596bd2a6cc.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\WhatsAppInstanceController::qr
* @see app/Http/Controllers/Api/WhatsAppInstanceController.php:71
* @route '/api/whatsapp-instances/{instance}/qr'
*/
qr96b8188ed93ddd2357d755596bd2a6ccForm.get = (args: { instance: number | { id: number } } | [instance: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: qr96b8188ed93ddd2357d755596bd2a6cc.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\WhatsAppInstanceController::qr
* @see app/Http/Controllers/Api/WhatsAppInstanceController.php:71
* @route '/api/whatsapp-instances/{instance}/qr'
*/
qr96b8188ed93ddd2357d755596bd2a6ccForm.head = (args: { instance: number | { id: number } } | [instance: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: qr96b8188ed93ddd2357d755596bd2a6cc.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

qr96b8188ed93ddd2357d755596bd2a6cc.form = qr96b8188ed93ddd2357d755596bd2a6ccForm

/**
* Multiple routes resolve to \App\Http\Controllers\Api\WhatsAppInstanceController::qr, so this export is a
* dictionary keyed by URI rather than a callable. Call a specific route with `qr['<uri>'](...)`,
* or import the route by name from your generated `routes/` directory.
*/
export const qr = {
    '/api/mobile/whatsapp-instances/{instance}/qr': qrf366dd7dfacac8e32d196db98f15c0b7,
    '/api/whatsapp-instances/{instance}/qr': qr96b8188ed93ddd2357d755596bd2a6cc,
}

/**
* @see \App\Http\Controllers\Api\WhatsAppInstanceController::store
* @see app/Http/Controllers/Api/WhatsAppInstanceController.php:15
* @route '/api/mobile/whatsapp-instances'
*/
const storec38e01a1d8678e02d33b9219c8bcf280 = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: storec38e01a1d8678e02d33b9219c8bcf280.url(options),
    method: 'post',
})

storec38e01a1d8678e02d33b9219c8bcf280.definition = {
    methods: ["post"],
    url: '/api/mobile/whatsapp-instances',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\WhatsAppInstanceController::store
* @see app/Http/Controllers/Api/WhatsAppInstanceController.php:15
* @route '/api/mobile/whatsapp-instances'
*/
storec38e01a1d8678e02d33b9219c8bcf280.url = (options?: RouteQueryOptions) => {
    return storec38e01a1d8678e02d33b9219c8bcf280.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\WhatsAppInstanceController::store
* @see app/Http/Controllers/Api/WhatsAppInstanceController.php:15
* @route '/api/mobile/whatsapp-instances'
*/
storec38e01a1d8678e02d33b9219c8bcf280.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: storec38e01a1d8678e02d33b9219c8bcf280.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\WhatsAppInstanceController::store
* @see app/Http/Controllers/Api/WhatsAppInstanceController.php:15
* @route '/api/mobile/whatsapp-instances'
*/
const storec38e01a1d8678e02d33b9219c8bcf280Form = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: storec38e01a1d8678e02d33b9219c8bcf280.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\WhatsAppInstanceController::store
* @see app/Http/Controllers/Api/WhatsAppInstanceController.php:15
* @route '/api/mobile/whatsapp-instances'
*/
storec38e01a1d8678e02d33b9219c8bcf280Form.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: storec38e01a1d8678e02d33b9219c8bcf280.url(options),
    method: 'post',
})

storec38e01a1d8678e02d33b9219c8bcf280.form = storec38e01a1d8678e02d33b9219c8bcf280Form
/**
* @see \App\Http\Controllers\Api\WhatsAppInstanceController::store
* @see app/Http/Controllers/Api/WhatsAppInstanceController.php:15
* @route '/api/whatsapp-instances'
*/
const store2640e86d3dd2dc90e5541cd661aaf991 = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store2640e86d3dd2dc90e5541cd661aaf991.url(options),
    method: 'post',
})

store2640e86d3dd2dc90e5541cd661aaf991.definition = {
    methods: ["post"],
    url: '/api/whatsapp-instances',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\WhatsAppInstanceController::store
* @see app/Http/Controllers/Api/WhatsAppInstanceController.php:15
* @route '/api/whatsapp-instances'
*/
store2640e86d3dd2dc90e5541cd661aaf991.url = (options?: RouteQueryOptions) => {
    return store2640e86d3dd2dc90e5541cd661aaf991.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\WhatsAppInstanceController::store
* @see app/Http/Controllers/Api/WhatsAppInstanceController.php:15
* @route '/api/whatsapp-instances'
*/
store2640e86d3dd2dc90e5541cd661aaf991.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store2640e86d3dd2dc90e5541cd661aaf991.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\WhatsAppInstanceController::store
* @see app/Http/Controllers/Api/WhatsAppInstanceController.php:15
* @route '/api/whatsapp-instances'
*/
const store2640e86d3dd2dc90e5541cd661aaf991Form = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store2640e86d3dd2dc90e5541cd661aaf991.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\WhatsAppInstanceController::store
* @see app/Http/Controllers/Api/WhatsAppInstanceController.php:15
* @route '/api/whatsapp-instances'
*/
store2640e86d3dd2dc90e5541cd661aaf991Form.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store2640e86d3dd2dc90e5541cd661aaf991.url(options),
    method: 'post',
})

store2640e86d3dd2dc90e5541cd661aaf991.form = store2640e86d3dd2dc90e5541cd661aaf991Form

/**
* Multiple routes resolve to \App\Http\Controllers\Api\WhatsAppInstanceController::store, so this export is a
* dictionary keyed by URI rather than a callable. Call a specific route with `store['<uri>'](...)`,
* or import the route by name from your generated `routes/` directory.
*/
export const store = {
    '/api/mobile/whatsapp-instances': storec38e01a1d8678e02d33b9219c8bcf280,
    '/api/whatsapp-instances': store2640e86d3dd2dc90e5541cd661aaf991,
}

/**
* @see \App\Http\Controllers\Api\WhatsAppInstanceController::logout
* @see app/Http/Controllers/Api/WhatsAppInstanceController.php:78
* @route '/api/mobile/whatsapp-instances/{instance}/logout'
*/
const logout6f54fafed0778235005c4e53ecc43481 = (args: { instance: number | { id: number } } | [instance: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: logout6f54fafed0778235005c4e53ecc43481.url(args, options),
    method: 'post',
})

logout6f54fafed0778235005c4e53ecc43481.definition = {
    methods: ["post"],
    url: '/api/mobile/whatsapp-instances/{instance}/logout',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\WhatsAppInstanceController::logout
* @see app/Http/Controllers/Api/WhatsAppInstanceController.php:78
* @route '/api/mobile/whatsapp-instances/{instance}/logout'
*/
logout6f54fafed0778235005c4e53ecc43481.url = (args: { instance: number | { id: number } } | [instance: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { instance: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { instance: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            instance: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        instance: typeof args.instance === 'object'
        ? args.instance.id
        : args.instance,
    }

    return logout6f54fafed0778235005c4e53ecc43481.definition.url
            .replace('{instance}', parsedArgs.instance.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\WhatsAppInstanceController::logout
* @see app/Http/Controllers/Api/WhatsAppInstanceController.php:78
* @route '/api/mobile/whatsapp-instances/{instance}/logout'
*/
logout6f54fafed0778235005c4e53ecc43481.post = (args: { instance: number | { id: number } } | [instance: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: logout6f54fafed0778235005c4e53ecc43481.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\WhatsAppInstanceController::logout
* @see app/Http/Controllers/Api/WhatsAppInstanceController.php:78
* @route '/api/mobile/whatsapp-instances/{instance}/logout'
*/
const logout6f54fafed0778235005c4e53ecc43481Form = (args: { instance: number | { id: number } } | [instance: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: logout6f54fafed0778235005c4e53ecc43481.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\WhatsAppInstanceController::logout
* @see app/Http/Controllers/Api/WhatsAppInstanceController.php:78
* @route '/api/mobile/whatsapp-instances/{instance}/logout'
*/
logout6f54fafed0778235005c4e53ecc43481Form.post = (args: { instance: number | { id: number } } | [instance: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: logout6f54fafed0778235005c4e53ecc43481.url(args, options),
    method: 'post',
})

logout6f54fafed0778235005c4e53ecc43481.form = logout6f54fafed0778235005c4e53ecc43481Form
/**
* @see \App\Http\Controllers\Api\WhatsAppInstanceController::logout
* @see app/Http/Controllers/Api/WhatsAppInstanceController.php:78
* @route '/api/whatsapp-instances/{instance}/logout'
*/
const logoute803a6263c951442e1c9a86fab51030b = (args: { instance: number | { id: number } } | [instance: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: logoute803a6263c951442e1c9a86fab51030b.url(args, options),
    method: 'post',
})

logoute803a6263c951442e1c9a86fab51030b.definition = {
    methods: ["post"],
    url: '/api/whatsapp-instances/{instance}/logout',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\WhatsAppInstanceController::logout
* @see app/Http/Controllers/Api/WhatsAppInstanceController.php:78
* @route '/api/whatsapp-instances/{instance}/logout'
*/
logoute803a6263c951442e1c9a86fab51030b.url = (args: { instance: number | { id: number } } | [instance: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { instance: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { instance: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            instance: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        instance: typeof args.instance === 'object'
        ? args.instance.id
        : args.instance,
    }

    return logoute803a6263c951442e1c9a86fab51030b.definition.url
            .replace('{instance}', parsedArgs.instance.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\WhatsAppInstanceController::logout
* @see app/Http/Controllers/Api/WhatsAppInstanceController.php:78
* @route '/api/whatsapp-instances/{instance}/logout'
*/
logoute803a6263c951442e1c9a86fab51030b.post = (args: { instance: number | { id: number } } | [instance: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: logoute803a6263c951442e1c9a86fab51030b.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\WhatsAppInstanceController::logout
* @see app/Http/Controllers/Api/WhatsAppInstanceController.php:78
* @route '/api/whatsapp-instances/{instance}/logout'
*/
const logoute803a6263c951442e1c9a86fab51030bForm = (args: { instance: number | { id: number } } | [instance: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: logoute803a6263c951442e1c9a86fab51030b.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\WhatsAppInstanceController::logout
* @see app/Http/Controllers/Api/WhatsAppInstanceController.php:78
* @route '/api/whatsapp-instances/{instance}/logout'
*/
logoute803a6263c951442e1c9a86fab51030bForm.post = (args: { instance: number | { id: number } } | [instance: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: logoute803a6263c951442e1c9a86fab51030b.url(args, options),
    method: 'post',
})

logoute803a6263c951442e1c9a86fab51030b.form = logoute803a6263c951442e1c9a86fab51030bForm

/**
* Multiple routes resolve to \App\Http\Controllers\Api\WhatsAppInstanceController::logout, so this export is a
* dictionary keyed by URI rather than a callable. Call a specific route with `logout['<uri>'](...)`,
* or import the route by name from your generated `routes/` directory.
*/
export const logout = {
    '/api/mobile/whatsapp-instances/{instance}/logout': logout6f54fafed0778235005c4e53ecc43481,
    '/api/whatsapp-instances/{instance}/logout': logoute803a6263c951442e1c9a86fab51030b,
}

/**
* @see \App\Http\Controllers\Api\WhatsAppInstanceController::destroy
* @see app/Http/Controllers/Api/WhatsAppInstanceController.php:95
* @route '/api/mobile/whatsapp-instances/{instance}'
*/
const destroy4c6698fa2ee7ccec4587be91788e99c0 = (args: { instance: number | { id: number } } | [instance: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy4c6698fa2ee7ccec4587be91788e99c0.url(args, options),
    method: 'delete',
})

destroy4c6698fa2ee7ccec4587be91788e99c0.definition = {
    methods: ["delete"],
    url: '/api/mobile/whatsapp-instances/{instance}',
} satisfies RouteDefinition<["delete"]>

/**
* @see \App\Http\Controllers\Api\WhatsAppInstanceController::destroy
* @see app/Http/Controllers/Api/WhatsAppInstanceController.php:95
* @route '/api/mobile/whatsapp-instances/{instance}'
*/
destroy4c6698fa2ee7ccec4587be91788e99c0.url = (args: { instance: number | { id: number } } | [instance: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { instance: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { instance: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            instance: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        instance: typeof args.instance === 'object'
        ? args.instance.id
        : args.instance,
    }

    return destroy4c6698fa2ee7ccec4587be91788e99c0.definition.url
            .replace('{instance}', parsedArgs.instance.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\WhatsAppInstanceController::destroy
* @see app/Http/Controllers/Api/WhatsAppInstanceController.php:95
* @route '/api/mobile/whatsapp-instances/{instance}'
*/
destroy4c6698fa2ee7ccec4587be91788e99c0.delete = (args: { instance: number | { id: number } } | [instance: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy4c6698fa2ee7ccec4587be91788e99c0.url(args, options),
    method: 'delete',
})

/**
* @see \App\Http\Controllers\Api\WhatsAppInstanceController::destroy
* @see app/Http/Controllers/Api/WhatsAppInstanceController.php:95
* @route '/api/mobile/whatsapp-instances/{instance}'
*/
const destroy4c6698fa2ee7ccec4587be91788e99c0Form = (args: { instance: number | { id: number } } | [instance: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroy4c6698fa2ee7ccec4587be91788e99c0.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\WhatsAppInstanceController::destroy
* @see app/Http/Controllers/Api/WhatsAppInstanceController.php:95
* @route '/api/mobile/whatsapp-instances/{instance}'
*/
destroy4c6698fa2ee7ccec4587be91788e99c0Form.delete = (args: { instance: number | { id: number } } | [instance: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroy4c6698fa2ee7ccec4587be91788e99c0.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

destroy4c6698fa2ee7ccec4587be91788e99c0.form = destroy4c6698fa2ee7ccec4587be91788e99c0Form
/**
* @see \App\Http\Controllers\Api\WhatsAppInstanceController::destroy
* @see app/Http/Controllers/Api/WhatsAppInstanceController.php:95
* @route '/api/whatsapp-instances/{instance}'
*/
const destroyee7743793448810c3231d406420f1a2e = (args: { instance: number | { id: number } } | [instance: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroyee7743793448810c3231d406420f1a2e.url(args, options),
    method: 'delete',
})

destroyee7743793448810c3231d406420f1a2e.definition = {
    methods: ["delete"],
    url: '/api/whatsapp-instances/{instance}',
} satisfies RouteDefinition<["delete"]>

/**
* @see \App\Http\Controllers\Api\WhatsAppInstanceController::destroy
* @see app/Http/Controllers/Api/WhatsAppInstanceController.php:95
* @route '/api/whatsapp-instances/{instance}'
*/
destroyee7743793448810c3231d406420f1a2e.url = (args: { instance: number | { id: number } } | [instance: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { instance: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { instance: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            instance: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        instance: typeof args.instance === 'object'
        ? args.instance.id
        : args.instance,
    }

    return destroyee7743793448810c3231d406420f1a2e.definition.url
            .replace('{instance}', parsedArgs.instance.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\WhatsAppInstanceController::destroy
* @see app/Http/Controllers/Api/WhatsAppInstanceController.php:95
* @route '/api/whatsapp-instances/{instance}'
*/
destroyee7743793448810c3231d406420f1a2e.delete = (args: { instance: number | { id: number } } | [instance: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroyee7743793448810c3231d406420f1a2e.url(args, options),
    method: 'delete',
})

/**
* @see \App\Http\Controllers\Api\WhatsAppInstanceController::destroy
* @see app/Http/Controllers/Api/WhatsAppInstanceController.php:95
* @route '/api/whatsapp-instances/{instance}'
*/
const destroyee7743793448810c3231d406420f1a2eForm = (args: { instance: number | { id: number } } | [instance: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroyee7743793448810c3231d406420f1a2e.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\WhatsAppInstanceController::destroy
* @see app/Http/Controllers/Api/WhatsAppInstanceController.php:95
* @route '/api/whatsapp-instances/{instance}'
*/
destroyee7743793448810c3231d406420f1a2eForm.delete = (args: { instance: number | { id: number } } | [instance: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: destroyee7743793448810c3231d406420f1a2e.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

destroyee7743793448810c3231d406420f1a2e.form = destroyee7743793448810c3231d406420f1a2eForm

/**
* Multiple routes resolve to \App\Http\Controllers\Api\WhatsAppInstanceController::destroy, so this export is a
* dictionary keyed by URI rather than a callable. Call a specific route with `destroy['<uri>'](...)`,
* or import the route by name from your generated `routes/` directory.
*/
export const destroy = {
    '/api/mobile/whatsapp-instances/{instance}': destroy4c6698fa2ee7ccec4587be91788e99c0,
    '/api/whatsapp-instances/{instance}': destroyee7743793448810c3231d406420f1a2e,
}

const WhatsAppInstanceController = { status, qr, store, logout, destroy }

export default WhatsAppInstanceController