import 'package:flutter/material.dart';

class AppTheme {
  static const Color brandNavy = Color(0xFF0B1030);
  static const Color brandRed = Color(0xFFC81E24);
  static const Color brandTeal = Color(0xFF0F766E);
  static const Color brandBlue = Color(0xFF1D4ED8);
  static const Color brandGold = Color(0xFFFBBF24);

  static ThemeData light() {
    const colorScheme = ColorScheme.light(
      primary: brandRed,
      onPrimary: Colors.white,
      secondary: brandNavy,
      onSecondary: Colors.white,
      surface: Colors.white,
      onSurface: Color(0xFF0F172A),
      surfaceContainerLowest: Color(0xFFF8FAFC),
      error: Color(0xFFB91C1C),
      onError: Colors.white,
      outline: Color(0xFFCBD5E1),
    );

    return _buildTheme(colorScheme, const Color(0xFFF8FAFC));
  }

  static ThemeData dark() {
    const colorScheme = ColorScheme.dark(
      primary: brandRed,
      onPrimary: Colors.white,
      secondary: brandGold,
      onSecondary: Color(0xFF090D24),
      surface: Color(0xFF11173D),
      onSurface: Color(0xFFF8FAFC),
      surfaceContainerLowest: Color(0xFF090D24),
      error: Color(0xFFDC2626),
      onError: Colors.white,
      outline: Color(0xFF2A3775),
    );

    return _buildTheme(colorScheme, const Color(0xFF090D24));
  }

  static ThemeData _buildTheme(ColorScheme scheme, Color scaffoldBg) {
    return ThemeData(
      useMaterial3: true,
      colorScheme: scheme,
      scaffoldBackgroundColor: scaffoldBg,
      appBarTheme: AppBarTheme(
        backgroundColor: brandNavy,
        foregroundColor: Colors.white,
        elevation: 0,
        centerTitle: false,
      ),
      cardTheme: CardThemeData(
        color: scheme.surface,
        elevation: 0,
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.circular(12),
          side: BorderSide(color: scheme.outline),
        ),
      ),
      filledButtonTheme: FilledButtonThemeData(
        style: FilledButton.styleFrom(
          minimumSize: const Size(0, 48),
          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
          textStyle: const TextStyle(fontWeight: FontWeight.w700, fontSize: 15),
        ),
      ),
      outlinedButtonTheme: OutlinedButtonThemeData(
        style: OutlinedButton.styleFrom(
          minimumSize: const Size(0, 48),
          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
          textStyle: const TextStyle(fontWeight: FontWeight.w600, fontSize: 14),
        ),
      ),
      inputDecorationTheme: InputDecorationTheme(
        filled: true,
        fillColor: scheme.surface,
        border: OutlineInputBorder(
          borderRadius: BorderRadius.circular(10),
          borderSide: BorderSide(color: scheme.outline),
        ),
        contentPadding: const EdgeInsets.symmetric(horizontal: 14, vertical: 14),
      ),
    );
  }
}
