import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Api\SocialPostController::store
* @see app/Http/Controllers/Api/SocialPostController.php:22
* @route '/api/mobile/social-posts'
*/
const store466ab919ab9afd84fb6782e1a857a3dd = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store466ab919ab9afd84fb6782e1a857a3dd.url(options),
    method: 'post',
})

store466ab919ab9afd84fb6782e1a857a3dd.definition = {
    methods: ["post"],
    url: '/api/mobile/social-posts',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\SocialPostController::store
* @see app/Http/Controllers/Api/SocialPostController.php:22
* @route '/api/mobile/social-posts'
*/
store466ab919ab9afd84fb6782e1a857a3dd.url = (options?: RouteQueryOptions) => {
    return store466ab919ab9afd84fb6782e1a857a3dd.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\SocialPostController::store
* @see app/Http/Controllers/Api/SocialPostController.php:22
* @route '/api/mobile/social-posts'
*/
store466ab919ab9afd84fb6782e1a857a3dd.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store466ab919ab9afd84fb6782e1a857a3dd.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\SocialPostController::store
* @see app/Http/Controllers/Api/SocialPostController.php:22
* @route '/api/mobile/social-posts'
*/
const store466ab919ab9afd84fb6782e1a857a3ddForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store466ab919ab9afd84fb6782e1a857a3dd.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\SocialPostController::store
* @see app/Http/Controllers/Api/SocialPostController.php:22
* @route '/api/mobile/social-posts'
*/
store466ab919ab9afd84fb6782e1a857a3ddForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store466ab919ab9afd84fb6782e1a857a3dd.url(options),
    method: 'post',
})

store466ab919ab9afd84fb6782e1a857a3dd.form = store466ab919ab9afd84fb6782e1a857a3ddForm
/**
* @see \App\Http\Controllers\Api\SocialPostController::store
* @see app/Http/Controllers/Api/SocialPostController.php:22
* @route '/api/social-posts'
*/
const store49ef363419dcb71c17e1b8c496cb2321 = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store49ef363419dcb71c17e1b8c496cb2321.url(options),
    method: 'post',
})

store49ef363419dcb71c17e1b8c496cb2321.definition = {
    methods: ["post"],
    url: '/api/social-posts',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\SocialPostController::store
* @see app/Http/Controllers/Api/SocialPostController.php:22
* @route '/api/social-posts'
*/
store49ef363419dcb71c17e1b8c496cb2321.url = (options?: RouteQueryOptions) => {
    return store49ef363419dcb71c17e1b8c496cb2321.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\SocialPostController::store
* @see app/Http/Controllers/Api/SocialPostController.php:22
* @route '/api/social-posts'
*/
store49ef363419dcb71c17e1b8c496cb2321.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store49ef363419dcb71c17e1b8c496cb2321.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\SocialPostController::store
* @see app/Http/Controllers/Api/SocialPostController.php:22
* @route '/api/social-posts'
*/
const store49ef363419dcb71c17e1b8c496cb2321Form = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store49ef363419dcb71c17e1b8c496cb2321.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\SocialPostController::store
* @see app/Http/Controllers/Api/SocialPostController.php:22
* @route '/api/social-posts'
*/
store49ef363419dcb71c17e1b8c496cb2321Form.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store49ef363419dcb71c17e1b8c496cb2321.url(options),
    method: 'post',
})

store49ef363419dcb71c17e1b8c496cb2321.form = store49ef363419dcb71c17e1b8c496cb2321Form

/**
* Multiple routes resolve to \App\Http\Controllers\Api\SocialPostController::store, so this export is a
* dictionary keyed by URI rather than a callable. Call a specific route with `store['<uri>'](...)`,
* or import the route by name from your generated `routes/` directory.
*/
export const store = {
    '/api/mobile/social-posts': store466ab919ab9afd84fb6782e1a857a3dd,
    '/api/social-posts': store49ef363419dcb71c17e1b8c496cb2321,
}

const SocialPostController = { store }

export default SocialPostController