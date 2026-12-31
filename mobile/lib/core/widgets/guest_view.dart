import 'package:get/get.dart' hide ContextExtensionss;
import 'package:lucide_icons_flutter/lucide_icons.dart';
import 'package:material_ui/material_ui.dart';

import '../../app/di.dart';
import '../../app/member_gate.dart';
import '../services/session.dart';
import '../theme/colors.dart';
import 'common.dart';

/// "Sign in", or "Finish your profile" for someone who stopped half way.
String get joinLabel => (sl<Session>().me.value == null ? 'sign_in' : 'finish_profile').tr;

/// Stands in for a tab that is empty without an account, and says what it will hold.
class GuestView extends StatelessWidget {
  const GuestView({super.key, required this.title, required this.body, this.reason = AskFor.general});
  final String title, body;
  final AskFor reason;

  @override
  Widget build(BuildContext context) => LayoutBuilder(
        builder: (context, box) => SingleChildScrollView(
          child: ConstrainedBox(
            constraints: BoxConstraints(minHeight: box.maxHeight),
            child: StateView(anim: Anim.steam, title: title, body: body, action: joinLabel, onAction: () => ensureMember(reason)),
          ),
        ),
      );
}

/// A quiet reminder on Discover. It never blocks the view.
class GuestNote extends StatelessWidget {
  const GuestNote({super.key});

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    return Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
      Panel(
      color: c.warnBg, padding: const EdgeInsets.fromLTRB(14, 12, 10, 12), onTap: ensureMember,
      child: Row(children: [
        Icon(LucideIcons.sparkles, color: c.teaText),
        const SizedBox(width: 11),
        Expanded(child: Text('guest_note'.tr, style: context.text.titleSmall)),
        const SizedBox(width: 6),
        Text(joinLabel, style: context.text.titleSmall?.copyWith(color: c.teaText)),
        Icon(LucideIcons.chevronRight, size: 19, color: c.teaText),
      ]),
      ),
      const SizedBox(height: 6),
      Text('adults_only'.tr, textAlign: TextAlign.center, style: context.text.bodySmall),
    ]);
  }
}
