import 'package:get/get.dart' hide ContextExtensionss;
import 'package:lucide_icons_flutter/lucide_icons.dart';
import 'package:material_ui/material_ui.dart';

import '../../app/routes.dart';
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
                Expanded(child: OutlinedButton.icon(onPressed: () => openMap(venue.name, venue), icon: const Icon(LucideIcons.map, size: 17), label: Text('open_map'.tr, maxLines: 1, overflow: TextOverflow.ellipsis))),
                Expanded(child: FilledButton.icon(onPressed: () => Get.toNamed<void>(Routes.create, arguments: venue), icon: const Icon(LucideIcons.coffee, size: 17), label: Text('invite'.tr, maxLines: 1, overflow: TextOverflow.ellipsis))),
              ]),
            ),
          ),
        ),
      );
}
