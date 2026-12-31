import 'package:get/get.dart' hide ContextExtensionss;
import 'package:lucide_icons_flutter/lucide_icons.dart';
import 'package:material_ui/material_ui.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../app/di.dart';
import '../../app/member_gate.dart';
import '../../app/routes.dart';
import '../../core/services/pulse.dart';
import '../../core/theme/colors.dart';
import '../../core/utils/format.dart';
import '../../core/widgets/common.dart';
import '../../core/widgets/detail_view.dart';
import '../../core/widgets/page_parts.dart';
import '../../core/widgets/sheets.dart';
import '../../core/widgets/toast.dart';
import '../../data/models/models.dart';
import '../../data/repositories/repositories.dart';
import '../invitations/invitation_actions.dart';
import '../people/person_actions.dart';
import 'plan_panel.dart';

class MeetupPage extends StatelessWidget {
  const MeetupPage({super.key, required this.id});
  final int id;

  @override
  Widget build(BuildContext context) => DetailView<Meetup>(
        title: 'meetup'.tr, load: () => sl<MeetupRepository>().one(id), refreshOn: [sl<Pulse>().meetups],
        builder: (context, m, update) {
          final c = context.colors;
          return Scaffold(
            appBar: AppBar(title: Text('meetup'.tr), actions: [if (m.person.isAvailable) PersonMenu(m.person, meetupId: m.id)]),
            body: PageBody(children: [
              Panel(child: PersonLine(m.person, size: 62, hint: m.purpose.label, trailing: StatusPill.meetup(m.status), onTap: m.person.isAvailable ? () => Get.toNamed<void>(Routes.person, arguments: m.person) : null)),
              if (m.status == MeetupStatus.cancelled)
                Panel(
                  color: c.badBg,
                  child: Text([m.cancelledByMe ? 'you_cancelled'.tr : 'they_cancelled'.trParams({'name': m.person.firstName}), if (m.cancelReason != null) '“${m.cancelReason}”'].join('\n'), style: context.text.bodyMedium?.copyWith(color: c.bad)),
                ),
              if (m.status == MeetupStatus.completed) m.rating == null ? _FeedbackForm(m, onSent: update) : Panel(color: c.goodBg, child: InfoLine(LucideIcons.check, 'feedback_given'.trParams({'rating': Format.number(m.rating!)}), color: c.good, strong: true, maxLines: 2)),
              if (m.newTime != null) _NewTime(m),
              PlanPanel(startsAt: m.startsAt, venueName: m.venueName, venue: m.venue),
              if (m.status == MeetupStatus.upcoming) SafetyTips(plan: m),
            ]),
            bottomNavigationBar: m.status == MeetupStatus.upcoming ? ActionBar(children: [
              Expanded(child: BusyButton(label: 'cancel_meetup'.tr, outlined: true, danger: true, onPressed: () => _cancel(context, m))),
              if (m.canChangeTime) Expanded(child: BusyButton(label: 'change_time'.tr, outlined: true, onPressed: () => _changeTime(context, m))),
            ]) : null,
          );
        },
      );

  Future<void> _changeTime(BuildContext context, Meetup m) => askForTime(
        context, now: m.startsAt, venue: m.venue, hint: 'change_time_hint'.trParams({'name': m.person.firstName}),
        send: (time) => sl<MeetupRepository>().suggestTime(m.id, time),
      );

  Future<void> _cancel(BuildContext context, Meetup meetup) async {
    final reason = TextEditingController();
    final sure = await showSheet<bool>(
      context, title: 'cancel_ask'.tr,
      children: [TextField(controller: reason, maxLength: 200, minLines: 1, maxLines: 3, decoration: InputDecoration(hintText: 'cancel_reason'.tr))],
      footer: Builder(
        builder: (context) => Row(spacing: 9, children: [
          Expanded(child: OutlinedButton(onPressed: () => Navigator.pop(context, false), child: Text('keep_it'.tr))),
          Expanded(child: BusyButton(label: 'cancel_meetup'.tr, danger: true, onPressed: () async => Navigator.pop(context, true))),
        ]),
      ),
    );
    if (sure != true) return;
    if (await attempt(() => sl<MeetupRepository>().cancel(meetup.id, reason.text.trim())) != null) Toast.success('meetup_cancelled'.tr);
    sl<Pulse>().everything();
  }
}

/// A suggested time that waits for an answer. The agreed time stays below it, unchanged.
class _NewTime extends StatelessWidget {
  const _NewTime(this.meetup);
  final Meetup meetup;

  Future<void> _answer(Future<Meetup> Function() call, String done) async {
    if (await attempt(call) != null) Toast.success(done.tr);
    sl<Pulse>().everything(); // also after a refusal: the suggestion may be gone
  }

  Future<void> _agree() async {
    if (await ensureMember(AskFor.answer)) await _answer(() => sl<MeetupRepository>().agreeToTime(meetup.id, meetup.newTime!.startsAt), 'time_agreed');
  }

  @override
  Widget build(BuildContext context) {
    final c = context.colors, mine = meetup.newTime!.byMe, name = {'name': meetup.person.firstName};
    Future<void> keep() => _answer(() => sl<MeetupRepository>().keepTime(meetup.id), 'time_kept');
    return Panel(
      color: c.warnBg,
      child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
        InfoLine(LucideIcons.clock3, mine ? 'new_time_waiting'.tr : 'new_time_yours'.trParams(name), color: c.warn, strong: true, maxLines: 2),
        const SizedBox(height: 6),
        Text(Format.when(meetup.newTime!.startsAt), style: context.text.titleLarge),
        Text((mine ? 'new_time_until_they' : 'new_time_until_you').trParams(name), style: context.text.bodySmall),
        const SizedBox(height: 11),
        if (mine)
          BusyButton(label: 'take_back'.tr, outlined: true, onPressed: keep)
        else
          Row(spacing: 9, children: [
            Expanded(child: BusyButton(label: 'keep_time'.tr, outlined: true, onPressed: keep)),
            Expanded(child: BusyButton(label: 'agree'.tr, onPressed: _agree)),
          ]),
      ]),
    );
  }
}

/// The four rules, and the police number one tap away.
class SafetyTips extends StatelessWidget {
  const SafetyTips({super.key, this.plan});
  final Meetup? plan;

  /// Opens the phone's own messages with the plan written out; the person picks who gets it.
  static Future<void> _tellFriend(Meetup m) async {
    final text = 'tell_friend_text'.trParams({'name': m.person.firstName, 'when': Format.when(m.startsAt), 'place': m.venueName});
    await attempt(() => launchUrl(Uri.parse('sms:?body=${Uri.encodeComponent(text)}')));
  }

  static const _icons = [LucideIcons.users, LucideIcons.messageCircle, LucideIcons.coffee, LucideIcons.doorOpen];

  @override
  Widget build(BuildContext context) => Panel(
        child: Column(crossAxisAlignment: CrossAxisAlignment.start, spacing: 9, children: [
          Row(children: [
            Expanded(child: Text('stay_safe'.tr, style: context.text.titleMedium)),
            TextButton.icon(style: TextButton.styleFrom(padding: const EdgeInsets.only(left: 10)), onPressed: () => launchUrl(Uri.parse('tel:100')), icon: const Icon(LucideIcons.phone, size: 17), label: Text('call_police'.tr)),
          ]),
          for (final (i, icon) in _icons.indexed) InfoLine(icon, 'safety_${i + 1}'.tr, color: context.colors.ink, maxLines: 3),
          if (plan case final m?) SizedBox(width: double.infinity, child: OutlinedButton.icon(onPressed: () => _tellFriend(m), icon: const Icon(LucideIcons.messageCircle, size: 17), label: Text('tell_friend'.tr))),
        ]),
      );
}

class _FeedbackForm extends StatefulWidget {
  const _FeedbackForm(this.meetup, {required this.onSent});
  final Meetup meetup;
  final ValueChanged<Meetup> onSent;

  @override
  State<_FeedbackForm> createState() => _FeedbackFormState();
}

class _FeedbackFormState extends State<_FeedbackForm> {
  final _note = TextEditingController();
  int _rating = 0;
  bool _safe = true;

  @override
  void dispose() {
    _note.dispose();
    super.dispose();
  }

  Future<void> _send() async {
    if (_rating == 0) return Toast.info('missing_fields'.trParams({'fields': 'feedback'.tr}));
    final page = context, person = widget.meetup.person, id = widget.meetup.id;
    final navigator = Navigator.of(page);
    final result = await attempt(() => sl<MeetupRepository>().feedback(id, rating: _rating, feltSafe: _safe, note: _note.text.trim()));
    if (result == null) return;
    Toast.success('feedback_thanks'.tr);
    final unsafe = !_safe && person.isAvailable;
    widget.onSent(result);
    sl<Pulse>().meetups.value++;
    if (unsafe && navigator.mounted) {
      final report = await ask(navigator.context, title: 'report_too'.trParams({'name': person.firstName}), body: 'report_private'.tr, yes: 'report'.tr, no: 'not_now'.tr, danger: true);
      if (report && navigator.mounted) await reportPerson(navigator.context, person, meetupId: id, reason: 'felt_unsafe');
    }
  }

  @override
  Widget build(BuildContext context) {
    return Panel(
      child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
        SectionTitle('feedback'.tr, hint: 'feedback_private'.tr),
        CupRating(value: _rating, onChanged: (v) => setState(() => _rating = v)),
        SwitchListTile(contentPadding: EdgeInsets.zero, value: _safe, onChanged: (v) => setState(() => _safe = v), title: Text('felt_safe'.tr, style: context.text.titleSmall)),
        TextField(controller: _note, maxLength: 500, minLines: 1, maxLines: 4, decoration: InputDecoration(hintText: 'feedback_note'.tr)),
        const SizedBox(height: 4),
        BusyButton(label: 'send_feedback'.tr, onPressed: _send),
      ]),
    );
  }
}
