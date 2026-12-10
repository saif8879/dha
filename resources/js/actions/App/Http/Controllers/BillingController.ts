import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\BillingController::quote
* @see app/Http/Controllers/BillingController.php:38
* @route '/api/mobile/billing/quote'
*/
const quote244c7d1c2495f6bc4d16adae7529077c = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: quote244c7d1c2495f6bc4d16adae7529077c.url(options),
    method: 'post',
})

quote244c7d1c2495f6bc4d16adae7529077c.definition = {
    methods: ["post"],
    url: '/api/mobile/billing/quote',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\BillingController::quote
* @see app/Http/Controllers/BillingController.php:38
* @route '/api/mobile/billing/quote'
*/
quote244c7d1c2495f6bc4d16adae7529077c.url = (options?: RouteQueryOptions) => {
    return quote244c7d1c2495f6bc4d16adae7529077c.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\BillingController::quote
* @see app/Http/Controllers/BillingController.php:38
* @route '/api/mobile/billing/quote'
*/
quote244c7d1c2495f6bc4d16adae7529077c.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: quote244c7d1c2495f6bc4d16adae7529077c.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\BillingController::quote
* @see app/Http/Controllers/BillingController.php:38
* @route '/api/mobile/billing/quote'
*/
const quote244c7d1c2495f6bc4d16adae7529077cForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: quote244c7d1c2495f6bc4d16adae7529077c.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\BillingController::quote
* @see app/Http/Controllers/BillingController.php:38
* @route '/api/mobile/billing/quote'
*/
quote244c7d1c2495f6bc4d16adae7529077cForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: quote244c7d1c2495f6bc4d16adae7529077c.url(options),
    method: 'post',
})

quote244c7d1c2495f6bc4d16adae7529077c.form = quote244c7d1c2495f6bc4d16adae7529077cForm
/**
* @see \App\Http\Controllers\BillingController::quote
* @see app/Http/Controllers/BillingController.php:38
* @route '/billing/quote'
*/
const quotea8a9b63b9cb5bd0433a8d67262f602c0 = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: quotea8a9b63b9cb5bd0433a8d67262f602c0.url(options),
    method: 'post',
})

quotea8a9b63b9cb5bd0433a8d67262f602c0.definition = {
    methods: ["post"],
    url: '/billing/quote',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\BillingController::quote
* @see app/Http/Controllers/BillingController.php:38
* @route '/billing/quote'
*/
quotea8a9b63b9cb5bd0433a8d67262f602c0.url = (options?: RouteQueryOptions) => {
    return quotea8a9b63b9cb5bd0433a8d67262f602c0.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\BillingController::quote
* @see app/Http/Controllers/BillingController.php:38
* @route '/billing/quote'
*/
quotea8a9b63b9cb5bd0433a8d67262f602c0.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: quotea8a9b63b9cb5bd0433a8d67262f602c0.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\BillingController::quote
* @see app/Http/Controllers/BillingController.php:38
* @route '/billing/quote'
*/
const quotea8a9b63b9cb5bd0433a8d67262f602c0Form = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: quotea8a9b63b9cb5bd0433a8d67262f602c0.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\BillingController::quote
* @see app/Http/Controllers/BillingController.php:38
* @route '/billing/quote'
*/
quotea8a9b63b9cb5bd0433a8d67262f602c0Form.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: quotea8a9b63b9cb5bd0433a8d67262f602c0.url(options),
    method: 'post',
})

quotea8a9b63b9cb5bd0433a8d67262f602c0.form = quotea8a9b63b9cb5bd0433a8d67262f602c0Form

/**
* Multiple routes resolve to \App\Http\Controllers\BillingController::quote, so this export is a
* dictionary keyed by URI rather than a callable. Call a specific route with `quote['<uri>'](...)`,
* or import the route by name from your generated `routes/` directory.
*/
export const quote = {
    '/api/mobile/billing/quote': quote244c7d1c2495f6bc4d16adae7529077c,
    '/billing/quote': quotea8a9b63b9cb5bd0433a8d67262f602c0,
}

/**
* @see \App\Http\Controllers\BillingController::checkout
* @see app/Http/Controllers/BillingController.php:48
* @route '/api/mobile/billing/checkout'
*/
const checkoutd11926b8c67341a26102d5c2efbcfa5b = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: checkoutd11926b8c67341a26102d5c2efbcfa5b.url(options),
    method: 'post',
})

checkoutd11926b8c67341a26102d5c2efbcfa5b.definition = {
    methods: ["post"],
    url: '/api/mobile/billing/checkout',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\BillingController::checkout
* @see app/Http/Controllers/BillingController.php:48
* @route '/api/mobile/billing/checkout'
*/
checkoutd11926b8c67341a26102d5c2efbcfa5b.url = (options?: RouteQueryOptions) => {
    return checkoutd11926b8c67341a26102d5c2efbcfa5b.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\BillingController::checkout
* @see app/Http/Controllers/BillingController.php:48
* @route '/api/mobile/billing/checkout'
*/
checkoutd11926b8c67341a26102d5c2efbcfa5b.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: checkoutd11926b8c67341a26102d5c2efbcfa5b.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\BillingController::checkout
* @see app/Http/Controllers/BillingController.php:48
* @route '/api/mobile/billing/checkout'
*/
const checkoutd11926b8c67341a26102d5c2efbcfa5bForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: checkoutd11926b8c67341a26102d5c2efbcfa5b.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\BillingController::checkout
* @see app/Http/Controllers/BillingController.php:48
* @route '/api/mobile/billing/checkout'
*/
checkoutd11926b8c67341a26102d5c2efbcfa5bForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: checkoutd11926b8c67341a26102d5c2efbcfa5b.url(options),
    method: 'post',
})

checkoutd11926b8c67341a26102d5c2efbcfa5b.form = checkoutd11926b8c67341a26102d5c2efbcfa5bForm
/**
* @see \App\Http\Controllers\BillingController::checkout
* @see app/Http/Controllers/BillingController.php:48
* @route '/billing/checkout'
*/
const checkoutbb0097c9083b9cfaddbeb38a4b48788a = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: checkoutbb0097c9083b9cfaddbeb38a4b48788a.url(options),
    method: 'post',
})

checkoutbb0097c9083b9cfaddbeb38a4b48788a.definition = {
    methods: ["post"],
    url: '/billing/checkout',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\BillingController::checkout
* @see app/Http/Controllers/BillingController.php:48
* @route '/billing/checkout'
*/
checkoutbb0097c9083b9cfaddbeb38a4b48788a.url = (options?: RouteQueryOptions) => {
    return checkoutbb0097c9083b9cfaddbeb38a4b48788a.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\BillingController::checkout
* @see app/Http/Controllers/BillingController.php:48
* @route '/billing/checkout'
*/
checkoutbb0097c9083b9cfaddbeb38a4b48788a.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: checkoutbb0097c9083b9cfaddbeb38a4b48788a.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\BillingController::checkout
* @see app/Http/Controllers/BillingController.php:48
* @route '/billing/checkout'
*/
const checkoutbb0097c9083b9cfaddbeb38a4b48788aForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: checkoutbb0097c9083b9cfaddbeb38a4b48788a.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\BillingController::checkout
* @see app/Http/Controllers/BillingController.php:48
* @route '/billing/checkout'
*/
checkoutbb0097c9083b9cfaddbeb38a4b48788aForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: checkoutbb0097c9083b9cfaddbeb38a4b48788a.url(options),
    method: 'post',
})

checkoutbb0097c9083b9cfaddbeb38a4b48788a.form = checkoutbb0097c9083b9cfaddbeb38a4b48788aForm

/**
* Multiple routes resolve to \App\Http\Controllers\BillingController::checkout, so this export is a
* dictionary keyed by URI rather than a callable. Call a specific route with `checkout['<uri>'](...)`,
* or import the route by name from your generated `routes/` directory.
*/
export const checkout = {
    '/api/mobile/billing/checkout': checkoutd11926b8c67341a26102d5c2efbcfa5b,
    '/billing/checkout': checkoutbb0097c9083b9cfaddbeb38a4b48788a,
}

/**
* @see \App\Http\Controllers\BillingController::paymentStatus
* @see app/Http/Controllers/BillingController.php:64
* @route '/api/mobile/billing/payments/{payment}/status'
*/
const paymentStatusddbc5d6a49d5ae6c39b55e258022fa8e = (args: { payment: string | { public_id: string } } | [payment: string | { public_id: string } ] | string | { public_id: string }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: paymentStatusddbc5d6a49d5ae6c39b55e258022fa8e.url(args, options),
    method: 'get',
})

paymentStatusddbc5d6a49d5ae6c39b55e258022fa8e.definition = {
    methods: ["get","head"],
    url: '/api/mobile/billing/payments/{payment}/status',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\BillingController::paymentStatus
* @see app/Http/Controllers/BillingController.php:64
* @route '/api/mobile/billing/payments/{payment}/status'
*/
paymentStatusddbc5d6a49d5ae6c39b55e258022fa8e.url = (args: { payment: string | { public_id: string } } | [payment: string | { public_id: string } ] | string | { public_id: string }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { payment: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'public_id' in args) {
        args = { payment: args.public_id }
    }

    if (Array.isArray(args)) {
        args = {
            payment: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        payment: typeof args.payment === 'object'
        ? args.payment.public_id
        : args.payment,
    }

    return paymentStatusddbc5d6a49d5ae6c39b55e258022fa8e.definition.url
            .replace('{payment}', parsedArgs.payment.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\BillingController::paymentStatus
* @see app/Http/Controllers/BillingController.php:64
* @route '/api/mobile/billing/payments/{payment}/status'
*/
paymentStatusddbc5d6a49d5ae6c39b55e258022fa8e.get = (args: { payment: string | { public_id: string } } | [payment: string | { public_id: string } ] | string | { public_id: string }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: paymentStatusddbc5d6a49d5ae6c39b55e258022fa8e.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\BillingController::paymentStatus
* @see app/Http/Controllers/BillingController.php:64
* @route '/api/mobile/billing/payments/{payment}/status'
*/
paymentStatusddbc5d6a49d5ae6c39b55e258022fa8e.head = (args: { payment: string | { public_id: string } } | [payment: string | { public_id: string } ] | string | { public_id: string }, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: paymentStatusddbc5d6a49d5ae6c39b55e258022fa8e.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\BillingController::paymentStatus
* @see app/Http/Controllers/BillingController.php:64
* @route '/api/mobile/billing/payments/{payment}/status'
*/
const paymentStatusddbc5d6a49d5ae6c39b55e258022fa8eForm = (args: { payment: string | { public_id: string } } | [payment: string | { public_id: string } ] | string | { public_id: string }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: paymentStatusddbc5d6a49d5ae6c39b55e258022fa8e.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\BillingController::paymentStatus
* @see app/Http/Controllers/BillingController.php:64
* @route '/api/mobile/billing/payments/{payment}/status'
*/
paymentStatusddbc5d6a49d5ae6c39b55e258022fa8eForm.get = (args: { payment: string | { public_id: string } } | [payment: string | { public_id: string } ] | string | { public_id: string }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: paymentStatusddbc5d6a49d5ae6c39b55e258022fa8e.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\BillingController::paymentStatus
* @see app/Http/Controllers/BillingController.php:64
* @route '/api/mobile/billing/payments/{payment}/status'
*/
paymentStatusddbc5d6a49d5ae6c39b55e258022fa8eForm.head = (args: { payment: string | { public_id: string } } | [payment: string | { public_id: string } ] | string | { public_id: string }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: paymentStatusddbc5d6a49d5ae6c39b55e258022fa8e.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

paymentStatusddbc5d6a49d5ae6c39b55e258022fa8e.form = paymentStatusddbc5d6a49d5ae6c39b55e258022fa8eForm
/**
* @see \App\Http\Controllers\BillingController::paymentStatus
* @see app/Http/Controllers/BillingController.php:64
* @route '/billing/payments/{payment}/status'
*/
const paymentStatus89674afbf99f54006a3d699b409f8e28 = (args: { payment: string | { public_id: string } } | [payment: string | { public_id: string } ] | string | { public_id: string }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: paymentStatus89674afbf99f54006a3d699b409f8e28.url(args, options),
    method: 'get',
})

paymentStatus89674afbf99f54006a3d699b409f8e28.definition = {
    methods: ["get","head"],
    url: '/billing/payments/{payment}/status',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\BillingController::paymentStatus
* @see app/Http/Controllers/BillingController.php:64
* @route '/billing/payments/{payment}/status'
*/
paymentStatus89674afbf99f54006a3d699b409f8e28.url = (args: { payment: string | { public_id: string } } | [payment: string | { public_id: string } ] | string | { public_id: string }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { payment: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'public_id' in args) {
        args = { payment: args.public_id }
    }

    if (Array.isArray(args)) {
        args = {
            payment: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        payment: typeof args.payment === 'object'
        ? args.payment.public_id
        : args.payment,
    }

    return paymentStatus89674afbf99f54006a3d699b409f8e28.definition.url
            .replace('{payment}', parsedArgs.payment.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\BillingController::paymentStatus
* @see app/Http/Controllers/BillingController.php:64
* @route '/billing/payments/{payment}/status'
*/
paymentStatus89674afbf99f54006a3d699b409f8e28.get = (args: { payment: string | { public_id: string } } | [payment: string | { public_id: string } ] | string | { public_id: string }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: paymentStatus89674afbf99f54006a3d699b409f8e28.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\BillingController::paymentStatus
* @see app/Http/Controllers/BillingController.php:64
* @route '/billing/payments/{payment}/status'
*/
paymentStatus89674afbf99f54006a3d699b409f8e28.head = (args: { payment: string | { public_id: string } } | [payment: string | { public_id: string } ] | string | { public_id: string }, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: paymentStatus89674afbf99f54006a3d699b409f8e28.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\BillingController::paymentStatus
* @see app/Http/Controllers/BillingController.php:64
* @route '/billing/payments/{payment}/status'
*/
const paymentStatus89674afbf99f54006a3d699b409f8e28Form = (args: { payment: string | { public_id: string } } | [payment: string | { public_id: string } ] | string | { public_id: string }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: paymentStatus89674afbf99f54006a3d699b409f8e28.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\BillingController::paymentStatus
* @see app/Http/Controllers/BillingController.php:64
* @route '/billing/payments/{payment}/status'
*/
paymentStatus89674afbf99f54006a3d699b409f8e28Form.get = (args: { payment: string | { public_id: string } } | [payment: string | { public_id: string } ] | string | { public_id: string }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: paymentStatus89674afbf99f54006a3d699b409f8e28.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\BillingController::paymentStatus
* @see app/Http/Controllers/BillingController.php:64
* @route '/billing/payments/{payment}/status'
*/
paymentStatus89674afbf99f54006a3d699b409f8e28Form.head = (args: { payment: string | { public_id: string } } | [payment: string | { public_id: string } ] | string | { public_id: string }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: paymentStatus89674afbf99f54006a3d699b409f8e28.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

paymentStatus89674afbf99f54006a3d699b409f8e28.form = paymentStatus89674afbf99f54006a3d699b409f8e28Form

/**
* Multiple routes resolve to \App\Http\Controllers\BillingController::paymentStatus, so this export is a
* dictionary keyed by URI rather than a callable. Call a specific route with `paymentStatus['<uri>'](...)`,
* or import the route by name from your generated `routes/` directory.
*/
export const paymentStatus = {
    '/api/mobile/billing/payments/{payment}/status': paymentStatusddbc5d6a49d5ae6c39b55e258022fa8e,
    '/billing/payments/{payment}/status': paymentStatus89674afbf99f54006a3d699b409f8e28,
}

/**
* @see \App\Http\Controllers\BillingController::plans
* @see app/Http/Controllers/BillingController.php:20
* @route '/billing/plans'
*/
export const plans = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: plans.url(options),
    method: 'get',
})

plans.definition = {
    methods: ["get","head"],
    url: '/billing/plans',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\BillingController::plans
* @see app/Http/Controllers/BillingController.php:20
* @route '/billing/plans'
*/
plans.url = (options?: RouteQueryOptions) => {
    return plans.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\BillingController::plans
* @see app/Http/Controllers/BillingController.php:20
* @route '/billing/plans'
*/
plans.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: plans.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\BillingController::plans
* @see app/Http/Controllers/BillingController.php:20
* @route '/billing/plans'
*/
plans.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: plans.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\BillingController::plans
* @see app/Http/Controllers/BillingController.php:20
* @route '/billing/plans'
*/
const plansForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: plans.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\BillingController::plans
* @see app/Http/Controllers/BillingController.php:20
* @route '/billing/plans'
*/
plansForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: plans.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\BillingController::plans
* @see app/Http/Controllers/BillingController.php:20
* @route '/billing/plans'
*/
plansForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: plans.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

plans.form = plansForm

/**
* @see \App\Http\Controllers\BillingController::invoices
* @see app/Http/Controllers/BillingController.php:78
* @route '/billing/invoices'
*/
export const invoices = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: invoices.url(options),
    method: 'get',
})

invoices.definition = {
    methods: ["get","head"],
    url: '/billing/invoices',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\BillingController::invoices
* @see app/Http/Controllers/BillingController.php:78
* @route '/billing/invoices'
*/
invoices.url = (options?: RouteQueryOptions) => {
    return invoices.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\BillingController::invoices
* @see app/Http/Controllers/BillingController.php:78
* @route '/billing/invoices'
*/
invoices.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: invoices.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\BillingController::invoices
* @see app/Http/Controllers/BillingController.php:78
* @route '/billing/invoices'
*/
invoices.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: invoices.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\BillingController::invoices
* @see app/Http/Controllers/BillingController.php:78
* @route '/billing/invoices'
*/
const invoicesForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: invoices.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\BillingController::invoices
* @see app/Http/Controllers/BillingController.php:78
* @route '/billing/invoices'
*/
invoicesForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: invoices.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\BillingController::invoices
* @see app/Http/Controllers/BillingController.php:78
* @route '/billing/invoices'
*/
invoicesForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: invoices.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

invoices.form = invoicesForm

/**
* @see \App\Http\Controllers\BillingController::invoice
* @see app/Http/Controllers/BillingController.php:91
* @route '/billing/invoices/{invoice}'
*/
export const invoice = (args: { invoice: number | { id: number } } | [invoice: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: invoice.url(args, options),
    method: 'get',
})

invoice.definition = {
    methods: ["get","head"],
    url: '/billing/invoices/{invoice}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\BillingController::invoice
* @see app/Http/Controllers/BillingController.php:91
* @route '/billing/invoices/{invoice}'
*/
invoice.url = (args: { invoice: number | { id: number } } | [invoice: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { invoice: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { invoice: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            invoice: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        invoice: typeof args.invoice === 'object'
        ? args.invoice.id
        : args.invoice,
    }

    return invoice.definition.url
            .replace('{invoice}', parsedArgs.invoice.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\BillingController::invoice
* @see app/Http/Controllers/BillingController.php:91
* @route '/billing/invoices/{invoice}'
*/
invoice.get = (args: { invoice: number | { id: number } } | [invoice: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: invoice.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\BillingController::invoice
* @see app/Http/Controllers/BillingController.php:91
* @route '/billing/invoices/{invoice}'
*/
invoice.head = (args: { invoice: number | { id: number } } | [invoice: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: invoice.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\BillingController::invoice
* @see app/Http/Controllers/BillingController.php:91
* @route '/billing/invoices/{invoice}'
*/
const invoiceForm = (args: { invoice: number | { id: number } } | [invoice: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: invoice.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\BillingController::invoice
* @see app/Http/Controllers/BillingController.php:91
* @route '/billing/invoices/{invoice}'
*/
invoiceForm.get = (args: { invoice: number | { id: number } } | [invoice: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: invoice.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\BillingController::invoice
* @see app/Http/Controllers/BillingController.php:91
* @route '/billing/invoices/{invoice}'
*/
invoiceForm.head = (args: { invoice: number | { id: number } } | [invoice: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: invoice.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

invoice.form = invoiceForm

const BillingController = { quote, checkout, paymentStatus, plans, invoices, invoice }

export default BillingController