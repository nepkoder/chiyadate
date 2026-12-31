import 'package:get/get.dart' hide ContextExtensionss;
import 'package:lucide_icons_flutter/lucide_icons.dart';
import 'package:material_ui/material_ui.dart';

import '../../app/di.dart';
import '../../app/routes.dart';
import '../../core/network/api_client.dart';
import '../../core/network/api_exception.dart';
import '../../core/services/pulse.dart';
import '../../core/services/tracker.dart';
import '../../core/theme/colors.dart';
import '../../core/utils/format.dart';
import '../../core/widgets/common.dart';
import '../../core/widgets/paged_list.dart';
import '../../data/models/models.dart';
import '../../data/repositories/repositories.dart';
import '../shell/shell_page.dart';

class NotificationsPage extends StatefulWidget {
  const NotificationsPage({super.key});

  @override
  State<NotificationsPage> createState() => _NotificationsPageState();
}

class _NotificationsPageState extends State<NotificationsPage> {
  final _notices = Get.put(PagedController<Notice>(_fetch, refreshOn: [sl<Pulse>().language]));

  /// The list is read first, so new ones are still marked when they appear.
  static Future<PageOf<Notice>> _fetch(int page) async {
    final result = await sl<ContentRepository>().notices(page);
    if (page == 1 && result.items.any((n) => !n.isRead)) {
      try {
        await sl<ContentRepository>().markNoticesRead();
        if (Get.isRegistered<ShellController>()) ShellController.to.notices.value = 0;
      } on ApiException {
        // They stay unread until next time.
      }
    }
    return result;
  }

  static IconData _icon(String type) => switch (type) {
        'announcement' => LucideIcons.megaphone,
        'verified' => LucideIcons.badgeCheck,
        final t when t.contains('photo') => LucideIcons.image,
        final t when t.contains('cancel') || t.contains('declin') => LucideIcons.calendarX,
        final t when t.contains('remind') || t.contains('time') => LucideIcons.clock3,
        final t when t.contains('accept') || t.contains('meetup') => LucideIcons.coffee,
        _ => LucideIcons.mail,
      };

  @override
  Widget build(BuildContext context) => Scaffold(
        appBar: AppBar(title: Text('notifications'.tr)),
        body: SafeArea(
          top: false,
          child: PagedList<Notice>(
            controller: _notices, builder: _tile, sample: _tile(_sample),
            empty: StateView(anim: Anim.empty, title: 'empty_notices'.tr, body: 'empty_notices_body'.tr),
          ),
        ),
      );

  static final _sample = Notice.fromJson({'id': '', 'type': '', 'title': 'A new invitation', 'body': 'Someone would like to meet', 'is_read': true, 'created_at': '2026-01-01T10:00:00Z'});

  Widget _tile(Notice n) => Builder(builder: (context) {
        final c = context.colors;
        return PageWidth(
          child: Panel(
            color: n.isRead ? null : c.warnBg, padding: const EdgeInsets.all(12),
            onTap: n.target == null || n.target == 'notifications'
                ? null
                : () {
                    sl<Tracker>().event('notification', n.type);
                    openTarget(n.target, n.targetId);
                  },
            child: Row(crossAxisAlignment: CrossAxisAlignment.start, children: [
              Icon(_icon(n.type), size: 20, color: c.teaText),
              const SizedBox(width: 12),
              Expanded(child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [Text(n.title, style: context.text.titleSmall), Text(n.body, style: context.text.bodyMedium?.copyWith(color: c.soft))])),
              const SizedBox(width: 8),
              Text(Format.ago(n.createdAt), style: context.text.labelSmall),
            ]),
          ),
        );
      });
}
