import 'package:get/get.dart' hide ContextExtensionss;
import 'package:material_ui/material_ui.dart';

import '../../app/di.dart';
import '../../core/services/session.dart';
import '../../core/services/tracker.dart';
import '../../core/theme/colors.dart';
import '../../core/widgets/common.dart';
import '../../core/widgets/glass.dart';
import '../../data/models/models.dart';
import '../verify/verify_page.dart';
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

  static const _steps = ['about', 'looking', 'verify'];

  @override
  void initState() {
    super.initState();
    _track(_steps.first);
    _form.locate();
  }

  void _track(String step) => sl<Tracker>().event('setup_step', step);

  static const _titles = ['setup_about', 'setup_looking', 'setup_verify'];

  Future<void> _next() async {
    final ok = switch (_step) {
      0 => _form.checkAbout(),
      1 => _form.checkPreferences() && _form.checkLikes() && await _form.saveProfile() && await _form.savePreferences(),
      _ => true, // the last step has its own button
    };
    if (!ok || !mounted) return;
    if (_step == 1) _form.savePlace().ignore(); // never holds anybody up
    FocusScope.of(context).unfocus();
    setState(() => _step++);
    _track(_steps[_step]);
  }

  void _leave() {
    _track('done');
    Navigator.pop(context);
  }

  @override
  Widget build(BuildContext context) {
    final body = switch (_step) {
      0 => AboutFields(_form, short: true),
      1 => LookingFields(_form),
      _ => const VerifySteps(),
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
                  ChiyaGlass(level: (_step + 1) / _steps.length, size: 46),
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
          if (_step == 1) Expanded(child: OutlinedButton(onPressed: () => setState(() => _step--), child: Text('back'.tr))),
          if (_step == 2) Obx(() => sl<Session>().me.value?.nextStep == VerifyStep.none ? const SizedBox() : Expanded(child: OutlinedButton(onPressed: _leave, child: OneLine('later'.tr)))),
          Expanded(flex: 2, child: _step < 2 ? BusyButton(label: 'next'.tr, onPressed: _next) : VerifyButton(onDone: _leave)),
        ]),
      ),
    );
  }
}
