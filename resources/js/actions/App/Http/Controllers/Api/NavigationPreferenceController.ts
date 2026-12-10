import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Api\NavigationPreferenceController::index
* @see app/Http/Controllers/Api/NavigationPreferenceController.php:13
* @route '/api/mobile/navigation-preferences'
*/
const index1490b245d96576f2881f113d16ce4532 = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index1490b245d96576f2881f113d16ce4532.url(options),
    method: 'get',
})

index1490b245d96576f2881f113d16ce4532.definition = {
    methods: ["get","head"],
    url: '/api/mobile/navigation-preferences',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Api\NavigationPreferenceController::index
* @see app/Http/Controllers/Api/NavigationPreferenceController.php:13
* @route '/api/mobile/navigation-preferences'
*/
index1490b245d96576f2881f113d16ce4532.url = (options?: RouteQueryOptions) => {
    return index1490b245d96576f2881f113d16ce4532.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\NavigationPreferenceController::index
* @see app/Http/Controllers/Api/NavigationPreferenceController.php:13
* @route '/api/mobile/navigation-preferences'
*/
index1490b245d96576f2881f113d16ce4532.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index1490b245d96576f2881f113d16ce4532.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\NavigationPreferenceController::index
* @see app/Http/Controllers/Api/NavigationPreferenceController.php:13
* @route '/api/mobile/navigation-preferences'
*/
index1490b245d96576f2881f113d16ce4532.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index1490b245d96576f2881f113d16ce4532.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Api\NavigationPreferenceController::index
* @see app/Http/Controllers/Api/NavigationPreferenceController.php:13
* @route '/api/mobile/navigation-preferences'
*/
const index1490b245d96576f2881f113d16ce4532Form = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index1490b245d96576f2881f113d16ce4532.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\NavigationPreferenceController::index
* @see app/Http/Controllers/Api/NavigationPreferenceController.php:13
* @route '/api/mobile/navigation-preferences'
*/
index1490b245d96576f2881f113d16ce4532Form.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index1490b245d96576f2881f113d16ce4532.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\NavigationPreferenceController::index
* @see app/Http/Controllers/Api/NavigationPreferenceController.php:13
* @route '/api/mobile/navigation-preferences'
*/
index1490b245d96576f2881f113d16ce4532Form.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index1490b245d96576f2881f113d16ce4532.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

index1490b245d96576f2881f113d16ce4532.form = index1490b245d96576f2881f113d16ce4532Form
/**
* @see \App\Http\Controllers\Api\NavigationPreferenceController::index
* @see app/Http/Controllers/Api/NavigationPreferenceController.php:13
* @route '/api/navigation-preferences'
*/
const index4cbb2fec216f60a7476b6af04c6cf8a5 = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index4cbb2fec216f60a7476b6af04c6cf8a5.url(options),
    method: 'get',
})

index4cbb2fec216f60a7476b6af04c6cf8a5.definition = {
    methods: ["get","head"],
    url: '/api/navigation-preferences',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Api\NavigationPreferenceController::index
* @see app/Http/Controllers/Api/NavigationPreferenceController.php:13
* @route '/api/navigation-preferences'
*/
index4cbb2fec216f60a7476b6af04c6cf8a5.url = (options?: RouteQueryOptions) => {
    return index4cbb2fec216f60a7476b6af04c6cf8a5.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\NavigationPreferenceController::index
* @see app/Http/Controllers/Api/NavigationPreferenceController.php:13
* @route '/api/navigation-preferences'
*/
index4cbb2fec216f60a7476b6af04c6cf8a5.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index4cbb2fec216f60a7476b6af04c6cf8a5.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\NavigationPreferenceController::index
* @see app/Http/Controllers/Api/NavigationPreferenceController.php:13
* @route '/api/navigation-preferences'
*/
index4cbb2fec216f60a7476b6af04c6cf8a5.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index4cbb2fec216f60a7476b6af04c6cf8a5.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Api\NavigationPreferenceController::index
* @see app/Http/Controllers/Api/NavigationPreferenceController.php:13
* @route '/api/navigation-preferences'
*/
const index4cbb2fec216f60a7476b6af04c6cf8a5Form = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index4cbb2fec216f60a7476b6af04c6cf8a5.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\NavigationPreferenceController::index
* @see app/Http/Controllers/Api/NavigationPreferenceController.php:13
* @route '/api/navigation-preferences'
*/
index4cbb2fec216f60a7476b6af04c6cf8a5Form.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index4cbb2fec216f60a7476b6af04c6cf8a5.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Api\NavigationPreferenceController::index
* @see app/Http/Controllers/Api/NavigationPreferenceController.php:13
* @route '/api/navigation-preferences'
*/
index4cbb2fec216f60a7476b6af04c6cf8a5Form.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index4cbb2fec216f60a7476b6af04c6cf8a5.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

index4cbb2fec216f60a7476b6af04c6cf8a5.form = index4cbb2fec216f60a7476b6af04c6cf8a5Form

/**
* Multiple routes resolve to \App\Http\Controllers\Api\NavigationPreferenceController::index, so this export is a
* dictionary keyed by URI rather than a callable. Call a specific route with `index['<uri>'](...)`,
* or import the route by name from your generated `routes/` directory.
*/
export const index = {
    '/api/mobile/navigation-preferences': index1490b245d96576f2881f113d16ce4532,
    '/api/navigation-preferences': index4cbb2fec216f60a7476b6af04c6cf8a5,
}

/**
* @see \App\Http\Controllers\Api\NavigationPreferenceController::hide
* @see app/Http/Controllers/Api/NavigationPreferenceController.php:20
* @route '/api/mobile/navigation-preferences/hide'
*/
const hide6214108bb93c55e844efd45dbbb26286 = (options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: hide6214108bb93c55e844efd45dbbb26286.url(options),
    method: 'put',
})

hide6214108bb93c55e844efd45dbbb26286.definition = {
    methods: ["put"],
    url: '/api/mobile/navigation-preferences/hide',
} satisfies RouteDefinition<["put"]>

/**
* @see \App\Http\Controllers\Api\NavigationPreferenceController::hide
* @see app/Http/Controllers/Api/NavigationPreferenceController.php:20
* @route '/api/mobile/navigation-preferences/hide'
*/
hide6214108bb93c55e844efd45dbbb26286.url = (options?: RouteQueryOptions) => {
    return hide6214108bb93c55e844efd45dbbb26286.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\NavigationPreferenceController::hide
* @see app/Http/Controllers/Api/NavigationPreferenceController.php:20
* @route '/api/mobile/navigation-preferences/hide'
*/
hide6214108bb93c55e844efd45dbbb26286.put = (options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: hide6214108bb93c55e844efd45dbbb26286.url(options),
    method: 'put',
})

/**
* @see \App\Http\Controllers\Api\NavigationPreferenceController::hide
* @see app/Http/Controllers/Api/NavigationPreferenceController.php:20
* @route '/api/mobile/navigation-preferences/hide'
*/
const hide6214108bb93c55e844efd45dbbb26286Form = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: hide6214108bb93c55e844efd45dbbb26286.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\NavigationPreferenceController::hide
* @see app/Http/Controllers/Api/NavigationPreferenceController.php:20
* @route '/api/mobile/navigation-preferences/hide'
*/
hide6214108bb93c55e844efd45dbbb26286Form.put = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: hide6214108bb93c55e844efd45dbbb26286.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

hide6214108bb93c55e844efd45dbbb26286.form = hide6214108bb93c55e844efd45dbbb26286Form
/**
* @see \App\Http\Controllers\Api\NavigationPreferenceController::hide
* @see app/Http/Controllers/Api/NavigationPreferenceController.php:20
* @route '/api/navigation-preferences/hide'
*/
const hide85ab3ef6225f1bf7ce61a1a85ecbe296 = (options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: hide85ab3ef6225f1bf7ce61a1a85ecbe296.url(options),
    method: 'put',
})

hide85ab3ef6225f1bf7ce61a1a85ecbe296.definition = {
    methods: ["put"],
    url: '/api/navigation-preferences/hide',
} satisfies RouteDefinition<["put"]>

/**
* @see \App\Http\Controllers\Api\NavigationPreferenceController::hide
* @see app/Http/Controllers/Api/NavigationPreferenceController.php:20
* @route '/api/navigation-preferences/hide'
*/
hide85ab3ef6225f1bf7ce61a1a85ecbe296.url = (options?: RouteQueryOptions) => {
    return hide85ab3ef6225f1bf7ce61a1a85ecbe296.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\NavigationPreferenceController::hide
* @see app/Http/Controllers/Api/NavigationPreferenceController.php:20
* @route '/api/navigation-preferences/hide'
*/
hide85ab3ef6225f1bf7ce61a1a85ecbe296.put = (options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: hide85ab3ef6225f1bf7ce61a1a85ecbe296.url(options),
    method: 'put',
})

/**
* @see \App\Http\Controllers\Api\NavigationPreferenceController::hide
* @see app/Http/Controllers/Api/NavigationPreferenceController.php:20
* @route '/api/navigation-preferences/hide'
*/
const hide85ab3ef6225f1bf7ce61a1a85ecbe296Form = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: hide85ab3ef6225f1bf7ce61a1a85ecbe296.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\NavigationPreferenceController::hide
* @see app/Http/Controllers/Api/NavigationPreferenceController.php:20
* @route '/api/navigation-preferences/hide'
*/
hide85ab3ef6225f1bf7ce61a1a85ecbe296Form.put = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: hide85ab3ef6225f1bf7ce61a1a85ecbe296.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

hide85ab3ef6225f1bf7ce61a1a85ecbe296.form = hide85ab3ef6225f1bf7ce61a1a85ecbe296Form

/**
* Multiple routes resolve to \App\Http\Controllers\Api\NavigationPreferenceController::hide, so this export is a
* dictionary keyed by URI rather than a callable. Call a specific route with `hide['<uri>'](...)`,
* or import the route by name from your generated `routes/` directory.
*/
export const hide = {
    '/api/mobile/navigation-preferences/hide': hide6214108bb93c55e844efd45dbbb26286,
    '/api/navigation-preferences/hide': hide85ab3ef6225f1bf7ce61a1a85ecbe296,
}

/**
* @see \App\Http\Controllers\Api\NavigationPreferenceController::unhide
* @see app/Http/Controllers/Api/NavigationPreferenceController.php:42
* @route '/api/mobile/navigation-preferences/unhide'
*/
const unhide229aba8484997c6a0c130db726299c27 = (options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: unhide229aba8484997c6a0c130db726299c27.url(options),
    method: 'put',
})

unhide229aba8484997c6a0c130db726299c27.definition = {
    methods: ["put"],
    url: '/api/mobile/navigation-preferences/unhide',
} satisfies RouteDefinition<["put"]>

/**
* @see \App\Http\Controllers\Api\NavigationPreferenceController::unhide
* @see app/Http/Controllers/Api/NavigationPreferenceController.php:42
* @route '/api/mobile/navigation-preferences/unhide'
*/
unhide229aba8484997c6a0c130db726299c27.url = (options?: RouteQueryOptions) => {
    return unhide229aba8484997c6a0c130db726299c27.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\NavigationPreferenceController::unhide
* @see app/Http/Controllers/Api/NavigationPreferenceController.php:42
* @route '/api/mobile/navigation-preferences/unhide'
*/
unhide229aba8484997c6a0c130db726299c27.put = (options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: unhide229aba8484997c6a0c130db726299c27.url(options),
    method: 'put',
})

/**
* @see \App\Http\Controllers\Api\NavigationPreferenceController::unhide
* @see app/Http/Controllers/Api/NavigationPreferenceController.php:42
* @route '/api/mobile/navigation-preferences/unhide'
*/
const unhide229aba8484997c6a0c130db726299c27Form = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: unhide229aba8484997c6a0c130db726299c27.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\NavigationPreferenceController::unhide
* @see app/Http/Controllers/Api/NavigationPreferenceController.php:42
* @route '/api/mobile/navigation-preferences/unhide'
*/
unhide229aba8484997c6a0c130db726299c27Form.put = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: unhide229aba8484997c6a0c130db726299c27.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

unhide229aba8484997c6a0c130db726299c27.form = unhide229aba8484997c6a0c130db726299c27Form
/**
* @see \App\Http\Controllers\Api\NavigationPreferenceController::unhide
* @see app/Http/Controllers/Api/NavigationPreferenceController.php:42
* @route '/api/navigation-preferences/unhide'
*/
const unhidebc7417ef59b0595663f2482555a737cf = (options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: unhidebc7417ef59b0595663f2482555a737cf.url(options),
    method: 'put',
})

unhidebc7417ef59b0595663f2482555a737cf.definition = {
    methods: ["put"],
    url: '/api/navigation-preferences/unhide',
} satisfies RouteDefinition<["put"]>

/**
* @see \App\Http\Controllers\Api\NavigationPreferenceController::unhide
* @see app/Http/Controllers/Api/NavigationPreferenceController.php:42
* @route '/api/navigation-preferences/unhide'
*/
unhidebc7417ef59b0595663f2482555a737cf.url = (options?: RouteQueryOptions) => {
    return unhidebc7417ef59b0595663f2482555a737cf.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\NavigationPreferenceController::unhide
* @see app/Http/Controllers/Api/NavigationPreferenceController.php:42
* @route '/api/navigation-preferences/unhide'
*/
unhidebc7417ef59b0595663f2482555a737cf.put = (options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: unhidebc7417ef59b0595663f2482555a737cf.url(options),
    method: 'put',
})

/**
* @see \App\Http\Controllers\Api\NavigationPreferenceController::unhide
* @see app/Http/Controllers/Api/NavigationPreferenceController.php:42
* @route '/api/navigation-preferences/unhide'
*/
const unhidebc7417ef59b0595663f2482555a737cfForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: unhidebc7417ef59b0595663f2482555a737cf.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\NavigationPreferenceController::unhide
* @see app/Http/Controllers/Api/NavigationPreferenceController.php:42
* @route '/api/navigation-preferences/unhide'
*/
unhidebc7417ef59b0595663f2482555a737cfForm.put = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: unhidebc7417ef59b0595663f2482555a737cf.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

unhidebc7417ef59b0595663f2482555a737cf.form = unhidebc7417ef59b0595663f2482555a737cfForm

/**
* Multiple routes resolve to \App\Http\Controllers\Api\NavigationPreferenceController::unhide, so this export is a
* dictionary keyed by URI rather than a callable. Call a specific route with `unhide['<uri>'](...)`,
* or import the route by name from your generated `routes/` directory.
*/
export const unhide = {
    '/api/mobile/navigation-preferences/unhide': unhide229aba8484997c6a0c130db726299c27,
    '/api/navigation-preferences/unhide': unhidebc7417ef59b0595663f2482555a737cf,
}

const NavigationPreferenceController = { index, hide, unhide }

export default NavigationPreferenceController