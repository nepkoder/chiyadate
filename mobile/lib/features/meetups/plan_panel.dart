import 'package:get/get.dart' hide ContextExtensionss;
import 'package:lucide_icons_flutter/lucide_icons.dart';
import 'package:material_ui/material_ui.dart';

import '../../core/theme/colors.dart';
import '../../core/utils/format.dart';
import '../../core/widgets/common.dart';
import '../../core/widgets/page_parts.dart';
import '../../data/models/models.dart';

/// When and where, with a photo of the Chiya Spot and the way there.
class PlanPanel extends StatelessWidget {
  const PlanPanel({super.key, required this.startsAt, required this.venueName, this.venue});
  final DateTime startsAt;
  final String venueName;

  /// Null when the spot was removed later; its name stays.
  final Venue? venue;

  @override
  Widget build(BuildContext context) => Panel(
        padding: EdgeInsets.zero,
        child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
          if (venue?.photoUrl != null) Photo(venue!.photoUrl, height: 148),
          Padding(
            padding: const EdgeInsets.all(14),
            child: Column(crossAxisAlignment: CrossAxisAlignment.start, spacing: 9, children: [
              InfoLine(LucideIcons.calendar, Format.when(startsAt), strong: true, color: context.colors.ink),
              InfoLine(LucideIcons.mapPin, venueName, strong: true, maxLines: 2, color: context.colors.ink),
              if (venue != null) Padding(padding: const EdgeInsets.only(left: 22), child: Text([venue!.address, ?venue!.openingHours].join('\n'), style: context.text.bodySmall)),
              OutlinedButton.icon(onPressed: () => openMap(venueName, venue), icon: const Icon(LucideIcons.map, size: 17), label: Text('open_map'.tr)),
            ]),
          ),
        ]),
      );
}
