import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../wayfinder'
import subAdmins from './sub-admins'
import influencers from './influencers'
import influencerWithdrawals from './influencer-withdrawals'
import appNotifications from './app-notifications'
import terms from './terms'
import privacy from './privacy'
import accountDeletionRequests from './account-deletion-requests'
import blogs from './blogs'
import ambassadors from './ambassadors'
import marketplaceCategories from './marketplace-categories'
import tutorials from './tutorials'
import dashboardMedia from './dashboard-media'
import onboardingCalls from './onboarding-calls'
import requirementTracker from './requirement-tracker'
import demoBookings from './demo-bookings'
import demoAvailability from './demo-availability'
import audits from './audits'
import billing from './billing'
import credits from './credits'
import mediaLibrary from './media-library'
import videoGeneration from './video-generation'
import bulkMessageEnquiries from './bulk-message-enquiries'
import permissions from './permissions'
import users from './users'
import whatsapp from './whatsapp'
import customers from './customers'
import leads from './leads'
import orders from './orders'
import chats from './chats'
import routing from './routing'
import templates from './templates'
import broadcasts from './broadcasts'
import calendars from './calendars'
import appointments from './appointments'
import training from './training'
import reports from './reports'
import plans from './plans'
/**
* @see routes/web.php:171
* @route '/admin/login'
*/
export const login = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: login.url(options),
    method: 'get',
})

login.definition = {
    methods: ["get","head"],
    url: '/admin/login',
} satisfies RouteDefinition<["get","head"]>

/**
* @see routes/web.php:171
* @route '/admin/login'
*/
login.url = (options?: RouteQueryOptions) => {
    return login.definition.url + queryParams(options)
}

/**
* @see routes/web.php:171
* @route '/admin/login'
*/
login.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: login.url(options),
    method: 'get',
})

/**
* @see routes/web.php:171
* @route '/admin/login'
*/
login.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: login.url(options),
    method: 'head',
})

/**
* @see routes/web.php:171
* @route '/admin/login'
*/
const loginForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: login.url(options),
    method: 'get',
})

/**
* @see routes/web.php:171
* @route '/admin/login'
*/
loginForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: login.url(options),
    method: 'get',
})

/**
* @see routes/web.php:171
* @route '/admin/login'
*/
loginForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: login.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

login.form = loginForm

const admin = {
    login: Object.assign(login, login),
    subAdmins: Object.assign(subAdmins, subAdmins),
    influencers: Object.assign(influencers, influencers),
    influencerWithdrawals: Object.assign(influencerWithdrawals, influencerWithdrawals),
    appNotifications: Object.assign(appNotifications, appNotifications),
    terms: Object.assign(terms, terms),
    privacy: Object.assign(privacy, privacy),
    accountDeletionRequests: Object.assign(accountDeletionRequests, accountDeletionRequests),
    blogs: Object.assign(blogs, blogs),
    ambassadors: Object.assign(ambassadors, ambassadors),
    marketplaceCategories: Object.assign(marketplaceCategories, marketplaceCategories),
    tutorials: Object.assign(tutorials, tutorials),
    dashboardMedia: Object.assign(dashboardMedia, dashboardMedia),
    onboardingCalls: Object.assign(onboardingCalls, onboardingCalls),
    requirementTracker: Object.assign(requirementTracker, requirementTracker),
    demoBookings: Object.assign(demoBookings, demoBookings),
    demoAvailability: Object.assign(demoAvailability, demoAvailability),
    audits: Object.assign(audits, audits),
    billing: Object.assign(billing, billing),
    credits: Object.assign(credits, credits),
    mediaLibrary: Object.assign(mediaLibrary, mediaLibrary),
    videoGeneration: Object.assign(videoGeneration, videoGeneration),
    bulkMessageEnquiries: Object.assign(bulkMessageEnquiries, bulkMessageEnquiries),
    permissions: Object.assign(permissions, permissions),
    users: Object.assign(users, users),
    whatsapp: Object.assign(whatsapp, whatsapp),
    customers: Object.assign(customers, customers),
    leads: Object.assign(leads, leads),
    orders: Object.assign(orders, orders),
    chats: Object.assign(chats, chats),
    routing: Object.assign(routing, routing),
    templates: Object.assign(templates, templates),
    broadcasts: Object.assign(broadcasts, broadcasts),
    calendars: Object.assign(calendars, calendars),
    appointments: Object.assign(appointments, appointments),
    training: Object.assign(training, training),
    reports: Object.assign(reports, reports),
    plans: Object.assign(plans, plans),
}

export default admin