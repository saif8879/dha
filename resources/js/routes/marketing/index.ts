import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../wayfinder'
import libraryAssets from './library-assets'
import socialPostSchedules from './social-post-schedules'
import banners from './banners'
import ambassadors from './ambassadors'
/**
* @see \App\Http\Controllers\AutomationPageController::templates
* @see app/Http/Controllers/AutomationPageController.php:34
* @route '/marketing/templates'
*/
export const templates = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: templates.url(options),
    method: 'get',
})

templates.definition = {
    methods: ["get","head"],
    url: '/marketing/templates',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\AutomationPageController::templates
* @see app/Http/Controllers/AutomationPageController.php:34
* @route '/marketing/templates'
*/
templates.url = (options?: RouteQueryOptions) => {
    return templates.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\AutomationPageController::templates
* @see app/Http/Controllers/AutomationPageController.php:34
* @route '/marketing/templates'
*/
templates.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: templates.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\AutomationPageController::templates
* @see app/Http/Controllers/AutomationPageController.php:34
* @route '/marketing/templates'
*/
templates.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: templates.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\AutomationPageController::templates
* @see app/Http/Controllers/AutomationPageController.php:34
* @route '/marketing/templates'
*/
const templatesForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: templates.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\AutomationPageController::templates
* @see app/Http/Controllers/AutomationPageController.php:34
* @route '/marketing/templates'
*/
templatesForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: templates.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\AutomationPageController::templates
* @see app/Http/Controllers/AutomationPageController.php:34
* @route '/marketing/templates'
*/
templatesForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: templates.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

templates.form = templatesForm

/**
* @see \App\Http\Controllers\AutomationPageController::campaigns
* @see app/Http/Controllers/AutomationPageController.php:46
* @route '/marketing/campaigns'
*/
export const campaigns = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: campaigns.url(options),
    method: 'get',
})

campaigns.definition = {
    methods: ["get","head"],
    url: '/marketing/campaigns',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\AutomationPageController::campaigns
* @see app/Http/Controllers/AutomationPageController.php:46
* @route '/marketing/campaigns'
*/
campaigns.url = (options?: RouteQueryOptions) => {
    return campaigns.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\AutomationPageController::campaigns
* @see app/Http/Controllers/AutomationPageController.php:46
* @route '/marketing/campaigns'
*/
campaigns.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: campaigns.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\AutomationPageController::campaigns
* @see app/Http/Controllers/AutomationPageController.php:46
* @route '/marketing/campaigns'
*/
campaigns.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: campaigns.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\AutomationPageController::campaigns
* @see app/Http/Controllers/AutomationPageController.php:46
* @route '/marketing/campaigns'
*/
const campaignsForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: campaigns.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\AutomationPageController::campaigns
* @see app/Http/Controllers/AutomationPageController.php:46
* @route '/marketing/campaigns'
*/
campaignsForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: campaigns.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\AutomationPageController::campaigns
* @see app/Http/Controllers/AutomationPageController.php:46
* @route '/marketing/campaigns'
*/
campaignsForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: campaigns.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

campaigns.form = campaignsForm

/**
* @see \App\Http\Controllers\SocialPostPageController::__invoke
* @see app/Http/Controllers/SocialPostPageController.php:21
* @route '/marketing/social-posts'
*/
export const socialPosts = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: socialPosts.url(options),
    method: 'get',
})

socialPosts.definition = {
    methods: ["get","head"],
    url: '/marketing/social-posts',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\SocialPostPageController::__invoke
* @see app/Http/Controllers/SocialPostPageController.php:21
* @route '/marketing/social-posts'
*/
socialPosts.url = (options?: RouteQueryOptions) => {
    return socialPosts.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\SocialPostPageController::__invoke
* @see app/Http/Controllers/SocialPostPageController.php:21
* @route '/marketing/social-posts'
*/
socialPosts.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: socialPosts.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\SocialPostPageController::__invoke
* @see app/Http/Controllers/SocialPostPageController.php:21
* @route '/marketing/social-posts'
*/
socialPosts.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: socialPosts.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\SocialPostPageController::__invoke
* @see app/Http/Controllers/SocialPostPageController.php:21
* @route '/marketing/social-posts'
*/
const socialPostsForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: socialPosts.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\SocialPostPageController::__invoke
* @see app/Http/Controllers/SocialPostPageController.php:21
* @route '/marketing/social-posts'
*/
socialPostsForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: socialPosts.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\SocialPostPageController::__invoke
* @see app/Http/Controllers/SocialPostPageController.php:21
* @route '/marketing/social-posts'
*/
socialPostsForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: socialPosts.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

socialPosts.form = socialPostsForm

/**
* @see \App\Http\Controllers\MediaLibraryPageController::__invoke
* @see app/Http/Controllers/MediaLibraryPageController.php:21
* @route '/marketing/library'
*/
export const library = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: library.url(options),
    method: 'get',
})

library.definition = {
    methods: ["get","head"],
    url: '/marketing/library',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\MediaLibraryPageController::__invoke
* @see app/Http/Controllers/MediaLibraryPageController.php:21
* @route '/marketing/library'
*/
library.url = (options?: RouteQueryOptions) => {
    return library.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\MediaLibraryPageController::__invoke
* @see app/Http/Controllers/MediaLibraryPageController.php:21
* @route '/marketing/library'
*/
library.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: library.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\MediaLibraryPageController::__invoke
* @see app/Http/Controllers/MediaLibraryPageController.php:21
* @route '/marketing/library'
*/
library.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: library.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\MediaLibraryPageController::__invoke
* @see app/Http/Controllers/MediaLibraryPageController.php:21
* @route '/marketing/library'
*/
const libraryForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: library.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\MediaLibraryPageController::__invoke
* @see app/Http/Controllers/MediaLibraryPageController.php:21
* @route '/marketing/library'
*/
libraryForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: library.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\MediaLibraryPageController::__invoke
* @see app/Http/Controllers/MediaLibraryPageController.php:21
* @route '/marketing/library'
*/
libraryForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: library.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

library.form = libraryForm

/**
* @see \App\Http\Controllers\VideoGenerationPageController::__invoke
* @see app/Http/Controllers/VideoGenerationPageController.php:16
* @route '/marketing/videos'
*/
export const videos = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: videos.url(options),
    method: 'get',
})

videos.definition = {
    methods: ["get","head"],
    url: '/marketing/videos',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\VideoGenerationPageController::__invoke
* @see app/Http/Controllers/VideoGenerationPageController.php:16
* @route '/marketing/videos'
*/
videos.url = (options?: RouteQueryOptions) => {
    return videos.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\VideoGenerationPageController::__invoke
* @see app/Http/Controllers/VideoGenerationPageController.php:16
* @route '/marketing/videos'
*/
videos.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: videos.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\VideoGenerationPageController::__invoke
* @see app/Http/Controllers/VideoGenerationPageController.php:16
* @route '/marketing/videos'
*/
videos.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: videos.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\VideoGenerationPageController::__invoke
* @see app/Http/Controllers/VideoGenerationPageController.php:16
* @route '/marketing/videos'
*/
const videosForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: videos.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\VideoGenerationPageController::__invoke
* @see app/Http/Controllers/VideoGenerationPageController.php:16
* @route '/marketing/videos'
*/
videosForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: videos.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\VideoGenerationPageController::__invoke
* @see app/Http/Controllers/VideoGenerationPageController.php:16
* @route '/marketing/videos'
*/
videosForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: videos.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

videos.form = videosForm

/**
* @see \App\Http\Controllers\ComingSoonModuleController::__invoke
* @see app/Http/Controllers/ComingSoonModuleController.php:12
* @route '/marketing/meta-ads'
*/
export const metaAds = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: metaAds.url(options),
    method: 'get',
})

metaAds.definition = {
    methods: ["get","head"],
    url: '/marketing/meta-ads',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\ComingSoonModuleController::__invoke
* @see app/Http/Controllers/ComingSoonModuleController.php:12
* @route '/marketing/meta-ads'
*/
metaAds.url = (options?: RouteQueryOptions) => {
    return metaAds.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\ComingSoonModuleController::__invoke
* @see app/Http/Controllers/ComingSoonModuleController.php:12
* @route '/marketing/meta-ads'
*/
metaAds.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: metaAds.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\ComingSoonModuleController::__invoke
* @see app/Http/Controllers/ComingSoonModuleController.php:12
* @route '/marketing/meta-ads'
*/
metaAds.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: metaAds.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\ComingSoonModuleController::__invoke
* @see app/Http/Controllers/ComingSoonModuleController.php:12
* @route '/marketing/meta-ads'
*/
const metaAdsForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: metaAds.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\ComingSoonModuleController::__invoke
* @see app/Http/Controllers/ComingSoonModuleController.php:12
* @route '/marketing/meta-ads'
*/
metaAdsForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: metaAds.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\ComingSoonModuleController::__invoke
* @see app/Http/Controllers/ComingSoonModuleController.php:12
* @route '/marketing/meta-ads'
*/
metaAdsForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: metaAds.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

metaAds.form = metaAdsForm

const marketing = {
    libraryAssets: Object.assign(libraryAssets, libraryAssets),
    templates: Object.assign(templates, templates),
    campaigns: Object.assign(campaigns, campaigns),
    socialPosts: Object.assign(socialPosts, socialPosts),
    socialPostSchedules: Object.assign(socialPostSchedules, socialPostSchedules),
    library: Object.assign(library, library),
    banners: Object.assign(banners, banners),
    ambassadors: Object.assign(ambassadors, ambassadors),
    videos: Object.assign(videos, videos),
    metaAds: Object.assign(metaAds, metaAds),
}

export default marketing