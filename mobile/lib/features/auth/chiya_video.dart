import 'package:material_ui/material_ui.dart';
import 'package:video_player/video_player.dart';

/// A short silent loop of chiya being poured. Its first picture shows at once and
/// stays if the phone cannot play it, or asks for less motion.
class ChiyaVideo extends StatefulWidget {
  const ChiyaVideo({super.key});

  @override
  State<ChiyaVideo> createState() => _ChiyaVideoState();
}

class _ChiyaVideoState extends State<ChiyaVideo> {
  VideoPlayerController? _video;
  bool _ready = false;

  @override
  void didChangeDependencies() {
    super.didChangeDependencies();
    if (_video == null && !MediaQuery.disableAnimationsOf(context)) _start();
  }

  Future<void> _start() async {
    // Mixing keeps the person's own music playing.
    final video = _video = VideoPlayerController.asset('assets/video/chiya.mp4', videoPlayerOptions: VideoPlayerOptions(mixWithOthers: true));
    try {
      await video.initialize();
      await video.setVolume(0);
      await video.setLooping(true);
      if (!mounted) return;
      await video.play();
      if (mounted) setState(() => _ready = true);
    } catch (_) {
      // The picture is enough.
    }
  }

  @override
  void dispose() {
    _video?.dispose(); // frees the decoder as soon as someone has signed in
    super.dispose();
  }

  @override
  Widget build(BuildContext context) => ExcludeSemantics(
        child: RepaintBoundary(
          child: Stack(fit: StackFit.expand, children: [
            Image.asset('assets/video/chiya.jpg', fit: BoxFit.cover, gaplessPlayback: true),
            if (_ready)
              FittedBox(fit: BoxFit.cover, clipBehavior: Clip.hardEdge, child: SizedBox.fromSize(size: _video!.value.size, child: VideoPlayer(_video!))),
          ]),
        ),
      );
}
