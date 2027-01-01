import 'package:flutter/foundation.dart';
import 'package:flutter/services.dart';
import 'package:get/get.dart' hide ContextExtensionss;
import 'package:lucide_icons_flutter/lucide_icons.dart';
import 'package:material_ui/material_ui.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../app/di.dart';
import '../../app/member_gate.dart';
import '../../app/routes.dart';
import '../../core/services/catalogue_store.dart';
import '../../core/services/session.dart';
import '../../core/services/tracker.dart';
import '../../core/theme/colors.dart';
import '../../core/utils/format.dart';
import '../../core/widgets/common.dart';
import '../../core/widgets/guest_view.dart';
import '../../core/widgets/page_parts.dart';
import '../../core/widgets/sheets.dart';
import '../../data/models/models.dart';
import '../../core/widgets/toast.dart';
import '../legal/legal_page.dart';
import '../setup/profile_form.dart';

class ProfilePage extends StatelessWidget {
  const ProfilePage({super.key});

  /// The page of the app in the store of this phone.
  static String? get _store => sl<CatalogueStore>().data.store(defaultTargetPlatform == TargetPlatform.iOS ? 'ios' : 'android');

  Future<void> _review(String link) async {
    sl<Tracker>().event('rate');
    final page = defaultTargetPlatform == TargetPlatform.iOS ? '$link?action=write-review' : link;
    try {
      if (await launchUrl(Uri.parse(page), mode: LaunchMode.externalApplication)) return;
    } on PlatformException {
      // No store and no browser on this phone.
    }
    Toast.info('store_failed'.tr);
  }

  Future<void> _delete(BuildContext context) async {
    if (!await ask(context, title: 'delete_ask'.tr, body: 'delete_body'.tr, yes: 'delete_confirm'.tr, no: 'keep_it'.tr, danger: true)) return;
    final done = await attempt(() async {
      await sl<Session>().deleteAccount();
      return true;
    });
    if (done == true) Toast.success('account_deleted'.tr);
  }

  @override
  Widget build(BuildContext context) => Obx(() {
        final me = sl<Session>().me.value;
        final member = me != null && me.isComplete;
        final lists = sl<CatalogueStore>();
        Widget row(IconData icon, String title, String route, {String? hint}) => MenuRow(icon, title.tr, hint: hint, onTap: () => Get.toNamed<void>(route));
        return SingleChildScrollView(
          padding: const EdgeInsets.fromLTRB(14, 0, 14, 22),
          child: PageWidth(
            child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, spacing: 12, children: [
              const SizedBox(height: 4),
              if (!member) const _GuestPanel() else Panel(
                padding: const EdgeInsets.fromLTRB(16, 18, 16, 16),
                child: Column(children: [
                  const PhotoPicker(),
                  const SizedBox(height: 12),
                  Text(me.age == null ? me.name : '${me.name}, ${Format.number(me.age!)}', textAlign: TextAlign.center, style: context.text.headlineSmall),
                  if (me.bio != null) Padding(padding: const EdgeInsets.only(top: 8), child: Text(me.bio!, textAlign: TextAlign.center, style: context.text.bodyMedium)),
                  if (me.interestIds.isNotEmpty) ...[
                    const SizedBox(height: 12),
                    Wrap(alignment: WrapAlignment.center, spacing: 6, runSpacing: 6, children: [for (final name in lists.names(lists.data.interests, me.interestIds)) Tag(name)]),
                  ],
                  const SizedBox(height: 14),
                  if (!me.isVerified || me.nextStep != VerifyStep.none) Padding(
                    padding: const EdgeInsets.only(bottom: 9),
                    child: SizedBox(width: double.infinity, child: FilledButton.icon(onPressed: () => Get.toNamed<void>(Routes.verify), icon: const Icon(LucideIcons.scanFace, size: 18), label: Text((me.nextStep == VerifyStep.none ? 'verify_waiting' : 'verify_short').tr))),
                  ),
                  SizedBox(width: double.infinity, child: OutlinedButton.icon(onPressed: () => Get.toNamed<void>(Routes.editProfile), icon: const Icon(LucideIcons.pencil, size: 17), label: Text('edit_profile'.tr))),
                ]),
              ),
              if (member) RowGroup(children: [
                row(LucideIcons.slidersHorizontal, 'preferences', Routes.preferences, hint: me.preferences.purposes.map((p) => p.label).join(', ')),
                row(LucideIcons.coffee, 'chiya_personality', Routes.personality, hint: lists.teaName(me.teas.favourite)),
              ]),
              RowGroup(children: [
                if (member) row(LucideIcons.eye, 'privacy', Routes.privacy),
                row(LucideIcons.shieldCheck, 'safety', Routes.safety),
                row(LucideIcons.settings, 'settings', Routes.settings),
                row(LucideIcons.circleQuestionMark, 'help', Routes.help),
              ]),
              RowGroup(children: [
                if (_store case final link?) MenuRow(LucideIcons.star, 'rate_app'.tr, hint: 'rate_app_row'.tr, onTap: () => _review(link)),
                row(LucideIcons.mail, 'contact', Routes.contact, hint: 'contact_row'.tr),
              ]),
              RowGroup(children: [
                MenuRow(LucideIcons.fileText, 'terms'.tr, onTap: Legal.terms.open),
                MenuRow(LucideIcons.lock, 'privacy_policy'.tr, onTap: Legal.privacy.open),
                if (me != null) MenuRow(LucideIcons.trash2, 'delete_account'.tr, danger: true, trailing: const SizedBox(), onTap: () => _delete(context)),
              ]),
              if (me != null) RowGroup(children: [
                MenuRow(LucideIcons.logOut, 'sign_out'.tr, trailing: const SizedBox(), onTap: () async {
                  if (await ask(context, title: 'sign_out_ask'.tr, yes: 'sign_out'.tr)) await sl<Session>().signOut();
                }),
              ]),
            ]),
          ),
        );
      });
}

/// Where your own card will be, and how to get one.
class _GuestPanel extends StatelessWidget {
  const _GuestPanel();

  @override
  Widget build(BuildContext context) => Panel(
        padding: const EdgeInsets.fromLTRB(16, 10, 16, 16),
        child: Column(children: [
          const ChiyaAnimation(Anim.steam, size: 96),
          Text('guest_profile'.tr, textAlign: TextAlign.center, style: context.text.headlineSmall),
          const SizedBox(height: 4),
          Text('guest_profile_body'.tr, textAlign: TextAlign.center, style: context.text.bodyMedium?.copyWith(color: context.colors.soft)),
          const SizedBox(height: 14),
          SizedBox(width: double.infinity, child: Obx(() => FilledButton(onPressed: join, child: Text(joinLabel)))),
        ]),
      );
}
