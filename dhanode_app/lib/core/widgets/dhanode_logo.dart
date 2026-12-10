import 'package:flutter/material.dart';
import '../theme/app_typography.dart';

class DhanodeLogoWidget extends StatelessWidget {
  final double size;
  final bool showTagline;
  final bool isDark;
  final Color? textColor;

  const DhanodeLogoWidget({
    super.key,
    this.size = 56.0,
    this.showTagline = true,
    this.isDark = false,
    this.textColor,
  });

  @override
  Widget build(BuildContext context) {
    final titleColor =
        textColor ?? (isDark ? Colors.white : const Color(0xFF0A1435));
    final subColor = textColor != null
        ? textColor!.withValues(alpha: 0.7)
        : (isDark ? const Color(0xFF94A3B8) : const Color(0xFF0A1435));

    return Column(
      mainAxisSize: MainAxisSize.min,
      crossAxisAlignment: CrossAxisAlignment.center,
      children: [
        // Real Dhanode logo PNG asset
        Image.asset(
          'assets/images/dhanode_logo.png',
          width: size,
          height: size,
          fit: BoxFit.contain,
        ),
        const SizedBox(height: 6),
        Text(
          'Dhanode',
          style: DhanodeTypography.headlineLarge(context).copyWith(
            color: titleColor,
            fontWeight: FontWeight.w800,
            letterSpacing: -0.6,
            fontSize: (size * 0.48).clamp(20.0, 38.0),
          ),
        ),
        if (showTagline) ...[
          const SizedBox(height: 2),
          Text(
            'Click. Connect. Continue.',
            style: DhanodeTypography.labelSmall(context).copyWith(
              color: subColor,
              fontWeight: FontWeight.w600,
              fontSize: (size * 0.18).clamp(10.0, 14.0),
              letterSpacing: 0.2,
            ),
          ),
        ],
      ],
    );
  }
}

/// Unified header for all onboarding and auth screens featuring:
/// [Back Button] on the left, [Centered Dhanode Logo + Tagline] in the middle.
class DhanodeAuthHeader extends StatelessWidget {
  final VoidCallback? onBack;
  final bool showBackButton;
  final double logoSize;

  const DhanodeAuthHeader({
    super.key,
    this.onBack,
    this.showBackButton = true,
    this.logoSize = 50.0,
  });

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.only(top: 8.0, bottom: 12.0),
      child: Stack(
        alignment: Alignment.center,
        children: [
          if (showBackButton)
            Align(
              alignment: Alignment.centerLeft,
              child: GestureDetector(
                onTap: onBack ?? () => Navigator.of(context).maybePop(),
                child: Container(
                  width: 42,
                  height: 42,
                  decoration: BoxDecoration(
                    color: Colors.white,
                    borderRadius: BorderRadius.circular(12),
                    border: Border.all(
                      color: const Color(0xFFE2E8F0),
                      width: 1,
                    ),
                    boxShadow: [
                      BoxShadow(
                        color: Colors.black.withValues(alpha: 0.03),
                        blurRadius: 4,
                        offset: const Offset(0, 2),
                      ),
                    ],
                  ),
                  child: const Center(
                    child: Icon(
                      Icons.arrow_back_rounded,
                      size: 20,
                      color: Color(0xFF0A1435),
                    ),
                  ),
                ),
              ),
            ),
          DhanodeLogoWidget(
            size: logoSize,
            showTagline: true,
          ),
        ],
      ),
    );
  }
}


class DhanodeHeaderLogo extends StatelessWidget {
  final bool isDark;
  final double iconSize;
  final bool isLightOnDark;

  const DhanodeHeaderLogo({
    super.key,
    this.isDark = false,
    this.iconSize = 28,
    this.isLightOnDark = true,
  });

  @override
  Widget build(BuildContext context) {
    return Row(
      mainAxisSize: MainAxisSize.min,
      crossAxisAlignment: CrossAxisAlignment.center,
      children: [
        Image.asset(
          'assets/images/dhanode_logo.png',
          width: iconSize,
          height: iconSize,
          fit: BoxFit.contain,
          errorBuilder: (_, __, ___) => Container(
            width: iconSize,
            height: iconSize,
            decoration: BoxDecoration(
              color: const Color(0xFF0D6EFD),
              borderRadius: BorderRadius.circular(8),
            ),
            child:
                const Icon(Icons.send_rounded, color: Colors.white, size: 16),
          ),
        ),
        const SizedBox(width: 8),
        Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          mainAxisSize: MainAxisSize.min,
          children: [
            Text(
              'Dhanode',
              style: TextStyle(
                color: isLightOnDark
                    ? Colors.white
                    : (isDark ? Colors.white : const Color(0xFF0F172A)),
                fontWeight: FontWeight.w800,
                fontSize: 16,
                letterSpacing: -0.4,
              ),
            ),
            Text(
              'Click. Connect. Continue.',
              style: TextStyle(
                color: isLightOnDark
                    ? const Color(0xFF94A3B8)
                    : (isDark
                        ? const Color(0xFF94A3B8)
                        : const Color(0xFF64748B)),
                fontWeight: FontWeight.w500,
                fontSize: 8.5,
                letterSpacing: 0.1,
              ),
            ),
          ],
        ),
      ],
    );
  }
}

class DhanodeHeaderDropdown<T> extends StatelessWidget {
  const DhanodeHeaderDropdown({
    super.key,
    required this.value,
    required this.icon,
    required this.hint,
    required this.items,
    required this.onChanged,
    this.iconColor = Colors.white70,
  });

  final T? value;
  final IconData icon;
  final String hint;
  final List<DropdownMenuItem<T>> items;
  final ValueChanged<T?>? onChanged;
  final Color iconColor;

  @override
  Widget build(BuildContext context) => Container(
        height: 44,
        padding: const EdgeInsets.symmetric(horizontal: 10),
        decoration: BoxDecoration(
          color: const Color(0xFF0F326A),
          borderRadius: BorderRadius.circular(10),
          border: Border.all(color: const Color(0xFF1E4C9A)),
        ),
        child: Row(children: [
          Icon(icon, color: iconColor, size: 15),
          const SizedBox(width: 7),
          Expanded(
            child: DropdownButtonHideUnderline(
              child: DropdownButton<T>(
                value: value,
                hint: Text(hint,
                    overflow: TextOverflow.ellipsis,
                    style: const TextStyle(
                        color: Colors.white,
                        fontSize: 11,
                        fontWeight: FontWeight.w600)),
                selectedItemBuilder: (context) => items
                    .map((item) => Align(
                          alignment: Alignment.centerLeft,
                          child: DefaultTextStyle(
                            style: const TextStyle(
                                color: Colors.white,
                                fontSize: 11,
                                fontWeight: FontWeight.w600),
                            child: item.child,
                          ),
                        ))
                    .toList(),
                isExpanded: true,
                dropdownColor: const Color(0xFF0F326A),
                icon: const Icon(Icons.keyboard_arrow_down_rounded,
                    color: Colors.white70, size: 17),
                style: const TextStyle(
                    color: Colors.white,
                    fontSize: 11,
                    fontWeight: FontWeight.w600),
                items: items,
                onChanged: onChanged,
              ),
            ),
          ),
        ]),
      );
}
