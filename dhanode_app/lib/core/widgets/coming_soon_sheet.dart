import 'package:flutter/material.dart';

import '../theme/app_colors.dart';
import '../theme/app_typography.dart';

Future<void> showComingSoonSheet(
  BuildContext context, {
  required String feature,
}) {
  final isDark = Theme.of(context).brightness == Brightness.dark;

  return showModalBottomSheet<void>(
    context: context,
    useSafeArea: true,
    showDragHandle: true,
    isScrollControlled: true,
    backgroundColor:
        isDark ? DhanodeColors.darkSurface : DhanodeColors.lightSurface,
    shape: const RoundedRectangleBorder(
      borderRadius: BorderRadius.vertical(top: Radius.circular(28)),
    ),
    builder: (sheetContext) => Padding(
      padding: EdgeInsets.fromLTRB(
        24,
        8,
        24,
        24 + MediaQuery.viewPaddingOf(sheetContext).bottom,
      ),
      child: Column(
        mainAxisSize: MainAxisSize.min,
        children: [
          Container(
            width: 72,
            height: 72,
            decoration: BoxDecoration(
              gradient: const LinearGradient(
                begin: Alignment.topLeft,
                end: Alignment.bottomRight,
                colors: [Color(0xFF0D6EFD), Color(0xFF6D5DFB)],
              ),
              borderRadius: BorderRadius.circular(22),
              boxShadow: [
                BoxShadow(
                  color: DhanodeColors.primary.withValues(alpha: 0.24),
                  blurRadius: 22,
                  offset: const Offset(0, 10),
                ),
              ],
            ),
            child: const Icon(
              Icons.rocket_launch_rounded,
              color: Colors.white,
              size: 34,
            ),
          ),
          const SizedBox(height: 20),
          Text(
            'Coming soon',
            textAlign: TextAlign.center,
            style: DhanodeTypography.headlineMedium(sheetContext),
          ),
          const SizedBox(height: 8),
          Text(
            '$feature is being prepared for you. It will be available in an upcoming update.',
            textAlign: TextAlign.center,
            style: DhanodeTypography.bodyMedium(
              sheetContext,
              color: isDark
                  ? DhanodeColors.textMutedDark
                  : DhanodeColors.textMutedLight,
            ),
          ),
          const SizedBox(height: 24),
          SizedBox(
            width: double.infinity,
            child: FilledButton.icon(
              onPressed: () => Navigator.of(sheetContext).pop(),
              icon: const Icon(Icons.check_circle_outline_rounded),
              label: const Text('Got it'),
            ),
          ),
        ],
      ),
    ),
  );
}
