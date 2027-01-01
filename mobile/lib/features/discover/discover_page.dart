import 'package:get/get.dart' hide ContextExtensionss;
import 'package:lucide_icons_flutter/lucide_icons.dart';
import 'package:material_ui/material_ui.dart';

import '../../app/di.dart';
import '../../app/member_gate.dart';
import '../../app/routes.dart';
import '../../core/services/pulse.dart';
import '../../core/services/session.dart';
import '../../core/services/tracker.dart';
import '../../core/theme/colors.dart';
import '../../core/utils/format.dart';
import '../../core/widgets/common.dart';
import '../../core/widgets/guest_view.dart';
import '../../core/widgets/paged_list.dart';
import '../../data/models/models.dart';
import '../../data/repositories/repositories.dart';
import '../people/person_page.dart';
import '../setup/profile_form.dart' show MyFace;
import '../shell/shell_page.dart';
import 'filter_sheet.dart';

class DiscoverController extends PagedController<Person> {
  DiscoverController._(this.filter)
      : super((page) => sl<Session>().isVerified ? sl<PeopleRepository>().discover(filter.value, page) : sl<PeopleRepository>().guestPeople(filter.value, page),
            refreshOn: [sl<Pulse>().people, sl<Pulse>().language], membersOnly: false);
  factory DiscoverController() => DiscoverController._(const PeopleFilter().obs);

  final Rx<PeopleFilter> filter;

  @override
  void startOver() {
    if (!sl<Session>().isVerified) filter.value = filter.value.forGuests;
    super.startOver();
  }

  void apply(PeopleFilter next) {
    filter.value = next;
    if (next.count > 0) sl<Tracker>().event('filter', next.toQuery().keys.join(', '));
    items.clear();
    reload();
  }
}

class DiscoverPage extends StatelessWidget {
  const DiscoverPage({super.key});

  @override
  Widget build(BuildContext context) {
    final people = Get.put(DiscoverController(), permanent: true);
    Future<void> openFilters() async {
      final next = await showFilters(context, people.filter.value);
      if (next != null) people.apply(next);
    }

    final list = PagedList<Person>(
      controller: people, wideColumns: 2,
      builder: PersonCard.new,
      sample: PersonCard(Person(id: '', name: 'Sample Person', age: 27, bio: 'A short line about tea and hills', purposes: const [Purpose.friendship])),
      header: Column(children: [
        Padding(padding: const EdgeInsets.fromLTRB(14, 12, 14, 0), child: _Hero(onFind: openFilters)),
        const _Waiting(),
        Obx(() => sl<Session>().isVerified ? const SizedBox() : const Padding(padding: EdgeInsets.fromLTRB(14, 10, 14, 0), child: GuestNote())),
        Padding(
          padding: const EdgeInsets.fromLTRB(16, 14, 8, 2),
          child: Row(children: [
            Expanded(child: Obx(() => Text((sl<Session>().isVerified ? 'people_you_may_like' : 'people_here').tr, style: context.text.titleMedium))),
            Obx(() {
              final count = people.filter.value.count;
              return TextButton.icon(onPressed: openFilters, icon: const Icon(LucideIcons.slidersHorizontal, size: 17), label: Text(count == 0 ? 'filters'.tr : '${'filters'.tr} (${Format.number(count)})'));
            }),
          ]),
        ),
      ]),
      empty: Obx(() {
        final filtered = people.filter.value.count > 0, guest = !sl<Session>().isVerified;
        return StateView(
          anim: Anim.empty, title: 'empty_people'.tr, body: (guest ? 'empty_people_guest' : 'empty_people_body').tr,
          action: filtered ? 'clear_filters'.tr : (guest ? joinLabel : 'preferences'.tr),
          onAction: () => filtered ? people.apply(const PeopleFilter()) : (guest ? join() : Get.toNamed<void>(Routes.preferences)),
        );
      }),
    );
    return Column(children: [const _TopBar(), Expanded(child: list)]);
  }
}

/// Who is signed in, and the bell. Stays in place while the people below scroll.
class _TopBar extends StatelessWidget {
  const _TopBar();

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    return Container(
      padding: const EdgeInsets.fromLTRB(14, 6, 6, 8),
      decoration: BoxDecoration(color: c.page, border: Border(bottom: BorderSide(color: c.line))),
      child: Obx(() {
        final me = sl<Session>().me.value;
        return Row(children: [
          // The photo, name and email all open the Profile tab.
          Expanded(
            child: Semantics(
              button: true,
              child: InkWell(
                onTap: () => ShellController.to.open(4),
                borderRadius: BorderRadius.circular(16),
                child: Row(children: [
                  if (me != null)
                    MyFace(me, size: 46)
                  else
                    Container(
                      width: 46, height: 46,
                      decoration: BoxDecoration(color: c.warnBg, borderRadius: BorderRadius.circular(15)),
                      child: Icon(LucideIcons.userRound, color: c.teaText),
                    ),
                  const SizedBox(width: 11),
                  Expanded(
                    child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                      Text(me?.name ?? 'guest'.tr, maxLines: 1, overflow: TextOverflow.ellipsis, style: context.text.titleMedium?.copyWith(height: 1.2)),
                      Text(me?.email ?? 'tagline'.tr, maxLines: 1, overflow: TextOverflow.ellipsis, style: context.text.bodySmall),
                    ]),
                  ),
                ]),
              ),
            ),
          ),
          sl<Session>().isMember ? BellButton(onTap: () => Get.toNamed<void>(Routes.notifications)) : TextButton(onPressed: ensureMember, child: Text(joinLabel)),
        ]);
      }),
    );
  }
}

class _Hero extends StatelessWidget {
  const _Hero({required this.onFind});
  final VoidCallback onFind;

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    return Container(
      clipBehavior: Clip.antiAlias,
      decoration: BoxDecoration(color: c.hero, borderRadius: BorderRadius.circular(22)),
      child: Stack(children: [
        const Positioned(right: -6, top: -10, child: ChiyaAnimation(Anim.steam, size: 104)),
        Padding(
          padding: const EdgeInsets.fromLTRB(16, 15, 16, 15),
          child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
            Container(
              constraints: const BoxConstraints(minHeight: 72), // short titles must not push the buttons under the glass
              padding: const EdgeInsets.only(right: 96),
              child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                Text('hero_title'.tr, style: context.text.headlineSmall?.copyWith(color: c.onHero)),
                const SizedBox(height: 2),
                Text('hero_body'.tr, style: context.text.bodyMedium?.copyWith(color: c.onHero.withValues(alpha: .85))),
              ]),
            ),
            const SizedBox(height: 14),
            Row(spacing: 9, children: [
              Expanded(
                child: FilledButton(
                  onPressed: () => openAsMember(Routes.create, reason: AskFor.invite),
                  style: FilledButton.styleFrom(backgroundColor: c.onHero, foregroundColor: const Color(0xFF4A2814), minimumSize: const Size(0, 44)),
                  child: OneLine('create_meetup'.tr),
                ),
              ),
              Expanded(
                child: OutlinedButton(
                  onPressed: onFind,
                  style: OutlinedButton.styleFrom(backgroundColor: Colors.transparent, foregroundColor: c.onHero, side: BorderSide(color: c.onHero.withValues(alpha: .5)), minimumSize: const Size(0, 44)),
                  child: OneLine('find_people'.tr),
                ),
              ),
            ]),
          ]),
        ),
      ]),
    );
  }
}

/// The one thing worth doing first: someone is waiting for an answer.
class _Waiting extends StatelessWidget {
  const _Waiting();

  @override
  Widget build(BuildContext context) => Obx(() {
        final shell = ShellController.to, count = shell.invitations.value, c = context.colors;
        if (count == 0) return const SizedBox();
        return Padding(
          padding: const EdgeInsets.fromLTRB(14, 10, 14, 0),
          child: Panel(
            color: c.warnBg, padding: const EdgeInsets.fromLTRB(14, 12, 10, 12), onTap: () => shell.open(1),
            child: Row(children: [
              Icon(LucideIcons.mailOpen, color: c.teaText),
              const SizedBox(width: 11),
              Expanded(child: Text('waiting_invitations'.trParams({'count': Format.number(count)}), style: context.text.titleSmall)),
              Text('answer'.tr, style: context.text.titleSmall?.copyWith(color: c.teaText)),
              Icon(LucideIcons.chevronRight, size: 19, color: c.teaText),
            ]),
          ),
        );
      });
}

class PersonCard extends StatelessWidget {
  const PersonCard(this.person, {super.key});
  final Person person;

  @override
  Widget build(BuildContext context) {
    final mine = sl<Session>().me.value?.interestIds ?? const <int>[];
    final shared = person.interests.where((i) => mine.contains(i.id)).length;
    void open() => Get.toNamed<void>(Routes.person, arguments: person);
    return Panel(
      padding: const EdgeInsets.all(10), onTap: open,
      child: Row(crossAxisAlignment: CrossAxisAlignment.start, children: [
        Face(name: person.name, url: person.photoUrl, size: 100, height: 140, radius: 14),
        const SizedBox(width: 12),
        Expanded(
          child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
            Text(person.title, style: context.text.titleMedium, maxLines: 1, overflow: TextOverflow.ellipsis),
            if (person.bio != null) Text(person.bio!, maxLines: 2, overflow: TextOverflow.ellipsis, style: context.text.bodySmall),
            const SizedBox(height: 5),
            Wrap(spacing: 5, runSpacing: 5, children: [
              for (final p in person.purposes.take(shared > 0 ? 1 : 2)) Tag(p.label, icon: p.icon),
              if (shared > 0) Tag('shared_count'.trParams({'count': Format.number(shared)}), icon: LucideIcons.heart, highlight: true),
            ]),
            const SizedBox(height: 9),
            Row(spacing: 7, children: [
              Expanded(flex: 2, child: OutlinedButton(onPressed: open, style: _slim, child: OneLine('view_profile'.tr))),
              Expanded(flex: person.canInvite ? 2 : 3, child: Theme(data: Theme.of(context).copyWith(filledButtonTheme: FilledButtonThemeData(style: _slim.merge(Theme.of(context).filledButtonTheme.style)), outlinedButtonTheme: OutlinedButtonThemeData(style: _slim.merge(Theme.of(context).outlinedButtonTheme.style))), child: ConnectButton(person, short: true))),
            ]),
          ]),
        ),
      ]),
    );
  }

  static final _slim = ButtonStyle(minimumSize: const WidgetStatePropertyAll(Size(0, 40)), padding: const WidgetStatePropertyAll(EdgeInsets.symmetric(horizontal: 8)), tapTargetSize: MaterialTapTargetSize.shrinkWrap);
}
