import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import '../../../../core/auth/auth_notifier.dart';
import '../../../../core/models/user_model.dart';
import '../../../../core/navigation/mobile_navigation.dart';

import '../../../../core/network/api_client.dart';
import '../../../../core/tenant/tenant_notifier.dart';

final inboxUnreadCountProvider = StreamProvider.autoDispose<int>((ref) async* {
  final tenant = ref.watch(tenantProvider);
  final business = tenant.activeBusiness;
  if (business == null) {
    yield 0;
    return;
  }

  final api = ApiClient();
  while (true) {
    try {
      final response = await api.get<Map<String, dynamic>>(
        '/businesses/${business.id}/conversations-unread-count',
        queryParameters: {
          if (tenant.activeBranch != null) 'branch_id': tenant.activeBranch!.id,
        },
        fromJson: (json) => Map<String, dynamic>.from(json as Map),
      );
      yield (response.data?['unread_count'] as num?)?.toInt() ?? 0;
    } catch (_) {
      yield 0;
    }
    await Future<void>.delayed(const Duration(seconds: 10));
  }
});

@visibleForTesting
bool shouldResetNavigationBranch(int index) => index == 4;

class MainShellScreen extends ConsumerWidget {
  final StatefulNavigationShell navigationShell;

  const MainShellScreen({super.key, required this.navigationShell});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final bool isDark = Theme.of(context).brightness == Brightness.dark;
    final currentIndex = navigationShell.currentIndex;
    final inboxUnreadCount = ref.watch(inboxUnreadCountProvider).maybeWhen(
          data: (count) => count,
          orElse: () => 0,
        );
    final user = ref.watch(authProvider).user;
    final navigation = ref.watch(mobileNavigationProvider);
    final items = navigation.maybeWhen(
      data: (manifest) {
        final loaded = manifest
            .forSurface('bottom')
            .where((item) => _branchFor(item.route) != null)
            .take(5)
            .toList();
        return loaded.isEmpty ? _fallbackItems(user) : loaded;
      },
      orElse: () => _fallbackItems(user),
    );

    return Scaffold(
      body: navigationShell,
      bottomNavigationBar: Container(
        decoration: BoxDecoration(
          color: isDark ? const Color(0xFF0D1527) : Colors.white,
          border: Border(
            top: BorderSide(
              color: isDark ? const Color(0xFF1E293B) : const Color(0xFFE2E8F0),
              width: 1,
            ),
          ),
          boxShadow: [
            BoxShadow(
              color: Colors.black.withValues(alpha: 0.06),
              blurRadius: 12,
              offset: const Offset(0, -3),
            ),
          ],
        ),
        child: SafeArea(
          child: SizedBox(
            height: 64,
            child: Row(
              mainAxisAlignment: MainAxisAlignment.spaceAround,
              crossAxisAlignment: CrossAxisAlignment.center,
              children: items.map((item) {
                final index = _branchFor(item.route)!;
                if (item.code == 'bottom_ai') {
                  return _buildCenterAiButton(
                    context,
                    label: item.title,
                    isSelected: currentIndex == index,
                    isDark: isDark,
                  );
                }
                return _buildNavItem(
                  context,
                  index: index,
                  icon: _iconFor(item.icon, false),
                  activeIcon: _iconFor(item.icon, true),
                  label: item.title,
                  badgeCount:
                      item.code == 'bottom_inbox' ? inboxUnreadCount : null,
                  isSelected: currentIndex == index,
                  isDark: isDark,
                );
              }).toList(),
            ),
          ),
        ),
      ),
    );
  }

  Widget _buildCenterAiButton(
    BuildContext context, {
    required String label,
    required bool isSelected,
    required bool isDark,
  }) {
    return InkWell(
      onTap: () => _openBranch(3),
      borderRadius: BorderRadius.circular(24),
      child: Column(
        mainAxisSize: MainAxisSize.min,
        children: [
          Container(
            width: 44,
            height: 44,
            decoration: BoxDecoration(
              gradient: const LinearGradient(
                colors: [Color(0xFF0D6EFD), Color(0xFF0052CC)],
                begin: Alignment.topLeft,
                end: Alignment.bottomRight,
              ),
              shape: BoxShape.circle,
              boxShadow: [
                BoxShadow(
                  color: const Color(0xFF0D6EFD).withValues(alpha: 0.4),
                  blurRadius: 10,
                  offset: const Offset(0, 3),
                ),
              ],
            ),
            child: const Icon(
              Icons.auto_awesome,
              color: Colors.white,
              size: 22,
            ),
          ),
          const SizedBox(height: 2),
          Text(
            label,
            style: TextStyle(
              fontSize: 10,
              fontWeight: FontWeight.w700,
              color: isSelected
                  ? const Color(0xFF0D6EFD)
                  : (isDark ? Colors.white70 : const Color(0xFF475569)),
            ),
          ),
        ],
      ),
    );
  }

  int? _branchFor(String route) => switch (route) {
        '/dashboard' => 0,
        '/leads' => 1,
        '/whatsapp' => 2,
        '/ai-studio' => 3,
        '/more' => 4,
        _ => null,
      };

  IconData _iconFor(String key, bool active) => switch (key) {
        'home' => active ? Icons.home_rounded : Icons.home_outlined,
        'people' =>
          active ? Icons.people_rounded : Icons.people_outline_rounded,
        'chat' => active
            ? Icons.chat_bubble_rounded
            : Icons.chat_bubble_outline_rounded,
        'auto_awesome' => Icons.auto_awesome,
        'grid' => active ? Icons.grid_view_rounded : Icons.grid_view_outlined,
        _ => active ? Icons.widgets_rounded : Icons.widgets_outlined,
      };

  List<MobileNavigationItem> _fallbackItems(UserModel? user) {
    final items = <MobileNavigationItem>[
      const MobileNavigationItem(
          code: 'bottom_home',
          surface: 'bottom',
          title: 'Home',
          route: '/dashboard',
          icon: 'home',
          sortOrder: 10),
      if (user?.hasPermission('leads.view') ?? false)
        const MobileNavigationItem(
            code: 'bottom_leads',
            surface: 'bottom',
            title: 'My Leads',
            route: '/leads',
            icon: 'people',
            sortOrder: 20),
      if (user?.hasAnyPermission([
            'ai_training.view',
            'images.view',
            'videos.view',
            'content.view'
          ]) ??
          false)
        const MobileNavigationItem(
            code: 'bottom_ai',
            surface: 'bottom',
            title: 'AI',
            route: '/ai-studio',
            icon: 'auto_awesome',
            sortOrder: 30),
      if (user?.hasPermission('whatsapp.view') ?? false)
        const MobileNavigationItem(
            code: 'bottom_inbox',
            surface: 'bottom',
            title: 'Inbox',
            route: '/whatsapp',
            icon: 'chat',
            sortOrder: 40),
      const MobileNavigationItem(
          code: 'bottom_more',
          surface: 'bottom',
          title: 'More',
          route: '/more',
          icon: 'grid',
          sortOrder: 50),
    ];
    return items;
  }

  Widget _buildNavItem(
    BuildContext context, {
    required int index,
    required IconData icon,
    required IconData activeIcon,
    required String label,
    required bool isSelected,
    required bool isDark,
    int? badgeCount,
  }) {
    final activeColor = const Color(0xFF0D6EFD);
    final inactiveColor =
        isDark ? const Color(0xFF94A3B8) : const Color(0xFF64748B);

    return InkWell(
      onTap: () => _openBranch(index),
      borderRadius: BorderRadius.circular(12),
      child: Padding(
        padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Stack(
              clipBehavior: Clip.none,
              children: [
                Icon(
                  isSelected ? activeIcon : icon,
                  size: 22,
                  color: isSelected ? activeColor : inactiveColor,
                ),
                if (badgeCount != null && badgeCount > 0)
                  Positioned(
                    top: -4,
                    right: -8,
                    child: Container(
                      padding: const EdgeInsets.symmetric(
                          horizontal: 4, vertical: 1),
                      decoration: BoxDecoration(
                        color: activeColor,
                        borderRadius: BorderRadius.circular(10),
                      ),
                      constraints:
                          const BoxConstraints(minWidth: 14, minHeight: 14),
                      child: Text(
                        badgeCount.toString(),
                        style: const TextStyle(
                          color: Colors.white,
                          fontSize: 9,
                          fontWeight: FontWeight.bold,
                        ),
                        textAlign: TextAlign.center,
                      ),
                    ),
                  ),
              ],
            ),
            const SizedBox(height: 3),
            Text(
              label,
              style: TextStyle(
                fontSize: 10,
                fontWeight: isSelected ? FontWeight.w700 : FontWeight.w500,
                color: isSelected ? activeColor : inactiveColor,
              ),
            ),
          ],
        ),
      ),
    );
  }

  void _openBranch(int index) {
    navigationShell.goBranch(
      index,
      initialLocation: shouldResetNavigationBranch(index),
    );
  }
}
