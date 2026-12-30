import 'dart:async';
import 'dart:io' show Platform;

import 'package:firebase_messaging/firebase_messaging.dart';

import '../../app/routes.dart';
import '../../data/repositories/repositories.dart';
import '../network/api_exception.dart';
import '../widgets/toast.dart';
import 'pulse.dart';
import 'telemetry.dart';

/// Push messages. While the app is open they arrive as a toast instead.
class Push {
  Push(this._accounts, this._pulse, this._telemetry);
  final AccountRepository _accounts;
  final Pulse _pulse;
  final Telemetry _telemetry;

  String? token;
  bool _started = false;

  /// Asked for after sign-in, when it is clear what notifications are for.
  Future<void> start() async {
    if (!_telemetry.isOn) return;
    try {
      final messaging = FirebaseMessaging.instance;
      await messaging.requestPermission();
      if (!_started) {
        _started = true;
        FirebaseMessaging.onMessage.listen(_onMessage);
        FirebaseMessaging.onMessageOpenedApp.listen(_open);
        messaging.onTokenRefresh.listen(_register);
        final first = await messaging.getInitialMessage();
        if (first != null) _open(first);
      }
      final current = await messaging.getToken();
      if (current != null) await _register(current);
    } catch (e, stack) {
      _telemetry.error(e, stack); // the in-app bell still works without push
    }
  }

  Future<void> _register(String value) async {
    token = value;
    try {
      await _accounts.registerDevice(value, Platform.isIOS ? 'ios' : 'android');
    } on ApiException {
      // Tried again on the next start.
    }
  }

  void _onMessage(RemoteMessage message) {
    _pulse.everything();
    final note = message.notification;
    if (note != null) Toast.notice(note.title ?? '', note.body ?? '', onTap: () => _open(message));
  }

  void _open(RemoteMessage message) =>
      openTarget(message.data['target'] as String?, int.tryParse('${message.data['target_id']}'));
}
