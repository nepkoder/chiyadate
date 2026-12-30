import 'package:get/get.dart' hide ContextExtensionss;
import 'package:lucide_icons_flutter/lucide_icons.dart';
import 'package:material_ui/material_ui.dart';

import '../../app/di.dart';
import '../../app/routes.dart';
import '../../core/services/catalogue_store.dart';
import '../../core/services/session.dart';
import '../../core/theme/colors.dart';
import '../../core/utils/format.dart';
import '../../core/widgets/common.dart';
import '../../core/widgets/page_parts.dart';
import '../../core/widgets/sheets.dart';
import '../legal/legal_page.dart';
import '../setup/profile_form.dart';

class ProfilePage extends StatelessWidget {
  const ProfilePage({super.key});

  @override
  Widget build(BuildContext context) => Obx(() {
        final me = sl<Session>().me.value;
        if (me == null) return const SizedBox(); // signing out
        final lists = sl<CatalogueStore>();
        Widget row(IconData icon, String title, String route, {String? hint}) => MenuRow(icon, title.tr, hint: hint, onTap: () => Get.toNamed<void>(route));
        return SingleChildScrollView(
          padding: const EdgeInsets.fromLTRB(14, 0, 14, 22),
          child: PageWidth(
            child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, spacing: 12, children: [
              const SizedBox(height: 4),
              Panel(
                padding: const EdgeInsets.fromLTRB(16, 18, 16, 16),
                child: Column(children: [
                  const PhotoPicker(),
                  const SizedBox(height: 12),
                  Text(me.age == null ? me.name : '${me.name}, ${Format.number(me.age!)}', textAlign: TextAlign.center, style: context.text.headlineSmall),
                  if (me.photoStatus == 'approved') Padding(padding: const EdgeInsets.only(top: 4), child: StatusPill('photo_approved'.tr, Tone.good)),
                  if (me.bio != null) Padding(padding: const EdgeInsets.only(top: 8), child: Text(me.bio!, textAlign: TextAlign.center, style: context.text.bodyMedium)),
                  if (me.interestIds.isNotEmpty) ...[
                    const SizedBox(height: 12),
                    Wrap(alignment: WrapAlignment.center, spacing: 6, runSpacing: 6, children: [for (final name in lists.names(lists.data.interests, me.interestIds)) Tag(name)]),
                  ],
                  const SizedBox(height: 14),
                  SizedBox(width: double.infinity, child: OutlinedButton.icon(onPressed: () => Get.toNamed<void>(Routes.editProfile), icon: const Icon(LucideIcons.pencil, size: 17), label: Text('edit_profile'.tr))),
                ]),
              ),
              RowGroup(children: [
                row(LucideIcons.slidersHorizontal, 'preferences', Routes.preferences, hint: me.preferences.purposes.map((p) => p.label).join(', ')),
                row(LucideIcons.coffee, 'chiya_personality', Routes.personality, hint: lists.teaName(me.teas.favourite)),
              ]),
              RowGroup(children: [
                row(LucideIcons.eye, 'privacy', Routes.privacy),
                row(LucideIcons.shieldCheck, 'safety', Routes.safety),
                row(LucideIcons.settings, 'settings', Routes.settings),
                row(LucideIcons.circleQuestionMark, 'help', Routes.help),
              ]),
              RowGroup(children: [
                MenuRow(LucideIcons.fileText, 'terms'.tr, onTap: Legal.terms.open),
                MenuRow(LucideIcons.lock, 'privacy_policy'.tr, onTap: Legal.privacy.open),
              ]),
              RowGroup(children: [
                MenuRow(LucideIcons.logOut, 'sign_out'.tr, trailing: const SizedBox(), onTap: () async {
                  if (await ask(context, title: 'sign_out_ask'.tr, yes: 'sign_out'.tr)) await sl<Session>().signOut();
                }),
              ]),
            ]),
          ),
        );
      });
}
