import 'package:get/get.dart' hide ContextExtensionss;
import 'package:lucide_icons_flutter/lucide_icons.dart';
import 'package:material_ui/material_ui.dart';

import '../../app/di.dart';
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

class MeetupsPage extends StatefulWidget {
  const MeetupsPage({super.key});

  @override
  State<MeetupsPage> createState() => _MeetupsPageState();
}

class _MeetupsPageState extends State<MeetupsPage> {
  MeetupStatus _status = MeetupStatus.upcoming;

  static final _sample = Meetup.fromJson({
    'id': 0, 'people': [{'id': '', 'name': 'Sample Person'}], 'purpose': 'friendship', 'status': 'completed', 'starts_at': '2030-01-01T10:00:00Z', 'venue_name': 'A Chiya Spot',
  });

  @override
  Widget build(BuildContext context) => Obx(() => sl<Session>().isMember
      ? _list(context)
      : Column(children: [TabHeader('tab_meetups'.tr), Expanded(child: GuestView(title: 'guest_meetups'.tr, body: 'guest_meetups_body'.tr))]));

  Widget _list(BuildContext context) {
    final status = _status;
    return Column(children: [
      TabHeader('tab_meetups'.tr),
      Padding(
        padding: const EdgeInsets.fromLTRB(14, 0, 14, 8),
        child: Segments(labels: [for (final s in MeetupStatus.values) 'status_${s.name}'.tr], selected: status.index, onChanged: (i) => setState(() => _status = MeetupStatus.values[i])),
      ),
      Expanded(
        child: PagedList<Meetup>(
          key: ValueKey(status),
          controller: Get.put(PagedController<Meetup>((page) => sl<MeetupRepository>().list(status, page), refreshOn: [sl<Pulse>().meetups]), tag: status.name, permanent: true),
          wideColumns: 2, builder: _MeetupCard.new, sample: _MeetupCard(_sample),
          empty: StateView(
            anim: Anim.empty, title: 'empty_${status.name}'.tr, body: 'empty_${status.name}_body'.tr,
            action: status == MeetupStatus.upcoming ? 'go_discover'.tr : null, onAction: () => ShellController.to.open(0),
          ),
        ),
      ),
    ]);
  }
}

class _MeetupCard extends StatelessWidget {
  const _MeetupCard(this.meetup);
  final Meetup meetup;

  @override
  Widget build(BuildContext context) {
    final c = context.colors, m = meetup, day = m.startsAt;
    final upcoming = m.status == MeetupStatus.upcoming;
    return Panel(
      padding: const EdgeInsets.all(12),
      onTap: () => Get.toNamed<void>(Routes.meetup, arguments: m.id),
      child: Row(children: [
        Container(
          width: 58, padding: const EdgeInsets.symmetric(vertical: 9),
          decoration: BoxDecoration(color: upcoming ? c.brand : c.sunk, borderRadius: BorderRadius.circular(13)),
          child: Column(children: [
            for (final (text, style) in [(Format.weekday(day), context.text.labelSmall), (Format.dayOfMonth(day), context.text.titleLarge), (Format.month(day), context.text.labelSmall)])
              Text(text, maxLines: 1, style: style?.copyWith(height: 1.15, color: upcoming ? c.onBrand : (style == context.text.titleLarge ? c.ink : c.soft))),
          ]),
        ),
        const SizedBox(width: 12),
        Expanded(
          child: Column(crossAxisAlignment: CrossAxisAlignment.start, spacing: 1, children: [
            Text(m.person.name, style: context.text.titleSmall, maxLines: 1, overflow: TextOverflow.ellipsis),
            InfoLine(LucideIcons.clock3, '${Format.time(day)}, ${m.purpose.label}'),
            InfoLine(LucideIcons.mapPin, m.venueName),
            if (m.newTime case final n?) Padding(padding: const EdgeInsets.only(top: 5), child: Tag((n.byMe ? 'new_time_sent_tag' : 'new_time_tag').tr, icon: LucideIcons.clock3, highlight: !n.byMe)),
            if (m.status == MeetupStatus.completed && m.rating == null) Padding(padding: const EdgeInsets.only(top: 5), child: Tag('feedback'.tr, icon: LucideIcons.star, highlight: true)),
          ]),
        ),
        const SizedBox(width: 8),
        Face(name: m.person.name, url: m.person.photoUrl, size: 46),
      ]),
    );
  }
}
