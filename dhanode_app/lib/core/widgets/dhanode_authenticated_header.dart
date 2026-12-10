import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../tenant/tenant_notifier.dart';
import '../../features/ai_studio/data/image_generation_repository.dart';
import 'dhanode_logo.dart';

class DhanodeAuthenticatedHeader extends ConsumerStatefulWidget
    implements PreferredSizeWidget {
  const DhanodeAuthenticatedHeader({
    super.key,
    required this.title,
    this.subtitle,
    this.showScopeFilters = false,
    this.actions = const [],
    this.onScopeChanged,
    this.showBack = true,
  });

  final String title;
  final String? subtitle;
  final bool showScopeFilters;
  final List<Widget> actions;
  final VoidCallback? onScopeChanged;
  final bool showBack;

  @override
  Size get preferredSize => Size.fromHeight(
      (showScopeFilters ? 158 : 104) + (subtitle == null ? 0 : 10));

  @override
  ConsumerState<DhanodeAuthenticatedHeader> createState() =>
      _DhanodeAuthenticatedHeaderState();
}

class _DhanodeAuthenticatedHeaderState
    extends ConsumerState<DhanodeAuthenticatedHeader> {
  final _repository = ImageGenerationRepository();
  String _credits = '--';
  bool _loading = false;

  @override
  void initState() {
    super.initState();
    Future.microtask(_bootstrap);
  }

  Future<void> _bootstrap() async {
    if (_loading) return;
    _loading = true;
    try {
      var tenant = ref.read(tenantProvider);
      if (tenant.availableBusinesses.isEmpty) {
        await ref.read(tenantProvider.notifier).fetchBusinesses();
        tenant = ref.read(tenantProvider);
      }
      final business = tenant.activeBusiness ??
          (tenant.availableBusinesses.isEmpty
              ? null
              : tenant.availableBusinesses.first);
      if (business == null) return;
      if (tenant.activeBusiness?.id != business.id) {
        await ref.read(tenantProvider.notifier).selectBusiness(business);
      }
      final config = await _repository.configuration(business.id);
      if (mounted) {
        setState(() => _credits = '${config['wallet_balance'] ?? '--'}');
      }
    } catch (_) {
      // Header remains usable when wallet loading is temporarily unavailable.
    } finally {
      _loading = false;
    }
  }

  Future<void> _businessChanged(String? id) async {
    if (id == null) return;
    final tenant = ref.read(tenantProvider);
    final business =
        tenant.availableBusinesses.where((b) => b.id == id).firstOrNull;
    if (business == null) return;
    await ref.read(tenantProvider.notifier).selectBusiness(business);
    widget.onScopeChanged?.call();
    await _bootstrap();
  }

  Future<void> _branchChanged(String? id) async {
    final tenant = ref.read(tenantProvider);
    if (id == null) {
      await ref.read(tenantProvider.notifier).clearBranchSelection();
    } else {
      final branch =
          tenant.availableBranches.where((b) => b.id == id).firstOrNull;
      if (branch != null) {
        await ref.read(tenantProvider.notifier).selectBranch(branch);
      }
    }
    widget.onScopeChanged?.call();
    if (mounted) setState(() {});
  }

  @override
  Widget build(BuildContext context) {
    final tenant = ref.watch(tenantProvider);
    final businesses = tenant.availableBusinesses;
    final branches = tenant.availableBranches.where((b) => b.isActive).toList();
    return Container(
      padding: const EdgeInsets.fromLTRB(8, 6, 12, 8),
      decoration: const BoxDecoration(
        gradient: LinearGradient(
          colors: [Color(0xFF041633), Color(0xFF0A2B5E)],
          begin: Alignment.topCenter,
          end: Alignment.bottomCenter,
        ),
      ),
      child: SafeArea(
        bottom: false,
        child: Column(children: [
          Row(children: [
            if (widget.showBack)
              IconButton(
                icon: const Icon(Icons.arrow_back_ios_new_rounded,
                    color: Colors.white, size: 20),
                onPressed: () {
                  if (context.canPop()) {
                    context.pop();
                  } else {
                    context.go('/dashboard');
                  }
                },
              ),
            const Expanded(
              child: Align(
                alignment: Alignment.centerLeft,
                child: FittedBox(
                  fit: BoxFit.scaleDown,
                  child: DhanodeHeaderLogo(isLightOnDark: true, iconSize: 27),
                ),
              ),
            ),
            const SizedBox(width: 8),
            Container(
              padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 6),
              decoration: BoxDecoration(
                  color: const Color(0xFF0D6EFD),
                  borderRadius: BorderRadius.circular(18)),
              child: Row(children: [
                const Icon(Icons.toll_rounded, color: Colors.white, size: 15),
                const SizedBox(width: 4),
                Text(_credits,
                    style: const TextStyle(
                        color: Colors.white,
                        fontSize: 11,
                        fontWeight: FontWeight.w800)),
              ]),
            ),
            IconButton(
              onPressed: () => context.push('/notifications'),
              icon: const Icon(Icons.notifications_none_rounded,
                  color: Colors.white, size: 22),
            ),
          ]),
          SizedBox(
            height: widget.subtitle == null ? 34 : 44,
            child: Stack(alignment: Alignment.center, children: [
              Column(mainAxisSize: MainAxisSize.min, children: [
                Text(widget.title,
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                    style: const TextStyle(
                        color: Colors.white,
                        fontSize: 18,
                        fontWeight: FontWeight.w800)),
                if (widget.subtitle != null)
                  Text(widget.subtitle!,
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: const TextStyle(
                          color: Colors.white70,
                          fontSize: 10.5,
                          fontWeight: FontWeight.w500)),
              ]),
              if (widget.actions.isNotEmpty)
                Align(
                    alignment: Alignment.centerRight,
                    child: Row(
                        mainAxisSize: MainAxisSize.min,
                        children: widget.actions)),
            ]),
          ),
          if (widget.showScopeFilters) ...[
            const SizedBox(height: 8),
            Row(children: [
              Expanded(
                child: DhanodeHeaderDropdown<String>(
                  value:
                      businesses.any((b) => b.id == tenant.activeBusiness?.id)
                          ? tenant.activeBusiness?.id
                          : null,
                  icon: Icons.business_rounded,
                  hint: 'Select business',
                  items: businesses
                      .map((b) => DropdownMenuItem<String>(
                            value: b.id,
                            child:
                                Text(b.name, overflow: TextOverflow.ellipsis),
                          ))
                      .toList(),
                  onChanged: _businessChanged,
                ),
              ),
              const SizedBox(width: 8),
              Expanded(
                child: DhanodeHeaderDropdown<String>(
                  value: branches.any((b) => b.id == tenant.activeBranch?.id)
                      ? tenant.activeBranch?.id
                      : null,
                  icon: Icons.account_tree_outlined,
                  hint: 'All branches',
                  items: [
                    const DropdownMenuItem<String>(
                        value: null, child: Text('All branches')),
                    ...branches.map((b) => DropdownMenuItem<String>(
                          value: b.id,
                          child: Text(b.name, overflow: TextOverflow.ellipsis),
                        )),
                  ],
                  onChanged:
                      tenant.activeBusiness == null ? null : _branchChanged,
                ),
              ),
            ]),
          ],
        ]),
      ),
    );
  }
}
