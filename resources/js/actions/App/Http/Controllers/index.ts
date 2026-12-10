import Api from './Api'
import PaymentReportController from './PaymentReportController'
import BrandAmbassadorController from './BrandAmbassadorController'
import BillingController from './BillingController'
import ContactPageController from './ContactPageController'
import BlogPageController from './BlogPageController'
import DemoRequestController from './DemoRequestController'
import LegalPageController from './LegalPageController'
import AccountDeletionRequestController from './AccountDeletionRequestController'
import InfluencerAuthController from './InfluencerAuthController'
import Auth from './Auth'
import InfluencerPortalController from './InfluencerPortalController'
import MobileAssociationController from './MobileAssociationController'
import MarketplaceLibraryMediaController from './MarketplaceLibraryMediaController'
import EmployeeInvitationController from './EmployeeInvitationController'
import PaymentPageController from './PaymentPageController'
import PublicProposalController from './PublicProposalController'
import PortalController from './PortalController'
import RegistrationOnboardingController from './RegistrationOnboardingController'
import ReferralPageController from './ReferralPageController'
import AppLandingController from './AppLandingController'
import DashboardController from './DashboardController'
import ReportController from './ReportController'
import WhatsAppConnectionPageController from './WhatsAppConnectionPageController'
import IntegrationPageController from './IntegrationPageController'
import MetaLeadAdsController from './MetaLeadAdsController'
import GoogleAdsController from './GoogleAdsController'
import GoogleSheetsController from './GoogleSheetsController'
import ShopifyLeadController from './ShopifyLeadController'
import WordPressLeadController from './WordPressLeadController'
import CustomerPageController from './CustomerPageController'
import CustomerImportController from './CustomerImportController'
import AppointmentPageController from './AppointmentPageController'
import CatalogPageController from './CatalogPageController'
import CatalogCategoryPageController from './CatalogCategoryPageController'
import SalesPageController from './SalesPageController'
import LeadImportController from './LeadImportController'
import BusinessOsPageController from './BusinessOsPageController'
import CustomerDetailController from './CustomerDetailController'
import AutomationPageController from './AutomationPageController'
import SocialPostPageController from './SocialPostPageController'
import SocialPostSchedulePageController from './SocialPostSchedulePageController'
import MediaLibraryPageController from './MediaLibraryPageController'
import BannerMarketplaceController from './BannerMarketplaceController'
import SocialConnectionController from './SocialConnectionController'
import InterviewPageController from './InterviewPageController'
import AiProviderPageController from './AiProviderPageController'
import VideoGenerationPageController from './VideoGenerationPageController'
import ComingSoonModuleController from './ComingSoonModuleController'
import CrmExpansionController from './CrmExpansionController'
import CreditPageController from './CreditPageController'
import EmployeeController from './EmployeeController'
import Admin from './Admin'
import Settings from './Settings'
import PaymentGatewayPageController from './PaymentGatewayPageController'

const Controllers = {
    Api: Object.assign(Api, Api),
    PaymentReportController: Object.assign(PaymentReportController, PaymentReportController),
    BrandAmbassadorController: Object.assign(BrandAmbassadorController, BrandAmbassadorController),
    BillingController: Object.assign(BillingController, BillingController),
    ContactPageController: Object.assign(ContactPageController, ContactPageController),
    BlogPageController: Object.assign(BlogPageController, BlogPageController),
    DemoRequestController: Object.assign(DemoRequestController, DemoRequestController),
    LegalPageController: Object.assign(LegalPageController, LegalPageController),
    AccountDeletionRequestController: Object.assign(AccountDeletionRequestController, AccountDeletionRequestController),
    InfluencerAuthController: Object.assign(InfluencerAuthController, InfluencerAuthController),
    Auth: Object.assign(Auth, Auth),
    InfluencerPortalController: Object.assign(InfluencerPortalController, InfluencerPortalController),
    MobileAssociationController: Object.assign(MobileAssociationController, MobileAssociationController),
    MarketplaceLibraryMediaController: Object.assign(MarketplaceLibraryMediaController, MarketplaceLibraryMediaController),
    EmployeeInvitationController: Object.assign(EmployeeInvitationController, EmployeeInvitationController),
    PaymentPageController: Object.assign(PaymentPageController, PaymentPageController),
    PublicProposalController: Object.assign(PublicProposalController, PublicProposalController),
    PortalController: Object.assign(PortalController, PortalController),
    RegistrationOnboardingController: Object.assign(RegistrationOnboardingController, RegistrationOnboardingController),
    ReferralPageController: Object.assign(ReferralPageController, ReferralPageController),
    AppLandingController: Object.assign(AppLandingController, AppLandingController),
    DashboardController: Object.assign(DashboardController, DashboardController),
    ReportController: Object.assign(ReportController, ReportController),
    WhatsAppConnectionPageController: Object.assign(WhatsAppConnectionPageController, WhatsAppConnectionPageController),
    IntegrationPageController: Object.assign(IntegrationPageController, IntegrationPageController),
    MetaLeadAdsController: Object.assign(MetaLeadAdsController, MetaLeadAdsController),
    GoogleAdsController: Object.assign(GoogleAdsController, GoogleAdsController),
    GoogleSheetsController: Object.assign(GoogleSheetsController, GoogleSheetsController),
    ShopifyLeadController: Object.assign(ShopifyLeadController, ShopifyLeadController),
    WordPressLeadController: Object.assign(WordPressLeadController, WordPressLeadController),
    CustomerPageController: Object.assign(CustomerPageController, CustomerPageController),
    CustomerImportController: Object.assign(CustomerImportController, CustomerImportController),
    AppointmentPageController: Object.assign(AppointmentPageController, AppointmentPageController),
    CatalogPageController: Object.assign(CatalogPageController, CatalogPageController),
    CatalogCategoryPageController: Object.assign(CatalogCategoryPageController, CatalogCategoryPageController),
    SalesPageController: Object.assign(SalesPageController, SalesPageController),
    LeadImportController: Object.assign(LeadImportController, LeadImportController),
    BusinessOsPageController: Object.assign(BusinessOsPageController, BusinessOsPageController),
    CustomerDetailController: Object.assign(CustomerDetailController, CustomerDetailController),
    AutomationPageController: Object.assign(AutomationPageController, AutomationPageController),
    SocialPostPageController: Object.assign(SocialPostPageController, SocialPostPageController),
    SocialPostSchedulePageController: Object.assign(SocialPostSchedulePageController, SocialPostSchedulePageController),
    MediaLibraryPageController: Object.assign(MediaLibraryPageController, MediaLibraryPageController),
    BannerMarketplaceController: Object.assign(BannerMarketplaceController, BannerMarketplaceController),
    SocialConnectionController: Object.assign(SocialConnectionController, SocialConnectionController),
    InterviewPageController: Object.assign(InterviewPageController, InterviewPageController),
    AiProviderPageController: Object.assign(AiProviderPageController, AiProviderPageController),
    VideoGenerationPageController: Object.assign(VideoGenerationPageController, VideoGenerationPageController),
    ComingSoonModuleController: Object.assign(ComingSoonModuleController, ComingSoonModuleController),
    CrmExpansionController: Object.assign(CrmExpansionController, CrmExpansionController),
    CreditPageController: Object.assign(CreditPageController, CreditPageController),
    EmployeeController: Object.assign(EmployeeController, EmployeeController),
    Admin: Object.assign(Admin, Admin),
    Settings: Object.assign(Settings, Settings),
    PaymentGatewayPageController: Object.assign(PaymentGatewayPageController, PaymentGatewayPageController),
}

export default Controllers