import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\PortalController::login
* @see app/Http/Controllers/PortalController.php:21
* @route '/portal/{workspace}/login'
*/
export const login = (args: { workspace: string | { slug: string } } | [workspace: string | { slug: string } ] | string | { slug: string }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: login.url(args, options),
    method: 'get',
})

login.definition = {
    methods: ["get","head"],
    url: '/portal/{workspace}/login',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\PortalController::login
* @see app/Http/Controllers/PortalController.php:21
* @route '/portal/{workspace}/login'
*/
login.url = (args: { workspace: string | { slug: string } } | [workspace: string | { slug: string } ] | string | { slug: string }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { workspace: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'slug' in args) {
        args = { workspace: args.slug }
    }

    if (Array.isArray(args)) {
        args = {
            workspace: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        workspace: typeof args.workspace === 'object'
        ? args.workspace.slug
        : args.workspace,
    }

    return login.definition.url
            .replace('{workspace}', parsedArgs.workspace.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\PortalController::login
* @see app/Http/Controllers/PortalController.php:21
* @route '/portal/{workspace}/login'
*/
login.get = (args: { workspace: string | { slug: string } } | [workspace: string | { slug: string } ] | string | { slug: string }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: login.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\PortalController::login
* @see app/Http/Controllers/PortalController.php:21
* @route '/portal/{workspace}/login'
*/
login.head = (args: { workspace: string | { slug: string } } | [workspace: string | { slug: string } ] | string | { slug: string }, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: login.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\PortalController::login
* @see app/Http/Controllers/PortalController.php:21
* @route '/portal/{workspace}/login'
*/
const loginForm = (args: { workspace: string | { slug: string } } | [workspace: string | { slug: string } ] | string | { slug: string }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: login.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\PortalController::login
* @see app/Http/Controllers/PortalController.php:21
* @route '/portal/{workspace}/login'
*/
loginForm.get = (args: { workspace: string | { slug: string } } | [workspace: string | { slug: string } ] | string | { slug: string }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: login.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\PortalController::login
* @see app/Http/Controllers/PortalController.php:21
* @route '/portal/{workspace}/login'
*/
loginForm.head = (args: { workspace: string | { slug: string } } | [workspace: string | { slug: string } ] | string | { slug: string }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: login.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

login.form = loginForm

/**
* @see \App\Http\Controllers\PortalController::authenticate
* @see app/Http/Controllers/PortalController.php:51
* @route '/portal/{workspace}/login'
*/
export const authenticate = (args: { workspace: string | { slug: string } } | [workspace: string | { slug: string } ] | string | { slug: string }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: authenticate.url(args, options),
    method: 'post',
})

authenticate.definition = {
    methods: ["post"],
    url: '/portal/{workspace}/login',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\PortalController::authenticate
* @see app/Http/Controllers/PortalController.php:51
* @route '/portal/{workspace}/login'
*/
authenticate.url = (args: { workspace: string | { slug: string } } | [workspace: string | { slug: string } ] | string | { slug: string }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { workspace: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'slug' in args) {
        args = { workspace: args.slug }
    }

    if (Array.isArray(args)) {
        args = {
            workspace: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        workspace: typeof args.workspace === 'object'
        ? args.workspace.slug
        : args.workspace,
    }

    return authenticate.definition.url
            .replace('{workspace}', parsedArgs.workspace.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\PortalController::authenticate
* @see app/Http/Controllers/PortalController.php:51
* @route '/portal/{workspace}/login'
*/
authenticate.post = (args: { workspace: string | { slug: string } } | [workspace: string | { slug: string } ] | string | { slug: string }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: authenticate.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\PortalController::authenticate
* @see app/Http/Controllers/PortalController.php:51
* @route '/portal/{workspace}/login'
*/
const authenticateForm = (args: { workspace: string | { slug: string } } | [workspace: string | { slug: string } ] | string | { slug: string }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: authenticate.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\PortalController::authenticate
* @see app/Http/Controllers/PortalController.php:51
* @route '/portal/{workspace}/login'
*/
authenticateForm.post = (args: { workspace: string | { slug: string } } | [workspace: string | { slug: string } ] | string | { slug: string }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: authenticate.url(args, options),
    method: 'post',
})

authenticate.form = authenticateForm

/**
* @see \App\Http\Controllers\PortalController::register
* @see app/Http/Controllers/PortalController.php:26
* @route '/portal/{workspace}/register'
*/
export const register = (args: { workspace: string | { slug: string } } | [workspace: string | { slug: string } ] | string | { slug: string }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: register.url(args, options),
    method: 'get',
})

register.definition = {
    methods: ["get","head"],
    url: '/portal/{workspace}/register',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\PortalController::register
* @see app/Http/Controllers/PortalController.php:26
* @route '/portal/{workspace}/register'
*/
register.url = (args: { workspace: string | { slug: string } } | [workspace: string | { slug: string } ] | string | { slug: string }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { workspace: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'slug' in args) {
        args = { workspace: args.slug }
    }

    if (Array.isArray(args)) {
        args = {
            workspace: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        workspace: typeof args.workspace === 'object'
        ? args.workspace.slug
        : args.workspace,
    }

    return register.definition.url
            .replace('{workspace}', parsedArgs.workspace.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\PortalController::register
* @see app/Http/Controllers/PortalController.php:26
* @route '/portal/{workspace}/register'
*/
register.get = (args: { workspace: string | { slug: string } } | [workspace: string | { slug: string } ] | string | { slug: string }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: register.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\PortalController::register
* @see app/Http/Controllers/PortalController.php:26
* @route '/portal/{workspace}/register'
*/
register.head = (args: { workspace: string | { slug: string } } | [workspace: string | { slug: string } ] | string | { slug: string }, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: register.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\PortalController::register
* @see app/Http/Controllers/PortalController.php:26
* @route '/portal/{workspace}/register'
*/
const registerForm = (args: { workspace: string | { slug: string } } | [workspace: string | { slug: string } ] | string | { slug: string }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: register.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\PortalController::register
* @see app/Http/Controllers/PortalController.php:26
* @route '/portal/{workspace}/register'
*/
registerForm.get = (args: { workspace: string | { slug: string } } | [workspace: string | { slug: string } ] | string | { slug: string }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: register.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\PortalController::register
* @see app/Http/Controllers/PortalController.php:26
* @route '/portal/{workspace}/register'
*/
registerForm.head = (args: { workspace: string | { slug: string } } | [workspace: string | { slug: string } ] | string | { slug: string }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: register.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

register.form = registerForm

/**
* @see \App\Http\Controllers\PortalController::storeRegistration
* @see app/Http/Controllers/PortalController.php:31
* @route '/portal/{workspace}/register'
*/
export const storeRegistration = (args: { workspace: string | { slug: string } } | [workspace: string | { slug: string } ] | string | { slug: string }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: storeRegistration.url(args, options),
    method: 'post',
})

storeRegistration.definition = {
    methods: ["post"],
    url: '/portal/{workspace}/register',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\PortalController::storeRegistration
* @see app/Http/Controllers/PortalController.php:31
* @route '/portal/{workspace}/register'
*/
storeRegistration.url = (args: { workspace: string | { slug: string } } | [workspace: string | { slug: string } ] | string | { slug: string }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { workspace: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'slug' in args) {
        args = { workspace: args.slug }
    }

    if (Array.isArray(args)) {
        args = {
            workspace: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        workspace: typeof args.workspace === 'object'
        ? args.workspace.slug
        : args.workspace,
    }

    return storeRegistration.definition.url
            .replace('{workspace}', parsedArgs.workspace.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\PortalController::storeRegistration
* @see app/Http/Controllers/PortalController.php:31
* @route '/portal/{workspace}/register'
*/
storeRegistration.post = (args: { workspace: string | { slug: string } } | [workspace: string | { slug: string } ] | string | { slug: string }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: storeRegistration.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\PortalController::storeRegistration
* @see app/Http/Controllers/PortalController.php:31
* @route '/portal/{workspace}/register'
*/
const storeRegistrationForm = (args: { workspace: string | { slug: string } } | [workspace: string | { slug: string } ] | string | { slug: string }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: storeRegistration.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\PortalController::storeRegistration
* @see app/Http/Controllers/PortalController.php:31
* @route '/portal/{workspace}/register'
*/
storeRegistrationForm.post = (args: { workspace: string | { slug: string } } | [workspace: string | { slug: string } ] | string | { slug: string }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: storeRegistration.url(args, options),
    method: 'post',
})

storeRegistration.form = storeRegistrationForm

/**
* @see \App\Http\Controllers\PortalController::verify
* @see app/Http/Controllers/PortalController.php:69
* @route '/portal/{workspace}/verify/{portalUser}/{hash}'
*/
export const verify = (args: { workspace: string | { slug: string }, portalUser: number | { id: number }, hash: string | number } | [workspace: string | { slug: string }, portalUser: number | { id: number }, hash: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: verify.url(args, options),
    method: 'get',
})

verify.definition = {
    methods: ["get","head"],
    url: '/portal/{workspace}/verify/{portalUser}/{hash}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\PortalController::verify
* @see app/Http/Controllers/PortalController.php:69
* @route '/portal/{workspace}/verify/{portalUser}/{hash}'
*/
verify.url = (args: { workspace: string | { slug: string }, portalUser: number | { id: number }, hash: string | number } | [workspace: string | { slug: string }, portalUser: number | { id: number }, hash: string | number ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            workspace: args[0],
            portalUser: args[1],
            hash: args[2],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        workspace: typeof args.workspace === 'object'
        ? args.workspace.slug
        : args.workspace,
        portalUser: typeof args.portalUser === 'object'
        ? args.portalUser.id
        : args.portalUser,
        hash: args.hash,
    }

    return verify.definition.url
            .replace('{workspace}', parsedArgs.workspace.toString())
            .replace('{portalUser}', parsedArgs.portalUser.toString())
            .replace('{hash}', parsedArgs.hash.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\PortalController::verify
* @see app/Http/Controllers/PortalController.php:69
* @route '/portal/{workspace}/verify/{portalUser}/{hash}'
*/
verify.get = (args: { workspace: string | { slug: string }, portalUser: number | { id: number }, hash: string | number } | [workspace: string | { slug: string }, portalUser: number | { id: number }, hash: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: verify.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\PortalController::verify
* @see app/Http/Controllers/PortalController.php:69
* @route '/portal/{workspace}/verify/{portalUser}/{hash}'
*/
verify.head = (args: { workspace: string | { slug: string }, portalUser: number | { id: number }, hash: string | number } | [workspace: string | { slug: string }, portalUser: number | { id: number }, hash: string | number ], options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: verify.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\PortalController::verify
* @see app/Http/Controllers/PortalController.php:69
* @route '/portal/{workspace}/verify/{portalUser}/{hash}'
*/
const verifyForm = (args: { workspace: string | { slug: string }, portalUser: number | { id: number }, hash: string | number } | [workspace: string | { slug: string }, portalUser: number | { id: number }, hash: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: verify.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\PortalController::verify
* @see app/Http/Controllers/PortalController.php:69
* @route '/portal/{workspace}/verify/{portalUser}/{hash}'
*/
verifyForm.get = (args: { workspace: string | { slug: string }, portalUser: number | { id: number }, hash: string | number } | [workspace: string | { slug: string }, portalUser: number | { id: number }, hash: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: verify.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\PortalController::verify
* @see app/Http/Controllers/PortalController.php:69
* @route '/portal/{workspace}/verify/{portalUser}/{hash}'
*/
verifyForm.head = (args: { workspace: string | { slug: string }, portalUser: number | { id: number }, hash: string | number } | [workspace: string | { slug: string }, portalUser: number | { id: number }, hash: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: verify.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

verify.form = verifyForm

/**
* @see \App\Http\Controllers\PortalController::dashboard
* @see app/Http/Controllers/PortalController.php:78
* @route '/portal/{workspace}'
*/
export const dashboard = (args: { workspace: string | { slug: string } } | [workspace: string | { slug: string } ] | string | { slug: string }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: dashboard.url(args, options),
    method: 'get',
})

dashboard.definition = {
    methods: ["get","head"],
    url: '/portal/{workspace}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\PortalController::dashboard
* @see app/Http/Controllers/PortalController.php:78
* @route '/portal/{workspace}'
*/
dashboard.url = (args: { workspace: string | { slug: string } } | [workspace: string | { slug: string } ] | string | { slug: string }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { workspace: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'slug' in args) {
        args = { workspace: args.slug }
    }

    if (Array.isArray(args)) {
        args = {
            workspace: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        workspace: typeof args.workspace === 'object'
        ? args.workspace.slug
        : args.workspace,
    }

    return dashboard.definition.url
            .replace('{workspace}', parsedArgs.workspace.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\PortalController::dashboard
* @see app/Http/Controllers/PortalController.php:78
* @route '/portal/{workspace}'
*/
dashboard.get = (args: { workspace: string | { slug: string } } | [workspace: string | { slug: string } ] | string | { slug: string }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: dashboard.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\PortalController::dashboard
* @see app/Http/Controllers/PortalController.php:78
* @route '/portal/{workspace}'
*/
dashboard.head = (args: { workspace: string | { slug: string } } | [workspace: string | { slug: string } ] | string | { slug: string }, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: dashboard.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\PortalController::dashboard
* @see app/Http/Controllers/PortalController.php:78
* @route '/portal/{workspace}'
*/
const dashboardForm = (args: { workspace: string | { slug: string } } | [workspace: string | { slug: string } ] | string | { slug: string }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: dashboard.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\PortalController::dashboard
* @see app/Http/Controllers/PortalController.php:78
* @route '/portal/{workspace}'
*/
dashboardForm.get = (args: { workspace: string | { slug: string } } | [workspace: string | { slug: string } ] | string | { slug: string }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: dashboard.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\PortalController::dashboard
* @see app/Http/Controllers/PortalController.php:78
* @route '/portal/{workspace}'
*/
dashboardForm.head = (args: { workspace: string | { slug: string } } | [workspace: string | { slug: string } ] | string | { slug: string }, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: dashboard.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

dashboard.form = dashboardForm

/**
* @see \App\Http\Controllers\PortalController::logout
* @see app/Http/Controllers/PortalController.php:97
* @route '/portal/{workspace}/logout'
*/
export const logout = (args: { workspace: string | { slug: string } } | [workspace: string | { slug: string } ] | string | { slug: string }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: logout.url(args, options),
    method: 'post',
})

logout.definition = {
    methods: ["post"],
    url: '/portal/{workspace}/logout',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\PortalController::logout
* @see app/Http/Controllers/PortalController.php:97
* @route '/portal/{workspace}/logout'
*/
logout.url = (args: { workspace: string | { slug: string } } | [workspace: string | { slug: string } ] | string | { slug: string }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { workspace: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'slug' in args) {
        args = { workspace: args.slug }
    }

    if (Array.isArray(args)) {
        args = {
            workspace: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        workspace: typeof args.workspace === 'object'
        ? args.workspace.slug
        : args.workspace,
    }

    return logout.definition.url
            .replace('{workspace}', parsedArgs.workspace.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\PortalController::logout
* @see app/Http/Controllers/PortalController.php:97
* @route '/portal/{workspace}/logout'
*/
logout.post = (args: { workspace: string | { slug: string } } | [workspace: string | { slug: string } ] | string | { slug: string }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: logout.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\PortalController::logout
* @see app/Http/Controllers/PortalController.php:97
* @route '/portal/{workspace}/logout'
*/
const logoutForm = (args: { workspace: string | { slug: string } } | [workspace: string | { slug: string } ] | string | { slug: string }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: logout.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\PortalController::logout
* @see app/Http/Controllers/PortalController.php:97
* @route '/portal/{workspace}/logout'
*/
logoutForm.post = (args: { workspace: string | { slug: string } } | [workspace: string | { slug: string } ] | string | { slug: string }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: logout.url(args, options),
    method: 'post',
})

logout.form = logoutForm

const PortalController = { login, authenticate, register, storeRegistration, verify, dashboard, logout }

export default PortalController