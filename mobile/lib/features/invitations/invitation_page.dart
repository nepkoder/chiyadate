import 'package:get/get.dart' hide ContextExtensionss;
import 'package:lucide_icons_flutter/lucide_icons.dart';
import 'package:material_ui/material_ui.dart';

import '../../app/di.dart';
import '../../app/routes.dart';
import '../../core/services/pulse.dart';
import '../../core/theme/colors.dart';
import '../../core/widgets/common.dart';
import '../../core/widgets/detail_view.dart';
import '../../core/widgets/page_parts.dart';
import '../../data/models/models.dart';
import '../../data/repositories/repositories.dart';
import '../meetups/plan_panel.dart';
import '../people/person_actions.dart';
import 'invitation_actions.dart';

class InvitationPage extends StatelessWidget {
  const InvitationPage({super.key, required this.id});
  final int id;

  @override
  Widget build(BuildContext context) => DetailView<Invitation>(
        title: 'tab_invitations'.tr, load: () => sl<InvitationRepository>().one(id), refreshOn: [sl<Pulse>().invitations],
        builder: (context, i, _) => Scaffold(
          appBar: AppBar(
            title: Text((i.isMine ? 'invitation_to' : 'invitation_from').trParams({'name': i.person.firstName})),
            actions: [if (i.person.isAvailable) PersonMenu(i.person)],
          ),
          body: PageBody(children: [
            if (i.timeChanged && i.status == InvitationStatus.pending)
              Panel(color: context.colors.warnBg, padding: const EdgeInsets.all(12), child: InfoLine(LucideIcons.clock3, i.canAnswer ? 'new_time_yours'.trParams({'name': i.person.firstName}) : 'new_time_waiting'.tr, color: context.colors.warn, strong: true, maxLines: 2)),
            Panel(child: PersonLine(i.person, size: 62, hint: i.purpose.label, trailing: StatusPill.invitation(i.status), onTap: i.person.isAvailable ? () => Get.toNamed<void>(Routes.person, arguments: i.person) : null)),
            if (i.message != null) Panel(color: context.colors.sunk, child: Text('“${i.message}”', style: context.text.bodyLarge)),
            PlanPanel(startsAt: i.startsAt, venueName: i.venueName, venue: i.venue),
            if (i.meetupId != null) FilledButton(onPressed: () => Get.toNamed<void>(Routes.meetup, arguments: i.meetupId), child: Text('see_meetup'.tr)),
          ]),
          bottomNavigationBar: i.canAnswer
              ? ActionBar(children: [
                  Expanded(child: OutlinedButton(onPressed: () => declineInvitation(context, i), style: _tight, child: Text('decline'.tr, maxLines: 1, overflow: TextOverflow.ellipsis))),
                  Expanded(child: OutlinedButton(onPressed: () => suggestTime(context, i), style: _tight, child: Text('suggest_time'.tr, maxLines: 1, overflow: TextOverflow.ellipsis))),
                  Expanded(child: BusyButton(label: 'accept'.tr, onPressed: () => acceptInvitation(context, i))),
                ])
              : i.canWithdraw
                  ? ActionBar(children: [Expanded(child: OutlinedButton(onPressed: () => withdrawInvitation(context, i), child: Text('withdraw'.tr)))])
                  : null,
        ),
      );

  static final _tight = OutlinedButton.styleFrom(padding: const EdgeInsets.symmetric(horizontal: 6));
}
