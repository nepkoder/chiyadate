import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:get/get.dart' hide ContextExtensionss;

import '../../app/routes.dart';
import '../../data/models/models.dart';
import '../../data/repositories/repositories.dart';
import '../network/api_client.dart';
import '../network/api_exception.dart';
import '../widgets/toast.dart';
import 'google_auth.dart';
import 'push.dart';
import 'telemetry.dart';

/// Who is signed in. The token is kept in the phone's secure storage.
class Session {
  Session(this._api, this._accounts, this._google, this._push, this._telemetry, {FlutterSecureStorage? storage})
      : _storage = storage ?? const FlutterSecureStorage() {
    _api.onSignedOut = (error) => _leave(error);
  }

  final ApiClient _api;
  final AccountRepository _accounts;
  final GoogleAuth _google;
  final Push _push;
  final Telemetry _telemetry;
  final FlutterSecureStorage _storage;

  static const _tokenKey = 'token';

  final me = Rxn<Me>();
  Me get user => me.value!;

  /// Restores the last sign-in. Throws an [ApiException] when offline.
  Future<void> restore() async {
    try {
      _api.token ??= await _storage.read(key: _tokenKey);
    } catch (_) {
      await _storage.deleteAll(); // unreadable after a phone restore: sign in again
    }
    if (_api.token == null) return;
    try {
      _arrive(await _accounts.me());
    } on ApiException catch (e) {
      if (e.status != 401 && e.code != 'account_suspended') rethrow;
    }
  }

  /// False when the person changed their mind.
  Future<bool> signIn() async {
    final google = await _google.signIn();
    if (google == null) return false;

    final result = await _accounts.signIn(google);
    _api.token = result.token;
    await _storage.write(key: _tokenKey, value: result.token);
    _arrive(result.me);
    _telemetry.event(result.isNew ? 'sign_up' : 'login', {'method': 'google'});
    return true;
  }

  void _arrive(Me user) {
    me.value = user;
    _telemetry.user(user.id);
  }

  void update(Me user) => me.value = user;

  Future<void> signOut() async {
    try {
      await _accounts.signOut(_push.token);
    } on ApiException {
      // Leave anyway; the server drops unused sign-ins by itself.
    }
    await _leave();
  }

  Future<void> deleteAccount() async {
    await _accounts.deleteAccount();
    await _leave();
  }

  Future<void> _leave([ApiException? why]) async {
    if (_api.token == null) return;
    _api.token = null;
    await _storage.delete(key: _tokenKey);
    await _google.signOut();
    _telemetry.user(null);
    await Get.offAllNamed<void>(Routes.signIn);
    me.value = null;
    if (why != null) Toast.info(why.message);
  }

  String get homeRoute => switch (me.value) {
        null => Routes.signIn,
        Me(isComplete: false) => Routes.setup,
        _ => Routes.shell,
      };
}
