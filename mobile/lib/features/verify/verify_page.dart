import 'package:get/get.dart' hide ContextExtensionss;
import 'package:lucide_icons_flutter/lucide_icons.dart';
import 'package:material_ui/material_ui.dart';

import '../../app/di.dart';
import '../../app/routes.dart';
import '../../core/services/session.dart';
import '../../core/theme/colors.dart';
import '../../core/widgets/common.dart';
import '../../data/models/models.dart';
import '../setup/profile_form.dart';

/// Photo, face scan, approved: the way to a profile that others can see.
class VerifyPage extends StatefulWidget {
  const VerifyPage({super.key});

  @override
  State<VerifyPage> createState() => _VerifyPageState();
}

class _VerifyPageState extends State<VerifyPage> {
  @override
  void initState() {
    super.initState();
    sl<Session>().refresh(); // an admin may have decided meanwhile
  }

  @override
  Widget build(BuildContext context) => Scaffold(
        appBar: AppBar(title: Text('verify_title'.tr)),
        body: const SafeArea(top: false, child: SingleChildScrollView(padding: EdgeInsets.fromLTRB(18, 6, 18, 20), child: PageWidth(child: VerifySteps()))),
        bottomNavigationBar: ActionBar(children: [Expanded(child: VerifyButton(onDone: () => Navigator.pop(context)))]),
      );
}

class VerifySteps extends StatelessWidget {
  const VerifySteps({super.key});

  @override
  Widget build(BuildContext context) => Obx(() {
        final me = sl<Session>().me.value;
        if (me == null) return const SizedBox();
        final c = context.colors;
        final next = me.nextStep, waiting = me.verification == Verification.review && next == VerifyStep.none;
        final photoDone = next != VerifyStep.photo, faceDone = next == VerifyStep.none;
        final (title, body) = switch (me.verification) {
          Verification.approved when faceDone => ('verify_done', 'verify_done_body'),
          Verification.approved => ('verify_new_photo', 'verify_new_photo_body'),
          Verification.review when faceDone => ('verify_waiting', 'verify_waiting_body'),
          Verification.rejected when next == VerifyStep.photo => ('verify_rejected', 'verify_rejected_body'),
          _ => ('verify_intro', 'verify_intro_body'),
        };
        return Column(children: [
          const SizedBox(height: 14),
          _Portrait(me, progress: faceDone ? 1 : photoDone ? .5 : 0, ink: waiting ? c.warn : faceDone ? c.good : c.tea),
          const SizedBox(height: 18),
          Text(title.tr, textAlign: TextAlign.center, style: context.text.headlineSmall),
          const SizedBox(height: 4),
          Text(body.tr, textAlign: TextAlign.center, style: context.text.bodyMedium?.copyWith(color: c.soft)),
          const SizedBox(height: 18),
          Panel(
            padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 4),
            child: Column(children: [
              _Step(LucideIcons.image, 'verify_photo'.tr, 'verify_photo_hint'.tr, done: photoDone, current: !photoDone),
              Divider(height: 1, color: c.line),
              _Step(LucideIcons.scanFace, 'verify_face'.tr, 'verify_face_hint'.tr, done: faceDone, current: photoDone && !faceDone),
              Divider(height: 1, color: c.line),
              _Step(LucideIcons.badgeCheck, 'verify_shown'.tr, (waiting ? 'verify_shown_wait' : 'verify_shown_hint').tr, done: me.isVerified, current: waiting),
            ]),
          ),
          const SizedBox(height: 14),
          Row(mainAxisAlignment: MainAxisAlignment.center, children: [
            Icon(LucideIcons.lock, size: 14, color: c.soft),
            const SizedBox(width: 6),
            Flexible(child: Text('verify_private'.tr, textAlign: TextAlign.center, style: context.text.bodySmall)),
          ]),
        ]);
      });
}

/// Always the next thing to do.
class VerifyButton extends StatelessWidget {
  const VerifyButton({super.key, required this.onDone});
  final VoidCallback onDone;

  Future<void> _photo(BuildContext context) async {
    if (await changePhoto(context) && sl<Session>().user.nextStep == VerifyStep.face) await _scan();
  }

  /// Nothing is left to do after an approval, so the page closes too.
  Future<void> _scan() async {
    await Get.toNamed<void>(Routes.faceScan);
    final me = sl<Session>().me.value;
    if (me != null && me.isVerified && me.nextStep == VerifyStep.none) onDone();
  }

  @override
  Widget build(BuildContext context) => Obx(() => switch (sl<Session>().me.value?.nextStep ?? VerifyStep.none) {
        VerifyStep.photo => BusyButton(label: 'setup_photo'.tr, icon: LucideIcons.camera, onPressed: () => _photo(context)),
        VerifyStep.face => BusyButton(label: 'verify_scan'.tr, icon: LucideIcons.scanFace, onPressed: _scan),
        VerifyStep.none => BusyButton(label: (sl<Session>().isVerified ? 'finish' : 'got_it').tr, onPressed: () async => onDone()),
      });
}

/// The photo inside a ring that closes with every step.
class _Portrait extends StatelessWidget {
  const _Portrait(this.me, {required this.progress, required this.ink});
  final Me me;
  final double progress;
  final Color ink;

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    return Semantics(
      button: true, label: 'setup_photo'.tr,
      child: GestureDetector(
        onTap: () => changePhoto(context),
        child: SizedBox.square(
          dimension: 172,
          child: Stack(alignment: Alignment.center, children: [
            Positioned.fill(
              child: TweenAnimationBuilder(
                tween: Tween(end: progress), duration: const Duration(milliseconds: 700), curve: Curves.easeInOutCubic,
                builder: (_, value, _) => CircularProgressIndicator(value: value, strokeWidth: 6, strokeCap: StrokeCap.round, color: ink, backgroundColor: c.sunk),
              ),
            ),
            Face(name: me.name, url: me.photoUrl ?? me.googlePhotoUrl, size: 146, radius: 73),
            Positioned(
              right: 8, bottom: 8,
              child: Container(
                width: 38, height: 38,
                decoration: BoxDecoration(color: progress == 1 ? ink : c.tea, shape: BoxShape.circle, border: Border.all(color: c.page, width: 3)),
                child: Icon(progress == 1 ? (me.isVerified ? LucideIcons.check : LucideIcons.clock3) : LucideIcons.camera, size: 18, color: progress == 1 ? c.page : const Color(0xFF2A160B)),
              ),
            ),
          ]),
        ),
      ),
    );
  }
}

class _Step extends StatelessWidget {
  const _Step(this.icon, this.title, this.hint, {required this.done, required this.current});
  final IconData icon;
  final String title, hint;
  final bool done, current;

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    return AnimatedOpacity(
      opacity: done || current ? 1 : .55, duration: const Duration(milliseconds: 250),
      child: Padding(
        padding: const EdgeInsets.symmetric(vertical: 11),
        child: Row(children: [
          Container(
            width: 40, height: 40,
            decoration: BoxDecoration(color: done ? c.goodBg : current ? c.warnBg : c.sunk, borderRadius: BorderRadius.circular(12)),
            child: Icon(done ? LucideIcons.check : icon, size: 20, color: done ? c.good : current ? c.teaText : c.soft),
          ),
          const SizedBox(width: 12),
          Expanded(
            child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
              Text(title, style: context.text.titleSmall),
              Text(hint, style: context.text.bodySmall),
            ]),
          ),
        ]),
      ),
    );
  }
}
