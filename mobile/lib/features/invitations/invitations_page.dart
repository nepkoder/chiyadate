import 'package:get/get.dart' hide ContextExtensionss;
import 'package:lucide_icons_flutter/lucide_icons.dart';
import 'package:material_ui/material_ui.dart';

import '../../app/di.dart';
import '../../app/member_gate.dart';
import '../../app/routes.dart';
import '../../core/services/pulse.dart';
import '../../core/services/session.dart';
import '../../core/theme/colors.dart';
import '../../core/utils/format.dart';
import '../../core/widgets/common.dart';
import '../../core/widgets/guest_view.dart';
import '../../core/widgets/page_parts.dart';
import '../../core/widgets/paged_list.dart';
import '../../data/models/models.dart';
import '../../data/repositories/repositories.dart';
import '../shell/shell_page.dart';
import 'invitation_actions.dart';

class InvitationsPage extends StatefulWidget {
  const InvitationsPage({super.key});

  @override
  State<InvitationsPage> createState() => _InvitationsPageState();
}

class _InvitationsPageState extends State<InvitationsPage> {
  int _box = 0;

  static final _sample = Invitation.fromJson({
    'id': 0, 'is_mine': false, 'person': {'id': '', 'name': 'Sample Person'}, 'purpose': 'friendship', 'status': 'pending', 'starts_at': '2030-01-01T10:00:00Z',
    'venue_name': 'A Chiya Spot', 'can_answer': false, 'can_withdraw': false,
  });

  @override
  Widget build(BuildContext context) => Obx(() => sl<Session>().isMember
      ? _list(context)
      : Column(children: [TabHeader('tab_invitations'.tr), Expanded(child: GuestView(title: 'guest_invitations'.tr, body: 'guest_invitations_body'.tr, reason: AskFor.answer))]));

  Widget _list(BuildContext context) {
    final sent = _box == 1, key = sent ? 'sent' : 'received';
    return Column(children: [
      TabHeader('tab_invitations'.tr),
      Padding(padding: const EdgeInsets.fromLTRB(14, 0, 14, 8), child: Segments(labels: ['received'.tr, 'sent'.tr], selected: _box, onChanged: (i) => setState(() => _box = i))),
      Expanded(
        child: PagedList<Invitation>(
          key: ValueKey(key),
          controller: Get.put(PagedController<Invitation>((page) => sl<InvitationRepository>().list(sent: sent, page: page), refreshOn: [sl<Pulse>().invitations]), tag: key, permanent: true),
          wideColumns: 2, builder: InvitationCard.new, sample: InvitationCard(_sample),
          empty: StateView(anim: Anim.empty, title: 'empty_$key'.tr, body: 'empty_${key}_body'.tr, action: 'go_discover'.tr, onAction: () => ShellController.to.open(0)),
        ),
      ),
    ]);
  }
}

class InvitationCard extends StatelessWidget {
  const InvitationCard(this.invitation, {super.key});
  final Invitation invitation;

  @override
  Widget build(BuildContext context) {
    final i = invitation;
    return Panel(
      onTap: () => Get.toNamed<void>(Routes.invitation, arguments: i.id),
      child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
        PersonLine(i.person, hint: i.purpose.label, trailing: StatusPill.invitation(i.status)),
        const SizedBox(height: 10),
        InfoLine(LucideIcons.calendar, Format.when(i.startsAt), color: context.colors.ink),
        const SizedBox(height: 3),
        InfoLine(LucideIcons.mapPin, i.venueName, color: context.colors.ink),
        if (i.timeChanged && i.status == InvitationStatus.pending) ...[
          const SizedBox(height: 8),
          Align(alignment: Alignment.centerLeft, child: Tag(i.canAnswer ? 'new_time_yours'.trParams({'name': i.person.firstName}) : 'new_time_waiting'.tr, icon: LucideIcons.clock3, highlight: true)),
        ],
        if (i.canAnswer) ...[
          const SizedBox(height: 12),
          Row(spacing: 8, children: [
            Expanded(child: OutlinedButton(onPressed: () => declineInvitation(context, i), child: OneLine('decline'.tr))),
            Expanded(child: BusyButton(label: 'accept'.tr, onPressed: () => acceptInvitation(context, i))),
          ]),
        ],
      ]),
    );
  }
}
