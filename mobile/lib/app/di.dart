import 'package:dio/dio.dart' show Dio;
import 'package:get/get.dart' show ever;
import 'package:get_it/get_it.dart';
import 'package:shared_preferences/shared_preferences.dart';

import '../core/network/api_client.dart';
import '../core/services/catalogue_store.dart';
import '../core/services/google_auth.dart';
import '../core/services/pulse.dart';
import '../core/services/push.dart';
import '../core/services/session.dart';
import '../core/services/settings.dart';
import '../core/services/telemetry.dart';
import '../core/services/tracker.dart';
import '../data/repositories/repositories.dart';

/// GetIt holds the services that live as long as the app.
/// GetX controllers belong to one screen and are created by its route.
final sl = GetIt.instance;

Future<void> setUpServices({GoogleAuth? googleAuth, Dio? dio}) async {
  final store = await SharedPreferences.getInstance();
  final settings = Settings(store);
  await settings.load();

  sl
    ..registerSingleton(settings)
    ..registerSingleton(Pulse())
    ..registerSingleton(Telemetry())
    ..registerSingleton(ApiClient(dio: dio)..language = settings.languageCode)
    ..registerSingleton(Tracker(sl(), sl(), store))
    ..registerSingleton(googleAuth ?? GoogleAuth())
    ..registerLazySingleton(() => AccountRepository(sl()))
    ..registerLazySingleton(() => PeopleRepository(sl()))
    ..registerLazySingleton(() => InvitationRepository(sl()))
    ..registerLazySingleton(() => MeetupRepository(sl()))
    ..registerLazySingleton(() => ContentRepository(sl()))
    ..registerLazySingleton(() => CatalogueStore(sl(), store, sl()))
    ..registerLazySingleton(() => Push(sl(), sl(), sl()))
    ..registerLazySingleton(() => Session(sl(), sl(), sl(), sl(), sl(), sl(), sl()));

  // The language changed: server texts and notifications change with it.
  ever(settings.locale, (_) {
    final api = sl<ApiClient>()..language = settings.languageCode;
    sl<Pulse>().language.value++;
    if (api.token != null) sl<AccountRepository>().saveLanguage(settings.languageCode).ignore();
  });
}
