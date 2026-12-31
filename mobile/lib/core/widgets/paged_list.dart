import 'package:get/get.dart' hide ContextExtensionss;
import 'package:material_ui/material_ui.dart';
import 'package:skeletonizer/skeletonizer.dart';

import '../../app/di.dart';
import '../network/api_client.dart';
import '../network/api_exception.dart';
import '../services/pulse.dart';
import '../services/session.dart';
import '../theme/colors.dart';
import 'common.dart';
import 'toast.dart';

/// Loads a list page by page and knows its loading, empty and error states.
class PagedController<T> extends GetxController {
  PagedController(this._fetch, {this.refreshOn = const [], this.membersOnly = true});
  final Future<PageOf<T>> Function(int page) _fetch;
  final List<RxInterface<Object?>> refreshOn;

  /// Stays empty for guests instead of asking the server for what it will refuse.
  final bool membersOnly;

  final items = <T>[].obs;
  final loading = true.obs, hasMore = false.obs;
  final error = Rxn<ApiException>();
  int _page = 1, _run = 0;
  bool _loadingMore = false;

  @override
  void onInit() {
    super.onInit();
    for (final signal in refreshOn) {
      ever(signal, (_) => reload(quiet: true));
    }
    ever(sl<Pulse>().account, (_) => startOver());
    reload();
  }

  /// Another account, or none: nothing of the old one may stay.
  void startOver() {
    items.clear();
    hasMore.value = false;
    reload();
  }

  Future<void> reload({bool quiet = false}) async {
    final run = ++_run; // answers to older requests are ignored
    if (membersOnly && !sl<Session>().isMember) return;
    if (!quiet || error.value != null) loading.value = true;
    error.value = null;
    try {
      final page = await _fetch(1);
      if (run != _run || isClosed) return;
      _page = 1;
      items.assignAll(page.items);
      hasMore.value = page.hasMore;
    } on ApiException catch (e) {
      if (run != _run || isClosed) return;
      if (items.isEmpty) {
        error.value = e;
      } else if (!quiet) {
        Toast.error(e);
      }
    } finally {
      if (run == _run) loading.value = false;
    }
  }

  Future<void> more() async {
    if (_loadingMore || !hasMore.value || loading.value) return;
    _loadingMore = true;
    final run = _run;
    try {
      final page = await _fetch(_page + 1);
      if (run != _run || isClosed) return;
      _page++;
      items.addAll(page.items);
      hasMore.value = page.hasMore;
    } on ApiException {
      // Scrolling again tries again.
    } finally {
      _loadingMore = false;
    }
  }
}

class PagedList<T> extends StatelessWidget {
  const PagedList({super.key, required this.controller, required this.builder, required this.sample, required this.empty, this.header, this.padding, this.wideColumns = 1});
  final PagedController<T> controller;
  final Widget Function(T item) builder;

  /// Shown as a grey outline while loading.
  final Widget sample;
  final Widget empty;
  final Widget? header;
  final EdgeInsets? padding;
  final int wideColumns;

  @override
  Widget build(BuildContext context) => RefreshIndicator(
        onRefresh: () => controller.reload(quiet: true),
        child: NotificationListener<ScrollNotification>(
          onNotification: (n) {
            if (n.metrics.axis == Axis.vertical && n.metrics.extentAfter < 500) controller.more();
            return false;
          },
          child: LayoutBuilder(
            builder: (context, box) => Obx(() {
              final columns = box.maxWidth >= 700 ? wideColumns : 1;
              final waiting = controller.loading.value && controller.items.isEmpty;
              final items = controller.items.toList();
              final error = controller.error.value;
              return CustomScrollView(
                physics: const AlwaysScrollableScrollPhysics(),
                slivers: [
                  if (header != null) SliverToBoxAdapter(child: header),
                  if (error != null)
                    SliverFillRemaining(hasScrollBody: false, child: StateView.error(error, controller.reload))
                  else if (!waiting && items.isEmpty)
                    SliverFillRemaining(hasScrollBody: false, child: empty)
                  else
                    SliverPadding(
                      padding: padding ?? const EdgeInsets.fromLTRB(14, 4, 14, 18),
                      sliver: SliverList.separated(
                        itemCount: waiting ? 4 : (items.length / columns).ceil() + (controller.hasMore.value ? 1 : 0),
                        separatorBuilder: (_, _) => const SizedBox(height: 10),
                        itemBuilder: (_, row) {
                          if (waiting) {
                            final c = context.colors;
                            return Skeletonizer(effect: ShimmerEffect(baseColor: c.sunk, highlightColor: Color.lerp(c.sunk, c.card, .65)!), child: IgnorePointer(child: sample));
                          }
                          if (row * columns >= items.length) {
                            return const Padding(padding: EdgeInsets.all(12), child: Center(child: SizedBox.square(dimension: 22, child: CircularProgressIndicator(strokeWidth: 2.4))));
                          }
                          if (columns == 1) return builder(items[row]);
                          return Row(crossAxisAlignment: CrossAxisAlignment.start, spacing: 10, children: [
                            for (var i = row * columns; i < (row + 1) * columns; i++) Expanded(child: i < items.length ? builder(items[i]) : const SizedBox()),
                          ]);
                        },
                      ),
                    ),
                ],
              );
            }),
          ),
        ),
      );
}
