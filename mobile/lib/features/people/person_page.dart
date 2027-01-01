import 'package:get/get.dart' hide ContextExtensionss;
import 'package:lucide_icons_flutter/lucide_icons.dart';
import 'package:material_ui/material_ui.dart';

import '../../app/di.dart';
import '../../app/member_gate.dart';
import '../../app/routes.dart';
import '../../core/network/api_exception.dart';
import '../../core/services/pulse.dart';
import '../../core/services/push.dart';
import '../../core/services/session.dart';
import '../../core/theme/colors.dart';
import '../../core/widgets/common.dart';
import '../../core/widgets/photo_viewer.dart';
import '../../data/models/models.dart';
import '../../data/repositories/repositories.dart';
import '../shell/shell_page.dart';
import 'person_actions.dart';

class PersonPage extends StatefulWidget {
  const PersonPage({super.key, required this.person});
  final Person person;

  @override
  State<PersonPage> createState() => _PersonPageState();
}

class _PersonPageState extends State<PersonPage> {
  late Person _person = widget.person; // shown at once, then completed
  late final Worker _changes, _account;

  @override
  void initState() {
    super.initState();
    _load();
    _changes = ever(sl<Pulse>().people, (_) => _load());
    _account = ever(sl<Pulse>().account, (_) => _load());
  }

  @override
  void dispose() {
    _changes.dispose();
    _account.dispose();
    if (!sl<Session>().isMember) sl<Push>().start().ignore();
    super.dispose();
  }

  Future<void> _load() async {
    final people = sl<PeopleRepository>(), id = widget.person.id;
    try {
      final fresh = sl<Session>().isMember ? await _asMember(people, id) : await people.guestPerson(id);
      if (mounted) setState(() => _person = fresh);
    } on ApiException catch (e) {
      if (e.status == 404 && mounted && (ModalRoute.of(context)?.isCurrent ?? false)) Get.back<void>();
    }
  }

  /// Before the photo check, only people they already have an invitation with are open to them.
  Future<Person> _asMember(PeopleRepository people, String id) async {
    try {
      return await people.person(id);
    } on ApiException catch (e) {
      if (e.status != 404 || sl<Session>().isVerified) rethrow;
      return people.guestPerson(id);
    }
  }

  @override
  Widget build(BuildContext context) {
    final c = context.colors, p = _person;
    final mine = {...?sl<Session>().me.value?.interestIds};
    final shared = p.interests.where((i) => mine.contains(i.id)).toList();
    final others = p.interests.where((i) => !mine.contains(i.id)).toList();
    final photoHeight = (MediaQuery.sizeOf(context).height * .42).clamp(240.0, 420.0);

    return Scaffold(
      appBar: AppBar(title: Text(p.name, maxLines: 1, overflow: TextOverflow.ellipsis), actions: [PersonMenu(p, onBlocked: Get.back<void>)]),
      body: SingleChildScrollView(
        padding: const EdgeInsets.fromLTRB(14, 0, 14, 20),
        child: PageWidth(
          child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
            Semantics(
              button: p.photoUrl != null, label: p.photoUrl == null ? null : 'view_photo'.tr,
              child: GestureDetector(
                onTap: p.photoUrl == null ? null : () => viewPhoto(context, name: p.name, url: p.photoUrl),
                child: Stack(children: [
                  LayoutBuilder(builder: (_, box) => Face(name: p.name, url: p.photoUrl, size: box.maxWidth, height: photoHeight, radius: 24)),
                  if (p.photoUrl != null)
                    const Positioned(
                      right: 12, bottom: 12,
                      child: DecoratedBox(
                        decoration: BoxDecoration(color: Colors.black45, shape: BoxShape.circle),
                        child: Padding(padding: EdgeInsets.all(9), child: Icon(LucideIcons.maximize2, size: 17, color: Colors.white)),
                      ),
                    ),
                ]),
              ),
            ),
            const SizedBox(height: 14),
            Text(p.title, style: context.text.headlineMedium),
            if (p.bio != null) ...[const SizedBox(height: 10), Text(p.bio!, style: context.text.bodyLarge)],
            const SizedBox(height: 18),
            if (p.purposes.isNotEmpty) ...[
              SectionTitle('purpose'.tr),
              Wrap(spacing: 7, runSpacing: 7, children: [for (final x in p.purposes) Tag(x.label, icon: x.icon)]),
              const SizedBox(height: 18),
            ],
            if (shared.isNotEmpty) ...[
              SectionTitle('shared_interests_with'.tr),
              Wrap(spacing: 7, runSpacing: 7, children: [for (final i in shared) Tag(i.name, icon: LucideIcons.heart, highlight: true)]),
              const SizedBox(height: 18),
            ],
            if (others.isNotEmpty) ...[
              SectionTitle('interests'.tr),
              Wrap(spacing: 7, runSpacing: 7, children: [for (final i in others) Tag(i.name)]),
              const SizedBox(height: 18),
            ],
            if (p.favouriteTea != null) Padding(padding: const EdgeInsets.only(top: 8), child: InfoLine(LucideIcons.coffee, '${'favourite_tea'.tr}: ${p.favouriteTea}', color: c.ink)),
          ]),
        ),
      ),
      bottomNavigationBar: p.isAvailable ? ActionBar(children: [Expanded(child: ConnectButton(p))]) : null,
    );
  }
}

/// Says what can happen next between you and this person.
class ConnectButton extends StatelessWidget {
  const ConnectButton(this.person, {super.key, this.short = false});
  final Person person;
  final bool short;

  void _tab(int index) {
    Get.until((route) => route.settings.name == Routes.shell);
    ShellController.to.open(index);
  }

  @override
  Widget build(BuildContext context) => switch (person.connection) {
        Connection.received => FilledButton(onPressed: () => _tab(1), child: OneLine((short ? 'answer' : 'answer_invite').tr)),
        Connection.meetup => OutlinedButton(onPressed: () => _tab(2), child: OneLine('meetup_planned'.tr)),
        Connection.sent => FilledButton(onPressed: null, child: Text('invited'.tr)),
        Connection.none when !person.acceptsInvitations => FilledButton(onPressed: null, child: OneLine('not_accepting'.tr)),
        Connection.none => FilledButton.icon(
            onPressed: () => invitePerson(person), icon: const Icon(LucideIcons.coffee, size: 18),
            label: OneLine(short ? 'invite'.tr : 'invite_name'.trParams({'name': person.firstName})),
          ),
      };
}
