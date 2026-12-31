import 'dart:async';
import 'dart:math';

import 'package:camera/camera.dart';
import 'package:flutter/foundation.dart' show kIsWeb;
import 'package:flutter/services.dart';
import 'package:get/get.dart' hide ContextExtensionss;
import 'package:lucide_icons_flutter/lucide_icons.dart';
import 'package:material_ui/material_ui.dart';

import '../../app/di.dart';
import '../../core/network/api_exception.dart';
import '../../core/services/session.dart';
import '../../core/services/tracker.dart';
import '../../core/widgets/common.dart';
import '../../data/repositories/repositories.dart';
import '../setup/profile_form.dart';

enum _Phase { ready, straight, turn, checking, approved, review, failed, noCamera }

/// Hands-free: one tap, then two pictures are taken by themselves. The server compares them with the profile photo.
class FaceScanPage extends StatefulWidget {
  const FaceScanPage({super.key});

  @override
  State<FaceScanPage> createState() => _FaceScanPageState();
}

class _FaceScanPageState extends State<FaceScanPage> with WidgetsBindingObserver, SingleTickerProviderStateMixin {
  static const _night = Color(0xFF1B110B), _cream = Color(0xFFFBEBD5), _tea = Color(0xFFF0933F), _good = Color(0xFFA9D291), _bad = Color(0xFFF3A096);

  late final _spin = AnimationController(vsync: this, duration: const Duration(milliseconds: 1600));
  CameraController? _camera;
  _Phase _phase = _Phase.ready;
  int _count = 0, _run = 0;
  String? _problem;

  bool get _scanning => _phase == _Phase.straight || _phase == _Phase.turn;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addObserver(this);
    _open();
  }

  @override
  void dispose() {
    _run++;
    WidgetsBinding.instance.removeObserver(this);
    _spin.dispose();
    _camera?.dispose();
    super.dispose();
  }

  /// Other apps need the camera when ours is in the background.
  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    if (state == AppLifecycleState.paused) {
      _run++;
      _camera?.dispose();
      setState(() {
        _camera = null;
        if (_scanning) _phase = _Phase.ready;
      });
    } else if (state == AppLifecycleState.resumed && _camera == null) {
      _open();
    }
  }

  Future<void> _open() async {
    try {
      final all = await availableCameras();
      final front = all.where((c) => c.lensDirection == CameraLensDirection.front).firstOrNull ?? all.first;
      final camera = CameraController(front, ResolutionPreset.high, enableAudio: false, imageFormatGroup: ImageFormatGroup.jpeg);
      await camera.initialize();
      if (!mounted) return await camera.dispose();
      setState(() {
        _camera = camera;
        if (_phase == _Phase.noCamera) _phase = _Phase.ready;
      });
    } catch (_) { // not allowed, in use by another app, or no camera at all
      if (mounted) setState(() => _phase = _Phase.noCamera);
    }
  }

  Future<void> _start() async {
    final run = ++_run;
    sl<Tracker>().event('face_scan');
    try {
      final straight = await _take(_Phase.straight, run);
      final turned = straight == null ? null : await _take(_Phase.turn, run);
      if (turned == null) return;
      _spin.repeat();
      setState(() => _phase = _Phase.checking);
      final me = await sl<AccountRepository>().scanFace(straight!, turned);
      if (run == _run) _finish(me.isVerified ? _Phase.approved : _Phase.review);
      sl<Session>().update(me);
    } on ApiException catch (e) {
      if (run == _run) _finish(_Phase.failed, e.message);
    } catch (_) {
      if (run == _run) _finish(_Phase.failed, 'scan_camera_failed'.tr);
    }
  }

  /// Counts down, then takes a picture. Null when the scan was stopped.
  Future<Uint8List?> _take(_Phase phase, int run) async {
    setState(() => _phase = phase);
    for (var n = 3; n > 0; n--) {
      setState(() => _count = n);
      await Future<void>.delayed(const Duration(milliseconds: 900));
      if (run != _run) return null;
    }
    final picture = await (await _camera!.takePicture()).readAsBytes();
    HapticFeedback.mediumImpact().ignore();
    return run == _run ? picture : null;
  }

  void _finish(_Phase phase, [String? problem]) {
    _spin.stop();
    HapticFeedback.heavyImpact().ignore();
    setState(() {
      _phase = phase;
      _problem = problem;
    });
  }

  Future<void> _otherPhoto() async {
    if (!await changePhoto(context) || !mounted) return;
    sl<Session>().isVerified ? Get.back<void>() : setState(() => _phase = _Phase.ready);
  }

  @override
  Widget build(BuildContext context) {
    final (title, body) = switch (_phase) {
      _Phase.ready => ('scan_ready', 'scan_ready_body'),
      _Phase.straight => ('scan_straight', 'scan_straight_body'),
      _Phase.turn => ('scan_turn', 'scan_turn_body'),
      _Phase.checking => ('scan_checking', 'scan_checking_body'),
      _Phase.approved => ('verify_done', 'verify_done_body'),
      _Phase.review => ('verify_waiting', 'verify_waiting_body'),
      _Phase.failed => ('scan_failed', ''),
      _Phase.noCamera => ('scan_no_camera', 'scan_no_camera_body'),
    };
    return AnnotatedRegion(
      value: SystemUiOverlayStyle.light,
      child: Scaffold(
        backgroundColor: _night,
        body: SafeArea(
          child: PageWidth(
            max: 460,
            child: Padding(
              padding: const EdgeInsets.fromLTRB(20, 6, 20, 16),
              child: Column(children: [
                Row(children: [
                  IconButton(onPressed: Get.back<void>, tooltip: 'close'.tr, icon: const Icon(LucideIcons.x, color: _cream)),
                  Expanded(child: _Dots(done: switch (_phase) { _Phase.ready || _Phase.failed || _Phase.noCamera => 0, _Phase.straight => 1, _Phase.turn => 2, _ => 3 })),
                  const SizedBox(width: 48),
                ]),
                Expanded(child: Center(child: _oval())),
                const SizedBox(height: 14),
                Semantics(
                  liveRegion: true,
                  child: AnimatedSwitcher(
                    duration: const Duration(milliseconds: 260),
                    child: Column(key: ValueKey(_phase), children: [
                      Text(title.tr, textAlign: TextAlign.center, style: Theme.of(context).textTheme.headlineSmall?.copyWith(color: _cream)),
                      const SizedBox(height: 4),
                      ConstrainedBox(
                        constraints: const BoxConstraints(minHeight: 44),
                        child: Text(_phase == _Phase.failed ? _problem ?? '' : body.tr, textAlign: TextAlign.center, style: Theme.of(context).textTheme.bodyMedium?.copyWith(color: _cream.withValues(alpha: .78))),
                      ),
                    ]),
                  ),
                ),
                const SizedBox(height: 12),
                SizedBox(height: 104, child: _actions()),
              ]),
            ),
          ),
        ),
      ),
    );
  }

  Widget _actions() {
    Widget wide(String text, VoidCallback? onTap) => SizedBox(
          width: double.infinity,
          child: FilledButton(onPressed: onTap, style: FilledButton.styleFrom(backgroundColor: _tea, foregroundColor: const Color(0xFF2A160B), disabledBackgroundColor: _tea.withValues(alpha: .35)), child: Text(text)),
        );
    return switch (_phase) {
      _Phase.ready => Column(children: [
          const Row(mainAxisAlignment: MainAxisAlignment.spaceEvenly, children: [
            _Tip(LucideIcons.sun, 'scan_tip_light'), _Tip(LucideIcons.glasses, 'scan_tip_glasses'), _Tip(LucideIcons.userRound, 'scan_tip_alone'),
          ]),
          const Spacer(),
          wide('scan_start'.tr, _camera == null ? null : _start),
        ]),
      _Phase.straight || _Phase.turn || _Phase.checking => const SizedBox(),
      _Phase.failed => Column(mainAxisAlignment: MainAxisAlignment.end, children: [
          wide('retry'.tr, _camera == null ? null : _start),
          TextButton(onPressed: _otherPhoto, child: Text('scan_other_photo'.tr, style: const TextStyle(color: _cream))),
        ]),
      _Phase.noCamera => Align(alignment: Alignment.bottomCenter, child: wide('retry'.tr, _open)),
      _Phase.approved || _Phase.review => Align(alignment: Alignment.bottomCenter, child: wide((_phase == _Phase.approved ? 'finish' : 'got_it').tr, Get.back<void>)),
    };
  }

  Widget _oval() => LayoutBuilder(builder: (context, box) {
        final height = min(box.maxHeight, 400.0), width = min(height * .76, box.maxWidth);
        final size = Size(width, width / .76);
        final still = MediaQuery.disableAnimationsOf(context);
        final done = switch (_phase) { _Phase.straight => .5 * (4 - _count) / 3, _Phase.turn => .5 + .5 * (4 - _count) / 3, _Phase.ready || _Phase.noCamera => 0.0, _ => 1.0 };
        final ink = switch (_phase) { _Phase.approved => _good, _Phase.failed => _bad, _ => _tea };
        return SizedBox.fromSize(
          size: size,
          child: Stack(alignment: Alignment.center, children: [
            Positioned.fill(
              child: TweenAnimationBuilder(
                tween: Tween(end: done), duration: const Duration(milliseconds: 600),
                builder: (_, value, _) => AnimatedBuilder(
                  animation: _spin,
                  builder: (_, _) => CustomPaint(painter: _Ring(value, ink, _cream.withValues(alpha: .18), _phase == _Phase.checking && !still ? _spin.value : null)),
                ),
              ),
            ),
            Positioned.fill(
              child: Padding(
                padding: const EdgeInsets.all(20),
                child: ClipOval(child: Stack(fit: StackFit.expand, children: [
                  const ColoredBox(color: Color(0xFF31231A)),
                  if (_camera case final camera?) _Preview(camera),
                  if (_phase == _Phase.checking || _phase == _Phase.approved || _phase == _Phase.review || _phase == _Phase.failed)
                    ColoredBox(color: _night.withValues(alpha: _phase == _Phase.failed ? .35 : .6)),
                ])),
              ),
            ),
            if (_phase == _Phase.ready && _camera == null || _phase == _Phase.checking) const ChiyaAnimation(Anim.loading, size: 110),
            if (_phase == _Phase.approved) const ChiyaAnimation(Anim.cheers, size: 190, repeat: false),
            if (_phase == _Phase.review) const Icon(LucideIcons.clock3, size: 74, color: _cream),
            if (_phase == _Phase.failed) const Icon(LucideIcons.rotateCcw, size: 60, color: _cream),
            if (_phase == _Phase.noCamera) const Icon(LucideIcons.cameraOff, size: 60, color: _cream),
            if (_phase == _Phase.turn) const _TurnHint(),
            if (_scanning)
              Positioned(
                bottom: 34,
                child: AnimatedSwitcher(
                  duration: const Duration(milliseconds: 180),
                  transitionBuilder: (child, a) => ScaleTransition(scale: a, child: child),
                  child: Container(
                    key: ValueKey(_count), width: 54, height: 54, alignment: Alignment.center,
                    decoration: BoxDecoration(color: _night.withValues(alpha: .72), shape: BoxShape.circle),
                    child: Text('count_$_count'.tr, style: Theme.of(context).textTheme.headlineMedium?.copyWith(color: _cream, height: 1.1)),
                  ),
                ),
              ),
          ]),
        );
      });
}

/// The camera picture, filling the oval without being squeezed.
class _Preview extends StatelessWidget {
  const _Preview(this.camera);
  final CameraController camera;

  @override
  Widget build(BuildContext context) {
    final upright = !kIsWeb && MediaQuery.orientationOf(context) == Orientation.portrait;
    final ratio = upright ? 1 / camera.value.aspectRatio : camera.value.aspectRatio;
    return FittedBox(
      fit: BoxFit.cover, clipBehavior: Clip.hardEdge,
      child: SizedBox(width: 300, height: 300 / ratio, child: CameraPreview(camera)),
    );
  }
}

/// Arrows that move to both sides: either one is fine.
class _TurnHint extends StatefulWidget {
  const _TurnHint();

  @override
  State<_TurnHint> createState() => _TurnHintState();
}

class _TurnHintState extends State<_TurnHint> with SingleTickerProviderStateMixin {
  late final _move = AnimationController(vsync: this, duration: const Duration(milliseconds: 800))..repeat(reverse: true);

  @override
  void dispose() {
    _move.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) => AnimatedBuilder(
        animation: _move,
        builder: (_, _) {
          final gap = 8 + 12 * Curves.easeInOut.transform(_move.value);
          Widget arrow(IconData icon) => Icon(icon, size: 44, color: Colors.white, shadows: const [Shadow(blurRadius: 12, color: Colors.black)]);
          return Padding(
            padding: EdgeInsets.symmetric(horizontal: 44 - gap),
            child: Row(mainAxisAlignment: MainAxisAlignment.spaceBetween, children: [arrow(LucideIcons.chevronsLeft), arrow(LucideIcons.chevronsRight)]),
          );
        },
      );
}

class _Tip extends StatelessWidget {
  const _Tip(this.icon, this.text);
  final IconData icon;
  final String text;

  @override
  Widget build(BuildContext context) => Expanded(
        child: Column(children: [
          Icon(icon, size: 19, color: _FaceScanPageState._tea),
          const SizedBox(height: 3),
          OneLine(text.tr, style: Theme.of(context).textTheme.bodySmall?.copyWith(color: _FaceScanPageState._cream)),
        ]),
      );
}

class _Dots extends StatelessWidget {
  const _Dots({required this.done});
  final int done;

  @override
  Widget build(BuildContext context) => Row(mainAxisAlignment: MainAxisAlignment.center, spacing: 6, children: [
        for (var i = 1; i <= 3; i++)
          AnimatedContainer(
            duration: const Duration(milliseconds: 250), width: i == done ? 26 : 10, height: 6,
            decoration: BoxDecoration(color: i <= done ? _FaceScanPageState._tea : _FaceScanPageState._cream.withValues(alpha: .25), borderRadius: BorderRadius.circular(9)),
          ),
      ]);
}

/// Small strokes around the oval that light up while the scan goes on.
class _Ring extends CustomPainter {
  _Ring(this.done, this.ink, this.rest, this.turn);
  final double done;
  final Color ink, rest;
  final double? turn;

  static const _strokes = 72;

  @override
  void paint(Canvas canvas, Size size) {
    final center = size.center(Offset.zero), a = size.width / 2 - 2, b = size.height / 2 - 2;
    for (var i = 0; i < _strokes; i++) {
      final part = i / _strokes, angle = 2 * pi * part - pi / 2;
      final way = Offset(cos(angle), sin(angle));
      final lit = part < done;
      final glow = turn == null ? 1.0 : pow(1 - (turn! - part + 1) % 1, 2).toDouble();
      canvas.drawLine(
        center + Offset(way.dx * a, way.dy * b), center + Offset(way.dx * (a - (lit ? 11 : 8)), way.dy * (b - (lit ? 11 : 8))),
        Paint()
          ..color = lit ? Color.lerp(rest, ink, glow)! : rest
          ..strokeWidth = 3
          ..strokeCap = StrokeCap.round,
      );
    }
  }

  @override
  bool shouldRepaint(_Ring old) => old.done != done || old.ink != ink || old.turn != turn;
}
