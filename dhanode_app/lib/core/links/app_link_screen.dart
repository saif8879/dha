import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../tenant/tenant_notifier.dart';
import 'app_link_service.dart';

/// Opens an "open in app" link once the person is signed in: switches to the business the
/// link was made for (only when they belong to it), then shows the destination screen.
class AppLinkScreen extends ConsumerStatefulWidget {
  final Uri? link;
  const AppLinkScreen({super.key, required this.link});

  @override
  ConsumerState<AppLinkScreen> createState() => _AppLinkScreenState();
}

class _AppLinkScreenState extends ConsumerState<AppLinkScreen> {
  @override
  void initState() {
    super.initState();
    Future.microtask(_open);
  }

  Future<void> _open() async {
    final target = AppLinkTarget.parse(widget.link);
    if (target == null) {
      if (mounted) context.go('/dashboard');
      return;
    }
    String? notice = target.notice;
    final business = target.business;
    if (business != null &&
        ref.read(tenantProvider).activeBusiness?.id != business) {
      try {
        if (ref.read(tenantProvider).availableBusinesses.isEmpty) {
          await ref.read(tenantProvider.notifier).fetchBusinesses();
        }
        final match = ref
            .read(tenantProvider)
            .availableBusinesses
            .where((b) => b.id == business)
            .firstOrNull;
        if (match != null) {
          await ref.read(tenantProvider.notifier).selectBusiness(match);
        } else {
          notice =
              'This link was for a business you cannot open with this account. Showing your current business.';
        }
      } catch (_) {
        // Offline: keep the current business; the screen shows its own error and retries.
      }
    }
    if (!mounted) return;
    if (notice != null) {
      ScaffoldMessenger.of(context)
        ..hideCurrentSnackBar()
        ..showSnackBar(SnackBar(content: Text(notice)));
    }
    context.go(target.location);
  }

  @override
  Widget build(BuildContext context) =>
      const Scaffold(body: Center(child: CircularProgressIndicator()));
}
