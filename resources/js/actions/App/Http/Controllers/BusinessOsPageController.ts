import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\BusinessOsPageController::section
* @see app/Http/Controllers/BusinessOsPageController.php:22
* @route '/sales/pipeline'
*/
const section4e4d7a197c3a29bf43a680e40f423aaf = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: section4e4d7a197c3a29bf43a680e40f423aaf.url(options),
    method: 'get',
})

section4e4d7a197c3a29bf43a680e40f423aaf.definition = {
    methods: ["get","head"],
    url: '/sales/pipeline',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\BusinessOsPageController::section
* @see app/Http/Controllers/BusinessOsPageController.php:22
* @route '/sales/pipeline'
*/
section4e4d7a197c3a29bf43a680e40f423aaf.url = (options?: RouteQueryOptions) => {
    return section4e4d7a197c3a29bf43a680e40f423aaf.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\BusinessOsPageController::section
* @see app/Http/Controllers/BusinessOsPageController.php:22
* @route '/sales/pipeline'
*/
section4e4d7a197c3a29bf43a680e40f423aaf.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: section4e4d7a197c3a29bf43a680e40f423aaf.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\BusinessOsPageController::section
* @see app/Http/Controllers/BusinessOsPageController.php:22
* @route '/sales/pipeline'
*/
section4e4d7a197c3a29bf43a680e40f423aaf.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: section4e4d7a197c3a29bf43a680e40f423aaf.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\BusinessOsPageController::section
* @see app/Http/Controllers/BusinessOsPageController.php:22
* @route '/sales/pipeline'
*/
const section4e4d7a197c3a29bf43a680e40f423aafForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: section4e4d7a197c3a29bf43a680e40f423aaf.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\BusinessOsPageController::section
* @see app/Http/Controllers/BusinessOsPageController.php:22
* @route '/sales/pipeline'
*/
section4e4d7a197c3a29bf43a680e40f423aafForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: section4e4d7a197c3a29bf43a680e40f423aaf.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\BusinessOsPageController::section
* @see app/Http/Controllers/BusinessOsPageController.php:22
* @route '/sales/pipeline'
*/
section4e4d7a197c3a29bf43a680e40f423aafForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: section4e4d7a197c3a29bf43a680e40f423aaf.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

section4e4d7a197c3a29bf43a680e40f423aaf.form = section4e4d7a197c3a29bf43a680e40f423aafForm
/**
* @see \App\Http\Controllers\BusinessOsPageController::section
* @see app/Http/Controllers/BusinessOsPageController.php:22
* @route '/sales/proposals'
*/
const section92deac7fa17c6d64088b4fa21defba55 = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: section92deac7fa17c6d64088b4fa21defba55.url(options),
    method: 'get',
})

section92deac7fa17c6d64088b4fa21defba55.definition = {
    methods: ["get","head"],
    url: '/sales/proposals',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\BusinessOsPageController::section
* @see app/Http/Controllers/BusinessOsPageController.php:22
* @route '/sales/proposals'
*/
section92deac7fa17c6d64088b4fa21defba55.url = (options?: RouteQueryOptions) => {
    return section92deac7fa17c6d64088b4fa21defba55.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\BusinessOsPageController::section
* @see app/Http/Controllers/BusinessOsPageController.php:22
* @route '/sales/proposals'
*/
section92deac7fa17c6d64088b4fa21defba55.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: section92deac7fa17c6d64088b4fa21defba55.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\BusinessOsPageController::section
* @see app/Http/Controllers/BusinessOsPageController.php:22
* @route '/sales/proposals'
*/
section92deac7fa17c6d64088b4fa21defba55.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: section92deac7fa17c6d64088b4fa21defba55.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\BusinessOsPageController::section
* @see app/Http/Controllers/BusinessOsPageController.php:22
* @route '/sales/proposals'
*/
const section92deac7fa17c6d64088b4fa21defba55Form = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: section92deac7fa17c6d64088b4fa21defba55.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\BusinessOsPageController::section
* @see app/Http/Controllers/BusinessOsPageController.php:22
* @route '/sales/proposals'
*/
section92deac7fa17c6d64088b4fa21defba55Form.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: section92deac7fa17c6d64088b4fa21defba55.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\BusinessOsPageController::section
* @see app/Http/Controllers/BusinessOsPageController.php:22
* @route '/sales/proposals'
*/
section92deac7fa17c6d64088b4fa21defba55Form.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: section92deac7fa17c6d64088b4fa21defba55.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

section92deac7fa17c6d64088b4fa21defba55.form = section92deac7fa17c6d64088b4fa21defba55Form
/**
* @see \App\Http\Controllers\BusinessOsPageController::section
* @see app/Http/Controllers/BusinessOsPageController.php:22
* @route '/automation/workflows'
*/
const section5884d13cd85ba2b8c0a715d40e9e8048 = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: section5884d13cd85ba2b8c0a715d40e9e8048.url(options),
    method: 'get',
})

section5884d13cd85ba2b8c0a715d40e9e8048.definition = {
    methods: ["get","head"],
    url: '/automation/workflows',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\BusinessOsPageController::section
* @see app/Http/Controllers/BusinessOsPageController.php:22
* @route '/automation/workflows'
*/
section5884d13cd85ba2b8c0a715d40e9e8048.url = (options?: RouteQueryOptions) => {
    return section5884d13cd85ba2b8c0a715d40e9e8048.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\BusinessOsPageController::section
* @see app/Http/Controllers/BusinessOsPageController.php:22
* @route '/automation/workflows'
*/
section5884d13cd85ba2b8c0a715d40e9e8048.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: section5884d13cd85ba2b8c0a715d40e9e8048.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\BusinessOsPageController::section
* @see app/Http/Controllers/BusinessOsPageController.php:22
* @route '/automation/workflows'
*/
section5884d13cd85ba2b8c0a715d40e9e8048.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: section5884d13cd85ba2b8c0a715d40e9e8048.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\BusinessOsPageController::section
* @see app/Http/Controllers/BusinessOsPageController.php:22
* @route '/automation/workflows'
*/
const section5884d13cd85ba2b8c0a715d40e9e8048Form = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: section5884d13cd85ba2b8c0a715d40e9e8048.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\BusinessOsPageController::section
* @see app/Http/Controllers/BusinessOsPageController.php:22
* @route '/automation/workflows'
*/
section5884d13cd85ba2b8c0a715d40e9e8048Form.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: section5884d13cd85ba2b8c0a715d40e9e8048.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\BusinessOsPageController::section
* @see app/Http/Controllers/BusinessOsPageController.php:22
* @route '/automation/workflows'
*/
section5884d13cd85ba2b8c0a715d40e9e8048Form.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: section5884d13cd85ba2b8c0a715d40e9e8048.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

section5884d13cd85ba2b8c0a715d40e9e8048.form = section5884d13cd85ba2b8c0a715d40e9e8048Form
/**
* @see \App\Http\Controllers\BusinessOsPageController::section
* @see app/Http/Controllers/BusinessOsPageController.php:22
* @route '/projects'
*/
const section8f35706c95c06c991312479b995e49d2 = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: section8f35706c95c06c991312479b995e49d2.url(options),
    method: 'get',
})

section8f35706c95c06c991312479b995e49d2.definition = {
    methods: ["get","head"],
    url: '/projects',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\BusinessOsPageController::section
* @see app/Http/Controllers/BusinessOsPageController.php:22
* @route '/projects'
*/
section8f35706c95c06c991312479b995e49d2.url = (options?: RouteQueryOptions) => {
    return section8f35706c95c06c991312479b995e49d2.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\BusinessOsPageController::section
* @see app/Http/Controllers/BusinessOsPageController.php:22
* @route '/projects'
*/
section8f35706c95c06c991312479b995e49d2.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: section8f35706c95c06c991312479b995e49d2.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\BusinessOsPageController::section
* @see app/Http/Controllers/BusinessOsPageController.php:22
* @route '/projects'
*/
section8f35706c95c06c991312479b995e49d2.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: section8f35706c95c06c991312479b995e49d2.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\BusinessOsPageController::section
* @see app/Http/Controllers/BusinessOsPageController.php:22
* @route '/projects'
*/
const section8f35706c95c06c991312479b995e49d2Form = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: section8f35706c95c06c991312479b995e49d2.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\BusinessOsPageController::section
* @see app/Http/Controllers/BusinessOsPageController.php:22
* @route '/projects'
*/
section8f35706c95c06c991312479b995e49d2Form.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: section8f35706c95c06c991312479b995e49d2.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\BusinessOsPageController::section
* @see app/Http/Controllers/BusinessOsPageController.php:22
* @route '/projects'
*/
section8f35706c95c06c991312479b995e49d2Form.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: section8f35706c95c06c991312479b995e49d2.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

section8f35706c95c06c991312479b995e49d2.form = section8f35706c95c06c991312479b995e49d2Form
/**
* @see \App\Http\Controllers\BusinessOsPageController::section
* @see app/Http/Controllers/BusinessOsPageController.php:22
* @route '/support'
*/
const section5d77483ae26e2ccf08c0552f82051403 = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: section5d77483ae26e2ccf08c0552f82051403.url(options),
    method: 'get',
})

section5d77483ae26e2ccf08c0552f82051403.definition = {
    methods: ["get","head"],
    url: '/support',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\BusinessOsPageController::section
* @see app/Http/Controllers/BusinessOsPageController.php:22
* @route '/support'
*/
section5d77483ae26e2ccf08c0552f82051403.url = (options?: RouteQueryOptions) => {
    return section5d77483ae26e2ccf08c0552f82051403.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\BusinessOsPageController::section
* @see app/Http/Controllers/BusinessOsPageController.php:22
* @route '/support'
*/
section5d77483ae26e2ccf08c0552f82051403.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: section5d77483ae26e2ccf08c0552f82051403.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\BusinessOsPageController::section
* @see app/Http/Controllers/BusinessOsPageController.php:22
* @route '/support'
*/
section5d77483ae26e2ccf08c0552f82051403.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: section5d77483ae26e2ccf08c0552f82051403.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\BusinessOsPageController::section
* @see app/Http/Controllers/BusinessOsPageController.php:22
* @route '/support'
*/
const section5d77483ae26e2ccf08c0552f82051403Form = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: section5d77483ae26e2ccf08c0552f82051403.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\BusinessOsPageController::section
* @see app/Http/Controllers/BusinessOsPageController.php:22
* @route '/support'
*/
section5d77483ae26e2ccf08c0552f82051403Form.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: section5d77483ae26e2ccf08c0552f82051403.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\BusinessOsPageController::section
* @see app/Http/Controllers/BusinessOsPageController.php:22
* @route '/support'
*/
section5d77483ae26e2ccf08c0552f82051403Form.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: section5d77483ae26e2ccf08c0552f82051403.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

section5d77483ae26e2ccf08c0552f82051403.form = section5d77483ae26e2ccf08c0552f82051403Form
/**
* @see \App\Http\Controllers\BusinessOsPageController::section
* @see app/Http/Controllers/BusinessOsPageController.php:22
* @route '/finance/documents'
*/
const section4ef8fc8726f73ac3f3afc3ef6e5d02a7 = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: section4ef8fc8726f73ac3f3afc3ef6e5d02a7.url(options),
    method: 'get',
})

section4ef8fc8726f73ac3f3afc3ef6e5d02a7.definition = {
    methods: ["get","head"],
    url: '/finance/documents',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\BusinessOsPageController::section
* @see app/Http/Controllers/BusinessOsPageController.php:22
* @route '/finance/documents'
*/
section4ef8fc8726f73ac3f3afc3ef6e5d02a7.url = (options?: RouteQueryOptions) => {
    return section4ef8fc8726f73ac3f3afc3ef6e5d02a7.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\BusinessOsPageController::section
* @see app/Http/Controllers/BusinessOsPageController.php:22
* @route '/finance/documents'
*/
section4ef8fc8726f73ac3f3afc3ef6e5d02a7.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: section4ef8fc8726f73ac3f3afc3ef6e5d02a7.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\BusinessOsPageController::section
* @see app/Http/Controllers/BusinessOsPageController.php:22
* @route '/finance/documents'
*/
section4ef8fc8726f73ac3f3afc3ef6e5d02a7.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: section4ef8fc8726f73ac3f3afc3ef6e5d02a7.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\BusinessOsPageController::section
* @see app/Http/Controllers/BusinessOsPageController.php:22
* @route '/finance/documents'
*/
const section4ef8fc8726f73ac3f3afc3ef6e5d02a7Form = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: section4ef8fc8726f73ac3f3afc3ef6e5d02a7.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\BusinessOsPageController::section
* @see app/Http/Controllers/BusinessOsPageController.php:22
* @route '/finance/documents'
*/
section4ef8fc8726f73ac3f3afc3ef6e5d02a7Form.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: section4ef8fc8726f73ac3f3afc3ef6e5d02a7.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\BusinessOsPageController::section
* @see app/Http/Controllers/BusinessOsPageController.php:22
* @route '/finance/documents'
*/
section4ef8fc8726f73ac3f3afc3ef6e5d02a7Form.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: section4ef8fc8726f73ac3f3afc3ef6e5d02a7.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

section4ef8fc8726f73ac3f3afc3ef6e5d02a7.form = section4ef8fc8726f73ac3f3afc3ef6e5d02a7Form
/**
* @see \App\Http\Controllers\BusinessOsPageController::section
* @see app/Http/Controllers/BusinessOsPageController.php:22
* @route '/workspace'
*/
const section7d4105c3474e9949bdb8eedac929dbe9 = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: section7d4105c3474e9949bdb8eedac929dbe9.url(options),
    method: 'get',
})

section7d4105c3474e9949bdb8eedac929dbe9.definition = {
    methods: ["get","head"],
    url: '/workspace',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\BusinessOsPageController::section
* @see app/Http/Controllers/BusinessOsPageController.php:22
* @route '/workspace'
*/
section7d4105c3474e9949bdb8eedac929dbe9.url = (options?: RouteQueryOptions) => {
    return section7d4105c3474e9949bdb8eedac929dbe9.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\BusinessOsPageController::section
* @see app/Http/Controllers/BusinessOsPageController.php:22
* @route '/workspace'
*/
section7d4105c3474e9949bdb8eedac929dbe9.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: section7d4105c3474e9949bdb8eedac929dbe9.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\BusinessOsPageController::section
* @see app/Http/Controllers/BusinessOsPageController.php:22
* @route '/workspace'
*/
section7d4105c3474e9949bdb8eedac929dbe9.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: section7d4105c3474e9949bdb8eedac929dbe9.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\BusinessOsPageController::section
* @see app/Http/Controllers/BusinessOsPageController.php:22
* @route '/workspace'
*/
const section7d4105c3474e9949bdb8eedac929dbe9Form = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: section7d4105c3474e9949bdb8eedac929dbe9.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\BusinessOsPageController::section
* @see app/Http/Controllers/BusinessOsPageController.php:22
* @route '/workspace'
*/
section7d4105c3474e9949bdb8eedac929dbe9Form.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: section7d4105c3474e9949bdb8eedac929dbe9.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\BusinessOsPageController::section
* @see app/Http/Controllers/BusinessOsPageController.php:22
* @route '/workspace'
*/
section7d4105c3474e9949bdb8eedac929dbe9Form.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: section7d4105c3474e9949bdb8eedac929dbe9.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

section7d4105c3474e9949bdb8eedac929dbe9.form = section7d4105c3474e9949bdb8eedac929dbe9Form
/**
* @see \App\Http\Controllers\BusinessOsPageController::section
* @see app/Http/Controllers/BusinessOsPageController.php:22
* @route '/workspace/plan'
*/
const sectione1bb97d3993be05a8afe7c16a3dbb6ac = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: sectione1bb97d3993be05a8afe7c16a3dbb6ac.url(options),
    method: 'get',
})

sectione1bb97d3993be05a8afe7c16a3dbb6ac.definition = {
    methods: ["get","head"],
    url: '/workspace/plan',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\BusinessOsPageController::section
* @see app/Http/Controllers/BusinessOsPageController.php:22
* @route '/workspace/plan'
*/
sectione1bb97d3993be05a8afe7c16a3dbb6ac.url = (options?: RouteQueryOptions) => {
    return sectione1bb97d3993be05a8afe7c16a3dbb6ac.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\BusinessOsPageController::section
* @see app/Http/Controllers/BusinessOsPageController.php:22
* @route '/workspace/plan'
*/
sectione1bb97d3993be05a8afe7c16a3dbb6ac.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: sectione1bb97d3993be05a8afe7c16a3dbb6ac.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\BusinessOsPageController::section
* @see app/Http/Controllers/BusinessOsPageController.php:22
* @route '/workspace/plan'
*/
sectione1bb97d3993be05a8afe7c16a3dbb6ac.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: sectione1bb97d3993be05a8afe7c16a3dbb6ac.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\BusinessOsPageController::section
* @see app/Http/Controllers/BusinessOsPageController.php:22
* @route '/workspace/plan'
*/
const sectione1bb97d3993be05a8afe7c16a3dbb6acForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: sectione1bb97d3993be05a8afe7c16a3dbb6ac.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\BusinessOsPageController::section
* @see app/Http/Controllers/BusinessOsPageController.php:22
* @route '/workspace/plan'
*/
sectione1bb97d3993be05a8afe7c16a3dbb6acForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: sectione1bb97d3993be05a8afe7c16a3dbb6ac.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\BusinessOsPageController::section
* @see app/Http/Controllers/BusinessOsPageController.php:22
* @route '/workspace/plan'
*/
sectione1bb97d3993be05a8afe7c16a3dbb6acForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: sectione1bb97d3993be05a8afe7c16a3dbb6ac.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

sectione1bb97d3993be05a8afe7c16a3dbb6ac.form = sectione1bb97d3993be05a8afe7c16a3dbb6acForm

/**
* Multiple routes resolve to \App\Http\Controllers\BusinessOsPageController::section, so this export is a
* dictionary keyed by URI rather than a callable. Call a specific route with `section['<uri>'](...)`,
* or import the route by name from your generated `routes/` directory.
*/
export const section = {
    '/sales/pipeline': section4e4d7a197c3a29bf43a680e40f423aaf,
    '/sales/proposals': section92deac7fa17c6d64088b4fa21defba55,
    '/automation/workflows': section5884d13cd85ba2b8c0a715d40e9e8048,
    '/projects': section8f35706c95c06c991312479b995e49d2,
    '/support': section5d77483ae26e2ccf08c0552f82051403,
    '/finance/documents': section4ef8fc8726f73ac3f3afc3ef6e5d02a7,
    '/workspace': section7d4105c3474e9949bdb8eedac929dbe9,
    '/workspace/plan': sectione1bb97d3993be05a8afe7c16a3dbb6ac,
}

const BusinessOsPageController = { section }

export default BusinessOsPageController