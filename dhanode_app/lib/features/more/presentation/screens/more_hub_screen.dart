import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../../core/auth/auth_notifier.dart';
import '../../../../core/models/user_model.dart';
import '../../../../core/navigation/mobile_navigation.dart';
import '../../../../core/tenant/tenant_notifier.dart';
import '../../../../core/theme/app_colors.dart';
import '../../../../core/theme/app_typography.dart';
import '../../../../core/update/app_update_service.dart';
import '../../../../core/widgets/dhanode_authenticated_header.dart';
import '../../../../core/widgets/dhanode_badge.dart';
import '../../../../core/widgets/dhanode_card.dart';
import '../../../../core/widgets/coming_soon_sheet.dart';

class MoreHubScreen extends ConsumerWidget {
  const MoreHubScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final user = ref.watch(authProvider).user;
    final biz = ref.watch(tenantProvider).activeBusiness;
    final navigation = ref.watch(mobileNavigationProvider);

    return Scaffold(
      appBar: const DhanodeAuthenticatedHeader(
        title: 'Manage & Settings',
        showBack: false,
      ),
      body: SafeArea(
        child: RefreshIndicator(
          onRefresh: () async {
            await ref.read(authProvider.notifier).refreshProfile();
            ref.invalidate(mobileNavigationProvider);
            await ref.read(mobileNavigationProvider.future);
          },
          child: ListView(
            padding: const EdgeInsets.all(16),
            children: [
              DhanodeCard(
                onTap: () => context.push('/more/personal-details'),
                padding: const EdgeInsets.all(16),
                child: Row(
                  children: [
                    CircleAvatar(
                      radius: 26,
                      backgroundColor:
                          DhanodeColors.primary.withValues(alpha: 0.15),
                      child: Text(
                        _initial(user?.name),
                        style: const TextStyle(
                          fontSize: 20,
                          fontWeight: FontWeight.bold,
                          color: DhanodeColors.primary,
                        ),
                      ),
                    ),
                    const SizedBox(width: 14),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(user?.name ?? 'Dhanode User',
                              style: DhanodeTypography.headlineSmall(context)),
                          const SizedBox(height: 2),
                          Text(biz?.name ?? 'No active business',
                              style: DhanodeTypography.bodySmall(context)),
                          const SizedBox(height: 5),
                          Row(
                            children: [
                              DhanodeBadge(
                                text: (user?.role ?? 'EMPLOYEE').toUpperCase(),
                                type: BadgeType.primary,
                                isSmall: true,
                              ),
                              const SizedBox(width: 8),
                              Expanded(
                                child: Text(
                                  'Only options enabled for your role are shown',
                                  overflow: TextOverflow.ellipsis,
                                  style: DhanodeTypography.bodySmall(context),
                                ),
                              ),
                            ],
                          ),
                        ],
                      ),
                    ),
                    const Icon(Icons.arrow_forward_ios_rounded,
                        size: 16, color: Colors.grey),
                  ],
                ),
              ),
              const SizedBox(height: 22),
              navigation.when(
                data: (manifest) {
                  final items = manifest.forSurface('more');
                  return items.isEmpty
                      ? _emptyMenu(context, ref)
                      : _sections(context, items);
                },
                loading: () => const Padding(
                  padding: EdgeInsets.symmetric(vertical: 56),
                  child: Center(child: CircularProgressIndicator()),
                ),
                error: (_, __) => _sections(
                  context,
                  _fallbackItems(user),
                  warning: true,
                  retry: () => ref.invalidate(mobileNavigationProvider),
                ),
              ),
              const SizedBox(height: 12),
              _buildMenuTile(
                context,
                icon: Icons.logout_rounded,
                title: 'Sign Out',
                subtitle: 'Log out of this device',
                color: DhanodeColors.error,
                onTap: () async {
                  await ref.read(authProvider.notifier).logout();
                  if (context.mounted) context.go('/welcome');
                },
              ),
              const SizedBox(height: 24),
            ],
          ),
        ),
      ),
    );
  }

  String _initial(String? name) {
    final trimmed = name?.trim() ?? '';
    return trimmed.isEmpty ? 'U' : trimmed.substring(0, 1).toUpperCase();
  }

  Widget _emptyMenu(BuildContext context, WidgetRef ref) => Padding(
        padding: const EdgeInsets.symmetric(vertical: 40),
        child: Column(
          children: [
            const Icon(Icons.admin_panel_settings_outlined,
                size: 46, color: Color(0xFF64748B)),
            const SizedBox(height: 10),
            const Text('No workspace options are enabled for this role.'),
            const SizedBox(height: 12),
            OutlinedButton.icon(
              onPressed: () => ref.invalidate(mobileNavigationProvider),
              icon: const Icon(Icons.refresh),
              label: const Text('Refresh access'),
            ),
          ],
        ),
      );

  Widget _sections(
    BuildContext context,
    List<MobileNavigationItem> items, {
    bool warning = false,
    VoidCallback? retry,
  }) {
    final groups = <String, List<MobileNavigationItem>>{};
    for (final item in items) {
      groups.putIfAbsent(item.section ?? 'Tools', () => []).add(item);
    }

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        if (warning)
          Container(
            margin: const EdgeInsets.only(bottom: 16),
            padding: const EdgeInsets.all(12),
            decoration: BoxDecoration(
              color: Colors.orange.withValues(alpha: 0.10),
              borderRadius: BorderRadius.circular(12),
            ),
            child: Row(
              children: [
                const Expanded(
                  child: Text(
                      'Could not refresh role access. Showing safe offline options.'),
                ),
                IconButton(onPressed: retry, icon: const Icon(Icons.refresh)),
              ],
            ),
          ),
        for (final group in groups.entries) ...[
          Text(group.key, style: DhanodeTypography.headlineSmall(context)),
          const SizedBox(height: 10),
          for (final item in group.value)
            _buildMenuTile(
              context,
              icon: _iconFor(item.icon),
              title: item.title,
              subtitle: item.subtitle ?? 'Open ${item.title}',
              color:
                  item.code == 'more_updates' ? const Color(0xFF0D6EFD) : null,
              onTap: () => _openItem(context, item),
            ),
          const SizedBox(height: 16),
        ],
      ],
    );
  }

  Future<void> _openItem(
      BuildContext context, MobileNavigationItem item) async {
    if (item.route == 'action:check_update') {
      await _checkForUpdate(context);
      return;
    }
    if (item.code == 'more_settings' || item.route == '/more/settings') {
      await showComingSoonSheet(
        context,
        feature: 'App Settings & Theme',
      );
      return;
    }
    if (item.route.startsWith('/')) {
      context.push(item.route);
      return;
    }
    ScaffoldMessenger.of(context).showSnackBar(
      const SnackBar(content: Text('This option is not available yet.')),
    );
  }

  Future<void> _checkForUpdate(BuildContext context) async {
    showDialog<void>(
      context: context,
      barrierDismissible: false,
      builder: (_) => const Center(child: CircularProgressIndicator()),
    );

    ManualAppUpdateStatus? status;
    try {
      status = await AppUpdateService().checkManually();
    } catch (_) {
      // A missing native plugin or device service should not trap the user.
    }
    if (!context.mounted) return;
    Navigator.of(context, rootNavigator: true).pop();

    if (status == null) {
      ScaffoldMessenger.of(context).showSnackBar(const SnackBar(
          content: Text('Could not check the app version right now.')));
      return;
    }
    final result = status;
    await showDialog<void>(
      context: context,
      builder: (dialogContext) => AlertDialog(
        icon: Icon(
          result.requirement.required
              ? Icons.system_update_alt_rounded
              : Icons.verified_rounded,
          color: const Color(0xFF0D6EFD),
          size: 38,
        ),
        title: Text(result.requirement.required
            ? 'Update available'
            : result.checkFailed
                ? 'Check Google Play'
                : 'App is up to date'),
        content: Text(result.checkFailed
            ? 'Current version ${result.currentVersion}. Google Play check was unavailable; you can open the store manually.'
            : result.requirement.required
                ? 'Current version ${result.currentVersion}. Install the latest Dhanode update now.'
                : 'You are using Dhanode ${result.currentVersion}.'),
        actions: [
          TextButton(
              onPressed: () => Navigator.pop(dialogContext),
              child: const Text('Close')),
          FilledButton.icon(
            onPressed: () async {
              Navigator.pop(dialogContext);
              try {
                await AppUpdateService().startUpdate(result.requirement);
              } catch (_) {
                if (context.mounted) {
                  ScaffoldMessenger.of(context).showSnackBar(const SnackBar(
                      content: Text('Unable to open Google Play Store.')));
                }
              }
            },
            icon: const Icon(Icons.open_in_new_rounded),
            label: Text(
                result.requirement.required ? 'Update now' : 'Open Play Store'),
          ),
        ],
      ),
    );
  }

  List<MobileNavigationItem> _fallbackItems(UserModel? user) => [
        if (user?.hasPermission('leads.view') ?? false)
          const MobileNavigationItem(
              code: 'more_my_leads',
              surface: 'more',
              section: 'My Work',
              title: 'My Leads',
              subtitle: 'Work on your assigned leads',
              route: '/leads',
              icon: 'people'),
        if (user?.hasPermission('whatsapp.view') ?? false)
          const MobileNavigationItem(
              code: 'more_inbox',
              surface: 'more',
              section: 'My Work',
              title: 'My Inbox',
              subtitle: 'Assigned customer conversations',
              route: '/whatsapp',
              icon: 'chat'),
        if (user?.hasPermission('whatsapp.view') ?? false)
          const MobileNavigationItem(
              code: 'more_msgking',
              surface: 'more',
              section: 'My Work',
              title: 'Bulk WhatsApp',
              subtitle: 'Cloud inbox, delivery and reports',
              route: '/whatsapp/msgking',
              icon: 'campaign',
              sortOrder: 35),
        // Same rule as the website's Marketing page: any marketing channel the role can open.
        if (const ['social.view', 'linkedin.view', 'videos.create', 'meta.view']
            .any((p) => user?.hasPermission(p) ?? false))
          const MobileNavigationItem(
              code: 'more_marketing_overview',
              surface: 'more',
              section: 'Marketing',
              title: 'Marketing overview',
              subtitle: 'All channels, what is coming up and what needs attention',
              route: '/marketing/overview',
              icon: 'insights',
              sortOrder: 36),
        if (user?.hasPermission('linkedin.view') ?? false)
          const MobileNavigationItem(
              code: 'more_linkedin',
              surface: 'more',
              section: 'Marketing',
              title: 'LinkedIn',
              subtitle: 'Connect, write, schedule and track LinkedIn posts',
              route: '/linkedin',
              icon: 'campaign',
              sortOrder: 37),
        if (user?.hasPermission('social.view') ?? false) ...[
          const MobileNavigationItem(
              code: 'more_instagram',
              surface: 'more',
              section: 'Marketing',
              title: 'Instagram',
              subtitle: 'Posts, Reels, messages and comments',
              route: '/instagram',
              icon: 'photo_camera',
              sortOrder: 38),
          const MobileNavigationItem(
              code: 'more_threads',
              surface: 'more',
              section: 'Marketing',
              title: 'Threads',
              subtitle: 'Write, schedule and track Threads posts',
              route: '/threads',
              icon: 'forum',
              sortOrder: 39),
          // The website's "Schedule Posts": Facebook Pages, Instagram and Threads together.
          const MobileNavigationItem(
              code: 'more_social',
              surface: 'more',
              section: 'Marketing',
              title: 'Facebook & Schedule Posts',
              subtitle: 'Facebook Pages with Instagram and Threads',
              route: '/social',
              icon: 'campaign',
              sortOrder: 40),
        ],
        const MobileNavigationItem(
            code: 'more_personal_details',
            surface: 'more',
            section: 'Account & Support',
            title: 'Personal Details',
            subtitle: 'Name, email and mobile number',
            route: '/more/personal-details',
            icon: 'person',
            sortOrder: 295),
        const MobileNavigationItem(
            code: 'more_security',
            surface: 'more',
            section: 'Account & Support',
            title: 'Account Security',
            subtitle: 'Password, sessions and two-factor auth',
            route: '/more/account-security',
            icon: 'lock'),
        const MobileNavigationItem(
            code: 'more_help',
            surface: 'more',
            section: 'Account & Support',
            title: 'Help & Support',
            subtitle: 'Book product training or open a ticket',
            route: '/support',
            icon: 'help'),
        const MobileNavigationItem(
            code: 'more_updates',
            surface: 'more',
            section: 'Account & Support',
            title: 'App Updates',
            subtitle: 'Check Google Play for the latest version',
            route: 'action:check_update',
            icon: 'system_update'),
      ];

  IconData _iconFor(String icon) => switch (icon) {
        'people' => Icons.people_outline_rounded,
        'person' => Icons.person_outline_rounded,
        'contacts' => Icons.contacts_outlined,
        'chat' => Icons.chat_bubble_outline_rounded,
        'auto_awesome' => Icons.auto_awesome_rounded,
        'storefront' => Icons.storefront_outlined,
        'location_city' => Icons.location_city_outlined,
        'badge' => Icons.badge_outlined,
        'security' => Icons.security_outlined,
        'stars' => Icons.stars_outlined,
        'credit_card' => Icons.credit_card_outlined,
        'campaign' => Icons.campaign_outlined,
        'insights' => Icons.insights_outlined,
        'photo_camera' => Icons.photo_camera_outlined,
        'forum' => Icons.forum_outlined,
        'notifications' => Icons.notifications_none_rounded,
        'lock' => Icons.lock_outline_rounded,
        'settings' => Icons.settings_outlined,
        'smart_toy' => Icons.smart_toy_outlined,
        'help' => Icons.help_outline_rounded,
        'system_update' => Icons.system_update_alt_rounded,
        _ => Icons.widgets_outlined,
      };

  Widget _buildMenuTile(
    BuildContext context, {
    required IconData icon,
    required String title,
    required String subtitle,
    Color? color,
    required VoidCallback onTap,
  }) {
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final itemColor = color ?? DhanodeColors.primary;

    return Padding(
      padding: const EdgeInsets.only(bottom: 8),
      child: DhanodeCard(
        onTap: onTap,
        padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
        child: Row(
          children: [
            Container(
              padding: const EdgeInsets.all(8),
              decoration: BoxDecoration(
                color: itemColor.withValues(alpha: 0.12),
                borderRadius: BorderRadius.circular(10),
              ),
              child: Icon(icon, color: itemColor, size: 20),
            ),
            const SizedBox(width: 14),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(title, style: DhanodeTypography.titleSmall(context)),
                  const SizedBox(height: 2),
                  Text(
                    subtitle,
                    style: DhanodeTypography.bodySmall(
                      context,
                      color: isDark
                          ? DhanodeColors.textMutedDark
                          : DhanodeColors.textMutedLight,
                    ),
                  ),
                ],
              ),
            ),
            Icon(
              Icons.arrow_forward_ios_rounded,
              size: 14,
              color: isDark
                  ? DhanodeColors.textMutedDark
                  : DhanodeColors.textMutedLight,
            ),
          ],
        ),
      ),
    );
  }
}
