import 'package:get/get.dart' hide ContextExtensionss;
import 'package:lucide_icons_flutter/lucide_icons.dart';
import 'package:material_ui/material_ui.dart';

import '../../app/routes.dart';
import '../../core/theme/colors.dart';
import '../../core/widgets/common.dart';
import '../../core/widgets/detail_view.dart';

class HelpPage extends StatelessWidget {
  const HelpPage({super.key});

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: Text('help'.tr)),
      body: PageBody(gap: 9, children: [
        for (var i = 1; i <= 3; i++)
          Panel(
            child: Column(crossAxisAlignment: CrossAxisAlignment.start, spacing: 3, children: [
              Text('help_q$i'.tr, style: context.text.titleSmall),
              Text('help_a$i'.tr, style: context.text.bodyMedium?.copyWith(color: context.colors.soft)),
            ]),
          ),
        OutlinedButton.icon(onPressed: () => Get.toNamed<void>(Routes.contact), icon: const Icon(LucideIcons.mail, size: 17), label: Text('help_write'.tr)),
      ]),
    );
  }
}
