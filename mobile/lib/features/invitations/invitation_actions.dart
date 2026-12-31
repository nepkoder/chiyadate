import 'package:get/get.dart' hide ContextExtensionss;
import 'package:material_ui/material_ui.dart';

import '../../app/di.dart';
import '../../app/member_gate.dart';
import '../../app/routes.dart';
import '../../core/services/pulse.dart';
import '../../core/theme/colors.dart';
import '../../core/utils/format.dart';
import '../../core/widgets/common.dart';
import '../../core/widgets/sheets.dart';
import '../../core/widgets/time_picker.dart';
import '../../core/widgets/toast.dart';
import '../../data/models/models.dart';
import '../../data/repositories/repositories.dart';

final _repo = sl<InvitationRepository>();

void _changed() => sl<Pulse>().everything();

Future<void> acceptInvitation(BuildContext context, Invitation invitation) async {
  if (!await ensureMember(AskFor.answer)) return;
  final meetup = await attempt(() => _repo.accept(invitation.id));
  if (meetup == null) return _changed(); // it may have expired meanwhile
  _changed();
  if (!context.mounted) return;
  final open = await showSheet<bool>(
    context,
    title: (meetup.purpose == Purpose.romantic ? 'confirmed_title' : 'confirmed_plain').tr,
    hint: 'confirmed_body'.trParams({'name': meetup.person.firstName}),
    children: [
      const Center(child: ChiyaAnimation(Anim.cheers, size: 150, repeat: false)),
      Text(Format.when(meetup.startsAt), textAlign: TextAlign.center, style: context.text.titleMedium),
      Text(meetup.venueName, textAlign: TextAlign.center, style: context.text.bodyMedium),
    ],
    footer: Builder(
      builder: (context) => Row(spacing: 9, children: [
        Expanded(child: OutlinedButton(onPressed: () => Navigator.pop(context, false), child: Text('close'.tr))),
        Expanded(child: FilledButton(onPressed: () => Navigator.pop(context, true), child: Text('see_meetup'.tr))),
      ]),
    ),
  );
  if (open == true) await Get.toNamed<void>(Routes.meetup, arguments: meetup.id);
}

Future<void> declineInvitation(BuildContext context, Invitation invitation) async {
  if (!await ask(context, title: 'decline_ask'.tr, body: 'decline_body'.trParams({'name': invitation.person.firstName}), yes: 'decline'.tr, danger: true)) return;
  if (await attempt(() => _repo.decline(invitation.id)) != null) Toast.success('invitation_declined'.tr);
  _changed();
}

Future<void> withdrawInvitation(BuildContext context, Invitation invitation) async {
  if (!await ask(context, title: 'withdraw_ask'.tr, yes: 'withdraw'.tr, danger: true)) return;
  if (await attempt(() => _repo.withdraw(invitation.id)) != null) Toast.success('invitation_withdrawn'.tr);
  _changed();
}

Future<void> suggestTime(BuildContext context, Invitation invitation) =>
    askForTime(context, now: invitation.startsAt, venue: invitation.venue, send: (time) => _repo.suggest(invitation.id, time));

/// One sheet for every new time: for an invitation, and for a meetup that was already agreed.
Future<void> askForTime(BuildContext context, {required DateTime now, required Venue? venue, required Future<Object?> Function(DateTime time) send, String? hint}) async {
  if (!await ensureMember(AskFor.answer) || !context.mounted) return;
  DateTime? chosen;
  await showSheet<void>(
    context, title: 'suggest_title'.tr, hint: hint ?? Format.when(now),
    children: [StatefulBuilder(builder: (_, redraw) => DayTimePicker(value: chosen, isOpen: venue?.isOpenAt, onChanged: (t) => redraw(() => chosen = t)))],
    footer: Builder(
      builder: (context) => SizedBox(
        width: double.infinity,
        child: BusyButton(
          label: 'send_time'.tr,
          onPressed: () async {
            if (chosen == null) return Toast.info('missing_fields'.trParams({'fields': 'when'.tr}));
            if (await attempt(() => send(chosen!)) == null) return;
            if (context.mounted) Navigator.pop(context);
            Toast.success('time_sent'.tr);
            _changed();
          },
        ),
      ),
    ),
  );
}
