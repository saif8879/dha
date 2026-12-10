import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../wayfinder'
/**
* @see \App\Http\Controllers\InterviewPageController::__invoke
* @see app/Http/Controllers/InterviewPageController.php:14
* @route '/ai-training'
*/
export const training = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: training.url(options),
    method: 'get',
})

training.definition = {
    methods: ["get","head"],
    url: '/ai-training',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\InterviewPageController::__invoke
* @see app/Http/Controllers/InterviewPageController.php:14
* @route '/ai-training'
*/
training.url = (options?: RouteQueryOptions) => {
    return training.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\InterviewPageController::__invoke
* @see app/Http/Controllers/InterviewPageController.php:14
* @route '/ai-training'
*/
training.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: training.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\InterviewPageController::__invoke
* @see app/Http/Controllers/InterviewPageController.php:14
* @route '/ai-training'
*/
training.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: training.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\InterviewPageController::__invoke
* @see app/Http/Controllers/InterviewPageController.php:14
* @route '/ai-training'
*/
const trainingForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: training.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\InterviewPageController::__invoke
* @see app/Http/Controllers/InterviewPageController.php:14
* @route '/ai-training'
*/
trainingForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: training.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\InterviewPageController::__invoke
* @see app/Http/Controllers/InterviewPageController.php:14
* @route '/ai-training'
*/
trainingForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: training.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

training.form = trainingForm

/**
* @see \App\Http\Controllers\AiProviderPageController::__invoke
* @see app/Http/Controllers/AiProviderPageController.php:12
* @route '/ai-provider'
*/
export const provider = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: provider.url(options),
    method: 'get',
})

provider.definition = {
    methods: ["get","head"],
    url: '/ai-provider',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\AiProviderPageController::__invoke
* @see app/Http/Controllers/AiProviderPageController.php:12
* @route '/ai-provider'
*/
provider.url = (options?: RouteQueryOptions) => {
    return provider.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\AiProviderPageController::__invoke
* @see app/Http/Controllers/AiProviderPageController.php:12
* @route '/ai-provider'
*/
provider.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: provider.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\AiProviderPageController::__invoke
* @see app/Http/Controllers/AiProviderPageController.php:12
* @route '/ai-provider'
*/
provider.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: provider.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\AiProviderPageController::__invoke
* @see app/Http/Controllers/AiProviderPageController.php:12
* @route '/ai-provider'
*/
const providerForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: provider.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\AiProviderPageController::__invoke
* @see app/Http/Controllers/AiProviderPageController.php:12
* @route '/ai-provider'
*/
providerForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: provider.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\AiProviderPageController::__invoke
* @see app/Http/Controllers/AiProviderPageController.php:12
* @route '/ai-provider'
*/
providerForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: provider.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

provider.form = providerForm

/**
* @see \App\Http\Controllers\ComingSoonModuleController::__invoke
* @see app/Http/Controllers/ComingSoonModuleController.php:12
* @route '/ai/voice-calling'
*/
export const voiceCalling = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: voiceCalling.url(options),
    method: 'get',
})

voiceCalling.definition = {
    methods: ["get","head"],
    url: '/ai/voice-calling',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\ComingSoonModuleController::__invoke
* @see app/Http/Controllers/ComingSoonModuleController.php:12
* @route '/ai/voice-calling'
*/
voiceCalling.url = (options?: RouteQueryOptions) => {
    return voiceCalling.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\ComingSoonModuleController::__invoke
* @see app/Http/Controllers/ComingSoonModuleController.php:12
* @route '/ai/voice-calling'
*/
voiceCalling.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: voiceCalling.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\ComingSoonModuleController::__invoke
* @see app/Http/Controllers/ComingSoonModuleController.php:12
* @route '/ai/voice-calling'
*/
voiceCalling.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: voiceCalling.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\ComingSoonModuleController::__invoke
* @see app/Http/Controllers/ComingSoonModuleController.php:12
* @route '/ai/voice-calling'
*/
const voiceCallingForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: voiceCalling.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\ComingSoonModuleController::__invoke
* @see app/Http/Controllers/ComingSoonModuleController.php:12
* @route '/ai/voice-calling'
*/
voiceCallingForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: voiceCalling.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\ComingSoonModuleController::__invoke
* @see app/Http/Controllers/ComingSoonModuleController.php:12
* @route '/ai/voice-calling'
*/
voiceCallingForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: voiceCalling.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

voiceCalling.form = voiceCallingForm

const ai = {
    training: Object.assign(training, training),
    provider: Object.assign(provider, provider),
    voiceCalling: Object.assign(voiceCalling, voiceCalling),
}

export default ai