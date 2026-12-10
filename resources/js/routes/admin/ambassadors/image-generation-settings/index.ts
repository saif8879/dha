import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\Admin\BrandAmbassadorController::update
* @see app/Http/Controllers/Admin/BrandAmbassadorController.php:40
* @route '/admin/ambassadors/image-generation-settings'
*/
export const update = (options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: update.url(options),
    method: 'put',
})

update.definition = {
    methods: ["put"],
    url: '/admin/ambassadors/image-generation-settings',
} satisfies RouteDefinition<["put"]>

/**
* @see \App\Http\Controllers\Admin\BrandAmbassadorController::update
* @see app/Http/Controllers/Admin/BrandAmbassadorController.php:40
* @route '/admin/ambassadors/image-generation-settings'
*/
update.url = (options?: RouteQueryOptions) => {
    return update.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\BrandAmbassadorController::update
* @see app/Http/Controllers/Admin/BrandAmbassadorController.php:40
* @route '/admin/ambassadors/image-generation-settings'
*/
update.put = (options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: update.url(options),
    method: 'put',
})

/**
* @see \App\Http\Controllers\Admin\BrandAmbassadorController::update
* @see app/Http/Controllers/Admin/BrandAmbassadorController.php:40
* @route '/admin/ambassadors/image-generation-settings'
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
* @see \App\Http\Controllers\Admin\BrandAmbassadorController::update
* @see app/Http/Controllers/Admin/BrandAmbassadorController.php:40
* @route '/admin/ambassadors/image-generation-settings'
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

const imageGenerationSettings = {
    update: Object.assign(update, update),
}

export default imageGenerationSettings