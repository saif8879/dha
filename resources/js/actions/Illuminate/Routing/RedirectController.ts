import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../wayfinder'
/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/website-home'
*/
const RedirectController350587138de36d7f6c21f27ed68373f4 = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RedirectController350587138de36d7f6c21f27ed68373f4.url(options),
    method: 'get',
})

RedirectController350587138de36d7f6c21f27ed68373f4.definition = {
    methods: ["get","head","post","put","patch","delete","options"],
    url: '/website-home',
} satisfies RouteDefinition<["get","head","post","put","patch","delete","options"]>

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/website-home'
*/
RedirectController350587138de36d7f6c21f27ed68373f4.url = (options?: RouteQueryOptions) => {
    return RedirectController350587138de36d7f6c21f27ed68373f4.definition.url + queryParams(options)
}

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/website-home'
*/
RedirectController350587138de36d7f6c21f27ed68373f4.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RedirectController350587138de36d7f6c21f27ed68373f4.url(options),
    method: 'get',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/website-home'
*/
RedirectController350587138de36d7f6c21f27ed68373f4.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: RedirectController350587138de36d7f6c21f27ed68373f4.url(options),
    method: 'head',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/website-home'
*/
RedirectController350587138de36d7f6c21f27ed68373f4.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: RedirectController350587138de36d7f6c21f27ed68373f4.url(options),
    method: 'post',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/website-home'
*/
RedirectController350587138de36d7f6c21f27ed68373f4.put = (options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: RedirectController350587138de36d7f6c21f27ed68373f4.url(options),
    method: 'put',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/website-home'
*/
RedirectController350587138de36d7f6c21f27ed68373f4.patch = (options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: RedirectController350587138de36d7f6c21f27ed68373f4.url(options),
    method: 'patch',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/website-home'
*/
RedirectController350587138de36d7f6c21f27ed68373f4.delete = (options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: RedirectController350587138de36d7f6c21f27ed68373f4.url(options),
    method: 'delete',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/website-home'
*/
RedirectController350587138de36d7f6c21f27ed68373f4.options = (options?: RouteQueryOptions): RouteDefinition<'options'> => ({
    url: RedirectController350587138de36d7f6c21f27ed68373f4.url(options),
    method: 'options',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/website-home'
*/
const RedirectController350587138de36d7f6c21f27ed68373f4Form = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RedirectController350587138de36d7f6c21f27ed68373f4.url(options),
    method: 'get',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/website-home'
*/
RedirectController350587138de36d7f6c21f27ed68373f4Form.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RedirectController350587138de36d7f6c21f27ed68373f4.url(options),
    method: 'get',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/website-home'
*/
RedirectController350587138de36d7f6c21f27ed68373f4Form.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RedirectController350587138de36d7f6c21f27ed68373f4.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/website-home'
*/
RedirectController350587138de36d7f6c21f27ed68373f4Form.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RedirectController350587138de36d7f6c21f27ed68373f4.url(options),
    method: 'post',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/website-home'
*/
RedirectController350587138de36d7f6c21f27ed68373f4Form.put = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RedirectController350587138de36d7f6c21f27ed68373f4.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/website-home'
*/
RedirectController350587138de36d7f6c21f27ed68373f4Form.patch = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RedirectController350587138de36d7f6c21f27ed68373f4.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PATCH',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/website-home'
*/
RedirectController350587138de36d7f6c21f27ed68373f4Form.delete = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RedirectController350587138de36d7f6c21f27ed68373f4.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/website-home'
*/
RedirectController350587138de36d7f6c21f27ed68373f4Form.options = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RedirectController350587138de36d7f6c21f27ed68373f4.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'OPTIONS',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

RedirectController350587138de36d7f6c21f27ed68373f4.form = RedirectController350587138de36d7f6c21f27ed68373f4Form
/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/terms'
*/
const RedirectController619dc3a99425f668ea9cab64e6648cb4 = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RedirectController619dc3a99425f668ea9cab64e6648cb4.url(options),
    method: 'get',
})

RedirectController619dc3a99425f668ea9cab64e6648cb4.definition = {
    methods: ["get","head","post","put","patch","delete","options"],
    url: '/terms',
} satisfies RouteDefinition<["get","head","post","put","patch","delete","options"]>

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/terms'
*/
RedirectController619dc3a99425f668ea9cab64e6648cb4.url = (options?: RouteQueryOptions) => {
    return RedirectController619dc3a99425f668ea9cab64e6648cb4.definition.url + queryParams(options)
}

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/terms'
*/
RedirectController619dc3a99425f668ea9cab64e6648cb4.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RedirectController619dc3a99425f668ea9cab64e6648cb4.url(options),
    method: 'get',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/terms'
*/
RedirectController619dc3a99425f668ea9cab64e6648cb4.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: RedirectController619dc3a99425f668ea9cab64e6648cb4.url(options),
    method: 'head',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/terms'
*/
RedirectController619dc3a99425f668ea9cab64e6648cb4.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: RedirectController619dc3a99425f668ea9cab64e6648cb4.url(options),
    method: 'post',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/terms'
*/
RedirectController619dc3a99425f668ea9cab64e6648cb4.put = (options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: RedirectController619dc3a99425f668ea9cab64e6648cb4.url(options),
    method: 'put',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/terms'
*/
RedirectController619dc3a99425f668ea9cab64e6648cb4.patch = (options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: RedirectController619dc3a99425f668ea9cab64e6648cb4.url(options),
    method: 'patch',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/terms'
*/
RedirectController619dc3a99425f668ea9cab64e6648cb4.delete = (options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: RedirectController619dc3a99425f668ea9cab64e6648cb4.url(options),
    method: 'delete',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/terms'
*/
RedirectController619dc3a99425f668ea9cab64e6648cb4.options = (options?: RouteQueryOptions): RouteDefinition<'options'> => ({
    url: RedirectController619dc3a99425f668ea9cab64e6648cb4.url(options),
    method: 'options',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/terms'
*/
const RedirectController619dc3a99425f668ea9cab64e6648cb4Form = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RedirectController619dc3a99425f668ea9cab64e6648cb4.url(options),
    method: 'get',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/terms'
*/
RedirectController619dc3a99425f668ea9cab64e6648cb4Form.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RedirectController619dc3a99425f668ea9cab64e6648cb4.url(options),
    method: 'get',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/terms'
*/
RedirectController619dc3a99425f668ea9cab64e6648cb4Form.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RedirectController619dc3a99425f668ea9cab64e6648cb4.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/terms'
*/
RedirectController619dc3a99425f668ea9cab64e6648cb4Form.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RedirectController619dc3a99425f668ea9cab64e6648cb4.url(options),
    method: 'post',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/terms'
*/
RedirectController619dc3a99425f668ea9cab64e6648cb4Form.put = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RedirectController619dc3a99425f668ea9cab64e6648cb4.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/terms'
*/
RedirectController619dc3a99425f668ea9cab64e6648cb4Form.patch = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RedirectController619dc3a99425f668ea9cab64e6648cb4.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PATCH',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/terms'
*/
RedirectController619dc3a99425f668ea9cab64e6648cb4Form.delete = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RedirectController619dc3a99425f668ea9cab64e6648cb4.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/terms'
*/
RedirectController619dc3a99425f668ea9cab64e6648cb4Form.options = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RedirectController619dc3a99425f668ea9cab64e6648cb4.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'OPTIONS',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

RedirectController619dc3a99425f668ea9cab64e6648cb4.form = RedirectController619dc3a99425f668ea9cab64e6648cb4Form
/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/privacy'
*/
const RedirectControllera2c058616aeb0c9393ca03a98bc05c02 = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RedirectControllera2c058616aeb0c9393ca03a98bc05c02.url(options),
    method: 'get',
})

RedirectControllera2c058616aeb0c9393ca03a98bc05c02.definition = {
    methods: ["get","head","post","put","patch","delete","options"],
    url: '/privacy',
} satisfies RouteDefinition<["get","head","post","put","patch","delete","options"]>

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/privacy'
*/
RedirectControllera2c058616aeb0c9393ca03a98bc05c02.url = (options?: RouteQueryOptions) => {
    return RedirectControllera2c058616aeb0c9393ca03a98bc05c02.definition.url + queryParams(options)
}

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/privacy'
*/
RedirectControllera2c058616aeb0c9393ca03a98bc05c02.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RedirectControllera2c058616aeb0c9393ca03a98bc05c02.url(options),
    method: 'get',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/privacy'
*/
RedirectControllera2c058616aeb0c9393ca03a98bc05c02.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: RedirectControllera2c058616aeb0c9393ca03a98bc05c02.url(options),
    method: 'head',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/privacy'
*/
RedirectControllera2c058616aeb0c9393ca03a98bc05c02.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: RedirectControllera2c058616aeb0c9393ca03a98bc05c02.url(options),
    method: 'post',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/privacy'
*/
RedirectControllera2c058616aeb0c9393ca03a98bc05c02.put = (options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: RedirectControllera2c058616aeb0c9393ca03a98bc05c02.url(options),
    method: 'put',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/privacy'
*/
RedirectControllera2c058616aeb0c9393ca03a98bc05c02.patch = (options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: RedirectControllera2c058616aeb0c9393ca03a98bc05c02.url(options),
    method: 'patch',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/privacy'
*/
RedirectControllera2c058616aeb0c9393ca03a98bc05c02.delete = (options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: RedirectControllera2c058616aeb0c9393ca03a98bc05c02.url(options),
    method: 'delete',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/privacy'
*/
RedirectControllera2c058616aeb0c9393ca03a98bc05c02.options = (options?: RouteQueryOptions): RouteDefinition<'options'> => ({
    url: RedirectControllera2c058616aeb0c9393ca03a98bc05c02.url(options),
    method: 'options',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/privacy'
*/
const RedirectControllera2c058616aeb0c9393ca03a98bc05c02Form = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RedirectControllera2c058616aeb0c9393ca03a98bc05c02.url(options),
    method: 'get',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/privacy'
*/
RedirectControllera2c058616aeb0c9393ca03a98bc05c02Form.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RedirectControllera2c058616aeb0c9393ca03a98bc05c02.url(options),
    method: 'get',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/privacy'
*/
RedirectControllera2c058616aeb0c9393ca03a98bc05c02Form.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RedirectControllera2c058616aeb0c9393ca03a98bc05c02.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/privacy'
*/
RedirectControllera2c058616aeb0c9393ca03a98bc05c02Form.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RedirectControllera2c058616aeb0c9393ca03a98bc05c02.url(options),
    method: 'post',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/privacy'
*/
RedirectControllera2c058616aeb0c9393ca03a98bc05c02Form.put = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RedirectControllera2c058616aeb0c9393ca03a98bc05c02.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/privacy'
*/
RedirectControllera2c058616aeb0c9393ca03a98bc05c02Form.patch = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RedirectControllera2c058616aeb0c9393ca03a98bc05c02.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PATCH',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/privacy'
*/
RedirectControllera2c058616aeb0c9393ca03a98bc05c02Form.delete = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RedirectControllera2c058616aeb0c9393ca03a98bc05c02.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/privacy'
*/
RedirectControllera2c058616aeb0c9393ca03a98bc05c02Form.options = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RedirectControllera2c058616aeb0c9393ca03a98bc05c02.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'OPTIONS',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

RedirectControllera2c058616aeb0c9393ca03a98bc05c02.form = RedirectControllera2c058616aeb0c9393ca03a98bc05c02Form
/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/marketing/banners'
*/
const RedirectController505a5aa96de59168dc063a3c1edaa224 = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RedirectController505a5aa96de59168dc063a3c1edaa224.url(options),
    method: 'get',
})

RedirectController505a5aa96de59168dc063a3c1edaa224.definition = {
    methods: ["get","head","post","put","patch","delete","options"],
    url: '/marketing/banners',
} satisfies RouteDefinition<["get","head","post","put","patch","delete","options"]>

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/marketing/banners'
*/
RedirectController505a5aa96de59168dc063a3c1edaa224.url = (options?: RouteQueryOptions) => {
    return RedirectController505a5aa96de59168dc063a3c1edaa224.definition.url + queryParams(options)
}

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/marketing/banners'
*/
RedirectController505a5aa96de59168dc063a3c1edaa224.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RedirectController505a5aa96de59168dc063a3c1edaa224.url(options),
    method: 'get',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/marketing/banners'
*/
RedirectController505a5aa96de59168dc063a3c1edaa224.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: RedirectController505a5aa96de59168dc063a3c1edaa224.url(options),
    method: 'head',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/marketing/banners'
*/
RedirectController505a5aa96de59168dc063a3c1edaa224.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: RedirectController505a5aa96de59168dc063a3c1edaa224.url(options),
    method: 'post',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/marketing/banners'
*/
RedirectController505a5aa96de59168dc063a3c1edaa224.put = (options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: RedirectController505a5aa96de59168dc063a3c1edaa224.url(options),
    method: 'put',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/marketing/banners'
*/
RedirectController505a5aa96de59168dc063a3c1edaa224.patch = (options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: RedirectController505a5aa96de59168dc063a3c1edaa224.url(options),
    method: 'patch',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/marketing/banners'
*/
RedirectController505a5aa96de59168dc063a3c1edaa224.delete = (options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: RedirectController505a5aa96de59168dc063a3c1edaa224.url(options),
    method: 'delete',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/marketing/banners'
*/
RedirectController505a5aa96de59168dc063a3c1edaa224.options = (options?: RouteQueryOptions): RouteDefinition<'options'> => ({
    url: RedirectController505a5aa96de59168dc063a3c1edaa224.url(options),
    method: 'options',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/marketing/banners'
*/
const RedirectController505a5aa96de59168dc063a3c1edaa224Form = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RedirectController505a5aa96de59168dc063a3c1edaa224.url(options),
    method: 'get',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/marketing/banners'
*/
RedirectController505a5aa96de59168dc063a3c1edaa224Form.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RedirectController505a5aa96de59168dc063a3c1edaa224.url(options),
    method: 'get',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/marketing/banners'
*/
RedirectController505a5aa96de59168dc063a3c1edaa224Form.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RedirectController505a5aa96de59168dc063a3c1edaa224.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/marketing/banners'
*/
RedirectController505a5aa96de59168dc063a3c1edaa224Form.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RedirectController505a5aa96de59168dc063a3c1edaa224.url(options),
    method: 'post',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/marketing/banners'
*/
RedirectController505a5aa96de59168dc063a3c1edaa224Form.put = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RedirectController505a5aa96de59168dc063a3c1edaa224.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/marketing/banners'
*/
RedirectController505a5aa96de59168dc063a3c1edaa224Form.patch = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RedirectController505a5aa96de59168dc063a3c1edaa224.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PATCH',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/marketing/banners'
*/
RedirectController505a5aa96de59168dc063a3c1edaa224Form.delete = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RedirectController505a5aa96de59168dc063a3c1edaa224.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/marketing/banners'
*/
RedirectController505a5aa96de59168dc063a3c1edaa224Form.options = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RedirectController505a5aa96de59168dc063a3c1edaa224.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'OPTIONS',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

RedirectController505a5aa96de59168dc063a3c1edaa224.form = RedirectController505a5aa96de59168dc063a3c1edaa224Form
/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/business-os'
*/
const RedirectController0f8bd9ee5dcf09d4403c5419a02a07ee = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RedirectController0f8bd9ee5dcf09d4403c5419a02a07ee.url(options),
    method: 'get',
})

RedirectController0f8bd9ee5dcf09d4403c5419a02a07ee.definition = {
    methods: ["get","head","post","put","patch","delete","options"],
    url: '/business-os',
} satisfies RouteDefinition<["get","head","post","put","patch","delete","options"]>

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/business-os'
*/
RedirectController0f8bd9ee5dcf09d4403c5419a02a07ee.url = (options?: RouteQueryOptions) => {
    return RedirectController0f8bd9ee5dcf09d4403c5419a02a07ee.definition.url + queryParams(options)
}

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/business-os'
*/
RedirectController0f8bd9ee5dcf09d4403c5419a02a07ee.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RedirectController0f8bd9ee5dcf09d4403c5419a02a07ee.url(options),
    method: 'get',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/business-os'
*/
RedirectController0f8bd9ee5dcf09d4403c5419a02a07ee.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: RedirectController0f8bd9ee5dcf09d4403c5419a02a07ee.url(options),
    method: 'head',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/business-os'
*/
RedirectController0f8bd9ee5dcf09d4403c5419a02a07ee.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: RedirectController0f8bd9ee5dcf09d4403c5419a02a07ee.url(options),
    method: 'post',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/business-os'
*/
RedirectController0f8bd9ee5dcf09d4403c5419a02a07ee.put = (options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: RedirectController0f8bd9ee5dcf09d4403c5419a02a07ee.url(options),
    method: 'put',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/business-os'
*/
RedirectController0f8bd9ee5dcf09d4403c5419a02a07ee.patch = (options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: RedirectController0f8bd9ee5dcf09d4403c5419a02a07ee.url(options),
    method: 'patch',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/business-os'
*/
RedirectController0f8bd9ee5dcf09d4403c5419a02a07ee.delete = (options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: RedirectController0f8bd9ee5dcf09d4403c5419a02a07ee.url(options),
    method: 'delete',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/business-os'
*/
RedirectController0f8bd9ee5dcf09d4403c5419a02a07ee.options = (options?: RouteQueryOptions): RouteDefinition<'options'> => ({
    url: RedirectController0f8bd9ee5dcf09d4403c5419a02a07ee.url(options),
    method: 'options',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/business-os'
*/
const RedirectController0f8bd9ee5dcf09d4403c5419a02a07eeForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RedirectController0f8bd9ee5dcf09d4403c5419a02a07ee.url(options),
    method: 'get',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/business-os'
*/
RedirectController0f8bd9ee5dcf09d4403c5419a02a07eeForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RedirectController0f8bd9ee5dcf09d4403c5419a02a07ee.url(options),
    method: 'get',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/business-os'
*/
RedirectController0f8bd9ee5dcf09d4403c5419a02a07eeForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RedirectController0f8bd9ee5dcf09d4403c5419a02a07ee.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/business-os'
*/
RedirectController0f8bd9ee5dcf09d4403c5419a02a07eeForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RedirectController0f8bd9ee5dcf09d4403c5419a02a07ee.url(options),
    method: 'post',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/business-os'
*/
RedirectController0f8bd9ee5dcf09d4403c5419a02a07eeForm.put = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RedirectController0f8bd9ee5dcf09d4403c5419a02a07ee.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/business-os'
*/
RedirectController0f8bd9ee5dcf09d4403c5419a02a07eeForm.patch = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RedirectController0f8bd9ee5dcf09d4403c5419a02a07ee.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PATCH',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/business-os'
*/
RedirectController0f8bd9ee5dcf09d4403c5419a02a07eeForm.delete = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RedirectController0f8bd9ee5dcf09d4403c5419a02a07ee.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/business-os'
*/
RedirectController0f8bd9ee5dcf09d4403c5419a02a07eeForm.options = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RedirectController0f8bd9ee5dcf09d4403c5419a02a07ee.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'OPTIONS',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

RedirectController0f8bd9ee5dcf09d4403c5419a02a07ee.form = RedirectController0f8bd9ee5dcf09d4403c5419a02a07eeForm
/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/training-interview'
*/
const RedirectController5f5827f0c3bd735ddd83b0110d8d2b43 = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RedirectController5f5827f0c3bd735ddd83b0110d8d2b43.url(options),
    method: 'get',
})

RedirectController5f5827f0c3bd735ddd83b0110d8d2b43.definition = {
    methods: ["get","head","post","put","patch","delete","options"],
    url: '/training-interview',
} satisfies RouteDefinition<["get","head","post","put","patch","delete","options"]>

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/training-interview'
*/
RedirectController5f5827f0c3bd735ddd83b0110d8d2b43.url = (options?: RouteQueryOptions) => {
    return RedirectController5f5827f0c3bd735ddd83b0110d8d2b43.definition.url + queryParams(options)
}

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/training-interview'
*/
RedirectController5f5827f0c3bd735ddd83b0110d8d2b43.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RedirectController5f5827f0c3bd735ddd83b0110d8d2b43.url(options),
    method: 'get',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/training-interview'
*/
RedirectController5f5827f0c3bd735ddd83b0110d8d2b43.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: RedirectController5f5827f0c3bd735ddd83b0110d8d2b43.url(options),
    method: 'head',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/training-interview'
*/
RedirectController5f5827f0c3bd735ddd83b0110d8d2b43.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: RedirectController5f5827f0c3bd735ddd83b0110d8d2b43.url(options),
    method: 'post',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/training-interview'
*/
RedirectController5f5827f0c3bd735ddd83b0110d8d2b43.put = (options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: RedirectController5f5827f0c3bd735ddd83b0110d8d2b43.url(options),
    method: 'put',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/training-interview'
*/
RedirectController5f5827f0c3bd735ddd83b0110d8d2b43.patch = (options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: RedirectController5f5827f0c3bd735ddd83b0110d8d2b43.url(options),
    method: 'patch',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/training-interview'
*/
RedirectController5f5827f0c3bd735ddd83b0110d8d2b43.delete = (options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: RedirectController5f5827f0c3bd735ddd83b0110d8d2b43.url(options),
    method: 'delete',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/training-interview'
*/
RedirectController5f5827f0c3bd735ddd83b0110d8d2b43.options = (options?: RouteQueryOptions): RouteDefinition<'options'> => ({
    url: RedirectController5f5827f0c3bd735ddd83b0110d8d2b43.url(options),
    method: 'options',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/training-interview'
*/
const RedirectController5f5827f0c3bd735ddd83b0110d8d2b43Form = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RedirectController5f5827f0c3bd735ddd83b0110d8d2b43.url(options),
    method: 'get',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/training-interview'
*/
RedirectController5f5827f0c3bd735ddd83b0110d8d2b43Form.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RedirectController5f5827f0c3bd735ddd83b0110d8d2b43.url(options),
    method: 'get',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/training-interview'
*/
RedirectController5f5827f0c3bd735ddd83b0110d8d2b43Form.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RedirectController5f5827f0c3bd735ddd83b0110d8d2b43.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/training-interview'
*/
RedirectController5f5827f0c3bd735ddd83b0110d8d2b43Form.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RedirectController5f5827f0c3bd735ddd83b0110d8d2b43.url(options),
    method: 'post',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/training-interview'
*/
RedirectController5f5827f0c3bd735ddd83b0110d8d2b43Form.put = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RedirectController5f5827f0c3bd735ddd83b0110d8d2b43.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/training-interview'
*/
RedirectController5f5827f0c3bd735ddd83b0110d8d2b43Form.patch = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RedirectController5f5827f0c3bd735ddd83b0110d8d2b43.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PATCH',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/training-interview'
*/
RedirectController5f5827f0c3bd735ddd83b0110d8d2b43Form.delete = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RedirectController5f5827f0c3bd735ddd83b0110d8d2b43.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/training-interview'
*/
RedirectController5f5827f0c3bd735ddd83b0110d8d2b43Form.options = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RedirectController5f5827f0c3bd735ddd83b0110d8d2b43.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'OPTIONS',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

RedirectController5f5827f0c3bd735ddd83b0110d8d2b43.form = RedirectController5f5827f0c3bd735ddd83b0110d8d2b43Form
/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/leads'
*/
const RedirectController1435e5a7ce601b581aafe259d3f5dbdb = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RedirectController1435e5a7ce601b581aafe259d3f5dbdb.url(options),
    method: 'get',
})

RedirectController1435e5a7ce601b581aafe259d3f5dbdb.definition = {
    methods: ["get","head","post","put","patch","delete","options"],
    url: '/leads',
} satisfies RouteDefinition<["get","head","post","put","patch","delete","options"]>

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/leads'
*/
RedirectController1435e5a7ce601b581aafe259d3f5dbdb.url = (options?: RouteQueryOptions) => {
    return RedirectController1435e5a7ce601b581aafe259d3f5dbdb.definition.url + queryParams(options)
}

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/leads'
*/
RedirectController1435e5a7ce601b581aafe259d3f5dbdb.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RedirectController1435e5a7ce601b581aafe259d3f5dbdb.url(options),
    method: 'get',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/leads'
*/
RedirectController1435e5a7ce601b581aafe259d3f5dbdb.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: RedirectController1435e5a7ce601b581aafe259d3f5dbdb.url(options),
    method: 'head',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/leads'
*/
RedirectController1435e5a7ce601b581aafe259d3f5dbdb.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: RedirectController1435e5a7ce601b581aafe259d3f5dbdb.url(options),
    method: 'post',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/leads'
*/
RedirectController1435e5a7ce601b581aafe259d3f5dbdb.put = (options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: RedirectController1435e5a7ce601b581aafe259d3f5dbdb.url(options),
    method: 'put',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/leads'
*/
RedirectController1435e5a7ce601b581aafe259d3f5dbdb.patch = (options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: RedirectController1435e5a7ce601b581aafe259d3f5dbdb.url(options),
    method: 'patch',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/leads'
*/
RedirectController1435e5a7ce601b581aafe259d3f5dbdb.delete = (options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: RedirectController1435e5a7ce601b581aafe259d3f5dbdb.url(options),
    method: 'delete',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/leads'
*/
RedirectController1435e5a7ce601b581aafe259d3f5dbdb.options = (options?: RouteQueryOptions): RouteDefinition<'options'> => ({
    url: RedirectController1435e5a7ce601b581aafe259d3f5dbdb.url(options),
    method: 'options',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/leads'
*/
const RedirectController1435e5a7ce601b581aafe259d3f5dbdbForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RedirectController1435e5a7ce601b581aafe259d3f5dbdb.url(options),
    method: 'get',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/leads'
*/
RedirectController1435e5a7ce601b581aafe259d3f5dbdbForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RedirectController1435e5a7ce601b581aafe259d3f5dbdb.url(options),
    method: 'get',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/leads'
*/
RedirectController1435e5a7ce601b581aafe259d3f5dbdbForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RedirectController1435e5a7ce601b581aafe259d3f5dbdb.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/leads'
*/
RedirectController1435e5a7ce601b581aafe259d3f5dbdbForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RedirectController1435e5a7ce601b581aafe259d3f5dbdb.url(options),
    method: 'post',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/leads'
*/
RedirectController1435e5a7ce601b581aafe259d3f5dbdbForm.put = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RedirectController1435e5a7ce601b581aafe259d3f5dbdb.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/leads'
*/
RedirectController1435e5a7ce601b581aafe259d3f5dbdbForm.patch = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RedirectController1435e5a7ce601b581aafe259d3f5dbdb.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PATCH',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/leads'
*/
RedirectController1435e5a7ce601b581aafe259d3f5dbdbForm.delete = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RedirectController1435e5a7ce601b581aafe259d3f5dbdb.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/leads'
*/
RedirectController1435e5a7ce601b581aafe259d3f5dbdbForm.options = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RedirectController1435e5a7ce601b581aafe259d3f5dbdb.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'OPTIONS',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

RedirectController1435e5a7ce601b581aafe259d3f5dbdb.form = RedirectController1435e5a7ce601b581aafe259d3f5dbdbForm
/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/orders'
*/
const RedirectController46d571d7fe903e8a2eecb1a2ccbb23f8 = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RedirectController46d571d7fe903e8a2eecb1a2ccbb23f8.url(options),
    method: 'get',
})

RedirectController46d571d7fe903e8a2eecb1a2ccbb23f8.definition = {
    methods: ["get","head","post","put","patch","delete","options"],
    url: '/orders',
} satisfies RouteDefinition<["get","head","post","put","patch","delete","options"]>

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/orders'
*/
RedirectController46d571d7fe903e8a2eecb1a2ccbb23f8.url = (options?: RouteQueryOptions) => {
    return RedirectController46d571d7fe903e8a2eecb1a2ccbb23f8.definition.url + queryParams(options)
}

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/orders'
*/
RedirectController46d571d7fe903e8a2eecb1a2ccbb23f8.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RedirectController46d571d7fe903e8a2eecb1a2ccbb23f8.url(options),
    method: 'get',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/orders'
*/
RedirectController46d571d7fe903e8a2eecb1a2ccbb23f8.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: RedirectController46d571d7fe903e8a2eecb1a2ccbb23f8.url(options),
    method: 'head',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/orders'
*/
RedirectController46d571d7fe903e8a2eecb1a2ccbb23f8.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: RedirectController46d571d7fe903e8a2eecb1a2ccbb23f8.url(options),
    method: 'post',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/orders'
*/
RedirectController46d571d7fe903e8a2eecb1a2ccbb23f8.put = (options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: RedirectController46d571d7fe903e8a2eecb1a2ccbb23f8.url(options),
    method: 'put',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/orders'
*/
RedirectController46d571d7fe903e8a2eecb1a2ccbb23f8.patch = (options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: RedirectController46d571d7fe903e8a2eecb1a2ccbb23f8.url(options),
    method: 'patch',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/orders'
*/
RedirectController46d571d7fe903e8a2eecb1a2ccbb23f8.delete = (options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: RedirectController46d571d7fe903e8a2eecb1a2ccbb23f8.url(options),
    method: 'delete',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/orders'
*/
RedirectController46d571d7fe903e8a2eecb1a2ccbb23f8.options = (options?: RouteQueryOptions): RouteDefinition<'options'> => ({
    url: RedirectController46d571d7fe903e8a2eecb1a2ccbb23f8.url(options),
    method: 'options',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/orders'
*/
const RedirectController46d571d7fe903e8a2eecb1a2ccbb23f8Form = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RedirectController46d571d7fe903e8a2eecb1a2ccbb23f8.url(options),
    method: 'get',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/orders'
*/
RedirectController46d571d7fe903e8a2eecb1a2ccbb23f8Form.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RedirectController46d571d7fe903e8a2eecb1a2ccbb23f8.url(options),
    method: 'get',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/orders'
*/
RedirectController46d571d7fe903e8a2eecb1a2ccbb23f8Form.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RedirectController46d571d7fe903e8a2eecb1a2ccbb23f8.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/orders'
*/
RedirectController46d571d7fe903e8a2eecb1a2ccbb23f8Form.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RedirectController46d571d7fe903e8a2eecb1a2ccbb23f8.url(options),
    method: 'post',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/orders'
*/
RedirectController46d571d7fe903e8a2eecb1a2ccbb23f8Form.put = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RedirectController46d571d7fe903e8a2eecb1a2ccbb23f8.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/orders'
*/
RedirectController46d571d7fe903e8a2eecb1a2ccbb23f8Form.patch = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RedirectController46d571d7fe903e8a2eecb1a2ccbb23f8.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PATCH',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/orders'
*/
RedirectController46d571d7fe903e8a2eecb1a2ccbb23f8Form.delete = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RedirectController46d571d7fe903e8a2eecb1a2ccbb23f8.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/orders'
*/
RedirectController46d571d7fe903e8a2eecb1a2ccbb23f8Form.options = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RedirectController46d571d7fe903e8a2eecb1a2ccbb23f8.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'OPTIONS',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

RedirectController46d571d7fe903e8a2eecb1a2ccbb23f8.form = RedirectController46d571d7fe903e8a2eecb1a2ccbb23f8Form
/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/automation/templates'
*/
const RedirectControllerf1f9665140cfdcbe85ecd3b7088e82a7 = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RedirectControllerf1f9665140cfdcbe85ecd3b7088e82a7.url(options),
    method: 'get',
})

RedirectControllerf1f9665140cfdcbe85ecd3b7088e82a7.definition = {
    methods: ["get","head","post","put","patch","delete","options"],
    url: '/automation/templates',
} satisfies RouteDefinition<["get","head","post","put","patch","delete","options"]>

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/automation/templates'
*/
RedirectControllerf1f9665140cfdcbe85ecd3b7088e82a7.url = (options?: RouteQueryOptions) => {
    return RedirectControllerf1f9665140cfdcbe85ecd3b7088e82a7.definition.url + queryParams(options)
}

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/automation/templates'
*/
RedirectControllerf1f9665140cfdcbe85ecd3b7088e82a7.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RedirectControllerf1f9665140cfdcbe85ecd3b7088e82a7.url(options),
    method: 'get',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/automation/templates'
*/
RedirectControllerf1f9665140cfdcbe85ecd3b7088e82a7.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: RedirectControllerf1f9665140cfdcbe85ecd3b7088e82a7.url(options),
    method: 'head',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/automation/templates'
*/
RedirectControllerf1f9665140cfdcbe85ecd3b7088e82a7.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: RedirectControllerf1f9665140cfdcbe85ecd3b7088e82a7.url(options),
    method: 'post',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/automation/templates'
*/
RedirectControllerf1f9665140cfdcbe85ecd3b7088e82a7.put = (options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: RedirectControllerf1f9665140cfdcbe85ecd3b7088e82a7.url(options),
    method: 'put',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/automation/templates'
*/
RedirectControllerf1f9665140cfdcbe85ecd3b7088e82a7.patch = (options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: RedirectControllerf1f9665140cfdcbe85ecd3b7088e82a7.url(options),
    method: 'patch',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/automation/templates'
*/
RedirectControllerf1f9665140cfdcbe85ecd3b7088e82a7.delete = (options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: RedirectControllerf1f9665140cfdcbe85ecd3b7088e82a7.url(options),
    method: 'delete',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/automation/templates'
*/
RedirectControllerf1f9665140cfdcbe85ecd3b7088e82a7.options = (options?: RouteQueryOptions): RouteDefinition<'options'> => ({
    url: RedirectControllerf1f9665140cfdcbe85ecd3b7088e82a7.url(options),
    method: 'options',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/automation/templates'
*/
const RedirectControllerf1f9665140cfdcbe85ecd3b7088e82a7Form = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RedirectControllerf1f9665140cfdcbe85ecd3b7088e82a7.url(options),
    method: 'get',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/automation/templates'
*/
RedirectControllerf1f9665140cfdcbe85ecd3b7088e82a7Form.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RedirectControllerf1f9665140cfdcbe85ecd3b7088e82a7.url(options),
    method: 'get',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/automation/templates'
*/
RedirectControllerf1f9665140cfdcbe85ecd3b7088e82a7Form.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RedirectControllerf1f9665140cfdcbe85ecd3b7088e82a7.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/automation/templates'
*/
RedirectControllerf1f9665140cfdcbe85ecd3b7088e82a7Form.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RedirectControllerf1f9665140cfdcbe85ecd3b7088e82a7.url(options),
    method: 'post',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/automation/templates'
*/
RedirectControllerf1f9665140cfdcbe85ecd3b7088e82a7Form.put = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RedirectControllerf1f9665140cfdcbe85ecd3b7088e82a7.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/automation/templates'
*/
RedirectControllerf1f9665140cfdcbe85ecd3b7088e82a7Form.patch = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RedirectControllerf1f9665140cfdcbe85ecd3b7088e82a7.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PATCH',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/automation/templates'
*/
RedirectControllerf1f9665140cfdcbe85ecd3b7088e82a7Form.delete = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RedirectControllerf1f9665140cfdcbe85ecd3b7088e82a7.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/automation/templates'
*/
RedirectControllerf1f9665140cfdcbe85ecd3b7088e82a7Form.options = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RedirectControllerf1f9665140cfdcbe85ecd3b7088e82a7.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'OPTIONS',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

RedirectControllerf1f9665140cfdcbe85ecd3b7088e82a7.form = RedirectControllerf1f9665140cfdcbe85ecd3b7088e82a7Form
/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/automation/broadcasts'
*/
const RedirectController60aedcfd31495e745b2d4bb81d9590e2 = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RedirectController60aedcfd31495e745b2d4bb81d9590e2.url(options),
    method: 'get',
})

RedirectController60aedcfd31495e745b2d4bb81d9590e2.definition = {
    methods: ["get","head","post","put","patch","delete","options"],
    url: '/automation/broadcasts',
} satisfies RouteDefinition<["get","head","post","put","patch","delete","options"]>

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/automation/broadcasts'
*/
RedirectController60aedcfd31495e745b2d4bb81d9590e2.url = (options?: RouteQueryOptions) => {
    return RedirectController60aedcfd31495e745b2d4bb81d9590e2.definition.url + queryParams(options)
}

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/automation/broadcasts'
*/
RedirectController60aedcfd31495e745b2d4bb81d9590e2.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RedirectController60aedcfd31495e745b2d4bb81d9590e2.url(options),
    method: 'get',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/automation/broadcasts'
*/
RedirectController60aedcfd31495e745b2d4bb81d9590e2.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: RedirectController60aedcfd31495e745b2d4bb81d9590e2.url(options),
    method: 'head',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/automation/broadcasts'
*/
RedirectController60aedcfd31495e745b2d4bb81d9590e2.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: RedirectController60aedcfd31495e745b2d4bb81d9590e2.url(options),
    method: 'post',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/automation/broadcasts'
*/
RedirectController60aedcfd31495e745b2d4bb81d9590e2.put = (options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: RedirectController60aedcfd31495e745b2d4bb81d9590e2.url(options),
    method: 'put',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/automation/broadcasts'
*/
RedirectController60aedcfd31495e745b2d4bb81d9590e2.patch = (options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: RedirectController60aedcfd31495e745b2d4bb81d9590e2.url(options),
    method: 'patch',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/automation/broadcasts'
*/
RedirectController60aedcfd31495e745b2d4bb81d9590e2.delete = (options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: RedirectController60aedcfd31495e745b2d4bb81d9590e2.url(options),
    method: 'delete',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/automation/broadcasts'
*/
RedirectController60aedcfd31495e745b2d4bb81d9590e2.options = (options?: RouteQueryOptions): RouteDefinition<'options'> => ({
    url: RedirectController60aedcfd31495e745b2d4bb81d9590e2.url(options),
    method: 'options',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/automation/broadcasts'
*/
const RedirectController60aedcfd31495e745b2d4bb81d9590e2Form = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RedirectController60aedcfd31495e745b2d4bb81d9590e2.url(options),
    method: 'get',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/automation/broadcasts'
*/
RedirectController60aedcfd31495e745b2d4bb81d9590e2Form.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RedirectController60aedcfd31495e745b2d4bb81d9590e2.url(options),
    method: 'get',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/automation/broadcasts'
*/
RedirectController60aedcfd31495e745b2d4bb81d9590e2Form.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RedirectController60aedcfd31495e745b2d4bb81d9590e2.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/automation/broadcasts'
*/
RedirectController60aedcfd31495e745b2d4bb81d9590e2Form.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RedirectController60aedcfd31495e745b2d4bb81d9590e2.url(options),
    method: 'post',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/automation/broadcasts'
*/
RedirectController60aedcfd31495e745b2d4bb81d9590e2Form.put = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RedirectController60aedcfd31495e745b2d4bb81d9590e2.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/automation/broadcasts'
*/
RedirectController60aedcfd31495e745b2d4bb81d9590e2Form.patch = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RedirectController60aedcfd31495e745b2d4bb81d9590e2.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PATCH',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/automation/broadcasts'
*/
RedirectController60aedcfd31495e745b2d4bb81d9590e2Form.delete = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RedirectController60aedcfd31495e745b2d4bb81d9590e2.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/automation/broadcasts'
*/
RedirectController60aedcfd31495e745b2d4bb81d9590e2Form.options = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RedirectController60aedcfd31495e745b2d4bb81d9590e2.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'OPTIONS',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

RedirectController60aedcfd31495e745b2d4bb81d9590e2.form = RedirectController60aedcfd31495e745b2d4bb81d9590e2Form
/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/automation/integrations'
*/
const RedirectControllerc137e953daa276d8b9cdc82d2a08a795 = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RedirectControllerc137e953daa276d8b9cdc82d2a08a795.url(options),
    method: 'get',
})

RedirectControllerc137e953daa276d8b9cdc82d2a08a795.definition = {
    methods: ["get","head","post","put","patch","delete","options"],
    url: '/automation/integrations',
} satisfies RouteDefinition<["get","head","post","put","patch","delete","options"]>

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/automation/integrations'
*/
RedirectControllerc137e953daa276d8b9cdc82d2a08a795.url = (options?: RouteQueryOptions) => {
    return RedirectControllerc137e953daa276d8b9cdc82d2a08a795.definition.url + queryParams(options)
}

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/automation/integrations'
*/
RedirectControllerc137e953daa276d8b9cdc82d2a08a795.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RedirectControllerc137e953daa276d8b9cdc82d2a08a795.url(options),
    method: 'get',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/automation/integrations'
*/
RedirectControllerc137e953daa276d8b9cdc82d2a08a795.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: RedirectControllerc137e953daa276d8b9cdc82d2a08a795.url(options),
    method: 'head',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/automation/integrations'
*/
RedirectControllerc137e953daa276d8b9cdc82d2a08a795.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: RedirectControllerc137e953daa276d8b9cdc82d2a08a795.url(options),
    method: 'post',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/automation/integrations'
*/
RedirectControllerc137e953daa276d8b9cdc82d2a08a795.put = (options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: RedirectControllerc137e953daa276d8b9cdc82d2a08a795.url(options),
    method: 'put',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/automation/integrations'
*/
RedirectControllerc137e953daa276d8b9cdc82d2a08a795.patch = (options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: RedirectControllerc137e953daa276d8b9cdc82d2a08a795.url(options),
    method: 'patch',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/automation/integrations'
*/
RedirectControllerc137e953daa276d8b9cdc82d2a08a795.delete = (options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: RedirectControllerc137e953daa276d8b9cdc82d2a08a795.url(options),
    method: 'delete',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/automation/integrations'
*/
RedirectControllerc137e953daa276d8b9cdc82d2a08a795.options = (options?: RouteQueryOptions): RouteDefinition<'options'> => ({
    url: RedirectControllerc137e953daa276d8b9cdc82d2a08a795.url(options),
    method: 'options',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/automation/integrations'
*/
const RedirectControllerc137e953daa276d8b9cdc82d2a08a795Form = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RedirectControllerc137e953daa276d8b9cdc82d2a08a795.url(options),
    method: 'get',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/automation/integrations'
*/
RedirectControllerc137e953daa276d8b9cdc82d2a08a795Form.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RedirectControllerc137e953daa276d8b9cdc82d2a08a795.url(options),
    method: 'get',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/automation/integrations'
*/
RedirectControllerc137e953daa276d8b9cdc82d2a08a795Form.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RedirectControllerc137e953daa276d8b9cdc82d2a08a795.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/automation/integrations'
*/
RedirectControllerc137e953daa276d8b9cdc82d2a08a795Form.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RedirectControllerc137e953daa276d8b9cdc82d2a08a795.url(options),
    method: 'post',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/automation/integrations'
*/
RedirectControllerc137e953daa276d8b9cdc82d2a08a795Form.put = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RedirectControllerc137e953daa276d8b9cdc82d2a08a795.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/automation/integrations'
*/
RedirectControllerc137e953daa276d8b9cdc82d2a08a795Form.patch = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RedirectControllerc137e953daa276d8b9cdc82d2a08a795.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PATCH',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/automation/integrations'
*/
RedirectControllerc137e953daa276d8b9cdc82d2a08a795Form.delete = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RedirectControllerc137e953daa276d8b9cdc82d2a08a795.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/automation/integrations'
*/
RedirectControllerc137e953daa276d8b9cdc82d2a08a795Form.options = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RedirectControllerc137e953daa276d8b9cdc82d2a08a795.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'OPTIONS',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

RedirectControllerc137e953daa276d8b9cdc82d2a08a795.form = RedirectControllerc137e953daa276d8b9cdc82d2a08a795Form
/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/reports/payments'
*/
const RedirectController67265ac718c95b3b4078db256dbb452d = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RedirectController67265ac718c95b3b4078db256dbb452d.url(options),
    method: 'get',
})

RedirectController67265ac718c95b3b4078db256dbb452d.definition = {
    methods: ["get","head","post","put","patch","delete","options"],
    url: '/reports/payments',
} satisfies RouteDefinition<["get","head","post","put","patch","delete","options"]>

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/reports/payments'
*/
RedirectController67265ac718c95b3b4078db256dbb452d.url = (options?: RouteQueryOptions) => {
    return RedirectController67265ac718c95b3b4078db256dbb452d.definition.url + queryParams(options)
}

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/reports/payments'
*/
RedirectController67265ac718c95b3b4078db256dbb452d.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RedirectController67265ac718c95b3b4078db256dbb452d.url(options),
    method: 'get',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/reports/payments'
*/
RedirectController67265ac718c95b3b4078db256dbb452d.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: RedirectController67265ac718c95b3b4078db256dbb452d.url(options),
    method: 'head',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/reports/payments'
*/
RedirectController67265ac718c95b3b4078db256dbb452d.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: RedirectController67265ac718c95b3b4078db256dbb452d.url(options),
    method: 'post',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/reports/payments'
*/
RedirectController67265ac718c95b3b4078db256dbb452d.put = (options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: RedirectController67265ac718c95b3b4078db256dbb452d.url(options),
    method: 'put',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/reports/payments'
*/
RedirectController67265ac718c95b3b4078db256dbb452d.patch = (options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: RedirectController67265ac718c95b3b4078db256dbb452d.url(options),
    method: 'patch',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/reports/payments'
*/
RedirectController67265ac718c95b3b4078db256dbb452d.delete = (options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: RedirectController67265ac718c95b3b4078db256dbb452d.url(options),
    method: 'delete',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/reports/payments'
*/
RedirectController67265ac718c95b3b4078db256dbb452d.options = (options?: RouteQueryOptions): RouteDefinition<'options'> => ({
    url: RedirectController67265ac718c95b3b4078db256dbb452d.url(options),
    method: 'options',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/reports/payments'
*/
const RedirectController67265ac718c95b3b4078db256dbb452dForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RedirectController67265ac718c95b3b4078db256dbb452d.url(options),
    method: 'get',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/reports/payments'
*/
RedirectController67265ac718c95b3b4078db256dbb452dForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RedirectController67265ac718c95b3b4078db256dbb452d.url(options),
    method: 'get',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/reports/payments'
*/
RedirectController67265ac718c95b3b4078db256dbb452dForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RedirectController67265ac718c95b3b4078db256dbb452d.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/reports/payments'
*/
RedirectController67265ac718c95b3b4078db256dbb452dForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RedirectController67265ac718c95b3b4078db256dbb452d.url(options),
    method: 'post',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/reports/payments'
*/
RedirectController67265ac718c95b3b4078db256dbb452dForm.put = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RedirectController67265ac718c95b3b4078db256dbb452d.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/reports/payments'
*/
RedirectController67265ac718c95b3b4078db256dbb452dForm.patch = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RedirectController67265ac718c95b3b4078db256dbb452d.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PATCH',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/reports/payments'
*/
RedirectController67265ac718c95b3b4078db256dbb452dForm.delete = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RedirectController67265ac718c95b3b4078db256dbb452d.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/reports/payments'
*/
RedirectController67265ac718c95b3b4078db256dbb452dForm.options = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RedirectController67265ac718c95b3b4078db256dbb452d.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'OPTIONS',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

RedirectController67265ac718c95b3b4078db256dbb452d.form = RedirectController67265ac718c95b3b4078db256dbb452dForm
/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/reports/payments/export'
*/
const RedirectController39dda7f9170a337261507972467d4815 = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RedirectController39dda7f9170a337261507972467d4815.url(options),
    method: 'get',
})

RedirectController39dda7f9170a337261507972467d4815.definition = {
    methods: ["get","head","post","put","patch","delete","options"],
    url: '/reports/payments/export',
} satisfies RouteDefinition<["get","head","post","put","patch","delete","options"]>

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/reports/payments/export'
*/
RedirectController39dda7f9170a337261507972467d4815.url = (options?: RouteQueryOptions) => {
    return RedirectController39dda7f9170a337261507972467d4815.definition.url + queryParams(options)
}

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/reports/payments/export'
*/
RedirectController39dda7f9170a337261507972467d4815.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RedirectController39dda7f9170a337261507972467d4815.url(options),
    method: 'get',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/reports/payments/export'
*/
RedirectController39dda7f9170a337261507972467d4815.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: RedirectController39dda7f9170a337261507972467d4815.url(options),
    method: 'head',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/reports/payments/export'
*/
RedirectController39dda7f9170a337261507972467d4815.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: RedirectController39dda7f9170a337261507972467d4815.url(options),
    method: 'post',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/reports/payments/export'
*/
RedirectController39dda7f9170a337261507972467d4815.put = (options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: RedirectController39dda7f9170a337261507972467d4815.url(options),
    method: 'put',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/reports/payments/export'
*/
RedirectController39dda7f9170a337261507972467d4815.patch = (options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: RedirectController39dda7f9170a337261507972467d4815.url(options),
    method: 'patch',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/reports/payments/export'
*/
RedirectController39dda7f9170a337261507972467d4815.delete = (options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: RedirectController39dda7f9170a337261507972467d4815.url(options),
    method: 'delete',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/reports/payments/export'
*/
RedirectController39dda7f9170a337261507972467d4815.options = (options?: RouteQueryOptions): RouteDefinition<'options'> => ({
    url: RedirectController39dda7f9170a337261507972467d4815.url(options),
    method: 'options',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/reports/payments/export'
*/
const RedirectController39dda7f9170a337261507972467d4815Form = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RedirectController39dda7f9170a337261507972467d4815.url(options),
    method: 'get',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/reports/payments/export'
*/
RedirectController39dda7f9170a337261507972467d4815Form.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RedirectController39dda7f9170a337261507972467d4815.url(options),
    method: 'get',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/reports/payments/export'
*/
RedirectController39dda7f9170a337261507972467d4815Form.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RedirectController39dda7f9170a337261507972467d4815.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/reports/payments/export'
*/
RedirectController39dda7f9170a337261507972467d4815Form.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RedirectController39dda7f9170a337261507972467d4815.url(options),
    method: 'post',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/reports/payments/export'
*/
RedirectController39dda7f9170a337261507972467d4815Form.put = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RedirectController39dda7f9170a337261507972467d4815.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/reports/payments/export'
*/
RedirectController39dda7f9170a337261507972467d4815Form.patch = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RedirectController39dda7f9170a337261507972467d4815.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PATCH',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/reports/payments/export'
*/
RedirectController39dda7f9170a337261507972467d4815Form.delete = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RedirectController39dda7f9170a337261507972467d4815.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/reports/payments/export'
*/
RedirectController39dda7f9170a337261507972467d4815Form.options = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RedirectController39dda7f9170a337261507972467d4815.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'OPTIONS',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

RedirectController39dda7f9170a337261507972467d4815.form = RedirectController39dda7f9170a337261507972467d4815Form
/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/settings'
*/
const RedirectController4b87d2df7e3aa853f6720faea796e36c = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RedirectController4b87d2df7e3aa853f6720faea796e36c.url(options),
    method: 'get',
})

RedirectController4b87d2df7e3aa853f6720faea796e36c.definition = {
    methods: ["get","head","post","put","patch","delete","options"],
    url: '/settings',
} satisfies RouteDefinition<["get","head","post","put","patch","delete","options"]>

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/settings'
*/
RedirectController4b87d2df7e3aa853f6720faea796e36c.url = (options?: RouteQueryOptions) => {
    return RedirectController4b87d2df7e3aa853f6720faea796e36c.definition.url + queryParams(options)
}

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/settings'
*/
RedirectController4b87d2df7e3aa853f6720faea796e36c.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RedirectController4b87d2df7e3aa853f6720faea796e36c.url(options),
    method: 'get',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/settings'
*/
RedirectController4b87d2df7e3aa853f6720faea796e36c.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: RedirectController4b87d2df7e3aa853f6720faea796e36c.url(options),
    method: 'head',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/settings'
*/
RedirectController4b87d2df7e3aa853f6720faea796e36c.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: RedirectController4b87d2df7e3aa853f6720faea796e36c.url(options),
    method: 'post',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/settings'
*/
RedirectController4b87d2df7e3aa853f6720faea796e36c.put = (options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: RedirectController4b87d2df7e3aa853f6720faea796e36c.url(options),
    method: 'put',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/settings'
*/
RedirectController4b87d2df7e3aa853f6720faea796e36c.patch = (options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: RedirectController4b87d2df7e3aa853f6720faea796e36c.url(options),
    method: 'patch',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/settings'
*/
RedirectController4b87d2df7e3aa853f6720faea796e36c.delete = (options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: RedirectController4b87d2df7e3aa853f6720faea796e36c.url(options),
    method: 'delete',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/settings'
*/
RedirectController4b87d2df7e3aa853f6720faea796e36c.options = (options?: RouteQueryOptions): RouteDefinition<'options'> => ({
    url: RedirectController4b87d2df7e3aa853f6720faea796e36c.url(options),
    method: 'options',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/settings'
*/
const RedirectController4b87d2df7e3aa853f6720faea796e36cForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RedirectController4b87d2df7e3aa853f6720faea796e36c.url(options),
    method: 'get',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/settings'
*/
RedirectController4b87d2df7e3aa853f6720faea796e36cForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RedirectController4b87d2df7e3aa853f6720faea796e36c.url(options),
    method: 'get',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/settings'
*/
RedirectController4b87d2df7e3aa853f6720faea796e36cForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RedirectController4b87d2df7e3aa853f6720faea796e36c.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/settings'
*/
RedirectController4b87d2df7e3aa853f6720faea796e36cForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RedirectController4b87d2df7e3aa853f6720faea796e36c.url(options),
    method: 'post',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/settings'
*/
RedirectController4b87d2df7e3aa853f6720faea796e36cForm.put = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RedirectController4b87d2df7e3aa853f6720faea796e36c.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/settings'
*/
RedirectController4b87d2df7e3aa853f6720faea796e36cForm.patch = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RedirectController4b87d2df7e3aa853f6720faea796e36c.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PATCH',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/settings'
*/
RedirectController4b87d2df7e3aa853f6720faea796e36cForm.delete = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RedirectController4b87d2df7e3aa853f6720faea796e36c.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @see vendor/laravel/framework/src/Illuminate/Routing/RedirectController.php:19
* @route '/settings'
*/
RedirectController4b87d2df7e3aa853f6720faea796e36cForm.options = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RedirectController4b87d2df7e3aa853f6720faea796e36c.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'OPTIONS',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

RedirectController4b87d2df7e3aa853f6720faea796e36c.form = RedirectController4b87d2df7e3aa853f6720faea796e36cForm

/**
* Multiple routes resolve to \Illuminate\Routing\RedirectController::RedirectController, so this export is a
* dictionary keyed by URI rather than a callable. Call a specific route with `RedirectController['<uri>'](...)`,
* or import the route by name from your generated `routes/` directory.
*/
const RedirectController = {
    '/website-home': RedirectController350587138de36d7f6c21f27ed68373f4,
    '/terms': RedirectController619dc3a99425f668ea9cab64e6648cb4,
    '/privacy': RedirectControllera2c058616aeb0c9393ca03a98bc05c02,
    '/marketing/banners': RedirectController505a5aa96de59168dc063a3c1edaa224,
    '/business-os': RedirectController0f8bd9ee5dcf09d4403c5419a02a07ee,
    '/training-interview': RedirectController5f5827f0c3bd735ddd83b0110d8d2b43,
    '/leads': RedirectController1435e5a7ce601b581aafe259d3f5dbdb,
    '/orders': RedirectController46d571d7fe903e8a2eecb1a2ccbb23f8,
    '/automation/templates': RedirectControllerf1f9665140cfdcbe85ecd3b7088e82a7,
    '/automation/broadcasts': RedirectController60aedcfd31495e745b2d4bb81d9590e2,
    '/automation/integrations': RedirectControllerc137e953daa276d8b9cdc82d2a08a795,
    '/reports/payments': RedirectController67265ac718c95b3b4078db256dbb452d,
    '/reports/payments/export': RedirectController39dda7f9170a337261507972467d4815,
    '/settings': RedirectController4b87d2df7e3aa853f6720faea796e36c,
}

export default RedirectController