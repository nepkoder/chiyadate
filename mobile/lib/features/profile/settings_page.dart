import 'package:get/get.dart' hide ContextExtensionss;
import 'package:lucide_icons_flutter/lucide_icons.dart';
import 'package:material_ui/material_ui.dart';

import '../../app/di.dart';
import '../../core/services/session.dart';
import '../../core/services/settings.dart';
import '../../core/services/tracker.dart';
import '../../core/widgets/common.dart';
import '../../core/widgets/detail_view.dart';
import '../../core/widgets/page_parts.dart';
import '../../core/widgets/sheets.dart';
import '../../core/widgets/toast.dart';

class SettingsPage extends StatefulWidget {
  const SettingsPage({super.key});

  @override
  State<SettingsPage> createState() => _SettingsPageState();
}

class _SettingsPageState extends State<SettingsPage> {
  static const _languages = [null, 'en', 'ne'];

  Future<void> _delete(BuildContext context) async {
    if (!await ask(context, title: 'delete_ask'.tr, body: 'delete_body'.tr, yes: 'delete_confirm'.tr, no: 'keep_it'.tr, danger: true)) return;
    final done = await attempt(() async {
      await sl<Session>().deleteAccount();
      return true;
    });
    if (done == true) Toast.success('account_deleted'.tr);
  }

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
        if (sl<Session>().me.value != null) RowGroup(children: [MenuRow(LucideIcons.trash2, 'delete_account'.tr, danger: true, onTap: () => _delete(context))]),
      ]),
    );
  }
}
