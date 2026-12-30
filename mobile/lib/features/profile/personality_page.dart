import 'package:get/get.dart' hide ContextExtensionss;
import 'package:lucide_icons_flutter/lucide_icons.dart';
import 'package:material_ui/material_ui.dart';

import '../../app/di.dart';
import '../../core/services/catalogue_store.dart';
import '../../core/services/session.dart';
import '../../core/theme/colors.dart';
import '../../core/widgets/common.dart';
import '../../core/widgets/detail_view.dart';
import '../../core/widgets/page_parts.dart';
import '../../core/widgets/sheets.dart';
import '../../core/widgets/toast.dart';
import '../../data/models/models.dart';
import '../../data/repositories/repositories.dart';

/// Favourite, second favourite and teas to try.
class PersonalityPage extends StatefulWidget {
  const PersonalityPage({super.key});

  @override
  State<PersonalityPage> createState() => _PersonalityPageState();
}

class _PersonalityPageState extends State<PersonalityPage> {
  late int? _favourite = sl<Session>().user.teas.favourite, _second = sl<Session>().user.teas.second;
  late final _toTry = {...sl<Session>().user.teas.toTry};

  Future<void> _save() async {
    final me = await attempt(() => sl<AccountRepository>().saveTeas(TeaChoices(favourite: _favourite, second: _second, toTry: _toTry)));
    if (me == null) return;
    sl<Session>().update(me);
    if (mounted) Navigator.pop(context);
    Toast.success('saved'.tr);
  }

  Future<void> _pick(bool favourite) async {
    final lists = sl<CatalogueStore>(), now = favourite ? _favourite : _second;
    final id = await showSheet<int>(context, title: (favourite ? 'favourite_tea' : 'second_tea').tr, children: [
      for (final tea in lists.data.teas)
        ListTile(
          contentPadding: EdgeInsets.zero, minTileHeight: 56,
          leading: ClipRRect(borderRadius: BorderRadius.circular(10), child: Photo(tea.photoUrl, width: 56, height: 42)),
          title: Text(lists.label(tea)), trailing: tea.id == now ? Icon(LucideIcons.check, color: context.colors.teaText) : null,
          onTap: () => Navigator.pop(context, tea.id),
        ),
      ListTile(contentPadding: EdgeInsets.zero, title: Text('none'.tr), onTap: () => Navigator.pop(context, 0)),
    ]);
    if (id == null) return;
    final chosen = id == 0 ? null : id;
    setState(() {
      if (favourite) {
        _favourite = chosen;
        if (_second == chosen) _second = null;
      } else {
        _second = chosen;
        if (_favourite == chosen) _favourite = null;
      }
    });
  }

  Widget _choice(String title, int? id, bool favourite) {
    final tea = sl<CatalogueStore>().data.teas.firstWhereOrNull((t) => t.id == id);
    return Expanded(
      child: Panel(
        padding: EdgeInsets.zero, onTap: () => _pick(favourite),
        child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
          Photo(tea?.photoUrl, height: 104, icon: tea == null ? LucideIcons.plus : LucideIcons.coffee),
          Padding(
            padding: const EdgeInsets.all(11),
            child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
              Text(title, style: context.text.bodySmall, maxLines: 1, overflow: TextOverflow.ellipsis),
              Text(tea == null ? 'none'.tr : sl<CatalogueStore>().label(tea), style: context.text.titleSmall, maxLines: 1, overflow: TextOverflow.ellipsis),
            ]),
          ),
        ]),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final lists = sl<CatalogueStore>();
    return Scaffold(
      appBar: AppBar(title: Text('chiya_personality'.tr)),
      body: PageBody(children: [
        Row(spacing: 10, children: [_choice('favourite_tea'.tr, _favourite, true), _choice('second_tea'.tr, _second, false)]),
        SectionTitle('want_to_try'.tr),
        Wrap(spacing: 8, runSpacing: 8, children: [
          for (final tea in lists.data.teas)
            Choice(label: lists.label(tea), selected: _toTry.contains(tea.id), onTap: () => setState(() => _toTry.contains(tea.id) ? _toTry.remove(tea.id) : _toTry.add(tea.id))),
        ]),
      ]),
      bottomNavigationBar: ActionBar(children: [Expanded(child: BusyButton(label: 'save'.tr, onPressed: _save))]),
    );
  }
}
