import 'package:get/get.dart' hide ContextExtensionss;
import 'package:lucide_icons_flutter/lucide_icons.dart';
import 'package:material_ui/material_ui.dart';

import '../../app/di.dart';
import '../../app/member_gate.dart';
import '../../app/routes.dart';
import '../../core/services/catalogue_store.dart';
import '../../core/services/session.dart';
import '../../core/theme/colors.dart';
import '../../core/widgets/common.dart';
import '../../core/widgets/page_parts.dart';

class TeasPage extends StatelessWidget {
  const TeasPage({super.key});

  @override
  Widget build(BuildContext context) {
    final lists = sl<CatalogueStore>();
    return Scaffold(
      appBar: AppBar(title: Text('feature_chiya_menu'.tr)),
      body: Obx(() {
        final favourite = sl<Session>().me.value?.teas.favourite;
        return GridView(
          padding: EdgeInsets.fromLTRB(14, 4, 14, 18 + MediaQuery.paddingOf(context).bottom),
          gridDelegate: SliverGridDelegateWithMaxCrossAxisExtent(maxCrossAxisExtent: 260, mainAxisExtent: 128 + MediaQuery.textScalerOf(context).scale(66), mainAxisSpacing: 10, crossAxisSpacing: 10),
          children: [
            for (final tea in lists.data.teas)
              Panel(
                padding: EdgeInsets.zero, onTap: () => openAsMember(Routes.personality, reason: AskFor.tea),
                child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
                  Expanded(
                    child: Stack(fit: StackFit.expand, children: [
                      Photo(tea.photoUrl),
                      if (tea.id == favourite) Positioned(right: 8, top: 8, child: Tag('favourite_tea'.tr, icon: LucideIcons.heart, highlight: true)),
                    ]),
                  ),
                  Padding(
                    padding: const EdgeInsets.fromLTRB(11, 7, 11, 8),
                    child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                      Text(lists.label(tea), style: context.text.titleSmall, maxLines: 1, overflow: TextOverflow.ellipsis),
                      Text(lists.describe(tea) ?? '', style: context.text.bodySmall?.copyWith(height: 1.25), maxLines: 2, overflow: TextOverflow.ellipsis),
                    ]),
                  ),
                ]),
              ),
          ],
        );
      }),
    );
  }
}
