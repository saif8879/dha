import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../wayfinder'
/**
* @see \App\Http\Controllers\CrmExpansionController::update
* @see app/Http/Controllers/CrmExpansionController.php:32
* @route '/crm-expansion/profile'
*/
export const update = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: update.url(options),
    method: 'post',
})

update.definition = {
    methods: ["post"],
    url: '/crm-expansion/profile',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\CrmExpansionController::update
* @see app/Http/Controllers/CrmExpansionController.php:32
* @route '/crm-expansion/profile'
*/
update.url = (options?: RouteQueryOptions) => {
    return update.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\CrmExpansionController::update
* @see app/Http/Controllers/CrmExpansionController.php:32
* @route '/crm-expansion/profile'
*/
update.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: update.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\CrmExpansionController::update
* @see app/Http/Controllers/CrmExpansionController.php:32
* @route '/crm-expansion/profile'
*/
const updateForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: update.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\CrmExpansionController::update
* @see app/Http/Controllers/CrmExpansionController.php:32
* @route '/crm-expansion/profile'
*/
updateForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: update.url(options),
    method: 'post',
})

update.form = updateForm

const profile = {
    update: Object.assign(update, update),
}

export default profile