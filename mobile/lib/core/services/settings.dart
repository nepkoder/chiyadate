import 'dart:convert';

import 'package:flutter/services.dart';
import 'package:get/get.dart' hide ContextExtensionss;
import 'package:material_ui/material_ui.dart';
import 'package:shared_preferences/shared_preferences.dart';

/// Language and theme follow the phone until someone chooses. Choices are remembered.
class Settings with WidgetsBindingObserver {
  Settings(this._store, {this.redraw = _redrawEverything});
  final SharedPreferences _store;
  final void Function() redraw;

  /// Texts are plain strings, so every open screen has to be built again.
  static void _redrawEverything() => WidgetsBinding.instance.reassembleApplication().ignore();

  static const english = Locale('en');
  static const nepali = Locale('ne', 'NP');

  late final Rx<Locale> locale;
  late final Rx<ThemeMode> themeMode;

  /// 'en' or 'ne', or null to follow the phone.
  String? get chosenLanguage => _store.getString('language');

  bool get isNepali => locale.value.languageCode == 'ne';
  String get languageCode => locale.value.languageCode;

  /// Texts live in assets/i18n/en.json and assets/i18n/np.json.
  Future<void> load() async {
    locale = Rx(_wantedLocale);
    WidgetsBinding.instance.addObserver(this);
    themeMode = Rx(ThemeMode.values.asNameMap()[_store.getString('theme')] ?? ThemeMode.system);

    Get
      ..addTranslations({'en': await _texts('en'), 'ne': await _texts('np')})
      ..locale = locale.value
      ..fallbackLocale = english;
  }

  Future<Map<String, String>> _texts(String file) async =>
      (jsonDecode(await rootBundle.loadString('assets/i18n/$file.json')) as Map).cast<String, String>();

  static Locale get _phoneLocale => WidgetsBinding.instance.platformDispatcher.locale.languageCode == 'ne' ? nepali : english;

  Locale get _wantedLocale => switch (chosenLanguage) { 'en' => english, 'ne' => nepali, _ => _phoneLocale };

  Future<void> setLanguage(String? code) async {
    await (code == null ? _store.remove('language') : _store.setString('language', code));
    _applyLocale();
  }

  @override
  void didChangeLocales(List<Locale>? locales) => _applyLocale();

  void _applyLocale() {
    if (_wantedLocale == locale.value) return;
    locale.value = Get.locale = _wantedLocale;
    redraw();
  }

  /// The welcome page is shown once; after that the app opens on Discover.
  bool get welcomed => _store.getBool('welcomed') ?? false;
  void setWelcomed() => _store.setBool('welcomed', true);

  void setTheme(ThemeMode mode) {
    themeMode.value = mode;
    _store.setString('theme', mode.name);
  }
}
