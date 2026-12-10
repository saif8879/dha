import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../wayfinder'
/**
* @see \App\Http\Controllers\CrmExpansionController::scan
* @see app/Http/Controllers/CrmExpansionController.php:65
* @route '/crm-expansion/scan-website'
*/
export const scan = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: scan.url(options),
    method: 'post',
})

scan.definition = {
    methods: ["post"],
    url: '/crm-expansion/scan-website',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\CrmExpansionController::scan
* @see app/Http/Controllers/CrmExpansionController.php:65
* @route '/crm-expansion/scan-website'
*/
scan.url = (options?: RouteQueryOptions) => {
    return scan.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\CrmExpansionController::scan
* @see app/Http/Controllers/CrmExpansionController.php:65
* @route '/crm-expansion/scan-website'
*/
scan.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: scan.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\CrmExpansionController::scan
* @see app/Http/Controllers/CrmExpansionController.php:65
* @route '/crm-expansion/scan-website'
*/
const scanForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: scan.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\CrmExpansionController::scan
* @see app/Http/Controllers/CrmExpansionController.php:65
* @route '/crm-expansion/scan-website'
*/
scanForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: scan.url(options),
    method: 'post',
})

scan.form = scanForm

const website = {
    scan: Object.assign(scan, scan),
}

export default website