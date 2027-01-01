import 'dart:typed_data';

import 'package:get/get.dart' hide ContextExtensionss;
import 'package:image_picker/image_picker.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';
import 'package:material_ui/material_ui.dart';

import '../../app/di.dart';
import '../../app/routes.dart';
import '../../core/network/api_exception.dart';
import '../../core/services/catalogue_store.dart';
import '../../core/services/session.dart';
import '../../core/services/tracker.dart';
import '../../core/theme/colors.dart';
import '../../core/utils/format.dart';
import '../../core/widgets/common.dart';
import '../../core/widgets/photo_viewer.dart';
import '../../core/widgets/sheets.dart';
import '../../core/widgets/toast.dart';
import '../../data/models/models.dart';
import '../../data/repositories/repositories.dart';

/// The answers behind both first-time setup and "Edit profile".
class ProfileForm extends GetxController {
  final _accounts = sl<AccountRepository>();
  final _session = sl<Session>();
  Me get _me => _session.user;

  late final name = TextEditingController(text: _me.name);
  late final bio = TextEditingController(text: _me.bio);
  late final birthDate = Rxn(_me.birthDate);
  late final gender = Rxn(_me.gender);
  late final interests = <int>{..._me.interestIds}.obs;
  late final preferences = _me.preferences.obs;

  bool get birthDateLocked => _session.me.value?.birthDate != null;

  /// Names what is missing, in the words used on the screen.
  bool checkAbout() => _need({
        'name': name.text.trim().length >= 2, 'birthday': birthDate.value != null, 'gender': gender.value != null,
      });

  bool checkLikes() => _need({'interests': interests.isNotEmpty});

  bool checkPreferences() {
    final p = preferences.value;
    return _need({'purpose': p.purposes.isNotEmpty, 'who_to_meet': p.men || p.women || p.others});
  }

  bool _need(Map<String, bool> filled) {
    final missing = [for (final e in filled.entries) if (!e.value) e.key.tr];
    if (missing.isNotEmpty) Toast.info('missing_fields'.trParams({'fields': missing.join(', ')}));
    return missing.isEmpty;
  }

  Future<bool> saveProfile() => _save(() => _accounts.saveProfile({
        'name': name.text.trim(),
        'birth_date': birthDate.value!.toIso8601String().substring(0, 10),
        'gender': gender.value!.name,
        'bio': bio.text.trim().isEmpty ? null : bio.text.trim(),
        'interests': [...interests],
      }));

  Future<bool> savePreferences() => _save(() => _accounts.savePreferences(preferences.value));

  Future<bool> _save(Future<Me> Function() request) async {
    final me = await attempt(request);
    if (me != null) _session.update(me);
    return me != null;
  }

  @override
  void onClose() {
    name.dispose();
    bio.dispose();
    super.onClose();
  }
}

class _Label extends StatelessWidget {
  const _Label(this.text, {this.hint});
  final String text;
  final String? hint;

  @override
  Widget build(BuildContext context) => Padding(
        padding: const EdgeInsets.only(top: 16, bottom: 6),
        child: Text.rich(TextSpan(text: text, style: context.text.titleSmall, children: [
          if (hint != null) TextSpan(text: '  $hint', style: context.text.bodySmall),
        ])),
      );
}

/// A field that opens a picker.
class PickField extends StatelessWidget {
  const PickField({super.key, required this.text, required this.icon, this.onTap, this.isHint = false});
  final String text;
  final IconData icon;
  final VoidCallback? onTap;
  final bool isHint;

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    return Material(
      color: onTap == null ? c.sunk : c.card,
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12), side: BorderSide(color: c.soft.withValues(alpha: .45))),
      clipBehavior: Clip.antiAlias,
      child: InkWell(
        onTap: onTap,
        child: Padding(
          padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
          child: Row(children: [
            Expanded(child: Text(text, style: context.text.bodyMedium?.copyWith(color: isHint ? c.soft : c.ink))),
            Icon(onTap == null ? LucideIcons.lock : icon, size: 18, color: c.soft),
          ]),
        ),
      ),
    );
  }
}

class AboutFields extends StatelessWidget {
  const AboutFields(this.form, {super.key, this.short = false});
  final ProfileForm form;

  /// Setup asks only what is needed to begin.
  final bool short;

  Future<void> _pickBirthday(BuildContext context) async {
    final now = DateTime.now();
    final latest = DateTime(now.year - 18, now.month, now.day); // 18+ only
    final date = await showDatePicker(
      context: context, firstDate: DateTime(1930), lastDate: latest,
      initialDate: form.birthDate.value ?? DateTime(now.year - 25), initialDatePickerMode: DatePickerMode.year,
    );
    if (date != null) form.birthDate.value = date;
  }

  @override
  Widget build(BuildContext context) => Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
        _Label('name'.tr),
        TextField(controller: form.name, maxLength: 60, textCapitalization: TextCapitalization.words, autofillHints: const [AutofillHints.name], decoration: const InputDecoration(counterText: '')),
        _Label('birthday'.tr, hint: form.birthDateLocked ? 'birthday_locked'.tr : null),
        Obx(() => PickField(
              text: form.birthDate.value == null ? 'choose_birthday'.tr : Format.fullDate(form.birthDate.value!),
              isHint: form.birthDate.value == null, icon: LucideIcons.calendar,
              onTap: form.birthDateLocked ? null : () => _pickBirthday(context),
            )),
        _Label('gender'.tr),
        Obx(() => Wrap(spacing: 8, runSpacing: 8, children: [
              for (final g in Gender.values)
                Choice(label: 'gender_${g.name}'.tr, selected: form.gender.value == g, onTap: () => form.gender.value = g),
            ])),
        Padding(padding: const EdgeInsets.only(top: 6), child: Text('gender_private'.tr, style: context.text.bodySmall)),
        if (!short) _Label('bio'.tr, hint: 'optional'.tr),
        if (!short) TextField(controller: form.bio, maxLength: 300, minLines: 2, maxLines: 5, textCapitalization: TextCapitalization.sentences, decoration: InputDecoration(hintText: 'bio_hint'.tr)),
      ]);
}

class LikesFields extends StatelessWidget {
  const LikesFields(this.form, {super.key});
  final ProfileForm form;

  @override
  Widget build(BuildContext context) {
    final lists = sl<CatalogueStore>();
    Widget choices(List<CatalogueItem> items, RxSet<int> chosen, int limit) => Obx(() => Wrap(spacing: 8, runSpacing: 8, children: [
          for (final item in items)
            Choice(
              label: lists.label(item), selected: chosen.contains(item.id),
              onTap: () => chosen.contains(item.id) ? chosen.remove(item.id) : (chosen.length < limit ? chosen.add(item.id) : null),
            ),
        ]));
    return Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
      _Label('interests'.tr, hint: 'interests_limit'.tr),
      choices(lists.data.interests, form.interests, 10),
    ]);
  }
}

class PreferenceFields extends StatelessWidget {
  const PreferenceFields(this.form, {super.key});
  final ProfileForm form;

  @override
  Widget build(BuildContext context) => Obx(() {
        final p = form.preferences.value;
        void set(Preferences next) => form.preferences.value = next;
        return Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
          _Label('purpose'.tr),
          for (final purpose in Purpose.values)
            Padding(
              padding: const EdgeInsets.only(bottom: 7),
              child: PurposeTile(
                purpose, selected: p.purposes.contains(purpose), many: true,
                onTap: () => set(p.copyWith(purposes: p.purposes.contains(purpose) ? ({...p.purposes}..remove(purpose)) : {...p.purposes, purpose})),
              ),
            ),
          _Label('who_to_meet'.tr),
          WhoToMeet(p, set),
          _Label('age_range'.tr, hint: 'age_between'.trParams({'min': Format.number(p.minAge), 'max': '${Format.number(p.maxAge.clamp(18, 70))}${p.maxAge >= 70 ? '+' : ''}'})),
          RangeSlider(
            min: 18, max: 70, divisions: 52,
            values: RangeValues(p.minAge.clamp(18, 70).toDouble(), p.maxAge.clamp(18, 70).toDouble()),
            onChanged: (v) => set(p.copyWith(minAge: v.start.round(), maxAge: v.end.round() == 70 ? 99 : v.end.round())),
          ),
        ]);
      });
}

/// Setup on one screen: a few taps, nothing to type. The rest has good defaults and can be changed later.
class LookingFields extends StatelessWidget {
  const LookingFields(this.form, {super.key});
  final ProfileForm form;

  @override
  Widget build(BuildContext context) => Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
        _Label('purpose'.tr),
        Obx(() {
          final p = form.preferences.value;
          return Wrap(spacing: 8, runSpacing: 8, children: [
            for (final purpose in Purpose.values)
              Choice(
                label: purpose.label, icon: purpose.icon, selected: p.purposes.contains(purpose),
                onTap: () => form.preferences.value = p.copyWith(purposes: p.purposes.contains(purpose) ? ({...p.purposes}..remove(purpose)) : {...p.purposes, purpose}),
              ),
          ]);
        }),
        _Label('who_to_meet'.tr),
        Obx(() => WhoToMeet(form.preferences.value, (next) => form.preferences.value = next)),
        LikesFields(form),
      ]);
}

class WhoToMeet extends StatelessWidget {
  const WhoToMeet(this.p, this.set, {super.key});
  final Preferences p;
  final ValueChanged<Preferences> set;

  @override
  Widget build(BuildContext context) {
    final everyone = p.men && p.women && p.others;
    return Wrap(spacing: 8, runSpacing: 8, children: [
        Choice(label: 'everyone'.tr, selected: everyone, onTap: () => set(p.copyWith(men: true, women: true, others: true))),
        // From "Everyone", a tap picks just that group.
        Choice(label: 'men'.tr, selected: !everyone && p.men, onTap: () => set(everyone ? p.copyWith(women: false, others: false) : p.copyWith(men: !p.men))),
        Choice(label: 'women'.tr, selected: !everyone && p.women, onTap: () => set(everyone ? p.copyWith(men: false, others: false) : p.copyWith(women: !p.women))),
        Choice(label: 'others'.tr, selected: !everyone && p.others, onTap: () => set(everyone ? p.copyWith(men: false, women: false) : p.copyWith(others: !p.others))),
      ]);
  }
}

class PurposeTile extends StatelessWidget {
  const PurposeTile(this.purpose, {super.key, required this.selected, required this.onTap, this.many = false});
  final Purpose purpose;
  final bool selected, many;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    return Semantics(
      selected: selected, button: true,
      child: Material(
        color: selected ? c.warnBg : c.card,
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14), side: BorderSide(color: selected ? c.tea : c.line, width: selected ? 1.6 : 1)),
        clipBehavior: Clip.antiAlias,
        child: InkWell(
          onTap: onTap,
          child: Padding(
            padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 9),
            child: Row(children: [
              Icon(purpose.icon, color: c.teaText, size: 22),
              const SizedBox(width: 12),
              Expanded(
                child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                  Text(purpose.label, style: context.text.titleSmall),
                  Text(purpose.hint, style: context.text.bodySmall),
                ]),
              ),
              if (selected) Icon(LucideIcons.check, size: 20, color: c.teaText) else if (many) Icon(LucideIcons.plus, size: 18, color: c.soft),
            ]),
          ),
        ),
      ),
    );
  }
}

/// Picks, shrinks and uploads the profile photo.
Future<bool> changePhoto(BuildContext context) async {
  final session = sl<Session>(), before = session.picked.value;
  if (before != null && before.url == null) return false; // one is still being sent
  final choice = await showSheet<String>(context, title: 'setup_photo'.tr, hint: 'setup_photo_hint'.tr, children: [
    for (final (key, icon) in [('take_photo', LucideIcons.camera), ('choose_photo', LucideIcons.image)])
      ListTile(contentPadding: EdgeInsets.zero, leading: Icon(icon, color: context.colors.teaText), title: Text(key.tr), onTap: () => Navigator.pop(context, key)),
  ]);
  if (choice == null) return false;

  final Uint8List? bytes;
  try {
    bytes = await _pick(choice == 'take_photo' ? ImageSource.camera : ImageSource.gallery);
  } catch (_) {
    Toast.error('photo_failed'.tr);
    return false;
  }
  if (bytes == null) return false;

  final photo = bytes;
  final Me me;
  session.picked.value = (bytes: photo, url: null);
  try {
    me = await sl<AccountRepository>().uploadPhoto(photo);
    session.picked.value = (bytes: photo, url: me.photoUrl);
    session.update(me);
  } on ApiException catch (e) {
    session.picked.value = before; // not accepted: back to the photo from before
    if (e.code != 'photo_refused' || !context.mounted) {
      Toast.error(e);
      return false;
    }
    // Say what was wrong, and offer the choice again.
    final again = await ask(context, title: 'photo_refused'.tr, body: e.message, yes: 'photo_other'.tr);
    return again && context.mounted && await changePhoto(context);
  }
  sl<Tracker>().event('photo');
  if (me.nextStep == VerifyStep.none) Toast.success((me.photoStatus == 'approved' ? 'photo_approved' : 'photo_sent').tr);
  return true;
}

Future<Uint8List?> _pick(ImageSource source) async {
  final file = await ImagePicker().pickImage(source: source, maxWidth: 1440, maxHeight: 1440, imageQuality: 86, preferredCameraDevice: CameraDevice.front);
  return file?.readAsBytes();
}

/// Your own photo. A new one shows right away, with a turning ring while it is being sent.
class MyFace extends StatelessWidget {
  const MyFace(this.me, {super.key, required this.size, this.radius});
  final Me me;
  final double size;
  final double? radius;

  @override
  Widget build(BuildContext context) => Obx(() {
        final picked = sl<Session>().picked.value;
        final sending = picked != null && picked.url == null;
        return Stack(alignment: Alignment.center, children: [
          Face(name: me.name, url: me.photoUrl, bytes: sl<Session>().pickedPhoto, size: size, radius: radius),
          if (sending) ...[
            Container(width: size, height: size, decoration: BoxDecoration(color: Colors.black38, borderRadius: BorderRadius.circular(radius ?? size * .32))),
            SizedBox.square(dimension: size * .28, child: const CircularProgressIndicator(strokeWidth: 3, color: Colors.white)),
          ],
        ]);
      });
}

/// Your photo with its status. A tap shows it on the whole screen, the camera changes it.
class PhotoPicker extends StatelessWidget {
  const PhotoPicker({super.key, this.size = 104});
  final double size;

  @override
  Widget build(BuildContext context) => Obx(() {
        final c = context.colors;
        final me = sl<Session>().me.value;
        if (me == null) return SizedBox(height: size);
        final (note, tone) = switch (me.verification) {
          Verification.approved when me.nextStep == VerifyStep.none => ('verified', Tone.good),
          Verification.approved => ('verify_new_photo', Tone.warn),
          Verification.review when me.nextStep == VerifyStep.none => ('photo_pending', Tone.warn),
          Verification.rejected => ('photo_rejected', Tone.bad),
          _ => ('not_verified', Tone.neutral),
        };
        final hasPhoto = me.photoUrl != null || sl<Session>().pickedPhoto != null;
        void change() => me.isVerified && me.nextStep == VerifyStep.none ? changePhoto(context) : Get.toNamed<void>(Routes.verify);
        return Column(mainAxisSize: MainAxisSize.min, children: [
          SizedBox(
            width: size + 10, height: size + 5, // the camera sticks out a little
            child: Stack(alignment: Alignment.topCenter, children: [
              Semantics(
                button: true, label: (hasPhoto ? 'view_photo' : 'setup_photo').tr,
                child: InkWell(
                  onTap: hasPhoto ? () => viewPhoto(context, name: me.name, url: me.photoUrl, bytes: sl<Session>().pickedPhoto) : change,
                  borderRadius: BorderRadius.circular(size * .32),
                  child: MyFace(me, size: size),
                ),
              ),
              Positioned(
                right: 0, bottom: 0,
                child: Semantics(
                  button: true, label: 'setup_photo'.tr,
                  child: GestureDetector(
                    onTap: change, behavior: HitTestBehavior.opaque,
                    child: Padding(
                      padding: const EdgeInsets.only(left: 12, top: 12), // easier to hit than it looks
                      child: Container(
                        padding: const EdgeInsets.all(7),
                        decoration: BoxDecoration(color: c.tea, shape: BoxShape.circle, border: Border.all(color: c.page, width: 2.5)),
                        child: const Icon(LucideIcons.camera, size: 16, color: Color(0xFF2A160B)),
                      ),
                    ),
                  ),
                ),
              ),
            ]),
          ),
          Padding(padding: const EdgeInsets.only(top: 10), child: StatusPill(note.tr, tone)),
        ]);
      });
}
