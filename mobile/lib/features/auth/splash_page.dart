import 'dart:async';
import 'dart:math';

import 'package:flutter/services.dart';
import 'package:get/get.dart' hide ContextExtensionss;
import 'package:lottie/lottie.dart';
import 'package:material_ui/material_ui.dart';

import '../../app/di.dart';
import '../../app/routes.dart';
import '../../core/network/api_exception.dart';
import '../../core/services/catalogue_store.dart';
import '../../core/services/session.dart';
import '../../core/theme/colors.dart';
import '../../core/widgets/common.dart';
import '../discover/discover_page.dart';

/// Starts as the very picture the phone shows while opening the app, so nothing jumps: the
/// logo grows into the whole screen, its glass is poured again, and the main page opens out
/// of it ([SplashReveal]). Everything loads meanwhile; a slow network only sees more steam.
class SplashPage extends StatefulWidget {
  const SplashPage({super.key});

  @override
  State<SplashPage> createState() => _SplashPageState();
}

class _SplashPageState extends State<SplashPage> with SingleTickerProviderStateMixin {
  /// splash.json: 100 frames of pouring, then 120 frames of steam that repeat.
  static const _poured = 100 / 220;

  late final _motion = AnimationController(vsync: this, duration: const Duration(milliseconds: 3667));
  LottieComposition? _glass;
  ApiException? _error;

  @override
  void initState() {
    super.initState();
    // Keeps the phone's own picture up until ours can take over.
    WidgetsBinding.instance.deferFirstFrame();
    WidgetsBinding.instance.addPostFrameCallback((_) => _begin());
  }

  Future<void> _begin() async {
    try {
      _glass = await AssetLottie('assets/lottie/splash.json').load();
    } catch (_) {
      // The app opens without the glass, too.
    } finally {
      WidgetsBinding.instance.allowFirstFrame();
    }
    if (mounted) await _open();
  }

  Future<void> _open() async {
    setState(() => _error = null);
    final poured = _pour();
    try {
      await Future.wait([sl<CatalogueStore>().load(), sl<Session>().restore()]);
      if (!mounted) return;
      Get.put(DiscoverController(), permanent: true); // people load while the tea is poured
      await poured;
      if (mounted) unawaited(Get.offAllNamed<void>(Routes.shell)); // signed in or not
    } on ApiException catch (e) {
      await poured;
      if (mounted) setState(() => _error = e);
    }
  }

  Future<void> _pour() async {
    if (MediaQuery.disableAnimationsOf(context)) {
      _motion.value = _poured;
      return;
    }
    _motion.value = 0;
    await _motion.animateTo(_poured, duration: _motion.duration! * _poured);
    if (mounted) unawaited(_motion.repeat(min: _poured, max: 1, period: _motion.duration! * (1 - _poured)));
  }

  @override
  void dispose() {
    _motion.dispose();
    super.dispose();
  }

  /// How far one part of the pouring is, by frame.
  double _part(int from, int to, [Curve curve = Curves.easeOutCubic]) =>
      curve.transform(((_motion.value * 220 - from) / (to - from)).clamp(0, 1));

  @override
  Widget build(BuildContext context) {
    if (_error != null) return Scaffold(body: StateView.error(_error!, _open));

    final screen = MediaQuery.sizeOf(context);
    return Scaffold(
      body: AnimatedBuilder(
        animation: _motion,
        child: _glass == null
            ? null
            : RepaintBoundary(child: ExcludeSemantics(child: Lottie(composition: _glass, controller: _motion, fit: BoxFit.fill))),
        builder: (context, glass) {
          final grown = _part(4, 26, Curves.easeInOutCubic);
          return AnnotatedRegion<SystemUiOverlayStyle>(
            value: grown < .6 ? Theme.of(context).appBarTheme.systemOverlayStyle! : SystemUiOverlayStyle.light.copyWith(statusBarColor: Colors.transparent, systemNavigationBarColor: _tile.last),
            child: Stack(alignment: Alignment.center, children: [
              // 180: the size of the logo in the phone's own start picture.
              Container(
                width: 180 + (screen.width - 180) * grown, height: 180 + (screen.height - 180) * grown,
                decoration: BoxDecoration(
                  borderRadius: BorderRadius.circular(41 * (1 - grown)),
                  gradient: const LinearGradient(begin: Alignment.topCenter, end: Alignment.bottomCenter, colors: _tile),
                ),
              ),
              if (glass != null)
                OverflowBox(
                  maxWidth: double.infinity, maxHeight: double.infinity,
                  child: SizedBox(width: 820 * _scale, height: 3000 * _scale, child: glass),
                ),
              Positioned(
                left: 24, right: 24, top: screen.height / 2 + 108,
                child: Column(children: [
                  _rising(_part(50, 76), Text('app_name'.tr, textAlign: TextAlign.center, style: context.text.headlineMedium?.copyWith(color: const Color(0xFFFFF6E8), fontSize: 34, height: 1.2))),
                  const SizedBox(height: 2),
                  _rising(_part(60, 86), Text('tagline'.tr, textAlign: TextAlign.center, style: context.text.bodyLarge?.copyWith(color: const Color(0xFFFFCF9C)))),
                ]),
              ),
            ]),
          );
        },
      ),
    );
  }

  static const _scale = 180 / 512; // the drawing uses the pixels of logo.png
  static const _tile = [Color(0xFF8E4E27), Color(0xFF5B3017)]; // the logo's background

  Widget _rising(double part, Widget child) =>
      Opacity(opacity: part, child: Transform.translate(offset: Offset(0, 14 * (1 - part)), child: child));
}

/// The main page opens as a growing circle out of the glass and settles into place.
class SplashReveal extends CustomTransition {
  @override
  Widget buildTransition(BuildContext context, Curve? curve, Alignment? alignment, Animation<double> animation, Animation<double> secondaryAnimation, Widget child) {
    if (MediaQuery.disableAnimationsOf(context)) return FadeTransition(opacity: animation, child: child);
    final open = CurvedAnimation(parent: animation, curve: Curves.easeInOutCubic);
    return ClipPath(
      clipper: _Circle(open),
      child: ScaleTransition(scale: Tween(begin: 1.06, end: 1.0).animate(open), child: child),
    );
  }
}

class _Circle extends CustomClipper<Path> {
  _Circle(this.open) : super(reclip: open);
  final Animation<double> open;

  @override
  Path getClip(Size size) {
    final whole = Offset.zero & size;
    if (open.value >= 1) return Path()..addRect(whole);
    return Path()..addOval(Rect.fromCircle(center: whole.center, radius: open.value * sqrt(size.width * size.width + size.height * size.height) / 2));
  }

  @override
  bool shouldReclip(_Circle old) => old.open != open;
}
