import 'package:material_ui/material_ui.dart';

import '../theme/colors.dart';

/// The Nepali chiya glass: our mark, and a progress meter that fills up.
class ChiyaGlass extends StatelessWidget {
  const ChiyaGlass({super.key, this.level = 1, this.size = 34, this.outline});
  final double level, size;
  final Color? outline;

  @override
  Widget build(BuildContext context) => TweenAnimationBuilder(
        tween: Tween(end: level.clamp(0.0, 1.0)),
        duration: const Duration(milliseconds: 500),
        curve: Curves.easeInOutCubic,
        builder: (_, value, _) => CustomPaint(
          size: Size(size * .78, size),
          painter: _GlassPainter(value, outline ?? context.colors.brand, context.colors.tea),
        ),
      );
}

class _GlassPainter extends CustomPainter {
  _GlassPainter(this.level, this.outline, this.tea);
  final double level;
  final Color outline, tea;

  @override
  void paint(Canvas canvas, Size size) {
    final w = size.width, h = size.height, stroke = h * .075, inset = stroke / 2;
    Path tumbler(double gap) => Path()
      ..moveTo(inset + gap, inset + gap)
      ..lineTo(w - inset - gap, inset + gap)
      ..lineTo(w * .84 - inset - gap * .8, h - inset - gap - h * .05)
      ..quadraticBezierTo(w * .83 - inset - gap, h - inset - gap, w * .74 - inset - gap, h - inset - gap)
      ..lineTo(w * .26 + inset + gap, h - inset - gap)
      ..quadraticBezierTo(w * .17 + inset + gap, h - inset - gap, w * .16 + inset + gap * .8, h - inset - gap - h * .05)
      ..close();

    if (level > 0) {
      final inner = tumbler(stroke * 1.25);
      final bounds = inner.getBounds();
      final top = bounds.bottom - bounds.height * .86 * level;
      canvas
        ..save()
        ..clipPath(inner)
        ..drawRect(Rect.fromLTRB(0, top, w, h), Paint()..color = tea)
        ..drawRect(Rect.fromLTWH(0, top, w, h * .06), Paint()..color = Colors.white.withValues(alpha: .45))
        ..restore();
    }
    canvas.drawPath(
      tumbler(0),
      Paint()
        ..color = outline
        ..style = PaintingStyle.stroke
        ..strokeWidth = stroke
        ..strokeJoin = StrokeJoin.round,
    );
  }

  @override
  bool shouldRepaint(_GlassPainter old) => old.level != level || old.outline != outline || old.tea != tea;
}
