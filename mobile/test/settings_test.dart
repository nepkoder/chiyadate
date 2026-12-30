import 'package:chiyadate/core/services/settings.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:get/get.dart';
import 'package:shared_preferences/shared_preferences.dart';

void main() {
  TestWidgetsFlutterBinding.ensureInitialized();

  test('a chosen language is used, remembered, and can follow the phone again', () async {
    SharedPreferences.setMockInitialValues({});
    final store = await SharedPreferences.getInstance();
    var redraws = 0;
    final settings = Settings(store, redraw: () => redraws++);
    await settings.load();
    expect((settings.languageCode, settings.chosenLanguage), ('en', null));

    await settings.setLanguage('ne');
    expect((settings.languageCode, 'language'.tr), ('ne', 'भाषा'));

    final reopened = Settings(store, redraw: () => redraws++);
    await reopened.load();
    expect(reopened.languageCode, 'ne');

    await reopened.setLanguage(null);
    expect((reopened.languageCode, reopened.chosenLanguage), ('en', null));
    expect(redraws, 2);
  });
}
