import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Api\LanguagePreferenceController::update
* @see app/Http/Controllers/Api/LanguagePreferenceController.php:14
* @route '/api/mobile/preferences/language'
*/
export const update = (options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: update.url(options),
    method: 'put',
})

update.definition = {
    methods: ["put"],
    url: '/api/mobile/preferences/language',
} satisfies RouteDefinition<["put"]>

/**
* @see \App\Http\Controllers\Api\LanguagePreferenceController::update
* @see app/Http/Controllers/Api/LanguagePreferenceController.php:14
* @route '/api/mobile/preferences/language'
*/
update.url = (options?: RouteQueryOptions) => {
    return update.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\LanguagePreferenceController::update
* @see app/Http/Controllers/Api/LanguagePreferenceController.php:14
* @route '/api/mobile/preferences/language'
*/
update.put = (options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: update.url(options),
    method: 'put',
})

/**
* @see \App\Http\Controllers\Api\LanguagePreferenceController::update
* @see app/Http/Controllers/Api/LanguagePreferenceController.php:14
* @route '/api/mobile/preferences/language'
*/
const updateForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: update.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\LanguagePreferenceController::update
* @see app/Http/Controllers/Api/LanguagePreferenceController.php:14
* @route '/api/mobile/preferences/language'
*/
updateForm.put = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: update.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PUT',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

update.form = updateForm

const LanguagePreferenceController = { update }

export default LanguagePreferenceController