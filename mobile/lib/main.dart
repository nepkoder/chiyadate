import 'package:flutter/services.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:intl/date_symbol_data_local.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';
import 'package:material_ui/material_ui.dart';

import 'app/app.dart';
import 'app/di.dart';
import 'core/services/google_auth.dart';
import 'core/services/telemetry.dart';
import 'core/services/tracker.dart';

Future<void> main() => start();

Future<void> start({GoogleAuth? googleAuth}) async {
  LucideIcons.forceCompileTimeTreeShaking();
  WidgetsFlutterBinding.ensureInitialized();
  GoogleFonts.config.allowRuntimeFetching = false; // fonts ship inside the app
  await Future.wait([
    SystemChrome.setPreferredOrientations([DeviceOrientation.portraitUp]),
    initializeDateFormatting(),
    setUpServices(googleAuth: googleAuth),
  ]);
  await sl<Telemetry>().start();
  sl<Tracker>().start();
  runApp(const ChiyaDateApp());
}
