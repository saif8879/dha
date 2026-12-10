import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\CrmExpansionController::index
* @see app/Http/Controllers/CrmExpansionController.php:15
* @route '/crm-expansion'
*/
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/crm-expansion',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\CrmExpansionController::index
* @see app/Http/Controllers/CrmExpansionController.php:15
* @route '/crm-expansion'
*/
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\CrmExpansionController::index
* @see app/Http/Controllers/CrmExpansionController.php:15
* @route '/crm-expansion'
*/
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\CrmExpansionController::index
* @see app/Http/Controllers/CrmExpansionController.php:15
* @route '/crm-expansion'
*/
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\CrmExpansionController::index
* @see app/Http/Controllers/CrmExpansionController.php:15
* @route '/crm-expansion'
*/
const indexForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\CrmExpansionController::index
* @see app/Http/Controllers/CrmExpansionController.php:15
* @route '/crm-expansion'
*/
indexForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\CrmExpansionController::index
* @see app/Http/Controllers/CrmExpansionController.php:15
* @route '/crm-expansion'
*/
indexForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

index.form = indexForm

/**
* @see \App\Http\Controllers\CrmExpansionController::updateProfile
* @see app/Http/Controllers/CrmExpansionController.php:32
* @route '/crm-expansion/profile'
*/
export const updateProfile = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: updateProfile.url(options),
    method: 'post',
})

updateProfile.definition = {
    methods: ["post"],
    url: '/crm-expansion/profile',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\CrmExpansionController::updateProfile
* @see app/Http/Controllers/CrmExpansionController.php:32
* @route '/crm-expansion/profile'
*/
updateProfile.url = (options?: RouteQueryOptions) => {
    return updateProfile.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\CrmExpansionController::updateProfile
* @see app/Http/Controllers/CrmExpansionController.php:32
* @route '/crm-expansion/profile'
*/
updateProfile.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: updateProfile.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\CrmExpansionController::updateProfile
* @see app/Http/Controllers/CrmExpansionController.php:32
* @route '/crm-expansion/profile'
*/
const updateProfileForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: updateProfile.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\CrmExpansionController::updateProfile
* @see app/Http/Controllers/CrmExpansionController.php:32
* @route '/crm-expansion/profile'
*/
updateProfileForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: updateProfile.url(options),
    method: 'post',
})

updateProfile.form = updateProfileForm

/**
* @see \App\Http\Controllers\CrmExpansionController::scanWebsite
* @see app/Http/Controllers/CrmExpansionController.php:65
* @route '/crm-expansion/scan-website'
*/
export const scanWebsite = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: scanWebsite.url(options),
    method: 'post',
})

scanWebsite.definition = {
    methods: ["post"],
    url: '/crm-expansion/scan-website',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\CrmExpansionController::scanWebsite
* @see app/Http/Controllers/CrmExpansionController.php:65
* @route '/crm-expansion/scan-website'
*/
scanWebsite.url = (options?: RouteQueryOptions) => {
    return scanWebsite.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\CrmExpansionController::scanWebsite
* @see app/Http/Controllers/CrmExpansionController.php:65
* @route '/crm-expansion/scan-website'
*/
scanWebsite.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: scanWebsite.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\CrmExpansionController::scanWebsite
* @see app/Http/Controllers/CrmExpansionController.php:65
* @route '/crm-expansion/scan-website'
*/
const scanWebsiteForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: scanWebsite.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\CrmExpansionController::scanWebsite
* @see app/Http/Controllers/CrmExpansionController.php:65
* @route '/crm-expansion/scan-website'
*/
scanWebsiteForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: scanWebsite.url(options),
    method: 'post',
})

scanWebsite.form = scanWebsiteForm

const CrmExpansionController = { index, updateProfile, scanWebsite }

export default CrmExpansionController