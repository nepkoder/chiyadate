import 'dart:async';

import 'package:get/get.dart' hide ContextExtensionss;
import 'package:lucide_icons_flutter/lucide_icons.dart';
import 'package:material_ui/material_ui.dart';

import '../network/api_exception.dart';
import '../theme/colors.dart';

enum _Kind { success, error, info, notice }

/// Short messages that slide in from the top. One at a time; swipe up or tap to close.
abstract final class Toast {
  static OverlayEntry? _current;

  static void success(String message) => _show(_Kind.success, message);
  static void info(String message) => _show(_Kind.info, message);
  static void notice(String title, String body, {VoidCallback? onTap}) => _show(_Kind.notice, title, body: body, onTap: onTap);

  /// Accepts plain text or anything that was thrown.
  static void error(Object problem) => _show(_Kind.error, switch (problem) {
        ApiException(:final message) => message,
        String() => problem,
        _ => 'error_server'.tr,
      });

  static void _show(_Kind kind, String title, {String? body, VoidCallback? onTap}) {
    final overlay = Get.key.currentState?.overlay;
    if (overlay == null) return;
    clear();
    late final OverlayEntry entry;
    entry = OverlayEntry(
      builder: (_) => _ToastCard(
        kind: kind, title: title, body: body, onTap: onTap,
        onGone: () {
          if (_current == entry) clear();
        },
      ),
    );
    _current = entry;
    overlay.insert(entry);
  }

  static void clear() {
    _current?.remove();
    _current = null;
  }
}

class _ToastCard extends StatefulWidget {
  const _ToastCard({required this.kind, required this.title, required this.onGone, this.body, this.onTap});
  final _Kind kind;
  final String title;
  final String? body;
  final VoidCallback? onTap;
  final VoidCallback onGone;

  @override
  State<_ToastCard> createState() => _ToastCardState();
}

class _ToastCardState extends State<_ToastCard> with TickerProviderStateMixin {
  late final _slide = AnimationController(vsync: this, duration: const Duration(milliseconds: 260))..forward();

  // Longer texts stay longer.
  late final _life = AnimationController(
    vsync: this,
    duration: Duration(milliseconds: (2600 + 45 * (widget.title.length + (widget.body?.length ?? 0))).clamp(3000, 7000)),
  )
    ..forward()
    ..addStatusListener((s) {
      if (s == AnimationStatus.completed) _close();
    });

  Future<void> _close() async {
    if (!mounted) return;
    await _slide.reverse();
    widget.onGone();
  }

  @override
  void dispose() {
    _slide.dispose();
    _life.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    final (icon, ink, wash) = switch (widget.kind) {
      _Kind.success => (LucideIcons.check, c.good, c.goodBg),
      _Kind.error => (LucideIcons.circleAlert, c.bad, c.badBg),
      _Kind.info => (LucideIcons.info, c.warn, c.warnBg),
      _Kind.notice => (LucideIcons.coffee, c.teaText, c.sunk),
    };

    return Positioned(
      top: MediaQuery.paddingOf(context).top + 8, left: 12, right: 12,
      child: SlideTransition(
        position: Tween(begin: const Offset(0, -1.4), end: Offset.zero).animate(CurvedAnimation(parent: _slide, curve: Curves.easeOutCubic)),
        child: Center(
          child: ConstrainedBox(
            constraints: const BoxConstraints(maxWidth: 460),
            child: Dismissible(
              key: UniqueKey(),
              direction: DismissDirection.up,
              onDismissed: (_) => widget.onGone(),
              child: Semantics(
                liveRegion: true,
                child: Material(
                  color: c.card, elevation: 8, shadowColor: Colors.black38, clipBehavior: Clip.antiAlias,
                  shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16), side: BorderSide(color: c.line)),
                  child: InkWell(
                    onTap: () {
                      _close();
                      widget.onTap?.call();
                    },
                    child: Column(mainAxisSize: MainAxisSize.min, children: [
                      Padding(
                        padding: const EdgeInsets.fromLTRB(10, 10, 14, 9),
                        child: Row(children: [
                          Container(
                            width: 36, height: 36,
                            decoration: BoxDecoration(color: wash, borderRadius: BorderRadius.circular(11)),
                            child: Icon(icon, color: ink, size: 20),
                          ),
                          const SizedBox(width: 11),
                          Expanded(
                            child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                              Text(widget.title, style: context.text.titleSmall),
                              if (widget.body != null) Text(widget.body!, style: context.text.bodySmall, maxLines: 2, overflow: TextOverflow.ellipsis),
                            ]),
                          ),
                          if (widget.onTap != null) Icon(LucideIcons.chevronRight, size: 18, color: c.soft),
                        ]),
                      ),
                      // How long it stays.
                      AnimatedBuilder(
                        animation: _life,
                        builder: (_, _) => Align(
                          alignment: AlignmentDirectional.centerStart,
                          child: FractionallySizedBox(widthFactor: 1 - _life.value, child: Container(height: 2.5, color: ink)),
                        ),
                      ),
                    ]),
                  ),
                ),
              ),
            ),
          ),
        ),
      ),
    );
  }
}
