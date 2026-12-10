import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../wayfinder'
import profile from './profile'
import website from './website'
/**
* @see \App\Http\Controllers\CrmExpansionController::expansion
* @see app/Http/Controllers/CrmExpansionController.php:15
* @route '/crm-expansion'
*/
export const expansion = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: expansion.url(options),
    method: 'get',
})

expansion.definition = {
    methods: ["get","head"],
    url: '/crm-expansion',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\CrmExpansionController::expansion
* @see app/Http/Controllers/CrmExpansionController.php:15
* @route '/crm-expansion'
*/
expansion.url = (options?: RouteQueryOptions) => {
    return expansion.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\CrmExpansionController::expansion
* @see app/Http/Controllers/CrmExpansionController.php:15
* @route '/crm-expansion'
*/
expansion.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: expansion.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\CrmExpansionController::expansion
* @see app/Http/Controllers/CrmExpansionController.php:15
* @route '/crm-expansion'
*/
expansion.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: expansion.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\CrmExpansionController::expansion
* @see app/Http/Controllers/CrmExpansionController.php:15
* @route '/crm-expansion'
*/
const expansionForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: expansion.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\CrmExpansionController::expansion
* @see app/Http/Controllers/CrmExpansionController.php:15
* @route '/crm-expansion'
*/
expansionForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: expansion.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\CrmExpansionController::expansion
* @see app/Http/Controllers/CrmExpansionController.php:15
* @route '/crm-expansion'
*/
expansionForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: expansion.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

expansion.form = expansionForm

const crm = {
    expansion: Object.assign(expansion, expansion),
    profile: Object.assign(profile, profile),
    website: Object.assign(website, website),
}

export default crm