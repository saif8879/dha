import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../auth/auth_notifier.dart';
import '../network/api_client.dart';
import '../tenant/tenant_notifier.dart';

class MobileNavigationItem {
  const MobileNavigationItem({
    required this.code,
    required this.surface,
    required this.title,
    required this.route,
    required this.icon,
    this.section,
    this.subtitle,
    this.sortOrder = 100,
  });

  final String code;
  final String surface;
  final String? section;
  final String title;
  final String? subtitle;
  final String route;
  final String icon;
  final int sortOrder;

  factory MobileNavigationItem.fromJson(Map<String, dynamic> json) =>
      MobileNavigationItem(
        code: json['code']?.toString() ?? '',
        surface: json['surface']?.toString() ?? 'more',
        section: json['section']?.toString(),
        title: json['title']?.toString() ?? 'Option',
        subtitle: json['subtitle']?.toString(),
        route: json['route']?.toString() ?? '/more',
        icon: json['icon']?.toString() ?? 'widgets',
        sortOrder: (json['sort_order'] as num?)?.toInt() ?? 100,
      );
}

class MobileNavigationManifest {
  const MobileNavigationManifest({
    required this.items,
    required this.employeeScope,
    this.role,
  });

  final List<MobileNavigationItem> items;
  final bool employeeScope;
  final String? role;

  List<MobileNavigationItem> forSurface(String surface) =>
      items.where((item) => item.surface == surface).toList()
        ..sort((a, b) => a.sortOrder.compareTo(b.sortOrder));

  factory MobileNavigationManifest.fromJson(Map<String, dynamic> json) =>
      MobileNavigationManifest(
        items: (json['items'] as List? ?? const [])
            .whereType<Map>()
            .map((item) =>
                MobileNavigationItem.fromJson(Map<String, dynamic>.from(item)))
            .where((item) => item.code.isNotEmpty)
            .toList(),
        employeeScope: json['employee_scope'] == true,
        role: json['role']?.toString(),
      );
}

final mobileNavigationProvider =
    FutureProvider.autoDispose<MobileNavigationManifest>((ref) async {
  ref.watch(authProvider.select((state) => state.user?.permissions));
  ref.watch(tenantProvider.select((state) => state.activeBusiness?.id));
  final response = await ApiClient().get<MobileNavigationManifest>(
    '/me/navigation',
    fromJson: (json) => MobileNavigationManifest.fromJson(
      Map<String, dynamic>.from(json as Map),
    ),
  );
  return response.data ??
      const MobileNavigationManifest(items: [], employeeScope: false);
});
