import 'package:cached_network_image/cached_network_image.dart';
import 'package:flutter/services.dart';
import 'package:get/get.dart' hide ContextExtensionss;
import 'package:lucide_icons_flutter/lucide_icons.dart';
import 'package:material_ui/material_ui.dart';

/// Opens a photo on the whole screen. Give [bytes] when the picture is already on this phone.
Future<void> viewPhoto(BuildContext context, {required String name, String? url, Uint8List? bytes}) => Navigator.of(context).push(
      PageRouteBuilder<void>(
        transitionDuration: const Duration(milliseconds: 220), reverseTransitionDuration: const Duration(milliseconds: 180),
        pageBuilder: (_, _, _) => PhotoViewer(name: name, url: url, bytes: bytes),
        transitionsBuilder: (_, motion, _, child) => FadeTransition(
          opacity: motion,
          child: ScaleTransition(scale: Tween(begin: .94, end: 1.0).animate(CurvedAnimation(parent: motion, curve: Curves.easeOutCubic)), child: child),
        ),
      ),
    );

/// Pinch to zoom, drag to look around, tap twice to zoom in and out again.
class PhotoViewer extends StatefulWidget {
  const PhotoViewer({super.key, required this.name, this.url, this.bytes});
  final String name;
  final String? url;
  final Uint8List? bytes;

  @override
  State<PhotoViewer> createState() => _PhotoViewerState();
}

class _PhotoViewerState extends State<PhotoViewer> with SingleTickerProviderStateMixin {
  static const _closer = 2.5;

  final _view = TransformationController();
  late final AnimationController _motion = AnimationController(vsync: this, duration: const Duration(milliseconds: 220))..addListener(() => _view.value = _path!.evaluate(_curve));
  late final _curve = CurvedAnimation(parent: _motion, curve: Curves.easeOutCubic);
  Matrix4Tween? _path;
  Offset _tap = Offset.zero;

  @override
  void dispose() {
    _curve.dispose();
    _motion.dispose();
    _view.dispose();
    super.dispose();
  }

  /// Zooms in on the spot that was tapped, or back to the whole photo.
  void _zoom() {
    final zoomed = _view.value.getMaxScaleOnAxis() > 1.01;
    final target = zoomed
        ? Matrix4.identity()
        : (Matrix4.identity()
          ..translateByDouble(-_tap.dx * (_closer - 1), -_tap.dy * (_closer - 1), 0, 1)
          ..scaleByDouble(_closer, _closer, 1, 1));
    _path = Matrix4Tween(begin: _view.value, end: target);
    _motion.forward(from: 0);
  }

  @override
  Widget build(BuildContext context) {
    const missing = Center(child: Icon(LucideIcons.imageOff, color: Colors.white54, size: 48));
    final photo = widget.bytes != null
        ? Image.memory(widget.bytes!, fit: BoxFit.contain, errorBuilder: (_, _, _) => missing)
        : CachedNetworkImage(
            imageUrl: widget.url ?? '', fit: BoxFit.contain, fadeInDuration: const Duration(milliseconds: 120),
            placeholder: (_, _) => const Center(child: CircularProgressIndicator(strokeWidth: 2.6, color: Colors.white)), errorWidget: (_, _, _) => missing,
          );
    return AnnotatedRegion<SystemUiOverlayStyle>(
      value: SystemUiOverlayStyle.light.copyWith(statusBarColor: Colors.transparent, systemNavigationBarColor: Colors.black, systemNavigationBarIconBrightness: Brightness.light),
      child: Scaffold(
        backgroundColor: Colors.black,
        body: Stack(fit: StackFit.expand, children: [
          GestureDetector(
            onDoubleTapDown: (details) => _tap = details.localPosition,
            onDoubleTap: _zoom,
            child: InteractiveViewer(
              transformationController: _view, minScale: 1, maxScale: 5,
              onInteractionStart: (_) => _motion.stop(), // fingers win over the animation
              child: Semantics(image: true, label: widget.name, child: SizedBox.expand(child: photo)),
            ),
          ),
          SafeArea(
            child: Align(
              alignment: Alignment.topLeft,
              child: Padding(
                padding: const EdgeInsets.all(8),
                child: IconButton(
                  tooltip: 'close'.tr, onPressed: () => Navigator.pop(context), icon: const Icon(LucideIcons.x),
                  style: IconButton.styleFrom(foregroundColor: Colors.white, backgroundColor: Colors.black45),
                ),
              ),
            ),
          ),
        ]),
      ),
    );
  }
}
