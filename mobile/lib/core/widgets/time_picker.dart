import 'package:get/get.dart' hide ContextExtensionss;
import 'package:lucide_icons_flutter/lucide_icons.dart';
import 'package:material_ui/material_ui.dart';

import '../theme/colors.dart';
import '../utils/format.dart';
import '../utils/nepal_time.dart';
import 'common.dart';

/// Pick a day and a time in two taps. Only daytime hours are offered.
class DayTimePicker extends StatefulWidget {
  const DayTimePicker({super.key, required this.value, required this.onChanged, this.isOpen});
  final DateTime? value;
  final ValueChanged<DateTime> onChanged;

  /// Leaves out hours when the chosen Chiya Spot is closed.
  final bool Function(DateTime time)? isOpen;

  static const daysAhead = 21;

  /// The server asks for two hours' notice; a few extra minutes cover slow phones.
  static bool isBookable(DateTime t) => t.isAfter(NepalTime.now().add(const Duration(hours: 2, minutes: 5)));

  @override
  State<DayTimePicker> createState() => _DayTimePickerState();
}

class _DayTimePickerState extends State<DayTimePicker> {
  late DateTime _day = widget.value ?? _firstDay();

  static DateTime _firstDay() {
    final now = NepalTime.now();
    return DayTimePicker.isBookable(NepalTime.at(now.year, now.month, now.day, 19, 30)) ? now : NepalTime.at(now.year, now.month, now.day + 1);
  }

  @override
  Widget build(BuildContext context) {
    final c = context.colors, now = NepalTime.now();
    const parts = [('morning', LucideIcons.sunrise, 7, 12), ('afternoon', LucideIcons.sun, 12, 17), ('evening', LucideIcons.sunset, 17, 20)];

    final sections = <Widget>[];
    for (final (label, icon, from, to) in parts) {
      final slots = [
        for (var h = from; h < to; h++)
          for (final m in const [0, 30])
            if (NepalTime.at(_day.year, _day.month, _day.day, h, m) case final t when DayTimePicker.isBookable(t) && (widget.isOpen?.call(t) ?? true)) t,
      ];
      if (slots.isEmpty) continue;
      sections.addAll([
        Padding(padding: const EdgeInsets.only(top: 12, bottom: 7), child: InfoLine(icon, label.tr)),
        Wrap(spacing: 7, runSpacing: 7, children: [
          for (final t in slots) Choice(label: Format.time(t), selected: widget.value == t, onTap: () => widget.onChanged(t)),
        ]),
      ]);
    }

    return Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
      SizedBox(
        height: 70,
        child: ListView.separated(
          scrollDirection: Axis.horizontal,
          itemCount: DayTimePicker.daysAhead,
          separatorBuilder: (_, _) => const SizedBox(width: 7),
          itemBuilder: (_, i) {
            final day = NepalTime.at(now.year, now.month, now.day + i);
            final selected = Format.sameDay(day, _day);
            final ink = selected ? c.onBrand : c.ink;
            return Semantics(
              button: true, selected: selected, label: Format.fullDate(day), excludeSemantics: true,
              child: Material(
                color: selected ? c.brand : c.card,
                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14), side: BorderSide(color: selected ? c.brand : c.line)),
                clipBehavior: Clip.antiAlias,
                child: InkWell(
                  onTap: () => setState(() => _day = day),
                  child: SizedBox(
                    width: 56,
                    child: Column(mainAxisAlignment: MainAxisAlignment.center, children: [
                      Text(i == 0 ? 'today'.tr : Format.weekday(day), maxLines: 1, style: context.text.labelSmall?.copyWith(height: 1.1, color: selected ? ink : c.soft)),
                      Text(Format.dayOfMonth(day), style: context.text.titleLarge?.copyWith(height: 1.15, color: ink)),
                      Text(Format.month(day), maxLines: 1, style: context.text.labelSmall?.copyWith(height: 1.1, color: selected ? ink : c.soft)),
                    ]),
                  ),
                ),
              ),
            );
          },
        ),
      ),
      if (sections.isEmpty) Padding(padding: const EdgeInsets.symmetric(vertical: 24), child: Text('no_times'.tr, textAlign: TextAlign.center, style: context.text.bodyMedium)),
      ...sections,
    ]);
  }
}
