import 'package:flutter/gestures.dart';
import 'package:flutter/services.dart';
import 'package:get/get.dart' hide ContextExtensionss;
import 'package:lucide_icons_flutter/lucide_icons.dart';
import 'package:material_ui/material_ui.dart';

import '../../app/di.dart';
import '../../app/member_gate.dart';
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

/// Opened on top of the app, only when something needs an account.
class SignInPage extends StatelessWidget {
  const SignInPage({super.key, this.reason = AskFor.general});

  /// What the person was about to do.
  final AskFor reason;

  Future<void> _signIn(BuildContext context) async {
    final session = sl<Session>();
    try {
      if (await session.signIn() && context.mounted) Navigator.pop(context); // whoever asked carries on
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
              Positioned(
                left: 0, right: 0, bottom: -1, // no hairline where it meets the page
                child: Container(height: 27, decoration: BoxDecoration(color: c.page, borderRadius: const BorderRadius.vertical(top: Radius.circular(26)))),
              ),
            ]),
          ),
          Container(
            color: c.page,
            // Short phones and large texts scroll here, so the picture never disappears.
            constraints: BoxConstraints(maxHeight: MediaQuery.sizeOf(context).height * .72),
            child: SafeArea(
              top: false,
              child: PageWidth(
                max: 480, fill: false,
                child: SingleChildScrollView(
                  padding: const EdgeInsets.fromLTRB(22, 0, 22, 14),
                  child: Column(mainAxisSize: MainAxisSize.min, crossAxisAlignment: CrossAxisAlignment.stretch, children: [
                    OneLine('ask_${reason.name}'.tr, style: context.text.headlineMedium),
                    const SizedBox(height: 2),
                    Text('ask_hint'.tr, textAlign: TextAlign.center, style: context.text.bodyMedium?.copyWith(color: c.soft)),
                    const SizedBox(height: 20),
                    const _HowItWorks(),
                    const SizedBox(height: 22),
                    _GoogleButton(onPressed: () => _signIn(context)),
                    TextButton(onPressed: () => Navigator.pop(context), child: Text('not_now'.tr)),
                    const SizedBox(height: 6),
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
            padding: const EdgeInsets.fromLTRB(6, 8, 14, 0),
            child: Row(children: [
              IconButton(tooltip: 'close'.tr, onPressed: () => Navigator.pop(context), color: Colors.white, icon: const Icon(LucideIcons.x)),
              const SizedBox(width: 4),
              Image.asset('assets/brand/logo.png', width: 34, height: 34, excludeFromSemantics: true),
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

/// Three steps joined by a line, each named in a word or two.
class _HowItWorks extends StatelessWidget {
  const _HowItWorks();

  static const _steps = [(LucideIcons.search, 'how_find'), (LucideIcons.send, 'how_invite'), (LucideIcons.coffee, 'how_meet')];

  @override
  Widget build(BuildContext context) {
    final c = context.colors;
    Widget line(bool visible) => Expanded(child: Container(height: 2, color: visible ? c.line : null));
    return Row(crossAxisAlignment: CrossAxisAlignment.start, children: [
      for (final (i, (icon, text)) in _steps.indexed)
        Expanded(
          child: Column(children: [
            Row(children: [
              line(i > 0),
              Container(
                width: 50, height: 50, margin: const EdgeInsets.symmetric(horizontal: 6),
                decoration: BoxDecoration(color: c.warnBg, shape: BoxShape.circle),
                child: Icon(icon, size: 22, color: c.teaText),
              ),
              line(i < _steps.length - 1),
            ]),
            const SizedBox(height: 7),
            Padding(padding: const EdgeInsets.symmetric(horizontal: 4), child: OneLine(text.tr, style: context.text.titleSmall)),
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
