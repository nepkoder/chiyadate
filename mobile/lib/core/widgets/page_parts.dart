import 'package:cached_network_image/cached_network_image.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';
import 'package:material_ui/material_ui.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../app/di.dart';
import '../../data/models/models.dart';
import '../services/tracker.dart';
import '../theme/colors.dart';
import 'common.dart';

/// Title row of the five main tabs.
class TabHeader extends StatelessWidget {
  const TabHeader(this.title, {super.key, this.trailing});
  final String title;
  final Widget? trailing;

  @override
  Widget build(BuildContext context) => SizedBox(
        height: 52,
        child: Padding(
          padding: const EdgeInsets.only(left: 16, right: 6),
          child: Row(children: [Expanded(child: Text(title, style: context.text.headlineSmall)), ?trailing]),
        ),
      );
}

/// Two or three choices side by side.
class Segments extends StatelessWidget {
  const Segments({super.key, required this.labels, required this.selected, required this.onChanged, this.position});
  final List<String> labels;
  final int selected;
  final ValueChanged<int> onChanged;

  /// Where the highlight is right now, such as 0.4 on the way from the first to the second. It follows a finger.
  final double? position;

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    return Container(
      height: 42, padding: const EdgeInsets.all(3),
      decoration: BoxDecoration(color: c.sunk, borderRadius: BorderRadius.circular(13)),
      child: Stack(children: [
        AnimatedAlign(
          duration: position == null ? const Duration(milliseconds: 200) : Duration.zero, curve: Curves.easeOutCubic,
          alignment: Alignment(labels.length == 1 ? 0 : (position ?? selected) / (labels.length - 1) * 2 - 1, 0),
          child: FractionallySizedBox(widthFactor: 1 / labels.length, heightFactor: 1, child: DecoratedBox(decoration: BoxDecoration(color: c.brand, borderRadius: BorderRadius.circular(10)))),
        ),
        Row(children: [
          for (final (i, label) in labels.indexed)
            Expanded(
              child: Semantics(
                button: true, selected: i == selected,
                child: GestureDetector(
                  behavior: HitTestBehavior.opaque, onTap: () => onChanged(i),
                  child: Center(child: Text(label, maxLines: 1, overflow: TextOverflow.ellipsis, style: context.text.titleSmall?.copyWith(fontSize: 14.5, color: i == selected ? c.onBrand : c.soft))),
                ),
              ),
            ),
        ]),
      ]),
    );
  }
}

/// Pages next to each other under their [Segments]. Swipe left and right, or tap a name.
class SwipeTabs extends StatefulWidget {
  const SwipeTabs({super.key, required this.labels, required this.page});
  final List<String> labels;
  final Widget Function(int index) page;

  @override
  State<SwipeTabs> createState() => _SwipeTabsState();
}

class _SwipeTabsState extends State<SwipeTabs> {
  final _pages = PageController();

  @override
  void dispose() {
    _pages.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) => Column(children: [
        Padding(
          padding: const EdgeInsets.fromLTRB(14, 0, 14, 8),
          child: ListenableBuilder(
            listenable: _pages,
            builder: (_, _) {
              final position = (_pages.hasClients && _pages.position.hasContentDimensions ? _pages.page! : 0.0).clamp(0.0, widget.labels.length - 1.0);
              return Segments(
                labels: widget.labels, selected: position.round(), position: position,
                onChanged: (i) => _pages.animateToPage(i, duration: const Duration(milliseconds: 280), curve: Curves.easeOutCubic),
              );
            },
          ),
        ),
        Expanded(
          child: PageView.builder(controller: _pages, itemCount: widget.labels.length, itemBuilder: (_, i) => _KeptPage(child: widget.page(i))),
        ),
      ]);
}

/// Stays as it was, and as far scrolled, while another page is shown.
class _KeptPage extends StatefulWidget {
  const _KeptPage({required this.child});
  final Widget child;

  @override
  State<_KeptPage> createState() => _KeptPageState();
}

class _KeptPageState extends State<_KeptPage> with AutomaticKeepAliveClientMixin {
  @override
  bool get wantKeepAlive => true;

  @override
  Widget build(BuildContext context) {
    super.build(context);
    return widget.child;
  }
}

/// A row that opens something, used in menus.
class MenuRow extends StatelessWidget {
  const MenuRow(this.icon, this.title, {super.key, this.hint, this.onTap, this.trailing, this.danger = false});
  final IconData icon;
  final String title;
  final String? hint;
  final VoidCallback? onTap;
  final Widget? trailing;
  final bool danger;

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    return InkWell(
      onTap: onTap,
      child: Padding(
        padding: const EdgeInsets.symmetric(horizontal: 13, vertical: 9),
        child: Row(children: [
          Container(
            width: 34, height: 34,
            decoration: BoxDecoration(color: danger ? c.badBg : c.sunk, borderRadius: BorderRadius.circular(10)),
            child: Icon(icon, size: 18, color: danger ? c.bad : c.teaText),
          ),
          const SizedBox(width: 12),
          Expanded(
            child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
              Text(title, style: context.text.titleSmall?.copyWith(color: danger ? c.bad : c.ink)),
              if (hint != null) Text(hint!, style: context.text.bodySmall),
            ]),
          ),
          trailing ?? (onTap == null ? const SizedBox() : Icon(LucideIcons.chevronRight, size: 18, color: c.soft)),
        ]),
      ),
    );
  }
}

/// Rows in one panel with thin lines between them.
class RowGroup extends StatelessWidget {
  const RowGroup({super.key, required this.children});
  final List<Widget> children;

  @override
  Widget build(BuildContext context) => Panel(
        padding: EdgeInsets.zero,
        child: Column(children: [
          for (final (i, child) in children.indexed) ...[if (i > 0) const Divider(indent: 59), child],
        ]),
      );
}

/// A photo from the server with a calm stand-in while it loads or when it is missing.
class Photo extends StatelessWidget {
  const Photo(this.url, {super.key, this.icon = LucideIcons.coffee, this.height, this.width});
  final String? url;
  final IconData icon;
  final double? height, width;

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    final empty = ColoredBox(color: c.sunk, child: Center(child: Icon(icon, color: c.teaText, size: 26)));
    return SizedBox(
      height: height, width: width,
      child: url == null
          ? empty
          : CachedNetworkImage(
              imageUrl: url!, fit: BoxFit.cover, memCacheWidth: 900, fadeInDuration: const Duration(milliseconds: 160),
              placeholder: (_, _) => ColoredBox(color: c.sunk), errorWidget: (_, _, _) => empty,
            ),
    );
  }
}

/// Name and age: the short line used everywhere a person appears.
class PersonLine extends StatelessWidget {
  const PersonLine(this.person, {super.key, this.hint, this.trailing, this.size = 50, this.onTap});
  final Person person;
  final String? hint;
  final Widget? trailing;
  final double size;
  final VoidCallback? onTap;

  @override
  Widget build(BuildContext context) => InkWell(
        onTap: onTap,
        borderRadius: BorderRadius.circular(14),
        child: Row(children: [
          Face(name: person.name, url: person.photoUrl, size: size),
          const SizedBox(width: 11),
          Expanded(
            child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
              Text(person.title, style: context.text.titleSmall, maxLines: 1, overflow: TextOverflow.ellipsis),
              if (hint != null) Text(hint!, maxLines: 1, overflow: TextOverflow.ellipsis, style: context.text.bodySmall),
            ]),
          ),
          ?trailing,
        ]),
      );
}

Future<void> openMap(String name, Venue? venue) {
  sl<Tracker>().event('map');
  final link = venue?.mapUrl ?? 'https://www.google.com/maps/search/?api=1&query=${Uri.encodeComponent('$name ${venue?.address ?? ''} Nepal')}';
  return launchUrl(Uri.parse(link), mode: LaunchMode.externalApplication);
}
