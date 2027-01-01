import 'dart:typed_data';

import 'package:cached_network_image/cached_network_image.dart';
import 'package:get/get.dart' hide ContextExtensionss;
import 'package:lottie/lottie.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';
import 'package:material_ui/material_ui.dart';
import 'package:skeletonizer/skeletonizer.dart';

import '../../data/models/models.dart';
import '../network/api_exception.dart';
import '../theme/colors.dart';
import '../utils/format.dart';

enum Anim { steam, loading, empty, cheers }

class ChiyaAnimation extends StatelessWidget {
  const ChiyaAnimation(this.anim, {super.key, this.size = 120, this.repeat = true});
  final Anim anim;
  final double size;
  final bool repeat;

  @override
  Widget build(BuildContext context) => RepaintBoundary(
        child: ExcludeSemantics(
          child: Lottie.asset(
            'assets/lottie/${anim.name}.json',
            width: size, height: size, repeat: repeat,
            animate: !MediaQuery.disableAnimationsOf(context), // respects the phone's reduced-motion setting
          ),
        ),
      );
}

/// Loading, empty and error screens share one shape.
class StateView extends StatelessWidget {
  const StateView({super.key, required this.anim, required this.title, this.body, this.action, this.onAction});

  factory StateView.error(ApiException error, VoidCallback retry) => StateView(
        anim: Anim.empty, title: 'error_title'.tr, body: error.message, action: 'retry'.tr, onAction: retry,
      );

  final Anim anim;
  final String title;
  final String? body, action;
  final VoidCallback? onAction;

  @override
  Widget build(BuildContext context) => Center(
        child: Padding(
          padding: const EdgeInsets.symmetric(horizontal: 32, vertical: 20),
          child: Column(mainAxisSize: MainAxisSize.min, children: [
            ChiyaAnimation(anim, size: 116),
            Text(title, style: context.text.titleMedium, textAlign: TextAlign.center),
            if (body != null) ...[
              const SizedBox(height: 4),
              ConstrainedBox(
                constraints: const BoxConstraints(maxWidth: 300),
                child: Text(body!, textAlign: TextAlign.center, style: context.text.bodyMedium?.copyWith(color: context.colors.soft)),
              ),
            ],
            if (action != null) ...[
              const SizedBox(height: 14),
              OutlinedButton(onPressed: onAction, child: Text(action!)),
            ],
          ]),
        ),
      );
}

class LoadingView extends StatelessWidget {
  const LoadingView({super.key});

  @override
  Widget build(BuildContext context) => const Center(child: ChiyaAnimation(Anim.loading, size: 96));
}

/// A photo, or a calm coloured initial when there is none.
class Face extends StatelessWidget {
  const Face({super.key, required this.name, this.url, this.bytes, this.size = 48, this.height, this.radius});
  final String name;
  final String? url;

  /// A picture that is already on this phone, shown instead of [url].
  final Uint8List? bytes;
  final double size;
  final double? height, radius;

  static const _washes = [
    (Color(0xFFF4D9B4), Color(0xFF6B3A12)), (Color(0xFFDCE6CC), Color(0xFF3B5A25)),
    (Color(0xFFF3CFC0), Color(0xFF85321B)), (Color(0xFFE6D8EA), Color(0xFF5D3A6B)), (Color(0xFFD3E3E4), Color(0xFF24555A)),
  ];

  @override
  Widget build(BuildContext context) {
    final (wash, ink) = _washes[name.hashCode.abs() % _washes.length];
    final loading = Skeletonizer.maybeOf(context)?.enabled ?? false; // the bright washes would flash in the dark theme
    final letter = loading ? ColoredBox(color: context.colors.sunk) : ColoredBox(
      color: wash,
      child: Center(
        child: Text(
          name.isEmpty ? '' : name.characters.first.toUpperCase(),
          style: context.text.headlineMedium?.copyWith(color: ink, fontSize: size * .4, height: 1),
        ),
      ),
    );
    final pixels = ((height ?? size) * MediaQuery.devicePixelRatioOf(context)).round();
    return ClipRRect(
      borderRadius: BorderRadius.circular(radius ?? size * .32),
      child: SizedBox(
        width: size, height: height ?? size,
        child: bytes != null
            ? Image.memory(bytes!, fit: BoxFit.cover, cacheHeight: pixels, gaplessPlayback: true, errorBuilder: (_, _, _) => letter)
            : url == null
            ? letter
            : CachedNetworkImage(
                imageUrl: url!, fit: BoxFit.cover, memCacheHeight: pixels, // decode only what is shown
                fadeInDuration: const Duration(milliseconds: 160),
                placeholder: (_, _) => ColoredBox(color: wash), errorWidget: (_, _, _) => letter,
              ),
      ),
    );
  }
}

/// A text that gets a little smaller on narrow phones instead of being cut off.
class OneLine extends StatelessWidget {
  const OneLine(this.text, {super.key, this.style});
  final String text;
  final TextStyle? style;

  @override
  Widget build(BuildContext context) => FittedBox(fit: BoxFit.scaleDown, child: Text(text, maxLines: 1, style: style));
}

/// A main button that shows it is working and cannot be tapped twice.
class BusyButton extends StatefulWidget {
  const BusyButton({super.key, required this.label, required this.onPressed, this.icon, this.outlined = false, this.danger = false});
  final String label;
  final IconData? icon;
  final Future<void> Function()? onPressed;
  final bool outlined, danger;

  @override
  State<BusyButton> createState() => _BusyButtonState();
}

class _BusyButtonState extends State<BusyButton> {
  bool _busy = false;

  Future<void> _run() async {
    if (_busy) return;
    setState(() => _busy = true);
    try {
      await widget.onPressed!();
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    final child = Stack(alignment: Alignment.center, children: [
      Visibility(
        visible: !_busy, maintainSize: true, maintainAnimation: true, maintainState: true,
        child: Row(mainAxisSize: MainAxisSize.min, children: [
          if (widget.icon != null) ...[Icon(widget.icon, size: 18), const SizedBox(width: 7)],
          Flexible(child: OneLine(widget.label)),
        ]),
      ),
      if (_busy) SizedBox.square(dimension: 20, child: CircularProgressIndicator(strokeWidth: 2.4, color: widget.outlined ? c.tea : c.onBrand)),
    ]);
    final onPressed = widget.onPressed == null ? null : _run;
    if (widget.outlined) {
      return OutlinedButton(onPressed: onPressed, style: widget.danger ? OutlinedButton.styleFrom(foregroundColor: c.bad) : null, child: child);
    }
    return FilledButton(
      onPressed: onPressed,
      style: widget.danger ? FilledButton.styleFrom(backgroundColor: c.bad, foregroundColor: c.badBg) : null,
      child: child,
    );
  }
}

class Panel extends StatelessWidget {
  const Panel({super.key, required this.child, this.padding = const EdgeInsets.all(14), this.onTap, this.color});
  final Widget child;
  final EdgeInsets padding;
  final VoidCallback? onTap;
  final Color? color;

  @override
  Widget build(BuildContext context) => Material(
        color: color ?? context.colors.card,
        clipBehavior: Clip.antiAlias,
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(18), side: BorderSide(color: context.colors.line)),
        child: InkWell(onTap: onTap, child: Padding(padding: padding, child: child)),
      );
}

class InfoLine extends StatelessWidget {
  const InfoLine(this.icon, this.text, {super.key, this.color, this.strong = false, this.maxLines = 1});
  final IconData icon;
  final String text;
  final Color? color;
  final bool strong;
  final int maxLines;

  @override
  Widget build(BuildContext context) {
    final style = strong ? context.text.titleSmall : context.text.bodySmall;
    return Row(crossAxisAlignment: maxLines > 1 ? CrossAxisAlignment.start : CrossAxisAlignment.center, children: [
      Padding(padding: EdgeInsets.only(top: maxLines > 1 ? 2 : 0), child: Icon(icon, size: 16, color: color ?? context.colors.teaText)),
      const SizedBox(width: 6),
      Flexible(child: Text(text, style: style?.copyWith(color: color), maxLines: maxLines, overflow: TextOverflow.ellipsis)),
    ]);
  }
}

class SectionTitle extends StatelessWidget {
  const SectionTitle(this.text, {super.key, this.trailing, this.hint});
  final String text;
  final String? hint;
  final Widget? trailing;

  @override
  Widget build(BuildContext context) => Padding(
        padding: const EdgeInsets.only(bottom: 8),
        child: Row(children: [
          Expanded(
            child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
              Text(text, style: context.text.titleMedium),
              if (hint != null) Text(hint!, style: context.text.bodySmall),
            ]),
          ),
          ?trailing,
        ]),
      );
}

/// Selectable chip used for every choice in the app.
class Choice extends StatelessWidget {
  const Choice({super.key, required this.label, required this.selected, this.onTap, this.icon});
  final String label;
  final bool selected;
  final VoidCallback? onTap;
  final IconData? icon;

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    return Semantics(
      button: true, selected: selected,
      child: Material(
        color: selected ? c.brand : c.card,
        shape: StadiumBorder(side: BorderSide(color: selected ? c.brand : c.soft.withValues(alpha: .4))),
        clipBehavior: Clip.antiAlias,
        child: InkWell(
          onTap: onTap,
          child: Padding(
            padding: const EdgeInsets.symmetric(horizontal: 13, vertical: 8),
            child: Row(mainAxisSize: MainAxisSize.min, children: [
              if (icon != null) ...[Icon(icon, size: 16, color: selected ? c.onBrand : c.teaText), const SizedBox(width: 6)],
              Text(label, style: context.text.bodyMedium?.copyWith(height: 1.2, color: selected ? c.onBrand : c.ink, fontWeight: selected ? FontWeight.w600 : FontWeight.w500)),
            ]),
          ),
        ),
      ),
    );
  }
}

/// One to five cups of Chiya.
class CupRating extends StatelessWidget {
  const CupRating({super.key, required this.value, required this.onChanged});
  final int value;
  final ValueChanged<int> onChanged;

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    return Row(mainAxisAlignment: MainAxisAlignment.spaceBetween, children: [
      for (var i = 1; i <= 5; i++)
        Semantics(
          button: true, selected: value == i, label: Format.number(i),
          child: InkWell(
            onTap: () => onChanged(i), borderRadius: BorderRadius.circular(16),
            child: AnimatedContainer(
              duration: const Duration(milliseconds: 150), width: 52, height: 50,
              decoration: BoxDecoration(color: i <= value ? c.tea : c.sunk, borderRadius: BorderRadius.circular(16)),
              child: Icon(LucideIcons.coffee, color: i <= value ? const Color(0xFF2A160B) : c.soft),
            ),
          ),
        ),
    ]);
  }
}

class Tag extends StatelessWidget {
  const Tag(this.text, {super.key, this.icon, this.highlight = false});
  final String text;
  final IconData? icon;
  final bool highlight;

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    final ink = highlight ? c.warn : c.ink;
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 3),
      decoration: BoxDecoration(color: highlight ? c.warnBg : c.sunk, borderRadius: BorderRadius.circular(99)),
      child: Row(mainAxisSize: MainAxisSize.min, children: [
        if (icon != null) ...[Icon(icon, size: 13, color: ink), const SizedBox(width: 4)],
        Flexible(child: Text(text, maxLines: 1, overflow: TextOverflow.ellipsis, style: context.text.labelMedium?.copyWith(color: ink))),
      ]),
    );
  }
}

enum Tone { neutral, good, warn, bad }

class StatusPill extends StatelessWidget {
  const StatusPill(this.text, this.tone, {super.key});

  factory StatusPill.invitation(InvitationStatus s) => StatusPill(
        'status_${s.name}'.tr,
        switch (s) { InvitationStatus.pending => Tone.warn, InvitationStatus.accepted => Tone.good, InvitationStatus.declined => Tone.bad, _ => Tone.neutral },
      );

  factory StatusPill.meetup(MeetupStatus s) => StatusPill(
        'status_${s.name}'.tr,
        switch (s) { MeetupStatus.upcoming => Tone.warn, MeetupStatus.completed => Tone.good, MeetupStatus.cancelled => Tone.bad },
      );

  final String text;
  final Tone tone;

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    final (ink, wash, icon) = switch (tone) {
      Tone.good => (c.good, c.goodBg, LucideIcons.check),
      Tone.warn => (c.warn, c.warnBg, LucideIcons.clock3),
      Tone.bad => (c.bad, c.badBg, LucideIcons.x),
      Tone.neutral => (c.soft, c.sunk, LucideIcons.minus),
    };
    return Container(
      padding: const EdgeInsets.fromLTRB(7, 2, 9, 2),
      decoration: BoxDecoration(color: wash, borderRadius: BorderRadius.circular(99)),
      child: Row(mainAxisSize: MainAxisSize.min, children: [
        Icon(icon, size: 13, color: ink), const SizedBox(width: 4),
        Text(text, style: context.text.labelMedium?.copyWith(color: ink, fontWeight: FontWeight.w600)),
      ]),
    );
  }
}

/// Keeps text comfortable on tablets while backgrounds stay full width.
class PageWidth extends StatelessWidget {
  const PageWidth({super.key, required this.child, this.max = 640, this.fill = true});
  final Widget child;

  /// False to be only as tall as the content.
  final bool fill;
  final double max;

  @override
  Widget build(BuildContext context) =>
      Align(alignment: Alignment.topCenter, heightFactor: fill ? null : 1, child: ConstrainedBox(constraints: BoxConstraints(maxWidth: max), child: child));
}

/// Bottom area for the main action of a page.
class ActionBar extends StatelessWidget {
  const ActionBar({super.key, required this.children});
  final List<Widget> children;

  @override
  Widget build(BuildContext context) => DecoratedBox(
        decoration: BoxDecoration(color: context.colors.card, border: Border(top: BorderSide(color: context.colors.line))),
        child: SafeArea(
          top: false,
          child: Padding(
            padding: const EdgeInsets.fromLTRB(14, 9, 14, 9),
            child: Center(heightFactor: 1, child: ConstrainedBox(constraints: const BoxConstraints(maxWidth: 640), child: Row(spacing: 9, children: children))),
          ),
        ),
      );
}

extension PurposeLook on Purpose {
  String get label => 'purpose_$key'.tr;
  String get hint => 'purpose_${key}_hint'.tr;
  IconData get icon => switch (this) {
        Purpose.friendship => LucideIcons.handshake,
        Purpose.romantic => LucideIcons.heart,
        Purpose.casualGuff => LucideIcons.messageCircle,
        Purpose.networking => LucideIcons.briefcase,
        Purpose.sharedInterests => LucideIcons.sparkles,
      };
}
