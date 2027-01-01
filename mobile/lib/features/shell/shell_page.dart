import 'dart:async';

import 'package:get/get.dart' hide ContextExtensionss;
import 'package:lucide_icons_flutter/lucide_icons.dart';
import 'package:material_ui/material_ui.dart';

import '../../app/di.dart';
import '../../app/member_gate.dart';
import '../../core/network/api_exception.dart';
import '../../core/services/pulse.dart';
import '../../core/services/push.dart';
import '../../core/services/session.dart';
import '../../core/services/settings.dart';
import '../../core/services/tracker.dart';
import '../../core/theme/colors.dart';
import '../../core/utils/format.dart';
import '../../data/repositories/repositories.dart';
import '../discover/discover_page.dart';
import '../explore/explore_page.dart';
import '../invitations/invitations_page.dart';
import '../meetups/meetups_page.dart';
import '../profile/profile_page.dart';
import 'exit_sheet.dart';

/// The five main tabs and the small counters on them.
class ShellController extends GetxController with WidgetsBindingObserver {
  final tab = 0.obs;
  final notices = 0.obs, invitations = 0.obs, meetups = 0.obs;
  Timer? _timer;

  static ShellController get to => Get.find();

  @override
  void onInit() {
    super.onInit();
    WidgetsBinding.instance.addObserver(this);
    refreshBadges();
    _timer = Timer.periodic(const Duration(minutes: 1), (_) => refreshBadges());
    ever(sl<Pulse>().invitations, (_) => refreshBadges());
    ever(sl<Pulse>().account, (_) => _onAccount());
    _saveLanguage();
    _startPush();
    ever(sl<Pulse>().language, (_) => _startPush()); // a guest's language is kept with the phone
  }

  void _startPush() => sl<Push>().start(ask: sl<Session>().isMember).ignore();

  /// Signed in, signed out or changed: the phone now belongs to somebody else.
  void _onAccount() {
    refreshBadges();
    _startPush();
    _saveLanguage();
  }

  void _saveLanguage() {
    if (sl<Session>().isMember) sl<AccountRepository>().saveLanguage(sl<Settings>().languageCode).ignore();
  }

  static const _names = ['discover', 'invitations', 'my_chiya', 'explore', 'profile'];

  void open(int index) {
    tab.value = index;
    sl<Tracker>().tab(_names[index]);
  }

  Future<void> refreshBadges() async {
    if (!sl<Session>().isMember) {
      notices.value = invitations.value = meetups.value = 0;
      return;
    }
    try {
      final counts = await sl<ContentRepository>().badges();
      notices.value = counts.notices;
      invitations.value = counts.invitations;
      meetups.value = counts.meetups;
    } on ApiException {
      // Counters are a nicety; keep the old ones.
    }
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    if (state == AppLifecycleState.resumed) {
      sl<Pulse>().everything();
      if (sl<Session>().isMember && !sl<Session>().isVerified) sl<Session>().refresh();
    }
  }

  @override
  void onClose() {
    _timer?.cancel();
    WidgetsBinding.instance.removeObserver(this);
    super.onClose();
  }
}

class ShellPage extends StatefulWidget {
  const ShellPage({super.key});

  @override
  State<ShellPage> createState() => _ShellPageState();
}

class _ShellPageState extends State<ShellPage> {
  // Permanent: the tabs live as long as the app. GetX would otherwise tie what they create to
  // whichever page is on top, and drop it when that page (sign-in, setup) closes.
  final _shell = Get.put(ShellController(), permanent: true);
  final _opened = <int>{0}; // a tab is built the first time it is visited

  @override
  void initState() {
    super.initState();
    // Signed in, but the profile was never finished.
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (sl<Session>().me.value != null && !sl<Session>().isMember) ensureMember();
    });
  }

  static const _tabs = [
    ('tab_discover', LucideIcons.compass), ('tab_invitations', LucideIcons.mail), ('tab_meetups', LucideIcons.coffee),
    ('tab_explore', LucideIcons.layoutGrid), ('tab_profile', LucideIcons.userRound),
  ];

  // Not const: language changes must be able to redraw them.
  static Widget _page(int index) => switch (index) {
        0 => const DiscoverPage(), 1 => const InvitationsPage(), 2 => const MeetupsPage(), 3 => const ExplorePage(), _ => const ProfilePage(),
      };

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    return Obx(() {
      final current = _shell.tab.value;
      _opened.add(current);
      return PopScope(
        canPop: false, // back leads to Discover first, and from there asks before closing the app
        onPopInvokedWithResult: (popped, _) {
          if (popped) return;
          current == 0 ? askToExit(context) : _shell.open(0);
        },
        child: Scaffold(
          body: SafeArea(
            bottom: false,
            child: IndexedStack(index: current, children: [
              for (var i = 0; i < _tabs.length; i++)
                TickerMode(enabled: i == current, child: _opened.contains(i) ? _page(i) : const SizedBox()),
            ]),
          ),
          bottomNavigationBar: DecoratedBox(
            decoration: BoxDecoration(color: c.card, border: Border(top: BorderSide(color: c.line))),
            child: SafeArea(
              top: false,
              child: SizedBox(
                height: 60,
                child: Row(children: [
                  for (final (i, (label, icon)) in _tabs.indexed)
                    Expanded(child: _TabButton(label: label.tr, icon: icon, selected: i == current, badge: switch (i) { 1 => _shell.invitations.value, 2 => _shell.meetups.value, _ => 0 }, onTap: () => _shell.open(i))),
                ]),
              ),
            ),
          ),
        ),
      );
    });
  }
}

class _TabButton extends StatelessWidget {
  const _TabButton({required this.label, required this.icon, required this.selected, required this.onTap, this.badge = 0});
  final String label;
  final IconData icon;
  final bool selected;
  final int badge;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    final ink = selected ? c.brand : c.soft;
    return Semantics(
      selected: selected, button: true,
      child: InkResponse(
        onTap: onTap, radius: 44,
        child: Column(mainAxisAlignment: MainAxisAlignment.center, children: [
          AnimatedContainer(
            duration: const Duration(milliseconds: 180),
            padding: const EdgeInsets.symmetric(horizontal: 15, vertical: 3),
            decoration: BoxDecoration(color: selected ? c.warnBg : c.warnBg.withValues(alpha: 0), borderRadius: BorderRadius.circular(99)),
            child: Badge(
              isLabelVisible: badge > 0, backgroundColor: c.tea, textColor: const Color(0xFF2A160B), label: Text(Format.number(badge)),
              child: Icon(icon, size: 22, color: ink),
            ),
          ),
          const SizedBox(height: 1),
          Text(label, maxLines: 1, overflow: TextOverflow.ellipsis, style: context.text.labelSmall?.copyWith(color: ink, height: 1.25, fontWeight: selected ? FontWeight.w600 : FontWeight.w500)),
        ]),
      ),
    );
  }
}

/// Bell with unread count. Lives in the header, not in the tabs.
class BellButton extends StatelessWidget {
  const BellButton({super.key, required this.onTap});
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) => Obx(() {
        final count = ShellController.to.notices.value;
        return IconButton(
          tooltip: 'notifications'.tr, onPressed: onTap,
          icon: Badge(
            isLabelVisible: count > 0, backgroundColor: context.colors.tea, textColor: const Color(0xFF2A160B),
            label: Text(Format.number(count > 9 ? '9+' : count)), child: const Icon(LucideIcons.bell),
          ),
        );
      });
}
