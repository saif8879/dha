import '../../features/leads/presentation/screens/followups_screen.dart';
import '../../features/more/presentation/screens/training_demo_booking_screen.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import '../auth/auth_notifier.dart';
import '../links/app_link_screen.dart';
import '../links/app_link_service.dart';
import '../models/business_model.dart';
import '../../features/auth/presentation/screens/splash_screen.dart';
import '../../features/auth/presentation/screens/welcome_screen.dart';
import '../../features/auth/presentation/screens/register_screen.dart';
import '../../features/whatsapp/presentation/screens/dynamic_inbox_screens.dart';
import '../../features/whatsapp/presentation/screens/scoped_inbox_screen.dart';
import '../../features/whatsapp/presentation/screens/dynamic_whatsapp_link_screen.dart';
import '../../features/whatsapp/presentation/screens/dynamic_ai_reply_settings_screen.dart';
import '../../features/whatsapp/presentation/screens/msgking_workspace_screen.dart';
import '../../features/voice/presentation/voice_calling_screen.dart';
import '../../features/linkedin/presentation/linkedin_screen.dart';
import '../../features/social/presentation/social_screen.dart';
import '../../features/auth/presentation/screens/verify_otp_screen.dart';
import '../../features/auth/presentation/screens/onboarding_screens.dart';
import '../../features/auth/presentation/screens/login_screen.dart';
import '../../features/auth/presentation/screens/login_otp_screen.dart';
import '../../features/more/presentation/screens/dynamic_notifications_screen.dart';
import '../../features/more/presentation/screens/dynamic_active_sessions_screen.dart';
import '../../features/billing/presentation/screens/dynamic_billing_screen.dart';
import '../../features/billing/presentation/screens/package_checkout_screen.dart';
import '../../features/marketing/presentation/screens/dynamic_campaigns_screen.dart';
import '../../features/marketing/presentation/screens/manual_meta_ad_screen.dart';
import '../../features/auth/presentation/screens/access_help_screen.dart';
import '../../features/dashboards/presentation/screens/main_shell_screen.dart';
import '../../features/dashboards/presentation/screens/dynamic_dashboard_screen.dart';
import '../../features/business/presentation/screens/business_screens.dart';
import '../../features/leads/presentation/screens/lead_screens.dart';
import '../../features/leads/presentation/screens/create_lead_screen.dart';
import '../../features/leads/presentation/screens/dynamic_lead_detail_screen.dart';
import '../../features/leads/presentation/screens/dynamic_lead_assignment_screen.dart';
import '../../features/leads/presentation/screens/dynamic_lead_kanban_screen.dart';
import '../../features/whatsapp/presentation/screens/whatsapp_screens.dart';
import '../../features/ai_studio/presentation/screens/ai_studio_screens.dart';
import '../../features/ai_studio/presentation/screens/dynamic_catalog_qa_screens.dart';
import '../../features/ai_studio/presentation/screens/guided_ai_training_screen.dart';
import '../../features/ai_studio/presentation/screens/generated_images_screen.dart';
import '../../features/ai_studio/presentation/screens/ai_video_generator_screen.dart';
import '../../features/ai_studio/presentation/screens/motion_studio_screen.dart';
import '../../features/ai_studio/presentation/screens/generated_videos_screen.dart';
import '../../features/ai_studio/presentation/screens/brand_ambassador_screen.dart';
import '../../features/ai_studio/presentation/screens/creative_collection_screen.dart';
import '../../features/more/presentation/screens/more_hub_screen.dart';
import '../../features/more/presentation/screens/personal_details_screen.dart';
import '../../features/more/presentation/screens/settings_and_billing_screens.dart';
import '../../features/more/presentation/screens/employee_screens.dart';
import '../../features/more/presentation/screens/live_team_screens.dart';
import '../../features/customers/presentation/screens/customer_screens.dart';
import '../../features/customers/presentation/screens/dynamic_customer_screens.dart';
import '../../features/content_studio/presentation/screens/content_studio_screens.dart';
import '../../features/marketing/presentation/screens/marketing_ads_screens.dart';
import '../../features/marketing/presentation/screens/marketing_overview_screen.dart';
import '../../features/billing/presentation/screens/billing_wallet_screens.dart';
import '../../features/more/presentation/screens/app_settings_screens.dart';
import '../../features/more/presentation/screens/account_security_screens.dart';
import '../../features/support/presentation/screens/support_screens.dart';
import '../../features/dashboards/presentation/screens/role_dashboard_screens.dart'
    hide BranchManagerDashboardScreen;

final rootNavigatorKey = GlobalKey<NavigatorState>();

final routerProvider = Provider<GoRouter>((ref) {
  late final GoRouter router;

  ref.listen<AuthState>(authProvider, (_, __) {
    router.refresh();
  });

  router = GoRouter(
    navigatorKey: rootNavigatorKey,
    initialLocation: '/splash',
    redirect: (context, state) {
      final authState = ref.read(authProvider);
      final isAuth = authState.isAuthenticated;
      final isBranchManager =
          (authState.user?.role ?? '').toLowerCase().contains('manager');
      final location = state.matchedLocation;
      final isAuthRoute = state.matchedLocation == '/splash' ||
          state.matchedLocation == '/welcome' ||
          state.matchedLocation == '/login' ||
          state.matchedLocation == '/register' ||
          state.matchedLocation == '/verify-otp' ||
          state.matchedLocation == '/login-otp' ||
          state.matchedLocation == '/access-help';

      // An "open in app" link that arrived before sign-in opens now, instead of the dashboard.
      if (isAuth && (isAuthRoute || location == '/dashboard')) {
        final pending = AppLinkService.takePending();
        if (pending != null) return pending;
      }
      if (isAuth && isAuthRoute) {
        return '/dashboard';
      }
      // Signed out on the hand-off screen: keep the link for after sign-in.
      if (!isAuth && location == '/app-link') {
        final link = Uri.tryParse(state.uri.queryParameters['u'] ?? '');
        if (link != null) AppLinkService.keepForLater(link);
        return authState.status == AuthStatus.initial || authState.isLoading
            ? '/splash'
            : '/welcome';
      }
      if (isAuth &&
          isBranchManager &&
          (location == '/business/list' ||
              location == '/business/new' ||
              location == '/business/edit' ||
              location.startsWith('/business/edit/') ||
              location == '/branches' ||
              location == '/branches/new' ||
              location.startsWith('/branches/'))) {
        return '/more';
      }
      return null;
    },
    routes: [
      // Auth routes
      GoRoute(
        path: '/splash',
        builder: (context, state) => const SplashScreen(),
      ),
      GoRoute(
        path: '/welcome',
        builder: (context, state) => const WelcomeScreen(),
      ),
      // Android App Links (https://dhanode.com/open/...) once signed in; see AppLinkService.
      GoRoute(
        path: '/app-link',
        builder: (context, state) => AppLinkScreen(
            link: Uri.tryParse(state.uri.queryParameters['u'] ?? '')),
      ),
      GoRoute(
        path: '/register',
        builder: (context, state) => RegisterScreen(
          editMode: state.uri.queryParameters['edit'] == 'review',
        ),
      ),
      GoRoute(
        path: '/verify-otp',
        builder: (context, state) => const VerifyOtpScreen(),
      ),
      GoRoute(
        path: '/onboarding/organization',
        builder: (context, state) => const OrganizationDetailsScreen(),
      ),
      GoRoute(
        path: '/onboarding/customer-sources',
        builder: (context, state) => const CustomerSourcesScreen(),
      ),
      GoRoute(
        path: '/onboarding/ai-tools',
        builder: (context, state) => const AiToolsScreen(),
      ),
      GoRoute(
        path: '/onboarding/discovery',
        builder: (context, state) => const DiscoveryScreen(),
      ),
      GoRoute(
        path: '/onboarding/role',
        builder: (context, state) => const RoleSelectionScreen(),
      ),
      GoRoute(
        path: '/onboarding/success',
        builder: (context, state) => const RegistrationSuccessScreen(),
      ),
      GoRoute(
        path: '/login',
        builder: (context, state) => const LoginScreen(),
      ),
      GoRoute(
        path: '/login-otp',
        builder: (context, state) => LoginOtpScreen(
          extraData: state.extra as Map<String, dynamic>?,
        ),
      ),
      GoRoute(
        path: '/access-help',
        builder: (context, state) => const AccessHelpScreen(),
      ),

      // 5-Tab Navigation Stateful Shell
      StatefulShellRoute.indexedStack(
        builder: (context, state, navigationShell) {
          return MainShellScreen(navigationShell: navigationShell);
        },
        branches: [
          // Branch 0: Dashboard (Tab 0)
          StatefulShellBranch(
            routes: [
              GoRoute(
                path: '/dashboard',
                builder: (context, state) => const DynamicDashboardScreen(),
              ),
            ],
          ),
          // Branch 1: Leads (Tab 1)
          StatefulShellBranch(
            routes: [
              GoRoute(
                path: '/leads',
                builder: (context, state) => const LeadsListTableScreen(),
              ),
            ],
          ),
          // Branch 2: WhatsApp (Tab 2)
          StatefulShellBranch(
            routes: [
              GoRoute(
                path: '/whatsapp',
                builder: (context, state) => const ScopedUnifiedInboxScreen(),
              ),
            ],
          ),
          // Branch 3: AI Studio (Tab 3)
          StatefulShellBranch(
            routes: [
              GoRoute(
                path: '/ai-studio',
                builder: (context, state) => const AiStudioHubScreen(),
              ),
            ],
          ),
          // Branch 4: More (Tab 4)
          StatefulShellBranch(
            routes: [
              GoRoute(
                path: '/more',
                builder: (context, state) => const MoreHubScreen(),
              ),
            ],
          ),
        ],
      ),

      // Dashboards Sub-routes
      GoRoute(
        path: '/branch-manager-dashboard',
        redirect: (context, state) => '/dashboard',
      ),

      // Business & Branches Sub-routes
      GoRoute(
        path: '/business/profile-completion',
        builder: (context, state) => const ProfileCompletionScreen(),
      ),
      GoRoute(
        path: '/business/website-scan',
        builder: (context, state) => const WebsiteScanScreen(),
      ),
      GoRoute(
        path: '/business/website-scan/:jobId/results',
        builder: (context, state) => WebsiteScanResultsScreen(
          jobId: state.pathParameters['jobId'] ?? '1',
          url: state.extra as String?,
        ),
      ),
      GoRoute(
        path: '/business/edit/:businessId',
        builder: (context, state) => EditBusinessProfileScreen(
          businessId: state.pathParameters['businessId'],
          business: state.extra is BusinessModel
              ? state.extra as BusinessModel
              : null,
        ),
      ),
      GoRoute(
        path: '/business/edit',
        builder: (context, state) => EditBusinessProfileScreen(
          business: state.extra is BusinessModel
              ? state.extra as BusinessModel
              : null,
        ),
      ),
      GoRoute(
        path: '/business/list',
        builder: (context, state) => const BusinessesListScreen(),
      ),
      GoRoute(
        path: '/business/new',
        builder: (context, state) => const AddBusinessScreen(),
      ),
      GoRoute(
        path: '/business/switch',
        builder: (context, state) => const SwitchBusinessScreen(),
      ),
      GoRoute(
        path: '/branches',
        builder: (context, state) => const BranchesListScreen(),
      ),
      GoRoute(
        path: '/branches/new',
        builder: (context, state) => const AddBranchScreen(),
      ),
      GoRoute(
        path: '/branches/:branchId',
        builder: (context, state) => BranchDetailsScreen(
          branchId: state.pathParameters['branchId']!,
          branch:
              state.extra is BranchModel ? state.extra as BranchModel : null,
        ),
      ),

      // Leads Sub-routes (Set_11 & CRM)
      GoRoute(
        path: '/leads/followups',
          builder: (context, state) => FollowupsScreen(initialTab: state.uri.queryParameters['tab']),
        ),
        GoRoute(
          path: '/leads/followup/:id',
          builder: (context, state) => FollowupsScreen(leadId: state.pathParameters['id']),
        ),
        GoRoute(
        path: '/leads/create',
        builder: (context, state) => const CreateLeadScreen(),
      ),

      GoRoute(
        path: '/leads/dashboard',
        builder: (context, state) => const LeadDashboardScreen(),
      ),
      GoRoute(
        path: '/leads/table',
        builder: (context, state) => const LeadsListTableScreen(),
      ),
      GoRoute(
        path: '/leads/kanban',
        builder: (context, state) => const DynamicLeadKanbanScreen(),
      ),
      GoRoute(
        path: '/leads/detail/:id',
        builder: (context, state) => DynamicLeadDetailScreen(
          leadId: state.pathParameters['id'] ?? '1',
        ),
      ),
      GoRoute(
        path: '/leads/ai-score/:id',
        builder: (context, state) => AiLeadScoreScreen(
          leadId: state.pathParameters['id'] ?? '1',
        ),
      ),
      GoRoute(
        path: '/leads/remarks/:id',
        builder: (context, state) => LeadRemarksScreen(
          leadId: state.pathParameters['id'] ?? '1',
        ),
      ),
      GoRoute(
        path: '/leads/assign/:id',
        builder: (context, state) => DynamicLeadAssignmentScreen(
          leadId: state.pathParameters['id'] ?? '1',
        ),
      ),
      GoRoute(
        path: '/leads/auto-assign-rules',
        builder: (context, state) => const AutoAssignmentRulesScreen(),
      ),
      GoRoute(
        path: '/leads/convert/:id',
        builder: (context, state) => LeadConversionScreen(
          leadId: state.pathParameters['id'] ?? '1',
        ),
      ),

      // WhatsApp Sub-routes (Set_9 & Set_10)
      GoRoute(
        path: '/whatsapp/connect',
        builder: (context, state) => const DynamicWhatsAppLinkScreen(),
      ),
      GoRoute(
        path: '/whatsapp/link-qr',
        builder: (context, state) => const DynamicWhatsAppLinkScreen(),
      ),
      GoRoute(
        path: '/whatsapp/connected',
        builder: (context, state) => const DynamicWhatsAppLinkScreen(),
      ),
      GoRoute(
        path: '/whatsapp/connections',
        builder: (context, state) => const DynamicWhatsAppLinkScreen(),
      ),
      GoRoute(
        path: '/whatsapp/ai-reply-settings',
        builder: (context, state) => const DynamicAiReplySettingsScreen(),
      ),
      GoRoute(
        path: '/whatsapp/msgking',
        builder: (context, state) => const MsgKingWorkspaceScreen(),
      ),
      GoRoute(
        path: '/voice-calling',
        builder: (context, state) => const VoiceCallingScreen(),
      ),
      GoRoute(
        path: '/linkedin',
        builder: (context, state) => const LinkedInScreen(),
      ),
      GoRoute(
        path: '/instagram',
        builder: (context, state) => SocialScreen(
            provider: 'instagram', initialTab: state.uri.queryParameters['tab']),
      ),
      GoRoute(
        path: '/threads',
        builder: (context, state) => SocialScreen(
            provider: 'threads', initialTab: state.uri.queryParameters['tab']),
      ),
      GoRoute(
        path: '/social',
        builder: (context, state) =>
            SocialScreen(initialTab: state.uri.queryParameters['tab']),
      ),
      GoRoute(
        path: '/whatsapp/inbox',
        builder: (context, state) => const ScopedUnifiedInboxScreen(),
      ),
      GoRoute(
        path: '/whatsapp/chat/:id',
        builder: (context, state) => DynamicWhatsAppChatScreen(
          chatId: state.pathParameters['id'] ?? '1',
        ),
      ),
      GoRoute(
        path: '/whatsapp/escalations',
        builder: (context, state) => const HumanEscalationCenterScreen(),
      ),
      GoRoute(
        path: '/whatsapp/performance',
        builder: (context, state) => const WhatsAppPerformanceScreen(),
      ),
      GoRoute(
        path: '/whatsapp/review-reply/:id',
        builder: (context, state) => ReviewAiReplyScreen(
          chatId: state.pathParameters['id'] ?? '1',
        ),
      ),

      // AI Studio Sub-routes (Set_8 & Studio)
      GoRoute(
        path: '/ai-studio/knowledge-base',
        builder: (context, state) => const KnowledgeBaseScreen(),
      ),
      GoRoute(
        path: '/ai-studio/knowledge/add',
        builder: (context, state) => const AddKnowledgeScreen(),
      ),
      GoRoute(
        path: '/ai-studio/review-training',
        builder: (context, state) => const ReviewTrainingScreen(),
      ),
      GoRoute(
        path: '/ai-studio/ai-lab',
        builder: (context, state) => const AiLabScreen(),
      ),
      GoRoute(
        path: '/ai-studio/training-success',
        builder: (context, state) => const TrainingSuccessScreen(),
      ),
      GoRoute(
        path: '/ai-studio/image-generator',
        builder: (context, state) {
          final data = state.extra is Map
              ? Map<String, dynamic>.from(state.extra as Map)
              : const <String, dynamic>{};
          return AiImageGeneratorScreen(
              initialPrompt: data['prompt']?.toString(),
              initialRatio: data['aspect_ratio']?.toString());
        },
      ),
      GoRoute(
        path: '/ai-studio/generated-images',
        builder: (context, state) => const GeneratedImagesScreen(),
      ),
      GoRoute(
        path: '/ai-studio/brand-ambassadors',
        builder: (context, state) => const BrandAmbassadorScreen(),
      ),
      GoRoute(
        path: '/ai-studio/generated-images/preview',
        builder: (context, state) {
          final data = Map<String, dynamic>.from(state.extra as Map);
          final images = (data['images'] as List?)
                  ?.map((item) => Map<String, dynamic>.from(item as Map))
                  .toList() ??
              [data];
          return GeneratedImagePreviewScreen(
              assets: images,
              initialIndex: (data['index'] as num?)?.toInt() ?? 0);
        },
      ),
      GoRoute(
        path: '/ai-studio/image-result',
        builder: (context, state) => const ImageGenerationResultScreen(),
      ),
      GoRoute(
        path: '/ai-studio/video-generator',
        builder: (context, state) {
          final data = state.extra is Map
              ? Map<String, dynamic>.from(state.extra as Map)
              : const <String, dynamic>{};
          return AiVideoGeneratorScreen(
              initialPrompt: data['prompt']?.toString(),
              initialRatio: data['aspect_ratio']?.toString());
        },
      ),
      GoRoute(
        path: '/ai-studio/motion-studio',
        builder: (context, state) => const MotionStudioScreen(),
      ),
      GoRoute(
        path: '/ai-studio/creative-collection',
        builder: (context, state) => CreativeCollectionScreen(
            initialType: state.uri.queryParameters['type'] ?? 'image'),
      ),
      GoRoute(
        path: '/ai-studio/video-result',
        builder: (context, state) => const VideoGenerationResultScreen(),
      ),
      GoRoute(
        path: '/ai-studio/video-library',
        builder: (context, state) => const GeneratedVideosScreen(),
      ),
      GoRoute(
        path: '/ai-studio/social-connect',
        builder: (context, state) => const SocialScreen(initialTab: 'accounts'),
      ),
      GoRoute(
        path: '/marketing/create-ad',
        builder: (context, state) => const ManualMetaAdScreen(),
      ),
      GoRoute(
        path: '/marketing/review-ad',
        builder: (context, state) => const ReviewAndPublishAdScreen(),
      ),
      GoRoute(
        path: '/marketing/published-success',
        builder: (context, state) => const CampaignPublishedSuccessScreen(),
      ),
      GoRoute(
        path: '/marketing/ad-performance',
        builder: (context, state) => const AdCampaignPerformanceScreen(),
      ),
      GoRoute(
        path: '/marketing/ad-lead-detail',
        builder: (context, state) => const AdLeadDetailsScreen(),
      ),
      GoRoute(
        path: '/marketing/campaigns',
        builder: (context, state) => const DynamicCampaignsScreen(),
      ),
      GoRoute(
        path: '/marketing/meta-leads',
        builder: (context, state) => const MetaAdLeadsListScreen(),
      ),
      GoRoute(
        path: '/marketing/overview',
        builder: (context, state) => const MarketingOverviewScreen(),
      ),
      GoRoute(
        path: '/billing/choose-plan',
        builder: (context, state) => const PackagePlansScreen(),
      ),
      GoRoute(
        path: '/billing/checkout',
        redirect: (context, state) => '/billing/choose-plan',
      ),
      GoRoute(
        path: '/billing/credit-transactions',
        builder: (context, state) => const CreditTransactionsHistoryScreen(),
      ),
      GoRoute(
        path: '/billing/credits-usage',
        builder: (context, state) => const AiCreditsUsageScreen(),
      ),
      GoRoute(
        path: '/billing/buy-credits',
        builder: (context, state) => const BuyMoreCreditsScreen(),
      ),
      GoRoute(
        path: '/billing/complete-payment',
        builder: (context, state) => const CompletePaymentScreen(),
      ),
      GoRoute(
        path: '/billing/subscription-details',
        builder: (context, state) => const SubscriptionAndBillingScreen(),
      ),
      GoRoute(
        path: '/billing/payment-success',
        builder: (context, state) => const PaymentSuccessfulScreen(),
      ),
      GoRoute(
        path: '/billing/invoices',
        builder: (context, state) => const InvoicesListScreen(),
      ),
      GoRoute(
        path: '/more/personal-details',
        builder: (context, state) => const PersonalDetailsScreen(),
      ),
      GoRoute(
        path: '/more/notifications',
        builder: (context, state) => const DynamicNotificationsScreen(),
      ),
      GoRoute(
        path: '/more/notification-preferences',
        builder: (context, state) => const NotificationPreferencesScreen(),
      ),
      GoRoute(
        path: '/more/settings',
        builder: (context, state) => const AppSettingsMainScreen(),
      ),
      GoRoute(
        path: '/more/book-training',
        builder: (context, state) => const TrainingDemoBookingScreen(),
      ),
      GoRoute(
        path: '/more/language-appearance',
        builder: (context, state) => const LanguageAndAppearanceScreen(),
      ),
      GoRoute(
        path: '/support/help',
        builder: (context, state) => const SupportAndTrainingScreen(),
      ),
      GoRoute(
        path: '/more/training-booked',
        builder: (context, state) => const TrainingBookedSuccessScreen(),
      ),
      GoRoute(
        path: '/more/my-trainings',
        builder: (context, state) => const MyTrainingSessionsScreen(),
      ),
      GoRoute(
        path: '/support/tickets',
        builder: (context, state) => const SupportTicketsScreen(),
      ),
      GoRoute(
        path: '/support/tickets/:ticketId',
        builder: (context, state) => SupportTicketDetailsScreen(
          ticketId: state.pathParameters['ticketId']!,
        ),
      ),
      GoRoute(
        path: '/support/create-ticket',
        builder: (context, state) => const CreateSupportTicketScreen(),
      ),
      GoRoute(
        path: '/more/account-security',
        builder: (context, state) => const AccountAndSecurityScreen(),
      ),
      GoRoute(
        path: '/more/2fa-setup',
        builder: (context, state) => const SetUpTwoFactorAuthScreen(),
      ),
      GoRoute(
        path: '/more/active-sessions',
        builder: (context, state) => const DynamicActiveSessionsScreen(),
      ),
      GoRoute(
        path: '/more/verify-2fa',
        builder: (context, state) => VerifyAuthenticator2FaScreen(
            setup: state.extra is Map<String, dynamic>
                ? state.extra as Map<String, dynamic>
                : const {}),
      ),
      GoRoute(
        path: '/more/data-privacy',
        builder: (context, state) => const DataAndPrivacyScreen(),
      ),
      GoRoute(
        path: '/more/connected-apps',
        builder: (context, state) => const ConnectedAppsIntegrationsScreen(),
      ),
      GoRoute(
        path: '/more/export-data',
        builder: (context, state) => const ExportYourDataScreen(),
      ),
      GoRoute(
        path: '/more/delete-account',
        builder: (context, state) => const DeleteAccountConfirmationScreen(),
      ),
      GoRoute(
        path: '/employee/dashboard',
        builder: (context, state) => const SalesRepDashboardScreen(),
      ),
      GoRoute(
        path: '/employee/my-leads',
        builder: (context, state) => const LeadsListTableScreen(),
      ),
      GoRoute(
        path: '/employee/my-performance',
        builder: (context, state) =>
            const EmployeePerformanceScreen(employeeId: 'me'),
      ),
      GoRoute(
        path: '/business/switch',
        builder: (context, state) => const SwitchBusinessAndBranchScreen(),
      ),
      GoRoute(
        path: '/branch/dashboard',
        redirect: (context, state) => '/dashboard',
      ),
      GoRoute(
        path: '/admin/platform-dashboard',
        builder: (context, state) => const SuperAdminPlatformDashboardScreen(),
      ),
      GoRoute(
        path: '/owner/business-overview',
        builder: (context, state) => const BusinessOwnerGlobalOverviewScreen(),
      ),
      GoRoute(
        path: '/ai-studio/training',
        builder: (context, state) => const GuidedAiTrainingScreen(),
      ),
      GoRoute(
        path: '/ai-studio/training/scope',
        builder: (context, state) => const ChooseTrainingScopeScreen(),
      ),
      GoRoute(
        path: '/ai-studio/training/model',
        builder: (context, state) => const SelectAiModelScreen(),
      ),
      GoRoute(
        path: '/ai-studio/training/pricing',
        builder: (context, state) => const AiProductsPricingScreen(),
      ),
      GoRoute(
        path: '/ai-studio/training/qa',
        builder: (context, state) => const GuidedAiTrainingScreen(),
      ),
      GoRoute(
        path: '/ai-studio/image-gen',
        builder: (context, state) {
          final data = state.extra is Map
              ? Map<String, dynamic>.from(state.extra as Map)
              : const <String, dynamic>{};
          return AiImageGeneratorScreen(
              initialPrompt: data['prompt']?.toString(),
              initialRatio: data['aspect_ratio']?.toString());
        },
      ),

      // Employees & Roles Sub-routes
      GoRoute(
        path: '/employees',
        builder: (context, state) => const LiveEmployeesScreen(),
      ),
      GoRoute(
        path: '/employees/invite',
        builder: (context, state) => const LiveInviteEmployeeScreen(),
      ),
      GoRoute(
        path: '/employees/detail/:id',
        builder: (context, state) => EmployeeDetailsScreen(
          employeeId: state.pathParameters['id'] ?? '1',
        ),
      ),
      GoRoute(
        path: '/employees/availability/:id',
        builder: (context, state) => EmployeeAvailabilityScreen(
          employeeId: state.pathParameters['id'] ?? '1',
        ),
      ),
      GoRoute(
        path: '/employees/performance/:id',
        builder: (context, state) => EmployeePerformanceScreen(
          employeeId: state.pathParameters['id'] ?? '1',
        ),
      ),
      GoRoute(
        path: '/roles',
        builder: (context, state) => const LiveRolesScreen(),
      ),
      GoRoute(
        path: '/roles/new',
        builder: (context, state) => const LiveCreateRoleScreen(),
      ),
      GoRoute(
        path: '/roles/edit/:id',
        builder: (context, state) => LiveCreateRoleScreen(
          initialRole: state.extra is Map<String, dynamic>
              ? state.extra as Map<String, dynamic>
              : null,
        ),
      ),

      // Customer 360 Sub-routes (Sets 12 & 13)
      GoRoute(
        path: '/customers',
        builder: (context, state) => const DynamicCustomersListScreen(),
      ),
      GoRoute(
        path: '/customers/detail/:id',
        builder: (context, state) => DynamicCustomerDetailScreen(
          customerId: state.pathParameters['id'] ?? '',
        ),
      ),
      GoRoute(
        path: '/customers/feedback/:id',
        redirect: (context, state) => '/customers/detail/${state.pathParameters['id']}',
      ),
      GoRoute(
        path: '/customers/campaigns',
        builder: (context, state) => const CustomerCampaignsScreen(),
      ),

      // AI Content Studio Sub-routes (Sets 14 & 15)
      GoRoute(
        path: '/content',
        builder: (context, state) => const AiContentStudioHubScreen(),
      ),
      GoRoute(
        path: '/content/prompt-gen',
        builder: (context, state) => const AiImageGeneratorScreen(),
      ),
      GoRoute(
        path: '/content/poster-creator',
        builder: (context, state) => const AiPosterCreatorScreen(),
      ),
      GoRoute(
        path: '/content/asset-library',
        builder: (context, state) => const CreativeAssetLibraryScreen(),
      ),

      // Meta Ads & Marketing Sub-routes (Sets 16 & 17)
      GoRoute(
        path: '/marketing/ads',
        builder: (context, state) => const MetaAdsManagerScreen(),
      ),
      GoRoute(
        path: '/marketing/create-ad',
        builder: (context, state) => const CreateMetaAdScreen(),
      ),
      GoRoute(
        path: '/marketing/analytics/:id',
        builder: (context, state) => const MetaAdsManagerScreen(),
      ),
      GoRoute(
        path: '/marketing/social-accounts',
        builder: (context, state) => const SocialConnectedAccountsScreen(),
      ),

      // Billing, Wallet & Recharge Sub-routes (Sets 18 & 19)
      GoRoute(
        path: '/billing/wallet',
        builder: (context, state) => const CreditsWalletScreen(),
      ),
      GoRoute(
        path: '/billing/recharge',
        builder: (context, state) => const RechargeCreditsScreen(),
      ),
      GoRoute(
        path: '/billing/invoices',
        builder: (context, state) => const BillingInvoicesScreen(),
      ),

      // Help & Support Sub-routes (Sets 22 & 23)
      GoRoute(
        path: '/support/desk',
        builder: (context, state) => const SupportAndTrainingScreen(),
      ),

      // Role Dashboards Sub-routes (Sets 24 to 27)
      GoRoute(
        path: '/sales-rep-dashboard',
        builder: (context, state) => const DynamicDashboardScreen(),
      ),
      GoRoute(
        path: '/multi-branch-dashboard',
        builder: (context, state) => const MultiBranchGlobalDashboardScreen(),
      ),

      // More / Settings / Billing Sub-routes
      GoRoute(
        path: '/billing/credits',
        builder: (context, state) => const DynamicBillingScreen(),
      ),
      GoRoute(
        path: '/billing/plans',
        builder: (context, state) => const PackagePlansScreen(),
      ),
      GoRoute(
        path: '/notifications',
        builder: (context, state) => const DynamicNotificationsScreen(),
      ),
      GoRoute(
        path: '/settings',
        builder: (context, state) => const SettingsScreen(),
      ),
      GoRoute(
        path: '/security',
        builder: (context, state) => const SecurityScreen(),
      ),
      GoRoute(
        path: '/support',
        builder: (context, state) => const SupportAndTrainingScreen(),
      ),
    ],
  );

  return router;
});
