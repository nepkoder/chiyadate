import 'package:get/get.dart' hide ContextExtensionss;
import 'package:material_ui/material_ui.dart';

import '../../app/di.dart';
import '../../core/services/session.dart';
import '../../core/services/tracker.dart';
import '../../core/theme/colors.dart';
import '../../core/widgets/common.dart';
import '../../core/widgets/glass.dart';
import 'profile_form.dart';

/// First-time setup, opened on top of the app: people can leave and finish it later. The glass fills up as you go.
class SetupPage extends StatefulWidget {
  const SetupPage({super.key});

  @override
  State<SetupPage> createState() => _SetupPageState();
}

class _SetupPageState extends State<SetupPage> {
  final _form = Get.put(ProfileForm());
  int _step = 0;

  static const _steps = ['about', 'likes', 'preferences', 'photo'];

  @override
  void initState() {
    super.initState();
    _track(_steps.first);
  }

  void _track(String step) => sl<Tracker>().event('setup_step', step);

  static const _titles = ['setup_about', 'setup_likes', 'setup_looking', 'setup_photo'];

  Future<void> _next() async {
    final ok = switch (_step) {
      0 => _form.checkAbout(),
      1 => _form.checkLikes() && await _form.saveProfile(),
      2 => _form.checkPreferences() && await _form.savePreferences(),
      _ => true,
    };
    if (!ok || !mounted) return;
    FocusScope.of(context).unfocus();
    if (_step == 3) {
      _track('done');
      if (mounted) Navigator.pop(context);
    } else {
      setState(() => _step++);
      _track(_steps[_step]);
    }
  }

  @override
  Widget build(BuildContext context) {
    final body = switch (_step) {
      0 => AboutFields(_form),
      1 => LikesFields(_form),
      2 => PreferenceFields(_form),
      _ => const Padding(padding: EdgeInsets.only(top: 44), child: Center(child: PhotoPicker(size: 168))),
    };
    return PopScope(
      canPop: _step == 0,
      onPopInvokedWithResult: (popped, _) {
        if (!popped) setState(() => _step--);
      },
      child: Scaffold(
        body: SafeArea(
          child: PageWidth(
            child: Column(children: [
              Padding(
                padding: const EdgeInsets.fromLTRB(18, 14, 18, 8),
                child: Row(crossAxisAlignment: CrossAxisAlignment.start, children: [
                  ChiyaGlass(level: (_step + 1) / 4, size: 46),
                  const SizedBox(width: 14),
                  Expanded(
                    child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                      Text(_titles[_step].tr, style: context.text.headlineSmall),
                      Text('${_titles[_step]}_hint'.tr, style: context.text.bodyMedium?.copyWith(color: context.colors.soft)),
                    ]),
                  ),
                ]),
              ),
              Expanded(
                child: SingleChildScrollView(
                  key: ValueKey(_step), keyboardDismissBehavior: ScrollViewKeyboardDismissBehavior.onDrag,
                  padding: const EdgeInsets.fromLTRB(18, 0, 18, 20), child: body,
                ),
              ),
            ]),
          ),
        ),
        bottomNavigationBar: ActionBar(children: [
          if (_step == 0) Expanded(child: OutlinedButton(onPressed: () => Navigator.pop(context), child: Text('not_now'.tr))),
          if (_step > 0 && _step < 3) Expanded(child: OutlinedButton(onPressed: () => setState(() => _step--), child: Text('back'.tr))),
          Expanded(
            flex: 2,
            child: Obx(() {
              final hasPhoto = sl<Session>().me.value?.photoUrl != null;
              return BusyButton(label: _step < 3 ? 'next'.tr : (hasPhoto ? 'finish'.tr : 'skip_photo'.tr), onPressed: _next, outlined: _step == 3 && !hasPhoto);
            }),
          ),
        ]),
      ),
    );
  }
}
