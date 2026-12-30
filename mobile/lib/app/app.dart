import 'package:flutter/services.dart';
import 'package:get/get.dart' hide ContextExtensionss;
import 'package:material_ui/material_ui.dart';

import '../core/services/settings.dart';
import '../core/services/telemetry.dart';
import '../core/services/tracker.dart';
import '../core/theme/theme.dart';
import 'di.dart';
import 'routes.dart';

class ChiyaDateApp extends StatelessWidget {
  const ChiyaDateApp({super.key});

  @override
  Widget build(BuildContext context) {
    final settings = sl<Settings>();
    // GetX drives routes and state through Get.key. MaterialApp comes from material_ui,
    // because GetMaterialApp 4.7 still uses the deprecated built-in Material library.
    return Obx(() => MaterialApp(
          title: 'Chiya Date',
          debugShowCheckedModeBanner: false,
          navigatorKey: Get.key,
          navigatorObservers: [sl<Tracker>(), ...sl<Telemetry>().observers],
          theme: AppTheme.light,
          darkTheme: AppTheme.dark,
          themeMode: settings.themeMode.value,
          locale: settings.locale.value,
          supportedLocales: const [Settings.english, Settings.nepali],
          localizationsDelegates: GlobalMaterialLocalizations.delegates,
          initialRoute: Routes.splash,
          onGenerateInitialRoutes: (_) => [Routes.build(const RouteSettings(name: Routes.splash))],
          onGenerateRoute: Routes.build,
          builder: (context, child) => AnnotatedRegion<SystemUiOverlayStyle>(
            // Pages without an app bar need readable clock and battery icons too.
            value: Theme.of(context).appBarTheme.systemOverlayStyle!,
            child: MediaQuery.withClampedTextScaling(maxScaleFactor: 1.4, child: child!),
          ),
        ));
  }
}
