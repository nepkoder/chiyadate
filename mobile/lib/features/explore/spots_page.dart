import 'package:get/get.dart' hide ContextExtensionss;
import 'package:lucide_icons_flutter/lucide_icons.dart';
import 'package:material_ui/material_ui.dart';

import '../../app/member_gate.dart';
import '../../app/routes.dart';
import '../../core/widgets/common.dart';
import '../../core/widgets/page_parts.dart';
import 'venue_card.dart';

class SpotsPage extends StatelessWidget {
  const SpotsPage({super.key});

  @override
  Widget build(BuildContext context) => Scaffold(
        appBar: AppBar(title: Text('feature_chiya_spots'.tr)),
        body: SafeArea(
          top: false,
          child: SpotList(
            builder: (venue) => VenueCard(
              venue,
              footer: Row(spacing: 8, children: [
                Expanded(child: OutlinedButton.icon(onPressed: () => openMap(venue.name, venue), icon: const Icon(LucideIcons.map, size: 17), label: OneLine('open_map'.tr))),
                Expanded(child: FilledButton.icon(onPressed: () => openAsMember(Routes.create, arguments: venue, reason: AskFor.invite), icon: const Icon(LucideIcons.coffee, size: 17), label: OneLine('invite'.tr))),
              ]),
            ),
          ),
        ),
      );
}
