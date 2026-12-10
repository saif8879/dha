import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'app_colors.dart';

class DhanodeTheme {
  static const double defaultRadius = 14.0;
  static const double cardRadius = 16.0;
  static const double buttonRadius = 12.0;

  // Light Theme
  static ThemeData get lightTheme {
    final base = ThemeData.light(useMaterial3: true);
    final textTheme = base.textTheme.apply(fontFamily: 'Nunito');
    final primaryTextTheme = base.primaryTextTheme.apply(fontFamily: 'Nunito');

    return base.copyWith(
      brightness: Brightness.light,
      primaryColor: DhanodeColors.primary,
      scaffoldBackgroundColor: DhanodeColors.lightBackground,
      colorScheme: const ColorScheme.light(
        primary: DhanodeColors.primary,
        primaryContainer: DhanodeColors.primaryLight,
        secondary: DhanodeColors.secondary,
        secondaryContainer: DhanodeColors.secondaryLight,
        surface: DhanodeColors.lightSurface,
        error: DhanodeColors.error,
        errorContainer: DhanodeColors.errorLight,
        outline: DhanodeColors.lightBorder,
      ),
      textTheme: textTheme,
      primaryTextTheme: primaryTextTheme,
      appBarTheme: const AppBarTheme(
        backgroundColor: DhanodeColors.lightBackground,
        foregroundColor: DhanodeColors.textPrimaryLight,
        elevation: 0,
        scrolledUnderElevation: 0,
        centerTitle: false,
        systemOverlayStyle: SystemUiOverlayStyle.dark,
        iconTheme: IconThemeData(color: DhanodeColors.textPrimaryLight),
      ),
      cardTheme: CardThemeData(
        color: DhanodeColors.lightCard,
        elevation: 0,
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.circular(cardRadius),
          side: const BorderSide(color: DhanodeColors.lightBorder, width: 1),
        ),
        margin: EdgeInsets.zero,
      ),
      elevatedButtonTheme: ElevatedButtonThemeData(
        style: ElevatedButton.styleFrom(
          backgroundColor: DhanodeColors.primary,
          foregroundColor: Colors.white,
          elevation: 0,
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(buttonRadius),
          ),
          padding: const EdgeInsets.symmetric(horizontal: 20, vertical: 14),
          textStyle: const TextStyle(
            fontFamily: 'Nunito',
            fontSize: 15,
            fontWeight: FontWeight.w600,
          ),
        ),
      ),
      floatingActionButtonTheme: const FloatingActionButtonThemeData(
        backgroundColor: DhanodeColors.primary,
        foregroundColor: Colors.white,
        extendedTextStyle: TextStyle(
          fontFamily: 'Nunito',
          color: Colors.white,
          fontSize: 14,
          fontWeight: FontWeight.w700,
        ),
      ),
      outlinedButtonTheme: OutlinedButtonThemeData(
        style: OutlinedButton.styleFrom(
          foregroundColor: DhanodeColors.textPrimaryLight,
          side: const BorderSide(color: DhanodeColors.lightBorder, width: 1.5),
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(buttonRadius),
          ),
          padding: const EdgeInsets.symmetric(horizontal: 20, vertical: 14),
          textStyle: const TextStyle(
            fontFamily: 'Nunito',
            fontSize: 15,
            fontWeight: FontWeight.w600,
          ),
        ),
      ),
      textButtonTheme: TextButtonThemeData(
        style: TextButton.styleFrom(
          foregroundColor: DhanodeColors.primary,
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(8),
          ),
          textStyle: const TextStyle(
            fontFamily: 'Nunito',
            fontSize: 14,
            fontWeight: FontWeight.w600,
          ),
        ),
      ),
      inputDecorationTheme: InputDecorationTheme(
        filled: true,
        fillColor: Colors.white,
        contentPadding:
            const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
        border: OutlineInputBorder(
          borderRadius: BorderRadius.circular(defaultRadius),
          borderSide:
              const BorderSide(color: DhanodeColors.lightBorder, width: 1),
        ),
        enabledBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(defaultRadius),
          borderSide:
              const BorderSide(color: DhanodeColors.lightBorder, width: 1),
        ),
        focusedBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(defaultRadius),
          borderSide:
              const BorderSide(color: DhanodeColors.primary, width: 1.8),
        ),
        errorBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(defaultRadius),
          borderSide: const BorderSide(color: DhanodeColors.error, width: 1.2),
        ),
        focusedErrorBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(defaultRadius),
          borderSide: const BorderSide(color: DhanodeColors.error, width: 1.8),
        ),
        hintStyle: const TextStyle(
          fontFamily: 'Nunito',
          color: DhanodeColors.textMutedLight,
          fontSize: 14,
        ),
        labelStyle: const TextStyle(
          fontFamily: 'Nunito',
          color: DhanodeColors.textSecondaryLight,
          fontSize: 14,
        ),
      ),
      bottomNavigationBarTheme: const BottomNavigationBarThemeData(
        backgroundColor: Colors.white,
        selectedItemColor: DhanodeColors.primary,
        unselectedItemColor: DhanodeColors.textMutedLight,
        type: BottomNavigationBarType.fixed,
        elevation: 8,
      ),
      dividerTheme: const DividerThemeData(
        color: DhanodeColors.lightDivider,
        thickness: 1,
        space: 1,
      ),
    );
  }

  // Dark Theme
  static ThemeData get darkTheme {
    final base = ThemeData.dark(useMaterial3: true);
    final textTheme = base.textTheme.apply(fontFamily: 'Nunito');
    final primaryTextTheme = base.primaryTextTheme.apply(fontFamily: 'Nunito');

    return base.copyWith(
      brightness: Brightness.dark,
      primaryColor: DhanodeColors.primary,
      scaffoldBackgroundColor: DhanodeColors.darkBackground,
      colorScheme: const ColorScheme.dark(
        primary: DhanodeColors.primary,
        primaryContainer: Color(0xFF1E2A4A),
        secondary: DhanodeColors.secondary,
        secondaryContainer: Color(0xFF133A36),
        surface: DhanodeColors.darkSurface,
        error: DhanodeColors.error,
        errorContainer: Color(0xFF3F1D1D),
        outline: DhanodeColors.darkBorder,
      ),
      textTheme: textTheme,
      primaryTextTheme: primaryTextTheme,
      appBarTheme: const AppBarTheme(
        backgroundColor: DhanodeColors.darkBackground,
        foregroundColor: DhanodeColors.textPrimaryDark,
        elevation: 0,
        scrolledUnderElevation: 0,
        centerTitle: false,
        systemOverlayStyle: SystemUiOverlayStyle.light,
        iconTheme: IconThemeData(color: DhanodeColors.textPrimaryDark),
      ),
      cardTheme: CardThemeData(
        color: DhanodeColors.darkCard,
        elevation: 0,
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.circular(cardRadius),
          side: const BorderSide(color: DhanodeColors.darkBorder, width: 1),
        ),
        margin: EdgeInsets.zero,
      ),
      elevatedButtonTheme: ElevatedButtonThemeData(
        style: ElevatedButton.styleFrom(
          backgroundColor: DhanodeColors.primary,
          foregroundColor: Colors.white,
          elevation: 0,
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(buttonRadius),
          ),
          padding: const EdgeInsets.symmetric(horizontal: 20, vertical: 14),
          textStyle: const TextStyle(
            fontFamily: 'Nunito',
            fontSize: 15,
            fontWeight: FontWeight.w600,
          ),
        ),
      ),
      outlinedButtonTheme: OutlinedButtonThemeData(
        style: OutlinedButton.styleFrom(
          foregroundColor: DhanodeColors.textPrimaryDark,
          side: const BorderSide(color: DhanodeColors.darkBorder, width: 1.5),
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(buttonRadius),
          ),
          padding: const EdgeInsets.symmetric(horizontal: 20, vertical: 14),
          textStyle: const TextStyle(
            fontFamily: 'Nunito',
            fontSize: 15,
            fontWeight: FontWeight.w600,
          ),
        ),
      ),
      textButtonTheme: TextButtonThemeData(
        style: TextButton.styleFrom(
          foregroundColor: DhanodeColors.accentCyan,
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(8),
          ),
          textStyle: const TextStyle(
            fontFamily: 'Nunito',
            fontSize: 14,
            fontWeight: FontWeight.w600,
          ),
        ),
      ),
      inputDecorationTheme: InputDecorationTheme(
        filled: true,
        fillColor: DhanodeColors.darkSurface,
        contentPadding:
            const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
        border: OutlineInputBorder(
          borderRadius: BorderRadius.circular(defaultRadius),
          borderSide:
              const BorderSide(color: DhanodeColors.darkBorder, width: 1),
        ),
        enabledBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(defaultRadius),
          borderSide:
              const BorderSide(color: DhanodeColors.darkBorder, width: 1),
        ),
        focusedBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(defaultRadius),
          borderSide:
              const BorderSide(color: DhanodeColors.primary, width: 1.8),
        ),
        errorBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(defaultRadius),
          borderSide: const BorderSide(color: DhanodeColors.error, width: 1.2),
        ),
        focusedErrorBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(defaultRadius),
          borderSide: const BorderSide(color: DhanodeColors.error, width: 1.8),
        ),
        hintStyle: const TextStyle(
          fontFamily: 'Nunito',
          color: DhanodeColors.textMutedDark,
          fontSize: 14,
        ),
        labelStyle: const TextStyle(
          fontFamily: 'Nunito',
          color: DhanodeColors.textSecondaryDark,
          fontSize: 14,
        ),
      ),
      bottomNavigationBarTheme: const BottomNavigationBarThemeData(
        backgroundColor: DhanodeColors.darkSurface,
        selectedItemColor: DhanodeColors.primary,
        unselectedItemColor: DhanodeColors.textMutedDark,
        type: BottomNavigationBarType.fixed,
        elevation: 8,
      ),
      dividerTheme: const DividerThemeData(
        color: DhanodeColors.darkDivider,
        thickness: 1,
        space: 1,
      ),
    );
  }
}
