import 'package:flutter/material.dart';
import '../theme/app_colors.dart';
import '../theme/app_typography.dart';
import 'dhanode_card.dart';

class DhanodeStatCard extends StatelessWidget {
  final String title;
  final String value;
  final String? subtitle;
  final IconData icon;
  final Color? iconColor;
  final Color? iconBgColor;
  final String? trendText;
  final bool isPositiveTrend;
  final VoidCallback? onTap;

  const DhanodeStatCard({
    super.key,
    required this.title,
    required this.value,
    this.subtitle,
    required this.icon,
    this.iconColor,
    this.iconBgColor,
    this.trendText,
    this.isPositiveTrend = true,
    this.onTap,
  });

  @override
  Widget build(BuildContext context) {
    final bool isDark = Theme.of(context).brightness == Brightness.dark;
    final primaryIColor = iconColor ?? DhanodeColors.primary;
    final primaryIBg = iconBgColor ?? (isDark ? DhanodeColors.primary.withOpacity(0.15) : DhanodeColors.primaryLight);

    return DhanodeCard(
      onTap: onTap,
      padding: const EdgeInsets.all(14),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        mainAxisAlignment: MainAxisAlignment.spaceBetween,
        children: [
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Container(
                padding: const EdgeInsets.all(8),
                decoration: BoxDecoration(
                  color: primaryIBg,
                  borderRadius: BorderRadius.circular(10),
                ),
                child: Icon(icon, color: primaryIColor, size: 20),
              ),
              if (trendText != null)
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
                  decoration: BoxDecoration(
                    color: isPositiveTrend
                        ? (isDark ? const Color(0xFF0F392B) : DhanodeColors.successLight)
                        : (isDark ? const Color(0xFF3F1D1D) : DhanodeColors.errorLight),
                    borderRadius: BorderRadius.circular(6),
                  ),
                  child: Row(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      Icon(
                        isPositiveTrend ? Icons.arrow_upward_rounded : Icons.arrow_downward_rounded,
                        size: 11,
                        color: isPositiveTrend ? DhanodeColors.success : DhanodeColors.error,
                      ),
                      const SizedBox(width: 2),
                      Text(
                        trendText!,
                        style: TextStyle(
                          fontSize: 10,
                          fontWeight: FontWeight.bold,
                          color: isPositiveTrend ? DhanodeColors.success : DhanodeColors.error,
                        ),
                      ),
                    ],
                  ),
                ),
            ],
          ),
          const SizedBox(height: 12),
          Text(
            value,
            style: DhanodeTypography.displaySmall(context),
          ),
          const SizedBox(height: 2),
          Text(
            title,
            style: DhanodeTypography.bodySmall(context),
            maxLines: 1,
            overflow: TextOverflow.ellipsis,
          ),
          if (subtitle != null) ...[
            const SizedBox(height: 2),
            Text(
              subtitle!,
              style: DhanodeTypography.labelSmall(
                context,
                color: isDark ? DhanodeColors.textMutedDark : DhanodeColors.textMutedLight,
              ),
            ),
          ],
        ],
      ),
    );
  }
}
