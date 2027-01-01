import 'package:flutter/services.dart';
import 'package:get/get.dart' hide ContextExtensionss;
import 'package:material_ui/material_ui.dart';

import '../../core/theme/colors.dart';
import '../../core/widgets/common.dart';
import '../../core/widgets/glass.dart';

/// Asks before the back button closes the app. Going back again, or tapping outside, means staying.
Future<void> askToExit(BuildContext context) async {
  final leaving = await showModalBottomSheet<bool>(
    context: context, isScrollControlled: true, useSafeArea: true,
    builder: (context) => const _ExitSheet(),
  );
  if (leaving ?? false) await SystemNavigator.pop();
}

class _ExitSheet extends StatelessWidget {
  const _ExitSheet();

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    return SafeArea(
      child: SingleChildScrollView(
        padding: const EdgeInsets.fromLTRB(18, 2, 18, 14),
        child: Column(mainAxisSize: MainAxisSize.min, children: [
          Container(
            width: 84, height: 84, alignment: Alignment.center,
            decoration: BoxDecoration(color: c.warnBg, shape: BoxShape.circle),
            child: const ExcludeSemantics(child: ChiyaGlass(level: .8, size: 44)),
          ),
          const SizedBox(height: 14),
          Text('exit_ask'.tr, textAlign: TextAlign.center, style: context.text.titleLarge),
          const SizedBox(height: 2),
          Text('exit_body'.tr, textAlign: TextAlign.center, style: context.text.bodyMedium?.copyWith(color: c.soft)),
          const SizedBox(height: 20),
          Row(spacing: 9, children: [
            Expanded(child: OutlinedButton(onPressed: () => Navigator.pop(context, true), child: OneLine('exit'.tr))),
            Expanded(child: FilledButton(onPressed: () => Navigator.pop(context, false), child: OneLine('stay'.tr))),
          ]),
        ]),
      ),
    );
  }
}
