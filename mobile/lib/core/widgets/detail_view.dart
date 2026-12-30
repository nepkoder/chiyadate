import 'package:get/get.dart' hide ContextExtensionss;
import 'package:material_ui/material_ui.dart';

import '../network/api_exception.dart';
import 'common.dart';

/// Loads one thing, then shows it. Refreshes quietly when something changed elsewhere.
class DetailView<T> extends StatefulWidget {
  const DetailView({super.key, required this.title, required this.load, required this.builder, this.refreshOn = const []});
  final String title;
  final Future<T> Function() load;

  /// Builds the whole page. `update` shows a newer copy without loading again.
  final Widget Function(BuildContext context, T value, ValueChanged<T> update) builder;
  final List<RxInterface<Object?>> refreshOn;

  @override
  State<DetailView<T>> createState() => _DetailViewState<T>();
}

class _DetailViewState<T> extends State<DetailView<T>> {
  T? _value;
  ApiException? _error;
  late final List<Worker> _signals;

  @override
  void initState() {
    super.initState();
    _signals = [for (final signal in widget.refreshOn) ever(signal, (_) => _load())];
    _load();
  }

  @override
  void dispose() {
    for (final signal in _signals) {
      signal.dispose();
    }
    super.dispose();
  }

  Future<void> _load() async {
    if (_error != null) setState(() => _error = null);
    try {
      final value = await widget.load();
      if (mounted) setState(() => _value = value);
    } on ApiException catch (e) {
      if (mounted && (_value == null || e.status == 404)) {
        setState(() {
          _value = null;
          _error = e;
        });
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final value = _value;
    if (value != null) return widget.builder(context, value, (next) => setState(() => _value = next));
    return Scaffold(
      appBar: AppBar(title: Text(widget.title)),
      body: _error == null ? const LoadingView() : StateView.error(_error!, _load),
    );
  }
}

/// Scrolling body used by detail and form pages.
class PageBody extends StatelessWidget {
  const PageBody({super.key, required this.children, this.gap = 12});
  final List<Widget> children;
  final double gap;

  @override
  Widget build(BuildContext context) => SingleChildScrollView(
        keyboardDismissBehavior: ScrollViewKeyboardDismissBehavior.onDrag,
        padding: const EdgeInsets.fromLTRB(14, 4, 14, 22),
        child: PageWidth(child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, spacing: gap, children: children)),
      );
}
