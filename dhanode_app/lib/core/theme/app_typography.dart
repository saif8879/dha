import 'package:flutter/material.dart';
import 'app_colors.dart';

class DhanodeTypography {
  // Display Styles
  static TextStyle displayLarge(BuildContext context, {Color? color}) =>
      TextStyle(
        fontFamily: 'Nunito',
        fontSize: 32,
        fontWeight: FontWeight.w800,
        letterSpacing: -0.8,
        color: color ?? _defaultTextColor(context),
      );

  static TextStyle displayMedium(BuildContext context, {Color? color}) =>
      TextStyle(
        fontFamily: 'Nunito',
        fontSize: 28,
        fontWeight: FontWeight.w700,
        letterSpacing: -0.5,
        color: color ?? _defaultTextColor(context),
      );

  static TextStyle displaySmall(BuildContext context, {Color? color}) =>
      TextStyle(
        fontFamily: 'Nunito',
        fontSize: 24,
        fontWeight: FontWeight.w700,
        letterSpacing: -0.3,
        color: color ?? _defaultTextColor(context),
      );

  // Headline Styles
  static TextStyle headlineLarge(BuildContext context, {Color? color}) =>
      TextStyle(
        fontFamily: 'Nunito',
        fontSize: 20,
        fontWeight: FontWeight.w700,
        letterSpacing: -0.2,
        color: color ?? _defaultTextColor(context),
      );

  static TextStyle headlineMedium(BuildContext context, {Color? color}) =>
      TextStyle(
        fontFamily: 'Nunito',
        fontSize: 18,
        fontWeight: FontWeight.w600,
        letterSpacing: -0.1,
        color: color ?? _defaultTextColor(context),
      );

  static TextStyle headlineSmall(BuildContext context, {Color? color}) =>
      TextStyle(
        fontFamily: 'Nunito',
        fontSize: 16,
        fontWeight: FontWeight.w600,
        color: color ?? _defaultTextColor(context),
      );

  // Title Styles
  static TextStyle titleMedium(BuildContext context, {Color? color}) =>
      TextStyle(
        fontFamily: 'Nunito',
        fontSize: 15,
        fontWeight: FontWeight.w600,
        color: color ?? _defaultTextColor(context),
      );

  static TextStyle titleSmall(BuildContext context, {Color? color}) =>
      TextStyle(
        fontFamily: 'Nunito',
        fontSize: 14,
        fontWeight: FontWeight.w600,
        color: color ?? _defaultTextColor(context),
      );

  // Body Styles
  static TextStyle bodyLarge(BuildContext context, {Color? color}) => TextStyle(
        fontFamily: 'Nunito',
        fontSize: 15,
        fontWeight: FontWeight.w400,
        height: 1.45,
        color: color ?? _defaultTextColor(context),
      );

  static TextStyle bodyMedium(BuildContext context, {Color? color}) =>
      TextStyle(
        fontFamily: 'Nunito',
        fontSize: 14,
        fontWeight: FontWeight.w400,
        height: 1.4,
        color: color ?? _defaultTextColor(context),
      );

  static TextStyle bodySmall(BuildContext context, {Color? color}) => TextStyle(
        fontFamily: 'Nunito',
        fontSize: 12,
        fontWeight: FontWeight.w400,
        height: 1.35,
        color: color ?? _defaultMutedColor(context),
      );

  // Label & Button Styles
  static TextStyle labelLarge(BuildContext context, {Color? color}) =>
      TextStyle(
        fontFamily: 'Nunito',
        fontSize: 14,
        fontWeight: FontWeight.w600,
        letterSpacing: 0.1,
        color: color ?? _defaultTextColor(context),
      );

  static TextStyle labelMedium(BuildContext context, {Color? color}) =>
      TextStyle(
        fontFamily: 'Nunito',
        fontSize: 12,
        fontWeight: FontWeight.w500,
        color: color ?? _defaultTextColor(context),
      );

  static TextStyle labelSmall(BuildContext context, {Color? color}) =>
      TextStyle(
        fontFamily: 'Nunito',
        fontSize: 11,
        fontWeight: FontWeight.w500,
        color: color ?? _defaultMutedColor(context),
      );

  static Color _defaultTextColor(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;
    return isDark
        ? DhanodeColors.textPrimaryDark
        : DhanodeColors.textPrimaryLight;
  }

  static Color _defaultMutedColor(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;
    return isDark
        ? DhanodeColors.textSecondaryDark
        : DhanodeColors.textSecondaryLight;
  }
}
