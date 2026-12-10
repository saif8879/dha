import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Api\BulkMessageEnquiryController::store
* @see app/Http/Controllers/Api/BulkMessageEnquiryController.php:13
* @route '/api/mobile/bulk-message-enquiries'
*/
const store0b50ff3e528f624a426c4b155b7e73b6 = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store0b50ff3e528f624a426c4b155b7e73b6.url(options),
    method: 'post',
})

store0b50ff3e528f624a426c4b155b7e73b6.definition = {
    methods: ["post"],
    url: '/api/mobile/bulk-message-enquiries',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\BulkMessageEnquiryController::store
* @see app/Http/Controllers/Api/BulkMessageEnquiryController.php:13
* @route '/api/mobile/bulk-message-enquiries'
*/
store0b50ff3e528f624a426c4b155b7e73b6.url = (options?: RouteQueryOptions) => {
    return store0b50ff3e528f624a426c4b155b7e73b6.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\BulkMessageEnquiryController::store
* @see app/Http/Controllers/Api/BulkMessageEnquiryController.php:13
* @route '/api/mobile/bulk-message-enquiries'
*/
store0b50ff3e528f624a426c4b155b7e73b6.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store0b50ff3e528f624a426c4b155b7e73b6.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\BulkMessageEnquiryController::store
* @see app/Http/Controllers/Api/BulkMessageEnquiryController.php:13
* @route '/api/mobile/bulk-message-enquiries'
*/
const store0b50ff3e528f624a426c4b155b7e73b6Form = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store0b50ff3e528f624a426c4b155b7e73b6.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\BulkMessageEnquiryController::store
* @see app/Http/Controllers/Api/BulkMessageEnquiryController.php:13
* @route '/api/mobile/bulk-message-enquiries'
*/
store0b50ff3e528f624a426c4b155b7e73b6Form.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store0b50ff3e528f624a426c4b155b7e73b6.url(options),
    method: 'post',
})

store0b50ff3e528f624a426c4b155b7e73b6.form = store0b50ff3e528f624a426c4b155b7e73b6Form
/**
* @see \App\Http\Controllers\Api\BulkMessageEnquiryController::store
* @see app/Http/Controllers/Api/BulkMessageEnquiryController.php:13
* @route '/api/bulk-message-enquiries'
*/
const store3b425dddc3551e103f968923a0872e25 = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store3b425dddc3551e103f968923a0872e25.url(options),
    method: 'post',
})

store3b425dddc3551e103f968923a0872e25.definition = {
    methods: ["post"],
    url: '/api/bulk-message-enquiries',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Api\BulkMessageEnquiryController::store
* @see app/Http/Controllers/Api/BulkMessageEnquiryController.php:13
* @route '/api/bulk-message-enquiries'
*/
store3b425dddc3551e103f968923a0872e25.url = (options?: RouteQueryOptions) => {
    return store3b425dddc3551e103f968923a0872e25.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Api\BulkMessageEnquiryController::store
* @see app/Http/Controllers/Api/BulkMessageEnquiryController.php:13
* @route '/api/bulk-message-enquiries'
*/
store3b425dddc3551e103f968923a0872e25.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store3b425dddc3551e103f968923a0872e25.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\BulkMessageEnquiryController::store
* @see app/Http/Controllers/Api/BulkMessageEnquiryController.php:13
* @route '/api/bulk-message-enquiries'
*/
const store3b425dddc3551e103f968923a0872e25Form = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store3b425dddc3551e103f968923a0872e25.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Api\BulkMessageEnquiryController::store
* @see app/Http/Controllers/Api/BulkMessageEnquiryController.php:13
* @route '/api/bulk-message-enquiries'
*/
store3b425dddc3551e103f968923a0872e25Form.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store3b425dddc3551e103f968923a0872e25.url(options),
    method: 'post',
})

store3b425dddc3551e103f968923a0872e25.form = store3b425dddc3551e103f968923a0872e25Form

/**
* Multiple routes resolve to \App\Http\Controllers\Api\BulkMessageEnquiryController::store, so this export is a
* dictionary keyed by URI rather than a callable. Call a specific route with `store['<uri>'](...)`,
* or import the route by name from your generated `routes/` directory.
*/
export const store = {
    '/api/mobile/bulk-message-enquiries': store0b50ff3e528f624a426c4b155b7e73b6,
    '/api/bulk-message-enquiries': store3b425dddc3551e103f968923a0872e25,
}

const BulkMessageEnquiryController = { store }

export default BulkMessageEnquiryController