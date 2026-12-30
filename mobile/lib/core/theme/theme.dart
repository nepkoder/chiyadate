import 'package:flutter/services.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:material_ui/material_ui.dart';

import 'colors.dart';

/// Baloo 2 for headings and Mukta for text: two Ek Type families that were
/// drawn for Devanagari and Latin together, so both languages look right.
abstract final class AppTheme {
  static final light = _build(AppColors.light, Brightness.light);
  static final dark = _build(AppColors.dark, Brightness.dark);

  static const radius = 14.0;

  static TextStyle _text(double size, Color color, [FontWeight weight = FontWeight.w400]) =>
      GoogleFonts.mukta(fontSize: size, height: 1.35, color: color, fontWeight: weight);

  static TextStyle _title(double size, Color color) =>
      GoogleFonts.baloo2(fontSize: size, height: 1.2, color: color, fontWeight: FontWeight.w700);

  static ThemeData _build(AppColors c, Brightness brightness) {
    final shape = RoundedRectangleBorder(borderRadius: BorderRadius.circular(radius));
    final buttonText = _text(15.5, c.ink, FontWeight.w600);
    OutlineInputBorder border(Color color, [double width = 1]) => OutlineInputBorder(
          borderRadius: BorderRadius.circular(12),
          borderSide: BorderSide(color: color, width: width),
        );

    return ThemeData(
      useMaterial3: true,
      brightness: brightness,
      extensions: [c],
      scaffoldBackgroundColor: c.page,
      colorScheme: ColorScheme.fromSeed(seedColor: c.tea, brightness: brightness).copyWith(
        primary: c.brand, onPrimary: c.onBrand, secondary: c.tea, surface: c.card, onSurface: c.ink,
        onSurfaceVariant: c.soft, outline: c.line, outlineVariant: c.line, error: c.bad, surfaceTint: Colors.transparent,
      ),
      textTheme: TextTheme(
        headlineMedium: _title(27, c.ink),
        headlineSmall: _title(23, c.ink),
        titleLarge: _title(20, c.ink),
        titleMedium: _title(17, c.ink),
        titleSmall: _text(15.5, c.ink, FontWeight.w600),
        bodyLarge: _text(16.5, c.ink),
        bodyMedium: _text(15.5, c.ink),
        bodySmall: _text(14, c.soft),
        labelLarge: buttonText,
        labelMedium: _text(13.5, c.soft, FontWeight.w500),
        labelSmall: _text(12.5, c.soft, FontWeight.w500),
      ),
      splashFactory: InkSparkle.splashFactory,
      dividerTheme: DividerThemeData(color: c.line, thickness: 1, space: 1),
      iconTheme: IconThemeData(color: c.ink, size: 21),
      appBarTheme: AppBarTheme(
        backgroundColor: c.page, foregroundColor: c.ink, elevation: 0, scrolledUnderElevation: 0,
        centerTitle: false, titleSpacing: 4, toolbarHeight: 52, titleTextStyle: _title(20, c.ink),
        systemOverlayStyle: (brightness == Brightness.light ? SystemUiOverlayStyle.dark : SystemUiOverlayStyle.light).copyWith(
          statusBarColor: Colors.transparent, systemNavigationBarColor: c.card,
          systemNavigationBarIconBrightness: brightness == Brightness.light ? Brightness.dark : Brightness.light,
        ),
      ),
      filledButtonTheme: FilledButtonThemeData(
        style: FilledButton.styleFrom(
          minimumSize: const Size(48, 46), padding: const EdgeInsets.symmetric(horizontal: 16), shape: shape, textStyle: buttonText,
          backgroundColor: c.brand, foregroundColor: c.onBrand, disabledBackgroundColor: c.sunk, disabledForegroundColor: c.soft,
        ),
      ),
      outlinedButtonTheme: OutlinedButtonThemeData(
        style: OutlinedButton.styleFrom(
          minimumSize: const Size(48, 46), padding: const EdgeInsets.symmetric(horizontal: 14), shape: shape, textStyle: buttonText,
          foregroundColor: c.ink, side: BorderSide(color: c.line, width: 1.4), backgroundColor: c.card,
        ),
      ),
      textButtonTheme: TextButtonThemeData(
        style: TextButton.styleFrom(foregroundColor: c.teaText, textStyle: buttonText, shape: shape, minimumSize: const Size(48, 44)),
      ),
      inputDecorationTheme: InputDecorationTheme(
        filled: true, fillColor: c.card, isDense: true,
        contentPadding: const EdgeInsets.symmetric(horizontal: 14, vertical: 13),
        hintStyle: _text(15.5, c.soft), counterStyle: _text(12.5, c.soft), errorStyle: _text(13.5, c.bad), errorMaxLines: 3,
        border: border(c.line), enabledBorder: border(c.soft.withValues(alpha: .45)), focusedBorder: border(c.tea, 1.2),
        errorBorder: border(c.bad), focusedErrorBorder: border(c.bad, 1.2),
      ),
      bottomSheetTheme: BottomSheetThemeData(
        backgroundColor: c.card, showDragHandle: true, dragHandleColor: c.line, dragHandleSize: const Size(38, 4),
        shape: const RoundedRectangleBorder(borderRadius: BorderRadius.vertical(top: Radius.circular(22))),
        constraints: const BoxConstraints(maxWidth: 560),
      ),
      datePickerTheme: DatePickerThemeData(
        backgroundColor: c.card, headerForegroundColor: c.ink, headerHeadlineStyle: _title(24, c.ink), headerHelpStyle: _text(14, c.soft),
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(22)),
      ),
      switchTheme: SwitchThemeData(
        thumbColor: WidgetStateProperty.resolveWith((s) => s.contains(WidgetState.selected) ? c.onBrand : c.soft),
        trackColor: WidgetStateProperty.resolveWith((s) => s.contains(WidgetState.selected) ? c.brand : c.sunk),
        trackOutlineColor: WidgetStatePropertyAll(c.line),
      ),
      sliderTheme: SliderThemeData(
        activeTrackColor: c.tea, inactiveTrackColor: c.sunk, thumbColor: c.tea, overlayColor: c.tea.withValues(alpha: .14), trackHeight: 5,
        rangeThumbShape: const RoundRangeSliderThumbShape(enabledThumbRadius: 10),
      ),
      progressIndicatorTheme: ProgressIndicatorThemeData(color: c.tea),
    );
  }
}
