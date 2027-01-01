import 'package:get/get.dart' hide ContextExtensionss;
import 'package:material_ui/material_ui.dart';

import '../../app/di.dart';
import '../../core/services/settings.dart';
import '../../core/services/tracker.dart';
import '../../core/widgets/common.dart';
import '../../core/widgets/detail_view.dart';
import '../../core/widgets/page_parts.dart';

class SettingsPage extends StatefulWidget {
  const SettingsPage({super.key});

  @override
  State<SettingsPage> createState() => _SettingsPageState();
}

class _SettingsPageState extends State<SettingsPage> {
  static const _languages = [null, 'en', 'ne'];

  @override
  Widget build(BuildContext context) {
    final settings = sl<Settings>();
    return Scaffold(
      appBar: AppBar(title: Text('settings'.tr)),
      body: PageBody(gap: 18, children: [
        Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
          SectionTitle('language'.tr),
          Segments(
            labels: ['theme_system'.tr, 'English', 'नेपाली'], selected: _languages.indexOf(settings.chosenLanguage), // each in its own script
            onChanged: (i) async {
              await settings.setLanguage(_languages[i]);
              sl<Tracker>().event('language', _languages[i] ?? 'system');
              if (mounted) setState(() {});
            },
          ),
        ]),
        Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
          SectionTitle('theme'.tr),
          Obx(() => Segments(
                labels: [for (final mode in ThemeMode.values) 'theme_${mode.name}'.tr], selected: settings.themeMode.value.index,
                onChanged: (i) {
                  settings.setTheme(ThemeMode.values[i]);
                  sl<Tracker>().event('theme', ThemeMode.values[i].name);
                },
              )),
        ]),
      ]),
    );
  }
}
