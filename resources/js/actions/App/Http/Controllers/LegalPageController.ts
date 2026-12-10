import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\LegalPageController::terms
* @see app/Http/Controllers/LegalPageController.php:13
* @route '/terms-and-conditions'
*/
export const terms = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: terms.url(options),
    method: 'get',
})

terms.definition = {
    methods: ["get","head"],
    url: '/terms-and-conditions',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\LegalPageController::terms
* @see app/Http/Controllers/LegalPageController.php:13
* @route '/terms-and-conditions'
*/
terms.url = (options?: RouteQueryOptions) => {
    return terms.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\LegalPageController::terms
* @see app/Http/Controllers/LegalPageController.php:13
* @route '/terms-and-conditions'
*/
terms.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: terms.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\LegalPageController::terms
* @see app/Http/Controllers/LegalPageController.php:13
* @route '/terms-and-conditions'
*/
terms.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: terms.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\LegalPageController::terms
* @see app/Http/Controllers/LegalPageController.php:13
* @route '/terms-and-conditions'
*/
const termsForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: terms.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\LegalPageController::terms
* @see app/Http/Controllers/LegalPageController.php:13
* @route '/terms-and-conditions'
*/
termsForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: terms.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\LegalPageController::terms
* @see app/Http/Controllers/LegalPageController.php:13
* @route '/terms-and-conditions'
*/
termsForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: terms.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

terms.form = termsForm

/**
* @see \App\Http\Controllers\LegalPageController::privacy
* @see app/Http/Controllers/LegalPageController.php:18
* @route '/privacy-policy'
*/
export const privacy = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: privacy.url(options),
    method: 'get',
})

privacy.definition = {
    methods: ["get","head"],
    url: '/privacy-policy',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\LegalPageController::privacy
* @see app/Http/Controllers/LegalPageController.php:18
* @route '/privacy-policy'
*/
privacy.url = (options?: RouteQueryOptions) => {
    return privacy.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\LegalPageController::privacy
* @see app/Http/Controllers/LegalPageController.php:18
* @route '/privacy-policy'
*/
privacy.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: privacy.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\LegalPageController::privacy
* @see app/Http/Controllers/LegalPageController.php:18
* @route '/privacy-policy'
*/
privacy.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: privacy.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\LegalPageController::privacy
* @see app/Http/Controllers/LegalPageController.php:18
* @route '/privacy-policy'
*/
const privacyForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: privacy.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\LegalPageController::privacy
* @see app/Http/Controllers/LegalPageController.php:18
* @route '/privacy-policy'
*/
privacyForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: privacy.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\LegalPageController::privacy
* @see app/Http/Controllers/LegalPageController.php:18
* @route '/privacy-policy'
*/
privacyForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: privacy.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

privacy.form = privacyForm

const LegalPageController = { terms, privacy }

export default LegalPageController