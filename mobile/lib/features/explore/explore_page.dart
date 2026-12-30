import 'package:get/get.dart' hide ContextExtensionss;
import 'package:lucide_icons_flutter/lucide_icons.dart';
import 'package:material_ui/material_ui.dart';

import '../../app/di.dart';
import '../../app/routes.dart';
import '../../core/services/catalogue_store.dart';
import '../../core/theme/colors.dart';
import '../../core/widgets/common.dart';
import '../../core/widgets/page_parts.dart';
import '../../data/models/models.dart';

/// Sections the administrator has opened or announced.
class ExplorePage extends StatelessWidget {
  const ExplorePage({super.key});

  static const _pages = {'chiya_spots': Routes.spots, 'chiya_menu': Routes.teas, 'guff_topics': Routes.topics};
  static const _icons = {'chiya_spots': LucideIcons.mapPin, 'chiya_menu': LucideIcons.leaf, 'guff_topics': LucideIcons.messageCircle, 'group_chiya': LucideIcons.users};

  @override
  Widget build(BuildContext context) => Column(children: [
        TabHeader('explore'.tr),
        Expanded(
          child: Obx(() {
            final sections = [...sl<CatalogueStore>().data.features.where((f) => 'feature_${f.key}'.tr != 'feature_${f.key}')];
            if (sections.isEmpty) return StateView(anim: Anim.empty, title: 'empty_explore'.tr, body: 'empty_explore_body'.tr);
            return RefreshIndicator(
              onRefresh: sl<CatalogueStore>().load,
              child: LayoutBuilder(builder: (context, box) {
                // A row that is not full goes first with wider cards, so no hole is left at the end.
                final columns = (box.maxWidth / 320).ceil().clamp(2, 4), first = sections.length % columns;
                final rows = [if (first > 0) sections.take(first), for (var i = first; i < sections.length; i += columns) sections.skip(i).take(columns)];
                return ListView.separated(
                  padding: const EdgeInsets.fromLTRB(14, 4, 14, 18),
                  physics: const AlwaysScrollableScrollPhysics(),
                  itemCount: rows.length,
                  separatorBuilder: (_, _) => const SizedBox(height: 10),
                  itemBuilder: (context, i) => SizedBox(
                    height: 172 + MediaQuery.textScalerOf(context).scale(14) * 1.4,
                    child: Row(spacing: 10, children: [for (final f in rows[i]) Expanded(child: _Section(f))]),
                  ),
                );
              }),
            );
          }),
        ),
      ]);
}

class _Section extends StatelessWidget {
  const _Section(this.feature);
  final Feature feature;

  @override
  Widget build(BuildContext context) {
    final page = feature.isOpen ? ExplorePage._pages[feature.key] : null;
    final icon = ExplorePage._icons[feature.key] ?? LucideIcons.coffee;
    return Panel(
      padding: EdgeInsets.zero, onTap: page == null ? null : () => Get.toNamed<void>(page),
      child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
        Expanded(
          child: Stack(fit: StackFit.expand, children: [
            Opacity(opacity: page == null ? .55 : 1, child: Photo(feature.photoUrl, icon: icon)),
            if (page == null) Positioned(right: 9, top: 9, child: Tag('soon'.tr, icon: LucideIcons.clock3, highlight: true)),
          ]),
        ),
        Padding(
          padding: const EdgeInsets.fromLTRB(12, 9, 12, 10),
          child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
            Text('feature_${feature.key}'.tr, style: context.text.titleMedium, maxLines: 1, overflow: TextOverflow.ellipsis),
            Text('feature_${feature.key}_hint'.tr, style: context.text.bodySmall, maxLines: 1, overflow: TextOverflow.ellipsis),
          ]),
        ),
      ]),
    );
  }
}
