import 'package:flutter/material.dart';

enum OverlayFeedbackType { info, success, error }

class OverlayFeedbackBanner extends StatelessWidget {
  const OverlayFeedbackBanner({
    super.key,
    required this.message,
    this.type = OverlayFeedbackType.info,
  });

  final String message;
  final OverlayFeedbackType type;

  @override
  Widget build(BuildContext context) {
    final (background, foreground, icon) = switch (type) {
      OverlayFeedbackType.success => (
          const Color(0xFFDCFCE7),
          const Color(0xFF166534),
          Icons.check_circle_rounded,
        ),
      OverlayFeedbackType.error => (
          const Color(0xFFFEE2E2),
          const Color(0xFFB91C1C),
          Icons.error_rounded,
        ),
      OverlayFeedbackType.info => (
          const Color(0xFFDBEAFE),
          const Color(0xFF1D4ED8),
          Icons.info_rounded,
        ),
    };

    return Material(
      color: background,
      elevation: 10,
      shadowColor: Colors.black45,
      borderRadius: BorderRadius.circular(14),
      child: Padding(
        padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
        child: Row(children: [
          Icon(icon, color: foreground, size: 22),
          const SizedBox(width: 10),
          Expanded(
            child: Text(
              message,
              style: TextStyle(
                color: foreground,
                fontWeight: FontWeight.w700,
                height: 1.25,
              ),
            ),
          ),
        ]),
      ),
    );
  }
}
