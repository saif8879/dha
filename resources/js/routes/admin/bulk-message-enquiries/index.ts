import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../wayfinder'
/**
* @see \App\Http\Controllers\Admin\BulkMessageEnquiryController::index
* @see app/Http/Controllers/Admin/BulkMessageEnquiryController.php:15
* @route '/admin/bulk-message-enquiries'
*/
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/admin/bulk-message-enquiries',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Admin\BulkMessageEnquiryController::index
* @see app/Http/Controllers/Admin/BulkMessageEnquiryController.php:15
* @route '/admin/bulk-message-enquiries'
*/
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\BulkMessageEnquiryController::index
* @see app/Http/Controllers/Admin/BulkMessageEnquiryController.php:15
* @route '/admin/bulk-message-enquiries'
*/
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\BulkMessageEnquiryController::index
* @see app/Http/Controllers/Admin/BulkMessageEnquiryController.php:15
* @route '/admin/bulk-message-enquiries'
*/
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Admin\BulkMessageEnquiryController::index
* @see app/Http/Controllers/Admin/BulkMessageEnquiryController.php:15
* @route '/admin/bulk-message-enquiries'
*/
const indexForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\BulkMessageEnquiryController::index
* @see app/Http/Controllers/Admin/BulkMessageEnquiryController.php:15
* @route '/admin/bulk-message-enquiries'
*/
indexForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Admin\BulkMessageEnquiryController::index
* @see app/Http/Controllers/Admin/BulkMessageEnquiryController.php:15
* @route '/admin/bulk-message-enquiries'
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
* @see \App\Http\Controllers\Admin\BulkMessageEnquiryController::update
* @see app/Http/Controllers/Admin/BulkMessageEnquiryController.php:56
* @route '/admin/bulk-message-enquiries/{enquiry}'
*/
export const update = (args: { enquiry: number | { id: number } } | [enquiry: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: update.url(args, options),
    method: 'patch',
})

update.definition = {
    methods: ["patch"],
    url: '/admin/bulk-message-enquiries/{enquiry}',
} satisfies RouteDefinition<["patch"]>

/**
* @see \App\Http\Controllers\Admin\BulkMessageEnquiryController::update
* @see app/Http/Controllers/Admin/BulkMessageEnquiryController.php:56
* @route '/admin/bulk-message-enquiries/{enquiry}'
*/
update.url = (args: { enquiry: number | { id: number } } | [enquiry: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { enquiry: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { enquiry: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            enquiry: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        enquiry: typeof args.enquiry === 'object'
        ? args.enquiry.id
        : args.enquiry,
    }

    return update.definition.url
            .replace('{enquiry}', parsedArgs.enquiry.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\BulkMessageEnquiryController::update
* @see app/Http/Controllers/Admin/BulkMessageEnquiryController.php:56
* @route '/admin/bulk-message-enquiries/{enquiry}'
*/
update.patch = (args: { enquiry: number | { id: number } } | [enquiry: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: update.url(args, options),
    method: 'patch',
})

/**
* @see \App\Http\Controllers\Admin\BulkMessageEnquiryController::update
* @see app/Http/Controllers/Admin/BulkMessageEnquiryController.php:56
* @route '/admin/bulk-message-enquiries/{enquiry}'
*/
const updateForm = (args: { enquiry: number | { id: number } } | [enquiry: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: update.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PATCH',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Admin\BulkMessageEnquiryController::update
* @see app/Http/Controllers/Admin/BulkMessageEnquiryController.php:56
* @route '/admin/bulk-message-enquiries/{enquiry}'
*/
updateForm.patch = (args: { enquiry: number | { id: number } } | [enquiry: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: update.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PATCH',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

update.form = updateForm

const bulkMessageEnquiries = {
    index: Object.assign(index, index),
    update: Object.assign(update, update),
}

export default bulkMessageEnquiries