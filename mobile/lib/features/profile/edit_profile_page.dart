import 'package:get/get.dart' hide ContextExtensionss;
import 'package:material_ui/material_ui.dart';

import '../../app/di.dart';
import '../../core/services/pulse.dart';
import '../../core/widgets/common.dart';
import '../../core/widgets/detail_view.dart';
import '../../core/widgets/toast.dart';
import '../setup/profile_form.dart';

class EditProfilePage extends StatefulWidget {
  const EditProfilePage({super.key});

  @override
  State<EditProfilePage> createState() => _EditProfilePageState();
}

class _EditProfilePageState extends State<EditProfilePage> {
  final _form = Get.put(ProfileForm());

  Future<void> _save() async {
    if (!_form.checkAbout() || !_form.checkLikes() || !await _form.saveProfile()) return;
    sl<Pulse>().people.value++;
    if (mounted) Navigator.pop(context);
    Toast.success('saved'.tr);
  }

  @override
  Widget build(BuildContext context) => Scaffold(
        appBar: AppBar(title: Text('edit_profile'.tr)),
        body: PageBody(gap: 0, children: [
          const SizedBox(height: 6),
          const Center(child: PhotoPicker()),
          AboutFields(_form),
          LikesFields(_form),
        ]),
        bottomNavigationBar: ActionBar(children: [Expanded(child: BusyButton(label: 'save'.tr, onPressed: _save))]),
      );
}
