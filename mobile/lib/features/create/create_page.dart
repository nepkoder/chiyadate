import 'package:get/get.dart' hide ContextExtensionss;
import 'package:lucide_icons_flutter/lucide_icons.dart';
import 'package:material_ui/material_ui.dart';

import '../../app/di.dart';
import '../../app/routes.dart';
import '../../core/network/api_exception.dart';
import '../../core/services/pulse.dart';
import '../../core/services/tracker.dart';
import '../../core/theme/colors.dart';
import '../../core/utils/format.dart';
import '../../core/widgets/common.dart';
import '../../core/widgets/glass.dart';
import '../../core/widgets/page_parts.dart';
import '../../core/widgets/paged_list.dart';
import '../../core/widgets/sheets.dart';
import '../../core/widgets/time_picker.dart';
import '../../data/models/models.dart';
import '../../data/repositories/repositories.dart';
import '../explore/venue_card.dart';
import '../setup/profile_form.dart' show PurposeTile;

enum _Step {
  purpose('create_purpose'), person('create_person'), time('create_when'), place('create_where'), note('create_note'), review('create_review');

  const _Step(this.title);
  final String title;
}

/// One question per screen, and one tap answers it. What is already known is not asked again.
class CreatePage extends StatefulWidget {
  const CreatePage({super.key, this.person, this.venue});
  final Person? person;
  final Venue? venue;

  @override
  State<CreatePage> createState() => _CreatePageState();
}

class _CreatePageState extends State<CreatePage> {
  late final _steps = [for (final s in _Step.values)
      if (switch (s) { _Step.purpose => widget.person?.purposes.length != 1, _Step.person => widget.person == null, _Step.place => widget.venue == null, _ => true }) s,
  ];
  late Person? _person = widget.person;
  late Venue? _venue = widget.venue;
  Purpose? _purpose;
  DateTime? _time;
  final _note = TextEditingController();
  int _index = 0;
  ({int left, int perDay})? _invites; // null until the server said how many are left today
  bool _sent = false, _moving = false, _reviewed = false;

  _Step get _step => _steps[_index];

  @override
  void initState() {
    super.initState();
    if (_person?.purposes case [final only]) _purpose = only; // nothing to ask
    _track();
    _countInvites();
  }

  /// Better to know before filling in everything. The server checks it again when sending.
  Future<void> _countInvites() async {
    try {
      final counts = await sl<ContentRepository>().badges();
      if (mounted) setState(() => _invites = counts.invites);
    } on ApiException {
      // Sending will tell.
    }
  }

  @override
  void dispose() {
    _note.dispose();
    super.dispose();
  }

  void _track() => sl<Tracker>().event('create_step', _sent ? 'sent' : _step.name);

  void _go(int index) {
    FocusManager.instance.primaryFocus?.unfocus();
    setState(() {
      _index = index;
      _reviewed |= _step == _Step.review;
    });
    _track();
  }

  bool _isAnswered(_Step step) => switch (step) {
        _Step.purpose => _purpose != null,
        _Step.person => _person != null,
        _Step.time => _time != null,
        _Step.place => _venue != null,
        _ => true,
      };

  void _setTime(DateTime time) {
    _time = time;
    if (_venue?.isOpenAt(time) == false) _venue = null; // the spot chosen before is closed then
  }

  void _setPurpose(Purpose purpose) {
    if (purpose != _purpose && widget.person == null) _person = null; // they may not be looking for this
    _purpose = purpose;
  }

  /// Shows the choice for a moment, then moves on by itself.
  Future<void> _choose(void Function() answer) async {
    if (_moving) return;
    final step = _step;
    setState(() {
      answer();
      _moving = true;
    });
    await Future<void>.delayed(const Duration(milliseconds: 220));
    if (!mounted) return;
    setState(() => _moving = false);
    if (_step == step) _forward();
  }

  /// Someone who came back from the review to change one thing returns to the review.
  void _forward() {
    final open = _steps.indexWhere((s) => !_isAnswered(s));
    _go(!_reviewed ? _index + 1 : (open < 0 ? _steps.length - 1 : open));
  }

  Future<void> _next() async {
    if (_step != _Step.review) return _forward();

    final note = _note.text.trim();
    final sent = await attempt(() => sl<InvitationRepository>().send(personId: _person!.id, purpose: _purpose!, startsAt: _time!, venue: _venue!, message: note.isEmpty ? null : note));
    if (sent == null || !mounted) return;
    setState(() => _sent = true);
    _track();
    sl<Pulse>().people.value++;
    sl<Pulse>().invitations.value++;
  }

  Future<void> _leave() async {
    final started = _index > 0 || _note.text.isNotEmpty;
    if (started && !await ask(context, title: 'discard_ask'.tr, body: 'discard_body'.tr, yes: 'leave'.tr, no: 'stay'.tr, danger: true)) return;
    if (mounted) Navigator.pop(context);
  }

  @override
  Widget build(BuildContext context) {
    if (_sent) return _Sent(_person!);
    if (_invites case (left: 0, :final perDay)) {
      return Scaffold(
        appBar: AppBar(),
        body: StateView(anim: Anim.steam, title: 'invites_used'.tr, body: 'invites_used_body'.trParams({'count': Format.number(perDay)}), action: 'got_it'.tr, onAction: () => Navigator.pop(context)),
      );
    }
    return PopScope(
      canPop: _index == 0,
      onPopInvokedWithResult: (popped, _) {
        if (!popped) _go(_index - 1);
      },
      child: Scaffold(
        body: SafeArea(
          child: Column(children: [
            PageWidth(
              child: Padding(
                padding: const EdgeInsets.fromLTRB(16, 10, 6, 6),
                child: Row(children: [
                  ChiyaGlass(level: (_index + 1) / _steps.length, size: 42),
                  const SizedBox(width: 12),
                  Expanded(
                    child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                      Text(_step.title.tr, style: context.text.headlineSmall),
                      if (_hint != null) Text(_hint!, style: context.text.bodySmall),
                    ]),
                  ),
                  IconButton(tooltip: 'close'.tr, onPressed: _leave, icon: const Icon(LucideIcons.x)),
                ]),
              ),
            ),
            Expanded(child: KeyedSubtree(key: ValueKey(_step), child: _body(context))),
          ]),
        ),
        // A tap on a choice moves on, so "next" is only there for answers given before.
        bottomNavigationBar: _index == 0 && !_canGoOn
            ? null
            : ActionBar(children: [
                if (_index > 0) Expanded(child: OutlinedButton(onPressed: () => _go(_index - 1), child: Text('back'.tr))),
                if (_canGoOn)
                  Expanded(
                    flex: 2,
                    child: ListenableBuilder(
                      listenable: _note,
                      builder: (_, _) => BusyButton(
                        key: ValueKey(_step == _Step.review), icon: _step == _Step.review ? LucideIcons.send : null, onPressed: _next,
                        label: switch (_step) { _Step.review => 'send_invitation', _Step.note when _note.text.trim().isEmpty => 'skip', _ => 'next' }.tr,
                      ),
                    ),
                  ),
              ]),
      ),
    );
  }

  bool get _canGoOn => _isAnswered(_step) && !_moving;

  String? get _hint => switch (_step) {
        _Step.place => 'create_where_hint'.tr,
        _Step.note => 'create_note_hint'.tr,
        _Step.review when _invites != null => 'invites_left'.trParams({'count': Format.number(_invites!.left)}),
        _ when widget.person != null && _step != _Step.review => widget.person!.title,
        _ => null,
      };

  static const _padding = EdgeInsets.fromLTRB(14, 8, 14, 20);

  Widget _scroll(List<Widget> children) => SingleChildScrollView(
        padding: _padding, keyboardDismissBehavior: ScrollViewKeyboardDismissBehavior.onDrag,
        child: PageWidth(child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, spacing: 9, children: children)),
      );

  Widget _body(BuildContext context) {
    switch (_step) {
      case _Step.purpose:
        final open = widget.person?.purposes ?? const <Purpose>[];
        return _scroll([
          for (final p in open.isEmpty ? Purpose.values : open) PurposeTile(p, selected: _purpose == p, onTap: () => _choose(() => _setPurpose(p))),
        ]);
      case _Step.person:
        final purpose = _purpose!;
        return PagedList<Person>(
          controller: Get.put(PagedController<Person>((page) => sl<PeopleRepository>().discover(PeopleFilter(purpose: purpose, invitable: true), page), refreshOn: [sl<Pulse>().people]), tag: 'create_${purpose.key}'),
          wideColumns: 2, padding: _padding, sample: _choosePerson(Person(id: '', name: 'Sample Person', age: 27)), builder: _choosePerson,
          empty: StateView(anim: Anim.empty, title: 'nobody_for_purpose'.tr, action: 'back'.tr, onAction: () => _go(_index - 1)),
        );
      case _Step.time:
        return _scroll([DayTimePicker(value: _time, isOpen: widget.venue?.isOpenAt, onChanged: (t) => _choose(() => _setTime(t)))]);
      case _Step.place:
        return SpotList(padding: _padding, builder: (venue) => VenueCard(venue, selected: _venue?.id == venue.id, closedAt: venue.isOpenAt(_time!) ? null : _time, onTap: () => _choose(() => _venue = venue)));
      case _Step.note:
        return _scroll([
          InfoLine(LucideIcons.sparkles, 'note_ready'.tr),
          Wrap(spacing: 7, runSpacing: 7, children: [
            for (final text in ['note_1'.tr, 'note_2'.tr, 'note_3'.tr]) Choice(label: text, selected: _note.text == text, onTap: () => _choose(() => _note.text = text)),
          ]),
          const SizedBox(height: 4),
          TextField(controller: _note, maxLength: 200, minLines: 4, maxLines: 7, textCapitalization: TextCapitalization.sentences, decoration: InputDecoration(hintText: 'note_placeholder'.tr)),
        ]);
      case _Step.review:
        void Function()? edit(_Step step) => _steps.contains(step) ? () => _go(_steps.indexOf(step)) : null;
        const pencil = Icon(LucideIcons.pencil, size: 16);
        return _scroll([
          Panel(onTap: edit(_Step.person), child: PersonLine(_person!, size: 58, hint: _person!.bio, trailing: edit(_Step.person) == null ? null : pencil)),
          RowGroup(children: [
            MenuRow(_purpose!.icon, _purpose!.label, hint: _purpose!.hint, onTap: edit(_Step.purpose), trailing: edit(_Step.purpose) == null ? const SizedBox() : pencil),
            MenuRow(LucideIcons.calendar, Format.day(_time!), hint: Format.time(_time!), onTap: edit(_Step.time), trailing: pencil),
            MenuRow(LucideIcons.notebookPen, _note.text.trim().isEmpty ? 'create_note'.tr : _note.text.trim(), onTap: edit(_Step.note), trailing: pencil),
          ]),
          VenueCard(_venue!, onTap: edit(_Step.place), trailing: edit(_Step.place) == null ? null : pencil),
        ]);
    }
  }

  Widget _choosePerson(Person p) => Builder(builder: (context) {
        final c = context.colors, chosen = _person?.id == p.id;
        return Semantics(
          selected: chosen,
          child: Panel(
            padding: const EdgeInsets.all(10), color: chosen ? c.warnBg : null,
            onTap: () => _choose(() => _person = p),
            child: PersonLine(
              p, size: 56, hint: p.bio,
              trailing: chosen ? Icon(LucideIcons.circleCheck, size: 22, color: c.teaText) : null,
            ),
          ),
        );
      });
}

class _Sent extends StatelessWidget {
  const _Sent(this.person);
  final Person person;

  @override
  Widget build(BuildContext context) => Scaffold(
        body: Center(
          child: Padding(
            padding: const EdgeInsets.all(28),
            child: Column(mainAxisSize: MainAxisSize.min, children: [
              const ChiyaAnimation(Anim.cheers, size: 190, repeat: false),
              Text('sent_title'.tr, style: context.text.headlineMedium),
              const SizedBox(height: 4),
              Text('sent_body'.trParams({'name': person.firstName}), textAlign: TextAlign.center, style: context.text.bodyLarge?.copyWith(color: context.colors.soft)),
              const SizedBox(height: 22),
              FilledButton(onPressed: () => Get.until((route) => route.settings.name == Routes.shell), child: Text('done'.tr)),
            ]),
          ),
        ),
      );
}
