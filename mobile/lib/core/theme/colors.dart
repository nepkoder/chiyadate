import 'package:material_ui/material_ui.dart';

/// Every colour in the app, named by its job. Read with `context.colors`.
@immutable
class AppColors extends ThemeExtension<AppColors> {
  const AppColors({
    required this.page, required this.card, required this.sunk, required this.line,
    required this.ink, required this.soft, required this.brand, required this.onBrand,
    required this.tea, required this.teaText, required this.hero, required this.onHero,
    required this.good, required this.goodBg, required this.warn, required this.warnBg,
    required this.bad, required this.badBg,
  });

  final Color page, card, sunk, line, ink, soft, brand, onBrand, tea, teaText, hero, onHero;
  final Color good, goodBg, warn, warnBg, bad, badBg;

  static const light = AppColors(
    page: Color(0xFFFBF6EC), card: Color(0xFFFFFFFF), sunk: Color(0xFFF5ECDD), line: Color(0xFFEADFCB),
    ink: Color(0xFF2E1B12), soft: Color(0xFF75604F), brand: Color(0xFF7A4422), onBrand: Color(0xFFFFFFFF),
    tea: Color(0xFFE07A1F), teaText: Color(0xFFAF540C), hero: Color(0xFF7A4422), onHero: Color(0xFFFFF3E0),
    good: Color(0xFF3D6B2C), goodBg: Color(0xFFE6F0DE), warn: Color(0xFF8A5200), warnBg: Color(0xFFFDECCF),
    bad: Color(0xFFA32A1F), badBg: Color(0xFFFBE3DF),
  );

  static const dark = AppColors(
    page: Color(0xFF17100B), card: Color(0xFF241912), sunk: Color(0xFF31231A), line: Color(0xFF43322A),
    ink: Color(0xFFF5EADB), soft: Color(0xFFBDA793), brand: Color(0xFFE3A36F), onBrand: Color(0xFF2A160B),
    tea: Color(0xFFF0933F), teaText: Color(0xFFF0A254), hero: Color(0xFF3F281A), onHero: Color(0xFFFBEBD5),
    good: Color(0xFFA9D291), goodBg: Color(0xFF25351D), warn: Color(0xFFF3C274), warnBg: Color(0xFF3E2C10),
    bad: Color(0xFFF3A096), badBg: Color(0xFF45201B),
  );

  @override
  AppColors copyWith() => this;

  @override
  AppColors lerp(AppColors? other, double t) => other == null || t < .5 ? this : other;
}

extension ThemeContext on BuildContext {
  AppColors get colors => Theme.of(this).extension<AppColors>()!;
  TextTheme get text => Theme.of(this).textTheme;
}
