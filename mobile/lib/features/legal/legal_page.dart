import 'package:flutter/foundation.dart';
import 'package:get/get.dart' hide ContextExtensionss;
import 'package:material_ui/material_ui.dart';
import 'package:url_launcher/url_launcher.dart';
import 'package:webview_flutter/webview_flutter.dart';

import '../../app/di.dart';
import '../../app/routes.dart';
import '../../core/config.dart';
import '../../core/services/settings.dart';
import '../../core/theme/colors.dart';
import '../../core/widgets/common.dart';

/// The public web pages of the server, written in the admin panel.
enum Legal {
  terms('terms'), privacy('privacy_policy');

  const Legal(this.title);
  final String title;

  void open() => Get.toNamed<void>(Routes.legal, arguments: this);
}

class LegalPage extends StatefulWidget {
  const LegalPage(this.page, {super.key});
  final Legal page;

  @override
  State<LegalPage> createState() => _LegalPageState();
}

class _LegalPageState extends State<LegalPage> {
  late Legal _page = widget.page; // the two pages link to each other
  WebViewController? _web;
  bool _loading = true, _failed = false;

  @override
  void didChangeDependencies() {
    super.didChangeDependencies();
    if (_web != null) return;
    final url = Config.page(widget.page.name, {'app': '1', 'lang': sl<Settings>().languageCode, 'theme': Theme.of(context).brightness.name});
    if (kIsWeb) {
      launchUrl(url).ignore(); // browsers have no web view
      return;
    }
    _web = WebViewController()
      ..setJavaScriptMode(JavaScriptMode.disabled)
      ..setBackgroundColor(context.colors.page)
      ..setNavigationDelegate(NavigationDelegate(
        onNavigationRequest: _follow,
        onPageFinished: (_) => _set(() => _loading = false),
        onWebResourceError: (e) {
          if (e.isForMainFrame ?? true) _set(() => _failed = true);
        },
        onHttpError: (e) {
          if (Legal.values.any((l) => e.request?.uri.path == '/${l.name}')) _set(() => _failed = true);
        },
      ))
      ..loadRequest(url);
  }

  void _set(VoidCallback change) {
    if (mounted) setState(change);
  }

  /// Only our own two pages open here; mail and other links open outside.
  NavigationDecision _follow(NavigationRequest request) {
    final to = Uri.parse(request.url), ours = Uri.parse(Config.apiUrl);
    final page = Legal.values.where((l) => to.path == '/${l.name}').firstOrNull;
    if (to.host == ours.host && page != null) {
      _set(() => _page = page);
      return NavigationDecision.navigate;
    }
    launchUrl(to, mode: LaunchMode.externalApplication).ignore();
    return NavigationDecision.prevent;
  }

  void _retry() {
    setState(() {
      _failed = false;
      _loading = true;
    });
    _web?.reload();
  }

  @override
  Widget build(BuildContext context) => Scaffold(
        appBar: AppBar(title: Text(_page.title.tr)),
        body: _web == null
            ? const SizedBox()
            : _failed
                ? StateView(anim: Anim.empty, title: 'error_title'.tr, action: 'retry'.tr, onAction: _retry)
                : Stack(children: [
                    WebViewWidget(controller: _web!),
                    if (_loading) ColoredBox(color: context.colors.page, child: const Center(child: ChiyaAnimation(Anim.loading))),
                  ]),
      );
}
