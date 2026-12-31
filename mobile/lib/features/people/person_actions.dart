import 'package:get/get.dart' hide ContextExtensionss;
import 'package:lucide_icons_flutter/lucide_icons.dart';
import 'package:material_ui/material_ui.dart';

import '../../app/di.dart';
import '../../app/member_gate.dart';
import '../../core/services/pulse.dart';
import '../../core/theme/colors.dart';
import '../../core/widgets/common.dart';
import '../../core/widgets/sheets.dart';
import '../../core/widgets/toast.dart';
import '../../data/models/models.dart';
import '../../data/repositories/repositories.dart';

/// Report and block, reachable wherever another person is shown.
class PersonMenu extends StatelessWidget {
  const PersonMenu(this.person, {super.key, this.meetupId, this.onBlocked});
  final Person person;
  final int? meetupId;
  final VoidCallback? onBlocked;

  @override
  Widget build(BuildContext context) => IconButton(
        tooltip: 'more'.tr, icon: const Icon(LucideIcons.ellipsisVertical),
        onPressed: () async {
          final choice = await showSheet<String>(context, title: person.name, children: [
            for (final (key, icon) in const [('report', LucideIcons.flag), ('block', LucideIcons.ban)])
              ListTile(contentPadding: EdgeInsets.zero, leading: Icon(icon, color: context.colors.bad), title: Text(key.tr), onTap: () => Navigator.pop(context, key)),
          ]);
          if (choice == null || !await ensureMember(AskFor.report) || !context.mounted) return;
          if (choice == 'report') await reportPerson(context, person, meetupId: meetupId);
          if (choice == 'block' && context.mounted && await blockPerson(context, person)) onBlocked?.call();
        },
      );
}

Future<bool> blockPerson(BuildContext context, Person person) async {
  final sure = await ask(context, title: 'block_ask'.trParams({'name': person.firstName}), body: 'block_body'.tr, yes: 'block'.tr, danger: true);
  if (!sure) return false;
  final done = await attempt(() async {
    await sl<PeopleRepository>().block(person.id);
    return true;
  });
  if (done != true) return false;
  sl<Pulse>().everything();
  Toast.success('blocked_done'.trParams({'name': person.firstName}));
  return true;
}

Future<void> reportPerson(BuildContext context, Person person, {int? meetupId, String? reason}) async {
  const reasons = ['fake_profile', 'harassment', 'inappropriate', 'underage', 'felt_unsafe', 'other'];
  final details = TextEditingController();
  var chosen = reason;
  await showSheet<void>(
    context, title: 'report_name'.trParams({'name': person.firstName}), hint: 'report_private'.tr,
    children: [
      StatefulBuilder(
        builder: (_, redraw) => Wrap(spacing: 8, runSpacing: 8, children: [
          for (final r in reasons) Choice(label: 'reason_$r'.tr, selected: chosen == r, onTap: () => redraw(() => chosen = r)),
        ]),
      ),
      const SizedBox(height: 14),
      TextField(controller: details, maxLength: 500, minLines: 2, maxLines: 5, decoration: InputDecoration(hintText: 'report_details'.tr)),
    ],
    footer: Builder(
      builder: (context) => SizedBox(
        width: double.infinity,
        child: BusyButton(
          label: 'send_report'.tr, danger: true,
          onPressed: () async {
            if (chosen == null) return Toast.info('missing_fields'.trParams({'fields': 'report'.tr}));
            final sent = await attempt(() async {
              await sl<PeopleRepository>().report(person.id, chosen!, details.text.trim(), meetupId: meetupId);
              return true;
            });
            if (sent == true && context.mounted) {
              Navigator.pop(context);
              Toast.success('report_thanks'.tr);
            }
          },
        ),
      ),
    ),
  );
}
