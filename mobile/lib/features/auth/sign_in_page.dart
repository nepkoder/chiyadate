import 'package:flutter/gestures.dart';
import 'package:flutter/services.dart';
import 'package:get/get.dart' hide ContextExtensionss;
import 'package:lucide_icons_flutter/lucide_icons.dart';
import 'package:material_ui/material_ui.dart';

import '../../app/di.dart';
import '../../app/member_gate.dart';
import '../../app/routes.dart';
import '../../core/network/api_exception.dart';
import '../../core/services/session.dart';
import '../../core/services/settings.dart';
import '../../core/services/telemetry.dart';
import '../../core/services/tracker.dart';
import '../../core/theme/colors.dart';
import '../../core/widgets/common.dart';
import '../../core/widgets/toast.dart';
import '../legal/legal_page.dart';
import 'chiya_video.dart';

/// The welcome page on the first start, and the sign-in page whenever an action needs an account.
class SignInPage extends StatelessWidget {
  const SignInPage({super.key, this.reason});

  /// What the person was about to do. Null on the welcome page.
  final AskFor? reason;

  void _enter() => Get.offAllNamed<void>(Routes.shell)?.ignore();

  Future<void> _signIn(BuildContext context) async {
    final session = sl<Session>();
    try {
      if (!await session.signIn() || !context.mounted) return;
      reason == null ? _enter() : Navigator.pop(context); // whoever asked carries on
    } on ApiException catch (e) {
      Toast.error(e);
    } catch (e, stack) {
      sl<Telemetry>().error(e, stack);
      sl<Tracker>().event('problem', 'google sign-in');
      Toast.error(sl<Telemetry>().isOn ? 'signin_failed'.tr : 'signin_unavailable'.tr);
    }
  }

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    return AnnotatedRegion<SystemUiOverlayStyle>(
      value: SystemUiOverlayStyle.light.copyWith(statusBarColor: Colors.transparent, systemNavigationBarColor: c.page, systemNavigationBarIconBrightness: Theme.of(context).brightness == Brightness.light ? Brightness.dark : Brightness.light),
      child: Scaffold(
      backgroundColor: c.hero,
      body: Stack(children: [
        Column(children: [
          Expanded(
            child: Stack(fit: StackFit.expand, children: [
              const ChiyaVideo(),
              Align(
                alignment: Alignment.bottomCenter,
                child: Container(height: 26, decoration: BoxDecoration(color: c.page, borderRadius: const BorderRadius.vertical(top: Radius.circular(26)))),
              ),
            ]),
          ),
          ColoredBox(
            color: c.page,
            child: SafeArea(
              top: false,
              child: PageWidth(
                max: 480,
                child: Padding(
                  padding: const EdgeInsets.fromLTRB(22, 0, 22, 16),
                  child: Column(mainAxisSize: MainAxisSize.min, crossAxisAlignment: CrossAxisAlignment.stretch, children: [
                    Text((reason == null ? 'signin_title' : 'ask_${reason!.name}').tr, style: context.text.headlineMedium),
                    const SizedBox(height: 16),
                    const _HowItWorks(),
                    const SizedBox(height: 20),
                    if (reason == null) ...[
                      FilledButton(onPressed: _enter, style: FilledButton.styleFrom(minimumSize: const Size.fromHeight(52)), child: Text('look_around'.tr)),
                      const SizedBox(height: 10),
                    ],
                    _GoogleButton(onPressed: () => _signIn(context)),
                    if (reason != null) TextButton(onPressed: () => Navigator.pop(context), child: Text('not_now'.tr)),
                    const SizedBox(height: 12),
                    const _Agreement(),
                  ]),
                ),
              ),
            ),
          ),
        ]),
        // Keeps the name readable on any frame of the video.
        const Positioned(
          left: 0, right: 0, top: 0, height: 150,
          child: IgnorePointer(child: DecoratedBox(decoration: BoxDecoration(gradient: LinearGradient(begin: Alignment.topCenter, end: Alignment.bottomCenter, colors: [Color(0xB3241209), Color(0x00241209)])))),
        ),
        SafeArea(
          child: Padding(
            padding: const EdgeInsets.fromLTRB(18, 8, 14, 0),
            child: Row(children: [
              if (reason == null)
                Image.asset('assets/brand/logo.png', width: 36, height: 36, excludeFromSemantics: true)
              else
                IconButton(tooltip: 'close'.tr, onPressed: () => Navigator.pop(context), color: Colors.white, icon: const Icon(LucideIcons.x)),
              const SizedBox(width: 9),
              Expanded(child: Text('app_name'.tr, style: context.text.titleLarge?.copyWith(color: Colors.white))),
              const _LanguageButton(),
            ]),
          ),
        ),
      ]),
    ));
  }
}

/// Offers the other language, written in that language.
class _LanguageButton extends StatelessWidget {
  const _LanguageButton();

  @override
  Widget build(BuildContext context) {
    final settings = sl<Settings>(), other = settings.isNepali ? 'en' : 'ne';
    return TextButton.icon(
      onPressed: () {
        settings.setLanguage(other);
        sl<Tracker>().event('language', other);
      },
      style: TextButton.styleFrom(foregroundColor: Colors.white, backgroundColor: const Color(0x66241209), padding: const EdgeInsets.symmetric(horizontal: 14)),
      icon: const Icon(LucideIcons.languages, size: 18), label: Text(other == 'en' ? 'English' : 'नेपाली'),
    );
  }
}

/// Names both texts inside one sentence; each name opens its page.
class _Agreement extends StatefulWidget {
  const _Agreement();

  @override
  State<_Agreement> createState() => _AgreementState();
}

class _AgreementState extends State<_Agreement> {
  final _taps = {'terms': TapGestureRecognizer()..onTap = Legal.terms.open, 'privacy_policy': TapGestureRecognizer()..onTap = Legal.privacy.open};

  @override
  void dispose() {
    for (final tap in _taps.values) {
      tap.dispose();
    }
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final link = TextStyle(color: context.colors.teaText, fontWeight: FontWeight.w600, decoration: TextDecoration.underline, decorationColor: context.colors.teaText);
    final spans = <InlineSpan>[];
    'signin_agree'.tr.splitMapJoin(
      RegExp('@terms|@privacy_policy'),
      onMatch: (m) {
        final key = m[0]!.substring(1);
        spans.add(TextSpan(text: key.tr, style: link, recognizer: _taps[key]));
        return '';
      },
      onNonMatch: (text) {
        spans.add(TextSpan(text: text));
        return '';
      },
    );
    return Text.rich(TextSpan(children: spans), textAlign: TextAlign.center, style: context.text.bodySmall?.copyWith(height: 1.6));
  }
}

class _HowItWorks extends StatelessWidget {
  const _HowItWorks();

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    return Row(crossAxisAlignment: CrossAxisAlignment.start, children: [
      for (final (icon, text) in const [(LucideIcons.search, 'how_find'), (LucideIcons.send, 'how_invite'), (LucideIcons.coffee, 'how_meet')])
        Expanded(
          child: Column(children: [
            Container(width: 46, height: 46, decoration: BoxDecoration(color: c.warnBg, shape: BoxShape.circle), child: Icon(icon, size: 21, color: c.teaText)),
            const SizedBox(height: 6),
            Padding(padding: const EdgeInsets.symmetric(horizontal: 4), child: Text(text.tr, textAlign: TextAlign.center, style: context.text.labelMedium?.copyWith(color: c.ink, height: 1.25))),
          ]),
        ),
    ]);
  }
}

class _GoogleButton extends StatefulWidget {
  const _GoogleButton({required this.onPressed});
  final Future<void> Function() onPressed;

  @override
  State<_GoogleButton> createState() => _GoogleButtonState();
}

class _GoogleButtonState extends State<_GoogleButton> {
  bool _busy = false;

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    return OutlinedButton(
      onPressed: _busy
          ? null
          : () async {
              setState(() => _busy = true);
              await widget.onPressed();
              if (mounted) setState(() => _busy = false);
            },
      style: OutlinedButton.styleFrom(minimumSize: const Size.fromHeight(52), side: BorderSide(color: c.soft.withValues(alpha: .5), width: 1.4)),
      child: Row(mainAxisSize: MainAxisSize.min, children: [
        SizedBox.square(
          dimension: 22,
          child: _busy ? CircularProgressIndicator(strokeWidth: 2.4, color: c.tea) : Image.asset('assets/brand/google.png'),
        ),
        const SizedBox(width: 11),
        Flexible(child: Text('signin_google'.tr, style: context.text.titleSmall?.copyWith(fontSize: 16.5))),
      ]),
    );
  }
}
