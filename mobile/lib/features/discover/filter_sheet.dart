import 'package:get/get.dart' hide ContextExtensionss;
import 'package:material_ui/material_ui.dart';

import '../../app/di.dart';
import '../../core/services/catalogue_store.dart';
import '../../core/services/session.dart';
import '../../core/theme/colors.dart';
import '../../core/utils/format.dart';
import '../../core/widgets/common.dart';
import '../../core/widgets/sheets.dart';
import '../../data/models/models.dart';
import '../../data/repositories/repositories.dart';

/// Null when closed without choosing.
Future<PeopleFilter?> showFilters(BuildContext context, PeopleFilter now) {
  final lists = sl<CatalogueStore>(), member = sl<Session>().isVerified;
  var purpose = now.purpose;
  var gender = now.gender;
  var interests = {...now.interests};
  var ages = RangeValues((now.minAge ?? 18).toDouble(), (now.maxAge ?? 70).clamp(18, 70).toDouble());

  return showSheet<PeopleFilter>(
    context, title: 'filters'.tr,
    children: [
      StatefulBuilder(builder: (context, redraw) {
        Widget group(String title, List<Widget> choices, {String? hint}) => Padding(
              padding: const EdgeInsets.only(bottom: 16),
              child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                Text.rich(TextSpan(text: title, style: context.text.titleSmall, children: [if (hint != null) TextSpan(text: '  $hint', style: context.text.bodySmall)])),
                const SizedBox(height: 6),
                Wrap(spacing: 7, runSpacing: 7, children: choices),
              ]),
            );
        return Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
          group('purpose'.tr, [
            for (final p in Purpose.values) Choice(label: p.label, icon: p.icon, selected: purpose == p, onTap: () => redraw(() => purpose = purpose == p ? null : p)),
          ]),
          if (member) group('who_to_meet'.tr, [
            Choice(label: 'everyone'.tr, selected: gender == null, onTap: () => redraw(() => gender = null)),
            for (final (g, key) in const [(Gender.man, 'men'), (Gender.woman, 'women'), (Gender.other, 'others')])
              Choice(label: key.tr, selected: gender == g, onTap: () => redraw(() => gender = g)),
          ]),
          if (member) group(
            'age_range'.tr,
            [RangeSlider(min: 18, max: 70, divisions: 52, values: ages, onChanged: (v) => redraw(() => ages = v))],
            hint: 'age_between'.trParams({'min': Format.number(ages.start.round()), 'max': '${Format.number(ages.end.round())}${ages.end >= 70 ? '+' : ''}'}),
          ),
          group('interests'.tr, [
            for (final i in lists.data.interests)
              Choice(label: lists.label(i), selected: interests.contains(i.id), onTap: () => redraw(() => interests.contains(i.id) ? interests.remove(i.id) : interests.add(i.id))),
          ]),
          if (!member) Text('filters_guest'.tr, style: context.text.bodySmall),
        ]);
      }),
    ],
    footer: Builder(
      builder: (context) => Row(spacing: 9, children: [
        Expanded(child: OutlinedButton(onPressed: () => Navigator.pop(context, const PeopleFilter()), child: Text('clear'.tr))),
        Expanded(
          flex: 2,
          child: FilledButton(
            onPressed: () => Navigator.pop(context, PeopleFilter(
              purpose: purpose, gender: gender, interests: interests,
              minAge: ages.start > 18 ? ages.start.round() : null, maxAge: ages.end < 70 ? ages.end.round() : null,
            )),
            child: Text('show_people'.tr),
          ),
        ),
      ]),
    ),
  );
}
