import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import '../theme/app_colors.dart';
import '../theme/app_typography.dart';
import '../tenant/tenant_notifier.dart';

class DhanodeAppBar extends ConsumerWidget implements PreferredSizeWidget {
  final String? title;
  final Widget? titleWidget;
  final bool showBusinessSwitcher;
  final bool showNotification;
  final bool showProfile;
  final List<Widget>? actions;
  final Widget? leading;

  const DhanodeAppBar({
    super.key,
    this.title,
    this.titleWidget,
    this.showBusinessSwitcher = true,
    this.showNotification = true,
    this.showProfile = true,
    this.actions,
    this.leading,
  });

  @override
  Size get preferredSize => const Size.fromHeight(60);

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final bool isDark = Theme.of(context).brightness == Brightness.dark;
    final tenantState = ref.watch(tenantProvider);
    final activeBizName = tenantState.activeBusiness?.name ?? 'AutoBlueTick';

    return AppBar(
      elevation: 0,
      backgroundColor: isDark ? DhanodeColors.darkBackground : DhanodeColors.lightBackground,
      scrolledUnderElevation: 0,
      leading: leading ??
          (Navigator.of(context).canPop()
              ? IconButton(
                  icon: const Icon(Icons.arrow_back_ios_new_rounded, size: 18),
                  onPressed: () => context.pop(),
                )
              : null),
      title: titleWidget ??
          (showBusinessSwitcher
              ? InkWell(
                  onTap: () => context.push('/business/switch'),
                  borderRadius: BorderRadius.circular(20),
                  child: Container(
                    padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
                    decoration: BoxDecoration(
                      color: isDark ? DhanodeColors.darkSurface : DhanodeColors.primaryLight,
                      borderRadius: BorderRadius.circular(20),
                      border: Border.all(
                        color: isDark ? DhanodeColors.darkBorder : DhanodeColors.primary.withOpacity(0.2),
                      ),
                    ),
                    child: Row(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        Container(
                          width: 8,
                          height: 8,
                          decoration: const BoxDecoration(
                            color: DhanodeColors.success,
                            shape: BoxShape.circle,
                          ),
                        ),
                        const SizedBox(width: 6),
                        ConstrainedBox(
                          constraints: const BoxConstraints(maxWidth: 130),
                          child: Text(
                            activeBizName,
                            style: DhanodeTypography.titleSmall(
                              context,
                              color: isDark ? DhanodeColors.textPrimaryDark : DhanodeColors.primary,
                            ),
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                          ),
                        ),
                        const SizedBox(width: 4),
                        Icon(
                          Icons.keyboard_arrow_down_rounded,
                          size: 18,
                          color: isDark ? DhanodeColors.textMutedDark : DhanodeColors.primary,
                        ),
                      ],
                    ),
                  ),
                )
              : Text(
                  title ?? 'Dhanode AI',
                  style: DhanodeTypography.headlineSmall(context),
                )),
      actions: [
        if (actions != null) ...actions!,
        if (showNotification)
          IconButton(
            icon: Stack(
              clipBehavior: Clip.none,
              children: [
                Icon(
                  Icons.notifications_outlined,
                  size: 22,
                  color: isDark ? DhanodeColors.textPrimaryDark : DhanodeColors.textPrimaryLight,
                ),
                Positioned(
                  top: -1,
                  right: -1,
                  child: Container(
                    width: 7,
                    height: 7,
                    decoration: const BoxDecoration(
                      color: DhanodeColors.error,
                      shape: BoxShape.circle,
                    ),
                  ),
                ),
              ],
            ),
            onPressed: () => context.push('/notifications'),
          ),
        if (showProfile)
          Padding(
            padding: const EdgeInsets.only(right: 12, left: 4),
            child: InkWell(
              onTap: () => context.push('/settings'),
              borderRadius: BorderRadius.circular(20),
              child: CircleAvatar(
                radius: 16,
                backgroundColor: DhanodeColors.primary.withOpacity(0.15),
                child: const Text(
                  'DN',
                  style: TextStyle(
                    fontSize: 12,
                    fontWeight: FontWeight.bold,
                    color: DhanodeColors.primary,
                  ),
                ),
              ),
            ),
          ),
      ],
    );
  }
}
