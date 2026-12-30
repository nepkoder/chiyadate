import 'package:get/get.dart' hide ContextExtensionss;
import 'package:material_ui/material_ui.dart';

import '../../app/di.dart';
import '../../core/services/pulse.dart';
import '../../core/widgets/common.dart';
import '../../core/widgets/detail_view.dart';
import '../../core/widgets/toast.dart';
import '../setup/profile_form.dart';

class PreferencesPage extends StatefulWidget {
  const PreferencesPage({super.key});

  @override
  State<PreferencesPage> createState() => _PreferencesPageState();
}

class _PreferencesPageState extends State<PreferencesPage> {
  final _form = Get.put(ProfileForm());

  Future<void> _save() async {
    if (!_form.checkPreferences() || !await _form.savePreferences()) return;
    sl<Pulse>().people.value++;
    if (mounted) Navigator.pop(context);
    Toast.success('saved'.tr);
  }

  @override
  Widget build(BuildContext context) => Scaffold(
        appBar: AppBar(title: Text('preferences'.tr)),
        body: PageBody(gap: 0, children: [
          PreferenceFields(_form),
        ]),
        bottomNavigationBar: ActionBar(children: [Expanded(child: BusyButton(label: 'save'.tr, onPressed: _save))]),
      );
}
