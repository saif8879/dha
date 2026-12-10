import 'package:flutter/material.dart';
import '../theme/app_colors.dart';
import '../theme/app_typography.dart';

enum BadgeType { success, warning, error, info, primary, neutral }

class DhanodeBadge extends StatelessWidget {
  final String text;
  final BadgeType type;
  final Widget? icon;
  final bool isSmall;

  const DhanodeBadge({
    super.key,
    required this.text,
    this.type = BadgeType.neutral,
    this.icon,
    this.isSmall = false,
  });

  @override
  Widget build(BuildContext context) {
    final bool isDark = Theme.of(context).brightness == Brightness.dark;

    Color bg;
    Color fg;

    switch (type) {
      case BadgeType.success:
        bg = isDark ? const Color(0xFF0F392B) : DhanodeColors.successLight;
        fg = DhanodeColors.success;
        break;
      case BadgeType.warning:
        bg = isDark ? const Color(0xFF3E2D12) : DhanodeColors.warningLight;
        fg = DhanodeColors.warning;
        break;
      case BadgeType.error:
        bg = isDark ? const Color(0xFF3F1D1D) : DhanodeColors.errorLight;
        fg = DhanodeColors.error;
        break;
      case BadgeType.info:
        bg = isDark ? const Color(0xFF132A4C) : DhanodeColors.infoLight;
        fg = DhanodeColors.info;
        break;
      case BadgeType.primary:
        bg = isDark ? const Color(0xFF152A5E) : DhanodeColors.primaryLight;
        fg = DhanodeColors.primary;
        break;
      case BadgeType.neutral:
        bg = isDark ? DhanodeColors.darkSurface : const Color(0xFFF1F5F9);
        fg = isDark ? DhanodeColors.textSecondaryDark : DhanodeColors.textSecondaryLight;
        break;
    }

    return Container(
      padding: EdgeInsets.symmetric(
        horizontal: isSmall ? 8 : 10,
        vertical: isSmall ? 2 : 4,
      ),
      decoration: BoxDecoration(
        color: bg,
        borderRadius: BorderRadius.circular(20),
      ),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          if (icon != null) ...[
            icon!,
            const SizedBox(width: 4),
          ],
          Text(
            text,
            style: DhanodeTypography.labelSmall(context, color: fg).copyWith(
              fontWeight: FontWeight.w600,
              fontSize: isSmall ? 10 : 11,
            ),
          ),
        ],
      ),
    );
  }
}
