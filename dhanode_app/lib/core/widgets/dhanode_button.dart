import 'package:flutter/material.dart';
import '../theme/app_colors.dart';
import '../theme/app_typography.dart';

enum ButtonVariant { primary, secondary, outline, danger, ghost }

class DhanodeButton extends StatelessWidget {
  final String text;
  final VoidCallback? onPressed;
  final ButtonVariant variant;
  final bool isLoading;
  final Widget? icon;
  final double? width;
  final double height;
  final double borderRadius;

  const DhanodeButton({
    super.key,
    required this.text,
    this.onPressed,
    this.variant = ButtonVariant.primary,
    this.isLoading = false,
    this.icon,
    this.width,
    this.height = 50.0,
    this.borderRadius = 12.0,
  });

  @override
  Widget build(BuildContext context) {
    final bool isDark = Theme.of(context).brightness == Brightness.dark;

    Color backgroundColor;
    Color textColor;
    BorderSide borderSide = BorderSide.none;

    switch (variant) {
      case ButtonVariant.primary:
        backgroundColor = DhanodeColors.primary;
        textColor = Colors.white;
        break;
      case ButtonVariant.secondary:
        backgroundColor = isDark ? DhanodeColors.darkCard : DhanodeColors.primaryLight;
        textColor = isDark ? DhanodeColors.accentCyan : DhanodeColors.primary;
        break;
      case ButtonVariant.outline:
        backgroundColor = Colors.transparent;
        textColor = isDark ? DhanodeColors.textPrimaryDark : DhanodeColors.textPrimaryLight;
        borderSide = BorderSide(
          color: isDark ? DhanodeColors.darkBorder : DhanodeColors.lightBorder,
          width: 1.5,
        );
        break;
      case ButtonVariant.danger:
        backgroundColor = DhanodeColors.error;
        textColor = Colors.white;
        break;
      case ButtonVariant.ghost:
        backgroundColor = Colors.transparent;
        textColor = DhanodeColors.primary;
        break;
    }

    final bool isDisabled = onPressed == null || isLoading;

    return SizedBox(
      width: width ?? double.infinity,
      height: height,
      child: Material(
        color: isDisabled ? (isDark ? Colors.white12 : Colors.black12) : backgroundColor,
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.circular(borderRadius),
          side: isDisabled ? BorderSide.none : borderSide,
        ),
        child: InkWell(
          onTap: isDisabled ? null : onPressed,
          borderRadius: BorderRadius.circular(borderRadius),
          child: Center(
            child: isLoading
                ? SizedBox(
                    width: 22,
                    height: 22,
                    child: CircularProgressIndicator(
                      strokeWidth: 2.5,
                      valueColor: AlwaysStoppedAnimation<Color>(
                        variant == ButtonVariant.outline || variant == ButtonVariant.ghost
                            ? DhanodeColors.primary
                            : Colors.white,
                      ),
                    ),
                  )
                : Row(
                    mainAxisSize: MainAxisSize.min,
                    mainAxisAlignment: MainAxisAlignment.center,
                    children: [
                      if (icon != null) ...[
                        icon!,
                        const SizedBox(width: 8),
                      ],
                      Text(
                        text,
                        style: DhanodeTypography.labelLarge(context, color: textColor).copyWith(
                          color: isDisabled
                              ? (isDark ? Colors.white38 : Colors.black38)
                              : textColor,
                        ),
                      ),
                    ],
                  ),
          ),
        ),
      ),
    );
  }
}
