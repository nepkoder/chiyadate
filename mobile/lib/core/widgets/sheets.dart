import 'package:get/get.dart' hide ContextExtensionss;
import 'package:material_ui/material_ui.dart';

import '../network/api_exception.dart';
import '../theme/colors.dart';
import 'common.dart';
import 'toast.dart';

/// Opens a bottom sheet that moves above the keyboard and scrolls when needed.
Future<T?> showSheet<T>(BuildContext context, {required String title, String? hint, required List<Widget> children, Widget? footer}) =>
    showModalBottomSheet<T>(
      context: context, isScrollControlled: true, useSafeArea: true,
      builder: (context) => Padding(
        padding: EdgeInsets.only(bottom: MediaQuery.viewInsetsOf(context).bottom),
        child: SafeArea(
          child: Column(mainAxisSize: MainAxisSize.min, crossAxisAlignment: CrossAxisAlignment.stretch, children: [
            Padding(
              padding: const EdgeInsets.fromLTRB(18, 0, 18, 10),
              child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                Text(title, style: context.text.titleLarge),
                if (hint != null) Text(hint, style: context.text.bodyMedium?.copyWith(color: context.colors.soft)),
              ]),
            ),
            Flexible(
              child: SingleChildScrollView(
                padding: const EdgeInsets.fromLTRB(18, 0, 18, 12),
                child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: children),
              ),
            ),
            if (footer != null) Padding(padding: const EdgeInsets.fromLTRB(18, 4, 18, 14), child: footer),
          ]),
        ),
      ),
    );

/// A short question with a clear way out. True when confirmed.
Future<bool> ask(BuildContext context, {required String title, String? body, required String yes, String? no, bool danger = false}) async =>
    await showSheet<bool>(
      context, title: title, hint: body, children: const [],
      footer: Row(spacing: 9, children: [
        Expanded(child: OutlinedButton(onPressed: () => Navigator.pop(context, false), child: Text(no ?? 'cancel'.tr))),
        Expanded(child: BusyButton(label: yes, danger: danger, onPressed: () async => Navigator.pop(context, true))),
      ]),
    ) ??
    false;

/// Runs an action, shows any failure as a toast. Null when it failed.
/// [otherwise] has better words for some HTTP statuses.
Future<T?> attempt<T>(Future<T> Function() action, {Map<int, String> otherwise = const {}}) async {
  try {
    return await action();
  } on ApiException catch (e) {
    final words = otherwise[e.status];
    words == null ? Toast.error(e) : Toast.info(words);
    return null;
  }
}
