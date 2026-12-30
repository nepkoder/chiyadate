import 'package:get/get.dart' hide ContextExtensionss;
import 'package:lucide_icons_flutter/lucide_icons.dart';
import 'package:material_ui/material_ui.dart';

import '../../app/di.dart';
import '../../core/services/pulse.dart';
import '../../core/theme/colors.dart';
import '../../core/widgets/common.dart';
import '../../core/widgets/page_parts.dart';
import '../../core/widgets/paged_list.dart';
import '../../data/models/models.dart';
import '../../data/repositories/repositories.dart';

/// Every Chiya Spot. Used to explore them and to pick one for a meetup.
class SpotList extends StatelessWidget {
  const SpotList({super.key, required this.builder, this.padding});
  final Widget Function(Venue venue) builder;
  final EdgeInsets? padding;

  @override
  Widget build(BuildContext context) => PagedList<Venue>(
        controller: Get.put(PagedController<Venue>(sl<ContentRepository>().spots, refreshOn: [sl<Pulse>().language])),
        wideColumns: 2, padding: padding, builder: builder,
        sample: VenueCard(Venue(id: 0, name: 'A Chiya Spot', address: 'Street and part of town', openingHours: '7 am to 8 pm')),
        empty: StateView(anim: Anim.empty, title: 'empty_spots'.tr, body: 'empty_spots_body'.tr),
      );
}

class VenueCard extends StatelessWidget {
  const VenueCard(this.venue, {super.key, this.selected, this.onTap, this.footer});
  final Venue venue;

  /// Null when the card is not a choice.
  final bool? selected;
  final VoidCallback? onTap;
  final Widget? footer;

  @override
  Widget build(BuildContext context) {
    final c = context.colors, chosen = selected ?? false;
    return Semantics(
      selected: selected,
      child: Stack(children: [
        Panel(
          padding: EdgeInsets.zero, onTap: onTap, color: chosen ? c.warnBg : null,
          child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
            Row(crossAxisAlignment: CrossAxisAlignment.start, children: [
              Padding(
                padding: const EdgeInsets.fromLTRB(10, 10, 0, 10),
                child: ClipRRect(borderRadius: BorderRadius.circular(13), child: Photo(venue.photoUrl, width: 104, height: 96)),
              ),
              Expanded(
                child: Padding(
                  padding: const EdgeInsets.fromLTRB(12, 9, 12, 9),
                  child: Column(crossAxisAlignment: CrossAxisAlignment.start, spacing: 2, children: [
                    Padding(padding: EdgeInsets.only(right: selected == null ? 0 : 24), child: Text(venue.name, style: context.text.titleMedium, maxLines: 2, overflow: TextOverflow.ellipsis)),
                    InfoLine(LucideIcons.mapPin, venue.address, maxLines: 2),
                    if (venue.openingHours != null) InfoLine(LucideIcons.clock3, venue.openingHours!),
                    if (venue.description != null && selected == null) Text(venue.description!, maxLines: 2, overflow: TextOverflow.ellipsis, style: context.text.bodySmall),
                  ]),
                ),
              ),
            ]),
            if (footer != null) Padding(padding: const EdgeInsets.fromLTRB(10, 0, 10, 10), child: footer),
          ]),
        ),
        if (chosen) ...[
          Positioned.fill(child: IgnorePointer(child: DecoratedBox(decoration: BoxDecoration(borderRadius: BorderRadius.circular(18), border: Border.all(color: c.tea, width: 1.6))))),
          Positioned(right: 11, top: 11, child: Icon(LucideIcons.circleCheck, size: 21, color: c.teaText)),
        ],
      ]),
    );
  }
}
