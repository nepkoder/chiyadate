import 'package:get/get.dart' hide ContextExtensionss;
import 'package:lucide_icons_flutter/lucide_icons.dart';
import 'package:material_ui/material_ui.dart';

import '../../app/di.dart';
import '../../core/services/catalogue_store.dart';
import '../../core/services/tracker.dart';
import '../../core/theme/colors.dart';
import '../../core/widgets/common.dart';
import '../../core/widgets/detail_view.dart';

/// Opening questions. A tap shows one large enough to share across the table.
class TopicsPage extends StatefulWidget {
  const TopicsPage({super.key});

  @override
  State<TopicsPage> createState() => _TopicsPageState();
}

class _TopicsPageState extends State<TopicsPage> {
  int? _open;

  @override
  Widget build(BuildContext context) {
    final c = context.colors, lists = sl<CatalogueStore>();
    return Scaffold(
      appBar: AppBar(title: Text('feature_guff_topics'.tr)),
      body: Obx(() => PageBody(gap: 8, children: [
            Text('guff_intro'.tr, style: context.text.bodyMedium?.copyWith(color: c.soft)),
            for (final topic in lists.data.topics)
              Panel(
                color: _open == topic.id ? c.warnBg : null,
                onTap: () {
                  setState(() => _open = _open == topic.id ? null : topic.id);
                  if (_open != null) sl<Tracker>().event('topic', topic.name(false));
                },
                child: Row(children: [
                  Icon(LucideIcons.messageCircle, size: 20, color: c.teaText),
                  const SizedBox(width: 12),
                  Expanded(
                    child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                      Text(lists.label(topic), style: context.text.titleSmall),
                      AnimatedDefaultTextStyle(
                        duration: const Duration(milliseconds: 160),
                        style: _open == topic.id ? context.text.titleLarge! : context.text.bodySmall!,
                        child: Text(lists.describe(topic) ?? ''),
                      ),
                    ]),
                  ),
                ]),
              ),
          ])),
    );
  }
}
