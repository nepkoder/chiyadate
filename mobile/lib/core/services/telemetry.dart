import 'package:firebase_analytics/firebase_analytics.dart';
import 'package:firebase_core/firebase_core.dart';
import 'package:firebase_crashlytics/firebase_crashlytics.dart';
import 'package:flutter/foundation.dart';
import 'package:flutter/widgets.dart';

/// Google Analytics and Crashlytics. Does nothing when Firebase is not set up.
/// Only the random account ID is ever attached: no names, emails or messages.
class Telemetry {
  bool _on = false;
  bool get isOn => _on;

  Future<void> start() async {
    if (kIsWeb) return; // the web build is for previews only
    try {
      await Firebase.initializeApp();
      _on = true;
    } catch (e) {
      debugPrint('Firebase is not configured for this platform: $e');
      return;
    }
    await FirebaseCrashlytics.instance.setCrashlyticsCollectionEnabled(!kDebugMode);
    FlutterError.onError = FirebaseCrashlytics.instance.recordFlutterFatalError;
    PlatformDispatcher.instance.onError = (error, stack) {
      FirebaseCrashlytics.instance.recordError(error, stack, fatal: true);
      return true;
    };
  }

  List<NavigatorObserver> get observers => _on ? [FirebaseAnalyticsObserver(analytics: FirebaseAnalytics.instance)] : const [];

  void user(String? id) {
    if (!_on) return;
    FirebaseAnalytics.instance.setUserId(id: id);
    FirebaseCrashlytics.instance.setUserIdentifier(id ?? '');
  }

  void event(String name, [Map<String, Object>? details]) {
    if (_on) FirebaseAnalytics.instance.logEvent(name: name, parameters: details);
  }

  void error(Object error, StackTrace? stack) {
    debugPrint('Handled error: $error');
    if (_on) FirebaseCrashlytics.instance.recordError(error, stack);
  }
}
