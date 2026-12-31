import 'package:get/get.dart' hide ContextExtensionss;
import 'package:material_ui/material_ui.dart';

import '../../app/di.dart';
import '../../app/routes.dart';
import '../../core/network/api_exception.dart';
import '../../core/services/catalogue_store.dart';
import '../../core/services/session.dart';
import '../../core/services/settings.dart';
import '../../core/widgets/common.dart';

class SplashPage extends StatefulWidget {
  const SplashPage({super.key});

  @override
  State<SplashPage> createState() => _SplashPageState();
}

class _SplashPageState extends State<SplashPage> {
  ApiException? _error;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) => _open());
  }

  Future<void> _open() async {
    if (_error != null) setState(() => _error = null);
    try {
      await Future.wait([sl<CatalogueStore>().load(), sl<Session>().restore()]);
      final isNew = sl<Session>().me.value == null && !sl<Settings>().welcomed;
      await Get.offAllNamed<void>(isNew ? Routes.signIn : Routes.shell);
    } on ApiException catch (e) {
      if (mounted) setState(() => _error = e);
    }
  }

  @override
  Widget build(BuildContext context) =>
      Scaffold(body: _error == null ? const LoadingView() : StateView.error(_error!, _open));
}
