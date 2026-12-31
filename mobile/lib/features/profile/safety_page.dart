import 'package:get/get.dart' hide ContextExtensionss;
import 'package:lucide_icons_flutter/lucide_icons.dart';
import 'package:material_ui/material_ui.dart';

import '../../app/di.dart';
import '../../core/services/pulse.dart';
import '../../core/services/session.dart';
import '../../core/theme/colors.dart';
import '../../core/widgets/common.dart';
import '../../core/widgets/detail_view.dart';
import '../../core/widgets/page_parts.dart';
import '../../core/widgets/paged_list.dart';
import '../../core/widgets/sheets.dart';
import '../../core/widgets/toast.dart';
import '../../data/models/models.dart';
import '../../data/repositories/repositories.dart';
import '../meetups/meetup_page.dart' show SafetyTips;

/// Safety rules and the people you blocked.
class SafetyPage extends StatelessWidget {
  const SafetyPage({super.key});

  @override
  Widget build(BuildContext context) => Scaffold(
        appBar: AppBar(title: Text('safety'.tr)),
        body: SafeArea(
          top: false,
          child: !sl<Session>().isMember ? const PageBody(children: [SafetyTips()]) : PagedList<Person>(
            controller: Get.put(PagedController<Person>((_) => sl<PeopleRepository>().blocked(), refreshOn: [sl<Pulse>().people]), tag: 'blocked'),
            header: Padding(
              padding: const EdgeInsets.fromLTRB(14, 4, 14, 0),
              child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                const SafetyTips(),
                const SizedBox(height: 18),
                Text('blocked_people'.tr, style: context.text.titleMedium),
              ]),
            ),
            builder: _blocked, sample: _blocked(Person(id: '', name: 'Sample Person')),
            empty: Padding(
              padding: const EdgeInsets.fromLTRB(14, 6, 14, 20),
              child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [InfoLine(LucideIcons.shieldCheck, 'empty_blocked'.tr, strong: true), Text('empty_blocked_body'.tr, style: context.text.bodySmall)]),
            ),
          ),
        ),
      );

  Widget _blocked(Person person) => Panel(
        padding: const EdgeInsets.all(10),
        child: PersonLine(
          person,
          trailing: BusyButton(label: 'unblock'.tr, outlined: true, onPressed: () async {
            final done = await attempt(() async {
              await sl<PeopleRepository>().unblock(person.id);
              return true;
            });
            if (done != true) return;
            sl<Pulse>().people.value++;
            Toast.success('unblocked_done'.trParams({'name': person.firstName}));
          }),
        ),
      );
}
